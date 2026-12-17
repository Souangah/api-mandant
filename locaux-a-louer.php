<?php
header("Content-Type: application/json; charset=utf-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET");
header("Access-Control-Allow-Headers: Content-Type");

require_once "../database/base.php"; // $pdo

// ─── 1. PARAMÈTRES ───
$matricule  = isset($_GET["matricule"])  ? trim($_GET["matricule"])  : "";
$nomPrenom  = isset($_GET["nom_prenom"]) ? trim($_GET["nom_prenom"]) : "";

if ($matricule === "" && $nomPrenom === "") {
    echo json_encode(["success" => false, "message" => "Matricule ou nom_prenom manquant."]);
    exit;
}

// Table des utilisateurs (agents) : matricule -> nom_prenom
// ⚠️ Adaptez le nom de la table / des colonnes si besoin
const TABLE_UTILISATEURS   = "utilisateur";
const COL_UTIL_MATRICULE   = "matricule";
const COL_UTIL_NOM         = "nom_prenom";

// Base des photos : https://sitee.sidneyespace.com/assets/images/local/
$basePhoto = "https://sitee.sidneyespace.com/assets/images/local/";

// Date vide / "0000-00-00" -> null
function dateOuNull($valeur) {
    $v = trim((string)($valeur ?? ""));
    if ($v === "" || strpos($v, "0000-00-00") === 0) return null;
    return $v;
}

// Texte vide -> null
function texteOuNull($valeur) {
    $v = trim((string)($valeur ?? ""));
    return $v === "" ? null : $v;
}

