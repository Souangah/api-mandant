<?php
header("Content-Type: application/json; charset=utf-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");

require_once "../database/base.php";

// ─── PREUVE À LA RACINE DU PROJET, DANS assets/ ───
// Projet : https://sidneyespace.com/Demo_Immobilier
// Fichier physique : /Demo_Immobilier/assets/preuve_xxx.jpg
// Valeur en base  : assets/preuve_xxx.jpg
// URL publique    : https://sidneyespace.com/Demo_Immobilier/assets/preuve_xxx.jpg
$cheminDossier = "/home/u339515146/domains/sidneyespace.com/public_html/Demo_Immobilier/assets/";
$valeurBase    = "assets/";

// ─── ENVOI PUSH EXPO ───
// Les tokens sont ceux enregistrés dans mandant_tokens (Expo Push Token : ExponentPushToken[...])
function envoyerPushExpo($tokens, $titre, $message, $data = []) {
    if (empty($tokens)) return 0;

    $messages = [];
    foreach ($tokens as $token) {
        $token = trim((string) $token);
        if (strpos($token, "ExponentPushToken[") !== 0 && strpos($token, "ExpoPushToken[") !== 0) {
            continue;
        }
        $messages[] = [
            "to" => $token,
            "sound" => "default",
            "title" => $titre,
            "body" => $message,
            "data" => $data
        ];
    }
    if (empty($messages)) return 0;

    $ch = curl_init("https://exp.host/--/api/v2/push/send");
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Accept: application/json",
        "Accept-Encoding: gzip, deflate",
        "Content-Type: application/json"
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($messages));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    $reponse = curl_exec($ch);
    curl_close($ch);

    if (!$reponse) return 0;
    $decode = json_decode($reponse, true);
    if (!is_array($decode) || !isset($decode["data"])) return 0;

    $ok = 0;
    foreach ((array) $decode["data"] as $r) {
        if (($r["status"] ?? "") === "ok") $ok++;
    }
    return $ok;
}

