<?php
// GET : facture-pdf.php?numero_facture=FACT001&matricule=MAND001
// Ouvre directement le PDF dans le navigateur (comme le bouton PDF du web)

ini_set('display_errors', 1);
error_reporting(E_ALL);
date_default_timezone_set('UTC');

require_once "../database/base.php";

// ── INFOS FIXES DE L'ENTREPRISE (pour le PDF) : mêmes que le web ──
if (!defined('FACT_ENTREPRISE'))    define('FACT_ENTREPRISE',    'SIDNEY ESPACE Sarl');
if (!defined('FACT_NCC'))           define('FACT_NCC',           '2105300P');
if (!defined('FACT_REGIME'))        define('FACT_REGIME',        'TEE');
if (!defined('FACT_CENTRE_IMPOTS')) define('FACT_CENTRE_IMPOTS', '838 Impôts de Bouake I');
if (!defined('FACT_RCCM'))          define('FACT_RCCM',          '');
if (!defined('FACT_REF_BANCAIRES')) define('FACT_REF_BANCAIRES', 'CI93 CI05 9020 0212 2585 1070 0161');
if (!defined('FACT_ETABLISSEMENT')) define('FACT_ETABLISSEMENT', 'SIDNEY ESPACE');
if (!defined('FACT_ADRESSE'))       define('FACT_ADRESSE',       '');
if (!defined('FACT_TEL'))           define('FACT_TEL',           '0153344296');
if (!defined('FACT_MAIL'))          define('FACT_MAIL',          'comptabilite@sidneyespace.com');
if (!defined('FACT_PDV'))           define('FACT_PDV',           'SIEGE');
if (!defined('FACT_LEGAL_TEXT'))    define('FACT_LEGAL_TEXT', 'SIDNEY ESPACE Sarl - N° RCCM : CI-BKE-01-2023-M-01535 - NCC 2105300 P - N° Agrement : 23-00102/MCLU/DGL.CV/CAPPI/ogla du 11 Octobre 2023 - Email : infos@sidneyespace.com - Contact : 01 01 51 30 30');

// ── FONCTIONS UTILITAIRES : mêmes que le web ──
if (!function_exists('enc')) {
    function enc($str) {
        $str = (string)$str;
        $str = str_replace(["\xE2\x80\x9C", "\xE2\x80\x9D", "\xE2\x80\x98", "\xE2\x80\x99", "\xE2\x80\x93", "\xE2\x80\x94"],
            ['"', '"', "'", "'", '-', '--'], $str);
        $result = @iconv('UTF-8', 'ISO-8859-1//TRANSLIT//IGNORE', $str);
        return ($result !== false) ? $result : preg_replace('/[^\x00-\xFF]/', '?', $str);
    }
}

function num($v) {
    return (float) str_replace([' ', ','], ['', '.'], (string) $v);
}

function fmt($v) {
    return number_format((float) $v, 0, ',', ' ');
}

// ── PARAMÈTRES ──
$numero = trim($_GET["numero_facture"] ?? "");
$matricule = trim($_GET["matricule"] ?? "");

if (!$numero) {
    die("Numéro de facture requis.");
}

require_once '../libraries/fpdf/fpdf.php';

$stmt = $pdo->prepare("SELECT * FROM facture_agent WHERE numero_facture = ?");
$stmt->execute([$numero]);
$f = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$f) {
    die("Facture introuvable.");
}

// Sécurité : la facture doit appartenir au mandant qui la demande
if ($matricule && $f['cible'] !== $matricule) {
    die("Cette facture ne vous appartient pas.");
}

// === Nom de l'utilisateur qui a saisi la facture ===
$stmtEditeur = $pdo->prepare("SELECT nom_prenom FROM utilisateur WHERE matricule = ?");
$stmtEditeur->execute([$f['user_id']]);
$nomEditeur = $stmtEditeur->fetchColumn();
if (!$nomEditeur) {
    $nomEditeur = $f['user_id'];
}

