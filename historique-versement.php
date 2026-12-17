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

function versNombre($valeur)
{
    $valeur = str_replace([' ', "\xC2\xA0"], '', (string)$valeur);
    $valeur = str_replace(',', '.', $valeur);
    return is_numeric($valeur) ? (float)$valeur : 0;
}

function jsonEnListe($json)
{
    if ($json === null || $json === '') return [];
    $data = json_decode((string)$json, true);
    if ($data === null) return [(string)$json];
    if (!is_array($data)) return [(string)$data];
    if (isset($data['libelle']) || isset($data['intitule']) || isset($data['montant']) || isset($data['id'])) {
        return [$data];
    }
    return array_values($data);
}

function lignesLibelleMontantFrais($json)
{
    $resultat = [];
    foreach (jsonEnListe($json) as $ligne) {
        if (!is_array($ligne)) continue;
        if (isset($ligne['produit']) && is_array($ligne['produit'])) $ligne = $ligne['produit'];
        if (isset($ligne['appel_loyer']) && is_array($ligne['appel_loyer'])) $ligne = $ligne['appel_loyer'];
        $libelle = trim((string)($ligne['libelle'] ?? $ligne['intitule'] ?? $ligne['nom'] ?? $ligne['designation'] ?? ''));
        $montant = versNombre($ligne['montant'] ?? $ligne['valeur'] ?? $ligne['montant_total'] ?? 0);
        $frais   = versNombre($ligne['frais'] ?? $ligne['frais_versement'] ?? 0);
        if ($libelle === '' && $montant == 0 && $frais == 0) continue;
        if ($libelle === '') $libelle = 'Sans libellé';
        $resultat[] = [
            "libelle" => $libelle,
            "montant" => $montant,
            "frais"   => $frais,
            "total"   => $montant - $frais,
        ];
    }
    return $resultat;
}

function lignesParIds($json, $parId)
{
    $resultat = [];
    foreach (jsonEnListe($json) as $item) {
        $id = '';
        if (is_string($item) || is_numeric($item)) {
            $id = (string)$item;
        } elseif (is_array($item)) {
            $id = (string)($item['id'] ?? $item['charge_fixe_id'] ?? $item['id_charge'] ?? '');
        }
        if ($id === '') continue;
        if (!isset($parId[$id])) continue;
        $resultat[] = [
            "id" => $id,
            "libelle" => $parId[$id]["libelle"],
            "montant" => $parId[$id]["montant"],
            "frais" => 0,
            "total" => $parId[$id]["montant"],
        ];
    }
    return $resultat;
}

function totalLignes($lignes)
{
    $total = 0;
    foreach ($lignes as $l) $total += (float)($l["total"] ?? $l["montant"] ?? 0);
    return $total;
}