try {
    $mandant = trim($_POST["mandant"] ?? "");
    $mandat  = trim($_POST["mandat"] ?? "");
    $titre   = trim($_POST["titre"] ?? "");
    $objet   = trim($_POST["objet"] ?? "");

    // saisir_par = TOUJOURS le matricule du mandant
    $saisirPar = $mandant;

    // cible = libellé "Mandant" (colonne `cilble` dans la table)
    $cible = "Mandant";

    // locataire / local / contrat : peuvent être vides → NULL
    $locataire = trim($_POST["locataire"] ?? "");
    $local     = trim($_POST["local"] ?? "");
    $contrat   = trim($_POST["contrat"] ?? "");
    $locataire = $locataire === "" ? null : $locataire;
    $local     = $local === "" ? null : $local;
    $contrat   = $contrat === "" ? null : $contrat;

    if (!$mandant || !$mandat || !$titre || !$objet) {
        echo json_encode(["success" => false, "message" => "Mandat, titre et description sont requis."]);
        exit;
    }

    // ── Vérifier que le mandat appartient bien à ce mandant ──
    $sqlCheck = "SELECT numero FROM mandat WHERE numero = :numero AND mandant = :mandant";
    $stmt = $pdo->prepare($sqlCheck);
    $stmt->bindParam(":numero", $mandat);
    $stmt->bindParam(":mandant", $mandant);
    $stmt->execute();
    if (!$stmt->fetch()) {
        echo json_encode(["success" => false, "message" => "Mandat introuvable pour ce mandant."]);
        exit;
    }

    // ─── Upload preuve (optionnel) → assets/ à la racine ───
    $preuveChemin = null;
    if (!empty($_FILES["preuve_reclamation"]["tmp_name"]) && $_FILES["preuve_reclamation"]["error"] === UPLOAD_ERR_OK) {
        if (!is_dir($cheminDossier)) {
            mkdir($cheminDossier, 0777, true);
        }
        $ext = strtolower(pathinfo($_FILES["preuve_reclamation"]["name"], PATHINFO_EXTENSION));
        $autorises = ["jpg", "jpeg", "png", "gif", "webp", "heic", "mp4", "mov", "m4v", "webm"];
        if (!in_array($ext, $autorises)) {
            echo json_encode(["success" => false, "message" => "Format de preuve non autorisé."]);
            exit;
        }
        $nomFichier = "preuve_" . bin2hex(random_bytes(8)) . "_" . time() . "." . $ext;
        if (!move_uploaded_file($_FILES["preuve_reclamation"]["tmp_name"], $cheminDossier . $nomFichier)) {
            echo json_encode(["success" => false, "message" => "Échec de l'upload de la preuve."]);
            exit;
        }
        // En base : assets/preuve_xxx.jpg
        $preuveChemin = $valeurBase . $nomFichier;
    }

    // ── CALCUL DE L'ORDRE — RESPECT DE LA CHRONOLOGIE ──
    $sqlMax = "SELECT MAX(CAST(ordre AS UNSIGNED)) AS max_ordre FROM nouvelle_reclamation WHERE ordre REGEXP '^[0-9]+$'";
    $stmtMax = $pdo->prepare($sqlMax);
    $stmtMax->execute();
    $rowMax = $stmtMax->fetch(PDO::FETCH_ASSOC);
    $maxOrdre = (int) ($rowMax["max_ordre"] ?? 0);
    $nouvelOrdreNum = $maxOrdre + 1;
    $nouvelOrdre = str_pad((string) $nouvelOrdreNum, 3, "0", STR_PAD_LEFT);

    // ── VÉRIFICATION : l'ordre doit être unique ──
    $sqlExiste = "SELECT COUNT(*) AS total FROM nouvelle_reclamation WHERE ordre = :ordre";
    $stmtExiste = $pdo->prepare($sqlExiste);
    $stmtExiste->bindParam(":ordre", $nouvelOrdre);
    $stmtExiste->execute();
    $rowExiste = $stmtExiste->fetch(PDO::FETCH_ASSOC);
    if ((int) ($rowExiste["total"] ?? 0) > 0) {
        echo json_encode(["success" => false, "message" => "Ordre déjà utilisé (" . $nouvelOrdre . "). Réessaie."]);
        exit;
    }

    // ── Générer reclamation_id unique ──
    $reclamationId = "REC" . date("ymdHis") . bin2hex(random_bytes(3));

    // ── INSERT RÉCLAMATION ──
    $sql = "INSERT INTO nouvelle_reclamation
        (reclamation_id, ordre, cilble, mandant, mandat, locataire, contrat, local, titre, objet,
         date_reclamation, heure_reclamation, saisir_par, etat, preuve_reclamation)
        VALUES
        (:reclamation_id, :ordre, :cilble, :mandant, :mandat, :locataire, :contrat, :local, :titre, :objet,
         CURDATE(), CURTIME(), :saisir_par, 'En attente', :preuve_reclamation)";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(":reclamation_id", $reclamationId);
    $stmt->bindParam(":ordre", $nouvelOrdre);
    $stmt->bindParam(":cilble", $cible);
    $stmt->bindParam(":mandant", $mandant);
    $stmt->bindParam(":mandat", $mandat);
    $stmt->bindParam(":locataire", $locataire);
    $stmt->bindParam(":contrat", $contrat);
    $stmt->bindParam(":local", $local);
    $stmt->bindParam(":titre", $titre);
    $stmt->bindParam(":objet", $objet);
    $stmt->bindParam(":saisir_par", $saisirPar);
    $stmt->bindParam(":preuve_reclamation", $preuveChemin);
    $stmt->execute();

    // ─── ENREGISTRER AUTOMATIQUEMENT LA NOTIFICATION ───
    // Table : `notification-apk-mandant`
    // id, mandant, mandat, type, titre, message, date, heure, statut
    // Notification envoyée = titre + objet de la réclamation
    $titreNotif = $titre;
    $messageNotif = $objet;

    $notificationId = "NOT" . date("ymdHis") . bin2hex(random_bytes(3));
    $typeNotif = "reclamation";
    $statutNotif = "Non lu";

    $sqlNotif = "INSERT INTO `notification-apk-mandant`
        (id, mandant, mandat, type, titre, message, date, heure, statut)
        VALUES
        (:id, :mandant, :mandat, :type, :titre, :message, CURDATE(), CURTIME(), :statut)";
    $stmtNotif = $pdo->prepare($sqlNotif);
    $stmtNotif->bindParam(":id", $notificationId);
    $stmtNotif->bindParam(":mandant", $mandant);
    $stmtNotif->bindParam(":mandat", $mandat);
    $stmtNotif->bindParam(":type", $typeNotif);
    $stmtNotif->bindParam(":titre", $titreNotif);
    $stmtNotif->bindParam(":message", $messageNotif);
    $stmtNotif->bindParam(":statut", $statutNotif);
    $stmtNotif->execute();

    // ─── NOTIFICATION PUSH — APRÈS L'ENREGISTREMENT ───
    // Si l'envoi échoue, la réclamation + la notif en base restent enregistrées.
    // Push envoyé = titre + objet de la réclamation
    $pushEnvoye = 0;
    try {
        $sqlToken = "SELECT token FROM mandant_tokens WHERE mandant = :mandant";
        $stmtToken = $pdo->prepare($sqlToken);
        $stmtToken->bindParam(":mandant", $mandant);
        $stmtToken->execute();
        $tokens = $stmtToken->fetchAll(PDO::FETCH_COLUMN);

        if (!empty($tokens)) {
            $pushEnvoye = envoyerPushExpo(
                $tokens,
                $titreNotif,
                $messageNotif,
                [
                    "type" => "reclamation",
                    "notification_id" => $notificationId,
                    "reclamation_id" => $reclamationId,
                    "ordre" => $nouvelOrdre,
                    "etat" => "En attente",
                    "ecran" => "ListeNotification"
                ]
            );
        }
    } catch (Exception $ePush) {
        $pushEnvoye = 0;
    }

    echo json_encode([
        "success" => true,
        "message" => "Réclamation enregistrée.",
        "reclamation_id" => $reclamationId,
        "ordre" => $nouvelOrdre,
        "preuve" => $preuveChemin,
        "notification_id" => $notificationId,
        "push_envoye" => $pushEnvoye
    ]);
} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
}