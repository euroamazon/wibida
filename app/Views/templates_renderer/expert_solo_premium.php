<?php
/**
 * Template "expert_solo_premium" — 🧍 Expert-Comptable Solo Premium
 *
 * Pour expert-comptable solo haut de gamme :
 *   - Touches dorées sur fond noir/anthracite
 *   - Distinction et raffinement
 *   - Idéal pour clientèle premium
 */
include __DIR__ . '/_common.php';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title><?= e($docTitle) . ' ' . $docRef ?></title>
<style>
@page { margin: 0; }
body { font-family: <?= $fontFamily ?>, sans-serif; font-size: 9.5pt; color: <?= $textColor ?>; line-height: 1.5; margin: 0; }

/* Header bandeau noir avec accent or */
.gold-band { background: <?= $primaryColor ?>; color: #fff; padding: 16pt 20pt; }
.gold-band table { width: 100%; }
.gold-band td { vertical-align: middle; color: #fff; }
.gold-accent { height: 4pt; background: <?= $secondaryColor ?>; }

.gold-brand { font-size: 18pt; font-weight: 300; letter-spacing: 4pt; text-transform: uppercase; color: #fff; }
.gold-tag { font-size: 7pt; letter-spacing: 2pt; text-transform: uppercase; color: <?= $secondaryColor ?>; margin-top: 6pt; }
.gold-doctitle { font-size: 14pt; font-weight: 600; color: <?= $secondaryColor ?>; letter-spacing: 3pt; text-align: right; }
.gold-docref { font-size: 9pt; color: rgba(255,255,255,0.85); margin-top: 4pt; text-align: right; }
.gold-docdate { font-size: 8pt; color: rgba(255,255,255,0.7); margin-top: 2pt; text-align: right; }

/* Contenu */
.gold-content { padding: 16pt 20pt; }

/* Mentions discrètes */
.gold-mentions { font-size: 7.5pt; color: #555; margin-bottom: 16pt; padding-bottom: 8pt; border-bottom: 0.3pt solid <?= $secondaryColor ?>; letter-spacing: 0.5pt; }
.gold-mentions strong { color: <?= $primaryColor ?>; font-weight: 600; }

/* Parties */
.gold-parties { width: 100%; margin-bottom: 16pt; border-collapse: separate; border-spacing: 12pt 0; }
.gold-parties td { width: 50%; vertical-align: top; padding: 0; }
.gold-card { padding: 10pt 12pt; background: #f4f7f7; border-left: 2pt solid <?= $secondaryColor ?>; }
.gold-card h3 { margin: 0 0 6pt 0; font-size: 7.5pt; color: <?= $primaryColor ?>; text-transform: uppercase; letter-spacing: 2pt; font-weight: 700; }
.gold-card p { margin: 1pt 0; line-height: 1.45; font-size: 9pt; }
.gold-card strong { color: <?= $primaryColor ?>; }

/* Tableau */
.gold-items { width: 100%; border-collapse: collapse; margin: 14pt 0 8pt 0; }
.gold-items thead th { padding: 8pt; text-align: left; font-size: 7.5pt; text-transform: uppercase; letter-spacing: 1.5pt; background: <?= $primaryColor ?>; color: <?= $secondaryColor ?>; border-bottom: 2pt solid <?= $secondaryColor ?>; font-weight: 600; }
.gold-items tbody td { padding: 8pt; border-bottom: 0.3pt solid #dde6e6; vertical-align: top; font-size: 9pt; }
.gold-items tbody tr:nth-child(even) td { background: #f4f7f7; }
.gold-cell-r { text-align: right; }
.gold-cell-c { text-align: center; }

/* Totaux élégants */
.gold-totals { width: 50%; margin-left: auto; margin-top: 10pt; border-collapse: collapse; }
.gold-totals td { padding: 5pt 12pt; font-size: 9pt; }
.gold-totals td:first-child { color: #555; }
.gold-totals td:last-child { text-align: right; }
.gold-totals .gold-total-final td { background: <?= $primaryColor ?>; color: <?= $secondaryColor ?>; font-weight: 700; font-size: 11pt; padding: 10pt 12pt; letter-spacing: 1pt; }
.gold-totals .gold-total-final td:first-child { color: <?= $secondaryColor ?>; text-transform: uppercase; font-size: 8pt; letter-spacing: 2pt; }

/* Conditions */
.gold-conditions { margin-top: 18pt; padding: 10pt 14pt; background: #f4f7f7; border-left: 2pt solid <?= $secondaryColor ?>; font-size: 8.5pt; color: #54686b; }
.gold-conditions h3 { font-size: 8pt; color: <?= $primaryColor ?>; text-transform: uppercase; letter-spacing: 1.5pt; margin: 0 0 5pt 0; font-weight: 700; }

/* Footer noble */
.gold-footer { padding: 10pt 20pt; background: <?= $primaryColor ?>; color: rgba(255,255,255,0.7); text-align: center; font-size: 7.5pt; letter-spacing: 1pt; }
.gold-footer strong { color: <?= $secondaryColor ?>; }
</style>
</head>
<body>

<?= $watermarkHtml ?>

<div class="gold-band">
<table><tr>
    <td style="width:60%;">
        <?php if ($showLogoInHeader && $logoTag): ?>
            <div style="background:#fff;padding:6pt;display:inline-block;border-radius:2pt;margin-bottom:8pt;"><?= $logoTag ?></div>
        <?php endif; ?>
        <?php if ($showCabinetName): ?>
            <div class="gold-brand"><?= e($cabinet['name'] ?? '') ?></div>
        <?php endif; ?>
        <?php if ($showTagline): ?>
            <div class="gold-tag"><?= e($tagline) ?></div>
        <?php endif; ?>
    </td>
    <td style="width:40%;text-align:right;">
        <div class="gold-doctitle"><?= e($docTitle) ?></div>
        <div class="gold-docref">N° <?= e($docRef) ?></div>
        <div class="gold-docdate"><?= e($docDate) ?></div>
    </td>
</tr></table>
</div>
<div class="gold-accent"></div>

<div class="gold-content">

<?php
$cabInfo = [];
if (!empty($cabinet['ice']))     $cabInfo[] = '<strong>ICE</strong> ' . e($cabinet['ice']);
if (!empty($cabinet['rc']))      $cabInfo[] = '<strong>RC</strong> ' . e($cabinet['rc']);
if (!empty($cabinet['if']))      $cabInfo[] = '<strong>IF</strong> ' . e($cabinet['if']);
if (!empty($cabinet['patente'])) $cabInfo[] = '<strong>Patente</strong> ' . e($cabinet['patente']);
?>
<?php if (!empty($cabInfo)): ?>
<div class="gold-mentions">
    <?= implode(' &nbsp;·&nbsp; ', $cabInfo) ?>
</div>
<?php endif; ?>

<table class="gold-parties"><tr>
    <td>
        <div class="gold-card">
            <h3>Émetteur</h3>
            <?= $cabinetBlock ?>
        </div>
    </td>
    <td>
        <div class="gold-card">
            <h3>Destinataire</h3>
            <?= $clientBlock ?>
        </div>
    </td>
</tr></table>

<?php if (!empty($doc['object_text'])): ?>
<div style="background:#f4f7f7;border-left:2pt solid <?= $secondaryColor ?>;padding:8pt 14pt;margin-bottom:12pt;font-size:9pt;">
    <strong style="color:<?= $primaryColor ?>;text-transform:uppercase;font-size:7pt;letter-spacing:2pt;">Objet</strong>
    <div style="margin-top:3pt;"><?= e($doc['object_text']) ?></div>
</div>
<?php endif; ?>

<table class="gold-items">
<thead>
    <tr>
        <th>Désignation</th>
        <?php if ($showQty):  ?><th class="gold-cell-c" style="width:45pt;">Qté</th><?php endif; ?>
        <?php if ($showUnit): ?><th class="gold-cell-r" style="width:75pt;">P.U. HT</th><?php endif; ?>
        <?php if ($showDisc): ?><th class="gold-cell-r" style="width:65pt;">Remise</th><?php endif; ?>
        <?php if ($showTva):  ?><th class="gold-cell-c" style="width:45pt;">TVA</th><?php endif; ?>
        <th class="gold-cell-r" style="width:85pt;">Total HT</th>
    </tr>
</thead>
<tbody>
<?= $itemsRows ?>
</tbody>
</table>

<table class="gold-totals">
<?= $totalsBlock ?>
</table>

<?php if (!$isQuote && !empty($template['payment_terms'])): ?>
<div class="gold-conditions">
    <h3>Conditions de règlement</h3>
    <?= nl2br(e($template['payment_terms'])) ?>
</div>
<?php endif; ?>
<?php if (!empty($template['legal_mentions'])): ?>
<div class="gold-conditions">
    <h3>Mentions légales</h3>
    <?= nl2br(e($template['legal_mentions'])) ?>
</div>
<?php endif; ?>

</div>

<div class="gold-footer">
    <strong><?= e($cabinet['name'] ?? '') ?></strong>
    <?php if (!empty($cabinet['address'])): ?> · <?= e($cabinet['address']) ?><?php endif; ?>
    <?php if (!empty($cabinet['phone'])): ?> · <?= e($cabinet['phone']) ?><?php endif; ?>
    <?php if (!empty($cabinet['email'])): ?> · <?= e($cabinet['email']) ?><?php endif; ?>
</div>

</body>
</html>