try {
    require_once __DIR__ . "/../database/base.php";
    if (!isset($conn) && isset($pdo)) $conn = $pdo;
    if (!isset($conn)) {
        echo json_encode(["success" => false, "message" => "Connexion BDD introuvable"], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $matricule  = trim($_GET['matricule'] ?? '');
    $nom_prenom = trim($_GET['nom_prenom'] ?? '');
    $mandant = $matricule !== '' ? $matricule : $nom_prenom;
    if ($mandant === '') {
        echo json_encode(["success" => false, "message" => "Matricule du mandant requis"], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $noms_affichage = [
        1 => "Janvier", 2 => "Février", 3 => "Mars", 4 => "Avril",
        5 => "Mai", 6 => "Juin", 7 => "Juillet", 8 => "Août",
        9 => "Septembre", 10 => "Octobre", 11 => "Novembre", 12 => "Décembre"
    ];

    $charges_fixes_par_id = [];
    foreach ($conn->query("SELECT charge_fixe_id, intitule, montant FROM charge_fixe")->fetchAll(PDO::FETCH_ASSOC) as $c) {
        $charges_fixes_par_id[$c['charge_fixe_id']] = [
            "libelle" => $c['intitule'],
            "montant" => versNombre($c['montant']),
        ];
    }

    $charges_mandant_par_id = [];
    foreach ($conn->query("SELECT id_charge, intitule, montant FROM charge_mandant")->fetchAll(PDO::FETCH_ASSOC) as $c) {
        $charges_mandant_par_id[$c['id_charge']] = [
            "libelle" => $c['intitule'],
            "montant" => versNombre($c['montant']),
        ];
    }

    $stmt_historique = $conn->prepare("
        SELECT
            t.numero,
            t.date,
            t.objet,
            t.montant,
            t.frais,
            t.montant_total,
            t.etat,
            mandat.numero AS numero_mandat,
            mandat.intitule AS intitule_mandat
        FROM `transaction` t
        INNER JOIN mandat ON mandat.numero = t.expediteur
        WHERE mandat.mandant = :mandant
        AND t.etat = 'Succes'
        ORDER BY t.date DESC, t.heure DESC
    ");
    $stmt_historique->execute([":mandant" => $mandant]);
    $lignes_historique = $stmt_historique->fetchAll(PDO::FETCH_ASSOC);

    $stmt_operation = $conn->prepare("
        SELECT
            o.mois,
            o.annee,
            o.charge_fixe,
            o.charge_mandant,
            o.produit,
            o.charge_exceptionnelle,
            o.appel_loyer,
            o.regule_charge
        FROM operations o
        WHERE o.operation_id = :operation_id
        AND o.expediteur = :mandat
        AND o.destinataire = :mandant
        LIMIT 1
    ");

    $versements = [];
    $total_verse = 0;
    $total_frais = 0;

    foreach ($lignes_historique as $h) {
        $stmt_operation->execute([
            ":operation_id" => $h['numero'],
            ":mandat" => $h['numero_mandat'],
            ":mandant" => $mandant,
        ]);
        $op = $stmt_operation->fetch(PDO::FETCH_ASSOC) ?: [];

        $charges_fixes = lignesParIds($op["charge_fixe"] ?? null, $charges_fixes_par_id);
        $charges_mandant = lignesParIds($op["charge_mandant"] ?? null, $charges_mandant_par_id);
        $produits = lignesLibelleMontantFrais($op["produit"] ?? null);
        $charges_exceptionnelles = lignesLibelleMontantFrais($op["charge_exceptionnelle"] ?? null);
        $appels_loyer = lignesLibelleMontantFrais($op["appel_loyer"] ?? null);
        $regules_charge = lignesLibelleMontantFrais($op["regule_charge"] ?? null);

        // MÊME CALCUL QUE revenus.php §6 :
        // Versement = transaction.montant + Appel loyer - Régule charge
        $montant_total = versNombre($h['montant'])
            + totalLignes($appels_loyer)
            - totalLignes($regules_charge);

        $periode = "";
        if (!empty($op["mois"]) && !empty($op["annee"])) {
            $mois_num = (int)$op["mois"];
            $periode = strtolower($noms_affichage[$mois_num] ?? "") . " " . $op["annee"];
        }

        $total_verse += $montant_total;
        $total_frais += versNombre($h['frais']);

        $versements[] = [
            "numero" => $h['numero'],
            // ← C'EST CE CHAMP QUE LE BOUTON FACTURE ENVOIE
            "operation_id" => $h['numero'],
            "date" => date("d/m/Y", strtotime($h['date'])),
            "objet" => $h['objet'],
            "montant" => versNombre($h['montant']),
            "frais" => versNombre($h['frais']),
            "montant_total" => $montant_total,
            "etat" => $h['etat'],
            "periode" => $periode,
            "numero_mandat" => $h['numero_mandat'],
            "intitule_mandat" => $h['intitule_mandat'],
            "detail" => [
                "charge_fixe" => $charges_fixes,
                "charge_mandant" => $charges_mandant,
                "produit" => $produits,
                "charge_exceptionnelle" => $charges_exceptionnelles,
                "appel_loyer" => $appels_loyer,
                "regule_charge" => $regules_charge,
                "total_charge_fixe" => totalLignes($charges_fixes),
                "total_charge_mandant" => totalLignes($charges_mandant),
                "total_produit" => totalLignes($produits),
                "total_charge_exceptionnelle" => totalLignes($charges_exceptionnelles),
                "total_appel_loyer" => totalLignes($appels_loyer),
                "total_regule_charge" => totalLignes($regules_charge),
            ],
        ];
    }

    echo json_encode([
        "success" => true,
        "total_verse" => $total_verse,
        "total_frais" => $total_frais,
        "versements" => $versements
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Erreur serveur",
        "error" => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}