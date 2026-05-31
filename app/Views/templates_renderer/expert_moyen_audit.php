<?php
/**
 * Template "expert_moyen_audit" — 🏢 Spécialité Audit (cabinet moyen)
 *
 * Style strict et technique pour cabinets d'audit :
 *   - Couleurs gris/blanc neutres
 *   - Structure rigoureuse
 *   - Mentions OECM et certifications visibles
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
body { font-family: <?= $fontFamily ?>, sans-serif; font-size: 9.5pt; color: <?= $textColor ?>; line-height: 1.4; margin: 0; }

.mc-content { padding: 14mm 14mm 5mm 14mm; }

/* Header pro avec double bandeau */
.mc-top-bar { height: 8pt; background: <?= $primaryColor ?>; }
.mc-gold-line { height: 2pt; background: <?= $secondaryColor ?>; }

.mc-head { padding-top: 14pt; padding-bottom: 12pt; border-bottom: 0.5pt solid #cdd8d8; }
.mc-head table { width: 100%; }
.mc-head td { vertical-align: top; }
.mc-brand { font-size: 15pt; font-weight: 700; color: <?= $primaryColor ?>; letter-spacing: 0.5pt; }
.mc-tag { font-size: 8pt; color: #7e9094; margin-top: 4pt; letter-spacing: 1pt; }
.mc-oecm { display: inline-block; background: <?= $secondaryColor ?>20; color: <?= $primaryColor ?>; padding: 2pt 8pt; border: 0.5pt solid <?= $secondaryColor ?>; border-radius: 2pt; font-size: 7pt; font-weight: 700; letter-spacing: 1pt; margin-top: 8pt; }

.mc-doctitle-block { text-align: right; }
.mc-doctitle { font-size: 18pt; font-weight: 700; color: <?= $primaryColor ?>; letter-spacing: 3pt; }
.mc-docref { display: inline-block; background: <?= $primaryColor ?>; color: #fff; padding: 4pt 10pt; margin-top: 5pt; font-size: 9pt; font-weight: 600; }

.mc-meta { display: inline-block; margin-top: 6pt; font-size: 8pt; color: #7e9094; }
.mc-meta strong { color: <?= $primaryColor ?>; }

/* Mentions ICE en grille */
.mc-mentions { display: table; width: 100%; margin: 14pt 0 16pt 0; border-collapse: collapse; border-top: 0.5pt solid <?= $secondaryColor ?>; border-bottom: 0.5pt solid <?= $secondaryColor ?>; }
.mc-mentions td { padding: 6pt 10pt; font-size: 8.5pt; border-right: 0.5pt solid #dde6e6; }
.mc-mentions td:last-child { border-right: none; }
.mc-mentions .mc-lbl { color: <?= $primaryColor ?>; text-transform: uppercase; font-size: 7pt; letter-spacing: 1pt; font-weight: 700; display: block; margin-bottom: 1pt; }
.mc-mentions .mc-val { font-weight: 600; color: #103c42; }

/* Parties */
.mc-parties { width: 100%; margin-bottom: 14pt; border-collapse: separate; border-spacing: 10pt 0; }
.mc-parties td { width: 50%; vertical-align: top; padding: 0; }
.mc-card { padding: 12pt 14pt; background: #f4f7f7; border-top: 3pt solid <?= $primaryColor ?>; }
.mc-card h2 { margin: 0 0 6pt 0; font-size: 7.5pt; color: <?= $primaryColor ?>; text-transform: uppercase; letter-spacing: 2pt; font-weight: 700; }
.mc-card p { margin: 1pt 0; line-height: 1.45; font-size: 9pt; }
.mc-card strong { color: <?= $primaryColor ?>; }

/* Tableau */
.mc-items { width: 100%; border-collapse: collapse; margin: 12pt 0 8pt 0; }
.mc-items thead th { background: <?= $primaryColor ?>; color: #fff; padding: 8pt; text-align: left; font-size: 8pt; text-transform: uppercase; letter-spacing: 1pt; font-weight: 600; }
.mc-items tbody td { padding: 7pt 8pt; border-bottom: 0.5pt solid #dde6e6; vertical-align: top; font-size: 9pt; }
.mc-items tbody tr:nth-child(even) td { background: #f4f7f7; }
.mc-cell-r { text-align: right; }
.mc-cell-c { text-align: center; }

/* Totaux */
.mc-totals { width: 50%; margin-left: auto; margin-top: 10pt; border-collapse: collapse; }
.mc-totals td { padding: 5pt 12pt; font-size: 9pt; border-bottom: 0.3pt solid #dde6e6; }
.mc-totals td:first-child { color: #7e9094; }
.mc-totals td:last-child { text-align: right; font-weight: 600; }
.mc-totals .mc-total-final td { background: <?= $primaryColor ?>; color: #fff; font-weight: 700; font-size: 12pt; padding: 10pt 12pt; border: none; }
.mc-totals .mc-total-final td:first-child { color: <?= $secondaryColor ?>; text-transform: uppercase; letter-spacing: 1.5pt; font-size: 8pt; }

/* Conditions */
.mc-conditions { margin-top: 16pt; padding: 12pt 14pt; background: #f4f7f7; border-left: 3pt solid <?= $primaryColor ?>; font-size: 8.5pt; color: #54686b; }
.mc-conditions h3 { font-size: 8pt; color: <?= $primaryColor ?>; text-transform: uppercase; letter-spacing: 1pt; margin: 0 0 5pt 0; font-weight: 700; }

/* Footer */
.mc-footer-block { background: <?= $primaryColor ?>; color: rgba(255,255,255,0.85); padding: 8pt 14mm; font-size: 7.5pt; text-align: center; letter-spacing: 0.5pt; margin-top: 14pt; }
.mc-footer-block strong { color: <?= $secondaryColor ?>; }
</style>
</head>
<body>

<?= $watermarkHtml ?>

<div class="mc-top-bar"></div>
<div class="mc-gold-line"></div>

<div class="mc-content">

<div class="mc-head">
<table><tr>
    <td style="width:55%;">
        <?php if ($showLogoInHeader && $logoTag): ?>
            <div style="margin-bottom:6pt;"><?= $logoTag ?></div>
        <?php endif; ?>
        <?php if ($showCabinetName): ?>
            <div class="mc-brand"><?= e($cabinet['name'] ?? '') ?></div>
        <?php endif; ?>
        <?php if ($showTagline): ?>
            <div class="mc-tag"><?= e($tagline) ?></div>
        <?php endif; ?>
        <div><span class="mc-oecm">✓ Membre OECM</span></div>
    </td>
    <td style="width:45%;">
        <div class="mc-doctitle-block">
            <div class="mc-doctitle"><?= e($docTitle) ?></div>
            <div class="mc-docref">N° <?= e($docRef) ?></div>
            <div class="mc-meta">Émis le <strong><?= e($docDate) ?></strong><?php if (!$isQuote): ?> · Échéance <strong><?= e($docDueDate) ?></strong><?php endif; ?></div>
        </div>
    </td>
</tr></table>
</div>

<!-- Mentions légales en grille pro -->
<?php
$mentionsData = [];
if (!empty($cabinet['ice']))     $mentionsData[] = ['ICE', $cabinet['ice']];
if (!empty($cabinet['rc']))      $mentionsData[] = ['RC', $cabinet['rc']];
if (!empty($cabinet['if']))      $mentionsData[] = ['IF', $cabinet['if']];
if (!empty($cabinet['patente'])) $mentionsData[] = ['Patente', $cabinet['patente']];
if (!empty($cabinet['cnss']))    $mentionsData[] = ['CNSS', $cabinet['cnss']];
?>
<?php if (!empty($mentionsData)): ?>
<table class="mc-mentions"><tr>
    <?php foreach ($mentionsData as $m): ?>
    <td><span class="mc-lbl"><?= e($m[0]) ?></span><span class="mc-val"><?= e($m[1]) ?></span></td>
    <?php endforeach; ?>
</tr></table>
<?php endif; ?>

<table class="mc-parties"><tr>
    <td>
        <div class="mc-card">
            <h2>Émetteur</h2>
            <?= $cabinetBlock ?>
        </div>
    </td>
    <td>
        <div class="mc-card">
            <h2>Destinataire</h2>
            <?= $clientBlock ?>
        </div>
    </td>
</tr></table>

<?php if (!empty($doc['object_text'])): ?>
<div style="padding:8pt 14pt;background:#e6f1f9;border-left:3pt solid <?= $primaryColor ?>;margin-bottom:12pt;font-size:9pt;">
    <strong style="color:<?= $primaryColor ?>;text-transform:uppercase;font-size:7.5pt;letter-spacing:1pt;">Objet de la mission</strong>
    <div style="margin-top:3pt;"><?= e($doc['object_text']) ?></div>
</div>
<?php endif; ?>

<table class="mc-items">
<thead>
    <tr>
        <th>Désignation</th>
        <?php if ($showQty):  ?><th class="mc-cell-c" style="width:50pt;">Qté</th><?php endif; ?>
        <?php if ($showUnit): ?><th class="mc-cell-r" style="width:80pt;">P.U. HT</th><?php endif; ?>
        <?php if ($showDisc): ?><th class="mc-cell-r" style="width:70pt;">Remise</th><?php endif; ?>
        <?php if ($showTva):  ?><th class="mc-cell-c" style="width:50pt;">TVA</th><?php endif; ?>
        <th class="mc-cell-r" style="width:90pt;">Total HT</th>
    </tr>
</thead>
<tbody>
<?= $itemsRows ?>
</tbody>
</table>

<table class="mc-totals">
<?= $totalsBlock ?>
</table>

<?php if (!$isQuote && !empty($template['payment_terms'])): ?>
<div class="mc-conditions">
    <h3>📋 Conditions de règlement</h3>
    <?= nl2br(e($template['payment_terms'])) ?>
</div>
<?php endif; ?>
<?php if (!empty($template['legal_mentions'])): ?>
<div class="mc-conditions">
    <h3>⚖️ Mentions légales</h3>
    <?= nl2br(e($template['legal_mentions'])) ?>
</div>
<?php endif; ?>

</div>

<div class="mc-footer-block">
    <strong><?= e($cabinet['name'] ?? '') ?></strong>
    <?php if (!empty($cabinet['address'])): ?> · <?= e($cabinet['address']) ?><?php endif; ?>
    <?php if (!empty($cabinet['phone'])): ?> · Tél : <?= e($cabinet['phone']) ?><?php endif; ?>
    <?php if (!empty($cabinet['email'])): ?> · <?= e($cabinet['email']) ?><?php endif; ?>
</div>

</body>
</html>
