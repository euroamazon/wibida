<?php
/**
 * Template "maroc_administratif" — 🇲🇦 Maroc Administratif
 *
 * Style officiel marocain pour administrations / marchés publics :
 *   - Couleurs drapeau (vert/rouge subtils) sur fond blanc
 *   - Bilingue FR/AR par défaut
 *   - ICE / RC / IF / Patente / CNSS très visibles (encadré officiel)
 *   - Mise en page conservative, sobre, formelle
 */
include __DIR__ . '/_common.php';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title><?= e($docTitle) . ' ' . $docRef ?></title>
<style>
@page { margin: 12mm; }
body { font-family: <?= $fontFamily ?>, sans-serif; font-size: 9pt; color: <?= $textColor ?>; line-height: 1.4; }

/* En-tête officiel : 2 bandes colorées */
.adm-banner { padding-bottom: 8pt; margin-bottom: 12pt; border-bottom: 3pt double #15663f; position: relative; }
.adm-banner::after { content: ''; position: absolute; bottom: -3pt; left: 0; right: 0; height: 3pt; background: #e0564a; opacity: 0.15; }
.adm-banner table { width: 100%; }
.adm-banner td { vertical-align: middle; }
.adm-banner .left { width: 60%; }
.adm-banner .right { width: 40%; text-align: right; direction: rtl; }

.adm-brand { font-size: 14pt; font-weight: 700; color: #155059; }
.adm-brand-ar { font-size: 13pt; font-weight: 700; color: #155059; }
.adm-tag { font-size: 8pt; color: #555; margin-top: 3pt; letter-spacing: 0.5pt; }
.adm-tag-ar { font-size: 8pt; color: #555; margin-top: 3pt; }

/* Titre du document : grande bannière centrale */
.adm-doctitle-box { text-align: center; padding: 8pt 0; margin: 10pt 0 12pt 0; border-top: 1pt solid #15663f; border-bottom: 1pt solid #e0564a; background: #f4f7f7; }
.adm-doctitle { font-size: 18pt; font-weight: 700; color: #155059; letter-spacing: 4pt; }
.adm-doctitle-ar { font-size: 14pt; color: #555; margin-top: 3pt; direction: rtl; }
.adm-docref { font-size: 10pt; color: #555; margin-top: 5pt; }

/* Bloc info légales du cabinet */
.adm-cab-info { background: #e6f6ef; border: 1pt solid #15663f; padding: 8pt 12pt; margin-bottom: 12pt; }
.adm-cab-info table { width: 100%; }
.adm-cab-info td { padding: 1pt 4pt; font-size: 8.5pt; }
.adm-cab-info td.lbl { color: #15663f; font-weight: 700; width: 70pt; text-transform: uppercase; font-size: 7.5pt; letter-spacing: 0.5pt; }
.adm-cab-info td.val { color: #155059; font-weight: 600; }

/* Émetteur / Destinataire */
.adm-parties { width: 100%; margin-bottom: 14pt; border-collapse: separate; border-spacing: 6pt 0; }
.adm-parties td { width: 50%; vertical-align: top; padding: 0; }
.adm-card { background: #f4f7f7; border: 0.5pt solid #cdd8d8; padding: 10pt 12pt; }
.adm-card h2 { font-size: 8pt; color: #15663f; text-transform: uppercase; letter-spacing: 1.5pt; margin: 0 0 6pt 0; padding-bottom: 3pt; border-bottom: 0.5pt solid #15663f; font-weight: 700; }
.adm-card p { margin: 1pt 0; line-height: 1.4; font-size: 9pt; }
.adm-card strong { color: #155059; }

/* Tableau (style officiel) */
.adm-items { width: 100%; border-collapse: collapse; margin: 10pt 0; border: 1pt solid #155059; }
.adm-items thead th { background: #155059; color: #fff; padding: 7pt 8pt; text-align: left; font-size: 8pt; text-transform: uppercase; letter-spacing: 1pt; border: 0.5pt solid #155059; font-weight: 700; }
.adm-items tbody td { padding: 6pt 8pt; border: 0.5pt solid #cdd8d8; vertical-align: top; font-size: 9pt; }
.adm-items tbody tr:nth-child(even) td { background: #eaf0f0; }
.adm-cell-r { text-align: right; }
.adm-cell-c { text-align: center; }

/* Totaux : encadré sobre */
.adm-totals { width: 55%; margin-left: auto; margin-top: 8pt; border-collapse: collapse; border: 0.5pt solid #155059; }
.adm-totals td { padding: 5pt 12pt; font-size: 9pt; border-bottom: 0.5pt solid #cdd8d8; }
.adm-totals td:first-child { color: #555; }
.adm-totals td:last-child { text-align: right; font-weight: 600; }
.adm-totals .adm-total-final td { background: #155059; color: #fff; font-weight: 700; font-size: 11pt; padding: 9pt 12pt; border-bottom: none; }
.adm-totals .adm-total-final td:first-child { color: #e0a82e; text-transform: uppercase; letter-spacing: 1.5pt; font-size: 8pt; }

/* Montant en lettres */
.adm-amount-letters { background: #fdf3dd; border: 0.5pt solid #e0a82e; padding: 6pt 10pt; margin-top: 8pt; font-size: 8.5pt; font-style: italic; color: #c98a1e; text-align: center; }

/* Conditions */
.adm-terms { margin-top: 12pt; padding: 8pt 12pt; background: #f4f7f7; border: 0.5pt solid #cdd8d8; font-size: 8.5pt; color: #54686b; }
.adm-terms h3 { font-size: 8pt; color: #15663f; text-transform: uppercase; letter-spacing: 1pt; margin: 0 0 4pt 0; font-weight: 700; }
.adm-terms p { margin: 1pt 0; line-height: 1.5; }

/* Signature */
.adm-signature { margin-top: 20pt; width: 100%; border-collapse: collapse; }
.adm-signature td { vertical-align: top; padding: 0 10pt; }
.adm-signature .sig-block { border: 0.5pt solid #cdd8d8; padding: 30pt 14pt 8pt 14pt; background: #f4f7f7; text-align: center; min-height: 50pt; }
.adm-signature .sig-label { font-size: 8pt; color: #15663f; font-weight: 700; text-transform: uppercase; letter-spacing: 1pt; margin-bottom: 2pt; }
.adm-signature .sig-name { font-size: 8.5pt; color: #555; margin-top: 24pt; padding-top: 4pt; border-top: 0.3pt solid #b6c4c4; }

/* Footer drapeau */
.adm-footer { position: fixed; bottom: 5mm; left: 12mm; right: 12mm; text-align: center; font-size: 7.5pt; color: #555; padding-top: 4pt; border-top: 1.5pt solid #15663f; }
.adm-footer-flag { display: inline-block; width: 8pt; height: 4pt; margin: 0 2pt; vertical-align: middle; }
</style>
</head>
<body>

<?= $watermarkHtml ?>

<!-- Header -->
<div class="adm-banner">
<table><tr>
    <td class="left">
        <?php if ($showLogoInHeader && $logoTag): ?>
            <div style="margin-bottom:5pt;"><?= $logoTag ?></div>
        <?php endif; ?>
        <?php if ($showCabinetName): ?>
            <div class="adm-brand"><?= e($cabinet['name'] ?? '') ?></div>
        <?php endif; ?>
        <?php if ($showTagline): ?>
            <div class="adm-tag"><?= e($tagline) ?></div>
        <?php endif; ?>
    </td>
    <td class="right">
        <?php if ($showCabinetName): ?>
            <div class="adm-brand-ar"><?= e($cabinet['name'] ?? '') ?></div>
        <?php endif; ?>
        <div class="adm-tag-ar">مكتب الخبرة المحاسباتية</div>
    </td>
</tr></table>
</div>

<!-- Titre du document (centré, bilingue) -->
<div class="adm-doctitle-box">
    <div class="adm-doctitle"><?= e($docTitle) ?></div>
    <div class="adm-doctitle-ar"><?= e($docTitleAr) ?></div>
    <div class="adm-docref">N° / رقم : <strong><?= e($docRef) ?></strong></div>
</div>

<!-- Mentions légales du cabinet -->
<?php
$hasInfo = !empty($cabinet['ice']) || !empty($cabinet['rc']) || !empty($cabinet['if']) || !empty($cabinet['patente']) || !empty($cabinet['cnss']);
?>
<?php if ($hasInfo): ?>
<div class="adm-cab-info">
    <table>
    <tr>
        <?php if (!empty($cabinet['ice'])): ?>
        <td class="lbl">ICE</td><td class="val"><?= e($cabinet['ice']) ?></td>
        <?php endif; ?>
        <?php if (!empty($cabinet['rc'])): ?>
        <td class="lbl">RC</td><td class="val"><?= e($cabinet['rc']) ?></td>
        <?php endif; ?>
        <?php if (!empty($cabinet['if'])): ?>
        <td class="lbl">IF</td><td class="val"><?= e($cabinet['if']) ?></td>
        <?php endif; ?>
    </tr>
    <?php if (!empty($cabinet['patente']) || !empty($cabinet['cnss'])): ?>
    <tr>
        <?php if (!empty($cabinet['patente'])): ?>
        <td class="lbl">Patente</td><td class="val"><?= e($cabinet['patente']) ?></td>
        <?php endif; ?>
        <?php if (!empty($cabinet['cnss'])): ?>
        <td class="lbl">CNSS</td><td class="val"><?= e($cabinet['cnss']) ?></td>
        <?php endif; ?>
        <td></td><td></td>
    </tr>
    <?php endif; ?>
    </table>
</div>
<?php endif; ?>

<!-- Émetteur / Destinataire -->
<table class="adm-parties"><tr>
    <td>
        <div class="adm-card">
            <h2>Émetteur / المرسل</h2>
            <?= $cabinetBlock ?>
        </div>
    </td>
    <td>
        <div class="adm-card">
            <h2>Destinataire / المرسل إليه</h2>
            <?= $clientBlock ?>
        </div>
    </td>
</tr></table>

<!-- Dates -->
<table style="width:100%;margin-bottom:10pt;font-size:8.5pt;">
<tr>
    <td><strong>Date d'émission :</strong> <?= e($docDate) ?></td>
    <?php if (!$isQuote): ?>
    <td style="text-align:right;"><strong>Échéance / تاريخ الاستحقاق :</strong> <?= e($docDueDate) ?></td>
    <?php endif; ?>
</tr>
</table>

<!-- Tableau -->
<table class="adm-items">
<thead>
    <tr>
        <th>Désignation / البيان</th>
        <?php if ($showQty):  ?><th class="adm-cell-c" style="width:45pt;">Qté</th><?php endif; ?>
        <?php if ($showUnit): ?><th class="adm-cell-r" style="width:75pt;">P.U. HT</th><?php endif; ?>
        <?php if ($showDisc): ?><th class="adm-cell-r" style="width:65pt;">Remise</th><?php endif; ?>
        <?php if ($showTva):  ?><th class="adm-cell-c" style="width:45pt;">TVA</th><?php endif; ?>
        <th class="adm-cell-r" style="width:85pt;">Total HT</th>
    </tr>
</thead>
<tbody>
<?= $itemsRows ?>
</tbody>
</table>

<!-- Totaux -->
<table class="adm-totals">
<?= $totalsBlock ?>
</table>

<!-- Montant en lettres -->
<?php if (!empty($template['show_amount_in_words'])): ?>
<div class="adm-amount-letters">
    Arrêté la présente <?= e(mb_strtolower($docTitle)) ?> à la somme de :
    <strong><?= e($amountInWords ?? '') ?></strong>
</div>
<?php endif; ?>

<!-- Conditions -->
<?php if (!$isQuote && !empty($template['payment_terms'])): ?>
<div class="adm-terms">
    <h3>📋 Conditions de paiement / شروط الدفع</h3>
    <p><?= nl2br(e($template['payment_terms'])) ?></p>
</div>
<?php endif; ?>

<?php if ($isQuote && !empty($template['quote_terms'])): ?>
<div class="adm-terms">
    <h3>📋 Conditions d'acceptation</h3>
    <p><?= nl2br(e($template['quote_terms'])) ?></p>
</div>
<?php endif; ?>

<?php if (!empty($template['legal_mentions'])): ?>
<div class="adm-terms">
    <h3>⚖️ Mentions légales</h3>
    <p><?= nl2br(e($template['legal_mentions'])) ?></p>
</div>
<?php endif; ?>

<!-- Signature (uniquement sur facture/note d'honoraires) -->
<?php if (!empty($template['show_signature_block']) && !$isQuote): ?>
<table class="adm-signature">
<tr>
    <td>
        <div class="sig-block">
            <div class="sig-label">Signature émetteur</div>
            <div class="sig-name"><?= e($cabinet['name'] ?? '') ?></div>
        </div>
    </td>
    <td>
        <div class="sig-block">
            <div class="sig-label">Reçu et accepté</div>
            <div class="sig-name"><?= e($client['name'] ?? '') ?></div>
        </div>
    </td>
</tr>
</table>
<?php endif; ?>

<!-- Footer -->
<div class="adm-footer">
    <strong><?= e($cabinet['name'] ?? '') ?></strong>
    <?php if (!empty($cabinet['address'])): ?> — <?= e($cabinet['address']) ?><?php endif; ?>
    <?php if (!empty($cabinet['phone'])): ?> · Tél : <?= e($cabinet['phone']) ?><?php endif; ?>
    <?php if (!empty($cabinet['email'])): ?> · <?= e($cabinet['email']) ?><?php endif; ?>
</div>

</body>
</html>
