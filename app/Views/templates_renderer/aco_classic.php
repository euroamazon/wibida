<?php
/**
 * Template "aco_classic" — Note d'honoraires style ACO Consulting
 * Reproduction fidèle de la facture réelle du cabinet.
 *
 * Caractéristiques :
 *   - Logo en haut à gauche
 *   - Titre encadré (rectangle noir fin) centré
 *   - Date à gauche, destinataire à droite
 *   - Tableau 3 colonnes : Désignation / : / Montant
 *   - Lignes Total HT / TVA / Net à payer TTC (cette dernière en gras fond gris)
 *   - Mention "Arrêter à la somme de : <montant en lettres>"
 *   - Références bancaires (titre souligné gras)
 *   - Footer fin centré gras avec mentions légales SARL
 *
 * Le titre s'adapte automatiquement :
 *   - "Note d'honoraires" si le document parle d'honoraires (object_text contient "honoraires"/"certification"/"audit")
 *   - "Facture" sinon
 */
include __DIR__ . '/_common.php';

// === Détection automatique du type de document ===
$objectText = (string)($doc['object_text'] ?? '');
$descriptions = '';
foreach (($items ?? []) as $it) { $descriptions .= ' ' . ($it['description'] ?? ''); }
$searchText = mb_strtolower($objectText . ' ' . $descriptions);

$isHonoraires = !$isQuote && !$isAvoir && (
    mb_strpos($searchText, 'honoraires') !== false
    || mb_strpos($searchText, 'certification') !== false
    || mb_strpos($searchText, 'audit') !== false
    || mb_strpos($searchText, 'consultation') !== false
    || mb_strpos($searchText, 'expertise') !== false
    || mb_strpos($searchText, 'mission') !== false
);

if ($isHonoraires)        { $acoDocTitle = "Note d'honoraires"; $acoMentionTerm = "note d'honoraires"; }
elseif ($isQuote)         { $acoDocTitle = 'Devis';             $acoMentionTerm = 'devis'; }
elseif ($isAvoir)         { $acoDocTitle = "Avoir";             $acoMentionTerm = "avoir"; }
else                      { $acoDocTitle = 'Facture';           $acoMentionTerm = 'facture'; }

// === Calcul des totaux (sans le tableau premium) ===
$acoTotalHt = 0; $acoTotalTva = 0;
foreach (($items ?? []) as $it) {
    $qty = (float)($it['quantity'] ?? 1);
    $up  = (float)($it['unit_price'] ?? 0);
    $rem = (float)($it['discount'] ?? 0);
    $tva = (float)($it['tva_rate'] ?? 20);
    $sub = $qty * $up - $rem;
    $acoTotalHt  += $sub;
    $acoTotalTva += $sub * ($tva / 100);
}
$acoTtc = $acoTotalHt + $acoTotalTva;
$acoRas    = (float)($doc['ras_amount'] ?? 0);
$acoTimbre = (float)($doc['stamp_amount'] ?? 0);
$acoNet    = $acoTtc + $acoTimbre - $acoRas;

// === Date formatée style cabinet : "Casablanca, le 21 avril 2026." ===
$acoDateText = '';
if (!empty($doc['date_emission'])) {
    $ts = strtotime($doc['date_emission']);
    if ($ts) {
        $moisFr = ['', 'janvier','février','mars','avril','mai','juin','juillet','août','septembre','octobre','novembre','décembre'];
        $jour = (int)date('j', $ts);
        $mois = $moisFr[(int)date('n', $ts)];
        $annee = date('Y', $ts);
        $cityName = !empty($cabinet['city']) ? $cabinet['city'] : 'Casablanca';
        $acoDateText = e($cityName) . ', le ' . $jour . ' ' . $mois . ' ' . $annee . '.';
    }
}

// === Mention SARL pour le footer ===
$acoForm = !empty($cabinet['legal_form']) ? $cabinet['legal_form'] : 'SARL';
$acoCapital = !empty($cabinet['capital']) ? $cabinet['capital'] : '';

// === Bloc bancaire (à partir des settings) ===
$acoBankName  = $settings['bank_name'] ?? 'Attijariwafa bank';
$acoBankRib   = $settings['bank_rib']  ?? '';
$acoBankAgence = $settings['bank_agence'] ?? '';

