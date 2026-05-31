<?php
/**
 * Template "expert_petit_cabinet" — 👥 Petit Cabinet (2-5 personnes)
 *
 * Style convivial, accent or, sobre :
 *   - Identité chaleureuse mais professionnelle
 *   - Information lisible
 *   - Idéal pour cabinet familial/proximité
 */
include __DIR__ . '/_common.php';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title><?= e($docTitle) . ' ' . $docRef ?></title>
<style>
@page { margin: 14mm; }
body { font-family: <?= $fontFamily ?>, sans-serif; font-size: 9.5pt; color: <?= $textColor ?>; line-height: 1.5; }

/* Header en bloc cadré */
.pc-head { border: 2pt solid <?= $primaryColor ?>; padding: 12pt 14pt; margin-bottom: 14pt; background: linear-gradient(to right, <?= $primaryColor ?>0f, transparent); }
.pc-head table { width: 100%; }
.pc-head td { vertical-align: middle; }
.pc-brand { font-size: 16pt; font-weight: 700; color: <?= $primaryColor ?>; }
.pc-tag { font-size: 8pt; color: #666; margin-top: 4pt; letter-spacing: 1pt; }
.pc-doctitle-box { background: <?= $secondaryColor ?>; color: #fff; padding: 8pt 14pt; text-align: center; border-radius: 4pt; }
.pc-doctitle { font-size: 12pt; font-weight: 700; letter-spacing: 2pt; }
.pc-docref { font-size: 8.5pt; margin-top: 2pt; opacity: 0.9; }

/* Mentions légales encadrées */
.pc-mentions { background: #fdf3dd; border: 0.5pt solid <?= $secondaryColor ?>; border-radius: 4pt; padding: 8pt 12pt; margin-bottom: 14pt; font-size: 8.5pt; }
.pc-mentions strong { color: <?= $primaryColor ?>; }

/* Parties */
.pc-parties { width: 100%; margin-bottom: 16pt; border-collapse: separate; border-spacing: 10pt 0; }
.pc-parties td { width: 50%; vertical-align: top; padding: 0; }
.pc-card { border: 0.5pt solid #cdd8d8; border-radius: 4pt; padding: 10pt 12pt; background: #f4f7f7; }
.pc-card h2 { margin: 0 0 6pt 0; font-size: 8pt; color: <?= $primaryColor ?>; text-transform: uppercase; letter-spacing: 1.5pt; padding-bottom: 4pt; border-bottom: 1pt solid <?= $secondaryColor ?>; font-weight: 700; }
.pc-card p { margin: 1pt 0; line-height: 1.45; font-size: 9pt; }
.pc-card strong { color: <?= $primaryColor ?>; }

/* Tableau */
.pc-items { width: 100%; border-collapse: collapse; margin: 12pt 0 8pt 0; }
.pc-items thead th { background: <?= $primaryColor ?>; color: #fff; padding: 8pt; text-align: left; font-size: 8pt; text-transform: uppercase; letter-spacing: 0.8pt; font-weight: 600; }
.pc-items tbody td { padding: 7pt 8pt; border-bottom: 0.5pt solid #dde6e6; vertical-align: top; font-size: 9pt; }
.pc-items tbody tr:nth-child(even) td { background: #f4f7f7; }
.pc-cell-r { text-align: right; }
.pc-cell-c { text-align: center; }

/* Totaux */
.pc-totals { width: 50%; margin-left: auto; margin-top: 10pt; border-collapse: collapse; }
.pc-totals td { padding: 5pt 12pt; font-size: 9pt; border-bottom: 0.3pt solid #dde6e6; }
.pc-totals td:first-child { color: #555; }
.pc-totals td:last-child { text-align: right; font-weight: 600; }
.pc-totals .pc-total-final td { background: <?= $primaryColor ?>; color: #fff; font-weight: 700; font-size: 11pt; padding: 10pt 12pt; border: 2pt solid <?= $secondaryColor ?>; }
.pc-totals .pc-total-final td:first-child { color: <?= $secondaryColor ?>; text-transform: uppercase; letter-spacing: 1.5pt; font-size: 8pt; }

/* Conditions */
.pc-conditions { margin-top: 16pt; padding: 10pt 14pt; background: #f4f7f7; border-left: 3pt solid <?= $secondaryColor ?>; font-size: 8.5pt; color: #54686b; }
.pc-conditions h3 { font-size: 8pt; color: <?= $primaryColor ?>; text-transform: uppercase; letter-spacing: 1pt; margin: 0 0 5pt 0; font-weight: 700; }

/* Footer */
.pc-footer { position: fixed; bottom: 5mm; left: 14mm; right: 14mm; text-align: center; font-size: 7.5pt; color: #666; padding-top: 6pt; border-top: 1pt solid <?= $secondaryColor ?>; }
.pc-footer strong { color: <?= $primaryColor ?>; }
</style>
</head>
<body>

<?= $watermarkHtml ?>

<div class="pc-head">
<table><tr>
    <td style="width:60%;">
        <?php if ($showLogoInHeader && $logoTag): ?>
            <div style="margin-bottom:6pt;"><?= $logoTag ?></div>
        <?php endif; ?>
        <?php if ($showCabinetName): ?>
            <div class="pc-brand"><?= e($cabinet['name'] ?? '') ?></div>
        <?php endif; ?>
        <?php if ($showTagline): ?>
            <div class="pc-tag"><?= e($tagline) ?></div>
        <?php endif; ?>
    </td>
    <td style="width:40%;text-align:right;">
        <div class="pc-doctitle-box">
            <div class="pc-doctitle"><?= e($docTitle) ?></div>
            <div class="pc-docref">N° <?= e($docRef) ?> · <?= e($docDate) ?></div>
        </div>
    </td>
</tr></table>
</div>

<?php
$cabInfo = [];
if (!empty($cabinet['ice']))     $cabInfo[] = '<strong>ICE :</strong> ' . e($cabinet['ice']);
if (!empty($cabinet['rc']))      $cabInfo[] = '<strong>RC :</strong> ' . e($cabinet['rc']);
if (!empty($cabinet['if']))      $cabInfo[] = '<strong>IF :</strong> ' . e($cabinet['if']);
if (!empty($cabinet['patente'])) $cabInfo[] = '<strong>Patente :</strong> ' . e($cabinet['patente']);
?>
<?php if (!empty($cabInfo)): ?>
<div class="pc-mentions">
    <?= implode(' &nbsp;·&nbsp; ', $cabInfo) ?>
</div>
<?php endif; ?>

<table class="pc-parties"><tr>
    <td>
        <div class="pc-card">
            <h2>Émetteur</h2>
            <?= $cabinetBlock ?>
        </div>
    </td>
    <td>
        <div class="pc-card">
            <h2>Destinataire</h2>
            <?= $clientBlock ?>
        </div>
    </td>
</tr></table>

<?php if (!empty($doc['object_text'])): ?>
<div style="background:#e6f1f9;border-left:3pt solid <?= $primaryColor ?>;padding:8pt 12pt;margin-bottom:12pt;font-size:9pt;">
    <strong style="color:<?= $primaryColor ?>;">Objet :</strong> <?= e($doc['object_text']) ?>
</div>
<?php endif; ?>

<table class="pc-items">
<thead>
    <tr>
        <th>Désignation</th>
        <?php if ($showQty):  ?><th class="pc-cell-c" style="width:50pt;">Qté</th><?php endif; ?>
        <?php if ($showUnit): ?><th class="pc-cell-r" style="width:80pt;">P.U. HT</th><?php endif; ?>
        <?php if ($showDisc): ?><th class="pc-cell-r" style="width:70pt;">Remise</th><?php endif; ?>
        <?php if ($showTva):  ?><th class="pc-cell-c" style="width:50pt;">TVA</th><?php endif; ?>
        <th class="pc-cell-r" style="width:90pt;">Total HT</th>
    </tr>
</thead>
<tbody>
<?= $itemsRows ?>
</tbody>
</table>

<table class="pc-totals">
<?= $totalsBlock ?>
</table>

<?php if (!$isQuote && !empty($template['payment_terms'])): ?>
<div class="pc-conditions">
    <h3>📋 Conditions de règlement</h3>
    <?= nl2br(e($template['payment_terms'])) ?>
</div>
<?php endif; ?>
<?php if ($isQuote && !empty($template['quote_terms'])): ?>
<div class="pc-conditions">
    <h3>📋 Conditions d'acceptation</h3>
    <?= nl2br(e($template['quote_terms'])) ?>
</div>
<?php endif; ?>

<div class="pc-footer">
    <strong><?= e($cabinet['name'] ?? '') ?></strong>
    <?php if (!empty($cabinet['address'])): ?> · <?= e($cabinet['address']) ?><?php endif; ?>
    <?php if (!empty($cabinet['phone'])): ?> · <?= e($cabinet['phone']) ?><?php endif; ?>
    <?php if (!empty($cabinet['email'])): ?> · <?= e($cabinet['email']) ?><?php endif; ?>
</div>

</body>
</html>
