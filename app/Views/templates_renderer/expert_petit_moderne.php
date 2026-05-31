<?php
/**
 * Template "expert_petit_moderne" — 👥 Petit Cabinet Moderne (2-5 personnes)
 *
 * Pour cabinets jeunes et dynamiques :
 *   - Couleurs vives (turquoise/violet)
 *   - Design contemporain
 *   - Mise en page punchy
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

/* Header avec bandeau coloré moderne */
.pm-head { padding: 14pt 0; margin-bottom: 18pt; position: relative; }
.pm-head::before { content: ''; position: absolute; left: 0; top: 0; bottom: 0; width: 8pt; background: linear-gradient(180deg, <?= $primaryColor ?>, <?= $secondaryColor ?>); border-radius: 4pt; }
.pm-head-inner { padding-left: 18pt; }
.pm-head-inner table { width: 100%; }
.pm-head-inner td { vertical-align: top; }
.pm-brand { font-size: 17pt; font-weight: 700; color: <?= $primaryColor ?>; }
.pm-tag { display: inline-block; background: <?= $secondaryColor ?>; color: #fff; padding: 3pt 10pt; border-radius: 12pt; font-size: 7.5pt; font-weight: 600; letter-spacing: 1pt; text-transform: uppercase; margin-top: 6pt; }
.pm-doctitle { font-size: 22pt; font-weight: 700; color: <?= $primaryColor ?>; letter-spacing: 2pt; text-align: right; }
.pm-doctitle::after { content: ''; display: block; width: 60pt; height: 3pt; background: <?= $secondaryColor ?>; margin: 5pt 0 0 auto; }
.pm-docref { font-size: 9.5pt; color: #444; margin-top: 6pt; text-align: right; }
.pm-docref strong { color: <?= $primaryColor ?>; }

/* Mentions */
.pm-mentions { background: linear-gradient(to right, <?= $primaryColor ?>10, <?= $secondaryColor ?>10); border-radius: 6pt; padding: 8pt 14pt; margin-bottom: 16pt; font-size: 8.5pt; }
.pm-mentions strong { color: <?= $primaryColor ?>; }

/* Parties en cards */
.pm-parties { width: 100%; margin-bottom: 16pt; border-collapse: separate; border-spacing: 10pt 0; }
.pm-parties td { width: 50%; vertical-align: top; padding: 0; }
.pm-card { padding: 12pt 14pt; background: #f4f7f7; border-radius: 6pt; border-top: 3pt solid <?= $primaryColor ?>; }
.pm-card.client { border-top-color: <?= $secondaryColor ?>; }
.pm-card h2 { margin: 0 0 6pt 0; font-size: 8pt; color: <?= $primaryColor ?>; text-transform: uppercase; letter-spacing: 2pt; font-weight: 700; }
.pm-card.client h2 { color: <?= $secondaryColor ?>; }
.pm-card p { margin: 1pt 0; line-height: 1.45; font-size: 9pt; }
.pm-card strong { color: <?= $primaryColor ?>; }

/* Tableau moderne */
.pm-items { width: 100%; border-collapse: separate; border-spacing: 0; margin: 14pt 0 8pt 0; }
.pm-items thead th { background: <?= $primaryColor ?>; color: #fff; padding: 8pt; text-align: left; font-size: 8pt; text-transform: uppercase; letter-spacing: 1pt; font-weight: 600; }
.pm-items thead th:first-child { border-radius: 6pt 0 0 0; }
.pm-items thead th:last-child { border-radius: 0 6pt 0 0; }
.pm-items tbody td { padding: 8pt 10pt; border-bottom: 0.3pt solid #dde6e6; vertical-align: top; font-size: 9pt; }
.pm-items tbody tr:nth-child(even) td { background: #f4f7f7; }
.pm-cell-r { text-align: right; }
.pm-cell-c { text-align: center; }

/* Totaux modernes */
.pm-totals { width: 50%; margin-left: auto; margin-top: 10pt; border-collapse: collapse; }
.pm-totals td { padding: 5pt 12pt; font-size: 9pt; }
.pm-totals td:first-child { color: #7e9094; }
.pm-totals td:last-child { text-align: right; font-weight: 600; }
.pm-totals .pm-total-final td { background: linear-gradient(135deg, <?= $primaryColor ?>, <?= $secondaryColor ?>); color: #fff; font-weight: 700; font-size: 12pt; padding: 12pt; border-radius: 6pt; }
.pm-totals .pm-total-final td:first-child { color: rgba(255,255,255,0.85); text-transform: uppercase; letter-spacing: 1.5pt; font-size: 8.5pt; }

/* Conditions */
.pm-conditions { margin-top: 16pt; padding: 12pt 14pt; background: #f4f7f7; border-radius: 6pt; font-size: 8.5pt; color: #54686b; }
.pm-conditions h3 { font-size: 8pt; color: <?= $primaryColor ?>; text-transform: uppercase; letter-spacing: 1pt; margin: 0 0 5pt 0; font-weight: 700; }

/* Footer */
.pm-footer { position: fixed; bottom: 5mm; left: 14mm; right: 14mm; text-align: center; font-size: 7.5pt; color: #888; padding-top: 6pt; }
.pm-footer-line { height: 2pt; background: linear-gradient(to right, transparent, <?= $primaryColor ?>, <?= $secondaryColor ?>, transparent); margin-bottom: 6pt; }
.pm-footer strong { color: <?= $primaryColor ?>; }
</style>
</head>
<body>

<?= $watermarkHtml ?>

<div class="pm-head">
<div class="pm-head-inner">
<table><tr>
    <td style="width:55%;">
        <?php if ($showLogoInHeader && $logoTag): ?>
            <div style="margin-bottom:8pt;"><?= $logoTag ?></div>
        <?php endif; ?>
        <?php if ($showCabinetName): ?>
            <div class="pm-brand"><?= e($cabinet['name'] ?? '') ?></div>
        <?php endif; ?>
        <?php if ($showTagline): ?>
            <div><span class="pm-tag"><?= e($tagline) ?></span></div>
        <?php endif; ?>
    </td>
    <td style="width:45%;">
        <div class="pm-doctitle"><?= e($docTitle) ?></div>
        <div class="pm-docref">N° <strong><?= e($docRef) ?></strong></div>
        <div class="pm-docref" style="font-size:8pt;">Émis le <?= e($docDate) ?></div>
    </td>
</tr></table>
</div>
</div>

<?php
$cabInfo = [];
if (!empty($cabinet['ice']))     $cabInfo[] = '<strong>ICE</strong> ' . e($cabinet['ice']);
if (!empty($cabinet['if']))      $cabInfo[] = '<strong>IF</strong> ' . e($cabinet['if']);
if (!empty($cabinet['rc']))      $cabInfo[] = '<strong>RC</strong> ' . e($cabinet['rc']);
if (!empty($cabinet['patente'])) $cabInfo[] = '<strong>Patente</strong> ' . e($cabinet['patente']);
?>
<?php if (!empty($cabInfo)): ?>
<div class="pm-mentions">
    <?= implode(' &nbsp;·&nbsp; ', $cabInfo) ?>
</div>
<?php endif; ?>

<table class="pm-parties"><tr>
    <td>
        <div class="pm-card">
            <h2>📤 Émetteur</h2>
            <?= $cabinetBlock ?>
        </div>
    </td>
    <td>
        <div class="pm-card client">
            <h2>📥 Destinataire</h2>
            <?= $clientBlock ?>
        </div>
    </td>
</tr></table>

<?php if (!empty($doc['object_text'])): ?>
<div style="padding:10pt 14pt;background:linear-gradient(to right, <?= $primaryColor ?>10, transparent);border-radius:6pt;margin-bottom:12pt;font-size:9pt;">
    <strong style="color:<?= $primaryColor ?>;text-transform:uppercase;font-size:7.5pt;letter-spacing:2pt;">Objet</strong>
    <div style="margin-top:3pt;"><?= e($doc['object_text']) ?></div>
</div>
<?php endif; ?>

<table class="pm-items">
<thead>
    <tr>
        <th>Désignation</th>
        <?php if ($showQty):  ?><th class="pm-cell-c" style="width:50pt;">Qté</th><?php endif; ?>
        <?php if ($showUnit): ?><th class="pm-cell-r" style="width:80pt;">P.U. HT</th><?php endif; ?>
        <?php if ($showDisc): ?><th class="pm-cell-r" style="width:70pt;">Remise</th><?php endif; ?>
        <?php if ($showTva):  ?><th class="pm-cell-c" style="width:50pt;">TVA</th><?php endif; ?>
        <th class="pm-cell-r" style="width:90pt;">Total HT</th>
    </tr>
</thead>
<tbody>
<?= $itemsRows ?>
</tbody>
</table>

<table class="pm-totals">
<?= $totalsBlock ?>
</table>

<?php if (!$isQuote && !empty($template['payment_terms'])): ?>
<div class="pm-conditions">
    <h3>💳 Modalités de paiement</h3>
    <?= nl2br(e($template['payment_terms'])) ?>
</div>
<?php endif; ?>

<div class="pm-footer">
    <div class="pm-footer-line"></div>
    <strong><?= e($cabinet['name'] ?? '') ?></strong>
    <?php if (!empty($cabinet['address'])): ?> · <?= e($cabinet['address']) ?><?php endif; ?>
    <?php if (!empty($cabinet['phone'])): ?> · <?= e($cabinet['phone']) ?><?php endif; ?>
</div>

</body>
</html>