// === Description principale (premier item ou object_text) ===
$acoMainDesc = '';
if (!empty($objectText)) {
    $acoMainDesc = $objectText;
} elseif (!empty($items[0]['description'])) {
    $acoMainDesc = $items[0]['description'];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title><?= e($acoDocTitle) . ' ' . $docRef ?></title>
<style>
@page { margin: 16mm 18mm 22mm 18mm; }
body { font-family: <?= $fontFamily ?>, serif; font-size: 11pt; color: <?= $textColor ?>; line-height: 1.5; margin: 0; }

/* ====== HEADER : Logo gauche ====== */
.aco-logo-zone { width: 100%; margin-bottom: 18pt; }
.aco-logo-zone td { vertical-align: top; }
.aco-logo-cell { width: 50%; }
.aco-logo-cell img { max-height: 70pt; max-width: 180pt; }

/* ====== TITRE ENCADRÉ : géré inline dans le HTML via table ====== */

/* ====== DATE & DESTINATAIRE ====== */
.aco-date { font-size: 11pt; color: <?= $primaryColor ?>; text-decoration: underline; margin: 22pt 0 16pt; }

.aco-recipient { width: 100%; margin: 0 0 22pt 0; }
.aco-recipient td { vertical-align: top; }
.aco-recipient td.spacer { width: 35%; }
.aco-recipient td.client-info { width: 65%; padding-left: 4pt; }
.aco-recipient .client-name { font-weight: 700; font-size: 11.5pt; color: <?= $primaryColor ?>; margin: 0; }
.aco-recipient .client-line { font-weight: 700; font-size: 11pt; color: <?= $primaryColor ?>; margin: 2pt 0; }
.aco-recipient .client-ice { font-weight: 700; font-size: 11pt; color: <?= $primaryColor ?>; margin: 2pt 0; }

/* ====== TABLEAU PRESTATION (largeurs fixées + nowrap pour montants) ====== */
.aco-table { width: 100%; border-collapse: collapse; margin: 14pt 0 18pt; border: 0.8pt solid <?= $primaryColor ?>; table-layout: fixed; }

/* En-tête */
.aco-table thead th { padding: 8pt 12pt; font-weight: 700; font-size: 11.5pt; text-align: center; border-bottom: 0.8pt solid <?= $primaryColor ?>; background: #fff; }
.aco-table thead th.col-desc { width: 70%; border-right: 0.8pt solid <?= $primaryColor ?>; }
.aco-table thead th.col-colon-empty { width: 4%; border-right: 0.8pt solid <?= $primaryColor ?>; padding: 0; }
.aco-table thead th.col-amount { width: 26%; }

/* Cellule "Objet" en italique gras */
.aco-table td.col-desc {
    font-style: italic;
    font-weight: 700;
    border-right: 0.8pt solid <?= $primaryColor ?>;
    padding: 14pt 14pt;
    vertical-align: top;
    border-bottom: 0.8pt solid <?= $primaryColor ?>;
}

/* Cellules vides face à l'objet */
.aco-table td.col-colon-empty {
    border-right: 0.8pt solid <?= $primaryColor ?>;
    border-bottom: 0.8pt solid <?= $primaryColor ?>;
    padding: 0;
}
.aco-table td.col-amount-empty {
    border-bottom: 0.8pt solid <?= $primaryColor ?>;
    padding: 0;
}

/* Lignes Totaux : col-label aligné à droite */
.aco-table td.col-label {
    text-align: right;
    padding: 7pt 14pt;
    border-bottom: 0.8pt solid <?= $primaryColor ?>;
}
.aco-table td.col-colon {
    text-align: center;
    padding: 7pt 0;
    border-left: 0.8pt solid <?= $primaryColor ?>;
    border-right: 0.8pt solid <?= $primaryColor ?>;
    border-bottom: 0.8pt solid <?= $primaryColor ?>;
    width: 4%;
}
.aco-table td.col-amount-num {
    text-align: right;
    padding: 7pt 14pt;
    border-bottom: 0.8pt solid <?= $primaryColor ?>;
    white-space: nowrap;
    font-variant-numeric: tabular-nums;
}

/* Dernière ligne sans bordure basse double */
.aco-table tr:last-child td { border-bottom: 0; }

/* Net à payer : gras + fond gris */
.aco-net-row td { font-weight: 700 !important; background: #cdd8d8 !important; font-size: 12pt !important; }

/* ====== MONTANT EN LETTRES ====== */
.aco-amount-words { margin: 14pt 0 22pt; font-size: 11pt; color: <?= $primaryColor ?>; }
.aco-amount-words .words { font-weight: 700; text-decoration: underline; }

/* ====== RÉFÉRENCES BANCAIRES ====== */
.aco-bank { margin-top: 18pt; }
.aco-bank-title { font-weight: 700; text-decoration: underline; font-size: 11pt; color: <?= $primaryColor ?>; margin: 0 0 4pt; }
.aco-bank-line { font-weight: 700; font-size: 11pt; color: <?= $primaryColor ?>; margin: 1pt 0; }

/* ====== SIGNATURE ZONE ====== */
.aco-signature-zone { margin-top: 26pt; text-align: left; }
.aco-stamp-area { display: inline-block; min-height: 70pt; min-width: 130pt; }

/* ====== FOOTER ====== */
.aco-footer-spacer { height: 22pt; }
.aco-footer { position: fixed; bottom: 8mm; left: 18mm; right: 18mm; text-align: center; font-size: 8pt; color: <?= $primaryColor ?>; font-weight: 700; line-height: 1.5; padding-top: 5pt; border-top: 0.6pt solid <?= $primaryColor ?>; font-style: normal; }
.aco-footer-line { color: <?= $primaryColor ?>; }
.aco-footer-link { color: <?= $primaryColor ?>; text-decoration: underline; font-weight: 700; }
</style>
</head>
<body>
<?= $watermarkHtml ?>

<!-- HEADER : Logo en haut à gauche -->
<table class="aco-logo-zone"><tr>
    <td class="aco-logo-cell">
        <?php if ($logoTag): ?>
            <?= $logoTag ?>
        <?php else: ?>
            <div style="font-size:18pt;font-weight:700;color:<?= $primaryColor ?>;letter-spacing:1pt;"><?= e($cabinet['name'] ?? '') ?></div>
        <?php endif; ?>
    </td>
    <td></td>
</tr></table>

<!-- TITRE ENCADRÉ centré -->
<table style="margin: 26pt auto 22pt; border-collapse: collapse;">
<tr>
    <td style="border: 1.2pt solid <?= $primaryColor ?>; padding: 9pt 36pt; text-align: center;">
        <span style="font-size: 17pt; font-weight: 700; color: <?= $primaryColor ?>; letter-spacing: 0.3pt; font-family: 'Times New Roman', Times, serif;">
            <?= e($acoDocTitle) ?> n° <?= $docRef ?>
        </span>
    </td>
</tr>
</table>

<!-- DATE -->
<?php if ($acoDateText): ?>
<div class="aco-date"><?= $acoDateText ?></div>
<?php endif; ?>

<!-- DESTINATAIRE (à droite) -->
<table class="aco-recipient"><tr>
    <td class="spacer"></td>
    <td class="client-info">
        <div class="client-name"><?= e($client['name'] ?? '') ?></div>
        <?php if (!empty($client['address'])): ?>
        <div class="client-line"><?= nl2br(e($client['address'])) ?></div>
        <?php endif; ?>
        <?php if (!empty($client['city'])): ?>
        <div class="client-line"><?= e($client['city']) ?></div>
        <?php endif; ?>
        <?php if (!empty($client['ice'])): ?>
        <div class="client-ice">ICE : <?= e($client['ice']) ?></div>
        <?php endif; ?>
    </td>
</tr></table>

<!-- TABLEAU PRESTATION -->
<table class="aco-table">
<thead>
<tr>
    <th class="col-desc">Désignation de la prestation</th>
    <th class="col-colon-empty"></th>
    <th class="col-amount">Montant</th>
</tr>
</thead>
<tbody>
<!-- Ligne Description / Objet (fusionnée verticalement avec les colonnes Montant à droite vides) -->
<?php
$totalRowsAfterDesc = 2 // Total HT, TVA
    + ($acoTimbre > 0 ? 1 : 0)
    + ($acoRas > 0 ? 1 : 0)
    + 1; // Net à payer TTC
?>
<tr class="desc-row">
    <td class="col-desc" rowspan="1">
        <?php if ($acoMainDesc): ?>
            <?php
            $displayDesc = $acoMainDesc;
            if (!preg_match('/^Objet\s*:/i', trim($displayDesc))) {
                $displayDesc = 'Objet : ' . $displayDesc;
            }
            ?>
            <?= nl2br(e($displayDesc)) ?>
        <?php else: ?>
            Objet : Prestations diverses
        <?php endif; ?>
    </td>
    <td class="col-colon-empty">&nbsp;</td>
    <td class="col-amount-empty">&nbsp;</td>
</tr>

<!-- Lignes totaux -->
<tr class="aco-totals-row">
    <td class="col-label">Total HT</td>
    <td class="col-colon">:</td>
    <td class="col-amount-num"><?= number_format($acoTotalHt, 2, ',', '.') ?></td>
</tr>
<tr class="aco-totals-row">
    <td class="col-label">TVA <?= !empty($items[0]['tva_rate']) ? (int)$items[0]['tva_rate'] : 20 ?>%</td>
    <td class="col-colon">:</td>
    <td class="col-amount-num"><?= number_format($acoTotalTva, 2, ',', '.') ?></td>
</tr>
<?php if ($acoTimbre > 0): ?>
<tr class="aco-totals-row">
    <td class="col-label">Timbre fiscal</td>
    <td class="col-colon">:</td>
    <td class="col-amount-num"><?= number_format($acoTimbre, 2, ',', '.') ?></td>
</tr>
<?php endif; ?>
<?php if ($acoRas > 0): ?>
<tr class="aco-totals-row">
    <td class="col-label">Retenue à la source</td>
    <td class="col-colon">:</td>
    <td class="col-amount-num">- <?= number_format($acoRas, 2, ',', '.') ?></td>
</tr>
<?php endif; ?>
<tr class="aco-totals-row aco-net-row">
    <td class="col-label">Net à payer TTC</td>
    <td class="col-colon">:</td>
    <td class="col-amount-num"><?= number_format($acoNet, 2, ',', '.') ?></td>
</tr>
</tbody>
</table>

<!-- MONTANT EN LETTRES -->
<?php if (!empty($template['show_amount_in_words']) && function_exists('numberToWordsFr')): ?>
<div class="aco-amount-words">
    Arrêter la présente <?= e($acoMentionTerm) ?> à la somme de : <span class="words"><?= e(numberToWordsFr($acoNet)) ?> dirhams T.T.C.</span>
</div>
<?php endif; ?>

<!-- RÉFÉRENCES BANCAIRES -->
<?php if ($acoBankName || $acoBankRib): ?>
<div class="aco-bank">
    <div class="aco-bank-title">Références bancaires</div>
    <?php if ($acoBankName): ?>
    <div class="aco-bank-line">
        <?= e($acoBankName) ?><?php if ($acoBankAgence): ?> - <?= e($acoBankAgence) ?><?php endif; ?>
    </div>
    <?php endif; ?>
    <?php if ($acoBankRib): ?>
    <div class="aco-bank-line"><?= e($acoBankRib) ?></div>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- ZONE SIGNATURE / CACHET (espace réservé) -->
<?php if (!empty($template['show_signature_block'])): ?>
<div class="aco-signature-zone">
    <div class="aco-stamp-area">&nbsp;</div>
</div>
<?php endif; ?>

<!-- FOOTER fixe -->
<div class="aco-footer">
    <div class="aco-footer-line">
        <?= e($acoForm) ?><?= $acoCapital ? ' - Capital : ' . e($acoCapital) . ' MAD' : '' ?>
        <?php if (!empty($cabinet['address'])): ?> - Siège social : <?= e($cabinet['address']) ?><?php endif; ?>
        <?php if (!empty($cabinet['city']) && empty(strpos($cabinet['address'] ?? '', $cabinet['city']))): ?> - <?= e($cabinet['city']) ?><?php endif; ?>
    </div>
    <div class="aco-footer-line">
        <?php
        $footerBits = [];
        if (!empty($cabinet['phone'])) $footerBits[] = 'Tél : ' . e($cabinet['phone']);
        if (!empty($cabinet['fax']))   $footerBits[] = 'Fax : ' . e($cabinet['fax']);
        if (!empty($cabinet['if']))    $footerBits[] = 'IF : ' . e($cabinet['if']);
        if (!empty($cabinet['rc']))    $footerBits[] = 'RC : ' . e($cabinet['rc']);
        if (!empty($cabinet['cnss']))  $footerBits[] = 'CNSS : ' . e($cabinet['cnss']);
        if (!empty($cabinet['patente'])) $footerBits[] = 'TP : ' . e($cabinet['patente']);
        if (!empty($cabinet['ice']))   $footerBits[] = 'ICE : ' . e($cabinet['ice']);
        echo implode(' - ', $footerBits);
        ?>
    </div>
    <?php if (!empty($cabinet['website']) || !empty($cabinet['email'])): ?>
    <div class="aco-footer-line">
        <?php if (!empty($cabinet['website'])): ?>
            <span class="aco-footer-link"><?= e($cabinet['website']) ?></span>
        <?php endif; ?>
        <?php if (!empty($cabinet['website']) && !empty($cabinet['email'])): ?> - <?php endif; ?>
        <?php if (!empty($cabinet['email'])): ?>
            email : <span class="aco-footer-link"><?= e($cabinet['email']) ?></span>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

</body>
</html>
