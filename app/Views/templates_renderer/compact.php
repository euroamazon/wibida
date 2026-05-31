<?php
/**
 * Template "compact" — Compact dense
 * Maximum d'informations en peu de place, économe en pages.
 * Idéal pour factures multi-lignes (>20 items).
 */
include __DIR__ . '/_common.php';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title><?= e($docTitle) . ' ' . $docRef ?></title>
<style>
@page { margin: 12mm 12mm; }
body { font-family: <?= $fontFamily ?>, sans-serif; font-size: 8pt; color: <?= $textColor ?>; line-height: 1.3; margin: 0; }
.cmp-head { border-bottom: 1.5pt solid <?= $primaryColor ?>; padding-bottom: 6pt; margin-bottom: 8pt; }
.cmp-head table { width: 100%; }
.cmp-head td { vertical-align: top; }
.cmp-doctitle { font-size: 14pt; font-weight: bold; color: <?= $primaryColor ?>; margin: 0; letter-spacing: 1.5pt; }
.cmp-ref { font-size: 10pt; color: <?= $secondaryColor ?>; margin-top: 1pt; font-weight: 600; }
.cmp-meta { font-size: 7.5pt; text-align: right; color: #666; }
.cmp-meta strong { color: <?= $primaryColor ?>; }

.cmp-parties { width: 100%; margin: 6pt 0 8pt; border-collapse: collapse; }
.cmp-parties td { vertical-align: top; padding: 6pt 8pt; font-size: 7.5pt; line-height: 1.35; width: 50%; }
.cmp-parties td.from { background: #f4f7f7; border-left: 2pt solid <?= $primaryColor ?>; }
.cmp-parties td.to   { background: #f4f7f7; border-left: 2pt solid <?= $secondaryColor ?>; }
.cmp-party-lbl { font-size: 6.5pt; text-transform: uppercase; letter-spacing: 1.5pt; color: #888; font-weight: 700; margin-bottom: 3pt; }

.cmp-items { width: 100%; border-collapse: collapse; margin-bottom: 8pt; font-size: 7.5pt; }
.cmp-items thead th { background: <?= $primaryColor ?>; color: #fff; padding: 5pt 6pt; font-size: 7pt; text-transform: uppercase; letter-spacing: 0.5pt; font-weight: 600; }
.cmp-items tbody td { padding: 4pt 6pt; border-bottom: 0.5pt solid #dde6e6; }
.cmp-items tbody tr:nth-child(even) td { background: #f4f7f7; }

.cmp-totals-row { width: 100%; margin: 8pt 0; border-collapse: collapse; }
.cmp-totals-row td { vertical-align: top; }
.cmp-totals-row td.left { padding: 6pt 10pt; background: #f4f7f7; border-left: 2pt solid <?= $secondaryColor ?>; font-size: 7pt; }
.cmp-totals-row td.left strong { color: <?= $primaryColor ?>; font-size: 7.5pt; }
.cmp-totals-tbl { width: 220pt; margin-left: auto; border-collapse: collapse; }
.cmp-totals-tbl td { padding: 3pt 8pt; font-size: 8pt; }
.cmp-totals-tbl tr.line td { border-bottom: 1pt dotted #ccc; }
.cmp-totals-tbl .lbl { color: #666; }
.cmp-totals-tbl .amt { text-align: right; font-weight: 600; }
.cmp-totals-tbl .grand td { background: <?= $primaryColor ?>; color: #fff; padding: 6pt 10pt; font-size: 9pt; font-weight: bold; }
.cmp-totals-tbl .grand .amt { color: <?= $secondaryColor ?>; font-size: 10pt; }

.cmp-footer { margin-top: 6pt; padding: 6pt 8pt; background: #eaf0f0; border-radius: 3pt; font-size: 7pt; line-height: 1.5; color: #555; }
.cmp-legal { margin-top: 4pt; padding-top: 4pt; border-top: 0.5pt solid #ccc; font-size: 6.5pt; color: #888; text-align: center; letter-spacing: 0.4pt; }
.cmp-signature { width: 100%; margin-top: 14pt; }
.cmp-signature td { width: 50%; padding: 18pt 8pt 4pt; text-align: center; border-top: 0.5pt dashed #ccc; font-size: 7pt; color: #888; }
</style>
</head>
<body>
<?= $watermarkHtml ?>

<div class="cmp-head">
<table><tr>
    <td>
        <?php if ($logoTag): ?>
            <div style="margin-bottom:3pt;"><?= $logoTag ?></div>
        <?php endif; ?>
        <div style="font-size:9pt;font-weight:600;color:<?= $primaryColor ?>;"><?= e($cabinet['name'] ?? '') ?></div>
    </td>
    <td style="text-align:right;">
        <h1 class="cmp-doctitle"><?= $docTitle ?></h1>
        <div class="cmp-ref">N° <?= $docRef ?></div>
        <div class="cmp-meta">
            <strong>Émis :</strong> <?= $docDate ?>
            <?php if ($docDueDate): ?> · <strong><?= $docDueLabel ?> :</strong> <?= $docDueDate ?><?php endif; ?>
        </div>
    </td>
</tr></table>
</div>

<table class="cmp-parties"><tr>
    <td class="from">
        <div class="cmp-party-lbl">Émetteur</div>
        <?= $cabinetBlock ?>
    </td>
    <td class="to">
        <div class="cmp-party-lbl">Destinataire</div>
        <?= $clientBlock ?>
    </td>
</tr></table>

<table class="cmp-items">
<thead><tr>
    <th style="text-align:left;">Description</th>
    <?php if ($showQty):  ?><th style="width:38pt;text-align:center;">Qté</th><?php endif; ?>
    <?php if ($showUnit): ?><th style="width:60pt;text-align:right;">P.U.</th><?php endif; ?>
    <?php if ($showDisc): ?><th style="width:50pt;text-align:right;">Rem.</th><?php endif; ?>
    <?php if ($showTva):  ?><th style="width:38pt;text-align:center;">TVA</th><?php endif; ?>
    <th style="width:70pt;text-align:right;">Total</th>
</tr></thead>
<tbody><?= $itemsRows ?></tbody>
</table>

<table class="cmp-totals-row"><tr>
    <td class="left" style="width:60%;">
        <?php if (!empty($template['show_amount_in_words']) && function_exists('numberToWordsFr')): ?>
        <strong>Arrêté à :</strong> <?= e(numberToWordsFr($net)) ?> dirhams
        <?php endif; ?>
        <?php if ($footerText): ?>
        <div style="margin-top:4pt;"><?= $footerText ?></div>
        <?php endif; ?>
    </td>
    <td style="width:40%;">
        <table class="cmp-totals-tbl">
            <tr class="line"><td class="lbl">HT</td><td class="amt"><?= formatMoney($totalHt) ?></td></tr>
            <?php if ($totalRemise > 0): ?><tr class="line"><td class="lbl">Remise</td><td class="amt">− <?= formatMoney($totalRemise) ?></td></tr><?php endif; ?>
            <tr class="line"><td class="lbl">TVA</td><td class="amt"><?= formatMoney($totalTva) ?></td></tr>
            <?php if ($timbre > 0): ?><tr class="line"><td class="lbl">Timbre</td><td class="amt"><?= formatMoney($timbre) ?></td></tr><?php endif; ?>
            <?php if ($ras > 0): ?><tr class="line"><td class="lbl">RAS</td><td class="amt">− <?= formatMoney($ras) ?></td></tr><?php endif; ?>
            <tr class="grand"><td>NET À PAYER</td><td class="amt"><?= formatMoney($net) ?></td></tr>
        </table>
    </td>
</tr></table>

<?php if (!empty($template['show_signature_block'])): ?>
<table class="cmp-signature"><tr>
    <td>Signature & cachet émetteur</td>
    <td><?= $isQuote ? 'Bon pour accord' : 'Reçu et accepté' ?></td>
</tr></table>
<?php endif; ?>

<?php if ($legalMentions): ?>
<div class="cmp-legal"><?= $legalMentions ?></div>
<?php endif; ?>

</body>
</html>
