<?php
/**
 * Template "maroc_societe_moderne" — 🇲🇦 Maroc Société Moderne
 *
 * Pour PME/SARL marocaines modernes :
 *   - Design contemporain, sans surcharge visuelle
 *   - Mise en avant ICE/IF dans un encadré professionnel
 *   - Conditions loi 32-10 (délais de paiement) incluses par défaut
 *   - Touches de couleur subtiles, beaucoup de blanc
 */
include __DIR__ . '/_common.php';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title><?= e($docTitle) . ' ' . $docRef ?></title>
<style>
@page { margin: 14mm 14mm 18mm 14mm; }
body { font-family: <?= $fontFamily ?>, sans-serif; font-size: 9.5pt; color: <?= $textColor ?>; line-height: 1.5; }

/* Header simple avec accent latéral */
.sm-head { padding: 0 0 14pt 0; border-bottom: 1pt solid #dde6e6; margin-bottom: 16pt; position: relative; }
.sm-head::before { content: ''; position: absolute; left: -14mm; top: 0; bottom: 14pt; width: 5pt; background: <?= $primaryColor ?>; }
.sm-head table { width: 100%; }
.sm-head td { vertical-align: top; }
.sm-head .left { width: 60%; padding-left: 6pt; }
.sm-head .right { width: 40%; text-align: right; }

.sm-brand { font-size: 17pt; font-weight: 600; color: <?= $primaryColor ?>; letter-spacing: 0.3pt; }
.sm-tag { font-size: 8pt; color: #7e9094; margin-top: 4pt; letter-spacing: 0.8pt; text-transform: uppercase; }

.sm-doctitle { font-size: 24pt; font-weight: 300; color: <?= $primaryColor ?>; letter-spacing: 3pt; }
.sm-docref { font-size: 9pt; color: #7e9094; margin-top: 5pt; }
.sm-docref strong { color: <?= $primaryColor ?>; }
.sm-docdate { font-size: 8.5pt; color: #7e9094; margin-top: 2pt; }

/* Carte légale (ICE/RC/IF) */
.sm-legal-card { background: linear-gradient(to right, <?= $primaryColor ?>0a, transparent); border-left: 3pt solid <?= $secondaryColor ?>; padding: 8pt 14pt; margin-bottom: 16pt; font-size: 8.5pt; }
.sm-legal-card table { width: 100%; }
.sm-legal-card td { padding: 1pt 6pt; }
.sm-legal-card .sm-leg-lbl { color: <?= $primaryColor ?>; text-transform: uppercase; font-size: 7pt; letter-spacing: 1pt; font-weight: 700; }
.sm-legal-card .sm-leg-val { font-weight: 600; color: #103c42; }

/* Parties (émetteur / destinataire) */
.sm-parties { width: 100%; margin-bottom: 16pt; border-collapse: separate; border-spacing: 10pt 0; }
.sm-parties td { width: 50%; vertical-align: top; padding: 0; }
.sm-party { padding: 0; }
.sm-party-label { font-size: 7.5pt; color: <?= $secondaryColor ?>; text-transform: uppercase; letter-spacing: 2pt; font-weight: 700; margin-bottom: 6pt; padding-bottom: 4pt; border-bottom: 0.5pt solid #dde6e6; }
.sm-party p { margin: 1pt 0; line-height: 1.45; font-size: 9pt; }
.sm-party strong { color: <?= $primaryColor ?>; font-size: 10pt; }

/* Tableau items */
.sm-items { width: 100%; border-collapse: collapse; margin: 14pt 0 8pt 0; }
.sm-items thead th { background: <?= $primaryColor ?>; color: #fff; padding: 8pt 10pt; text-align: left; font-size: 8pt; text-transform: uppercase; letter-spacing: 0.8pt; font-weight: 600; }
.sm-items thead th:first-child { border-radius: 4pt 0 0 0; }
.sm-items thead th:last-child { border-radius: 0 4pt 0 0; }
.sm-items tbody td { padding: 8pt 10pt; border-bottom: 0.5pt solid #dde6e6; vertical-align: top; font-size: 9pt; }
.sm-items tbody tr:nth-child(even) td { background: #f4f7f7; }
.sm-cell-r { text-align: right; }
.sm-cell-c { text-align: center; }

/* Totaux */
.sm-totals-wrap { display: table; width: 100%; margin-top: 10pt; }
.sm-totals-wrap > div { display: table-cell; vertical-align: top; }
.sm-totals-left { width: 50%; padding-right: 14pt; }
.sm-totals { width: 100%; border-collapse: collapse; }
.sm-totals td { padding: 5pt 12pt; font-size: 9pt; }
.sm-totals td:first-child { color: #7e9094; }
.sm-totals td:last-child { text-align: right; font-weight: 600; }
.sm-totals .sm-total-final td { background: <?= $primaryColor ?>; color: #fff; font-weight: 700; font-size: 11.5pt; padding: 10pt 12pt; border-radius: 3pt; }
.sm-totals .sm-total-final td:first-child { color: <?= $secondaryColor ?>; text-transform: uppercase; letter-spacing: 1.5pt; font-size: 8pt; }

/* Payment info (notes utiles) */
.sm-pay-info { padding: 10pt 14pt; background: #f4f7f7; border-radius: 4pt; font-size: 8.5pt; color: #54686b; }
.sm-pay-info h3 { font-size: 8pt; color: <?= $primaryColor ?>; text-transform: uppercase; letter-spacing: 1pt; margin: 0 0 5pt 0; font-weight: 700; }
.sm-pay-info p { margin: 2pt 0; line-height: 1.5; }

/* Conditions sous-totales */
.sm-conditions { margin-top: 18pt; padding: 12pt 14pt; background: #f4f7f7; border-top: 1pt solid <?= $primaryColor ?>; font-size: 8.5pt; color: #54686b; }
.sm-conditions h3 { font-size: 8.5pt; color: <?= $primaryColor ?>; text-transform: uppercase; letter-spacing: 1pt; margin: 0 0 5pt 0; font-weight: 700; }
.sm-conditions p { margin: 2pt 0; line-height: 1.5; }

/* Footer */
.sm-footer { position: fixed; bottom: 6mm; left: 14mm; right: 14mm; text-align: center; font-size: 7pt; color: #9aa9ab; padding-top: 4pt; border-top: 0.5pt solid #dde6e6; }
.sm-footer strong { color: <?= $primaryColor ?>; }
</style>
</head>
<body>

<?= $watermarkHtml ?>

<!-- Header -->
<div class="sm-head">
<table><tr>
    <td class="left">
        <?php if ($showLogoInHeader && $logoTag): ?>
            <div style="margin-bottom:8pt;"><?= $logoTag ?></div>
        <?php endif; ?>
        <?php if ($showCabinetName): ?>
            <div class="sm-brand"><?= e($cabinet['name'] ?? '') ?></div>
        <?php endif; ?>
        <?php if ($showTagline): ?>
            <div class="sm-tag"><?= e($tagline) ?></div>
        <?php endif; ?>
    </td>
    <td class="right">
        <div class="sm-doctitle"><?= e($docTitle) ?></div>
        <div class="sm-docref">N° <strong><?= e($docRef) ?></strong></div>
        <div class="sm-docdate">Émis le <?= e($docDate) ?></div>
        <?php if (!$isQuote): ?>
            <div class="sm-docdate">Échéance : <strong><?= e($docDueDate) ?></strong></div>
        <?php endif; ?>
    </td>
</tr></table>
</div>

<!-- Carte légale (ICE/RC/IF/Patente) -->
<?php
$hasInfo = !empty($cabinet['ice']) || !empty($cabinet['rc']) || !empty($cabinet['if']) || !empty($cabinet['patente']);
?>
<?php if ($hasInfo): ?>
<div class="sm-legal-card">
    <table>
    <tr>
        <?php if (!empty($cabinet['ice'])): ?>
            <td class="sm-leg-lbl">ICE</td><td class="sm-leg-val"><?= e($cabinet['ice']) ?></td>
        <?php endif; ?>
        <?php if (!empty($cabinet['if'])): ?>
            <td class="sm-leg-lbl">IF</td><td class="sm-leg-val"><?= e($cabinet['if']) ?></td>
        <?php endif; ?>
        <?php if (!empty($cabinet['rc'])): ?>
            <td class="sm-leg-lbl">RC</td><td class="sm-leg-val"><?= e($cabinet['rc']) ?></td>
        <?php endif; ?>
        <?php if (!empty($cabinet['patente'])): ?>
            <td class="sm-leg-lbl">Patente</td><td class="sm-leg-val"><?= e($cabinet['patente']) ?></td>
        <?php endif; ?>
    </tr>
    </table>
</div>
<?php endif; ?>

<!-- Émetteur / Destinataire -->
<table class="sm-parties"><tr>
    <td>
        <div class="sm-party">
            <div class="sm-party-label">Émetteur</div>
            <?= $cabinetBlock ?>
        </div>
    </td>
    <td>
        <div class="sm-party">
            <div class="sm-party-label">Destinataire</div>
            <?= $clientBlock ?>
        </div>
    </td>
</tr></table>

<!-- Objet -->
<?php if (!empty($doc['object_text'])): ?>
<div style="padding:8pt 12pt;background:#e6f1f9;border-radius:4pt;margin-bottom:12pt;font-size:9pt;color:#103c42;">
    <strong style="color:<?= $primaryColor ?>;text-transform:uppercase;font-size:7.5pt;letter-spacing:1pt;">Objet :</strong>
    <?= e($doc['object_text']) ?>
</div>
<?php endif; ?>

<!-- Tableau -->
<table class="sm-items">
<thead>
    <tr>
        <th>Désignation</th>
        <?php if ($showQty):  ?><th class="sm-cell-c" style="width:45pt;">Qté</th><?php endif; ?>
        <?php if ($showUnit): ?><th class="sm-cell-r" style="width:75pt;">P.U. HT</th><?php endif; ?>
        <?php if ($showDisc): ?><th class="sm-cell-r" style="width:65pt;">Remise</th><?php endif; ?>
        <?php if ($showTva):  ?><th class="sm-cell-c" style="width:45pt;">TVA</th><?php endif; ?>
        <th class="sm-cell-r" style="width:85pt;">Total HT</th>
    </tr>
</thead>
<tbody>
<?= $itemsRows ?>
</tbody>
</table>

<!-- Totaux + payment info -->
<div class="sm-totals-wrap">
    <div class="sm-totals-left">
        <?php if (!$isQuote): ?>
        <div class="sm-pay-info">
            <h3>💳 Modalités de paiement</h3>
            <p><?= !empty($template['payment_terms']) ? nl2br(e($template['payment_terms'])) : 'Paiement à réception · Référence à indiquer en libellé : ' . e($docRef) ?></p>
        </div>
        <?php endif; ?>
    </div>
    <div style="width:50%;">
        <table class="sm-totals">
        <?= $totalsBlock ?>
        </table>
    </div>
</div>

<!-- Montant en lettres -->
<?php if (!empty($template['show_amount_in_words']) && !empty($amountInWords)): ?>
<div style="margin-top:10pt;padding:8pt 12pt;background:#fdf3dd;border-left:3pt solid <?= $secondaryColor ?>;font-size:8.5pt;font-style:italic;color:#c98a1e;">
    Arrêté la présente <?= e(mb_strtolower($docTitle)) ?> à la somme de :
    <strong><?= e($amountInWords) ?></strong>
</div>
<?php endif; ?>

<!-- Conditions (loi 32-10) -->
<?php if ($isQuote && !empty($template['quote_terms'])): ?>
<div class="sm-conditions">
    <h3>📋 Conditions d'acceptation</h3>
    <p><?= nl2br(e($template['quote_terms'])) ?></p>
</div>
<?php endif; ?>

<?php if (!empty($template['legal_mentions'])): ?>
<div class="sm-conditions">
    <h3>⚖️ Mentions légales</h3>
    <p><?= nl2br(e($template['legal_mentions'])) ?></p>
</div>
<?php endif; ?>

<!-- Footer -->
<div class="sm-footer">
    <strong><?= e($cabinet['name'] ?? '') ?></strong>
    <?php if (!empty($cabinet['address'])): ?> · <?= e($cabinet['address']) ?><?php endif; ?>
    <?php if (!empty($cabinet['phone'])): ?> · <?= e($cabinet['phone']) ?><?php endif; ?>
    <?php if (!empty($cabinet['email'])): ?> · <?= e($cabinet['email']) ?><?php endif; ?>
</div>

</body>
</html>
