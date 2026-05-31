<?php
/**
 * Template "maroc_expert" — 🇲🇦 Maroc Expert-Comptable
 *
 * Spécifique aux experts-comptables marocains (OECM) :
 *   - Titre par défaut : "NOTE D'HONORAIRES"
 *   - Mentions OECM en bas de page
 *   - Mise en page sobre bleu/or, professionnelle
 *   - ICE / RC / IF / Patente bien visibles
 */
include __DIR__ . '/_common.php';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title><?= e($docTitle) . ' ' . $docRef ?></title>
<style>
@page { margin: 12mm 12mm 18mm 12mm; }
body { font-family: <?= $fontFamily ?>, sans-serif; font-size: 9.5pt; color: <?= $textColor ?>; line-height: 1.4; }

/* HEADER bandeau bleu nuit avec accent or */
.mar-head { background: <?= $primaryColor ?>; color: #fff; padding: 14pt 16pt; margin: -12mm -12mm 14pt -12mm; position: relative; }
.mar-head::after { content: ''; display: block; height: 4pt; background: <?= $secondaryColor ?>; margin-top: 14pt; margin-bottom: -14pt; }
.mar-head table { width: 100%; }
.mar-head td { vertical-align: middle; }
.mar-head .logo-cell { width: 65%; }
.mar-head .title-cell { width: 35%; text-align: right; }
.mar-brand { font-size: 16pt; font-weight: 700; letter-spacing: 0.5pt; }
.mar-tag { font-size: 8pt; opacity: 0.85; letter-spacing: 2pt; text-transform: uppercase; margin-top: 4pt; color: <?= $secondaryColor ?>; }
.mar-doctitle { font-size: 22pt; font-weight: 700; color: <?= $secondaryColor ?>; letter-spacing: 2pt; }
.mar-docref { font-size: 9pt; opacity: 0.85; margin-top: 4pt; }
.mar-docdate { font-size: 8.5pt; opacity: 0.75; margin-top: 2pt; }

/* Mentions légales du cabinet (bandeau or fin sous le header) */
.mar-cab-info { background: #fdf3dd; border-left: 3pt solid <?= $secondaryColor ?>; padding: 6pt 12pt; margin-bottom: 14pt; font-size: 8pt; color: #c98a1e; }
.mar-cab-info strong { color: <?= $primaryColor ?>; }

/* 2 colonnes émetteur / destinataire */
.mar-parties { width: 100%; margin-bottom: 14pt; border-collapse: separate; border-spacing: 8pt 0; }
.mar-parties td { width: 50%; vertical-align: top; padding: 0; }
.mar-card { background: #f4f7f7; border: 0.5pt solid #dde6e6; border-radius: 4pt; padding: 10pt 12pt; }
.mar-card h2 { font-size: 8pt; color: <?= $primaryColor ?>; text-transform: uppercase; letter-spacing: 1.5pt; margin: 0 0 6pt 0; padding-bottom: 4pt; border-bottom: 1pt solid <?= $secondaryColor ?>; font-weight: 700; }
.mar-card p { margin: 1pt 0; line-height: 1.45; font-size: 9pt; }
.mar-card strong { color: <?= $primaryColor ?>; }

/* Objet (mission) */
.mar-object { background: #e6f1f9; border-left: 3pt solid <?= $primaryColor ?>; padding: 8pt 12pt; margin-bottom: 12pt; font-size: 9pt; }
.mar-object strong { color: <?= $primaryColor ?>; text-transform: uppercase; font-size: 7.5pt; letter-spacing: 1pt; }

/* Tableau honoraires */
.mar-items { width: 100%; border-collapse: collapse; margin-bottom: 8pt; }
.mar-items thead th { background: <?= $primaryColor ?>; color: #fff; padding: 7pt 8pt; text-align: left; font-size: 8pt; text-transform: uppercase; letter-spacing: 0.8pt; font-weight: 600; }
.mar-items tbody td { padding: 7pt 8pt; border-bottom: 0.5pt solid #dde6e6; vertical-align: top; font-size: 9pt; }
.mar-items tbody tr:nth-child(even) td { background: #f4f7f7; }
.mar-cell-r { text-align: right; }
.mar-cell-c { text-align: center; }

/* Totaux */
.mar-totals { width: 50%; margin-left: auto; margin-top: 8pt; border-collapse: collapse; }
.mar-totals td { padding: 4pt 12pt; font-size: 9pt; }
.mar-totals td:first-child { color: #555; }
.mar-totals td:last-child { text-align: right; font-weight: 600; }
.mar-totals .mar-total-final td { background: <?= $primaryColor ?>; color: #fff; font-weight: 700; font-size: 11pt; padding: 8pt 12pt; border-radius: 3pt; }
.mar-totals .mar-total-final td:first-child { color: <?= $secondaryColor ?>; text-transform: uppercase; letter-spacing: 1.5pt; font-size: 8pt; }

/* Bloc conditions */
.mar-terms { margin-top: 16pt; background: #f4f7f7; border: 0.5pt solid #dde6e6; border-radius: 4pt; padding: 10pt 14pt; font-size: 8.5pt; color: #54686b; }
.mar-terms h3 { font-size: 8pt; color: <?= $primaryColor ?>; text-transform: uppercase; letter-spacing: 1pt; margin: 0 0 5pt 0; font-weight: 700; }
.mar-terms p { margin: 2pt 0; }

/* Footer mentions légales */
.mar-footer { position: fixed; bottom: 4mm; left: 12mm; right: 12mm; text-align: center; font-size: 7pt; color: #777; border-top: 0.5pt solid <?= $secondaryColor ?>; padding-top: 4pt; }
.mar-footer strong { color: <?= $primaryColor ?>; }
</style>
</head>
<body>

<?= $watermarkHtml ?>

<div class="mar-head">
<table><tr>
    <td class="logo-cell">
        <?php if ($showLogoInHeader && $logoTag): ?>
            <div style="background:#fff;padding:6pt;display:inline-block;border-radius:3pt;margin-bottom:8pt;"><?= $logoTag ?></div>
        <?php endif; ?>
        <?php if ($showCabinetName): ?>
            <div class="mar-brand"><?= e($cabinet['name'] ?? '') ?></div>
        <?php endif; ?>
        <?php if ($showTagline): ?>
            <div class="mar-tag"><?= e($tagline) ?></div>
        <?php endif; ?>
    </td>
    <td class="title-cell">
        <div class="mar-doctitle"><?= e($docTitle) ?></div>
        <div class="mar-docref">N° <?= e($docRef) ?></div>
        <div class="mar-docdate">Émis le <?= e($docDate) ?></div>
        <?php if (!$isQuote): ?>
            <div class="mar-docdate">Échéance : <?= e($docDueDate) ?></div>
        <?php endif; ?>
    </td>
</tr></table>
</div>

<!-- Mentions légales cabinet -->
<?php
$cabInfo = [];
if (!empty($cabinet['ice']))     $cabInfo[] = '<strong>ICE :</strong> ' . e($cabinet['ice']);
if (!empty($cabinet['rc']))      $cabInfo[] = '<strong>RC :</strong> ' . e($cabinet['rc']);
if (!empty($cabinet['if']))      $cabInfo[] = '<strong>IF :</strong> ' . e($cabinet['if']);
if (!empty($cabinet['patente'])) $cabInfo[] = '<strong>Patente :</strong> ' . e($cabinet['patente']);
if (!empty($cabinet['cnss']))    $cabInfo[] = '<strong>CNSS :</strong> ' . e($cabinet['cnss']);
?>
<?php if (!empty($cabInfo)): ?>
<div class="mar-cab-info">
    <?= implode(' &nbsp;·&nbsp; ', $cabInfo) ?>
</div>
<?php endif; ?>

<!-- 2 colonnes émetteur / destinataire -->
<table class="mar-parties"><tr>
    <td>
        <div class="mar-card">
            <h2>Émetteur</h2>
            <?= $cabinetBlock ?>
        </div>
    </td>
    <td>
        <div class="mar-card">
            <h2>Destinataire</h2>
            <?= $clientBlock ?>
        </div>
    </td>
</tr></table>

<!-- Objet de la mission -->
<?php if (!empty($doc['object_text'])): ?>
<div class="mar-object">
    <strong>Objet de la mission :</strong> <?= e($doc['object_text']) ?>
</div>
<?php endif; ?>

<!-- Tableau honoraires -->
<table class="mar-items">
<thead>
    <tr>
        <th>Désignation</th>
        <?php if ($showQty):  ?><th class="mar-cell-c" style="width:50pt;">Qté</th><?php endif; ?>
        <?php if ($showUnit): ?><th class="mar-cell-r" style="width:80pt;">P.U. HT</th><?php endif; ?>
        <?php if ($showDisc): ?><th class="mar-cell-r" style="width:70pt;">Remise</th><?php endif; ?>
        <?php if ($showTva):  ?><th class="mar-cell-c" style="width:50pt;">TVA</th><?php endif; ?>
        <th class="mar-cell-r" style="width:90pt;">Total HT</th>
    </tr>
</thead>
<tbody>
<?= $itemsRows ?>
</tbody>
</table>

<!-- Totaux -->
<table class="mar-totals">
<?= $totalsBlock ?>
</table>

<!-- Conditions et mentions légales -->
<?php if (!empty($template['payment_terms']) || !empty($template['legal_mentions'])): ?>
<div class="mar-terms">
    <?php if (!$isQuote && !empty($template['payment_terms'])): ?>
        <h3>📋 Conditions de règlement</h3>
        <p><?= nl2br(e($template['payment_terms'])) ?></p>
    <?php endif; ?>
    <?php if ($isQuote && !empty($template['quote_terms'])): ?>
        <h3>📋 Conditions d'acceptation</h3>
        <p><?= nl2br(e($template['quote_terms'])) ?></p>
    <?php endif; ?>
    <?php if (!empty($template['legal_mentions'])): ?>
        <h3>⚖️ Mentions légales</h3>
        <p><?= nl2br(e($template['legal_mentions'])) ?></p>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- Footer mentions OECM -->
<div class="mar-footer">
    <strong><?= e($cabinet['name'] ?? '') ?></strong>
    <?php if (!empty($cabinet['address'])): ?> — <?= e($cabinet['address']) ?><?php endif; ?>
    <?php if (!empty($cabinet['phone'])): ?> · Tél : <?= e($cabinet['phone']) ?><?php endif; ?>
    <?php if (!empty($cabinet['email'])): ?> · <?= e($cabinet['email']) ?><?php endif; ?>
</div>

</body>
</html>
