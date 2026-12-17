<?php
// api/fiche-occupation.php
// Reproduit le PDF de la fiche d'occupation web, pour l'app.
// GET : ?matricule=XXX&periode=10|2026&mandat=MANDAT123 (mandat optionnel)

require_once "../database/base.php"; // $pdo
require_once "../libraries/fpdf/fpdf.php";

$matricule = isset($_GET["matricule"]) ? trim($_GET["matricule"]) : "";
$periodeRaw = isset($_GET["periode"]) ? trim($_GET["periode"]) : "";
$mandatDemande = isset($_GET["mandat"]) ? trim($_GET["mandat"]) : "";

if ($matricule === "" || $periodeRaw === "") {
    http_response_code(400);
    echo "Matricule ou periode manquant.";
    exit;
}

$parts = explode("|", $periodeRaw);
if (count($parts) !== 2) {
    http_response_code(400);
    echo "Periode invalide. Format attendu : mois|annee (ex : 10|2026).";
    exit;
}
$mois_select = (int)$parts[0];
$annee_select = (int)$parts[1];
if ($mois_select < 1 || $mois_select > 12 || $annee_select < 2000) {
    http_response_code(400);
    echo "Periode invalide.";
    exit;
}

$nom_mois_fr = [
    1 => 'Janvier', 2 => 'Février', 3 => 'Mars',
    4 => 'Avril', 5 => 'Mai', 6 => 'Juin',
    7 => 'Juillet', 8 => 'Aout', 9 => 'Septembre',
    10 => 'Octobre', 11 => 'Novembre', 12 => 'Décembre',
];
$libelle_periode = $nom_mois_fr[$mois_select] . ' ' . $annee_select;
$mois_nom_select = $nom_mois_fr[$mois_select];

function enc($str) {
    return iconv('UTF-8', 'ISO-8859-1//TRANSLIT', (string)$str);
}
function nf($val) {
    $v = (float) str_replace([' ', ','], ['', '.'], (string)$val);
    return number_format($v, 0, ',', ' ');
}
function dateSortieVide($d) {
    return $d === null || $d === '' || $d === '0000-00-00';
}
function fmtPayeAttente($paye, $attente) {
    $parts = [];
    if ($paye > 0) $parts[] = nf($paye) . ' F';
    if ($attente > 0) $parts[] = nf($attente) . ' F (att.)';
    return empty($parts) ? '-' : implode(' + ', $parts);
}

