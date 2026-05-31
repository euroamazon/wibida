<?php
/**
 * Template "official" — Document officiel
 * Cadre noir, mentions légales mises en avant, ton institutionnel.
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
body { font-family: <?= $fontFamily ?>, sans-serif; font-size: 9pt; color: <?= $textColor ?>; line-height: 1.4; margin: 0; }

/* Cadre extérieur autour du document complet */
.off-frame { border: 2pt solid <?= $primaryColor ?>; padding: 8pt; }
.off-frame-inner { border: 0.5pt solid <?= $primaryColor ?>; padding: 12pt 14pt; }

.off-head { text-align: center; padding-bottom: 10pt; border-bottom: 1.5pt solid <?= $primaryColor ?>; margin-bottom: 12pt; }
.off-brand { font-size: 16pt; font-weight: 700; color: <?= $primaryColor ?>; letter-spacing: 1.5pt; text-transform: uppercase; }
.off-brand-tag { font-size: 8pt; color: #555; letter-spacing: 1pt; margin-top: 3pt; }

.off-doctitle-row { background: <?= $primaryColor ?>; color: #fff; padding: 8pt 12pt; margin: 10pt 0 12pt; }
.off-doctitle-row table { width: 100%; }
.off-doctitle-row .ttl { font-size: 14pt; font-weight: 700; letter-spacing: 4pt; }
.off-doctitle-row .ref-side { text-align: right; font-size: 9pt; }
.off-doctitle-row .ref-side strong { color: <?= $secondaryColor ?>; }

.off-meta-frame { border: 0.5pt solid <?= $primaryColor ?>; padding: 6pt 10pt; margin-bottom: 10pt; font-size: 8.5pt; }
.off-meta-frame table { width: 100%; }
.off-meta-frame td { padding: 1pt 6pt 1pt 0; }
.off-meta-frame strong { color: <?= $primaryColor ?>; text-transform: uppercase; font-size: 7.5pt; letter-spacing: 0.5pt; }

.off-parties { width: 100%; margin: 12pt 0; border-collapse: collapse; }
.off-parties td { width: 50%; vertical-align: top; padding: 8pt 12pt; border: 0.5pt solid <?= $primaryColor ?>; }
.off-party-lbl { background: <?= $primaryColor ?>; color: #fff; padding: 3pt 8pt; font-size: 7.5pt; text-transform: uppercase; letter-spacing: 1.5pt; font-weight: 700; display: inline-block; margin: -8pt -12pt 6pt; width: calc(100% + 24pt); box-sizing: border-box; }

.off-items { width: 100%; border-collapse: collapse; margin: 12pt 0; border: 0.5pt solid <?= $primaryColor ?>; }
.off-items thead th { background: <?= $primaryColor ?>; color: #fff; padding: 7pt 8pt; font-size: 8pt; text-transform: uppercase; letter-spacing: 0.5pt; font-weight: 600; border-right: 1pt solid #fff; }
.off-items thead th:last-child { border-right: 0; }
.off-items tbody td { border-bottom: 0.5pt solid #ccc; border-right: 0.5pt solid #dde6e6; }
.off-items tbody td:last-child { border-right: 0; }

.off-totals { width: 280pt; margin-left: auto; margin-bottom: 12pt; border-collapse: collapse; border: 0.5pt solid <?= $primaryColor ?>; }
.off-totals td { padding: 5pt 12pt; border-bottom: 0.5pt solid #ccc; }
.off-totals tr:last-child td { border-bottom: 0; }
.off-totals .lbl { color: #444; }
.off-totals .amt { text-align: right; font-weight: 600; }
.off-totals .grand td { background: <?= $primaryColor ?>; color: #fff; padding: 10pt 12pt; font-size: 11pt; font-weight: 700; }
.off-totals .grand .amt { color: <?= $secondaryColor ?>; }

.off-words { padding: 8pt 12pt; border: 0.5pt solid <?= $primaryColor ?>; background: #f4f7f7; margin: 12pt 0; font-size: 9pt; text-align: center; }
.off-words strong { color: <?= $primaryColor ?>; }

/* Mentions légales bien visibles */
.off-legal-frame { border: 1pt solid <?= $primaryColor ?>; padding: 10pt 12pt; margin: 14pt 0; background: #f4f7f7; }
.off-legal-frame .ttl { font-size: 8pt; text-transform: uppercase; letter-spacing: 2pt; font-weight: 700; color: <?= $primaryColor ?>; margin-bottom: 5pt; padding-bottom: 4pt; border-bottom: 0.5pt solid <?= $primaryColor ?>; text-align: center; }
.off-legal-frame .body { font-size: 8.5pt; line-height: 1.55; text-align: center; color: #333; }

.off-terms { margin-top: 12pt; padding: 10pt 14pt; border-top: 1pt solid <?= $primaryColor ?>; border-bottom: 1pt solid <?= $primaryColor ?>; font-size: 8.5pt; line-height: 1.55; }
.off-terms-title { font-weight: 700; color: <?= $primaryColor ?>; font-size: 8.5pt; text-transform: uppercase; letter-spacing: 1.5pt; margin-bottom: 4pt; }

.off-signature { width: 100%; margin: 18pt 0 6pt; border-collapse: collapse; }
.off-signature td { width: 50%; padding: 26pt 14pt 6pt; text-align: center; border: 0.5pt solid <?= $primaryColor ?>; font-size: 8.5pt; color: #555; vertical-align: bottom; }
</style>
</head>
<body>
<?= $watermarkHtml ?>

<div class="off-frame">
<div class="off-frame-inner">

<div class="off-head">
    <?php if ($showLogoInHeader && $logoTag): ?><div style="margin-bottom:6pt;"><?= $logoTag ?></div><?php endif; ?>
    <?php if ($showCabinetName): ?><div class="off-brand"><?= e($cabinet['name'] ?? '') ?></div><?php endif; ?>
    <?php if ($showTagline): ?><div class="off-brand-tag">— <?= e($tagline) ?> —</div><?php endif; ?>
</div>

<div class="off-doctitle-row">
<table><tr>
    <td class="ttl"><?= $docTitle ?></td>
    <td class="ref-side"><strong>N°</strong> <?= $docRef ?></td>
</tr></table>
</div>

<div class="off-meta-frame">
<table><tr>
    <td><strong>Date d'émission</strong> : <?= $docDate ?></td>
    <?php if ($docDueDate): ?><td><strong><?= $docDueLabel ?></strong> : <?= $docDueDate ?></td><?php endif; ?>
    <?php if (!empty($cabinet['ice'])): ?><td><strong>ICE</strong> : <?= e($cabinet['ice']) ?></td><?php endif; ?>
</tr></table>
</div>

<table class="off-parties"><tr>
    <td>
        <div class="off-party-lbl">Émetteur</div>
        <?= $cabinetBlock ?>
    </td>
    <td>
        <div class="off-party-lbl">Destinataire</div>
        <?= $clientBlock ?>
    </td>
</tr></table>

<table class="off-items">
<thead><tr>
    <th style="text-align:left;">Description</th>
    <?php if ($showQty):  ?><th style="width:50pt;text-align:center;">Qté</th><?php endif; ?>
    <?php if ($showUnit): ?><th style="width:75pt;text-align:right;">P.U. HT</th><?php endif; ?>
    <?php if ($showDisc): ?><th style="width:55pt;text-align:right;">Remise</th><?php endif; ?>
    <?php if ($showTva):  ?><th style="width:50pt;text-align:center;">TVA</th><?php endif; ?>
    <th style="width:85pt;text-align:right;">Total HT</th>
</tr></thead>
<tbody><?= $itemsRows ?></tbody>
</table>

<table class="off-totals">
    <tr><td class="lbl">Sous-total HT</td><td class="amt"><?= formatMoney($totalHt) ?></td></tr>
    <?php if ($totalRemise > 0): ?><tr><td class="lbl">Remise totale</td><td class="amt">− <?= formatMoney($totalRemise) ?></td></tr><?php endif; ?>
    <tr><td class="lbl">TVA</td><td class="amt"><?= formatMoney($totalTva) ?></td></tr>
    <?php if ($timbre > 0): ?><tr><td class="lbl">Timbre fiscal</td><td class="amt"><?= formatMoney($timbre) ?></td></tr><?php endif; ?>
    <?php if ($ras > 0): ?><tr><td class="lbl">Retenue à la source</td><td class="amt">− <?= formatMoney($ras) ?></td></tr><?php endif; ?>
    <tr class="grand"><td>NET À PAYER</td><td class="amt"><?= formatMoney($net) ?></td></tr>
</table>

<?php if (!empty($template['show_amount_in_words']) && function_exists('numberToWordsFr')): ?>
<div class="off-words">
    Arrêté à la présente <?= strtolower($docTitle) ?> à la somme de :<br>
    <strong style="font-size:10pt;"><?= e(numberToWordsFr($net)) ?> dirhams</strong>
</div>
<?php endif; ?>

<?php if ($legalMentions): ?>
<div class="off-legal-frame">
    <div class="ttl">Mentions légales</div>
    <div class="body"><?= $legalMentions ?></div>
</div>
<?php endif; ?>

<?php if ($footerText): ?>
<div class="off-terms">
    <div class="off-terms-title"><?= $isQuote ? 'Conditions d\'acceptation' : 'Conditions de paiement' ?></div>
    <?= $footerText ?>
</div>
<?php endif; ?>

<?php if (!empty($template['show_signature_block'])): ?>
<table class="off-signature"><tr>
    <td>Signature & cachet de l'émetteur</td>
    <td><?= $isQuote ? 'Bon pour accord (signature client)' : 'Reçu et accepté' ?></td>
</tr></table>
<?php endif; ?>

</div>
</div>

</body>
</html>
