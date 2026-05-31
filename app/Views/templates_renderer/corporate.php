<?php
/**
 * Template "corporate" — Corporate bleu
 * Header coloré bleu, ton sérieux, idéal grandes entreprises.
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
body { font-family: <?= $fontFamily ?>, sans-serif; font-size: 9pt; color: <?= $textColor ?>; line-height: 1.45; margin: 0; }
.cor-banner { background: <?= $primaryColor ?>; color: #fff; padding: 16mm 18mm 8mm; }
.cor-banner table { width: 100%; }
.cor-banner td { vertical-align: middle; }
.cor-brand { font-size: 18pt; font-weight: 600; letter-spacing: 0.5pt; }
.cor-brand-tag { font-size: 8pt; text-transform: uppercase; letter-spacing: 2.5pt; opacity: .75; margin-top: 4pt; }
.cor-doctitle { text-align: right; }
.cor-doctitle .lbl { font-size: 8pt; text-transform: uppercase; letter-spacing: 3pt; opacity: .8; }
.cor-doctitle .ref { font-size: 22pt; font-weight: 700; color: <?= $secondaryColor ?>; margin-top: 3pt; }

.cor-meta-strip { background: rgba(0,0,0,0.15); color: #fff; padding: 6pt 18mm; font-size: 8.5pt; }
.cor-meta-strip table { width: 100%; }
.cor-meta-strip td { padding: 2pt 8pt 2pt 0; }
.cor-meta-strip strong { color: <?= $secondaryColor ?>; text-transform: uppercase; font-size: 7.5pt; letter-spacing: 1pt; }

.cor-body { padding: 12mm 18mm; }
.cor-parties { width: 100%; margin-bottom: 16pt; border-collapse: separate; border-spacing: 12pt 0; }
.cor-parties td { width: 50%; vertical-align: top; padding: 12pt; background: #f4f7f7; border-top: 3pt solid <?= $primaryColor ?>; }
.cor-parties td.to { border-top-color: <?= $secondaryColor ?>; }
.cor-party-lbl { font-size: 7.5pt; text-transform: uppercase; letter-spacing: 2pt; color: <?= $primaryColor ?>; font-weight: 700; margin-bottom: 6pt; padding-bottom: 4pt; border-bottom: 1pt solid #dde6e6; }
.cor-parties td.to .cor-party-lbl { color: <?= $secondaryColor ?>; }

.cor-items { width: 100%; border-collapse: collapse; margin: 14pt 0; }
.cor-items thead th { background: <?= $primaryColor ?>; color: #fff; padding: 10pt 8pt; font-size: 8.5pt; text-transform: uppercase; letter-spacing: 1pt; font-weight: 600; border-right: 1pt solid rgba(255,255,255,.2); }
.cor-items thead th:last-child { border-right: 0; }
.cor-items tbody td { border-bottom: 1pt solid #eaf0f0; }
.cor-items tbody tr:nth-child(even) td { background: #f4f7f7; }

.cor-totals { width: 290pt; margin-left: auto; margin-bottom: 18pt; border-collapse: collapse; }
.cor-totals td { padding: 7pt 12pt; }
.cor-totals tr.line td { border-bottom: 1pt solid #eaf0f0; }
.cor-totals .lbl { color: #7e9094; }
.cor-totals .amt { text-align: right; font-weight: 600; }
.cor-totals .grand td { background: <?= $primaryColor ?>; color: #fff; padding: 14pt; font-size: 12pt; font-weight: bold; }
.cor-totals .grand .amt { color: <?= $secondaryColor ?>; font-size: 14pt; }

.cor-words { background: #f4f7f7; padding: 10pt 14pt; border-left: 4pt solid <?= $secondaryColor ?>; margin: 14pt 0; font-size: 9pt; }
.cor-terms { margin-top: 18pt; padding: 12pt 14pt; border: 1pt solid #dde6e6; border-radius: 4pt; font-size: 8.5pt; line-height: 1.6; background: #f4f7f7; }
.cor-terms-title { font-weight: 700; color: <?= $primaryColor ?>; font-size: 9pt; text-transform: uppercase; letter-spacing: 1.5pt; margin-bottom: 6pt; }

.cor-footer { background: <?= $primaryColor ?>; color: #fff; padding: 10pt 18mm; font-size: 7.5pt; text-align: center; letter-spacing: 0.4pt; }
.cor-signature { margin: 25pt 0 14pt; width: 100%; }
.cor-signature td { width: 50%; padding: 28pt 12pt 8pt; text-align: center; border-top: 1pt solid <?= $primaryColor ?>; font-size: 8.5pt; color: #7e9094; }
</style>
</head>
<body>
<?= $watermarkHtml ?>

<div class="cor-banner">
<table><tr>
    <td>
        <?php if ($showLogoInHeader && $logoTag): ?>
            <div style="background:#fff;padding:8pt;display:inline-block;border-radius:3pt;margin-bottom:6pt;"><?= $logoTag ?></div>
        <?php endif; ?>
        <?php if ($showCabinetName): ?><div class="cor-brand"><?= e($cabinet['name'] ?? '') ?></div><?php endif; ?>
        <?php if ($showTagline): ?><div class="cor-brand-tag"><?= e($tagline) ?></div><?php endif; ?>
    </td>
    <td class="cor-doctitle">
        <div class="lbl"><?= $docTitle ?></div>
        <div class="ref"><?= $docRef ?></div>
    </td>
</tr></table>
</div>

<div class="cor-meta-strip">
<table><tr>
    <td><strong>Date d'émission</strong><br><?= $docDate ?></td>
    <?php if ($docDueDate): ?><td><strong><?= $docDueLabel ?></strong><br><?= $docDueDate ?></td><?php endif; ?>
    <?php if (!empty($cabinet['ice'])): ?><td><strong>ICE émetteur</strong><br><?= e($cabinet['ice']) ?></td><?php endif; ?>
    <?php if (!empty($client['ice'])): ?><td><strong>ICE client</strong><br><?= e($client['ice']) ?></td><?php endif; ?>
</tr></table>
</div>

<div class="cor-body">
<table class="cor-parties"><tr>
    <td class="from">
        <div class="cor-party-lbl">Émetteur</div>
        <?= $cabinetBlock ?>
    </td>
    <td class="to">
        <div class="cor-party-lbl">Destinataire</div>
        <?= $clientBlock ?>
    </td>
</tr></table>

<table class="cor-items">
<thead><tr>
    <th style="text-align:left;">Description</th>
    <?php if ($showQty):  ?><th style="width:50pt;text-align:center;">Qté</th><?php endif; ?>
    <?php if ($showUnit): ?><th style="width:75pt;text-align:right;">P.U. HT</th><?php endif; ?>
    <?php if ($showDisc): ?><th style="width:60pt;text-align:right;">Remise</th><?php endif; ?>
    <?php if ($showTva):  ?><th style="width:50pt;text-align:center;">TVA</th><?php endif; ?>
    <th style="width:85pt;text-align:right;">Total HT</th>
</tr></thead>
<tbody><?= $itemsRows ?></tbody>
</table>

<table class="cor-totals">
    <tr class="line"><td class="lbl">Sous-total HT</td><td class="amt"><?= formatMoney($totalHt) ?></td></tr>
    <?php if ($totalRemise > 0): ?><tr class="line"><td class="lbl">Remise totale</td><td class="amt">− <?= formatMoney($totalRemise) ?></td></tr><?php endif; ?>
    <tr class="line"><td class="lbl">TVA</td><td class="amt"><?= formatMoney($totalTva) ?></td></tr>
    <?php if ($timbre > 0): ?><tr class="line"><td class="lbl">Timbre fiscal</td><td class="amt"><?= formatMoney($timbre) ?></td></tr><?php endif; ?>
    <?php if ($ras > 0): ?><tr class="line"><td class="lbl">Retenue à la source</td><td class="amt">− <?= formatMoney($ras) ?></td></tr><?php endif; ?>
    <tr class="grand"><td>NET À PAYER</td><td class="amt"><?= formatMoney($net) ?></td></tr>
</table>

<?php if (!empty($template['show_amount_in_words']) && function_exists('numberToWordsFr')): ?>
<div class="cor-words">
    <strong>Arrêté à la somme de :</strong> <?= e(numberToWordsFr($net)) ?> dirhams
</div>
<?php endif; ?>

<?php if ($footerText): ?>
<div class="cor-terms">
    <div class="cor-terms-title"><?= $isQuote ? 'Conditions d\'acceptation' : 'Conditions de paiement' ?></div>
    <?= $footerText ?>
</div>
<?php endif; ?>

<?php if (!empty($template['show_signature_block'])): ?>
<table class="cor-signature"><tr>
    <td>Signature & cachet émetteur</td>
    <td><?= $isQuote ? 'Bon pour accord (signature client)' : 'Reçu et accepté' ?></td>
</tr></table>
<?php endif; ?>

</div>

<?php if ($legalMentions): ?>
<div class="cor-footer"><?= $legalMentions ?></div>
<?php endif; ?>

</body>
</html>
