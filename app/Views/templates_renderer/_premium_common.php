<?php
/**
 * CabExpert — Helpers spécifiques aux templates "premium".
 *
 * Étend _common.php avec :
 *   - Génération du logo monogramme (initiales du cabinet en carré arrondi)
 *   - Construction des descriptions à 2 niveaux (titre + note)
 *   - Calcul des retenues RAS séparées (TVA et HT) si présentes
 *
 * Inclus depuis chaque template premium APRÈS _common.php :
 *   include __DIR__ . '/_common.php';
 *   include __DIR__ . '/_premium_common.php';
 */

// === Monogramme (initiales du cabinet) en remplacement du logo s'il n'existe pas ===
$monogram = '';
if (!empty($cabinet['name'])) {
    // Récupère 2 premières initiales (ex: "Cabinet Test ACO" → "CT")
    $words = preg_split('/\s+/', trim($cabinet['name']));
    $initials = '';
    foreach ($words as $w) {
        if (preg_match('/[\p{L}]/u', $w, $m)) {
            $initials .= mb_strtoupper(mb_substr($m[0], 0, 1));
            if (mb_strlen($initials) >= 2) break;
        }
    }
    $monogram = $initials !== '' ? $initials : mb_substr(mb_strtoupper($cabinet['name']), 0, 2);
}

// === Lignes du tableau premium : description avec titre + note ===
// (au lieu du _common qui fait juste e($description) en une ligne)
// On regarde si la description contient un séparateur ' - ' ou '–' pour split en titre + note.
$itemsRowsPremium = '';
$totalHtPrem = 0; $totalTvaPrem = 0; $totalRemisePrem = 0;

foreach (($items ?? []) as $i => $item) {
    $qty   = (float)($item['quantity'] ?? 1);
    $unit  = (float)($item['unit_price'] ?? 0);
    $remise= (float)($item['discount'] ?? 0);
    $tva   = (float)($item['tva_rate'] ?? 20);
    $sousTotal = $qty * $unit;
    $apresRemise = $sousTotal - $remise;
    $tvaAmount = $apresRemise * ($tva / 100);

    $totalHtPrem     += $apresRemise;
    $totalTvaPrem    += $tvaAmount;
    $totalRemisePrem += $remise;

    // Découpe titre/note si possible
    $rawDesc = (string)($item['description'] ?? '');
    $title = $rawDesc;
    $note  = '';
    foreach ([' - ', ' – ', "\n"] as $sep) {
        $pos = mb_strpos($rawDesc, $sep);
        if ($pos !== false) {
            $title = trim(mb_substr($rawDesc, 0, $pos));
            $note  = trim(mb_substr($rawDesc, $pos + mb_strlen($sep)));
            break;
        }
    }

    $itemsRowsPremium .= '<tr class="prem-row" data-zebra="' . ($i % 2 === 0 ? 'even' : 'odd') . '">';
    $itemsRowsPremium .= '<td class="prem-desc-cell">';
    $itemsRowsPremium .= '<div class="prem-desc-title">' . e($title) . '</div>';
    if ($note !== '') {
        $itemsRowsPremium .= '<div class="prem-desc-note">' . e($note) . '</div>';
    }
    $itemsRowsPremium .= '</td>';
    if ($showQty)  { $itemsRowsPremium .= '<td class="prem-cell-c">' . number_format($qty, 0) . '</td>'; }
    if ($showUnit) { $itemsRowsPremium .= '<td class="prem-cell-r">' . formatMoney($unit) . '</td>'; }
    if ($showTva)  { $itemsRowsPremium .= '<td class="prem-cell-r">' . number_format($tva, 0) . '%</td>'; }
    if ($showDisc) { $itemsRowsPremium .= '<td class="prem-cell-r">' . ($remise > 0 ? formatMoney($remise) : '—') . '</td>'; }
    $itemsRowsPremium .= '<td class="prem-cell-r prem-cell-strong">' . formatMoney($apresRemise) . '</td>';
    $itemsRowsPremium .= '</tr>';
}

$colCountPrem = 2 + (int)$showQty + (int)$showUnit + (int)$showDisc + (int)$showTva;

// === Totaux : surcharge avec ligne TTC explicite + RAS séparée TVA/HT ===
$ttcPrem = $totalHtPrem + $totalTvaPrem;
$rasTvaPrem = (float)($doc['ras_tva'] ?? 0);
$rasHtPrem  = (float)($doc['ras_ht']  ?? $ras ?? 0);
$timbrePrem = $timbre;
$netPrem = $ttcPrem + $timbrePrem - $rasTvaPrem - $rasHtPrem;

// === Bloc paiement (RIB / banque / mode) ===
$paymentBlock = '';
if (!$isQuote) {
    $bits = [];
    if (!empty($settings['bank_name']))    $bits[] = ['Banque', e($settings['bank_name'])];
    if (!empty($settings['bank_rib']))     $bits[] = ['RIB',    e($settings['bank_rib'])];
    if (!empty($settings['payment_mode'])) $bits[] = ['Mode',   e($settings['payment_mode'])];
    elseif (empty($settings['bank_rib']))  $bits[] = ['Mode',   'Virement bancaire'];
    if (!empty($footerText))               $bits[] = ['Délai',  $footerText];
    elseif (empty($footerText))            $bits[] = ['Délai',  'Paiement à 30 jours'];

    if (!empty($bits)) {
        $paymentBlock = '<table style="width:100%;border-collapse:collapse;">';
        foreach ($bits as [$lbl, $val]) {
            $paymentBlock .= '<tr><td class="prem-pay-lbl">' . $lbl . ' :</td><td class="prem-pay-val">' . $val . '</td></tr>';
        }
        $paymentBlock .= '</table>';
    }
}

// === Couleurs dérivées (versions claires pour fonds de cartes, etc.) ===
function premiumLightenHex(string $hex, float $alpha = 0.04): string {
    $hex = ltrim($hex, '#');
    if (strlen($hex) === 3) {
        $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
    }
    $r = hexdec(substr($hex, 0, 2));
    $g = hexdec(substr($hex, 2, 2));
    $b = hexdec(substr($hex, 4, 2));
    // Mix avec blanc (alpha)
    $r = (int)($r * $alpha + 255 * (1 - $alpha));
    $g = (int)($g * $alpha + 255 * (1 - $alpha));
    $b = (int)($b * $alpha + 255 * (1 - $alpha));
    return sprintf('#%02x%02x%02x', $r, $g, $b);
}

$primaryLight = premiumLightenHex($primaryColor, 0.04);  // ~#f4f7f7
$primaryUltralight = premiumLightenHex($primaryColor, 0.02);
$borderColor = premiumLightenHex($primaryColor, 0.20);   // ~#dde6e6
