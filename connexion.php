<?php
header("Content-Type: application/json; charset=utf-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

// Aucune erreur PHP affichée : elle casserait le JSON reçu par l'app
ini_set('display_errors', '0');
error_reporting(E_ALL);

// Passer à true uniquement pendant le développement pour voir l'erreur SQL
const DEBUG = false;

/**
 * Envoie la réponse JSON. Ne renvoie jamais une réponse vide :
 * si json_encode échoue (caractères invalides), on renvoie une erreur propre.
 */
function repondre(array $payload, int $code = 200): void
{
    http_response_code($code);
    $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    if ($json === false) {
        http_response_code(500);
        $json = '{"success":false,"message":"Erreur serveur"}';
    }
    echo $json;
    exit;
}

// Pré-requête OPTIONS (React Native / navigateurs)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    repondre(["success" => false, "message" => "Méthode non autorisée"], 405);
}

try {
    require_once __DIR__ . "/../database/base.php";

    if (!isset($conn) && isset($pdo)) {
        $conn = $pdo;
    }
    if (!isset($conn)) {
        repondre(["success" => false, "message" => "Connexion BDD introuvable"], 500);
    }

    // Les accents du nom/prénom doivent sortir en UTF-8 valide
    $conn->exec("SET NAMES utf8mb4");

    // ─── Données reçues ───
    $data = json_decode(file_get_contents("php://input"), true);
    if (!is_array($data)) {
        $data = $_POST;
    }

    // Téléphone : chiffres uniquement. Mot de passe : tel quel (pas de trim, pas de modification)
    $tel = preg_replace('/\D/', '', (string)($data['telephone'] ?? ''));
    $mdp = (string)($data['mdp'] ?? '');

    if ($tel === '' || $mdp === '') {
        repondre(["success" => false, "message" => "Téléphone et mot de passe requis"], 400);
    }
    if (strlen($mdp) > 100) {
        repondre(["success" => false, "message" => "Téléphone ou mot de passe incorrect"], 401);
    }

    // En base le numéro peut être "0700000000" ou "2250700000000" (avec ou sans +, espaces, tirets)
    // Les deux formes sont testées ; on ignore le préfixe 225 s'il est déjà fourni
    $local = (substr($tel, 0, 3) === "225" && strlen($tel) > 10) ? substr($tel, 3) : $tel;
    $tel_local = $local;
    $tel_225   = "225" . $local;

    // ─── Requête simple, préparée, SANS photo / type_photo (colonnes retirées de la table) ───
    // On ne compare PAS le mot de passe en SQL : la collation _ci le rendrait insensible à la casse
    $stmt = $conn->prepare("
        SELECT
            matricule, nom_prenom, profession, telephone, mdp, email, adresse, details,
            etat, date_naissance, lieu_naissance, type_piece, numero_piece,
            date_edition, date_expiration, compte_gerance, date_creation, sexe
        FROM mandant
        WHERE REPLACE(REPLACE(REPLACE(TRIM(telephone), ' ', ''), '+', ''), '-', '') IN (:tel_local, :tel_225)
        LIMIT 5
    ");
    $stmt->bindParam(":tel_local", $tel_local);
    $stmt->bindParam(":tel_225", $tel_225);
    $stmt->execute();
    $candidats = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // ─── Vérification du mot de passe en PHP (sensible à la casse) ───
    $mandant = null;
    foreach ($candidats as $c) {
        $stocke = (string)$c['mdp'];
        if ($stocke === '') {
            continue;
        }
        // Mot de passe haché (bcrypt/argon) ou en clair (phase de développement)
        $ok = (strpos($stocke, '$2y$') === 0 || strpos($stocke, '$argon') === 0)
            ? password_verify($mdp, $stocke)
            : hash_equals($stocke, $mdp);

        if ($ok) {
            $mandant = $c;
            break;
        }
    }

    if ($mandant === null) {
        usleep(300000); // ralentit les essais en série
        repondre(["success" => false, "message" => "Téléphone ou mot de passe incorrect"], 401);
    }

    // Compte actif ?
    if (strtolower(trim((string)$mandant['etat'])) !== 'actif') {
        repondre(["success" => false, "message" => "Compte inactif, contactez SIDNEY ESPACE pour le réactiver"], 403);
    }

    // On ne renvoie jamais le mot de passe
    unset($mandant['mdp']);

    repondre([
        "success" => true,
        "message" => "Connexion réussie",
        "mandant" => $mandant
    ]);

} catch (PDOException $e) {
    error_log("connexion.php : " . $e->getMessage());
    $reponse = ["success" => false, "message" => "Erreur serveur"];
    if (DEBUG) {
        $reponse["error"] = $e->getMessage();
    }
    repondre($reponse, 500);
}