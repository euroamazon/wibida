<?php
/**
 * Template "modern" — Moderne minimaliste
 * Beaucoup de blanc, accent bleu nuit, typographie aérée.
 */
include __DIR__ . '/_common.php';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title><?= e($docTitle) . ' ' . $docRef ?></title>
<style>
@page { margin: 22mm 18mm; }
body { font-family: <?= $fontFamily ?>, sans-serif; font-size: 9pt; color: <?= $textColor ?>; line-height: 1.5; }
.top { margin-bottom: 30pt; }
.top td { vertical-align: top; }
.brand { font-size: 18pt; font-weight: 300; color: <?= $primaryColor ?>; letter-spacing: 0.5pt; margin: 0; }
.tag { font-size: 8pt; color: #aaa; text-transform: uppercase; letter-spacing: 3pt; margin-top: 4pt; }
.doc-title-block { text-align: right; }
.doc-title-block h1 { font-size: 32pt; font-weight: 100; color: <?= $primaryColor ?>; margin: 0; letter-spacing: 1pt; }
.doc-ref { font-size: 10pt; color: <?= $secondaryColor ?>; margin-top: 4pt; font-weight: 500; }
.dates { margin-top: 8pt; font-size: 8pt; color: #999; }
.dates strong { color: <?= $textColor ?>; font-weight: 600; }
.parties { width: 100%; margin: 25pt 0; padding: 0; border-spacing: 0; }
.parties td { padding: 0 10pt; vertical-align: top; width: 50%; }
.party-label { font-size: 7.5pt; color: <?= $secondaryColor ?>; text-transform: uppercase; letter-spacing: 2pt; font-weight: 600; margin-bottom: 6pt; }
.items { width: 100%; border-collapse: collapse; margin: 20pt 0; }
.items thead th { padding: 10pt 8pt; border-bottom: 2pt solid <?= $primaryColor ?>; font-size: 8pt; text-transform: uppercase; letter-spacing: 1pt; color: <?= $primaryColor ?>; font-weight: 600; }
.items tbody td { padding: 10pt 8pt; border-bottom: 0.5pt solid #eaf0f0; font-weight: 400; }
.totals { width: 260pt; margin-left: auto; margin-top: 20pt; }
.totals td { padding: 5pt 12pt; font-size: 9pt; }
.totals .lbl { color: #888; }
.totals .amt { text-align: right; font-weight: 500; }
.totals .total-row td { padding-top: 12pt; padding-bottom: 12pt; border-top: 2pt solid <?= $primaryColor ?>; font-size: 12pt; color: <?= $primaryColor ?>; font-weight: 600; }
.terms { margin-top: 30pt; padding: 15pt; background: #f4f7f7; border-radius: 4pt; font-size: 8pt; color: #666; line-height: 1.6; }
.legal-bottom { position: fixed; bottom: 10mm; left: 18mm; right: 18mm; text-align: center; font-size: 7pt; color: #aaa; letter-spacing: 0.5pt; }
.signature-grid { margin-top: 25pt; }
.signature-grid td { width: 50%; padding: 30pt 10pt 10pt; border-top: 1pt dashed #ddd; text-align: center; font-size: 8pt; color: #999; vertical-align: top; }
</style>
</head>
<body>
<?= $watermarkHtml ?>

<table class="top" style="width:100%;"><tr>
    <td>
        <?php if ($showLogoInHeader && $logoTag): ?>
            <div style="margin-bottom:8pt;"><?= $logoTag ?></div>
        <?php endif; ?>
        <?php if ($showCabinetName): ?>
            <h1 class="brand"><?= e($cabinet['name'] ?? '') ?></h1>
        <?php endif; ?>
        <?php if ($showTagline): ?>
            <div class="tag"><?= e($tagline) ?></div>
        <?php endif; ?>
    </td>
    <td class="doc-title-block">
        <h1><?= $docTitle ?></h1>
        <div class="doc-ref">№ <?= $docRef ?></div>
        <div class="dates">
            <strong><?= $docDate ?></strong>
            <?php if ($docDueDate): ?> &nbsp;·&nbsp; <?= $docDueLabel ?> : <strong><?= $docDueDate ?></strong><?php endif; ?>
        </div>
    </td>
</tr></table>

<table class="parties"><tr>
    <td>
        <div class="party-label">De</div>
        <?= $cabinetBlock ?>
    </td>
    <td>
        <div class="party-label">Pour</div>
        <?= $clientBlock ?>
    </td>
</tr></table>

<table class="items">
<thead><tr>
    <th style="text-align:left;">Description</th>
    <?php if ($showQty):  ?><th style="text-align:center;width:50pt;">Qté</th><?php endif; ?>
    <?php if ($showUnit): ?><th style="text-align:right;width:75pt;">P.U.</th><?php endif; ?>
    <?php if ($showDisc): ?><th style="text-align:right;width:60pt;">Remise</th><?php endif; ?>
    <?php if ($showTva):  ?><th style="text-align:center;width:50pt;">TVA</th><?php endif; ?>
    <th style="text-align:right;width:80pt;">Total</th>
</tr></thead>
<tbody><?= $itemsRows ?></tbody>
</table>

<table class="totals">
    <tr><td class="lbl">Sous-total HT</td><td class="amt"><?= formatMoney($totalHt) ?></td></tr>
    <?php if ($totalRemise > 0): ?><tr><td class="lbl">Remise</td><td class="amt">− <?= formatMoney($totalRemise) ?></td></tr><?php endif; ?>
    <tr><td class="lbl">TVA</td><td class="amt"><?= formatMoney($totalTva) ?></td></tr>
    <?php if ($timbre > 0): ?><tr><td class="lbl">Timbre fiscal</td><td class="amt"><?= formatMoney($timbre) ?></td></tr><?php endif; ?>
    <?php if ($ras > 0): ?><tr><td class="lbl">Retenue à la source</td><td class="amt">− <?= formatMoney($ras) ?></td></tr><?php endif; ?>
    <tr class="total-row"><td>Total</td><td class="amt"><?= formatMoney($net) ?></td></tr>
</table>

<?php if (!empty($template['show_amount_in_words']) && function_exists('numberToWordsFr')): ?>
<div style="margin-top:8pt;font-size:8pt;color:#888;font-style:italic;text-align:right;">
    <?= e(numberToWordsFr($net)) ?> dirhams
</div>
<?php endif; ?>

<?php if ($footerText): ?>
<div class="terms"><?= $footerText ?></div>
<?php endif; ?>

<?php if (!empty($template['show_signature_block'])): ?>
<table class="signature-grid" style="width:100%;"><tr>
    <td>Signature émetteur</td>
    <td><?= $isQuote ? 'Bon pour accord' : 'Reçu et accepté' ?></td>
</tr></table>
<?php endif; ?>

<?php if ($legalMentions): ?>
<div class="legal-bottom"><?= $legalMentions ?></div>
<?php endif; ?>

</body>
</html>
