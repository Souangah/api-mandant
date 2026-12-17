<?php
header("Content-Type: application/json; charset=utf-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

// Requête de contrôle (CORS) : rien d'autre à faire
if (($_SERVER["REQUEST_METHOD"] ?? "") === "OPTIONS") {
    http_response_code(204);
    exit;
}

date_default_timezone_set("Africa/Abidjan");

require_once "../database/base.php"; // $pdo

// ✅ Valeurs de la colonne archivage.accuse_reception
const ACCUSE_EN_ATTENTE = "En attente";
const ACCUSE_OUI        = "Oui";

/** Le mandant a-t-il déjà accusé réception ? (« Oui », ou une date enregistrée auparavant) */
function accuseRecu($valeur) {
    $v = strtolower(trim((string)$valeur));
    if ($v === "" || $v === strtolower(ACCUSE_EN_ATTENTE)) return false;
    return true;
}

function repondre(array $data, int $code = 200) {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

// Base des documents : https://sidneyespace.com/Demo_Immobilier/assets/document_mandant/
const BASE_SITE     = "https://sidneyespace.com/Demo_Immobilier/";
const BASE_DOCUMENT = "https://sidneyespace.com/Demo_Immobilier/assets/document_mandant/";

function urlDocument($doc) {
    $doc = trim((string)$doc);
    if ($doc === "") return null;
    if (strpos($doc, "http") === 0) return $doc;
    if (strpos($doc, "assets/") === 0) return BASE_SITE . $doc;
    return BASE_DOCUMENT . $doc;
}

// Paramètres : GET, POST classique ou corps JSON (fetch de l'application)
$entree = [];
$corps = file_get_contents("php://input");
if ($corps !== false && $corps !== "") {
    $json = json_decode($corps, true);
    if (is_array($json)) $entree = $json;
}
$entree = array_merge($_GET, $_POST, $entree);

$matricule = trim((string)($entree["matricule"] ?? ""));
$action    = trim((string)($entree["action"] ?? ""));

if ($matricule === "") {
    repondre(["success" => false, "message" => "Matricule manquant."]);
}

// ====================================================================
// ✅ ACCUSER RÉCEPTION D'UN DOCUMENT : accuse_reception passe à « Oui »
// ====================================================================
if ($action === "accuser_reception") {
    if (($_SERVER["REQUEST_METHOD"] ?? "") !== "POST") {
        repondre(["success" => false, "message" => "Méthode non autorisée."], 405);
    }
    $archivage_id = trim((string)($entree["archivage_id"] ?? ""));
    if ($archivage_id === "") {
        repondre(["success" => false, "message" => "Document manquant."]);
    }

    try {
        // Le document doit appartenir au mandant connecté
        $stmt = $pdo->prepare("SELECT archivage_id, titre, document, accuse_reception FROM archivage
                               WHERE archivage_id = :id AND mandant = :matricule LIMIT 1");
        $stmt->bindValue(":id", $archivage_id, PDO::PARAM_STR);
        $stmt->bindValue(":matricule", $matricule, PDO::PARAM_STR);
        $stmt->execute();
        $doc = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$doc) {
            repondre(["success" => false, "message" => "Document introuvable."]);
        }
        if (accuseRecu($doc["accuse_reception"])) {
            repondre([
                "success" => true,
                "deja" => true,
                "accuse_reception" => (string)$doc["accuse_reception"],
                "document_url" => urlDocument($doc["document"]),
                "message" => "Vous avez déjà accusé réception de ce document."
            ]);
        }

        $maj = $pdo->prepare("UPDATE archivage SET accuse_reception = :oui
                              WHERE archivage_id = :id AND mandant = :matricule");
        $maj->bindValue(":oui", ACCUSE_OUI, PDO::PARAM_STR);
        $maj->bindValue(":id", $archivage_id, PDO::PARAM_STR);
        $maj->bindValue(":matricule", $matricule, PDO::PARAM_STR);
        $maj->execute();

        repondre([
            "success" => true,
            "deja" => false,
            "archivage_id" => $archivage_id,
            "accuse_reception" => ACCUSE_OUI,
            // ✅ le document est déverrouillé : son adresse est envoyée maintenant
            "document_url" => urlDocument($doc["document"]),
            "message" => "Réception du document confirmée. Merci."
        ]);
    } catch (PDOException $e) {
        error_log("[archives-mandant] accuse : " . $e->getMessage());
        repondre(["success" => false, "message" => "Erreur base de données."]);
    }
}

// ====================================================================
// LISTE DES ARCHIVES DU MANDANT
// ====================================================================

try {

    $sql = "
        SELECT
            a.archivage_id,
            a.mandant,
            a.mandat,
            a.titre,
            a.description,
            a.document,
            a.date,
            a.saisir_par,
            a.etat,
            a.accuse_reception,
            m.intitule AS mandat_intitule,
            u.nom_prenom AS saisi_par_nom
        FROM archivage AS a
        LEFT JOIN mandat AS m
            ON m.numero = a.mandat
        -- ✅ saisir_par contient le matricule de l'utilisateur : on récupère son nom
        LEFT JOIN utilisateur AS u
            ON u.matricule = a.saisir_par
        WHERE a.mandant = :matricule
        ORDER BY a.date DESC, a.archivage_id DESC
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(":matricule", $matricule, PDO::PARAM_STR);
    $stmt->execute();
    $archives = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $nb_en_attente = 0;
    foreach ($archives as &$a) {
        $doc = trim((string)($a["document"] ?? ""));
        $a["extension"] = strtolower(pathinfo($doc, PATHINFO_EXTENSION));

        // ✅ Nom de l'utilisateur qui a enregistré le document (matricule si le nom est introuvable)
        $a["saisi_par_nom"] = trim((string)($a["saisi_par_nom"] ?? "")) !== ""
            ? trim((string)$a["saisi_par_nom"])
            : (string)($a["saisir_par"] ?? "");

        // ✅ Accusé de réception : true = le bouton « Accuser réception » doit s'afficher
        $a["accuse_reception"] = ($a["accuse_reception"] === null || trim((string)$a["accuse_reception"]) === "")
            ? ACCUSE_EN_ATTENTE
            : (string)$a["accuse_reception"];
        $a["en_attente_accuse"] = !accuseRecu($a["accuse_reception"]);
        if ($a["en_attente_accuse"]) $nb_en_attente++;

        // ✅ Tant que la réception n'est pas confirmée, le document reste verrouillé :
        //    son adresse et son chemin ne sont pas envoyés à l'application
        $a["document_verrouille"] = $a["en_attente_accuse"];
        if ($a["document_verrouille"]) {
            $a["document_url"] = null;
            $a["document"] = null;
        } else {
            $a["document_url"] = urlDocument($doc);
        }
    }
    unset($a);

    echo json_encode([
        "success" => true,
        "archives" => $archives,
        "total" => count($archives),
        "en_attente" => $nb_en_attente
    ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);

} catch (PDOException $e) {
    error_log("[archives-mandant] liste : " . $e->getMessage());
    echo json_encode([
        "success" => false,
        "message" => "Erreur base de données."
    ]);
}