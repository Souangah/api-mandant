<?php
header("Content-Type: application/json; charset=utf-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET");
header("Access-Control-Allow-Headers: Content-Type");

require_once "../database/base.php"; // $pdo

$matricule = isset($_GET["matricule"]) ? trim($_GET["matricule"]) : "";

if ($matricule === "") {
    echo json_encode(["success" => false, "message" => "Matricule manquant."]);
    exit;
}

try {
    // ─── Jointure : categorie_mandant -> categorie ───
    // cm.categorie = code de la catégorie
    // c.code       = clé de la table categorie
    // c.intitule   = libellé à afficher dans le Header
    // On prend la dernière catégorie enregistrée pour ce mandant
    $sql = "
        SELECT
            cm.categorie              AS categorie_code,
            COALESCE(c.intitule, cm.categorie) AS categorie
        FROM categorie_mandant AS cm
        LEFT JOIN categorie AS c
            ON c.code = cm.categorie
        WHERE cm.mandant = :matricule
        ORDER BY cm.id DESC
        LIMIT 1
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(":matricule", $matricule, PDO::PARAM_STR);
    $stmt->execute();
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    echo json_encode([
        "success" => true,
        "categorie_code" => $row ? trim((string)$row["categorie_code"]) : "",
        "categorie" => $row ? trim((string)$row["categorie"]) : ""
    ]);
} catch (PDOException $e) {
    echo json_encode([
        "success" => false,
        "message" => "Erreur base de données.",
        "error" => $e->getMessage()
    ]);
}