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

// Base des photos : https://sidneyespace.com/Demo_Immobilier/assets/photo_bien/
$baseSite = "https://sidneyespace.com/Demo_Immobilier/";
$basePhoto = "https://sidneyespace.com/Demo_Immobilier/assets/photo_bien/";

try {

    // ─── 1. Biens en vente du mandant ───
    $sql = "
        SELECT
            b.id,
            b.mandant,
            b.type_bien,
            b.mandat,
            b.description,
            b.prix_1,
            b.prix_2,
            b.latitude,
            b.longitude,
            b.photo,
            b.video,
            b.date_heure,
            b.saisir_par,
            b.etat,
            m.intitule AS mandat_intitule
        FROM bien_a_vendre AS b
        LEFT JOIN mandat AS m
            ON m.numero = b.mandat
        WHERE b.mandant = :matricule
        ORDER BY b.date_heure DESC
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(":matricule", $matricule, PDO::PARAM_STR);
    $stmt->execute();
    $biens = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($biens)) {
        echo json_encode(["success" => true, "biens" => [], "total" => 0]);
        exit;
    }

    // ─── 2. Visites de tous ces biens en une seule requête ───
    // visiter_par = matricule de l'utilisateur → jointure utilisateur pour son nom
    $ids = array_column($biens, "id");
    $placeholders = implode(",", array_fill(0, count($ids), "?"));

    $sqlVisites = "
        SELECT
            v.id,
            v.bien_a_vendre,
            v.rapport,
            v.date_heure,
            v.visiter_par,
            v.etat,
            u.nom_prenom AS visiteur_nom,
            u.telephone AS visiteur_telephone
        FROM visite_bien AS v
        LEFT JOIN utilisateur AS u
            ON u.matricule = v.visiter_par
        WHERE v.bien_a_vendre IN ($placeholders)
        ORDER BY v.date_heure DESC
    ";
    $stmtVisites = $pdo->prepare($sqlVisites);
    $stmtVisites->execute($ids);
    $visites = $stmtVisites->fetchAll(PDO::FETCH_ASSOC);

    // ─── 3. Grouper les visites par bien ───
    $visitesParBien = [];
    foreach ($visites as $v) {
        // Si l'utilisateur n'existe plus, on garde le matricule en secours
        if (empty($v["visiteur_nom"])) {
            $v["visiteur_nom"] = $v["visiter_par"];
        }
        $visitesParBien[$v["bien_a_vendre"]][] = $v;
    }

    // ─── 4. Enrichir chaque bien ───
    foreach ($biens as &$b) {
        $photo = trim((string)($b["photo"] ?? ""));
        if ($photo === "") {
            $b["photo_url"] = null;
        } elseif (strpos($photo, "http") === 0) {
            $b["photo_url"] = $photo;
        } elseif (strpos($photo, "assets/") === 0) {
            $b["photo_url"] = $baseSite . $photo;
        } else {
            $b["photo_url"] = $basePhoto . $photo;
        }

        $b["video_url"] = trim((string)($b["video"] ?? "")) !== "" ? trim((string)$b["video"]) : null;
        $b["visites"] = $visitesParBien[$b["id"]] ?? [];
        $b["nombre_visites"] = count($b["visites"]);
    }
    unset($b);

    echo json_encode([
        "success" => true,
        "biens" => $biens,
        "total" => count($biens)
    ]);

} catch (PDOException $e) {
    echo json_encode([
        "success" => false,
        "message" => "Erreur base de données.",
        "error" => $e->getMessage()
    ]);
}