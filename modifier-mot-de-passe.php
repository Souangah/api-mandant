<?php
header("Content-Type: application/json; charset=utf-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

require_once "../database/base.php";

// POST JSON : { matricule, mdp, confirmer_mdp }

$body = json_decode(file_get_contents("php://input"), true) ?: [];

$matricule = trim($body["matricule"] ?? "");
$mdp = trim($body["mdp"] ?? "");
$confirmer_mdp = trim($body["confirmer_mdp"] ?? "");

if (!$matricule) {
    echo json_encode(["success" => false, "message" => "Matricule requis."]);
    exit;
}

if (!$mdp) {
    echo json_encode(["success" => false, "message" => "Entrez le nouveau mot de passe."]);
    exit;
}

if (strlen($mdp) < 6) {
    echo json_encode(["success" => false, "message" => "Le mot de passe doit contenir au moins 6 caractères."]);
    exit;
}

if ($mdp !== $confirmer_mdp) {
    echo json_encode(["success" => false, "message" => "Les deux mots de passe ne correspondent pas."]);
    exit;
}

try {
    // Vérifie que le mandant existe
    $sql = "SELECT matricule FROM mandant WHERE matricule = :matricule LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(":matricule", $matricule);
    $stmt->execute();
    $mandant = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$mandant) {
        echo json_encode(["success" => false, "message" => "Mandant introuvable."]);
        exit;
    }

    // Mise à jour du mot de passe
    $sql = "UPDATE mandant SET mdp = :mdp WHERE matricule = :matricule";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(":mdp", $mdp);
    $stmt->bindParam(":matricule", $matricule);
    $stmt->execute();

    echo json_encode(["success" => true, "message" => "Mot de passe modifié."]);
} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
}