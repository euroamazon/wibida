<?php
/**
 * Template "expert_solo_simple" — 🧍 Expert-Comptable Solo Simple
 *
 * Pour expert-comptable solo / auto-entrepreneur :
 *   - Design minimaliste, ultra-épuré
 *   - 1 page optimisée
 *   - Mise en page sobre, peu de couleurs
 *   - NOTE D'HONORAIRES par défaut
 */
include __DIR__ . '/_common.php';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title><?= e($docTitle) . ' ' . $docRef ?></title>
<style>
@page { margin: 14mm 16mm; }
body { font-family: <?= $fontFamily ?>, sans-serif; font-size: 9.5pt; color: <?= $textColor ?>; line-height: 1.5; }

/* Header très épuré */
.solo-head { padding-bottom: 12pt; border-bottom: 1pt solid <?= $primaryColor ?>; margin-bottom: 18pt; }
.solo-head table { width: 100%; }
.solo-head td { vertical-align: top; }
.solo-brand { font-size: 16pt; font-weight: 400; color: <?= $primaryColor ?>; letter-spacing: 1pt; }
.solo-tag { font-size: 8pt; color: #888; margin-top: 4pt; }
.solo-doctitle { font-size: 11pt; font-weight: 600; color: <?= $primaryColor ?>; letter-spacing: 2pt; text-transform: uppercase; text-align: right; }
.solo-docref { font-size: 9pt; color: #555; text-align: right; margin-top: 4pt; }

/* Mentions légales discrètes */
.solo-mentions { font-size: 7.5pt; color: #888; margin-bottom: 14pt; padding: 4pt 0; border-bottom: 0.3pt solid #dde6e6; }
.solo-mentions strong { color: #555; }

/* Parties simples */
.solo-parties { width: 100%; margin-bottom: 16pt; }
.solo-parties td { vertical-align: top; padding: 0 12pt 0 0; }
.solo-parties td:last-child { padding-right: 0; }
.solo-party-label { font-size: 7pt; color: #888; text-transform: uppercase; letter-spacing: 2pt; margin-bottom: 4pt; }
.solo-party p { margin: 1pt 0; line-height: 1.4; font-size: 9pt; }
.solo-party strong { color: <?= $primaryColor ?>; }

/* Tableau simple */
.solo-items { width: 100%; border-collapse: collapse; margin-bottom: 8pt; }
.solo-items thead th { padding: 6pt 8pt; text-align: left; font-size: 8pt; text-transform: uppercase; letter-spacing: 1pt; color: <?= $primaryColor ?>; border-bottom: 1pt solid <?= $primaryColor ?>; font-weight: 600; }
.solo-items tbody td { padding: 8pt; border-bottom: 0.3pt solid #dde6e6; vertical-align: top; font-size: 9pt; }
.solo-cell-r { text-align: right; }
.solo-cell-c { text-align: center; }

/* Totaux */
.solo-totals { width: 45%; margin-left: auto; margin-top: 10pt; border-collapse: collapse; }
.solo-totals td { padding: 3pt 0; font-size: 9pt; }
.solo-totals td:first-child { color: #888; }
.solo-totals td:last-child { text-align: right; }
.solo-totals .solo-total-final td { font-size: 11pt; font-weight: 700; color: <?= $primaryColor ?>; padding-top: 8pt; border-top: 1pt solid <?= $primaryColor ?>; }

/* Conditions */
.solo-conditions { margin-top: 18pt; padding-top: 10pt; border-top: 0.3pt solid #dde6e6; font-size: 8pt; color: #888; }

/* Footer minimaliste */
.solo-footer { position: fixed; bottom: 5mm; left: 16mm; right: 16mm; font-size: 7pt; color: #aaa; text-align: center; }
</style>
</head>
<body>

<?= $watermarkHtml ?>

<div class="solo-head">
<table><tr>
    <td style="width:60%;">
        <?php if ($showLogoInHeader && $logoTag): ?>
            <div style="margin-bottom:6pt;"><?= $logoTag ?></div>
        <?php endif; ?>
        <?php if ($showCabinetName): ?>
            <div class="solo-brand"><?= e($cabinet['name'] ?? '') ?></div>
        <?php endif; ?>
        <?php if ($showTagline): ?>
            <div class="solo-tag"><?= e($tagline) ?></div>
        <?php endif; ?>
    </td>
    <td style="width:40%;">
        <div class="solo-doctitle"><?= e($docTitle) ?></div>
        <div class="solo-docref">N° <?= e($docRef) ?> · <?= e($docDate) ?></div>
    </td>
</tr></table>
</div>

<?php
$cabInfo = [];
if (!empty($cabinet['ice']))     $cabInfo[] = '<strong>ICE</strong> ' . e($cabinet['ice']);
if (!empty($cabinet['if']))      $cabInfo[] = '<strong>IF</strong> ' . e($cabinet['if']);
if (!empty($cabinet['rc']))      $cabInfo[] = '<strong>RC</strong> ' . e($cabinet['rc']);
?>
<?php if (!empty($cabInfo)): ?>
<div class="solo-mentions">
    <?= implode(' &nbsp;·&nbsp; ', $cabInfo) ?>
</div>
<?php endif; ?>

<table class="solo-parties"><tr>
    <td style="width:50%;">
        <div class="solo-party-label">Émetteur</div>
        <div class="solo-party"><?= $cabinetBlock ?></div>
    </td>
    <td style="width:50%;">
        <div class="solo-party-label">Destinataire</div>
        <div class="solo-party"><?= $clientBlock ?></div>
    </td>
</tr></table>

<?php if (!empty($doc['object_text'])): ?>
<div style="margin-bottom:12pt;font-size:9pt;color:#555;font-style:italic;">
    <strong style="color:<?= $primaryColor ?>;font-style:normal;">Objet :</strong> <?= e($doc['object_text']) ?>
</div>
<?php endif; ?>

<table class="solo-items">
<thead>
    <tr>
        <th>Désignation</th>
        <?php if ($showQty):  ?><th class="solo-cell-c" style="width:40pt;">Qté</th><?php endif; ?>
        <?php if ($showUnit): ?><th class="solo-cell-r" style="width:70pt;">P.U.</th><?php endif; ?>
        <?php if ($showTva):  ?><th class="solo-cell-c" style="width:40pt;">TVA</th><?php endif; ?>
        <th class="solo-cell-r" style="width:80pt;">Total HT</th>
    </tr>
</thead>
<tbody>
<?= $itemsRows ?>
</tbody>
</table>

<table class="solo-totals">
<?= $totalsBlock ?>
</table>

<?php if (!$isQuote && !empty($template['payment_terms'])): ?>
<div class="solo-conditions"><?= nl2br(e($template['payment_terms'])) ?></div>
<?php endif; ?>
<?php if ($isQuote && !empty($template['quote_terms'])): ?>
<div class="solo-conditions"><?= nl2br(e($template['quote_terms'])) ?></div>
<?php endif; ?>

<div class="solo-footer">
    <?php if (!empty($cabinet['address'])): ?><?= e($cabinet['address']) ?><?php endif; ?>
    <?php if (!empty($cabinet['phone'])): ?> · <?= e($cabinet['phone']) ?><?php endif; ?>
    <?php if (!empty($cabinet['email'])): ?> · <?= e($cabinet['email']) ?><?php endif; ?>
</div>

</body>
</html>
