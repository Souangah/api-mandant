<?php
header("Content-Type: application/json; charset=utf-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET");
header("Access-Control-Allow-Headers: Content-Type");

require_once __DIR__ . "/../database/base.php";

// Base pour construire l'URL de la photo
// Exemple en BDD : assets/locataire/loc_LOCATAIRE230119131446_1797264397.png
// Adapte cette base si tes assets sont sur un autre domaine / dossier
$base_photo = "https://sidneyespace.com/Demo_Immobilier/";

$matricule = isset($_GET["matricule"]) ? trim($_GET["matricule"]) : "";
$nom_prenom = isset($_GET["nom_prenom"]) ? trim($_GET["nom_prenom"]) : "";
$mandat_numero = isset($_GET["mandat"]) ? trim($_GET["mandat"]) : "";

if ($matricule === "" && $nom_prenom === "") {
    echo json_encode(["success" => false, "message" => "Matricule manquant"]);
    exit;
}

try {
    // Un locataire = une ligne, avec tous ses locaux loués en contrat actif
    $sql = "
        SELECT
            locataire.matricule AS matricule,
            locataire.nom_prenom AS nom_prenom,
            locataire.profession AS profession,
            locataire.telephone AS telephone,
            locataire.whatsapp AS whatsapp,
            locataire.email AS email,
            locataire.photo AS photo,
            locataire.sexe AS sexe,
            contrat.numero AS contrat_numero,
            contrat.date_entree AS date_entree,
            contrat.date_sortie AS date_sortie,
            contrat.loyer_nu AS loyer_nu,
            local.code AS local_code,
            local.intitule AS local_intitule,
            mandat.numero AS mandat_numero,
            mandat.intitule AS mandat_intitule
        FROM contrat
        INNER JOIN locataire
            ON locataire.matricule = contrat.locataire
        INNER JOIN local
            ON local.code = contrat.local
        INNER JOIN mandat
            ON mandat.numero = local.mandat
        WHERE contrat.etat = 'Actif'
          AND mandat.etat = 'Actif'
          AND mandat.mandant = :matricule
    ";

    $params = [":matricule" => $matricule];

    // Filtre optionnel : locataires d'un seul mandat (bouton sur la carte)
    if ($mandat_numero !== "") {
        $sql .= " AND mandat.numero = :mandat_numero";
        $params[":mandat_numero"] = $mandat_numero;
    }

    $sql .= " ORDER BY locataire.nom_prenom ASC, contrat.date_entree ASC";

    $stmt = $pdo->prepare($sql);
    foreach ($params as $cle => $valeur) {
        $stmt->bindParam($cle, $params[$cle]);
    }
    $stmt->execute();
    $lignes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $locataires = [];

    foreach ($lignes as $ligne) {
        $cle = $ligne["matricule"];

        if (!isset($locataires[$cle])) {
            $photo = trim((string)($ligne["photo"] ?? ""));

            if ($photo === "") {
                $photo_url = null;
            } elseif (strpos($photo, "http://") === 0 || strpos($photo, "https://") === 0) {
                $photo_url = $photo;
            } else {
                $photo_url = rtrim($base_photo, "/") . "/" . ltrim($photo, "/");
            }

            $locataires[$cle] = [
                "matricule" => $ligne["matricule"],
                "nom_prenom" => $ligne["nom_prenom"],
                "profession" => $ligne["profession"],
                "telephone" => $ligne["telephone"],
                "whatsapp" => $ligne["whatsapp"],
                "email" => $ligne["email"],
                "photo" => $ligne["photo"],
                "photo_url" => $photo_url,
                "sexe" => $ligne["sexe"],
                "nombre_locaux" => 0,
                "locaux" => []
            ];
        }

        $locataires[$cle]["locaux"][] = [
            "contrat_numero" => $ligne["contrat_numero"],
            "local_code" => $ligne["local_code"],
            "local_intitule" => $ligne["local_intitule"],
            "mandat_numero" => $ligne["mandat_numero"],
            "mandat_intitule" => $ligne["mandat_intitule"],
            "date_entree" => $ligne["date_entree"],
            "date_sortie" => $ligne["date_sortie"],
            "loyer_nu" => $ligne["loyer_nu"]
        ];
        $locataires[$cle]["nombre_locaux"] = count($locataires[$cle]["locaux"]);
    }

    echo json_encode([
        "success" => true,
        "locataires" => array_values($locataires),
        "total" => count($locataires)
    ]);
} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => "Erreur locataires", "error" => $e->getMessage()]);
}