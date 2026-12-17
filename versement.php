<?php
header("Content-Type: application/json; charset=utf-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

try {
    require_once __DIR__ . "/../database/base.php";

    if (!isset($conn) && isset($pdo)) {
        $conn = $pdo;
    }

    if (!isset($conn)) {
        echo json_encode(["success" => false, "message" => "Connexion BDD introuvable"], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $matricule = trim($_GET['matricule'] ?? '');
    $nom_prenom = trim($_GET['nom_prenom'] ?? '');

    if (empty($matricule) && empty($nom_prenom)) {
        echo json_encode(["success" => false, "message" => "Matricule du mandant requis"], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // ─── Tous les versements : toutes les transactions Succes du mandant ───
    // transaction.numero = operations.operation_id
    // La 1ère ligne = dernier versement (ORDER BY date DESC)
    $stmt = $conn->prepare("
        SELECT
            transaction.numero,
            transaction.date,
            transaction.heure,
            transaction.montant,
            transaction.frais,
            transaction.montant_total,
            transaction.type,
            transaction.expediteur,
            transaction.destinataire,
            transaction.mode_reglement,
            transaction.numero_reglement,
            transaction.valider_par,
            transaction.objet,
            transaction.etat,
            operations.mois,
            operations.annee
        FROM transaction
        LEFT JOIN operations ON operations.operation_id = transaction.numero
        WHERE (transaction.destinataire = :matricule OR transaction.destinataire = :nom)
        AND LOWER(TRIM(transaction.etat)) = 'succes'
        ORDER BY transaction.date DESC, transaction.heure DESC
    ");
    $stmt->bindParam(":matricule", $matricule);
    $stmt->bindParam(":nom", $nom_prenom);
    $stmt->execute();
    $rows = $stmt->fetchAll();

    // ─── Mois en français : "Novembre 2026" ───
    $mois_fr = [
        1 => "Janvier",
        2 => "Février",
        3 => "Mars",
        4 => "Avril",
        5 => "Mai",
        6 => "Juin",
        7 => "Juillet",
        8 => "Août",
        9 => "Septembre",
        10 => "Octobre",
        11 => "Novembre",
        12 => "Décembre"
    ];

    $mois_map = [
        "1" => 1, "01" => 1, "janvier" => 1, "janv" => 1, "jan" => 1, "january" => 1,
        "2" => 2, "02" => 2, "fevrier" => 2, "fevr" => 2, "fev" => 2, "february" => 2,
        "3" => 3, "03" => 3, "mars" => 3, "mar" => 3, "march" => 3,
        "4" => 4, "04" => 4, "avril" => 4, "avr" => 4, "apr" => 4, "april" => 4,
        "5" => 5, "05" => 5, "mai" => 5, "may" => 5,
        "6" => 6, "06" => 6, "juin" => 6, "june" => 6,
        "7" => 7, "07" => 7, "juillet" => 7, "juil" => 7, "jul" => 7, "july" => 7,
        "8" => 8, "08" => 8, "aout" => 8, "aou" => 8, "aug" => 8, "august" => 8,
        "9" => 9, "09" => 9, "septembre" => 9, "sept" => 9, "sep" => 9, "september" => 9,
        "10" => 10, "octobre" => 10, "oct" => 10, "october" => 10,
        "11" => 11, "novembre" => 11, "nov" => 11, "november" => 11,
        "12" => 12, "decembre" => 12, "dec" => 12, "december" => 12
    ];

    $versements = [];
    $total_verse = 0;

    foreach ($rows as $row) {
        $mois_brut = trim((string)($row['mois'] ?? ''));
        $annee_brute = trim((string)($row['annee'] ?? ''));
        $objet_brut = trim((string)($row['objet'] ?? ''));

        $mois_cle = strtolower($mois_brut);
        $mois_cle = str_replace(["é", "è", "ê", "à", "ù", "û", "ô", "î", "ï"], ["e", "e", "e", "a", "u", "u", "o", "i", "i"], $mois_cle);

        $mois_num = 0;
        if (isset($mois_map[$mois_cle])) {
            $mois_num = $mois_map[$mois_cle];
        }

        if ($mois_num === 0 && $objet_brut !== "") {
            $objet_cle = strtolower($objet_brut);
            $objet_cle = str_replace(["é", "è", "ê", "à"], ["e", "e", "e", "a"], $objet_cle);
            foreach ($mois_map as $cle => $num) {
                if ($cle !== "" && strpos($objet_cle, (string)$cle) !== false && !is_numeric($cle)) {
                    $mois_num = $num;
                    break;
                }
            }
            if ($annee_brute === "" && preg_match("/(20\d{2})/", $objet_brut, $m)) {
                $annee_brute = $m[1];
            }
        }

        if ($mois_num > 0 && $annee_brute !== "") {
            $periode = $mois_fr[$mois_num] . " " . $annee_brute;
        } elseif ($mois_num > 0) {
            $periode = $mois_fr[$mois_num];
        } else {
            $periode = $objet_brut;
        }

        $total_verse += (float)$row['montant_total'];

        $versements[] = [
            "numero" => $row['numero'],
            "operation_id" => $row['numero'],
            "date" => $row['date'],
            "heure" => $row['heure'],
            "montant" => $row['montant'],
            "frais" => $row['frais'],
            "montant_total" => $row['montant_total'],
            "montant_verse" => $row['montant_total'],
            "type" => $row['type'],
            "expediteur" => $row['expediteur'],
            "destinataire" => $row['destinataire'],
            "mode_reglement" => $row['mode_reglement'],
            "numero_reglement" => $row['numero_reglement'],
            "objet" => $row['objet'],
            "periode" => $periode,
            "mois" => $row['mois'],
            "annee" => $row['annee'],
            "etat" => $row['etat']
        ];
    }

    echo json_encode([
        "success" => true,
        // Pour accueil.js : dernier versement
        "versement" => count($versements) > 0 ? $versements[0] : null,
        // Pour versement.js : tous les versements
        "versements" => $versements,
        "total_versements" => count($versements),
        "total_verse" => $total_verse
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Erreur serveur",
        "error" => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}