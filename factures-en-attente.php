<?php
header("Content-Type: application/json; charset=utf-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET");

require_once "../database/base.php";

// GET : factures-en-attente.php?matricule=MAND001

$matricule = trim($_GET["matricule"] ?? "");

if (!$matricule) {
    echo json_encode(["success" => false, "message" => "Matricule requis."]);
    exit;
}

// ── Normalise une ligne de l'objet JSON ──
// Accepte : { designation, prix_vente, quantite }
//           { libelle, prix, qte } / { designation, montant, quantite } ...
function normaliserLigne($item) {
    if (is_string($item)) {
        return [
            "designation" => $item,
            "prix_vente" => 0,
            "quantite" => 1,
            "sous_total" => 0
        ];
    }
    if (!is_array($item)) {
        return null;
    }

    $designation = $item["designation"]
        ?? $item["libelle"]
        ?? $item["designations"]
        ?? $item["objet"]
        ?? $item["nom"]
        ?? "—";

    $prix = $item["prix_vente"]
        ?? $item["prix"]
        ?? $item["prix_unitaire"]
        ?? $item["montant"]
        ?? 0;

    $quantite = $item["quantite"]
        ?? $item["qte"]
        ?? $item["quantité"]
        ?? $item["nombre"]
        ?? 1;

    $prix = floatval(str_replace([" ", ","], ["", "."], (string) $prix));
    $quantite = floatval(str_replace([" ", ","], ["", "."], (string) $quantite));
    if ($quantite <= 0) $quantite = 1;

    $sousTotal = $item["sous_total"]
        ?? $item["total"]
        ?? $item["montant_total"]
        ?? ($prix * $quantite);
    $sousTotal = floatval(str_replace([" ", ","], ["", "."], (string) $sousTotal));

    return [
        "designation" => $designation,
        "prix_vente" => $prix,
        "quantite" => $quantite,
        "sous_total" => $sousTotal
    ];
}

// ── Décodage de la colonne objet (JSON) ──
function decoderObjet($objet) {
    if (!$objet) return [];

    $texte = trim((string) $objet);
    $json = json_decode($texte, true);

    // Ce n'est pas du JSON : on le garde comme une seule ligne
    if (!is_array($json)) {
        return [normaliserLigne($texte)];
    }

    // Cas 1 : tableau de lignes [ {designation, prix_vente, quantite}, ... ]
    if (array_is_list($json)) {
        $lignes = [];
        foreach ($json as $item) {
            $ligne = normaliserLigne($item);
            if ($ligne) $lignes[] = $ligne;
        }
        return $lignes;
    }

    // Cas 2 : objet avec une clé qui contient les lignes : { lignes: [...] } / { items: [...] } / { details: [...] }
    foreach (["lignes", "items", "details", "articles", "designations"] as $cle) {
        if (isset($json[$cle]) && is_array($json[$cle])) {
            return decoderObjet(json_encode($json[$cle]));
        }
    }

    // Cas 3 : une seule ligne { designation, prix_vente, quantite }
    $ligne = normaliserLigne($json);
    return $ligne ? [$ligne] : [];
}

try {
    $sql = "SELECT
                f.numero_facture,
                f.ref,
                f.objet,
                f.revenu,
                f.TVA,
                f.remise,
                f.montant_HT,
                f.montant_TTC,
                f.autre_taxe,
                f.agence,
                f.mandat,
                f.cible,
                f.etat_facture,
                f.date_heure,
                f.user_id,
                m.nom_prenom AS mandant_nom,
                m.telephone AS mandant_telephone,
                m.email AS mandant_email,
                md.intitule AS mandat_intitule,
                md.ville AS mandat_ville,
                md.quartier AS mandat_quartier
            FROM facture_agent f
            INNER JOIN mandant m
                ON m.matricule = f.cible
            LEFT JOIN mandat md
                ON md.numero = f.mandat
            WHERE f.cible = :matricule
              AND f.etat_facture = 'En attente'
            ORDER BY f.date_heure DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(":matricule", $matricule);
    $stmt->execute();
    $factures = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // On remplace l'objet JSON brut par ses lignes détaillées
    foreach ($factures as &$facture) {
        $facture["lignes"] = decoderObjet($facture["objet"] ?? "");
        unset($facture["objet"]);
    }
    unset($facture);

    echo json_encode([
        "success" => true,
        "total" => count($factures),
        "factures" => $factures
    ]);
} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
}