// === Type de cible : mandant ou locataire ===
$stmtCheckMandant = $pdo->prepare("SELECT COUNT(*) FROM mandant WHERE matricule = ?");
$stmtCheckMandant->execute([$f['cible']]);
$estMandant = ((int)$stmtCheckMandant->fetchColumn()) > 0;

if ($estMandant) {
    $cInfo = $pdo->prepare("SELECT nom_prenom, adresse, telephone FROM mandant WHERE matricule = ?");
    $cInfo->execute([$f['cible']]);
    $cInfos = $cInfo->fetch(PDO::FETCH_ASSOC);
    $labelCible = 'MANDANT (CLIENT)';
} else {
    $cInfo = $pdo->prepare("SELECT nom_prenom, adresse, telephone FROM locataire WHERE matricule = ?");
    $cInfo->execute([$f['cible']]);
    $cInfos = $cInfo->fetch(PDO::FETCH_ASSOC);
    $labelCible = 'LOCATAIRE (CLIENT)';
}
$cibleNom       = $cInfos ? $cInfos['nom_prenom'] : $f['cible'];
$cibleAdresse   = $cInfos ? $cInfos['adresse'] : '';
$cibleTelephone = $cInfos ? $cInfos['telephone'] : '';

// Mandat : infos du mandat dans tous les cas
$mandatInfos = null;
if (!empty($f['mandat'])) {
    $stmtM = $pdo->prepare("SELECT * FROM mandat WHERE numero = ?");
    $stmtM->execute([$f['mandat']]);
    $mandatInfos = $stmtM->fetch(PDO::FETCH_ASSOC);
}

