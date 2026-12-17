<?php
header("Content-Type: application/json; charset=utf-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET");

require_once "../database/base.php";

// GET : mes-informations.php?matricule=MAND001

$matricule = trim($_GET["matricule"] ?? "");

if (!$matricule) {
    echo json_encode(["success" => false, "message" => "Matricule requis."]);
    exit;
}

try {
    $sql = "SELECT
                matricule,
                nom_prenom,
                profession,
                telephone,
                email,
                adresse,
                details,
                etat,
                date_naissance,
                lieu_naissance,
                type_piece,
                numero_piece,
                date_edition,
                date_expiration,
                compte_gerance,
                date_creation,
                sexe
            FROM mandant
            WHERE matricule = :matricule
            LIMIT 1";

    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(":matricule", $matricule);
    $stmt->execute();
    $mandant = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$mandant) {
        echo json_encode(["success" => false, "message" => "Mandant introuvable."]);
        exit;
    }

    echo json_encode(["success" => true, "mandant" => $mandant]);
} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
}