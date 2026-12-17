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

    $matricule  = trim($_GET['matricule'] ?? '');
    $nom_prenom = trim($_GET['nom_prenom'] ?? '');

    if ($matricule === '' && $nom_prenom === '') {
        echo json_encode(["success" => false, "message" => "Matricule du mandant requis"], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $base_images = "https://sidneyespace.com/Demo_Immobilier/";

    // ─────────────────────────────────────────────
    // 1. Mandats du mandant connecté : UNIQUEMENT Actifs
    // ─────────────────────────────────────────────
    $cond_mandant = [];
    $params = [];
    if ($matricule !== '') {
        $cond_mandant[] = "TRIM(mandat.mandant) = :matricule";
        $params[":matricule"] = $matricule;
    }
    if ($nom_prenom !== '') {
        $cond_mandant[] = "TRIM(mandat.mandant) = :nom";
        $params[":nom"] = $nom_prenom;
    }

    $sql_mandats = "
        SELECT
            mandat.numero,
            mandat.intitule,
            mandat.pays,
            mandat.ville,
            mandat.quartier,
            mandat.adresse,
            mandat.type_bien,
            mandat.type,
            mandat.statut,
            mandat.etat
        FROM mandat
        WHERE (" . implode(" OR ", $cond_mandant) . ")
        AND TRIM(LOWER(mandat.etat)) = 'actif'
        ORDER BY mandat.intitule ASC
    ";

    $stmt = $conn->prepare($sql_mandats);
    foreach ($params as $k => $v) {
        $stmt->bindParam($k, $params[$k]);
    }
    $stmt->execute();
    $mandats = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($mandats)) {
        echo json_encode([
            "success" => true,
            "mandats" => [],
            "total" => 0,
            "total_locaux" => 0
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $numeros = array_column($mandats, "numero");

    $placeholders = [];
    foreach ($numeros as $i => $num) {
        $placeholders[] = ":m" . $i;
    }
    $liste_placeholders = implode(",", $placeholders);

    // ─────────────────────────────────────────────
    // 2. Locaux par mandat : comptes par état
    // Vacant / Occuper / Reserver / Inactif
    // AUCUN prix sélectionné
    // ─────────────────────────────────────────────
    $sql_locaux = "
        SELECT
            `local`.mandat AS numero_mandat,
            `local`.etat AS etat_local
        FROM `local`
        WHERE `local`.mandat IN (" . $liste_placeholders . ")
    ";

    $stmt = $conn->prepare($sql_locaux);
    foreach ($numeros as $i => $num) {
        $stmt->bindParam(":m" . $i, $numeros[$i]);
    }
    $stmt->execute();
    $locaux_bruts = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stats_par_mandat = [];
    foreach ($locaux_bruts as $l) {
        $num_mandat = $l["numero_mandat"];
        if (!isset($stats_par_mandat[$num_mandat])) {
            $stats_par_mandat[$num_mandat] = [
                "nombre_locaux" => 0,
                "nombre_loues" => 0,
                "nombre_vacants" => 0,
                "nombre_reserves" => 0,
                "nombre_inactifs" => 0
            ];
        }
        $stats_par_mandat[$num_mandat]["nombre_locaux"]++;

        $etat_local = trim($l["etat_local"] ?? "");
        if ($etat_local === "Occuper") {
            $stats_par_mandat[$num_mandat]["nombre_loues"]++;
        } elseif ($etat_local === "Vacant") {
            $stats_par_mandat[$num_mandat]["nombre_vacants"]++;
        } elseif ($etat_local === "Reserver") {
            $stats_par_mandat[$num_mandat]["nombre_reserves"]++;
        } elseif ($etat_local === "Inactif") {
            $stats_par_mandat[$num_mandat]["nombre_inactifs"]++;
        }
    }

    // ─────────────────────────────────────────────
    // 3. Photos par mandat
    // ─────────────────────────────────────────────
    $sql_photos = "
        SELECT
            photo_mandat.mandat AS numero_mandat,
            photo_mandat.photo
        FROM photo_mandat
        WHERE photo_mandat.mandat IN (" . $liste_placeholders . ")
        AND TRIM(photo_mandat.photo) != ''
        ORDER BY photo_mandat.id ASC
    ";

    $stmt = $conn->prepare($sql_photos);
    foreach ($numeros as $i => $num) {
        $stmt->bindParam(":m" . $i, $numeros[$i]);
    }
    $stmt->execute();
    $photos_brutes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $photos_par_mandat = [];
    foreach ($photos_brutes as $p) {
        $chemin = trim($p["photo"]);
        if (strpos($chemin, "http") === 0) {
            $url = $chemin;
        } else {
            $url = $base_images . ltrim($chemin, "/");
        }
        $photos_par_mandat[$p["numero_mandat"]][] = $url;
    }

    // ─────────────────────────────────────────────
    // 4. Coordonnées GPS par mandat (table coordonnee)
    // coordonnee.numero = mandat.numero
    // ─────────────────────────────────────────────
    $sql_coords = "
        SELECT
            coordonnee.numero AS numero_mandat,
            coordonnee.latitude,
            coordonnee.longitude
        FROM coordonnee
        WHERE coordonnee.numero IN (" . $liste_placeholders . ")
    ";

    $stmt = $conn->prepare($sql_coords);
    foreach ($numeros as $i => $num) {
        $stmt->bindParam(":m" . $i, $numeros[$i]);
    }
    $stmt->execute();
    $coords_brutes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $coords_par_mandat = [];
    foreach ($coords_brutes as $c) {
        $coords_par_mandat[$c["numero_mandat"]] = [
            "latitude" => $c["latitude"],
            "longitude" => $c["longitude"]
        ];
    }

    // ─────────────────────────────────────────────
    // 5. Assemblage
    // ─────────────────────────────────────────────
    $resultat = [];
    $total_locaux = 0;

    foreach ($mandats as $m) {
        $numero = $m["numero"];
        $stats = $stats_par_mandat[$numero] ?? [
            "nombre_locaux" => 0,
            "nombre_loues" => 0,
            "nombre_vacants" => 0,
            "nombre_reserves" => 0,
            "nombre_inactifs" => 0
        ];
        $photos = $photos_par_mandat[$numero] ?? [];
        $coords = $coords_par_mandat[$numero] ?? ["latitude" => null, "longitude" => null];
        $total_locaux += (int)$stats["nombre_locaux"];
        $lieu = trim(trim($m["quartier"]) . ", " . trim($m["ville"]), ", ");

        $resultat[] = [
            "numero" => $numero,
            "titre" => $m["intitule"],
            "lieu" => $lieu,
            "pays" => $m["pays"],
            "quartier" => $m["quartier"],
            "ville" => $m["ville"],
            "adresse" => $m["adresse"],
            "type_bien" => $m["type_bien"],
            "type" => $m["type"],
            "statut" => $m["statut"],
            "etat" => $m["etat"],
            "nombre_locaux" => (int)$stats["nombre_locaux"],
            "nombre_loues" => (int)$stats["nombre_loues"],
            "nombre_vacants" => (int)$stats["nombre_vacants"],
            "nombre_reserves" => (int)$stats["nombre_reserves"],
            "nombre_inactifs" => (int)$stats["nombre_inactifs"],
            "latitude" => $coords["latitude"],
            "longitude" => $coords["longitude"],
            "photos" => $photos,
            "photo" => $photos[0] ?? null
        ];
    }

    echo json_encode([
        "success" => true,
        "mandats" => $resultat,
        "total" => count($resultat),
        "total_locaux" => $total_locaux
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Erreur serveur",
        "error" => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}