try {

    // ─── 2. MANDATS ACTIFS DU MANDANT ───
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
        echo json_encode(["success" => true, "locaux" => [], "total" => 0]);
        exit;
    }

    $placeholders = implode(",", array_fill(0, count($numerosMandats), "?"));

    // ─── 3. LOCAUX VACANTS + FIN DU DERNIER CONTRAT + COORDONNÉES DU MANDAT ───
    $sqlLocaux = "
        SELECT
            l.code,
            l.intitule,
            l.details,
            l.url,
            l.prix_loyer1,
            l.prix_loyer2,
            l.nombre_piece,
            l.etat,
            l.statut,
            m.numero          AS mandat_numero,
            m.intitule        AS mandat_intitule,
            m.quartier        AS mandat_quartier,
            m.ville           AS mandat_ville,
            m.type_bien       AS mandat_type_bien,
            MAX(c.date_sortie) AS date_fin_dernier_contrat,
            co.latitude        AS latitude,
            co.longitude       AS longitude
        FROM local AS l
        INNER JOIN mandat AS m
            ON m.numero = l.mandat
        LEFT JOIN contrat AS c
            ON c.local = l.code
        LEFT JOIN coordonnee AS co
            ON co.numero = m.numero
           AND co.coordonee_id = (
                SELECT MAX(co2.coordonee_id)
                FROM coordonnee AS co2
                WHERE co2.numero = m.numero
           )
        WHERE m.numero IN ($placeholders)
          AND l.etat = 'Vacant'
        GROUP BY l.code
        ORDER BY m.intitule ASC, l.intitule ASC
    ";
    $stmtLocaux = $pdo->prepare($sqlLocaux);
    $stmtLocaux->execute($numerosMandats);
    $locaux = $stmtLocaux->fetchAll(PDO::FETCH_ASSOC);

    if (empty($locaux)) {
        echo json_encode(["success" => true, "locaux" => [], "total" => 0]);
        exit;
    }

    $codesLocaux = array_column($locaux, "code");
    $placeholdersLocaux = implode(",", array_fill(0, count($codesLocaux), "?"));

    // ─── 4. PHOTOS DES LOCAUX (photo_local) ───
    $sqlPhotos = "
        SELECT local, photo
        FROM photo_local
        WHERE local IN ($placeholdersLocaux)
        ORDER BY date_ajout ASC, id ASC
    ";
    $stmtPhotos = $pdo->prepare($sqlPhotos);
    $stmtPhotos->execute($codesLocaux);
    $photosBrutes = $stmtPhotos->fetchAll(PDO::FETCH_ASSOC);

    $photosParLocal = [];
    foreach ($photosBrutes as $row) {
        $photo = trim((string)($row["photo"] ?? ""));
        if ($photo === "") continue;

        if (strpos($photo, "http") === 0) {
            $urlPhoto = $photo;
        } elseif (strpos($photo, "assets/") === 0) {
            $urlPhoto = "https://sitee.sidneyespace.com/" . $photo;
        } else {
            $urlPhoto = $basePhoto . $photo;
        }
        $photosParLocal[$row["local"]][] = $urlPhoto;
    }

    // ─── 5. NOMBRE DE RÉSERVATIONS PAR LOCAL (reservation_client) ───
    $sqlNbReservations = "
        SELECT local, COUNT(*) AS nombre
        FROM reservation_client
        WHERE local IN ($placeholdersLocaux)
        GROUP BY local
    ";
    $stmtNbReservations = $pdo->prepare($sqlNbReservations);
    $stmtNbReservations->execute($codesLocaux);
    $reservationsParLocal = [];
    foreach ($stmtNbReservations->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $reservationsParLocal[$row["local"]] = (int)$row["nombre"];
    }

    // ─── 6. VISITES (visite_client + réservation + type de réservation) ───
    // Le local est pris sur la visite, ou à défaut sur la réservation liée.
    $sqlVisites = "
        SELECT
            v.visite_id,
            v.reservation,
            COALESCE(NULLIF(v.local, ''), r.local) AS local,
            v.etat,
            v.executer_par,
            COALESCE(NULLIF(u." . COL_UTIL_NOM . ", ''), v.executer_par) AS executer_par_nom,
            v.commentaire_execution,
            v.date_execution,
            r.nom_prenom      AS client,
            r.date            AS date_reservation,
            tr.libelle        AS type_reservation
        FROM visite_client AS v
        LEFT JOIN reservation_client AS r
            ON r.numero = v.reservation
        LEFT JOIN type_reservation AS tr
            ON tr.id_reservation = r.type_reservation
        LEFT JOIN " . TABLE_UTILISATEURS . " AS u
            ON u." . COL_UTIL_MATRICULE . " = v.executer_par
        WHERE v.local IN ($placeholdersLocaux)
           OR ((v.local IS NULL OR v.local = '') AND r.local IN ($placeholdersLocaux))
    ";
    $stmtVisites = $pdo->prepare($sqlVisites);
    $stmtVisites->execute(array_merge($codesLocaux, $codesLocaux));

    $visitesParLocal = [];
    $reservationsAvecVisite = [];
    foreach ($stmtVisites->fetchAll(PDO::FETCH_ASSOC) as $row) {
        if (!empty($row["reservation"])) {
            $reservationsAvecVisite[$row["reservation"]] = true;
        }
        $visitesParLocal[$row["local"]][] = [
            "id"                  => $row["visite_id"],
            "reservation"         => texteOuNull($row["reservation"]),
            "client"              => texteOuNull($row["client"]),
            "type_reservation"    => texteOuNull($row["type_reservation"]),
            "date_reservation"    => dateOuNull($row["date_reservation"]),
            "etat"                => texteOuNull($row["etat"]),
            "date_visite"         => dateOuNull($row["date_execution"]),
            "effectuee_par"       => texteOuNull($row["executer_par_nom"]),
            "effectuee_par_matricule" => texteOuNull($row["executer_par"]),
            "commentaire"         => texteOuNull($row["commentaire_execution"])
        ];
    }

    // ─── 7. ANCIENNES VISITES ENREGISTRÉES DANS reservation_client ───
    // (date_visite renseignée, sans ligne correspondante dans visite_client)
    $sqlVisitesResa = "
        SELECT
            r.numero,
            r.local,
            r.nom_prenom,
            r.date,
            r.date_visite,
            r.visiter_par,
            COALESCE(NULLIF(u." . COL_UTIL_NOM . ", ''), r.visiter_par) AS visiter_par_nom,
            r.etat_visite,
            r.observation_visite,
            tr.libelle AS type_reservation
        FROM reservation_client AS r
        LEFT JOIN type_reservation AS tr
            ON tr.id_reservation = r.type_reservation
        LEFT JOIN " . TABLE_UTILISATEURS . " AS u
            ON u." . COL_UTIL_MATRICULE . " = r.visiter_par
        WHERE r.local IN ($placeholdersLocaux)
          AND r.date_visite IS NOT NULL
          AND r.date_visite <> '0000-00-00'
    ";
    $stmtVisitesResa = $pdo->prepare($sqlVisitesResa);
    $stmtVisitesResa->execute($codesLocaux);
    foreach ($stmtVisitesResa->fetchAll(PDO::FETCH_ASSOC) as $row) {
        if (isset($reservationsAvecVisite[$row["numero"]])) continue; // déjà compté
        $visitesParLocal[$row["local"]][] = [
            "id"                  => "R-" . $row["numero"],
            "reservation"         => $row["numero"],
            "client"              => texteOuNull($row["nom_prenom"]),
            "type_reservation"    => texteOuNull($row["type_reservation"]),
            "date_reservation"    => dateOuNull($row["date"]),
            "etat"                => texteOuNull($row["etat_visite"]),
            "date_visite"         => dateOuNull($row["date_visite"]),
            "effectuee_par"       => texteOuNull($row["visiter_par_nom"]),
            "effectuee_par_matricule" => texteOuNull($row["visiter_par"]),
            "commentaire"         => texteOuNull($row["observation_visite"])
        ];
    }

    // ─── 8. ASSEMBLAGE FINAL ───
    foreach ($locaux as &$local) {
        $code = $local["code"];

        $local["photos"] = $photosParLocal[$code] ?? [];
        $local["photo_principale"] = $local["photos"][0] ?? null;
        $local["prix_loyer1"] = (float)$local["prix_loyer1"];
        $local["prix_loyer2"] = (float)$local["prix_loyer2"];

        // Coordonnées : float ou null
        $lat = trim((string)($local["latitude"] ?? ""));
        $lng = trim((string)($local["longitude"] ?? ""));
        $local["latitude"]  = ($lat !== "" && (float)$lat != 0) ? (float)$lat : null;
        $local["longitude"] = ($lng !== "" && (float)$lng != 0) ? (float)$lng : null;
        $local["localisable"] = ($local["latitude"] !== null && $local["longitude"] !== null);

        // Visites : la plus récente en premier
        $visites = $visitesParLocal[$code] ?? [];
        usort($visites, function ($a, $b) {
            return strcmp((string)($b["date_visite"] ?? ""), (string)($a["date_visite"] ?? ""));
        });

        $local["nombre_reservations"] = $reservationsParLocal[$code] ?? 0;
        $local["nombre_visites"]      = count($visites);
        $local["derniere_visite"]     = $visites[0]["date_visite"] ?? null;
        $local["visites"]             = $visites;
    }
    unset($local);

    echo json_encode([
        "success" => true,
        "locaux"  => $locaux,
        "total"   => count($locaux)
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    echo json_encode([
        "success" => false,
        "message" => "Erreur base de données.",
        "error"   => $e->getMessage()
    ]);
}