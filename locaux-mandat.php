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

    $numero_mandat = trim($_GET['mandat'] ?? '');

    if ($numero_mandat === '') {
        echo json_encode(["success" => false, "message" => "Numéro du mandat requis"], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // ─── Période : ?periode=2026-10 ou ?mois=10&annee=2026, sinon période en cours ───
    $periode_param = trim($_GET['periode'] ?? '');
    $mois_param = trim($_GET['mois'] ?? '');
    $annee_param = trim($_GET['annee'] ?? '');

    if ($periode_param !== '' && preg_match('/^(\d{4})-(\d{1,2})$/', $periode_param, $m)) {
        $annee = (int)$m[1];
        $mois_num = (int)$m[2];
    } elseif ($mois_param !== '' && $annee_param !== '') {
        $mois_num = (int)$mois_param;
        $annee = (int)$annee_param;
    } else {
        $mois_num = (int)date("n");
        $annee = (int)date("Y");
    }
    if ($mois_num < 1 || $mois_num > 12) {
        $mois_num = (int)date("n");
        $annee = (int)date("Y");
    }

    $mois_padded = str_pad((string)$mois_num, 2, "0", STR_PAD_LEFT);
    $periode = $annee . "-" . $mois_padded;

    $noms_mois = [
        1 => "janvier", 2 => "février", 3 => "mars", 4 => "avril",
        5 => "mai", 6 => "juin", 7 => "juillet", 8 => "août",
        9 => "septembre", 10 => "octobre", 11 => "novembre", 12 => "décembre"
    ];
    $nom_mois = $noms_mois[$mois_num];
    $periode_label = $nom_mois . " " . $annee;

    // ─── Mandat pour le titre de la page ───
    $sql_mandat = "
        SELECT
            mandat.numero,
            mandat.intitule,
            mandat.ville,
            mandat.quartier,
            mandat.type_bien
        FROM mandat
        WHERE TRIM(mandat.numero) = :numero
        LIMIT 1
    ";
    $stmt = $conn->prepare($sql_mandat);
    $stmt->bindParam(":numero", $numero_mandat, PDO::PARAM_STR);
    $stmt->execute();
    $mandat = $stmt->fetch(PDO::FETCH_ASSOC);

    // ─── Tous les locaux du mandat : Vacant, Occuper, Reserver, Inactif ───
    $sql_locaux = "
        SELECT
            `local`.code,
            `local`.intitule,
            `local`.etat,
            `local`.motif_local_inactif
        FROM `local`
        WHERE TRIM(`local`.mandat) = :numero
        ORDER BY `local`.intitule ASC
    ";
    $stmt = $conn->prepare($sql_locaux);
    $stmt->bindParam(":numero", $numero_mandat, PDO::PARAM_STR);
    $stmt->execute();
    $locaux = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // ─── Contrats Actifs des locaux de ce mandat ───
    $contrat_par_local = [];
    $contrats = [];
    $dernier_contrat_par_local = [];

    if (!empty($locaux)) {
        $codes = array_column($locaux, "code");
        $intitules = array_column($locaux, "intitule");

        $placeholders_codes = [];
        foreach ($codes as $i => $v) {
            $placeholders_codes[] = ":c" . $i;
        }
        $placeholders_intitules = [];
        foreach ($intitules as $i => $v) {
            $placeholders_intitules[] = ":t" . $i;
        }

        $sql_contrats = "
            SELECT
                contrat.numero AS numero_contrat,
                contrat.locataire AS locataire_colonne,
                contrat.local AS local_colonne,
                contrat.date_entree,
                contrat.date_sortie,
                contrat.etat AS etat_contrat
            FROM contrat
            WHERE TRIM(LOWER(contrat.etat)) = 'actif'
            AND (
                TRIM(contrat.local) IN (" . implode(",", $placeholders_codes) . ")
                OR TRIM(contrat.local) IN (" . implode(",", $placeholders_intitules) . ")
            )
        ";
        $stmt = $conn->prepare($sql_contrats);
        foreach ($codes as $i => $v) {
            $stmt->bindParam(":c" . $i, $codes[$i], PDO::PARAM_STR);
        }
        foreach ($intitules as $i => $v) {
            $stmt->bindParam(":t" . $i, $intitules[$i], PDO::PARAM_STR);
        }
        $stmt->execute();
        $contrats = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // ─── Locataires de ces contrats ───
        $locataires_colonne = array_unique(array_column($contrats, "locataire_colonne"));
        $locataire_par_cle = [];

        if (!empty($locataires_colonne)) {
            $placeholders_loc = [];
            foreach ($locataires_colonne as $i => $v) {
                $placeholders_loc[] = ":l" . $i;
            }

            $sql_locataires = "
                SELECT
                    locataire.matricule,
                    locataire.nom_prenom,
                    locataire.profession
                FROM locataire
                WHERE TRIM(locataire.matricule) IN (" . implode(",", $placeholders_loc) . ")
                OR TRIM(locataire.nom_prenom) IN (" . implode(",", $placeholders_loc) . ")
            ";
            $stmt = $conn->prepare($sql_locataires);
            foreach ($locataires_colonne as $i => $v) {
                $stmt->bindParam(":l" . $i, $locataires_colonne[$i], PDO::PARAM_STR);
            }
            $stmt->execute();
            $locataires = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($locataires as $loc) {
                $locataire_par_cle[trim($loc["matricule"])] = $loc;
                $locataire_par_cle[trim($loc["nom_prenom"])] = $loc;
            }
        }

        // ─── Association contrat -> local ───
        $code_par_intitule = [];
        foreach ($locaux as $l) {
            $code_par_intitule[trim($l["intitule"])] = $l["code"];
        }

        foreach ($contrats as $c) {
            $cle_local = trim($c["local_colonne"]);
            $code_local = $code_par_intitule[$cle_local] ?? $cle_local;

            $loc = $locataire_par_cle[trim($c["locataire_colonne"])] ?? null;

            $contrat_par_local[$code_local] = [
                "numero_contrat" => $c["numero_contrat"],
                "nom_locataire" => $loc ? $loc["nom_prenom"] : trim($c["locataire_colonne"]),
                "profession" => $loc ? $loc["profession"] : "",
                "date_entree" => $c["date_entree"] ?? "",
                "date_sortie" => $c["date_sortie"] ?? "",
                "loyer_nu_attendu" => 0
            ];
        }

        // ─── Dernier contrat de chaque local (pour les Vacants) ───
        // On prend le contrat avec la date_sortie la plus récente.
        // Si date_sortie est vide, on prend la date_entree la plus récente.
        $placeholders_codes_2 = [];
        foreach ($codes as $i => $v) {
            $placeholders_codes_2[] = ":dc" . $i;
        }
        $placeholders_intitules_2 = [];
        foreach ($intitules as $i => $v) {
            $placeholders_intitules_2[] = ":dt" . $i;
        }

        $sql_derniers = "
            SELECT
                contrat.local AS local_colonne,
                contrat.date_entree,
                contrat.date_sortie
            FROM contrat
            WHERE TRIM(contrat.local) IN (" . implode(",", $placeholders_codes_2) . ")
            OR TRIM(contrat.local) IN (" . implode(",", $placeholders_intitules_2) . ")
            ORDER BY contrat.date_sortie DESC, contrat.date_entree DESC
        ";
        $stmt = $conn->prepare($sql_derniers);
        foreach ($codes as $i => $v) {
            $stmt->bindParam(":dc" . $i, $codes[$i], PDO::PARAM_STR);
        }
        foreach ($intitules as $i => $v) {
            $stmt->bindParam(":dt" . $i, $intitules[$i], PDO::PARAM_STR);
        }
        $stmt->execute();
        $derniers_contrats = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($derniers_contrats as $dc) {
            $cle_local = trim($dc["local_colonne"]);
            $code_local = $code_par_intitule[$cle_local] ?? $cle_local;

            // Premier rencontré = le plus récent, on ne l'écrase pas
            if (isset($dernier_contrat_par_local[$code_local])) {
                continue;
            }

            $date_fin = trim((string)($dc["date_sortie"] ?? ""));
            if ($date_fin === "" || $date_fin === "0000-00-00" || $date_fin === "0000-00-00 00:00:00") {
                $date_fin = trim((string)($dc["date_entree"] ?? ""));
            }

            $dernier_contrat_par_local[$code_local] = $date_fin;
        }

        // ─── Loyer nu attendu : loyer.montant du contrat Actif pour la période ───
        $numeros_contrat = array_column($contrats, "numero_contrat");

        if (!empty($numeros_contrat)) {
            $placeholders_contrat = [];
            foreach ($numeros_contrat as $i => $v) {
                $placeholders_contrat[] = ":k" . $i;
            }

            $sql_loyers = "
                SELECT
                    loyer.numero,
                    loyer.contrat,
                    loyer.montant,
                    loyer.code_mois,
                    loyer.mois,
                    loyer.annee
                FROM loyer
                WHERE TRIM(loyer.contrat) IN (" . implode(",", $placeholders_contrat) . ")
            ";
            $stmt = $conn->prepare($sql_loyers);
            foreach ($numeros_contrat as $i => $v) {
                $stmt->bindParam(":k" . $i, $numeros_contrat[$i], PDO::PARAM_STR);
            }
            $stmt->execute();
            $loyers = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $code_local_par_contrat = [];
            foreach ($contrats as $c) {
                $cle = trim($c["local_colonne"]);
                $code_local_par_contrat[trim($c["numero_contrat"])] = $code_par_intitule[$cle] ?? $cle;
            }

            foreach ($loyers as $lo) {
                $code_mois = strtolower(trim((string)($lo["code_mois"] ?? "")));
                $mois_col = strtolower(trim((string)($lo["mois"] ?? "")));
                $annee_col = trim((string)($lo["annee"] ?? ""));

                $est_periode = false;

                if (
                    $code_mois === $periode ||
                    $code_mois === $annee . "/" . $mois_padded ||
                    $code_mois === $mois_padded . "/" . $annee ||
                    $code_mois === $annee . "-" . $mois_num ||
                    $code_mois === $mois_num . "-" . $annee ||
                    $code_mois === $annee . $mois_padded ||
                    $code_mois === $nom_mois . " " . $annee ||
                    $code_mois === $nom_mois . "-" . $annee
                ) {
                    $est_periode = true;
                }

                if (!$est_periode && $annee_col !== "" && (int)$annee_col === $annee) {
                    if (
                        $mois_col === $nom_mois ||
                        $mois_col === (string)$mois_num ||
                        $mois_col === $mois_padded ||
                        $mois_col === $nom_mois . " " . $annee ||
                        $mois_col === $mois_padded . "-" . $annee ||
                        $mois_col === $annee . "-" . $mois_padded
                    ) {
                        $est_periode = true;
                    }
                }

                if (!$est_periode) {
                    continue;
                }

                $montant_brut = trim((string)($lo["montant"] ?? ""));
                $montant_nettoye = str_replace(["\xC2\xA0", " ", "F", "CFA", "FCFA", "f", "cfa"], "", $montant_brut);
                $montant = 0;
                if ($montant_nettoye !== "") {
                    if (preg_match('/^(.*)[.,](\d{1,2})$/', $montant_nettoye, $m)) {
                        $entier = preg_replace('/[^\d\-]/', '', $m[1]);
                        $montant = (float)($entier . "." . $m[2]);
                    } else {
                        $montant = (float)preg_replace('/[^\d\-]/', '', $montant_nettoye);
                    }
                }

                $code_local = $code_local_par_contrat[trim($lo["contrat"])] ?? null;

                if ($code_local !== null && isset($contrat_par_local[$code_local])) {
                    $contrat_par_local[$code_local]["loyer_nu_attendu"] = $montant;
                }
            }
        }
    }

    // ─── Assemblage final ───
    $resultat = [];
    $nombre_vacant = 0;
    $nombre_occuper = 0;
    $nombre_reserver = 0;
    $nombre_inactif = 0;

    foreach ($locaux as $l) {
        $etat = trim($l["etat"] ?? "");
        if ($etat === "Vacant") {
            $nombre_vacant++;
        } elseif ($etat === "Occuper") {
            $nombre_occuper++;
        } elseif ($etat === "Reserver") {
            $nombre_reserver++;
        } elseif ($etat === "Inactif") {
            $nombre_inactif++;
        }

        $contrat = $contrat_par_local[$l["code"]] ?? null;

        $resultat[] = [
            "code" => $l["code"],
            "intitule" => $l["intitule"],
            "etat" => $etat,
            "motif_local_inactif" => trim((string)($l["motif_local_inactif"] ?? "")),
            "nom_locataire" => $contrat ? $contrat["nom_locataire"] : "",
            "profession" => $contrat ? $contrat["profession"] : "",
            "date_entree" => $contrat ? $contrat["date_entree"] : "",
            "date_sortie" => $contrat ? $contrat["date_sortie"] : "",
            "numero_contrat" => $contrat ? $contrat["numero_contrat"] : "",
            // Date de fin du dernier contrat (sert pour "Vacant depuis")
            "date_fin_dernier_contrat" => $dernier_contrat_par_local[$l["code"]] ?? ""
        ];
    }

    $loyer_nu_attendu_global = 0;
    foreach ($contrat_par_local as $c) {
        $loyer_nu_attendu_global += (float)($c["loyer_nu_attendu"] ?? 0);
    }

    echo json_encode([
        "success" => true,
        "mandat" => $mandat ?: ["numero" => $numero_mandat, "intitule" => "", "ville" => "", "quartier" => "", "type_bien" => ""],
        "locaux" => $resultat,
        "total" => count($resultat),
        "nombre_vacant" => $nombre_vacant,
        "nombre_occuper" => $nombre_occuper,
        "nombre_reserver" => $nombre_reserver,
        "nombre_inactif" => $nombre_inactif,
        "loyer_nu_attendu_global" => $loyer_nu_attendu_global,
        "periode" => $periode,
        "periode_label" => $periode_label
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Erreur serveur",
        "error" => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}