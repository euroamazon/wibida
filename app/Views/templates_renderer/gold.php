<?php
/**
 * Template "gold" — Élégant or
 * Header doré, ton premium, parfait pour cabinet d'expertise comptable.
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
body { font-family: <?= $fontFamily ?>, sans-serif; font-size: 9pt; color: <?= $textColor ?>; line-height: 1.45; margin: 0; padding: 0; }
.banner { background: <?= $primaryColor ?>; color: #fff; padding: 18mm 18mm 12mm; }
.banner table { width: 100%; }
.banner td { vertical-align: top; }
.banner-brand { font-size: 16pt; font-weight: bold; letter-spacing: 1pt; }
.banner-tag { font-size: 8pt; color: <?= $secondaryColor ?>; text-transform: uppercase; letter-spacing: 3pt; margin-top: 6pt; font-weight: 600; }
.banner-doc-title { font-size: 28pt; font-weight: bold; letter-spacing: 4pt; color: <?= $secondaryColor ?>; text-align: right; line-height: 1; }
.banner-doc-ref { color: #fff; text-align: right; font-size: 11pt; margin-top: 4pt; opacity: 0.9; }
.banner-dates { color: rgba(255,255,255,0.7); text-align: right; font-size: 8.5pt; margin-top: 6pt; }
.gold-stripe { height: 4pt; background: <?= $secondaryColor ?>; }

.body-content { padding: 14mm 18mm; }
.parties { width: 100%; margin-bottom: 18pt; }
.parties td { width: 50%; vertical-align: top; padding: 12pt 10pt; }
.parties td.from { background: #f4f7f7; border-left: 3pt solid <?= $secondaryColor ?>; }
.parties td.to   { background: #f4f7f7; border-left: 3pt solid <?= $primaryColor ?>; }
.party-title { font-size: 7.5pt; text-transform: uppercase; letter-spacing: 2pt; font-weight: 700; margin-bottom: 6pt; }
.parties .from .party-title { color: <?= $secondaryColor ?>; }
.parties .to .party-title { color: <?= $primaryColor ?>; }

.items-tbl { width: 100%; border-collapse: collapse; margin-bottom: 14pt; }
.items-tbl thead th { background: <?= $primaryColor ?>; color: <?= $secondaryColor ?>; padding: 9pt; font-size: 8pt; text-transform: uppercase; letter-spacing: 1pt; font-weight: 600; }
.items-tbl tbody tr td { border-bottom: 1pt solid #eaf0f0; }
.items-tbl tbody tr:nth-child(even) td { background: #f4f7f7; }

.totals-tbl { width: 280pt; margin-left: auto; margin-bottom: 18pt; border-collapse: collapse; }
.totals-tbl td { padding: 7pt 12pt; }
.totals-tbl tr.row-line td { border-bottom: 1pt dotted #ddd; }
.totals-tbl .lbl { color: #666; }
.totals-tbl .amt { text-align: right; font-weight: 600; }
.totals-tbl .grand td { background: <?= $primaryColor ?>; color: #fff; padding: 12pt; font-size: 12pt; font-weight: bold; }
.totals-tbl .grand .amt { color: <?= $secondaryColor ?>; }

.amount-words { background: #f4f7f7; padding: 10pt 14pt; border-left: 3pt solid <?= $secondaryColor ?>; margin: 14pt 0; font-size: 8.5pt; font-style: italic; }
.terms-block { margin-top: 16pt; padding: 14pt; border: 1pt solid #ddd; border-top: 3pt solid <?= $secondaryColor ?>; font-size: 8.5pt; line-height: 1.6; }
.terms-title { font-weight: bold; color: <?= $primaryColor ?>; margin-bottom: 6pt; font-size: 9pt; text-transform: uppercase; letter-spacing: 1pt; }

.footer-zone { background: <?= $primaryColor ?>; color: rgba(255,255,255,0.85); padding: 10pt 18mm; font-size: 7.5pt; text-align: center; margin-top: 18pt; }
.signature-grid { margin: 25pt 0 18pt; width: 100%; }
.signature-grid td { width: 50%; padding: 28pt 10pt 8pt; text-align: center; border-top: 1pt solid <?= $secondaryColor ?>; font-size: 8.5pt; color: #888; }
</style>
</head>
<body>
<?= $watermarkHtml ?>

<div class="banner">
<table><tr>
    <td>
        <?php if ($showLogoInHeader && $logoTag): ?>
            <div style="margin-bottom:8pt;background:#fff;padding:6pt;display:inline-block;border-radius:3pt;"><?= $logoTag ?></div>
        <?php endif; ?>
        <?php if ($showCabinetName): ?>
            <div class="banner-brand"><?= e($cabinet['name'] ?? '') ?></div>
        <?php endif; ?>
        <?php if ($showTagline): ?>
            <div class="banner-tag"><?= e($tagline) ?></div>
        <?php endif; ?>
    </td>
    <td>
        <div class="banner-doc-title"><?= $docTitle ?></div>
        <div class="banner-doc-ref">№ <?= $docRef ?></div>
        <div class="banner-dates">
            Émis le <?= $docDate ?>
            <?php if ($docDueDate): ?> &nbsp;·&nbsp; <?= $docDueLabel ?> <?= $docDueDate ?><?php endif; ?>
        </div>
    </td>
</tr></table>
</div>
<div class="gold-stripe"></div>

<div class="body-content">

<table class="parties"><tr>
    <td class="from">
        <div class="party-title">Émetteur</div>
        <?= $cabinetBlock ?>
    </td>
    <td class="to">
        <div class="party-title">Destinataire</div>
        <?= $clientBlock ?>
    </td>
</tr></table>

<table class="items-tbl">
<thead><tr>
    <th style="text-align:left;">Description</th>
    <?php if ($showQty):  ?><th style="text-align:center;width:50pt;">Qté</th><?php endif; ?>
    <?php if ($showUnit): ?><th style="text-align:right;width:75pt;">P.U. HT</th><?php endif; ?>
    <?php if ($showDisc): ?><th style="text-align:right;width:60pt;">Remise</th><?php endif; ?>
    <?php if ($showTva):  ?><th style="text-align:center;width:50pt;">TVA</th><?php endif; ?>
    <th style="text-align:right;width:85pt;">Total HT</th>
</tr></thead>
<tbody><?= $itemsRows ?></tbody>
</table>

<table class="totals-tbl">
    <tr class="row-line"><td class="lbl">Total HT</td><td class="amt"><?= formatMoney($totalHt) ?></td></tr>
    <?php if ($totalRemise > 0): ?><tr class="row-line"><td class="lbl">Remise</td><td class="amt">− <?= formatMoney($totalRemise) ?></td></tr><?php endif; ?>
    <tr class="row-line"><td class="lbl">TVA</td><td class="amt"><?= formatMoney($totalTva) ?></td></tr>
    <?php if ($timbre > 0): ?><tr class="row-line"><td class="lbl">Timbre fiscal</td><td class="amt"><?= formatMoney($timbre) ?></td></tr><?php endif; ?>
    <?php if ($ras > 0): ?><tr class="row-line"><td class="lbl">RAS</td><td class="amt">− <?= formatMoney($ras) ?></td></tr><?php endif; ?>
    <tr class="grand"><td>NET À PAYER</td><td class="amt"><?= formatMoney($net) ?></td></tr>
</table>

<?php if (!empty($template['show_amount_in_words']) && function_exists('numberToWordsFr')): ?>
<div class="amount-words">
    Arrêté à la somme de : <strong><?= e(numberToWordsFr($net)) ?> dirhams</strong>
</div>
<?php endif; ?>

<?php if ($footerText): ?>
<div class="terms-block">
    <div class="terms-title"><?= $isQuote ? 'Conditions d\'acceptation' : 'Conditions de paiement' ?></div>
    <?= $footerText ?>
</div>
<?php endif; ?>

<?php if (!empty($template['show_signature_block'])): ?>
<table class="signature-grid"><tr>
    <td>Signature & cachet émetteur</td>
    <td><?= $isQuote ? 'Bon pour accord' : 'Reçu et accepté' ?></td>
</tr></table>
<?php endif; ?>

</div>

<?php if ($legalMentions): ?>
<div class="footer-zone"><?= $legalMentions ?></div>
<?php endif; ?>

</body>
</html>
