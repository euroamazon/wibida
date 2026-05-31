<?php
/**
 * Template "accent" — Coloré accent
 * Bande latérale colorée à gauche, dynamique et distinctif.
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

/* Layout deux colonnes : bande latérale gauche colorée + contenu droit */
.acc-wrap { width: 100%; border-collapse: collapse; }
.acc-wrap td { vertical-align: top; }
.acc-side { width: 24mm; background: <?= $primaryColor ?>; color: #fff; padding: 16mm 8mm; min-height: 270mm; }
.acc-side .lbl { font-size: 7pt; text-transform: uppercase; letter-spacing: 2pt; opacity: .7; margin-bottom: 4pt; }
.acc-side .val { font-size: 9.5pt; margin-bottom: 14pt; word-break: break-word; }
.acc-side .val strong { color: <?= $secondaryColor ?>; }
.acc-doctitle { font-size: 16pt; font-weight: 800; letter-spacing: 2pt; color: <?= $secondaryColor ?>; margin-bottom: 6pt; line-height: 1; }
.acc-ref { font-size: 11pt; color: #fff; margin-bottom: 18pt; font-weight: 600; }

.acc-content { padding: 16mm 14mm; }

.acc-brand-row { margin-bottom: 14pt; padding-bottom: 10pt; border-bottom: 2pt solid <?= $secondaryColor ?>; }
.acc-brand-row table { width: 100%; }
.acc-brand-row td { vertical-align: middle; }
.acc-brand { font-size: 16pt; font-weight: 700; color: <?= $primaryColor ?>; }
.acc-brand-tag { font-size: 8pt; text-transform: uppercase; letter-spacing: 2pt; color: <?= $secondaryColor ?>; font-weight: 600; margin-top: 3pt; }

.acc-parties { width: 100%; margin: 12pt 0 14pt; border-collapse: collapse; }
.acc-parties td { width: 50%; vertical-align: top; padding: 10pt 12pt; }
.acc-parties td.from { background: rgba(<?= hexdec(substr(ltrim($primaryColor, '#'), 0, 2)) ?>, <?= hexdec(substr(ltrim($primaryColor, '#'), 2, 2)) ?>, <?= hexdec(substr(ltrim($primaryColor, '#'), 4, 2)) ?>, 0.05); border-left: 4pt solid <?= $primaryColor ?>; }
.acc-parties td.to { background: rgba(<?= hexdec(substr(ltrim($secondaryColor, '#'), 0, 2)) ?>, <?= hexdec(substr(ltrim($secondaryColor, '#'), 2, 2)) ?>, <?= hexdec(substr(ltrim($secondaryColor, '#'), 4, 2)) ?>, 0.1); border-left: 4pt solid <?= $secondaryColor ?>; }
.acc-party-lbl { font-size: 7.5pt; text-transform: uppercase; letter-spacing: 2pt; font-weight: 700; margin-bottom: 5pt; }
.acc-parties td.from .acc-party-lbl { color: <?= $primaryColor ?>; }
.acc-parties td.to .acc-party-lbl { color: <?= $secondaryColor ?>; }

.acc-items { width: 100%; border-collapse: collapse; margin-bottom: 14pt; }
.acc-items thead th { background: <?= $primaryColor ?>; color: #fff; padding: 8pt 8pt; font-size: 8pt; text-transform: uppercase; letter-spacing: 1pt; font-weight: 600; }
.acc-items thead th:first-child { border-left: 4pt solid <?= $secondaryColor ?>; }
.acc-items tbody td { border-bottom: 1pt solid #eaf0f0; }
.acc-items tbody tr td:first-child { border-left: 4pt solid <?= $secondaryColor ?>; }

.acc-totals { width: 270pt; margin-left: auto; margin-bottom: 16pt; border-collapse: collapse; }
.acc-totals td { padding: 6pt 12pt; }
.acc-totals tr.line td { border-bottom: 1pt dotted #ccc; }
.acc-totals .lbl { color: #666; }
.acc-totals .amt { text-align: right; font-weight: 600; }
.acc-totals .grand td { background: <?= $primaryColor ?>; color: #fff; border-left: 6pt solid <?= $secondaryColor ?>; padding: 12pt; font-size: 12pt; font-weight: bold; }
.acc-totals .grand .amt { color: <?= $secondaryColor ?>; font-size: 14pt; }

.acc-words { padding: 10pt 12pt; border-left: 4pt solid <?= $secondaryColor ?>; background: #f4f7f7; margin: 12pt 0; font-size: 8.5pt; font-style: italic; }
.acc-terms { margin-top: 14pt; padding: 12pt 14pt; background: #f4f7f7; border-left: 4pt solid <?= $primaryColor ?>; font-size: 8.5pt; line-height: 1.6; }
.acc-terms-title { font-weight: 700; color: <?= $primaryColor ?>; font-size: 9pt; text-transform: uppercase; letter-spacing: 1pt; margin-bottom: 5pt; }

.acc-legal-bar { background: <?= $secondaryColor ?>; color: <?= $primaryColor ?>; padding: 7pt 14mm; font-size: 7.5pt; text-align: center; font-weight: 600; letter-spacing: 0.4pt; }
.acc-signature { width: 100%; margin-top: 18pt; }
.acc-signature td { width: 50%; padding: 24pt 12pt 6pt; text-align: center; border-top: 1.5pt solid <?= $secondaryColor ?>; font-size: 8pt; color: #888; }
</style>
</head>
<body>
<?= $watermarkHtml ?>

<table class="acc-wrap"><tr>

    <!-- BANDE LATÉRALE GAUCHE -->
    <td class="acc-side">
        <div class="acc-doctitle"><?= $docTitle ?></div>
        <div class="acc-ref">N° <?= $docRef ?></div>

        <div class="lbl">Date</div>
        <div class="val"><?= $docDate ?></div>

        <?php if ($docDueDate): ?>
        <div class="lbl"><?= $docDueLabel ?></div>
        <div class="val"><?= $docDueDate ?></div>
        <?php endif; ?>

        <div class="lbl">Total TTC</div>
        <div class="val"><strong><?= formatMoney($net) ?></strong></div>

        <?php if (!empty($cabinet['ice'])): ?>
        <div class="lbl">ICE émetteur</div>
        <div class="val" style="font-size:8pt;"><?= e($cabinet['ice']) ?></div>
        <?php endif; ?>
    </td>

    <!-- CONTENU PRINCIPAL -->
    <td class="acc-content">

        <div class="acc-brand-row">
        <table><tr>
            <td>
                <?php if ($showCabinetName): ?><div class="acc-brand"><?= e($cabinet['name'] ?? '') ?></div><?php endif; ?>
                <?php if ($showTagline): ?><div class="acc-brand-tag"><?= e($tagline) ?></div><?php endif; ?>
            </td>
            <td style="text-align:right;">
                <?php if ($showLogoInHeader && $logoTag): ?><?= $logoTag ?><?php endif; ?>
            </td>
        </tr></table>
        </div>

        <table class="acc-parties"><tr>
            <td class="from">
                <div class="acc-party-lbl">Émetteur</div>
                <?= $cabinetBlock ?>
            </td>
            <td class="to">
                <div class="acc-party-lbl">Destinataire</div>
                <?= $clientBlock ?>
            </td>
        </tr></table>

        <table class="acc-items">
        <thead><tr>
            <th style="text-align:left;">Description</th>
            <?php if ($showQty):  ?><th style="width:50pt;text-align:center;">Qté</th><?php endif; ?>
            <?php if ($showUnit): ?><th style="width:70pt;text-align:right;">P.U.</th><?php endif; ?>
            <?php if ($showDisc): ?><th style="width:55pt;text-align:right;">Remise</th><?php endif; ?>
            <?php if ($showTva):  ?><th style="width:45pt;text-align:center;">TVA</th><?php endif; ?>
            <th style="width:80pt;text-align:right;">Total HT</th>
        </tr></thead>
        <tbody><?= $itemsRows ?></tbody>
        </table>

        <table class="acc-totals">
            <tr class="line"><td class="lbl">Sous-total HT</td><td class="amt"><?= formatMoney($totalHt) ?></td></tr>
            <?php if ($totalRemise > 0): ?><tr class="line"><td class="lbl">Remise</td><td class="amt">− <?= formatMoney($totalRemise) ?></td></tr><?php endif; ?>
            <tr class="line"><td class="lbl">TVA</td><td class="amt"><?= formatMoney($totalTva) ?></td></tr>
            <?php if ($timbre > 0): ?><tr class="line"><td class="lbl">Timbre fiscal</td><td class="amt"><?= formatMoney($timbre) ?></td></tr><?php endif; ?>
            <?php if ($ras > 0): ?><tr class="line"><td class="lbl">RAS</td><td class="amt">− <?= formatMoney($ras) ?></td></tr><?php endif; ?>
            <tr class="grand"><td>NET À PAYER</td><td class="amt"><?= formatMoney($net) ?></td></tr>
        </table>

        <?php if (!empty($template['show_amount_in_words']) && function_exists('numberToWordsFr')): ?>
        <div class="acc-words">
            Arrêté à la somme de : <strong><?= e(numberToWordsFr($net)) ?> dirhams</strong>
        </div>
        <?php endif; ?>

        <?php if ($footerText): ?>
        <div class="acc-terms">
            <div class="acc-terms-title"><?= $isQuote ? 'Conditions d\'acceptation' : 'Conditions de paiement' ?></div>
            <?= $footerText ?>
        </div>
        <?php endif; ?>

        <?php if (!empty($template['show_signature_block'])): ?>
        <table class="acc-signature"><tr>
            <td>Signature & cachet émetteur</td>
            <td><?= $isQuote ? 'Bon pour accord' : 'Reçu et accepté' ?></td>
        </tr></table>
        <?php endif; ?>

    </td>
</tr></table>

<?php if ($legalMentions): ?>
<div class="acc-legal-bar"><?= $legalMentions ?></div>
<?php endif; ?>

</body>
</html>
