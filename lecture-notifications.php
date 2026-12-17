<?php
// Aucun espace, aucun echo avant ce point
ini_set("display_errors", 0);
error_reporting(0);

header("Content-Type: application/json; charset=utf-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Accept");

if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    http_response_code(204);
    exit;
}

require_once "../database/base.php";

$mandant = trim($_POST["mandant"] ?? $_GET["mandant"] ?? "");

if (!$mandant) {
    $raw = file_get_contents("php://input");
    $json = json_decode($raw, true);
    if (is_array($json) && !empty($json["mandant"])) $mandant = trim($json["mandant"]);
    if (!$mandant && $raw) {
        parse_str($raw, $parsed);
        if (!empty($parsed["mandant"])) $mandant = trim($parsed["mandant"]);
    }
}

if (!$mandant) {
    echo json_encode(["success" => false, "message" => "Mandant requis."]);
    exit;
}

try {
    $sql = "UPDATE `notification-apk-mandant`
            SET statut = 'Lu'
            WHERE mandant = :mandant
              AND (statut IS NULL OR LOWER(TRIM(statut)) <> 'lu')";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(":mandant", $mandant, PDO::PARAM_STR);
    $stmt->execute();

    echo json_encode([
        "success" => true,
        "message" => "Notifications marquées lues.",
        "modifiees" => $stmt->rowCount()
    ]);
} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
}