// Local : uniquement pour un locataire
$localInfos = null;
if (!$estMandant && !empty($f['mandat']) && !empty($f['cible'])) {
    $stmtL = $pdo->prepare("SELECT l.*, m.intitule AS nom_mandat, m.adresse AS adresse_local, m.ville FROM local l
                             INNER JOIN contrat c ON c.local = l.code
                             INNER JOIN mandat m ON m.numero = l.mandat
                             WHERE l.mandat = ? AND c.locataire = ?
                             ");
    $stmtL->execute([$f['mandat'], $f['cible']]);
    $localInfos = $stmtL->fetch(PDO::FETCH_ASSOC);
}

$tva           = num($f['TVA']);
$remise        = num($f['remise']);
$autre_taxe    = num($f['autre_taxe']);
$montant_ht    = num($f['montant_HT']);
$montant_tva   = $montant_ht * ($tva / 100);
$autretaxe     = num($f['autre_taxe']);
$montant_ttc   = num($f['montant_TTC']);
$date_heure    = date('d/m/Y H:i:s');

$articles = json_decode($f['objet'], true);
if (!is_array($articles) || empty($articles)) {
    die("Aucun article trouvé dans cette facture.");
}

if (!class_exists('FactureAgentPDF')) {
    class FactureAgentPDF extends FPDF {
        function Footer() {
            $this->SetY(-15);
            $this->SetFont('Arial', '', 6.5);
            $this->SetTextColor(60, 60, 60);
            $largeur = $this->w - $this->lMargin - $this->rMargin;
            $this->MultiCell($largeur, 3.5, enc(FACT_LEGAL_TEXT), 0, 'C');
            $this->SetFont('Arial', '', 7);
            $this->SetTextColor(90, 90, 90);
            $this->Cell(0, 4, 'Page ' . $this->PageNo(), 0, 0, 'R');
            $this->SetTextColor(0, 0, 0);
        }

        function NbLines($w, $txt) {
            $cw = $this->CurrentFont['cw'];
            if ($w == 0) $w = $this->w - $this->rMargin - $this->x;
            $wmax = ($w - 2 * $this->cMargin) * 1000 / $this->FontSize;
            $s = str_replace("\r", '', $txt);
            $nb = strlen($s);
            if ($nb > 0 && $s[$nb - 1] == "\n") $nb--;
            $sep = -1; $i = 0; $j = 0; $l = 0; $nl = 1;
            while ($i < $nb) {
                $c = $s[$i];
                if ($c == "\n") {
                    $i++; $sep = -1; $j = $i; $l = 0; $nl++;
                    continue;
                }
                if ($c == ' ') $sep = $i;
                $l += isset($cw[$c]) ? $cw[$c] : 0;
                if ($l > $wmax) {
                    if ($sep == -1) {
                        if ($i == $j) $i++;
                    } else {
                        $i = $sep + 1;
                    }
                    $sep = -1; $j = $i; $l = 0; $nl++;
                } else {
                    $i++;
                }
            }
            return $nl;
        }
    }
}

$pdf = new FactureAgentPDF('P', 'mm', 'A4');
$pdf->SetMargins(12, 12, 12);
$pdf->SetAutoPageBreak(true, 15);
$pdf->AddPage();

$lm = 12; $rm = 12;
$pw = 210 - $lm - $rm;
$colGaucheW = 72;
$colDroiteX = $lm + 120;
$colDroiteW = $pw - 140;

// --- Encadré entreprise ---
$yTop = $pdf->GetY();
$pdf->Rect($lm, $yTop, $colGaucheW, 24);
$pdf->SetXY($lm + 3, $yTop + 2);
$pdf->SetFont('Arial', '', 12);
$pdf->Cell($colGaucheW - 6, 6, enc(FACT_ENTREPRISE), 0, 2);
$pdf->SetX($lm + 3);
$pdf->SetFont('Arial', '', 8);
$pdf->Cell($colGaucheW - 6, 5, enc('NCC : ' . FACT_NCC), 0, 2);
$pdf->SetX($lm + 3);
$pdf->Cell($colGaucheW - 6, 5, enc("Régime d'imposition : " . FACT_REGIME), 0, 2);
$pdf->SetX($lm + 3);
$pdf->Cell($colGaucheW - 6, 5, enc('Centre des impôts : ' . FACT_CENTRE_IMPOTS), 0, 2);
$pdf->Ln(19);

// --- Titre dynamique selon l'état de la facture ---
$titreFacture = ($f['etat_facture'] === 'Payée' || $f['etat_facture'] === 'Payer') ? 'FACTURE DÉFINITIVE' : 'FACTURE PROVISOIRE';

$decalageVertical = 2;
$pdf->SetXY($colDroiteX, $yTop + $decalageVertical);
$pdf->SetFont('Arial', '', 9);
$pdf->Cell($colDroiteW, 7, enc('Facture de vente N° ' . $f['numero_facture']), 0, 1, 'L');
$pdf->Ln(-9);

$qrY = $pdf->GetY() + 8;
$qr_temp = null;
if (file_exists('../libraries/phpqrcode/qrlib.php')) {
    require_once '../libraries/phpqrcode/qrlib.php';
    $base_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . '/Demo_Immobilier';
    $qr_payload = $base_url . '/detail-facture-agent.php?numero=' . urlencode($f['numero_facture']);

    $qr_temp = sys_get_temp_dir() . '/qr_' . uniqid() . '.png';
    QRcode::png($qr_payload, $qr_temp, QR_ECLEVEL_L, 6);
    $pdf->Image($qr_temp, $colDroiteX, $qrY, 28, 28, 'PNG');
}

$logo_path = '../assets/logo.png';
if (file_exists($logo_path)) {
    $pdf->Image($logo_path, $colDroiteX + 35, $qrY, 25);
}
$pdf->SetXY($colDroiteX + 32, $qrY + 25);
$pdf->SetFont('Arial', '', 5);
$pdf->SetTextColor(0, 130, 90);
$pdf->Cell(30, 4, enc($titreFacture), 0, 1, 'C');
$pdf->SetTextColor(0, 0, 0);

if ($qr_temp && file_exists($qr_temp)) unlink($qr_temp);

// --- Cible (Mandant ou Locataire) ---
$pdf->SetXY($colDroiteX, $qrY + 32);
$pdf->SetFont('Arial', 'B', 9);
$pdf->Cell($colDroiteW, 6, enc($labelCible), 0, 1);
$pdf->SetX($colDroiteX);
$pdf->SetFont('Arial', '', 8);
$pdf->Cell($colDroiteW, 5, enc('Nom : ' . $cibleNom), 0, 1);
if (!empty($cibleAdresse)) {
    $pdf->SetX($colDroiteX);
    $pdf->Cell($colDroiteW, 5, enc('Adresse : ' . $cibleAdresse), 0, 1);
}
if (!empty($cibleTelephone)) {
    $pdf->SetX($colDroiteX);
    $pdf->Cell($colDroiteW, 5, enc('Tél. : ' . $cibleTelephone), 0, 1);
}

// --- Bloc MANDAT ---
$aAfficherMandat = false;
$mandatLignes = [];

if ($estMandant && $mandatInfos) {
    $aAfficherMandat = true;
    
    if (!empty($mandatInfos['intitule'])) $mandatLignes[] = ['Intitulé :', $mandatInfos['intitule']];
    if (!empty($mandatInfos['ville']))    $mandatLignes[] = ['Ville :', $mandatInfos['ville']];
} elseif (!$estMandant && $localInfos) {
    $aAfficherMandat = true;
    $mandatLignes[] = ['Intitulé :', $localInfos['nom_mandat']];
    if (!empty($localInfos['ville'])) $mandatLignes[] = ['Ville :', $localInfos['ville']];
    if (!empty($localInfos['intitule'])) $mandatLignes[] = ['Local :', $localInfos['intitule']];
} elseif (!$estMandant && $mandatInfos) {
    $aAfficherMandat = true;
    
    if (!empty($mandatInfos['intitule'])) $mandatLignes[] = ['Intitulé :', $mandatInfos['intitule']];
    if (!empty($mandatInfos['ville']))    $mandatLignes[] = ['Ville :', $mandatInfos['ville']];
}

if ($aAfficherMandat) {
    $pdf->SetX($colDroiteX);
    $pdf->SetFont('Arial', 'B', 9);
    $pdf->Cell($colDroiteW, 6, enc('MANDAT'), 0, 1);
    $pdf->SetX($colDroiteX);
    $pdf->SetFont('Arial', '', 8);
    foreach ($mandatLignes as $ml) {
        $pdf->SetX($colDroiteX);
        $pdf->Cell($colDroiteW, 5, enc($ml[0] . ' ' . $ml[1]), 0, 1);
    }
}

// --- Informations de l'entreprise (colonne gauche) ---
$pdf->SetXY($lm, $yTop + 37);
$pdf->SetFont('Arial', '', 9);
$lignesGauche = [
    ['Références bancaires :', FACT_REF_BANCAIRES],
    ['Établissement :', FACT_ETABLISSEMENT],
    ['N° Tel :', FACT_TEL],
    ['Mail :', FACT_MAIL],
    ['Editer par :', $nomEditeur],
    ['Agence :', $f['agence']],
    ['Date et heure :', $date_heure],
];
foreach ($lignesGauche as $l) {
    $pdf->SetX($lm);
    $pdf->SetFont('Arial', '', 9);
    $pdf->Cell(38, 5.5, enc($l[0]), 0, 0);
    $pdf->SetFont('Arial', '', 9);
    $pdf->Cell($colGaucheW - 38, 5.5, enc($l[1]), 0, 1);
}

$yApresGauche = $pdf->GetY();
$yApresDroite = $qrY + 38 + (5 * 5) + 3;
$nbLignesMandat = $aAfficherMandat ? (count($mandatLignes) + 1) : 0;
$yApresDroite += $nbLignesMandat * 5;
$pdf->SetY(max($yApresGauche, $yApresDroite) + 6);
$pdf->Ln(10);

// --- Tableau des articles ---
$pdf->SetX($lm);
$headers = ['Désignation', 'P.Vente HT', 'Qté', 'Unité', 'Montant HT'];
$widths  = [70, 25, 18, 18, 53];
$pdf->SetFont('Arial', '', 8.5);
$pdf->SetFillColor(235, 235, 235);
foreach ($headers as $i => $h) {
    $pdf->Cell($widths[$i], 7, enc($h), 1, 0, 'C', true);
}
$pdf->Ln();

$pdf->SetFont('Arial', '', 8.5);
$lineH = 4;

foreach ($articles as $art) {
    $designationTxt = enc($art['designation'] ?? '');
    $pv = num($art['prix_vente'] ?? 0);
    $qte = num($art['quantite'] ?? 0);
    $unite = enc($art['unite'] ?? '');
    $montant_ligne = $pv * $qte;

    $nbLignes = $pdf->NbLines($widths[0], $designationTxt);
    $rowH = $nbLignes * $lineH;

    if ($pdf->GetY() + $rowH > (297 - 15)) {
        $pdf->AddPage();
    }

    $yLigne = $pdf->GetY();
    $pdf->SetXY($lm, $yLigne);
    $pdf->MultiCell($widths[0], $lineH, $designationTxt, 1, 'L');
    $pdf->SetXY($lm + $widths[0], $yLigne);
    $pdf->Cell($widths[1], $rowH, fmt($pv), 1, 0, 'R');
    $pdf->Cell($widths[2], $rowH, (string)(float)$qte, 1, 0, 'C');
    $pdf->Cell($widths[3], $rowH, $unite, 1, 0, 'C');
    $pdf->Cell($widths[4], $rowH, fmt($montant_ligne), 1, 1, 'R');
}

// --- Totaux ---
$pdf->Ln(0);

$wLabelTot = 61;
$wValTot   = 53;
$totauxWidth = $wLabelTot + $wValTot;
$totalTableWidth = array_sum($widths);
$posX = $lm + $totalTableWidth - $totauxWidth;

$totaux = [
    ['TOTAL HT', fmt($montant_ht)],
    ['TVA', fmt($montant_tva)],
    ['TOTAL TTC', fmt($montant_ht + $montant_tva)],
    ['AUTRES CHARGES', fmt($autre_taxe)],
    ['TOTAL A PAYER', fmt($montant_ttc)],
];

foreach ($totaux as $t) {
    $pdf->SetX($posX);
    $pdf->SetFont('Arial', '', 9);
    $pdf->Cell($wLabelTot, 6.5, enc($t[0]), 1, 0, 'R');
    $pdf->Cell($wValTot, 6.5, $t[1], 1, 1, 'R');
}

$pdf->Ln(2);

// --- Résumé de la facture ---
$pdf->SetX($lm);
$pdf->SetFont('Arial', '', 9);
$pdf->Cell(0, 6, enc('RESUME DE LA FACTURE'), 0, 1);

$pdf->SetX($lm);
$wRes = [85, 30, 20, 50];
$pdf->SetFillColor(235, 235, 235);
$pdf->SetFont('Arial', '', 9);
$pdf->Cell($wRes[0], 6, enc('CATEGORIE'), 1, 0, 'L', true);
$pdf->Cell($wRes[1], 6, enc('SOUS-TOTAL'), 1, 0, 'C', true);
$pdf->Cell($wRes[2], 6, enc('TAUX (%)'), 1, 0, 'C', true);
$pdf->Cell($wRes[3], 6, enc('TOTAL CHARGES'), 1, 1, 'C', true);

$pdf->SetX($lm);
$pdf->SetFont('Arial', '', 8.5);
$tva_partie_entiere = (int) $tva;
$tva_partie_decimale = (int) round(($tva - $tva_partie_entiere) * 100);
$categorie = 'TVA exo.conv - TVA sur HT ' . sprintf('%02d,%02d', $tva_partie_entiere, $tva_partie_decimale) . '% - C';
$pdf->Cell($wRes[0], 6, enc($categorie), 1, 0, 'L');
$pdf->Cell($wRes[1], 6, fmt($montant_ht), 1, 0, 'C');
$pdf->Cell($wRes[2], 6, (int)$tva . '%', 1, 0, 'C');
$pdf->Cell($wRes[3], 6, fmt($montant_tva + $autretaxe), 1, 1, 'C');

$filename = 'Facture_client_' . $cibleNom . '.pdf';
if (ob_get_length()) ob_clean();
$pdf->Output('I', $filename);
exit;