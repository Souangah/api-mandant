<?php
header("Content-Type: application/json; charset=utf-8");
header("Access-Control-Allow-Origin: *");

require_once "../database/base.php";

$matricule = $_GET["matricule"] ?? "";
$periode = $_GET["periode"] ?? "";

// Par défaut : mois en cours
if (!$periode || !preg_match("/^\d{4}-\d{2}$/", $periode)) {
  $periode = date("Y-m");
}

if (!$matricule) {
  echo json_encode(["success" => false, "message" => "Matricule requis."]);
  exit;
}

$sql = "
  SELECT
    fb.id,
    fb.motf_depart,
    fb.date_depart,
    fb.date_etat_lieu,
    fb.heure_etat_lieu,
    fb.etat,
    m.intitule AS mandat_intitule,
    loc.nom_prenom AS locataire_nom_prenom,
    l.intitule AS local_intitule
  FROM fin_bail fb
  INNER JOIN mandat m ON m.numero = fb.mandat
  INNER JOIN mandant md ON md.matricule = m.mandant
  LEFT JOIN locataire loc ON loc.matricule = fb.locataire
  LEFT JOIN local l ON l.code = fb.local
  WHERE md.matricule = :matricule
    AND fb.etat = 'En attente'
    AND DATE_FORMAT(fb.date_depart, '%Y-%m') = :periode
  ORDER BY fb.date_depart ASC
";

$stmt = $pdo->prepare($sql);
$stmt->bindParam(":matricule", $matricule);
$stmt->bindParam(":periode", $periode);
$stmt->execute();
$fins_bail = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode([
  "success" => true,
  "periode" => $periode,
  "fins_bail" => $fins_bail
]);