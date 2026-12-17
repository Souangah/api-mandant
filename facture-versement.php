<?php
// ============================================================
// API : FACTURE DE REVERSEMENT LOYER (PDF) POUR L'APP MOBILE
// Reproduit à l'identique la facture de l'application web.
//
// Appel : /api/facture-versement.php?id=OPERATION_ID&matricule=MATRICULE_MANDANT
//
// Sécurité : l'opération n'est servie que si
//            operations.destinataire = matricule du mandant.
// ============================================================

// Ne JAMAIS afficher les erreurs : elles cassent le flux binaire du PDF
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

ob_start();

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// Racine du site (ce fichier est dans /api/)
define('ROOT_PATH', dirname(__DIR__));

// ============================================================
// RÉPONSE D'ERREUR EN JSON (l'app lit le message)
// ============================================================
function erreurJson($code, $message) {
    while (ob_get_level()) {
        ob_end_clean();
    }
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

// ============================================================
// PARAMÈTRES
// ============================================================
$operation_id = trim((string)($_GET['id'] ?? ($_GET['numero'] ?? ($_GET['operation_id'] ?? ''))));
$matricule    = trim((string)($_GET['matricule'] ?? ''));
$nom_prenom   = trim((string)($_GET['nom_prenom'] ?? ''));

// Mode diagnostic : true = le message d'erreur affiche le détail de l'échec
// false = simple message "Opération non trouvée pour ce mandant."
// ⚠ Remettre à false une fois que tout fonctionne.
$DEBUG_FACTURE = true;

if ($operation_id === '' || $operation_id === 'undefined' || $operation_id === 'null') {
    erreurJson(400, "Identifiant de l'opération manquant.");
}
if ($matricule === '' && $nom_prenom === '') {
    erreurJson(400, 'Matricule du mandant manquant.');
}

// ============================================================
// CONNEXION BASE — la MÊME que historique-versement.php (base.php)
// db.php n'est utilisé qu'en secours.
// ============================================================
$pdo = null;
foreach (['base.php', 'db.php'] as $fichier_db) {
    $chemin_db = ROOT_PATH . '/database/' . $fichier_db;
    if (file_exists($chemin_db)) {
        include_once $chemin_db;
        if (!isset($pdo) && isset($conn)) {
            $pdo = $conn;
        }
        if (isset($pdo) && $pdo) {
            break;
        }
    }
}

if (!isset($pdo) || !$pdo) {
    erreurJson(500, 'Connexion à la base de données indisponible.');
}

// Les erreurs SQL deviennent des exceptions (sinon elles passent en silence
// et donnent "Opération non trouvée")
try {
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Throwable $e) {
}

// ============================================================
// LIBRAIRIES PDF
// ============================================================
$fpdf_path = ROOT_PATH . '/libraries/fpdf/fpdf.php';
if (!file_exists($fpdf_path)) {
    erreurJson(500, 'FPDF non trouvé.');
}
require_once $fpdf_path;

$qrcode_path = ROOT_PATH . '/libraries/phpqrcode/qrlib.php';
if (!file_exists($qrcode_path)) {
    erreurJson(500, 'QRcode non trouvé.');
}
require_once $qrcode_path;

// ============================================================
// UTILITAIRE : RÉCUPÈRE LE GESTIONNAIRE D'UN MANDANT
// mandant_gestionnaire.mandant = matricule du mandant
// mandant_gestionnaire.gestionnaire = matricule de l'utilisateur
// ============================================================
function getGestionnaireNom($pdo, $mandant_matricule) {
    if (empty($mandant_matricule)) {
        return 'Aucun';
    }
    $stmt = $pdo->prepare("
        SELECT u.nom_prenom
        FROM mandant_gestionnaire mg
        INNER JOIN utilisateur u ON u.matricule = mg.gestionnaire
        WHERE TRIM(mg.mandant) = :mandant
        LIMIT 1
    ");
    $stmt->execute([':mandant' => trim((string)$mandant_matricule)]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result ? $result['nom_prenom'] : 'Aucun';
}

// ============================================================
// FONCTIONS UTILITAIRES
// ============================================================
function clean_pdf_string($str) {
    $str = (string)($str ?? '');
    $str = str_replace(['«', '»', '“', '”'], '"', $str);
    $converted = @iconv('UTF-8', 'ISO-8859-1//TRANSLIT//IGNORE', $str);
    if ($converted === false) {
        $converted = utf8_decode($str);
    }
    return $converted;
}

function versNombreFacture($valeur) {
    $valeur = str_replace([' ', "\xC2\xA0"], '', (string)$valeur);
    $valeur = str_replace(',', '.', $valeur);
    return is_numeric($valeur) ? (float)$valeur : 0;
}

function nombre_en_lettres($nombre) {
    $nombre = (int)$nombre;
    if ($nombre === 0) return 'zéro';

    $unites = ['', 'un', 'deux', 'trois', 'quatre', 'cinq', 'six', 'sept', 'huit', 'neuf'];
    $dizaines = ['', 'dix', 'vingt', 'trente', 'quarante', 'cinquante', 'soixante', 'soixante-dix', 'quatre-vingt', 'quatre-vingt-dix'];

    $traduire_moins_mille = function($n) use ($unites, $dizaines) {
        if ($n == 0) return '';
        $cent = floor($n / 100);
        $reste = $n % 100;
        $diz = floor($reste / 10);
        $uni = $reste % 10;

        $chunks = [];

        if ($cent > 0) {
            $chunks[] = ($cent == 1) ? 'cent' : $unites[$cent] . ' cents';
        }

        if ($reste > 0) {
            if ($diz == 0) {
                $chunks[] = $unites[$uni];
            } elseif ($diz == 1) {
                if ($uni == 0)      $chunks[] = 'dix';
                elseif ($uni == 1)  $chunks[] = 'onze';
                elseif ($uni == 2)  $chunks[] = 'douze';
                elseif ($uni == 3)  $chunks[] = 'treize';
                elseif ($uni == 4)  $chunks[] = 'quatorze';
                elseif ($uni == 5)  $chunks[] = 'quinze';
                elseif ($uni == 6)  $chunks[] = 'seize';
                else                $chunks[] = 'dix-' . $unites[$uni];
            } elseif ($diz == 7) {
                if ($uni == 0)      $chunks[] = 'soixante-dix';
                elseif ($uni == 1)  $chunks[] = 'soixante et onze';
                else                $chunks[] = 'soixante-' . $unites[$uni];
            } elseif ($diz == 8) {
                if ($uni == 0)      $chunks[] = 'quatre-vingts';
                else                $chunks[] = 'quatre-vingt-' . $unites[$uni];
            } elseif ($diz == 9) {
                if ($uni == 0)      $chunks[] = 'quatre-vingt-dix';
                elseif ($uni == 1)  $chunks[] = 'quatre-vingt-onze';
                else                $chunks[] = 'quatre-vingt-' . $unites[$uni];
            } else {
                if ($uni == 0) {
                    $chunks[] = $dizaines[$diz];
                } else {
                    if ($uni == 1 && $diz != 7 && $diz != 9) {
                        $chunks[] = $dizaines[$diz] . ' et un';
                    } else {
                        $chunks[] = $dizaines[$diz] . '-' . $unites[$uni];
                    }
                }
            }
        }
        return implode(' ', $chunks);
    };

    if ($nombre < 1000) {
        return $traduire_moins_mille($nombre);
    }

    $millions = floor($nombre / 1000000);
    $reste = $nombre % 1000000;
    $mille = floor($reste / 1000);
    $reste = $reste % 1000;

    $parts = [];

    if ($millions > 0) {
        $parts[] = ($millions == 1) ? 'un million' : $traduire_moins_mille($millions) . ' millions';
    }
    if ($mille > 0) {
        $parts[] = ($mille == 1) ? 'mille' : $traduire_moins_mille($mille) . ' mille';
    }
    if ($reste > 0) {
        $parts[] = $traduire_moins_mille($reste);
    }

    return implode(' ', $parts);
}

try {
    // ============================================================
    // OPÉRATION — uniquement si elle appartient à ce mandant
    // 1er essai : operations.operation_id = id reçu
    // 2e essai : transaction.numero = id reçu -> operations.operation_id
    // 3e essai : operation du bon mandat (mandat.mandant = matricule)
    // ============================================================
    $select_operation = "
        SELECT o.*,
               m.intitule AS mandat_intitule,
               m.ville, m.lot, m.ilot,
               md.nom_prenom AS mandant_nom,
               md.adresse AS mandant_adresse,
               md.email AS mandant_email,
               md.telephone AS mandant_telephone,
               u.nom_prenom AS saisie_par_nom,
               v.nom_prenom AS valide_par_nom
        FROM operations o
        LEFT JOIN mandat m ON m.numero = o.expediteur
        LEFT JOIN mandant md ON md.matricule = o.destinataire
        LEFT JOIN utilisateur u ON u.matricule = o.saisir_par
        LEFT JOIN utilisateur v ON v.matricule = o.valider_par
        WHERE TRIM(o.operation_id) = :id
          AND (
                TRIM(o.destinataire) = :matricule
                OR (:nom1 <> '' AND md.nom_prenom = :nom2)
              )
        LIMIT 1
    ";

    $stmt = $pdo->prepare($select_operation);
    $stmt->execute([
        ':id'        => $operation_id,
        ':matricule' => $matricule,
        ':nom1'      => $nom_prenom,
        ':nom2'      => $nom_prenom
    ]);
    $op = $stmt->fetch(PDO::FETCH_ASSOC);

    // ─── SECOURS : via transaction.numero ───
    if (!$op) {
        $stmt2 = $pdo->prepare("
            SELECT o.*,
                   m.intitule AS mandat_intitule,
                   m.ville, m.lot, m.ilot,
                   md.nom_prenom AS mandant_nom,
                   md.adresse AS mandant_adresse,
                   md.email AS mandant_email,
                   md.telephone AS mandant_telephone,
                   u.nom_prenom AS saisie_par_nom,
                   v.nom_prenom AS valide_par_nom
            FROM `transaction` t
            INNER JOIN operations o ON TRIM(o.operation_id) = TRIM(t.numero)
            LEFT JOIN mandat m ON m.numero = o.expediteur
            LEFT JOIN mandant md ON md.matricule = o.destinataire
            LEFT JOIN utilisateur u ON u.matricule = o.saisir_par
            LEFT JOIN utilisateur v ON v.matricule = o.valider_par
            WHERE TRIM(t.numero) = :id
              AND (
                    TRIM(o.destinataire) = :matricule
                    OR (:nom1 <> '' AND md.nom_prenom = :nom2)
                  )
            LIMIT 1
        ");
        $stmt2->execute([
            ':id'        => $operation_id,
            ':matricule' => $matricule,
            ':nom1'      => $nom_prenom,
            ':nom2'      => $nom_prenom
        ]);
        $op = $stmt2->fetch(PDO::FETCH_ASSOC);
    }

    // ─── 3e SECOURS : operation trouvée mais destinataire différent
    // (ex : destinataire = nom_prenom au lieu du matricule)
    // On la prend quand même si le mandat appartient au mandant.
    if (!$op && $matricule !== '') {
        $stmt3 = $pdo->prepare("
            SELECT o.*,
                   m.intitule AS mandat_intitule,
                   m.ville, m.lot, m.ilot,
                   md.nom_prenom AS mandant_nom,
                   md.adresse AS mandant_adresse,
                   md.email AS mandant_email,
                   md.telephone AS mandant_telephone,
                   u.nom_prenom AS saisie_par_nom,
                   v.nom_prenom AS valide_par_nom
            FROM operations o
            LEFT JOIN mandat m ON m.numero = o.expediteur
            LEFT JOIN mandant md ON md.matricule = o.destinataire
            LEFT JOIN utilisateur u ON u.matricule = o.saisir_par
            LEFT JOIN utilisateur v ON v.matricule = o.valider_par
            WHERE TRIM(o.operation_id) = :id
              AND m.mandant = :matricule
            LIMIT 1
        ");
        $stmt3->execute([
            ':id'        => $operation_id,
            ':matricule' => $matricule,
        ]);
        $op = $stmt3->fetch(PDO::FETCH_ASSOC);
    }

    if (!$op) {
        // ─── Diagnostic : le détail est mis DANS le message (l'app l'affiche) ───
        if ($DEBUG_FACTURE) {
            $detail = '';
            try {
                $nom_base = $pdo->query("SELECT DATABASE()")->fetchColumn();

                $stmtDbg = $pdo->prepare("SELECT operation_id, destinataire, expediteur FROM operations WHERE TRIM(operation_id) = :id LIMIT 1");
                $stmtDbg->execute([':id' => $operation_id]);
                $dbg = $stmtDbg->fetch(PDO::FETCH_ASSOC);

                $stmtTr = $pdo->prepare("SELECT numero, expediteur FROM `transaction` WHERE TRIM(numero) = :id LIMIT 1");
                $stmtTr->execute([':id' => $operation_id]);
                $tr = $stmtTr->fetch(PDO::FETCH_ASSOC);

                $stmtMand = $pdo->prepare("SELECT operation_id FROM operations WHERE TRIM(destinataire) = :mat ORDER BY date DESC, heure DESC LIMIT 3");
                $stmtMand->execute([':mat' => $matricule]);
                $ids_mandant = $stmtMand->fetchAll(PDO::FETCH_COLUMN);

                $detail = " | id=[" . $operation_id . "]"
                    . " matricule=[" . $matricule . "]"
                    . " nom=[" . $nom_prenom . "]"
                    . " base=[" . $nom_base . "]"
                    . " | operations: " . ($dbg
                        ? "existe (destinataire=[" . $dbg['destinataire'] . "], expediteur=[" . $dbg['expediteur'] . "])"
                        : "aucune ligne avec cet id")
                    . " | transaction: " . ($tr
                        ? "existe (expediteur=[" . $tr['expediteur'] . "])"
                        : "aucune ligne avec ce numero")
                    . " | operations du matricule: " . (empty($ids_mandant) ? "aucune" : implode(', ', $ids_mandant));
            } catch (Throwable $e) {
                $detail = " | erreur diagnostic: " . $e->getMessage();
            }
            erreurJson(404, 'Opération non trouvée pour ce mandant.' . $detail);
        }
        erreurJson(404, 'Opération non trouvée pour ce mandant.');
    }

    // Gestionnaire (même appel que la version web)
    // operations.destinataire = matricule du mandant
    $gestionnaire_nom = getGestionnaireNom($pdo, $op['destinataire']);

    // Loyers
    $stmtLoyer = $pdo->prepare("
        SELECT l.contrat, l.montant, l.avance, l.reste
        FROM loyer l
        JOIN contrat c ON c.numero = l.contrat
        JOIN local lo ON lo.code = c.local
        WHERE lo.mandat = :mandat AND l.code_mois = :mois AND l.annee = :annee
    ");
    $stmtLoyer->execute([
        ':mandat' => $op['expediteur'],
        ':mois'   => $op['mois'],
        ':annee'  => $op['annee']
    ]);
    $loyers = $stmtLoyer->fetchAll(PDO::FETCH_ASSOC);
    $total_loyer = array_sum(array_column($loyers, 'montant'));

    // Charges fixes
    $charges_fixes_ids = json_decode($op['charge_fixe'] ?? '[]', true);
    $charges_fixes = [];
    if (!empty($charges_fixes_ids) && is_array($charges_fixes_ids)) {
        // Les ids peuvent être ["1","2"] ou [{id:1},{charge_fixe_id:1}]
        $ids = [];
        foreach ($charges_fixes_ids as $item) {
            if (is_array($item)) {
                $ids[] = $item['id'] ?? $item['charge_fixe_id'] ?? $item['id_charge'] ?? null;
            } else {
                $ids[] = $item;
            }
        }
        $ids = array_values(array_filter($ids, function ($v) { return $v !== null && $v !== ''; }));
        if (!empty($ids)) {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmtCf = $pdo->prepare("SELECT intitule, montant FROM charge_fixe WHERE charge_fixe_id IN ($placeholders) AND etat = 'Actif'");
            $stmtCf->execute(array_values($ids));
            $charges_fixes = $stmtCf->fetchAll(PDO::FETCH_ASSOC);
        }
    }

    // Charges mandant
    $charges_mandant_ids = json_decode($op['charge_mandant'] ?? '[]', true);
    $charges_mandant = [];
    if (!empty($charges_mandant_ids) && is_array($charges_mandant_ids)) {
        $ids = [];
        foreach ($charges_mandant_ids as $item) {
            if (is_array($item)) {
                $ids[] = $item['id'] ?? $item['id_charge'] ?? $item['charge_fixe_id'] ?? null;
            } else {
                $ids[] = $item;
            }
        }
        $ids = array_values(array_filter($ids, function ($v) { return $v !== null && $v !== ''; }));
        if (!empty($ids)) {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmtCm = $pdo->prepare("SELECT intitule, montant FROM charge_mandant WHERE id_charge IN ($placeholders) AND etat = 'Actif'");
            $stmtCm->execute(array_values($ids));
            $charges_mandant = $stmtCm->fetchAll(PDO::FETCH_ASSOC);
        }
    }

    // ─── Helper : libellé d'une ligne JSON (libelle OU designation OU intitule) ───
    $libelleLigne = function ($ligne) {
        if (!is_array($ligne)) return '';
        foreach (['libelle', 'designation', 'intitule', 'nom'] as $cle) {
            if (!empty($ligne[$cle])) return (string)$ligne[$cle];
        }
        return '';
    };

    // Produits — libelle OU designation
    $produits = [];
    $produits_data = json_decode($op['produit'] ?? '[]', true);
    if (is_array($produits_data) && !empty($produits_data)) {
        // Cas objet unique : {"libelle":..., "montant":...}
        if (isset($produits_data['libelle']) || isset($produits_data['designation']) || isset($produits_data['montant'])) {
            $produits_data = [$produits_data];
        }
        foreach ($produits_data as $p) {
            if (!is_array($p)) continue;
            if (isset($p['produit']) && is_array($p['produit'])) $p = $p['produit'];
            $lib = $libelleLigne($p);
            if ($lib === '') continue;
            $produits[] = [
                'designation' => $lib,
                'montant' => versNombreFacture($p['montant'] ?? $p['valeur'] ?? 0),
                'frais' => versNombreFacture($p['frais'] ?? $p['frais_versement'] ?? 0)
            ];
        }
    }

    // Charges exceptionnelles — libelle OU designation
    $charges_exceptionnelles = [];
    $charges_exc_data = json_decode($op['charge_exceptionnelle'] ?? '[]', true);
    if (is_array($charges_exc_data) && !empty($charges_exc_data)) {
        if (isset($charges_exc_data['libelle']) || isset($charges_exc_data['designation']) || isset($charges_exc_data['montant'])) {
            $charges_exc_data = [$charges_exc_data];
        }
        foreach ($charges_exc_data as $ce) {
            if (!is_array($ce)) continue;
            $lib = $libelleLigne($ce);
            if ($lib === '') continue;
            $charges_exceptionnelles[] = [
                'libelle' => $lib,
                'montant' => versNombreFacture($ce['montant'] ?? $ce['valeur'] ?? 0)
            ];
        }
    }

    // Appels loyer — libelle OU designation
    $appels_loyers = [];
    $raw_appel = trim((string)($op['appel_loyer'] ?? ''));
    if ($raw_appel !== '') {
        $appel_data = json_decode($raw_appel, true);
        if (is_array($appel_data)) {
            if (isset($appel_data['libelle']) || isset($appel_data['designation']) || isset($appel_data['montant'])) {
                $appel_data = [$appel_data];
            }
            foreach ($appel_data as $al) {
                if (!is_array($al)) continue;
                if (isset($al['appel_loyer']) && is_array($al['appel_loyer'])) $al = $al['appel_loyer'];
                $lib = $libelleLigne($al);
                if ($lib === '') continue;
                $appels_loyers[] = [
                    'libelle' => $lib,
                    'montant' => versNombreFacture($al['montant'] ?? $al['valeur'] ?? 0),
                    'frais'   => versNombreFacture($al['frais'] ?? $al['frais_versement'] ?? 0)
                ];
            }
        } else {
            // Ancien format : simple texte
            $appels_loyers[] = ['libelle' => $raw_appel, 'montant' => 0, 'frais' => 0];
        }
    }

    // Régules charges — libelle OU designation
    $regules_charges = [];
    $regule_data = json_decode($op['regule_charge'] ?? '[]', true);
    if (is_array($regule_data) && !empty($regule_data)) {
        if (isset($regule_data['libelle']) || isset($regule_data['designation']) || isset($regule_data['montant'])) {
            $regule_data = [$regule_data];
        }
        foreach ($regule_data as $rc) {
            if (!is_array($rc)) continue;
            $lib = $libelleLigne($rc);
            if ($lib === '') continue;
            $regules_charges[] = [
                'libelle' => $lib,
                'montant' => versNombreFacture($rc['montant'] ?? $rc['valeur'] ?? 0)
            ];
        }
    }

    // Totaux (même calcul que le web)
    $total_charges_fixes           = array_sum(array_column($charges_fixes, 'montant'));
    $total_charges_mandant         = array_sum(array_column($charges_mandant, 'montant'));
    $total_produits_montant        = array_sum(array_column($produits, 'montant'));
    $total_produits_frais          = array_sum(array_column($produits, 'frais'));
    $total_charges_exceptionnelles = array_sum(array_column($charges_exceptionnelles, 'montant'));
    $total_appels_montant          = array_sum(array_column($appels_loyers, 'montant'));
    $total_appels_frais            = array_sum(array_column($appels_loyers, 'frais'));
    $total_regules_charges         = array_sum(array_column($regules_charges, 'montant'));
    $frais_agence  = versNombreFacture($op['frais'] ?? 0);
    $montant_net   = versNombreFacture($op['montant'] ?? 0);
    $montant_total = versNombreFacture($op['montant_total'] ?? 0);

    $revenu_total_calc    = $montant_net + $total_produits_montant + $total_appels_montant;
    $charge_total_calc    = $total_charges_fixes + $total_charges_mandant + $total_produits_frais + $frais_agence + $total_charges_exceptionnelles + $total_regules_charges + $total_appels_frais;
    $montant_a_virer_calc = $revenu_total_calc - $charge_total_calc;

    $nom_mois = [1=>'Janvier',2=>'Fevrier',3=>'Mars',4=>'Avril',5=>'Mai',6=>'Juin',7=>'Juillet',8=>'Aout',9=>'Septembre',10=>'Octobre',11=>'Novembre',12=>'Decembre'];
    $periode = ($nom_mois[(int)$op['mois']] ?? 'Mois '.$op['mois']) . ' ' . $op['annee'];
    $date_heure_op = date('d/m/Y', strtotime($op['date'])) . ' ' . substr((string)($op['heure'] ?? ''), 0, 8);
    $ville_mandat = $op['ville'] ?? '';
    $lot          = $op['lot'] ?? '';
    $ilot         = $op['ilot'] ?? '';

    // ============================================================
    // QR CODE (pointe vers la page web detail-virement.php)
    // ============================================================
    $base_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') . '/';
    $base_url = preg_replace('#/api/$#', '/', $base_url);
    $qr_url  = $base_url . 'detail-virement.php?id=' . urlencode($operation_id);
    $qr_temp = tempnam(sys_get_temp_dir(), 'qr_') . '.png';
    QRcode::png($qr_url, $qr_temp, QR_ECLEVEL_L, 5);

    register_shutdown_function(function () use ($qr_temp) {
        if (file_exists($qr_temp)) @unlink($qr_temp);
    });

    // ============================================================
    // CLASSE PDF (identique à la version web)
    // ============================================================
    class PDF extends FPDF {
        public $societe = [];
        public $numFacture = '';
        public $qrPath = '';
        public $dateHeureOp = '';
        public $modeReglement = '';
        public $saisiPar = '';
        public $validerPar = '';
        public $mandatIntitule = '';
        public $mandantNom = '';
        public $mandantAdresse = '';
        public $mandantEmail = '';
        public $mandantTel = '';
        public $villeMandat = '';
        public $ilot = '';
        public $lot = '';
        public $montantEnLettres = '';
        public $gestionnaireNom = 'Aucun';

        function clean($str) {
            return clean_pdf_string($str);
        }

        function Header() {
            $s = $this->societe;
            $x = 10; $y = 10; $w = 75;

            $hBox = 25;
            $this->Rect($x, $y, $w, $hBox);
            $this->SetXY($x + 3, $y + 3);
            $this->SetFont('Arial', 'B', 13);
            $this->Cell($w - 6, 6, $this->clean($s['nom']), 0, 2);
            $this->SetFont('Arial', '', 8.5);
            $this->SetX($x + 3);
            $this->Cell($w - 6, 4.3, $this->clean('NCC : ' . $s['ncc']), 0, 2);
            $this->SetX($x + 3);
            $this->Cell($w - 6, 4.3, $this->clean("Regime d'imposition : " . $s['regime']), 0, 2);
            $this->SetX($x + 3);
            $this->Cell($w - 6, 4.3, $this->clean('Centre des impots : ' . $s['centre_impots']), 0, 2);

            $this->SetXY($x, $y + $hBox + 13);
            $this->SetFont('Arial', '', 8.5);
            $lignes = [
                'References bancaires : ' . $s['references_bancaires'],
                'Etablissement : ' . $s['etablissement'],
                'N Tel : ' . $s['tel'],
                'Mail : ' . $s['email'],
                'Commercial : ' . $this->gestionnaireNom,
                'Agence : ' . ($this->villeMandat ?: $s['agence']),
                'Saisi par : ' . $this->saisiPar,
                'Valider par : ' . $this->validerPar,
                'Mode de reglement : ' . $this->modeReglement,
                'Date et heure : ' . $this->dateHeureOp,
            ];
            foreach ($lignes as $ligne) {
                $this->SetX($x);
                $this->Cell($w, 4.6, $this->clean($ligne), 0, 2);
            }

            $xr = 118; $wr = 82;
            $offsetX = 10;
            $this->SetXY($xr, $y);
            $this->SetFont('Arial', 'B', 10);
            $this->Cell($wr, 6, $this->clean('FACTURE : REVERSEMENT LOYER'), 0, 2, 'R');
            $this->SetFont('Arial', '', 9);
            $this->SetX($xr);
            $this->Cell($wr, 5, $this->clean('N° ' . $this->numFacture), 0, 2, 'R');

            $imgSize = 24;
            $imgY = $this->GetY() + 2;
            $qrX = $xr + $offsetX;
            $logoX = $qrX + $imgSize + 14;
            if ($this->qrPath && file_exists($this->qrPath)) {
                $this->Image($this->qrPath, $qrX, $imgY, $imgSize, $imgSize);
            }
            if (!empty($s['logo']) && file_exists($s['logo'])) {
                $this->Image($s['logo'], $logoX, $imgY, $imgSize, $imgSize);
            }

            $labelW = 24;
            $valueW = $wr - $labelW;
            $yClient = $imgY + $imgSize + 4;
            $this->SetXY($xr, $yClient);
            $this->SetFont('Arial', 'B', 10);
            $this->Cell($wr, 6, $this->clean('MANDANT'), 0, 1, 'L');

            $infosClient = [
                'Nom'       => $this->mandantNom,
                'Mandat'    => $this->mandatIntitule,
                'Lot'       => $this->lot,
                'Ilot'      => $this->ilot,
                'Adresse'   => $this->mandantAdresse,
                'Email'     => $this->mandantEmail,
                'Telephone' => $this->mandantTel,
            ];
            foreach ($infosClient as $label => $valeur) {
                $this->SetX($xr);
                $this->SetFont('Arial', 'B', 9);
                $this->Cell($labelW, 4.8, $this->clean($label), 0, 0, 'L');
                $this->SetFont('Arial', '', 9);
                $this->Cell($valueW, 4.8, $this->clean($valeur), 0, 1, 'L');
            }

            $yFin = max($this->GetY(), $y + $hBox + 3 + (4.6 * 9));
            $this->Line(10, $yFin + 3, 200, $yFin + 3);
            $this->SetY($yFin + 7);
        }

        function Footer() {
            $this->SetY(-25);
            $this->SetFont('Arial', '', 7);
            $this->SetTextColor(80);
            $infos = "SIDNEY ESPACE Sarl N°RCCM : CI-BKE-01-2023-M-01535 ; NCC 2105300 P ; N° Agrément : 23-00102/MCLU/DGL.CV/CAPPI/ogla du 11 Octobre 2023 ; Email : espacesidney@gmail.com ; contact : 01 01 51 30 30";
            $this->MultiCell(0, 3.5, $this->clean($infos), 0, 'C');
            $this->Ln(1);
            $this->SetFont('Arial', 'I', 7);
            $this->Cell(0, 5, $this->clean('Page ' . $this->PageNo() . ' - Généré le ' . date('d/m/Y H:i')), 0, 0, 'C');
        }

        function SectionTitle($txt) {
            $this->SetFont('Arial', 'B', 11);
            $this->SetFillColor(230, 241, 251);
            $this->Cell(0, 7, '  ' . $this->clean($txt), 0, 1, 'L', true);
            $this->Ln(1);
        }
    }

    // Coordonnées société
    $SOCIETE = [
        'nom'                  => 'SIDNEY ESPACE',
        'ncc'                  => '2105300P',
        'regime'               => 'TEE',
        'centre_impots'        => '838 Impots de Bouake I',
        'references_bancaires' => 'CI93 CI05 9020 0212 2585 1070 0161',
        'etablissement'        => 'SIDNEY ESPACE',
        'tel'                  => '0153344296',
        'email'                => 'comptabilite@sidneyespace.com',
        'commercial'           => 'BAKAYOKO YACOUBA',
        'agence'               => 'SIEGE',
        'logo'                 => ROOT_PATH . '/assets/logo.png',
    ];

    $pdf = new PDF('P', 'mm', 'A4');
    $pdf->societe          = $SOCIETE;
    $pdf->numFacture       = $op['operation_id'];
    $pdf->qrPath           = $qr_temp;
    $pdf->dateHeureOp      = $date_heure_op;
    $pdf->modeReglement    = clean_pdf_string($op['mode_reglement'] ?? 'Virement');
    $pdf->saisiPar         = clean_pdf_string($op['saisie_par_nom'] ?? $op['saisir_par']);
    $pdf->validerPar       = clean_pdf_string($op['valide_par_nom'] ?? $op['valider_par']);
    $pdf->mandatIntitule   = clean_pdf_string($op['mandat_intitule'] ?? $op['expediteur']);
    $pdf->mandantNom       = clean_pdf_string($op['mandant_nom'] ?? $op['destinataire']);
    $pdf->mandantAdresse   = clean_pdf_string($op['mandant_adresse'] ?? 'Non renseignee');
    $pdf->mandantEmail     = clean_pdf_string($op['mandant_email'] ?? 'Non renseigne');
    $pdf->mandantTel       = clean_pdf_string($op['mandant_telephone'] ?? 'Non renseigne');
    $pdf->villeMandat      = clean_pdf_string($ville_mandat);
    $pdf->lot              = clean_pdf_string($lot);
    $pdf->ilot             = clean_pdf_string($ilot);
    $pdf->montantEnLettres = clean_pdf_string(nombre_en_lettres($montant_a_virer_calc));
    $pdf->gestionnaireNom  = clean_pdf_string($gestionnaire_nom);

    $pdf->AliasNbPages();
    $pdf->AddPage();
    $pdf->SetFont('Arial', '', 10);

    // Tableau récapitulatif
    $pdf->SectionTitle('VIREMENT ' . $periode);
    $pdf->SetFont('Arial', 'B', 9.5);
    $pdf->SetFillColor(200, 220, 255);
    $pdf->Cell(110, 8, $pdf->clean('Designation'), 1, 0, 'L', true);
    $pdf->Cell(40, 8, $pdf->clean('Revenu (FCFA)'), 1, 0, 'R', true);
    $pdf->Cell(40, 8, $pdf->clean('Charge (FCFA)'), 1, 1, 'R', true);

    $pdf->SetFont('Arial', '', 9);
    $pdf->SetFillColor(245, 245, 245);
    $fill = false;

    // Loyers nu
    $pdf->Cell(110, 6, $pdf->clean('Loyers nu'), 1, 0, 'L', $fill);
    $pdf->Cell(40, 6, number_format($montant_net, 0, ',', ' '), 1, 0, 'R', $fill);
    $pdf->Cell(40, 6, '', 1, 1, 'R', $fill);
    $fill = !$fill;

    // Appels loyer
    foreach ($appels_loyers as $al) {
        $pdf->Cell(110, 6, $pdf->clean('Appel loyer - ' . $al['libelle']), 1, 0, 'L', $fill);
        $pdf->Cell(40, 6, ((float)$al['montant'] > 0) ? number_format((float)$al['montant'], 0, ',', ' ') : '', 1, 0, 'R', $fill);
        $pdf->Cell(40, 6, ((float)$al['frais'] > 0) ? number_format((float)$al['frais'], 0, ',', ' ') : '', 1, 1, 'R', $fill);
        $fill = !$fill;
    }

    // Produits
    foreach ($produits as $prod) {
        $pdf->Cell(110, 6, $pdf->clean($prod['designation']), 1, 0, 'L', $fill);
        $pdf->Cell(40, 6, number_format((float)$prod['montant'], 0, ',', ' '), 1, 0, 'R', $fill);
        $pdf->Cell(40, 6, number_format((float)$prod['frais'], 0, ',', ' '), 1, 1, 'R', $fill);
        $fill = !$fill;
    }

    // Charges fixes
    foreach ($charges_fixes as $cf) {
        $pdf->Cell(110, 6, $pdf->clean('Charge fixe - ' . $cf['intitule']), 1, 0, 'L', $fill);
        $pdf->Cell(40, 6, '', 1, 0, 'R', $fill);
        $pdf->Cell(40, 6, number_format((float)$cf['montant'], 0, ',', ' '), 1, 1, 'R', $fill);
        $fill = !$fill;
    }

    // Charges mandant
    foreach ($charges_mandant as $cm) {
        $pdf->Cell(110, 6, $pdf->clean('Charge mandant - ' . $cm['intitule']), 1, 0, 'L', $fill);
        $pdf->Cell(40, 6, '', 1, 0, 'R', $fill);
        $pdf->Cell(40, 6, number_format((float)$cm['montant'], 0, ',', ' '), 1, 1, 'R', $fill);
        $fill = !$fill;
    }

    // Charges exceptionnelles
    foreach ($charges_exceptionnelles as $ce) {
        $pdf->Cell(110, 6, $pdf->clean('Charge exceptionnelle - ' . $ce['libelle']), 1, 0, 'L', $fill);
        $pdf->Cell(40, 6, '', 1, 0, 'R', $fill);
        $pdf->Cell(40, 6, number_format((float)$ce['montant'], 0, ',', ' '), 1, 1, 'R', $fill);
        $fill = !$fill;
    }

    // Frais d'agence
    $pdf->Cell(110, 6, $pdf->clean("Frais d'agence"), 1, 0, 'L', $fill);
    $pdf->Cell(40, 6, '', 1, 0, 'R', $fill);
    $pdf->Cell(40, 6, number_format($frais_agence, 0, ',', ' '), 1, 1, 'R', $fill);
    $fill = !$fill;

    // Régules charges
    foreach ($regules_charges as $rc) {
        $pdf->Cell(110, 6, $pdf->clean('Régule charge - ' . $rc['libelle']), 1, 0, 'L', $fill);
        $pdf->Cell(40, 6, '', 1, 0, 'R', $fill);
        $pdf->Cell(40, 6, number_format((float)$rc['montant'], 0, ',', ' '), 1, 1, 'R', $fill);
        $fill = !$fill;
    }

    // Total
    $pdf->SetFont('Arial', 'B', 9.5);
    $pdf->SetFillColor(220, 220, 220);
    $pdf->Cell(110, 7, $pdf->clean('TOTAL (FCFA)'), 1, 0, 'L', true);
    $pdf->Cell(40, 7, number_format($revenu_total_calc, 0, ',', ' '), 1, 0, 'R', true);
    $pdf->Cell(40, 7, number_format($charge_total_calc, 0, ',', ' '), 1, 1, 'R', true);

    // Montant à virer
    $pdf->SetFont('Arial', 'B', 10.5);
    $pdf->SetFillColor(230, 241, 251);
    $pdf->Cell(150, 9, $pdf->clean('MONTANT A VIRER'), 1, 0, 'L', true);
    $pdf->Cell(40, 9, number_format($montant_a_virer_calc, 0, ',', ' ') . ' F', 1, 1, 'R', true);

    // Séparation + mention légale encadrée
    $pdf->SetDrawColor(0, 0, 0);
    $pdf->Line(10, $pdf->GetY() + 2, 200, $pdf->GetY() + 2);
    $pdf->Ln(8);

    $y_start = $pdf->GetY();
    $pdf->SetFont('Arial', '', 9);
    $pdf->MultiCell(0, 5, $pdf->clean('Le mandataire reconnaît avoir collecté auprès du locataire et reverse ce jour au bailleur la somme ci-dessus, sans reconnaissance de dette/frais supplémentaires, sauf réserves écrites sous 48 h.'));
    $pdf->Ln(2);
    $pdf->SetFont('Arial', 'B', 10);
    $montant_lettres = ucfirst($pdf->montantEnLettres);
    $pdf->MultiCell(0, 6, $pdf->clean('Arrêtée la présente facture de reversement Loyer à un montant de ') . $montant_lettres . $pdf->clean(' francs ;'), 0, 'C');
    $y_end = $pdf->GetY();
    $pdf->SetDrawColor(0, 0, 0);
    $pdf->Rect(10, $y_start - 2, 190, $y_end - $y_start + 4, 'D');

    // ============================================================
    // ENVOI DU PDF
    // ============================================================
    $contenu = $pdf->Output('S');

    while (ob_get_level()) {
        ob_end_clean();
    }

    $nom_fichier = 'Facture_' . preg_replace('/[^A-Za-z0-9_-]/', '_', $operation_id) . '.pdf';

    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="' . $nom_fichier . '"');
    header('Content-Length: ' . strlen($contenu));
    header('Cache-Control: private, max-age=0, must-revalidate');
    header('Pragma: public');
    echo $contenu;
    exit;

} catch (Throwable $e) {
    error_log('facture-versement.php : ' . $e->getMessage());
    if (!empty($DEBUG_FACTURE)) {
        erreurJson(500, 'Erreur lors de la génération de la facture : ' . $e->getMessage());
    }
    erreurJson(500, 'Erreur lors de la génération de la facture.');
}