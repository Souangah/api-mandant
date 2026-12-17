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

    if ($matricule === '' && $nom_prenom === '') {
        echo json_encode(["success" => false, "message" => "Mandant requis"], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // ─── Gestionnaire affecté au mandant ───
    // mandant_gestionnaire.mandant peut contenir le matricule OU le nom_prenom du mandant
    // mandant_gestionnaire.gestionnaire contient le matricule de l'utilisateur
    $sql = "
        SELECT
            utilisateur.matricule,
            utilisateur.nom_prenom,
            utilisateur.telephone,
            utilisateur.fonction,
            utilisateur.email,
            utilisateur.role
        FROM mandant_gestionnaire
        INNER JOIN utilisateur
            ON TRIM(utilisateur.matricule) = TRIM(mandant_gestionnaire.gestionnaire)
        WHERE TRIM(LOWER(mandant_gestionnaire.etat)) = 'actif'
        AND TRIM(LOWER(utilisateur.role)) = 'Gestionnaire Mandant'
        AND (
            TRIM(mandant_gestionnaire.mandant) = :matricule
            OR TRIM(mandant_gestionnaire.mandant) = :nom_prenom
        )
        ORDER BY mandant_gestionnaire.id DESC
        LIMIT 1
    ";
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(":matricule", $matricule);
    $stmt->bindParam(":nom_prenom", $nom_prenom);
    $stmt->execute();
    $gestionnaire = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$gestionnaire) {
        echo json_encode([
            "success" => true,
            "gestionnaire" => null
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode([
        "success" => true,
        "gestionnaire" => [
            "matricule" => $gestionnaire["matricule"] ?? "",
            "nom_prenom" => $gestionnaire["nom_prenom"] ?? "",
            "telephone" => $gestionnaire["telephone"] ?? "",
            "fonction" => $gestionnaire["fonction"] ?? "",
            "email" => $gestionnaire["email"] ?? "",
            "role" => $gestionnaire["role"] ?? "Gestionnaire"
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