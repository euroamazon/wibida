<?php
/**
 * Template "avantgarde" — Ultra moderne
 * Mise en page asymétrique, design contemporain audacieux.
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
body { font-family: <?= $fontFamily ?>, sans-serif; font-size: 9pt; color: <?= $textColor ?>; line-height: 1.5; margin: 0; }

/* Block titre asymétrique : barre verticale colorée à gauche + titre énorme */
.av-hero { padding: 18mm 14mm 8mm; position: relative; }
.av-hero::before { content: ''; position: absolute; left: 0; top: 18mm; bottom: 8mm; width: 6pt; background: <?= $secondaryColor ?>; }
.av-hero-table { width: 100%; }
.av-hero-table td { vertical-align: top; }
.av-doctitle { font-size: 36pt; font-weight: 900; color: <?= $primaryColor ?>; line-height: 0.95; letter-spacing: -1pt; margin: 0; padding-left: 14pt; }
.av-doctitle-sub { font-size: 9pt; color: <?= $secondaryColor ?>; text-transform: uppercase; letter-spacing: 4pt; padding-left: 14pt; margin-top: 6pt; font-weight: 700; }
.av-ref-zone { text-align: right; }
.av-ref-lbl { font-size: 7pt; text-transform: uppercase; letter-spacing: 3pt; color: #999; }
.av-ref { font-size: 14pt; color: <?= $primaryColor ?>; font-weight: 700; margin-top: 2pt; }

.av-divider { height: 1pt; background: linear-gradient(to right, <?= $secondaryColor ?> 0%, <?= $secondaryColor ?> 30%, transparent 100%); margin: 8mm 14mm; }

.av-meta-band { padding: 6pt 14mm 10pt; }
.av-meta-band table { width: 100%; }
.av-meta-band td { font-size: 8.5pt; padding-right: 14pt; }
.av-meta-band strong { font-size: 7pt; text-transform: uppercase; letter-spacing: 2pt; color: <?= $secondaryColor ?>; display: block; margin-bottom: 2pt; font-weight: 700; }

/* Brand row excentré : logo à gauche, marque centrée à droite */
.av-brand-row { padding: 10pt 14mm; background: <?= $primaryColor ?>; color: #fff; }
.av-brand-row table { width: 100%; }
.av-brand-row td { vertical-align: middle; }
.av-brand-name { font-size: 14pt; font-weight: 700; letter-spacing: 0.5pt; }
.av-brand-tag { font-size: 7pt; text-transform: uppercase; letter-spacing: 3pt; opacity: .7; margin-top: 2pt; }

.av-content { padding: 12pt 14mm; }

/* Disposition décalée des parties : émetteur petit en haut, destinataire grand en bas */
.av-from-mini { font-size: 8pt; color: #777; line-height: 1.5; margin-bottom: 14pt; padding: 8pt 12pt; background: #f4f7f7; }
.av-from-mini strong { color: <?= $primaryColor ?>; }
.av-from-mini-lbl { font-size: 7pt; text-transform: uppercase; letter-spacing: 2pt; color: <?= $secondaryColor ?>; font-weight: 700; margin-bottom: 3pt; }

.av-to-big { padding: 12pt 16pt; border-left: 6pt solid <?= $secondaryColor ?>; background: linear-gradient(to right, #f4f7f7 0%, #fff 100%); margin-bottom: 16pt; }
.av-to-big-lbl { font-size: 8pt; text-transform: uppercase; letter-spacing: 3pt; color: <?= $secondaryColor ?>; font-weight: 700; margin-bottom: 6pt; }
.av-to-big strong { font-size: 11pt; color: <?= $primaryColor ?>; }

.av-items { width: 100%; border-collapse: collapse; margin: 14pt 0; }
.av-items thead th { padding: 9pt 8pt; border-bottom: 2pt solid <?= $primaryColor ?>; font-size: 7.5pt; text-transform: uppercase; letter-spacing: 2pt; color: <?= $primaryColor ?>; font-weight: 700; }
.av-items tbody td { padding: 9pt 8pt; border-bottom: 0.5pt solid #eaf0f0; }

/* Bloc total style "carte" excentré à droite */
.av-total-card { width: 240pt; margin-left: auto; margin-bottom: 16pt; padding: 14pt 16pt; background: <?= $primaryColor ?>; color: #fff; position: relative; }
.av-total-card::before { content: ''; position: absolute; top: 0; right: 0; width: 30pt; height: 30pt; background: <?= $secondaryColor ?>; }
.av-total-card .lbl { font-size: 7.5pt; text-transform: uppercase; letter-spacing: 3pt; color: <?= $secondaryColor ?>; font-weight: 700; margin-bottom: 4pt; }
.av-total-card .amt { font-size: 22pt; font-weight: 800; line-height: 1; }
.av-total-card .breakdown { margin-top: 10pt; padding-top: 8pt; border-top: 1pt solid rgba(255,255,255,.2); font-size: 8pt; color: rgba(255,255,255,.85); }
.av-total-card .breakdown table { width: 100%; }
.av-total-card .breakdown td { padding: 1pt 0; }
.av-total-card .breakdown td.amt-sub { text-align: right; font-weight: 600; color: #fff; }

.av-words { font-size: 9pt; font-style: italic; color: #555; padding: 10pt 0; border-top: 0.5pt solid #ddd; border-bottom: 0.5pt solid #ddd; margin: 14pt 0; }
.av-words strong { color: <?= $primaryColor ?>; font-style: normal; }

.av-terms { padding: 12pt 16pt; background: #f4f7f7; border-left: 4pt solid <?= $primaryColor ?>; font-size: 8.5pt; line-height: 1.6; margin: 14pt 0; }
.av-terms-title { font-weight: 700; color: <?= $primaryColor ?>; font-size: 8pt; text-transform: uppercase; letter-spacing: 2pt; margin-bottom: 5pt; }

.av-signature { width: 100%; margin: 18pt 0 6pt; }
.av-signature td { width: 50%; padding: 24pt 14pt 6pt; text-align: center; border-top: 1pt solid #ddd; font-size: 8.5pt; color: #888; }

.av-legal-band { background: <?= $primaryColor ?>; color: rgba(255,255,255,.85); padding: 9pt 14mm; font-size: 7.5pt; letter-spacing: 0.4pt; text-align: center; margin-top: 12pt; }
.av-legal-band::before { content: '— '; color: <?= $secondaryColor ?>; }
.av-legal-band::after  { content: ' —'; color: <?= $secondaryColor ?>; }
</style>
</head>
<body>
<?= $watermarkHtml ?>

<div class="av-hero">
<table class="av-hero-table"><tr>
    <td>
        <h1 class="av-doctitle"><?= $docTitle ?></h1>
        <div class="av-doctitle-sub"><?= $docDate ?><?php if ($docDueDate): ?> · <?= $docDueLabel ?> <?= $docDueDate ?><?php endif; ?></div>
    </td>
    <td class="av-ref-zone">
        <div class="av-ref-lbl">Référence</div>
        <div class="av-ref"><?= $docRef ?></div>
    </td>
</tr></table>
</div>

<div class="av-divider"></div>

<div class="av-brand-row">
<table><tr>
    <td>
        <?php if ($showLogoInHeader && $logoTag): ?><div style="background:#fff;padding:5pt;display:inline-block;border-radius:2pt;"><?= $logoTag ?></div><?php endif; ?>
    </td>
    <td style="text-align:right;">
        <?php if ($showCabinetName): ?><div class="av-brand-name"><?= e($cabinet['name'] ?? '') ?></div><?php endif; ?>
        <?php if ($showTagline): ?><div class="av-brand-tag"><?= e($tagline) ?></div><?php endif; ?>
    </td>
</tr></table>
</div>

<div class="av-content">

    <div class="av-from-mini">
        <div class="av-from-mini-lbl">Émetteur</div>
        <?= $cabinetBlock ?>
    </div>

    <div class="av-to-big">
        <div class="av-to-big-lbl">Destinataire</div>
        <?= $clientBlock ?>
    </div>

    <table class="av-items">
    <thead><tr>
        <th style="text-align:left;">Description</th>
        <?php if ($showQty):  ?><th style="width:55pt;text-align:center;">Qté</th><?php endif; ?>
        <?php if ($showUnit): ?><th style="width:75pt;text-align:right;">P.U. HT</th><?php endif; ?>
        <?php if ($showDisc): ?><th style="width:55pt;text-align:right;">Remise</th><?php endif; ?>
        <?php if ($showTva):  ?><th style="width:45pt;text-align:center;">TVA</th><?php endif; ?>
        <th style="width:80pt;text-align:right;">Total HT</th>
    </tr></thead>
    <tbody><?= $itemsRows ?></tbody>
    </table>

    <div class="av-total-card">
        <div class="lbl">Net à payer</div>
        <div class="amt"><?= formatMoney($net) ?></div>
        <div class="breakdown">
            <table>
                <tr><td>HT</td><td class="amt-sub"><?= formatMoney($totalHt) ?></td></tr>
                <?php if ($totalRemise > 0): ?><tr><td>Remise</td><td class="amt-sub">− <?= formatMoney($totalRemise) ?></td></tr><?php endif; ?>
                <tr><td>TVA</td><td class="amt-sub"><?= formatMoney($totalTva) ?></td></tr>
                <?php if ($timbre > 0): ?><tr><td>Timbre</td><td class="amt-sub"><?= formatMoney($timbre) ?></td></tr><?php endif; ?>
                <?php if ($ras > 0): ?><tr><td>RAS</td><td class="amt-sub">− <?= formatMoney($ras) ?></td></tr><?php endif; ?>
            </table>
        </div>
    </div>

    <?php if (!empty($template['show_amount_in_words']) && function_exists('numberToWordsFr')): ?>
    <div class="av-words">
        Arrêté à la somme de <strong><?= e(numberToWordsFr($net)) ?> dirhams</strong>
    </div>
    <?php endif; ?>

    <?php if ($footerText): ?>
    <div class="av-terms">
        <div class="av-terms-title"><?= $isQuote ? 'Conditions d\'acceptation' : 'Conditions de paiement' ?></div>
        <?= $footerText ?>
    </div>
    <?php endif; ?>

    <?php if (!empty($template['show_signature_block'])): ?>
    <table class="av-signature"><tr>
        <td>Signature & cachet émetteur</td>
        <td><?= $isQuote ? 'Bon pour accord' : 'Reçu et accepté' ?></td>
    </tr></table>
    <?php endif; ?>

</div>

<?php if ($legalMentions): ?>
<div class="av-legal-band"><?= $legalMentions ?></div>
<?php endif; ?>

</body>
</html>
