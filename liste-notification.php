<?php
ini_set("display_errors", 0);
error_reporting(0);

header("Content-Type: application/json; charset=utf-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Accept");

if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    http_response_code(204);
    exit;
}

require_once "../database/base.php";

// ─── 1 SEULE API : AFFICHER + LIRE ───
// Sans lire : liste-notification.php?mandant=MAND001
// Avec lire : liste-notification.php?mandant=MAND001&lire=1

$mandant = trim($_GET["mandant"] ?? $_POST["mandant"] ?? "");
$lire = trim($_GET["lire"] ?? $_POST["lire"] ?? "") === "1";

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
    echo json_encode(["success" => false, "message" => "Mandant requis.", "notifications" => [], "non_lues" => 0, "total" => 0]);
    exit;
}

try {
    // ─── ÉTAPE 1 : AFFICHER ───
    $sql = "SELECT id, mandant, mandat, type, titre, message, date, heure, statut
            FROM `notification-apk-mandant`
            WHERE mandant = :mandant
            ORDER BY COALESCE(date, '0000-00-00') DESC, COALESCE(heure, '00:00:00') DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(":mandant", $mandant, PDO::PARAM_STR);
    $stmt->execute();
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Nombre de non lues AVANT lecture
    $nonLuesAvant = 0;
    foreach ($notifications as $n) {
        if (strtolower(trim($n["statut"] ?? "")) !== "lu") $nonLuesAvant++;
    }

    // ─── ÉTAPE 2 : LIRE (seulement si lire=1) ───
    $modifiees = 0;
    if ($lire && $nonLuesAvant > 0) {
        $sqlLu = "UPDATE `notification-apk-mandant`
                  SET statut = 'Lu'
                  WHERE mandant = :mandant
                    AND (statut IS NULL OR LOWER(TRIM(statut)) <> 'lu')";
        $stmtLu = $pdo->prepare($sqlLu);
        $stmtLu->bindParam(":mandant", $mandant, PDO::PARAM_STR);
        $stmtLu->execute();
        $modifiees = $stmtLu->rowCount();

        // On renvoie la liste déjà à jour pour l'écran
        foreach ($notifications as &$n) {
            $n["statut"] = "Lu";
        }
        unset($n);
    }

    echo json_encode([
        "success" => true,
        "notifications" => $notifications,
        "non_lues" => $lire ? 0 : $nonLuesAvant, // si on a lu, tout est à 0
        "non_lues_avant" => $nonLuesAvant,
        "modifiees" => $modifiees,
        "total" => count($notifications)
    ]);
} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => $e->getMessage(), "notifications" => [], "non_lues" => 0, "total" => 0]);
}