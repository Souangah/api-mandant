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

    // ─── Nombre de mandats du mandant ───
    $stmt = $conn->prepare("SELECT COUNT(*) AS total FROM mandat WHERE mandant = :matricule OR mandant = :nom");
    $stmt->bindParam(":matricule", $matricule);
    $stmt->bindParam(":nom", $nom_prenom);
    $stmt->execute();
    $total_mandats = (int)$stmt->fetch()['total'];

    // ─── Nombre de locaux par ETAT ───
    // local.etat : Occuper / Vacant / Reserver / Inactif
    // local.statut : Disponible / Indisponible (seulement quand etat = Vacant)
    // On enlève les accents : Occupé -> occupe, Réservé -> reserve
    $stmt = $conn->prepare("
        SELECT
            COUNT(*) AS total_locaux,
            SUM(CASE WHEN REPLACE(REPLACE(REPLACE(REPLACE(LOWER(TRIM(local.etat)), 'é', 'e'), 'è', 'e'), 'ê', 'e'), 'à', 'a') = 'vacant' THEN 1 ELSE 0 END) AS vacant,
            SUM(CASE WHEN REPLACE(REPLACE(REPLACE(REPLACE(LOWER(TRIM(local.etat)), 'é', 'e'), 'è', 'e'), 'ê', 'e'), 'à', 'a') IN ('occupe', 'occuper') THEN 1 ELSE 0 END) AS occupe,
            SUM(CASE WHEN REPLACE(REPLACE(REPLACE(REPLACE(LOWER(TRIM(local.etat)), 'é', 'e'), 'è', 'e'), 'ê', 'e'), 'à', 'a') IN ('reserve', 'reserver') THEN 1 ELSE 0 END) AS reserve,
            SUM(CASE WHEN REPLACE(REPLACE(REPLACE(REPLACE(LOWER(TRIM(local.etat)), 'é', 'e'), 'è', 'e'), 'ê', 'e'), 'à', 'a') = 'inactif' THEN 1 ELSE 0 END) AS inactif,
            SUM(CASE WHEN REPLACE(REPLACE(REPLACE(REPLACE(LOWER(TRIM(local.etat)), 'é', 'e'), 'è', 'e'), 'ê', 'e'), 'à', 'a') = 'vacant' AND LOWER(TRIM(local.statut)) = 'disponible' THEN 1 ELSE 0 END) AS vacant_disponible,
            SUM(CASE WHEN REPLACE(REPLACE(REPLACE(REPLACE(LOWER(TRIM(local.etat)), 'é', 'e'), 'è', 'e'), 'ê', 'e'), 'à', 'a') = 'vacant' AND LOWER(TRIM(local.statut)) = 'indisponible' THEN 1 ELSE 0 END) AS vacant_indisponible
        FROM local
        INNER JOIN mandat ON mandat.numero = local.mandat
        WHERE mandat.mandant = :matricule OR mandat.mandant = :nom
    ");
    $stmt->bindParam(":matricule", $matricule);
    $stmt->bindParam(":nom", $nom_prenom);
    $stmt->execute();
    $locaux = $stmt->fetch();

    echo json_encode([
        "success" => true,
        "patrimoine" => [
            "total_mandats" => $total_mandats,
            "total_locaux" => (int)$locaux['total_locaux'],
            "vacant" => (int)$locaux['vacant'],
            "occupe" => (int)$locaux['occupe'],
            "reserve" => (int)$locaux['reserve'],
            "inactif" => (int)$locaux['inactif'],
            "vacant_disponible" => (int)$locaux['vacant_disponible'],
            "vacant_indisponible" => (int)$locaux['vacant_indisponible']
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