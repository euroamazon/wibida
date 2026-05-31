<?php
/**
 * Template "lineart" — Ligne d'art
 * Séparateurs design soignés, finition moderne avec ornements typographiques.
 */
include __DIR__ . '/_common.php';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title><?= e($docTitle) . ' ' . $docRef ?></title>
<style>
@page { margin: 16mm 16mm; }
body { font-family: <?= $fontFamily ?>, sans-serif; font-size: 9pt; color: <?= $textColor ?>; line-height: 1.5; margin: 0; }

.lin-head { text-align: center; margin-bottom: 14pt; padding-bottom: 14pt; border-bottom: 1pt solid <?= $primaryColor ?>; position: relative; }
.lin-head::after { content: ''; display: block; width: 80pt; height: 4pt; background: <?= $secondaryColor ?>; margin: -2pt auto 0; }
.lin-brand { font-size: 18pt; font-weight: 300; color: <?= $primaryColor ?>; letter-spacing: 4pt; text-transform: uppercase; margin-bottom: 4pt; }
.lin-brand-tag { font-size: 7.5pt; letter-spacing: 3pt; color: <?= $secondaryColor ?>; text-transform: uppercase; }

.lin-doctitle-zone { text-align: center; margin: 16pt 0 14pt; }
.lin-doctitle { display: inline-block; font-size: 22pt; font-weight: 300; letter-spacing: 6pt; color: <?= $primaryColor ?>; padding: 6pt 30pt; border-top: 1pt solid <?= $secondaryColor ?>; border-bottom: 1pt solid <?= $secondaryColor ?>; }
.lin-ref { font-size: 11pt; color: <?= $secondaryColor ?>; margin-top: 8pt; letter-spacing: 1pt; font-weight: 600; }
.lin-dates { font-size: 8.5pt; color: #888; margin-top: 4pt; letter-spacing: 0.5pt; }
.lin-dates strong { color: <?= $primaryColor ?>; }

.lin-parties { width: 100%; margin: 18pt 0 14pt; border-collapse: collapse; }
.lin-parties td { width: 50%; vertical-align: top; padding: 10pt 14pt; }
.lin-parties td.from { border-right: 1pt solid <?= $secondaryColor ?>; }
.lin-party-lbl { display: inline-block; font-size: 7.5pt; text-transform: uppercase; letter-spacing: 3pt; color: <?= $secondaryColor ?>; font-weight: 700; margin-bottom: 8pt; padding-bottom: 3pt; border-bottom: 1pt solid <?= $secondaryColor ?>; }

.lin-items { width: 100%; border-collapse: collapse; margin: 14pt 0; }
.lin-items thead th { padding: 10pt 8pt; border-top: 1.5pt solid <?= $primaryColor ?>; border-bottom: 1.5pt solid <?= $primaryColor ?>; font-size: 7.5pt; text-transform: uppercase; letter-spacing: 1.5pt; color: <?= $primaryColor ?>; font-weight: 600; }
.lin-items tbody td { padding: 9pt 8pt; border-bottom: 0.5pt solid #dde6e6; }
.lin-items tbody tr:last-child td { border-bottom: 1.5pt solid <?= $primaryColor ?>; }

.lin-totals { width: 280pt; margin-left: auto; margin-bottom: 18pt; border-collapse: collapse; }
.lin-totals td { padding: 6pt 14pt; }
.lin-totals tr.line td { border-bottom: 0.5pt dashed #ccc; }
.lin-totals .lbl { color: #777; letter-spacing: 0.5pt; }
.lin-totals .amt { text-align: right; font-weight: 600; }
.lin-totals .grand td { padding: 12pt 14pt; border-top: 2pt double <?= $primaryColor ?>; border-bottom: 2pt double <?= $primaryColor ?>; font-size: 12pt; font-weight: 700; color: <?= $primaryColor ?>; }
.lin-totals .grand .amt { color: <?= $secondaryColor ?>; }

.lin-words { text-align: center; margin: 14pt 30pt; padding: 10pt 0; border-top: 1pt solid <?= $secondaryColor ?>; border-bottom: 1pt solid <?= $secondaryColor ?>; font-size: 9pt; font-style: italic; color: <?= $primaryColor ?>; }
.lin-terms { margin: 14pt 0; padding: 14pt 16pt; border: 1pt solid <?= $secondaryColor ?>; font-size: 8.5pt; line-height: 1.6; position: relative; }
.lin-terms-title { position: absolute; top: -7pt; left: 14pt; background: #fff; padding: 0 8pt; font-weight: 700; color: <?= $primaryColor ?>; font-size: 8pt; text-transform: uppercase; letter-spacing: 2pt; }

.lin-signature { width: 100%; margin: 22pt 0 14pt; }
.lin-signature td { width: 50%; padding: 28pt 14pt 6pt; text-align: center; font-size: 8.5pt; color: #888; border-top: 0.5pt solid <?= $secondaryColor ?>; }

.lin-legal { margin-top: 16pt; padding-top: 10pt; border-top: 1pt solid <?= $secondaryColor ?>; text-align: center; font-size: 7.5pt; color: <?= $primaryColor ?>; letter-spacing: 0.5pt; }
.lin-legal::before { content: '◆'; color: <?= $secondaryColor ?>; margin-right: 8pt; }
.lin-legal::after  { content: '◆'; color: <?= $secondaryColor ?>; margin-left: 8pt; }
</style>
</head>
<body>
<?= $watermarkHtml ?>

<div class="lin-head">
    <?php if ($showLogoInHeader && $logoTag): ?><div style="margin-bottom:8pt;"><?= $logoTag ?></div><?php endif; ?>
    <?php if ($showCabinetName): ?><div class="lin-brand"><?= e($cabinet['name'] ?? '') ?></div><?php endif; ?>
    <?php if ($showTagline): ?><div class="lin-brand-tag"><?= e($tagline) ?></div><?php endif; ?>
</div>

<div class="lin-doctitle-zone">
    <div class="lin-doctitle"><?= $docTitle ?></div>
    <div class="lin-ref">N° <?= $docRef ?></div>
    <div class="lin-dates">
        <strong>Émis le :</strong> <?= $docDate ?>
        <?php if ($docDueDate): ?> &nbsp;◆&nbsp; <strong><?= $docDueLabel ?> :</strong> <?= $docDueDate ?><?php endif; ?>
    </div>
</div>

<table class="lin-parties"><tr>
    <td class="from">
        <span class="lin-party-lbl">Émetteur</span><br>
        <?= $cabinetBlock ?>
    </td>
    <td>
        <span class="lin-party-lbl">Destinataire</span><br>
        <?= $clientBlock ?>
    </td>
</tr></table>

<table class="lin-items">
<thead><tr>
    <th style="text-align:left;">Description</th>
    <?php if ($showQty):  ?><th style="width:55pt;text-align:center;">Qté</th><?php endif; ?>
    <?php if ($showUnit): ?><th style="width:75pt;text-align:right;">P.U. HT</th><?php endif; ?>
    <?php if ($showDisc): ?><th style="width:55pt;text-align:right;">Remise</th><?php endif; ?>
    <?php if ($showTva):  ?><th style="width:50pt;text-align:center;">TVA</th><?php endif; ?>
    <th style="width:85pt;text-align:right;">Total HT</th>
</tr></thead>
<tbody><?= $itemsRows ?></tbody>
</table>

<table class="lin-totals">
    <tr class="line"><td class="lbl">Sous-total HT</td><td class="amt"><?= formatMoney($totalHt) ?></td></tr>
    <?php if ($totalRemise > 0): ?><tr class="line"><td class="lbl">Remise</td><td class="amt">− <?= formatMoney($totalRemise) ?></td></tr><?php endif; ?>
    <tr class="line"><td class="lbl">TVA</td><td class="amt"><?= formatMoney($totalTva) ?></td></tr>
    <?php if ($timbre > 0): ?><tr class="line"><td class="lbl">Timbre fiscal</td><td class="amt"><?= formatMoney($timbre) ?></td></tr><?php endif; ?>
    <?php if ($ras > 0): ?><tr class="line"><td class="lbl">Retenue à la source</td><td class="amt">− <?= formatMoney($ras) ?></td></tr><?php endif; ?>
    <tr class="grand"><td>Net à payer</td><td class="amt"><?= formatMoney($net) ?></td></tr>
</table>

<?php if (!empty($template['show_amount_in_words']) && function_exists('numberToWordsFr')): ?>
<div class="lin-words">
    « Arrêté à la somme de <strong><?= e(numberToWordsFr($net)) ?> dirhams</strong> »
</div>
<?php endif; ?>

<?php if ($footerText): ?>
<div class="lin-terms">
    <div class="lin-terms-title"><?= $isQuote ? 'Conditions d\'acceptation' : 'Conditions de paiement' ?></div>
    <?= $footerText ?>
</div>
<?php endif; ?>

<?php if (!empty($template['show_signature_block'])): ?>
<table class="lin-signature"><tr>
    <td>Signature & cachet émetteur</td>
    <td><?= $isQuote ? 'Bon pour accord' : 'Reçu et accepté' ?></td>
</tr></table>
<?php endif; ?>

<?php if ($legalMentions): ?>
<div class="lin-legal"><?= $legalMentions ?></div>
<?php endif; ?>

</body>
</html>