try {

    // ─── 1. Mandat du mandant ───
    // Si l'app envoie un mandat, on le vérifie. Sinon on prend le 1er mandat actif du mandant.
    if ($mandatDemande !== "") {
        $stmtM = $pdo->prepare("
            SELECT m.*, md.nom_prenom AS mandant_nom, md.telephone AS mandant_tel, md.matricule AS mandant_matricule
            FROM mandat m
            LEFT JOIN mandant md ON md.matricule = m.mandant
            WHERE m.numero = :mandat AND m.mandant = :matricule
        ");
        $stmtM->bindParam(":mandat", $mandatDemande, PDO::PARAM_STR);
        $stmtM->bindParam(":matricule", $matricule, PDO::PARAM_STR);
        $stmtM->execute();
        $mandat = $stmtM->fetch(PDO::FETCH_ASSOC);
    } else {
        $stmtM = $pdo->prepare("
            SELECT m.*, md.nom_prenom AS mandant_nom, md.telephone AS mandant_tel, md.matricule AS mandant_matricule
            FROM mandat m
            LEFT JOIN mandant md ON md.matricule = m.mandant
            WHERE m.mandant = :matricule AND m.etat = 'actif'
            ORDER BY m.intitule ASC
            LIMIT 1
        ");
        $stmtM->bindParam(":matricule", $matricule, PDO::PARAM_STR);
        $stmtM->execute();
        $mandat = $stmtM->fetch(PDO::FETCH_ASSOC);
    }

    if (!$mandat) {
        http_response_code(404);
        echo "Mandat introuvable pour ce mandant.";
        exit;
    }
    $mandat_num = $mandat["numero"];

    // ─── 2. Gestionnaires / Agents (identique au fichier web) ───
    $gestionnaire_nom = 'Aucun';
    $gestionnaire_telephone = '';
    $stmtGestionnaire = $pdo->prepare("
        SELECT u.nom_prenom, u.telephone
        FROM contact_pro cp
        JOIN utilisateur u ON u.matricule = cp.agent
        WHERE cp.locataire = :mandat_num
          AND cp.etat = 'Actif'
          AND u.role = 'Gestionnaire'
        LIMIT 1
    ");
    $stmtGestionnaire->bindParam(":mandat_num", $mandat_num, PDO::PARAM_STR);
    $stmtGestionnaire->execute();
    $gestionnaire = $stmtGestionnaire->fetch(PDO::FETCH_ASSOC);
    if ($gestionnaire) {
        $gestionnaire_nom = $gestionnaire['nom_prenom'];
        $gestionnaire_telephone = $gestionnaire['telephone'] ?? '';
    }

    $gestionnaire_mandant_nom = 'Aucun';
    $gestionnaire_mandant_telephone = '';
    if (!empty($mandat['mandant_matricule'])) {
        $stmtGestMandant = $pdo->prepare("
            SELECT u.nom_prenom, u.telephone
            FROM mandant_gestionnaire mg
            JOIN utilisateur u ON u.matricule = mg.gestionnaire
            WHERE mg.mandant = :mandant_matricule
              AND mg.etat = 'Actif'
            LIMIT 1
        ");
        $stmtGestMandant->bindParam(":mandant_matricule", $mandat['mandant_matricule'], PDO::PARAM_STR);
        $stmtGestMandant->execute();
        $gestMandant = $stmtGestMandant->fetch(PDO::FETCH_ASSOC);
        if ($gestMandant) {
            $gestionnaire_mandant_nom = $gestMandant['nom_prenom'];
            $gestionnaire_mandant_telephone = $gestMandant['telephone'] ?? '';
        }
    }

    $agent_amenagement_nom = 'Aucun';
    $agent_amenagement_telephone = '';
    $stmtAgentAmen = $pdo->prepare("
        SELECT u.nom_prenom, u.telephone
        FROM mandat_agent_amenagement maa
        JOIN utilisateur u ON u.matricule = maa.agent
        WHERE maa.mandat = :mandat_num
          AND maa.etat = 'Actif'
        LIMIT 1
    ");
    $stmtAgentAmen->bindParam(":mandat_num", $mandat_num, PDO::PARAM_STR);
    $stmtAgentAmen->execute();
    $agentAmen = $stmtAgentAmen->fetch(PDO::FETCH_ASSOC);
    if ($agentAmen) {
        $agent_amenagement_nom = $agentAmen['nom_prenom'];
        $agent_amenagement_telephone = $agentAmen['telephone'] ?? '';
    }

    $date_debut = $annee_select . '-' . str_pad($mois_select, 2, '0', STR_PAD_LEFT) . '-01';
    $date_fin = date('Y-m-t', strtotime($date_debut));
    $mois_courant = (int)date('n');
    $annee_courant = (int)date('Y');
    $est_periode_courante = ($mois_select == $mois_courant && $annee_select == $annee_courant);

    $sql_loyer_ref = "COALESCE(ly.numero, (
                        SELECT ly6.numero
                        FROM loyer ly6
                        WHERE ly6.contrat = preavis.contrat_num
                          AND ly6.mois = :mois_nom_preavis_montant
                          AND CAST(ly6.annee AS UNSIGNED) = :annee_preavis_montant
                        LIMIT 1))";
    $sql_contrat_ref = "COALESCE(c.numero, preavis.contrat_num)";
    $sql_locataire_ref = "COALESCE(c.locataire, (
                        SELECT cpl.locataire
                        FROM contrat cpl
                        WHERE cpl.numero = preavis.contrat_num
                        LIMIT 1))";
    $sql_pen_attente = "EXISTS (SELECT 1 FROM paiement pb WHERE pb.id_loyer = pna.loyer)";

    // ─── 3. Locaux du mandat (requête identique au fichier web) ───
    $stmt2 = $pdo->prepare("
        SELECT
            lo.intitule AS local_intitule,
            lo.etat AS local_etat_actuel,
            c.numero AS contrat_num,
            c.etat AS contrat_etat,
            l.nom_prenom AS locataire_nom,
            c.loyer_nu,
            ly.montant AS loyer_montant_periode,
            c.date_entree,
            c.date_sortie,
            ly.avance AS avance,
            ly.reste AS reste_mois,
            ly.etat AS loyer_etat,
            (SELECT date_sortie FROM contrat WHERE local = lo.code AND date_sortie IS NOT NULL AND date_sortie != '0000-00-00' ORDER BY date_sortie DESC LIMIT 1) AS date_dernier_contrat,
            (SELECT p.date_preavis FROM preavis p WHERE p.id_contrat = c.numero AND p.etat = 'Actif' AND p.motif = 'preavis' AND MONTH(p.date_preavis) = :mois_preavis AND YEAR(p.date_preavis) = :annee_preavis LIMIT 1) AS date_preavis_contrat,
            (SELECT MAX(montant_facture) FROM paiement WHERE id_loyer = ly.numero) AS montant_facture,
            (SELECT SUM(CAST(REPLACE(REPLACE(pc.montant, ' ', ''), ',', '.') AS DECIMAL(10,2))) FROM paiement pc JOIN loyer lc ON lc.numero = pc.id_loyer WHERE lc.contrat = c.numero AND LOWER(pc.etat) IN ('succes', 'en attente') AND MONTH(pc.date_paiement) = MONTH(CURDATE()) AND YEAR(pc.date_paiement) = YEAR(CURDATE())) AS total_paiement_mois,
            (SELECT SUM(CAST(REPLACE(REPLACE(pp.montant, ' ', ''), ',', '.') AS DECIMAL(10,2))) FROM paiement pp JOIN loyer lp ON lp.numero = pp.id_loyer WHERE lp.contrat = preavis.contrat_num AND LOWER(pp.etat) IN ('succes', 'en attente') AND MONTH(pp.date_paiement) = MONTH(CURDATE()) AND YEAR(pp.date_paiement) = YEAR(CURDATE())) AS total_paiement_mois_preavis,
            (SELECT IFNULL(SUM(CAST(REPLACE(REPLACE(pay.montant, ' ', ''), ',', '.') AS DECIMAL(20,2))), 0) FROM paiement pay WHERE pay.id_loyer = ly.numero AND pay.etat IN ('En attente', 'Succes')) AS total_paye,
            (SELECT IFNULL(SUM(CAST(REPLACE(REPLACE(pay2.montant, ' ', ''), ',', '.') AS DECIMAL(20,2))), 0) FROM paiement pay2 WHERE pay2.id_loyer = (SELECT ly5.numero FROM loyer ly5 WHERE ly5.contrat = preavis.contrat_num AND ly5.mois = :mois_nom_preavis_montant AND CAST(ly5.annee AS UNSIGNED) = :annee_preavis_montant LIMIT 1) AND pay2.etat IN ('En attente', 'Succes')) AS total_paye_preavis,
            (SELECT SUM(CAST(REPLACE(REPLACE(reste, ' ', ''), ',', '.') AS DECIMAL(10,2))) FROM loyer WHERE contrat = c.numero AND (LOWER(etat) LIKE '%retard%' OR (LOWER(etat) LIKE '%partiel%' AND date_echeance < CURDATE())) AND (CAST(annee AS UNSIGNED) < :annee_creance OR (CAST(annee AS UNSIGNED) = :annee_creance AND CAST(code_mois AS UNSIGNED) <= :mois_creance))) AS total_creance_loyer,
            (SELECT IFNULL(SUM(CAST(REPLACE(REPLACE(cfl.montant, ' ', ''), ',', '.') AS DECIMAL(20,2))), 0) FROM paiement pch JOIN loyer lch ON lch.numero = pch.id_loyer JOIN charge_fixe_locataire cfl ON cfl.id = pch.charge WHERE lch.contrat = {$sql_contrat_ref} AND LOWER(pch.etat) IN ('succes', 'en attente') AND pch.charge IS NOT NULL AND pch.charge != '' AND MONTH(pch.date_paiement) = MONTH(CURDATE()) AND YEAR(pch.date_paiement) = YEAR(CURDATE())) AS total_charge_mois,
            (SELECT IFNULL(SUM(CAST(REPLACE(REPLACE(cfa.montant, ' ', ''), ',', '.') AS DECIMAL(20,2))), 0) FROM charge_fixe_locataire cfa WHERE LOWER(IFNULL(cfa.etat, '')) = 'actif' AND ((cfa.contrat IS NOT NULL AND cfa.contrat != '' AND cfa.contrat = {$sql_contrat_ref}) OR ((cfa.contrat IS NULL OR cfa.contrat = '') AND cfa.locataire = {$sql_locataire_ref} AND cfa.mandat = lo.mandat)) AND (cfa.date_debut IS NULL OR cfa.date_debut = '0000-00-00' OR cfa.date_debut <= :date_fin) AND (cfa.date_fin IS NULL OR cfa.date_fin = '0000-00-00' OR cfa.date_fin >= :date_debut) AND EXISTS (SELECT 1 FROM paiement pdl WHERE pdl.id_loyer = {$sql_loyer_ref} AND LOWER(pdl.etat) IN ('succes', 'en attente')) AND NOT EXISTS (SELECT 1 FROM paiement pdj WHERE pdj.id_loyer = {$sql_loyer_ref} AND pdj.charge = cfa.id AND LOWER(pdj.etat) IN ('succes', 'en attente'))) AS total_charge_attente,
            (SELECT IFNULL(SUM(CAST(REPLACE(REPLACE(pn.montant, ' ', ''), ',', '.') AS DECIMAL(20,2))), 0) FROM paiement ppn JOIN loyer lpn ON lpn.numero = ppn.id_loyer JOIN penalite pn ON pn.penalite_id = ppn.penalite WHERE lpn.contrat = {$sql_contrat_ref} AND LOWER(ppn.etat) IN ('succes', 'en attente') AND ppn.penalite IS NOT NULL AND ppn.penalite != '' AND MONTH(ppn.date_paiement) = MONTH(CURDATE()) AND YEAR(ppn.date_paiement) = YEAR(CURDATE())) AS total_penalite_mois,
            (SELECT IFNULL(SUM(CAST(REPLACE(REPLACE(pna.montant, ' ', ''), ',', '.') AS DECIMAL(20,2))), 0) FROM penalite pna WHERE pna.loyer = {$sql_loyer_ref} AND LOWER(IFNULL(pna.etat, '')) LIKE '%attente%' AND {$sql_pen_attente} AND NOT EXISTS (SELECT 1 FROM paiement pdp WHERE pdp.id_loyer = {$sql_loyer_ref} AND pdp.penalite = pna.penalite_id AND LOWER(pdp.etat) IN ('succes', 'en attente'))) AS total_penalite_attente,
            preavis.contrat_num AS preavis_contrat_num,
            preavis.loyer_nu AS preavis_loyer_nu,
            preavis.locataire_nom AS preavis_locataire_nom,
            preavis.date_entree AS preavis_date_entree,
            preavis.date_preavis AS preavis_date,
            (SELECT montant FROM loyer WHERE contrat = preavis.contrat_num AND mois = :mois_nom_preavis_montant AND CAST(annee AS UNSIGNED) = :annee_preavis_montant LIMIT 1) AS preavis_loyer_montant_periode,
            (SELECT c_act.numero FROM contrat c_act WHERE c_act.local = lo.code AND c_act.date_entree <= CURDATE() AND (c_act.date_sortie IS NULL OR c_act.date_sortie = '0000-00-00' OR c_act.date_sortie >= CURDATE()) ORDER BY c_act.date_entree DESC LIMIT 1) AS contrat_actuel_num,
            (SELECT c_act.date_sortie FROM contrat c_act WHERE c_act.local = lo.code AND c_act.date_entree <= CURDATE() AND (c_act.date_sortie IS NULL OR c_act.date_sortie = '0000-00-00' OR c_act.date_sortie >= CURDATE()) ORDER BY c_act.date_entree DESC LIMIT 1) AS contrat_actuel_date_sortie,
            (SELECT c_act.loyer_nu FROM contrat c_act WHERE c_act.local = lo.code AND c_act.date_entree <= CURDATE() AND (c_act.date_sortie IS NULL OR c_act.date_sortie = '0000-00-00' OR c_act.date_sortie >= CURDATE()) ORDER BY c_act.date_entree DESC LIMIT 1) AS contrat_actuel_loyer_nu,
            (SELECT l_act.nom_prenom FROM contrat c_act LEFT JOIN locataire l_act ON l_act.matricule = c_act.locataire WHERE c_act.local = lo.code AND c_act.date_entree <= CURDATE() AND (c_act.date_sortie IS NULL OR c_act.date_sortie = '0000-00-00' OR c_act.date_sortie >= CURDATE()) ORDER BY c_act.date_entree DESC LIMIT 1) AS contrat_actuel_locataire_nom
        FROM local lo
        LEFT JOIN contrat c ON c.numero = (SELECT c2.numero FROM contrat c2 WHERE c2.local = lo.code AND c2.date_entree <= :date_fin AND (c2.date_sortie IS NULL OR c2.date_sortie = '0000-00-00' OR c2.date_sortie >= :date_debut) ORDER BY CASE WHEN c2.etat = 'Actif' THEN 0 ELSE 1 END, c2.date_entree DESC LIMIT 1)
        LEFT JOIN locataire l ON l.matricule = c.locataire
        LEFT JOIN loyer ly ON ly.contrat = c.numero AND ly.mois = :mois_nom AND CAST(ly.annee AS UNSIGNED) = :annee
        LEFT JOIN (SELECT c.local, c.numero AS contrat_num, c.loyer_nu, c.date_entree, l.nom_prenom AS locataire_nom, p.date_preavis FROM preavis p JOIN contrat c ON c.numero = p.id_contrat LEFT JOIN locataire l ON l.matricule = c.locataire WHERE p.etat = 'Actif' AND p.motif = 'preavis' AND MONTH(p.date_preavis) = :mois_preavis AND YEAR(p.date_preavis) = :annee_preavis) preavis ON preavis.local = lo.code
        WHERE lo.mandat = :mandat AND lo.etat != 'Inactif'
        ORDER BY lo.intitule
    ");
    $stmt2->execute([
        ':mois_preavis' => $mois_select,
        ':annee_preavis' => $annee_select,
        ':mois_nom_preavis_montant' => $mois_nom_select,
        ':annee_preavis_montant' => $annee_select,
        ':mois_nom' => $mois_nom_select,
        ':annee' => $annee_select,
        ':date_debut' => $date_debut,
        ':date_fin' => $date_fin,
        ':mandat' => $mandat_num,
        ':mois_creance' => $mois_select,
        ':annee_creance' => $annee_select
    ]);
    $locaux = $stmt2->fetchAll(PDO::FETCH_ASSOC);

    usort($locaux, function($a, $b) {
        $a_occupe = !empty($a['contrat_num']) || !empty($a['preavis_contrat_num']);
        $b_occupe = !empty($b['contrat_num']) || !empty($b['preavis_contrat_num']);
        if ($a_occupe == $b_occupe) return strcmp($a['local_intitule'], $b['local_intitule']);
        return $a_occupe ? -1 : 1;
    });

    // ─── 4. Classe PDF (identique au fichier web) ───
    class PDF extends FPDF {
        const ROW_H = 5;
        function Header() {
            if ($this->PageNo() == 1) {
                $logo_path = '../assets/logo.png';
                if (file_exists($logo_path)) $this->Image($logo_path, $this->GetPageWidth() - 38, 1, 22);
            }
            $this->SetFont('Arial', 'B', 13);
            $this->SetTextColor(0, 0, 0);
            $this->SetXY(10, 4);
            $this->Cell(0, 10, enc("FICHE D'OCCUPATION"), 0, 1, 'C');
            $this->Ln(12);
        }
        function Footer() {
            $this->SetY(-18);
            $this->SetFillColor(240, 240, 240);
            $this->Rect(0, $this->GetY(), $this->GetPageWidth(), 18, 'F');
            $this->SetFont('Arial', 'I', 8);
            $this->SetTextColor(80, 80, 80);
            $texte = "SIDNEY ESPACE Sarl N°RCCM : CI-BKE-01-2023-M-01535 ; NCC 2105300 P ; N° Agrément : 23-00102/MCLU/DGL.CV/CAPPI/ogla du 11 Octobre 2023\n";
            $texte .= "Email : infos@sidneyespace.com | Contact : 01 01 51 30 30";
            $this->MultiCell(0, 4, enc($texte), 0, 'C');
            $this->SetFont('Arial', 'I', 7);
            $this->Cell(0, 4, enc(' Page ' . $this->PageNo()), 0, 0, 'R');
        }
        function sectionTitle($text, $r = 24, $g = 95, $b = 165) {
            $this->Ln(4);
            $this->SetFillColor($r, $g, $b);
            $this->SetTextColor(255, 255, 255);
            $this->SetFont('Arial', 'B', 10);
            $this->Cell(0, 7, enc('  ' . $text), 0, 1, 'L', true);
            $this->SetTextColor(0, 0, 0);
            $this->SetFont('Arial', '', 10);
            $this->Ln(2);
        }
        function tableHeader($cols, $widths) {
            $this->SetFont('Arial', 'B', 7);
            $this->SetFillColor(220, 230, 242);
            $this->SetTextColor(0, 0, 0);
            foreach ($cols as $i => $col) $this->Cell($widths[$i], 5.5, enc($col), 1, 0, 'C', true);
            $this->Ln();
            $this->SetFont('Arial', '', 8);
        }
        function countLines($str, $width) {
            $str = (string)$str;
            $maxW = $width - 2;
            $words = explode(' ', $str);
            $lines = 1; $lineW = 0;
            $space = $this->GetStringWidth(' ');
            foreach ($words as $word) {
                $ww = $this->GetStringWidth($word);
                if ($ww > $maxW) {
                    if ($lineW > 0) { $lines++; $lineW = 0; }
                    $chars = preg_split('//u', $word, -1, PREG_SPLIT_NO_EMPTY);
                    $charW = 0;
                    foreach ($chars as $c) {
                        $cw = $this->GetStringWidth($c);
                        if ($charW + $cw > $maxW) { $lines++; $charW = $cw; } else { $charW += $cw; }
                    }
                    $lineW = $charW;
                } elseif ($lineW == 0) { $lineW = $ww; }
                elseif ($lineW + $space + $ww <= $maxW) { $lineW += $space + $ww; }
                else { $lines++; $lineW = $ww; }
            }
            return max(1, $lines);
        }
        function calcRowHeight($cells, $widths, $lineH = self::ROW_H) {
            $maxLines = 1;
            foreach ($cells as $i => $cell) {
                $n = $this->countLines(enc((string)$cell), $widths[$i]);
                if ($n > $maxLines) $maxLines = $n;
            }
            return $maxLines * $lineH;
        }
        function tableRowDynamic($cells, $widths, $fill = false, $aligns = [], $custom_bg_color = null, $header_cols = null) {
            $lineH = self::ROW_H;
            $totalH = $this->calcRowHeight($cells, $widths, $lineH);
            if ($this->GetY() + $totalH > $this->PageBreakTrigger) {
                $this->AddPage();
                if ($header_cols !== null) $this->tableHeader($header_cols, $widths);
            }
            $startY = $this->GetY();
            $curX = $this->lMargin;
            if ($custom_bg_color !== null) $this->SetFillColor($custom_bg_color[0], $custom_bg_color[1], $custom_bg_color[2]);
            else $this->SetFillColor($fill ? 248 : 255, $fill ? 250 : 255, $fill ? 253 : 255);
            foreach ($cells as $i => $cell) {
                $w = $widths[$i];
                $align = isset($aligns[$i]) ? $aligns[$i] : 'C';
                $nbL = $this->countLines(enc((string)$cell), $w);
                $cellH = $nbL * $lineH;
                $this->SetDrawColor(0, 0, 0);
                $this->Rect($curX, $startY, $w, $totalH, 'FD');
                $offsetY = ($totalH - $cellH) / 2;
                $this->SetXY($curX, $startY + $offsetY);
                $this->MultiCell($w, $lineH, enc((string)$cell), 0, $align, false);
                $curX += $w;
            }
            $this->SetXY($this->lMargin, $startY + $totalH);
        }
        function totalRow($cells, $widths) {
            $this->SetFont('Arial', 'B', 8);
            $this->SetFillColor(220, 230, 242);
            foreach ($cells as $i => $cell) {
                $align = ($i === 0) ? 'L' : 'C';
                $this->Cell($widths[$i], 5.5, enc((string)$cell), 1, 0, $align, true);
            }
            $this->Ln();
            $this->SetFont('Arial', '', 8);
        }
        function ligneSeparation() {
            $this->SetDrawColor(24, 95, 165);
            $this->SetLineWidth(0.5);
            $this->Line($this->lMargin, $this->GetY(), $this->GetPageWidth() - $this->rMargin, $this->GetY());
            $this->SetLineWidth(0.2);
            $this->SetDrawColor(0, 0, 0);
            $this->Ln(4);
        }
        function legend() {
            $this->Ln(3);
            $this->SetFont('Arial', 'B', 8);
            $this->SetTextColor(0, 0, 0);
            $this->Cell(0, 5, enc('Légende des couleurs :'), 0, 1, 'L');
            $items = [
                [[255, 200, 200], 'Local vacant (sans contrat)'],
                [[255, 255, 200], 'Préavis (contrat en préavis)'],
                [[255, 220, 180], 'Contrat inactif'],
                [[200, 230, 255], 'Local vacant en période courante (mois en cours)'],
                [[240, 240, 255], 'Local vacant mais actuellement occupé (réservé)'],
                [[230, 230, 230], 'Local réservé (montants non affichés)'],
            ];
            $x = $this->GetX();
            $y = $this->GetY();
            foreach ($items as $item) {
                list($rgb, $text) = $item;
                $this->SetFillColor($rgb[0], $rgb[1], $rgb[2]);
                $this->SetDrawColor(0, 0, 0);
                $this->Rect($x, $y, 5, 5, 'FD');
                $this->SetXY($x + 7, $y);
                $this->SetFont('Arial', '', 7.5);
                $this->Cell(0, 5, enc($text), 0, 0, 'L');
                $this->SetXY($x, $y + 6);
                $y += 6;
                if ($this->GetY() + 10 > $this->PageBreakTrigger) { $this->AddPage(); $y = $this->GetY(); }
            }
            $this->SetY($y);
            $this->SetFont('Arial', 'I', 7.5);
            $this->Cell(0, 5, enc('Char. En retard = charge fixe active non payée avec le loyer | Pén. En retard = pénalité en attente'), 0, 1, 'L');
            $this->Ln(2);
        }
    }

    // ─── 5. Génération du PDF (identique au web) ───
    $pdf = new PDF('L', 'mm', 'A4');
    $pdf->SetMargins(12, 25, 12);
    $pdf->SetAutoPageBreak(true, 22);
    $pdf->AddPage();

    $pdf->SetFont('Arial', 'B', 13);
    $pdf->SetTextColor(0, 0, 0);
    $pdf->Cell(0, 8, enc("FICHE D'OCCUPATION - " . strtoupper($mandat['intitule'])), 0, 1, 'C');
    $pdf->SetFont('Arial', '', 9);
    $pdf->SetTextColor(80, 80, 80);
    $pdf->Cell(0, 5, enc('Période : ' . $libelle_periode . '   |   Mandat N° : ' . $mandat['numero'] . '   |   ' . $mandat['ville'] . ' - ' . $mandat['quartier']), 0, 1, 'C');
    $pdf->SetTextColor(0, 0, 0);
    $pdf->Ln(3);
    $pdf->ligneSeparation();
    $pdf->Ln(2);

    $gest_info = $gestionnaire_nom;
    if (!empty($gestionnaire_telephone)) $gest_info .= ' (Tél: ' . $gestionnaire_telephone . ')';
    $gest_mandant_info = $gestionnaire_mandant_nom;
    if (!empty($gestionnaire_mandant_telephone)) $gest_mandant_info .= ' (Tél: ' . $gestionnaire_mandant_telephone . ')';
    $agent_amen_info = $agent_amenagement_nom;
    if (!empty($agent_amenagement_telephone)) $agent_amen_info .= ' (Tél: ' . $agent_amenagement_telephone . ')';

    $pdf->SetFont('Arial', '', 9);
    $pdf->Cell(0, 5, enc('Gestionnaire Mandant : ' . $gest_mandant_info), 0, 1, 'C');
    $pdf->Cell(0, 5, enc('Agent Aménagement : ' . $agent_amen_info), 0, 1, 'C');
    $pdf->Cell(0, 5, enc('Gestionnaire mandat : ' . $gest_info), 0, 1, 'C');
    $pdf->Ln(3);

    $pdf->sectionTitle("Fiche d'occupation - " . $libelle_periode, 24, 95, 165);

    if (!empty($locaux)) {
        $cols = ['Local', 'Locataire', 'Loyer Nu', 'Payé période', 'Paiement', 'Char. payée', 'Char. En retard', 'Pén. payée', 'Pén. En retard.', 'C.loyer', 'C.SODECI'];
        $widths = [36, 46, 19, 21, 21, 21, 23, 21, 23, 21, 21];
        $aligns = [0 => 'L', 1 => 'L', 2 => 'C', 3 => 'C', 4 => 'C', 5 => 'C', 6 => 'C', 7 => 'C', 8 => 'C', 9 => 'C', 10 => 'C'];
        $pdf->tableHeader($cols, $widths);
        $fill = false;
        $total_loyer_nu = 0; $total_creance_sodeci = 0; $total_creance_loyer = 0;
        $total_paiement_periode = 0; $total_paye_periode = 0;
        $total_charge_payee = 0; $total_charge_attente = 0;
        $total_penalite_payee = 0; $total_penalite_attente = 0;

        foreach ($locaux as $ct) {
            $local_etat_norm = strtolower(trim($ct['local_etat_actuel'] ?? ''));
            $local_etat_norm = strtr($local_etat_norm, ['é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e']);
            $est_reserve = (strpos($local_etat_norm, 'reserv') !== false);
            $has_contrat_mois = !empty($ct['contrat_num']);
            $has_preavis_actif = $has_contrat_mois && !empty($ct['date_preavis_contrat']);
            $has_preavis_ancien = !$has_contrat_mois && !empty($ct['preavis_contrat_num']);
            $has_contrat_actuel = !empty($ct['contrat_actuel_num']);
            $paiement_brut = $ct['total_paiement_mois'] ?? 0;

            $local_affiche = $ct['local_intitule'];
            $locataire_affiche = '-'; $paiement_periode = '-'; $paye_periode = '-';
            $loyer_nu_affiche = '-'; $fin_contrat = '-'; $creance_sodeci = '-'; $creance_loyer = '-';
            $charge_affiche = '-'; $charge_att_affiche = '-'; $penalite_affiche = '-'; $penalite_att_affiche = '-';
            $bg_color = null; $ajouter_totaux = false;
            $loyer_nu_val = 0; $creance_sodeci_val = 0; $creance_loyer_val = 0;
            $paiement_val = 0; $paye_val = 0; $charge_val = 0; $penalite_val = 0; $charge_att_val = 0; $penalite_att_val = 0;

            if ($est_reserve) {
                $local_affiche = $ct['local_intitule'] . ' (Réservé)';
                $locataire_affiche = 'Réservé';
                $bg_color = [230, 230, 230];
            } elseif ($has_preavis_actif) {
                $loyer_source = $ct['loyer_montant_periode'] ?? $ct['loyer_nu'] ?? 0;
                $loyer_nu_val = (float) str_replace([' ', ','], ['', '.'], $loyer_source);
                $creance_sodeci_val = (float) ($ct['montant_facture'] ?? 0);
                $paiement_val = (float) str_replace([' ', ','], ['', '.'], $paiement_brut);
                $paiement_periode = ($paiement_val > 0) ? nf($paiement_val) . ' F' : '-';
                $paye_val = (float) ($ct['total_paye'] ?? 0);
                $paye_periode = ($paye_val > 0) ? nf($paye_val) . ' F' : '-';
                $creance_loyer_val = (float) ($ct['total_creance_loyer'] ?? 0);
                $creance_loyer = ($creance_loyer_val > 0) ? nf($creance_loyer_val) . ' F' : '-';
                $date_preavis_fmt = date('d/m/Y', strtotime($ct['date_preavis_contrat']));
                $locataire_affiche = ($ct['locataire_nom'] ?? '') . ' (Préavis)';
                $loyer_nu_affiche = nf($loyer_source) . ' F';
                $fin_contrat = "(Préavis le $date_preavis_fmt)";
                $creance_sodeci = ($creance_sodeci_val > 0) ? nf($creance_sodeci_val) . ' F' : '-';
                $bg_color = [255, 255, 200]; $ajouter_totaux = true;
            } elseif ($has_preavis_ancien) {
                $loyer_source = $ct['preavis_loyer_montant_periode'] ?? $ct['preavis_loyer_nu'] ?? 0;
                $loyer_nu_val = (float) str_replace([' ', ','], ['', '.'], $loyer_source);
                $paiement_val = (float) str_replace([' ', ','], ['', '.'], $ct['total_paiement_mois_preavis'] ?? 0);
                $paiement_periode = ($paiement_val > 0) ? nf($paiement_val) . ' F' : '-';
                $paye_val = (float) ($ct['total_paye_preavis'] ?? 0);
                $paye_periode = ($paye_val > 0) ? nf($paye_val) . ' F' : '-';
                $creance_loyer_val = (float) ($ct['total_creance_loyer'] ?? 0);
                $creance_loyer = ($creance_loyer_val > 0) ? nf($creance_loyer_val) . ' F' : '-';
                $date_preavis_fmt = date('d/m/Y', strtotime($ct['preavis_date']));
                $locataire_affiche = ($ct['preavis_locataire_nom'] ?? '') . ' (Préavis)';
                $loyer_nu_affiche = nf($loyer_source) . ' F';
                $fin_contrat = "(Préavis le $date_preavis_fmt)";
                $bg_color = [255, 255, 200]; $ajouter_totaux = true;
            } elseif ($has_contrat_mois) {
                $contrat_etat = strtolower(trim($ct['contrat_etat'] ?? ''));
                $local_etat_actuel = strtolower(trim($ct['local_etat_actuel'] ?? ''));
                $loyer_source = $ct['loyer_montant_periode'] ?? $ct['loyer_nu'] ?? 0;
                $loyer_nu_val = (float) str_replace([' ', ','], ['', '.'], $loyer_source);
                $creance_sodeci_val = (float) ($ct['montant_facture'] ?? 0);
                $creance_loyer_val = (float) ($ct['total_creance_loyer'] ?? 0);
                $paiement_val = (float) str_replace([' ', ','], ['', '.'], $paiement_brut);
                $paye_val = (float) ($ct['total_paye'] ?? 0);
                $locataire_affiche = $ct['locataire_nom'] ?? '-';
                $loyer_nu_affiche = nf($loyer_source) . ' F';
                $fin_contrat = !dateSortieVide($ct['date_sortie']) ? date('d/m/Y', strtotime($ct['date_sortie'])) : '-';
                $creance_sodeci = ($creance_sodeci_val > 0) ? nf($creance_sodeci_val) . ' F' : '-';
                $creance_loyer = ($creance_loyer_val > 0) ? nf($creance_loyer_val) . ' F' : '-';
                $paiement_periode = ($paiement_val > 0) ? nf($paiement_val) . ' F' : '-';
                $paye_periode = ($paye_val > 0) ? nf($paye_val) . ' F' : '-';
                if ($contrat_etat == 'inactif') $bg_color = [255, 220, 180];
                if ($est_periode_courante && $local_etat_actuel == 'vacant') {
                    $local_affiche = $ct['local_intitule'] . ' (local vacant)';
                    $bg_color = [200, 230, 255];
                }
                $ajouter_totaux = true;
            } else {
                $date_dernier = $ct['date_dernier_contrat'] ?? null;
                $date_dernier_formatee = $date_dernier ? date('d/m/Y', strtotime($date_dernier)) : '';
                if ($has_contrat_actuel) {
                    $local_affiche = $ct['local_intitule'] . ' (occupé)';
                    $locataire_affiche = 'Vacant (occupé actuellement)';
                    $date_fin_actuel = $ct['contrat_actuel_date_sortie'];
                    $fin_contrat = !dateSortieVide($date_fin_actuel) ? date('d/m/Y', strtotime($date_fin_actuel)) : 'En cours';
                    $bg_color = [240, 240, 255];
                } else {
                    $locataire_affiche = $date_dernier_formatee ? 'Vacant depuis le ' . $date_dernier_formatee : 'Vacant';
                    $fin_contrat = $date_dernier_formatee ?: '-';
                    $bg_color = [255, 200, 200];
                }
            }

            if ($ajouter_totaux) {
                $charge_val = (float) ($ct['total_charge_mois'] ?? 0);
                $charge_att_val = (float) ($ct['total_charge_attente'] ?? 0);
                $charge_affiche = ($charge_val > 0) ? nf($charge_val) . ' F' : '-';
                $charge_att_affiche = ($charge_att_val > 0) ? nf($charge_att_val) . ' F' : '-';
                $penalite_val = (float) ($ct['total_penalite_mois'] ?? 0);
                $penalite_att_val = (float) ($ct['total_penalite_attente'] ?? 0);
                $penalite_affiche = ($penalite_val > 0) ? nf($penalite_val) . ' F' : '-';
                $penalite_att_affiche = ($penalite_att_val > 0) ? nf($penalite_att_val) . ' F' : '-';
                $total_loyer_nu += $loyer_nu_val;
                $total_creance_sodeci += $creance_sodeci_val;
                $total_creance_loyer += $creance_loyer_val;
                $total_paiement_periode += $paiement_val;
                $total_paye_periode += $paye_val;
                $total_charge_payee += $charge_val;
                $total_charge_attente += $charge_att_val;
                $total_penalite_payee += $penalite_val;
                $total_penalite_attente += $penalite_att_val;
            }

            $pdf->tableRowDynamic(
                [$local_affiche, $locataire_affiche, $loyer_nu_affiche, $paye_periode, $paiement_periode, $charge_affiche, $charge_att_affiche, $penalite_affiche, $penalite_att_affiche, $creance_loyer, $creance_sodeci],
                $widths, $fill, $aligns, $bg_color, $cols
            );
            $fill = !$fill;
        }

        $nb_locaux = count($locaux);
        $pdf->totalRow([
            'TOTAL (' . $nb_locaux . ')', '',
            nf($total_loyer_nu) . ' F',
            nf($total_paye_periode) . ' F',
            nf($total_paiement_periode) . ' F',
            nf($total_charge_payee) . ' F',
            nf($total_charge_attente) . ' F',
            nf($total_penalite_payee) . ' F',
            nf($total_penalite_attente) . ' F',
            nf($total_creance_loyer) . ' F',
            nf($total_creance_sodeci) . ' F',
        ], $widths);
        $pdf->legend();
    } else {
        $pdf->SetFont('Arial', 'I', 9);
        $pdf->Cell(0, 6, enc('Aucun local trouvé pour ce mandat.'), 0, 1);
    }

    $pdf->Ln(4);
    $pdf->SetFont('Arial', 'I', 8);
    $pdf->SetTextColor(100, 100, 100);
    $pdf->Cell(0, 5, enc('Document généré le ' . date('d/m/Y à H:i:s') . ' par SIDNEY ESPACE SARL'), 0, 1, 'C');
    $pdf->SetTextColor(0, 0, 0);

    if (ob_get_length()) ob_clean();
    $pdf->Output('I', "fiche_occupation_" . $mandat['intitule'] . "_" . $libelle_periode . ".pdf");
    exit;

} catch (Exception $e) {
    http_response_code(500);
    echo "Erreur : " . $e->getMessage();
    exit;
}