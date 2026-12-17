<?php
// ============================================================
// API : RÉCLAMATIONS CLOTURÉES DU MANDANT
// Appel : GET /api/reclamations-cloturees.php?matricule=M001&nom_prenom=...
// On accepte toutes les orthographes : Cloturer / Clôturer / Cloturée / Clôturée
// ============================================================
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

include __DIR__ . '/../database/base.php';

if (!isset($pdo)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Connexion base indisponible.']);
    exit;
}

$matricule  = trim((string)($_GET['matricule'] ?? ''));
$nom_prenom = trim((string)($_GET['nom_prenom'] ?? ''));

if ($matricule === '' && $nom_prenom === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'matricule ou nom_prenom requis.']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT
            r.reclamation_id,
            r.titre,
            r.objet,
            r.date_reclamation,
            r.heure_reclamation,
            r.etat,
            r.niveau_reclamation,
            r.observation,
            r.agent_traiteur,
            r.nom_prenon_agent,
            r.telephone_agent,
            r.date_debut_traitement,
            r.date_fin_traitement,
            r.facture,
            r.date_cloture,
            r.commentaire_cloture,
            r.preuve_reclamation,
            r.preuve_cloture,
            r.contrat,
            m.intitule AS mandat_intitule,
            lo.intitule AS local_intitule,
            loc.nom_prenom AS locataire_nom,
            loc.telephone AS locataire_telephone,
            loc.profession AS locataire_profession
        FROM nouvelle_reclamation r
        LEFT JOIN mandat m
            ON TRIM(m.numero) = TRIM(r.mandat)
        LEFT JOIN `local` lo
            ON TRIM(lo.code) = TRIM(r.local)
        LEFT JOIN locataire loc
            ON TRIM(loc.matricule) = TRIM(r.locataire)
            OR TRIM(loc.nom_prenom) = TRIM(r.locataire)
        WHERE TRIM(r.etat) IN ('Cloturer', 'Clôturer', 'Cloturee', 'Clôturée', 'Cloturée', 'Clôturer', 'Cloturé', 'Clôturé', 'Cloture', 'Clôture')
          AND (
                TRIM(r.mandant) = :matricule
                OR TRIM(r.mandant) = :nom
                OR TRIM(m.mandant) = :matricule2
              )
        ORDER BY r.date_cloture DESC, r.date_reclamation DESC, r.heure_reclamation DESC
    ");
    $stmt->bindParam(':matricule', $matricule, PDO::PARAM_STR);
    $stmt->bindParam(':nom', $nom_prenom, PDO::PARAM_STR);
    $stmt->bindParam(':matricule2', $matricule, PDO::PARAM_STR);
    $stmt->execute();

    $reclamations = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'etat' => 'Cloturer',
        'total' => count($reclamations),
        'reclamations' => $reclamations,
    ]);

} catch (Throwable $e) {
    error_log('reclamations-cloturees.php : ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur serveur.']);
}