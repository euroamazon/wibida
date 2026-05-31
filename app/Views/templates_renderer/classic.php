<?php
/**
 * Template "classic" — Classique sobre
 * Design noir et blanc, lignes fines, élégance traditionnelle.
 */
include __DIR__ . '/_common.php';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title><?= e($docTitle) . ' ' . $docRef ?></title>
<style>
@page { margin: 18mm 15mm; }
* { box-sizing: border-box; }
body { font-family: <?= $fontFamily ?>, sans-serif; font-size: 9pt; color: <?= $textColor ?>; line-height: 1.4; margin: 0; }
.doc-header { border-bottom: 2pt solid <?= $primaryColor ?>; padding-bottom: 10pt; margin-bottom: 18pt; }
.doc-header table { width: 100%; }
.doc-title { font-size: 24pt; font-weight: bold; letter-spacing: 4pt; color: <?= $primaryColor ?>; margin: 0; }
.doc-ref { font-size: 11pt; color: #666; margin-top: 2pt; }
.doc-meta { font-size: 9pt; text-align: right; }
.doc-meta strong { color: <?= $primaryColor ?>; }
.parties { width: 100%; margin-bottom: 16pt; }
.parties td { width: 50%; vertical-align: top; padding: 8pt 10pt; }
.parties .lbl { font-size: 8pt; text-transform: uppercase; letter-spacing: 1.5pt; color: #888; margin-bottom: 4pt; border-bottom: 1pt solid #ddd; padding-bottom: 3pt; }
.items-tbl { width: 100%; border-collapse: collapse; margin-bottom: 14pt; }
.items-tbl thead th { background: <?= $primaryColor ?>; color: #fff; padding: 8pt; text-align: left; font-size: 8pt; text-transform: uppercase; letter-spacing: 0.5pt; font-weight: 600; }
.items-tbl tbody tr:nth-child(even) td { background: #f4f7f7; }
.totals-tbl { width: 280pt; margin-left: auto; margin-bottom: 18pt; }
.totals-tbl td { padding: 6pt 10pt; }
.totals-tbl .lbl { color: #666; }
.totals-tbl .amt { text-align: right; font-weight: 600; }
.totals-tbl .total-final td { background: <?= $primaryColor ?>; color: #fff; font-size: 11pt; font-weight: bold; padding: 10pt; }
.legal { border-top: 1pt solid #ddd; padding-top: 8pt; margin-top: 14pt; font-size: 7.5pt; color: #666; text-align: center; }
.footer-text { margin-top: 14pt; padding: 10pt; background: #eaf0f0; border-left: 3pt solid <?= $secondaryColor ?>; font-size: 8.5pt; }
.signature { margin-top: 30pt; }
.signature td { width: 50%; text-align: center; padding: 10pt; border-top: 1pt solid #ccc; font-size: 8.5pt; color: #888; }
</style>
</head>
<body>
<?= $watermarkHtml ?>

<div class="doc-header">
<table><tr>
    <td>
        <?php if ($logoTag): ?><div style="margin-bottom:8pt;"><?= $logoTag ?></div><?php endif; ?>
        <h1 class="doc-title"><?= $docTitle ?></h1>
        <div class="doc-ref">N° <?= $docRef ?></div>
    </td>
    <td class="doc-meta">
        <strong>Date :</strong> <?= $docDate ?><br>
        <?php if ($docDueDate): ?><strong><?= $docDueLabel ?> :</strong> <?= $docDueDate ?><?php endif; ?>
    </td>
</tr></table>
</div>

<table class="parties"><tr>
    <td>
        <div class="lbl">Émetteur</div>
        <?= $cabinetBlock ?>
    </td>
    <td>
        <div class="lbl">Destinataire</div>
        <?= $clientBlock ?>
    </td>
</tr></table>

<table class="items-tbl">
<thead><tr>
    <th>Description</th>
    <?php if ($showQty):  ?><th style="width:50pt;text-align:center;">Qté</th><?php endif; ?>
    <?php if ($showUnit): ?><th style="width:70pt;text-align:right;">P.U. HT</th><?php endif; ?>
    <?php if ($showDisc): ?><th style="width:60pt;text-align:right;">Remise</th><?php endif; ?>
    <?php if ($showTva):  ?><th style="width:50pt;text-align:center;">TVA</th><?php endif; ?>
    <th style="width:80pt;text-align:right;">Total HT</th>
</tr></thead>
<tbody><?= $itemsRows ?></tbody>
</table>

<table class="totals-tbl">
    <tr><td class="lbl">Total HT</td><td class="amt"><?= formatMoney($totalHt) ?></td></tr>
    <?php if ($totalRemise > 0): ?><tr><td class="lbl">Remise totale</td><td class="amt">- <?= formatMoney($totalRemise) ?></td></tr><?php endif; ?>
    <tr><td class="lbl">TVA</td><td class="amt"><?= formatMoney($totalTva) ?></td></tr>
    <?php if ($timbre > 0): ?><tr><td class="lbl">Timbre fiscal</td><td class="amt"><?= formatMoney($timbre) ?></td></tr><?php endif; ?>
    <?php if ($ras > 0): ?><tr><td class="lbl">RAS</td><td class="amt">- <?= formatMoney($ras) ?></td></tr><?php endif; ?>
    <tr class="total-final"><td>NET À PAYER</td><td style="text-align:right;"><?= formatMoney($net) ?></td></tr>
</table>

<?php if (!empty($template['show_amount_in_words']) && function_exists('numberToWordsFr')): ?>
<div style="margin-top:10pt;font-size:8.5pt;font-style:italic;">
    Arrêté à la somme de : <strong><?= e(numberToWordsFr($net)) ?> dirhams</strong>
</div>
<?php endif; ?>

<?php if ($footerText): ?>
<div class="footer-text"><?= $footerText ?></div>
<?php endif; ?>

<?php if (!empty($template['show_signature_block'])): ?>
<table class="signature" style="width:100%;"><tr>
    <td>Signature & cachet émetteur</td>
    <td><?= $isQuote ? 'Bon pour accord (signature client)' : 'Reçu et accepté' ?></td>
</tr></table>
<?php endif; ?>

<?php if ($legalMentions): ?>
<div class="legal"><?= $legalMentions ?></div>
<?php endif; ?>

</body>
</html>
