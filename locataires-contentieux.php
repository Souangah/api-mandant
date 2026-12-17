<?php
header("Content-Type: application/json; charset=utf-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET");
header("Access-Control-Allow-Headers: Content-Type");

require_once "../database/base.php"; // $pdo

// Table des utilisateurs : matricule -> nom_prenom
// ⚠️ Adaptez le nom de la table / des colonnes si besoin
const TABLE_UTILISATEURS = "utilisateur";
const COL_UTIL_MATRICULE = "matricule";
const COL_UTIL_NOM       = "nom_prenom";

$matricule    = isset($_GET["matricule"])  ? trim($_GET["matricule"])  : "";
$nomPrenom    = isset($_GET["nom_prenom"]) ? trim($_GET["nom_prenom"]) : "";
$mandatFiltre = isset($_GET["mandat"])     ? trim($_GET["mandat"])     : "";

if ($matricule === "" && $nomPrenom === "") {
    echo json_encode(["success" => false, "message" => "Matricule ou nom_prenom manquant."]);
    exit;
}

// Photos locataires : https://sidneyespace.com/Demo_Immobilier/assets/locataire/
$basePhotoLocataire = "https://sidneyespace.com/Demo_Immobilier/assets/locataire/";

// Expression SQL : nom de l'utilisateur, sinon le matricule brut
function nomUtilisateurSql($aliasUtil, $colonneMatricule) {
    return "COALESCE(NULLIF($aliasUtil." . COL_UTIL_NOM . ", ''), $colonneMatricule)";
}

try {

    // ─── 1. MANDATS ACTIFS DU MANDANT ───
    $sqlMandats = "
        SELECT numero
        FROM mandat
        WHERE mandant = :matricule
          AND etat = 'Actif'
    ";
    $stmtMandats = $pdo->prepare($sqlMandats);
    $stmtMandats->bindParam(":matricule", $matricule, PDO::PARAM_STR);
    $stmtMandats->execute();
    $numerosMandats = $stmtMandats->fetchAll(PDO::FETCH_COLUMN);

    if (empty($numerosMandats)) {
        echo json_encode(["success" => true, "contentieux" => [], "total" => 0]);
        exit;
    }

    $placeholders = implode(",", array_fill(0, count($numerosMandats), "?"));

    // ─── 2. CONTENTIEUX + LOCATAIRE + LOCAL + MANDAT + AUTEUR ───
    $sql = "
        SELECT
            sc.id,
            sc.mandat,
            sc.locataire,
            sc.contrat,
            sc.local,
            sc.titre,
            sc.description,
            sc.date_heure,
            sc.saisir_par                               AS saisir_par_matricule,
            " . nomUtilisateurSql("u", "sc.saisir_par") . " AS saisir_par,
            sc.etat,
            sc.commentaire_validation,
            sc.date_validation,
            sc.commentaire_rejet,
            sc.date_rejet,
            sc.commentaire_cloture,
            sc.date_cloture,
            loc.nom_prenom  AS locataire_nom,
            loc.profession  AS locataire_profession,
            loc.photo       AS locataire_photo,
            l.intitule      AS local_intitule,
            m.intitule      AS mandat_intitule
        FROM service_contencieux AS sc
        LEFT JOIN locataire AS loc
            ON loc.matricule = sc.locataire
        LEFT JOIN local AS l
            ON l.code = sc.local
        LEFT JOIN mandat AS m
            ON m.numero = sc.mandat
        LEFT JOIN " . TABLE_UTILISATEURS . " AS u
            ON u." . COL_UTIL_MATRICULE . " = sc.saisir_par
        WHERE sc.mandat IN ($placeholders)
    ";
    $params = $numerosMandats;

    // Filtre optionnel : un seul mandat (bouton sur la carte Patrimoine)
    if ($mandatFiltre !== "") {
        $sql .= " AND sc.mandat = ?";
        $params[] = $mandatFiltre;
    }

    $sql .= " ORDER BY sc.date_heure DESC, sc.id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $contentieux = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($contentieux)) {
        echo json_encode(["success" => true, "contentieux" => [], "total" => 0]);
        exit;
    }

    // ─── 3. ÉVOLUTION : historique de chaque contentieux + auteur ───
    $ids = array_column($contentieux, "id");
    $placeholdersIds = implode(",", array_fill(0, count($ids), "?"));

    $sqlHisto = "
        SELECT
            h.service_contentieux,
            h.rapport,
            h.taux_avancement,
            h.date_heure,
            h.saisir_par                               AS saisir_par_matricule,
            " . nomUtilisateurSql("u", "h.saisir_par") . " AS saisir_par,
            h.etat
        FROM `historique-contentieux` AS h
        LEFT JOIN " . TABLE_UTILISATEURS . " AS u
            ON u." . COL_UTIL_MATRICULE . " = h.saisir_par
        WHERE h.service_contentieux IN ($placeholdersIds)
        ORDER BY h.date_heure ASC, h.id ASC
    ";
    $stmtHisto = $pdo->prepare($sqlHisto);
    $stmtHisto->execute($ids);
    $histoBrut = $stmtHisto->fetchAll(PDO::FETCH_ASSOC);

    $histoParContentieux = [];
    foreach ($histoBrut as $row) {
        $histoParContentieux[$row["service_contentieux"]][] = $row;
    }

    // ─── 4. ASSEMBLAGE ───
    foreach ($contentieux as &$c) {
        // Photo locataire
        $photo = trim((string)($c["locataire_photo"] ?? ""));
        if ($photo === "") {
            $c["locataire_photo"] = null;
        } elseif (strpos($photo, "http") === 0) {
            $c["locataire_photo"] = $photo;
        } elseif (strpos($photo, "assets/") === 0) {
            $c["locataire_photo"] = "https://sidneyespace.com/Demo_Immobilier/" . $photo;
        } else {
            $c["locataire_photo"] = $basePhotoLocataire . $photo;
        }

        // Évolution chronologique
        $evolution = $histoParContentieux[$c["id"]] ?? [];
        $c["evolution"] = $evolution;
        $c["nombre_etapes"] = count($evolution);

        // Taux d'avancement = dernière étape de l'historique
        $dernier = end($evolution);
        $c["taux_avancement"] = $dernier ? $dernier["taux_avancement"] : null;
        $c["derniere_etape_date"] = $dernier ? $dernier["date_heure"] : null;
    }
    unset($c);

    echo json_encode([
        "success" => true,
        "contentieux" => $contentieux,
        "total" => count($contentieux)
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    echo json_encode([
        "success" => false,
        "message" => "Erreur base de données.",
        "error" => $e->getMessage()
    ]);
}