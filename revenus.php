<?php
header("Content-Type: application/json; charset=utf-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

ini_set('display_errors', '0');
error_reporting(E_ALL);

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

/* ════════════════════════════════════════════════════════════
   FONCTIONS : lecture des colonnes JSON de `operations`
   ════════════════════════════════════════════════════════════ */

// "50 000" ou "50000,50" -> 50000 / 50000.5
function versNombre($valeur)
{
    $valeur = str_replace([' ', "\xC2\xA0"], '', (string)$valeur);
    $valeur = str_replace(',', '.', $valeur);
    return is_numeric($valeur) ? (float)$valeur : 0;
}

// Décodage d'une colonne JSON -> toujours une liste
function jsonEnListe($json)
{
    if ($json === null || $json === '') return [];
    $data = json_decode((string)$json, true);
    if ($data === null) return [(string)$json];
    if (!is_array($data)) return [(string)$data];
    if (isset($data['libelle']) || isset($data['intitule']) || isset($data['montant']) || isset($data['id'])) {
        return [$data];
    }
    return array_values($data);
}

// Liste JSON { libelle, montant, frais } -> [ { libelle, montant, frais, total } ]
// ─── RÈGLE : les frais se DÉDUISENT : total = montant - frais ───
// Produit / Appel loyer : libelle + montant + frais
// Charge exceptionnelle / Regule charge : libelle + montant (frais = 0 si absent)
function lignesLibelleMontantFrais($json)
{
    $resultat = [];
    foreach (jsonEnListe($json) as $ligne) {
        if (!is_array($ligne)) continue;

        if (isset($ligne['produit']) && is_array($ligne['produit'])) $ligne = $ligne['produit'];
        if (isset($ligne['appel_loyer']) && is_array($ligne['appel_loyer'])) $ligne = $ligne['appel_loyer'];

        $libelle = trim((string)($ligne['libelle'] ?? $ligne['intitule'] ?? $ligne['nom'] ?? $ligne['designation'] ?? ''));
        $montant = versNombre($ligne['montant'] ?? $ligne['valeur'] ?? $ligne['montant_total'] ?? 0);
        $frais   = versNombre($ligne['frais'] ?? $ligne['frais_versement'] ?? 0);

        if ($libelle === '' && $montant == 0 && $frais == 0) continue;
        if ($libelle === '') $libelle = 'Sans libellé';

        $resultat[] = [
            "libelle" => $libelle,
            "montant" => $montant,
            "frais"   => $frais,
            "total"   => $montant - $frais, // ← FRAIS DÉDUITS, pas ajoutés
        ];
    }
    return $resultat;
}

// Liste JSON d'id -> [ { id, libelle, montant, frais, total } ]
function lignesParIds($json, $parId)
{
    $resultat = [];
    foreach (jsonEnListe($json) as $item) {
        $id = '';
        if (is_string($item) || is_numeric($item)) {
            $id = (string)$item;
        } elseif (is_array($item)) {
            $id = (string)($item['id'] ?? $item['charge_fixe_id'] ?? $item['id_charge'] ?? '');
        }
        if ($id === '') continue;
        if (!isset($parId[$id])) continue;
        $resultat[] = [
            "id" => $id,
            "libelle" => $parId[$id]["libelle"],
            "montant" => $parId[$id]["montant"],
            "frais" => 0,
            "total" => $parId[$id]["montant"],
        ];
    }
    return $resultat;
}

// Somme des "total" (montant - frais) d'une liste
function totalLignes($lignes)
{
    $total = 0;
    foreach ($lignes as $l) $total += (float)($l["total"] ?? $l["montant"] ?? 0);
    return $total;
}

try {
    require_once __DIR__ . "/../database/base.php";

    if (!isset($conn) && isset($pdo)) $conn = $pdo;
    if (!isset($conn)) {
        echo json_encode(["success" => false, "message" => "Connexion BDD introuvable"], JSON_UNESCAPED_UNICODE);
        exit;
    }

    /* ════════════════════════════════════════════════════════════
       1. PARAMÈTRES
       ════════════════════════════════════════════════════════════ */

    $matricule  = trim($_GET['matricule'] ?? '');
    $nom_prenom = trim($_GET['nom_prenom'] ?? '');
    $periode    = trim($_GET['periode'] ?? date("Y-m"));
    $onglet     = strtolower(trim($_GET['onglet'] ?? 'mois'));

    $mandant = $matricule !== '' ? $matricule : $nom_prenom;
    if ($mandant === '') {
        echo json_encode(["success" => false, "message" => "Matricule du mandant requis"], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if (!preg_match('/^(\d{4})-(\d{1,2})$/', $periode, $m)) {
        echo json_encode(["success" => false, "message" => "Période invalide"], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $annee = (int)$m[1];
    $mois  = (int)$m[2];
    if ($mois < 1 || $mois > 12) {
        echo json_encode(["success" => false, "message" => "Période invalide"], JSON_UNESCAPED_UNICODE);
        exit;
    }

    /* ════════════════════════════════════════════════════════════
       2. MOIS À CALCULER SELON L'ONGLET
       ════════════════════════════════════════════════════════════ */

    $noms_affichage = [
        1 => "Janvier", 2 => "Février", 3 => "Mars", 4 => "Avril",
        5 => "Mai", 6 => "Juin", 7 => "Juillet", 8 => "Août",
        9 => "Septembre", 10 => "Octobre", 11 => "Novembre", 12 => "Décembre"
    ];
    $noms_base = [
        1 => "Janvier", 2 => "Fevrier", 3 => "Mars", 4 => "Avril",
        5 => "Mai", 6 => "Juin", 7 => "Juillet", 8 => "Aout",
        9 => "Septembre", 10 => "Octobre", 11 => "Novembre", 12 => "Decembre"
    ];

    $mois_a_calculer = [];
    if ($onglet === 'trimestre') {
        for ($i = 2; $i >= 0; $i--) {
            $date = mktime(0, 0, 0, $mois - $i, 1, $annee);
            $mois_a_calculer[] = ["numero" => (int)date("n", $date), "annee" => (int)date("Y", $date)];
        }
        $periode_label = strtolower($noms_affichage[$mois_a_calculer[0]["numero"]]) . " - "
            . strtolower($noms_affichage[$mois_a_calculer[2]["numero"]]) . " " . $mois_a_calculer[2]["annee"];
    } elseif ($onglet === 'annee') {
        for ($i = 1; $i <= 12; $i++) $mois_a_calculer[] = ["numero" => $i, "annee" => $annee];
        $periode_label = "année " . $annee;
    } else {
        $onglet = 'mois';
        $mois_a_calculer[] = ["numero" => $mois, "annee" => $annee];
        $periode_label = strtolower($noms_affichage[$mois]) . " " . $annee;
    }

    /* ════════════════════════════════════════════════════════════
       3. TOUS LES MANDATS DU MANDANT
       ════════════════════════════════════════════════════════════ */

    $stmt = $conn->prepare("
        SELECT numero, intitule, ville, quartier
        FROM mandat
        WHERE mandant = :mandant
        ORDER BY intitule ASC
    ");
    $stmt->execute([":mandant" => $mandant]);
    $mandats = $stmt->fetchAll(PDO::FETCH_ASSOC);

    /* ════════════════════════════════════════════════════════════
       4. TABLES DE RÉFÉRENCE pour charge_fixe / charge_mandant (par id)
       ════════════════════════════════════════════════════════════ */

    $charges_fixes_par_id = [];
    foreach ($conn->query("SELECT charge_fixe_id, intitule, montant FROM charge_fixe")->fetchAll(PDO::FETCH_ASSOC) as $c) {
        $charges_fixes_par_id[$c['charge_fixe_id']] = [
            "libelle" => $c['intitule'],
            "montant" => versNombre($c['montant']),
        ];
    }

    $charges_mandant_par_id = [];
    foreach ($conn->query("SELECT id_charge, intitule, montant FROM charge_mandant")->fetchAll(PDO::FETCH_ASSOC) as $c) {
        $charges_mandant_par_id[$c['id_charge']] = [
            "libelle" => $c['intitule'],
            "montant" => versNombre($c['montant']),
        ];
    }

    /* ════════════════════════════════════════════════════════════
       5. REQUÊTES PRÉPARÉES
       ════════════════════════════════════════════════════════════ */

    $stmt_attendu = $conn->prepare("
        SELECT COALESCE(SUM(
            CAST(REPLACE(REPLACE(IFNULL(NULLIF(TRIM(ly.montant), ''), '0'), ' ', ''), ',', '.') AS DECIMAL(15,2))
        ), 0) AS total
        FROM loyer ly
        INNER JOIN `local` lo ON lo.code = ly.`local`
        WHERE lo.mandat = :mandat
        AND ly.mois = :mois
        AND ly.annee = :annee
    ");

    $stmt_paye = $conn->prepare("
        SELECT COALESCE(SUM(
            CAST(REPLACE(REPLACE(IFNULL(NULLIF(TRIM(ly.avance), ''), '0'), ' ', ''), ',', '.') AS DECIMAL(15,2))
        ), 0) AS total
        FROM loyer ly
        INNER JOIN contrat c ON c.numero = ly.contrat
        INNER JOIN `local` lo ON lo.code = c.`local`
        WHERE lo.mandat = :mandat
        AND ly.mois = :mois
        AND ly.annee = :annee
    ");

    $stmt_versement = $conn->prepare("
        SELECT
            COALESCE(SUM(
                CAST(REPLACE(REPLACE(IFNULL(NULLIF(TRIM(t.montant), ''), '0'), ' ', ''), ',', '.') AS DECIMAL(15,2))
            ), 0) AS total_versement,
            COALESCE(SUM(
                CAST(REPLACE(REPLACE(IFNULL(NULLIF(TRIM(t.frais), ''), '0'), ' ', ''), ',', '.') AS DECIMAL(15,2))
            ), 0) AS total_frais
        FROM `transaction` t
        WHERE t.expediteur = :mandat
        AND t.etat = 'Succes'
        AND REPLACE(t.objet, ' ', '') = :objet
    ");

    $stmt_operations = $conn->prepare("
        SELECT o.appel_loyer, o.regule_charge
        FROM `transaction` t
        INNER JOIN operations o ON o.operation_id = t.numero
        WHERE t.expediteur = :mandat
        AND t.etat = 'Succes'
        AND CAST(o.mois AS UNSIGNED) = :mois
        AND o.annee = :annee
    ");

    /* ════════════════════════════════════════════════════════════
       6. CALCUL POUR CHAQUE MANDAT
       ════════════════════════════════════════════════════════════ */

    $resultat = [];
    $total_attendu = 0; $total_paye = 0; $total_impaye = 0;
    $total_versement = 0; $total_frais = 0;

    foreach ($mandats as $mandat) {
        $numero_mandat = $mandat['numero'];
        $attendu = 0; $paye = 0; $impaye = 0; $versement = 0; $frais = 0;

        foreach ($mois_a_calculer as $periode_calcul) {
            $numero_mois = $periode_calcul["numero"];
            $annee_calcul = $periode_calcul["annee"];
            $nom_mois = $noms_base[$numero_mois];

            $stmt_attendu->execute([":mandat" => $numero_mandat, ":mois" => $nom_mois, ":annee" => (string)$annee_calcul]);
            $attendu_mois = (float)$stmt_attendu->fetchColumn();

            $stmt_paye->execute([":mandat" => $numero_mandat, ":mois" => $nom_mois, ":annee" => (string)$annee_calcul]);
            $paye_mois = (float)$stmt_paye->fetchColumn();

            $attendu += $attendu_mois;
            $paye += $paye_mois;
            $impaye += max(0, $attendu_mois - $paye_mois);

            $stmt_versement->execute([":mandat" => $numero_mandat, ":objet" => $nom_mois . $annee_calcul]);
            $ligne = $stmt_versement->fetch(PDO::FETCH_ASSOC);
            $versement += (float)$ligne["total_versement"];
            $frais += (float)$ligne["total_frais"];

            // Appel loyer (montant - frais) - Régule charge (montant - frais)
            $stmt_operations->execute([":mandat" => $numero_mandat, ":mois" => $numero_mois, ":annee" => (string)$annee_calcul]);
            foreach ($stmt_operations->fetchAll(PDO::FETCH_ASSOC) as $operation) {
                $versement += totalLignes(lignesLibelleMontantFrais($operation["appel_loyer"]));
                $versement -= totalLignes(lignesLibelleMontantFrais($operation["regule_charge"]));
            }
        }

        $resultat[] = [
            "numero" => $numero_mandat,
            "intitule" => $mandat['intitule'],
            "ville" => $mandat['ville'],
            "quartier" => $mandat['quartier'],
            "attendu" => $attendu,
            "paye" => $paye,
            "impaye" => $impaye,
            "versement" => $versement,
            "frais" => $frais
        ];

        $total_attendu += $attendu; $total_paye += $paye; $total_impaye += $impaye;
        $total_versement += $versement; $total_frais += $frais;
    }

    $taux_recouvrement = $total_attendu > 0 ? round(($total_paye / $total_attendu) * 100, 1) : 0;

    /* ════════════════════════════════════════════════════════════
       7. HISTORIQUE : 5 derniers versements + DÉTAIL de l'opération
       operations.expediteur = numero du mandat
       operations.destinataire = matricule du mandant
       ════════════════════════════════════════════════════════════ */

    $stmt_historique = $conn->prepare("
        SELECT
            t.numero,
            t.date,
            t.objet,
            t.montant,
            t.frais,
            t.montant_total,
            mandat.numero AS numero_mandat,
            mandat.intitule AS intitule_mandat
        FROM `transaction` t
        INNER JOIN mandat ON mandat.numero = t.expediteur
        WHERE mandat.mandant = :mandant
        AND t.etat = 'Succes'
        ORDER BY t.date DESC, t.heure DESC
        LIMIT 5
    ");
    $stmt_historique->execute([":mandant" => $mandant]);
    $lignes_historique = $stmt_historique->fetchAll(PDO::FETCH_ASSOC);

    $stmt_operation = $conn->prepare("
        SELECT
            o.charge_fixe,
            o.charge_mandant,
            o.produit,
            o.charge_exceptionnelle,
            o.appel_loyer,
            o.regule_charge
        FROM operations o
        WHERE o.operation_id = :operation_id
        AND o.expediteur = :mandat
        AND o.destinataire = :mandant
        LIMIT 1
    ");

    $historique = [];
    foreach ($lignes_historique as $h) {
        $stmt_operation->execute([
            ":operation_id" => $h['numero'],
            ":mandat" => $h['numero_mandat'],
            ":mandant" => $mandant,
        ]);
        $op = $stmt_operation->fetch(PDO::FETCH_ASSOC) ?: [];

        $charges_fixes = lignesParIds($op["charge_fixe"] ?? null, $charges_fixes_par_id);
        $charges_mandant = lignesParIds($op["charge_mandant"] ?? null, $charges_mandant_par_id);
        $produits = lignesLibelleMontantFrais($op["produit"] ?? null);
        $charges_exceptionnelles = lignesLibelleMontantFrais($op["charge_exceptionnelle"] ?? null);
        $appels_loyer = lignesLibelleMontantFrais($op["appel_loyer"] ?? null);
        $regules_charge = lignesLibelleMontantFrais($op["regule_charge"] ?? null);

        $historique[] = [
            "numero" => $h['numero'],
            "date" => date("d/m/Y", strtotime($h['date'])),
            "objet" => $h['objet'],
            "montant" => versNombre($h['montant']),
            "frais" => versNombre($h['frais']),
            "montant_total" => versNombre($h['montant_total']),
            "numero_mandat" => $h['numero_mandat'],
            "intitule_mandat" => $h['intitule_mandat'],
            "detail" => [
                "charge_fixe" => $charges_fixes,
                "charge_mandant" => $charges_mandant,
                "produit" => $produits,
                "charge_exceptionnelle" => $charges_exceptionnelles,
                "appel_loyer" => $appels_loyer,
                "regule_charge" => $regules_charge,
                "total_charge_fixe" => totalLignes($charges_fixes),
                "total_charge_mandant" => totalLignes($charges_mandant),
                "total_produit" => totalLignes($produits),
                "total_charge_exceptionnelle" => totalLignes($charges_exceptionnelles),
                "total_appel_loyer" => totalLignes($appels_loyer),
                "total_regule_charge" => totalLignes($regules_charge),
            ],
        ];
    }

    /* ════════════════════════════════════════════════════════════
       8. RÉPONSE JSON
       ════════════════════════════════════════════════════════════ */

    echo json_encode([
        "success" => true,
        "periode" => $periode,
        "periode_label" => $periode_label,
        "onglet" => $onglet,
        "revenus" => [
            "periode" => $periode,
            "periode_label" => $periode_label,
            "onglet" => $onglet,
            "nombre_mandats" => count($resultat),
            "total_attendu" => $total_attendu,
            "total_paye" => $total_paye,
            "total_impaye" => $total_impaye,
            "total_versement" => $total_versement,
            "total_frais" => $total_frais,
            "taux_recouvrement" => $taux_recouvrement,
            "mandats" => $resultat,
            "versements" => $historique
        ]
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Erreur serveur",
        "error" => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}