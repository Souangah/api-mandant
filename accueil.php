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
    // Période : "2026-12" ou "12-2026"
    $periode = trim($_GET['periode'] ?? date("Y-m"));

    if (empty($matricule) && empty($nom_prenom)) {
        echo json_encode(["success" => false, "message" => "Matricule du mandant requis"], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // ─── 1. Nombre de mandats du mandant ───
    $stmt = $conn->prepare("SELECT COUNT(*) AS total FROM mandat WHERE mandant = :matricule OR mandant = :nom");
    $stmt->bindParam(":matricule", $matricule);
    $stmt->bindParam(":nom", $nom_prenom);
    $stmt->execute();
    $total_mandats = (int)$stmt->fetch()['total'];

    // ─── 2. Nombre de locaux par statut ───
    $stmt = $conn->prepare("
        SELECT
            COUNT(*) AS total_locaux,
            SUM(CASE WHEN LOWER(TRIM(local.statut)) = 'vacant' THEN 1 ELSE 0 END) AS vacant,
            SUM(CASE WHEN LOWER(TRIM(local.statut)) IN ('occuper') THEN 1 ELSE 0 END) AS occupe,
            SUM(CASE WHEN LOWER(TRIM(local.statut)) IN ('reserver') THEN 1 ELSE 0 END) AS reserve,
            SUM(CASE WHEN LOWER(TRIM(local.etat)) = 'inactif' THEN 1 ELSE 0 END) AS inactif
        FROM local
        INNER JOIN mandat ON mandat.numero = local.mandat
        WHERE mandat.mandant = :matricule OR mandat.mandant = :nom
    ");
    $stmt->bindParam(":matricule", $matricule);
    $stmt->bindParam(":nom", $nom_prenom);
    $stmt->execute();
    $locaux = $stmt->fetch();

    // ─── 3. Loyers des contrats des mandats du mandant pour la période ───
    // periode "2026-12" -> mois = 12, annee = 2026
    $parts = explode("-", $periode);
    if (count($parts) === 2 && strlen($parts[0]) === 4) {
        $annee = $parts[0];
        $mois_num = (int)$parts[1];
    } else {
        $mois_num = (int)$parts[0];
        $annee = $parts[1];
    }
    $code_mois_1 = $annee . "-" . str_pad($mois_num, 2, "0", STR_PAD_LEFT);
    $code_mois_2 = str_pad($mois_num, 2, "0", STR_PAD_LEFT) . "-" . $annee;

    $stmt = $conn->prepare("
        SELECT
            loyer.numero,
            loyer.local,
            loyer.locataire,
            loyer.contrat,
            loyer.montant,
            loyer.avance,
            loyer.reste,
            loyer.code_mois,
            loyer.mois,
            loyer.annee,
            loyer.date_echeance,
            loyer.etat
        FROM loyer
        INNER JOIN contrat ON contrat.numero = loyer.contrat
        INNER JOIN local ON local.code = contrat.local
        INNER JOIN mandat ON mandat.numero = local.mandat
        WHERE (mandat.mandant = :matricule OR mandat.mandant = :nom)
        AND (
            loyer.code_mois = :code1
            OR loyer.code_mois = :code2
            OR (CAST(loyer.mois AS UNSIGNED) = :mois_num AND CAST(loyer.annee AS UNSIGNED) = :annee)
        )
        ORDER BY loyer.date_echeance ASC
    ");
    $stmt->bindParam(":matricule", $matricule);
    $stmt->bindParam(":nom", $nom_prenom);
    $stmt->bindParam(":code1", $code_mois_1);
    $stmt->bindParam(":code2", $code_mois_2);
    $stmt->bindParam(":mois_num", $mois_num, PDO::PARAM_INT);
    $stmt->bindParam(":annee", $annee, PDO::PARAM_INT);
    $stmt->execute();
    $loyers = $stmt->fetchAll();

    // Totaux de la période
    $total_montant = 0;
    $total_paye = 0;
    $total_reste = 0;
    foreach ($loyers as $l) {
        $montant = (float)str_replace([" ", ","], ["", "."], $l['montant']);
        $avance = (float)str_replace([" ", ","], ["", "."], $l['avance']);
        $reste = (float)str_replace([" ", ","], ["", "."], $l['reste']);
        $total_montant += $montant;
        $total_paye += $avance;
        $total_reste += $reste;
    }

    echo json_encode([
        "success" => true,
        "periode" => $periode,
        "patrimoine" => [
            "total_mandats" => $total_mandats,
            "total_locaux" => (int)$locaux['total_locaux'],
            "vacant" => (int)$locaux['vacant'],
            "occupe" => (int)$locaux['occupe'],
            "reserve" => (int)$locaux['reserve'],
            "inactif" => (int)$locaux['inactif']
        ],
        "revenus" => [
            "total_montant" => $total_montant,
            "total_paye" => $total_paye,
            "total_reste" => $total_reste,
            "nombre_loyers" => count($loyers),
            "loyers" => $loyers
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