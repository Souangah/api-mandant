<?php
// ============================================================
// API : ENREGISTRER LE TOKEN PUSH DU MANDANT
// Connexion BDD : database/base.php (avec $pdo)
// ============================================================
$DEBUG = false;

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);
    exit;
}

// ─── CONNEXION BDD : database/base.php ───
$base_path = __DIR__ . '/../database/base.php';

if (!file_exists($base_path)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Fichier database/base.php introuvable. Chemin testé : ' . $base_path]);
    exit;
}

include $base_path;

if (!isset($pdo)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Variable $pdo introuvable dans database/base.php.']);
    exit;
}

$donnees = json_decode(file_get_contents('php://input'), true);

$matricule = trim((string)($donnees['matricule'] ?? ''));
$token     = trim((string)($donnees['token'] ?? ''));

if ($matricule === '' || $token === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'matricule et token sont requis.']);
    exit;
}

try {
    // ============================================================
    // 1. VÉRIFIER QUE LE MANDANT EXISTE
    // ============================================================
    $stmtMandant = $pdo->prepare("SELECT matricule FROM mandant WHERE TRIM(matricule) = :matricule LIMIT 1");
    $stmtMandant->bindParam(':matricule', $matricule, PDO::PARAM_STR);
    $stmtMandant->execute();

    if (!$stmtMandant->fetch(PDO::FETCH_ASSOC)) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Mandant introuvable : ' . $matricule]);
        exit;
    }

    // ============================================================
    // 2. VÉRIFIER SI LE MANDANT A DÉJÀ UN TOKEN
    // ============================================================
    $stmtExiste = $pdo->prepare("SELECT token_id, token FROM mandant_tokens WHERE TRIM(mandant) = :mandant LIMIT 1");
    $stmtExiste->bindParam(':mandant', $matricule, PDO::PARAM_STR);
    $stmtExiste->execute();
    $existant = $stmtExiste->fetch(PDO::FETCH_ASSOC);

    if ($existant) {
        // ============================================================
        // 3. LE MANDANT A DÉJÀ UN TOKEN → ON MODIFIE
        // ============================================================
        $stmtUpdate = $pdo->prepare("UPDATE mandant_tokens SET token = :token, date_heure = NOW() WHERE token_id = :token_id");
        $stmtUpdate->bindParam(':token', $token, PDO::PARAM_STR);
        $stmtUpdate->bindParam(':token_id', $existant['token_id'], PDO::PARAM_STR);
        $stmtUpdate->execute();

        echo json_encode([
            'success' => true,
            'message' => 'Token modifié.',
            'action'  => 'update',
            'token'   => $token,
        ]);
        exit;
    }

    // ============================================================
    // 4. LE MANDANT N'A PAS DE TOKEN → ON ENREGISTRE
    // ============================================================
    $stmtInsert = $pdo->prepare("INSERT INTO mandant_tokens (token_id, mandant, token, date_heure) VALUES (:token_id, :mandant, :token, NOW())");
    $stmtInsert->bindParam(':token_id', $token, PDO::PARAM_STR);
    $stmtInsert->bindParam(':mandant', $matricule, PDO::PARAM_STR);
    $stmtInsert->bindParam(':token', $token, PDO::PARAM_STR);
    $stmtInsert->execute();

    echo json_encode([
        'success' => true,
        'message' => 'Token enregistré.',
        'action'  => 'insert',
        'token'   => $token,
    ]);

} catch (Throwable $e) {
    error_log('enregistrer-token.php : ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $DEBUG ? 'Erreur serveur : ' . $e->getMessage() : 'Erreur serveur.',
    ]);
}