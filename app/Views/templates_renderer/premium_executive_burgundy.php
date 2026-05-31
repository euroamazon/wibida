<?php
/**
 * Template "premium_executive_burgundy" — Premium Executive (Bordeaux) - VERSION COMPACTE 1 PAGE
 * Structure B : header pleine bande + items en cartes individuelles. Optimisé 1 page A4.
 */
include __DIR__ . '/_common.php';
include __DIR__ . '/_premium_common.php';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title><?= e($docTitle) . ' ' . $docRef ?></title>
<style>
@page { margin: 0; }
body { font-family: <?= $fontFamily ?>, sans-serif; font-size: 9pt; color: <?= $textColor ?>; line-height: 1.35; margin: 0; }

/* BANDE HEADER compact */
.exec-banner { background: <?= $primaryColor ?>; color: #fff; padding: 11mm 13mm 7mm; }
.exec-banner-table { width: 100%; }
.exec-banner-table td { vertical-align: middle; }

.exec-monogram { width: 50pt; height: 50pt; background: <?= $secondaryColor ?>; color: <?= $primaryColor ?>; font-size: 17pt; font-weight: 800; text-align: center; vertical-align: middle; border-radius: 5pt; display: inline-block; letter-spacing: 0.8pt; }
.exec-monogram-table { display: inline-table; }
.exec-monogram-table td { width: 50pt; height: 50pt; padding: 0; text-align: center; vertical-align: middle; }

.exec-brand-text { display: inline-block; vertical-align: middle; padding-left: 11pt; }
.exec-brand-name { font-size: 14pt; font-weight: 700; color: #fff; letter-spacing: 1pt; text-transform: uppercase; margin: 0; }
.exec-brand-tag { color: <?= $secondaryColor ?>; font-size: 8pt; line-height: 1.4; margin: 3pt 0 0 0; letter-spacing: 0.3pt; }

.exec-doc-title { font-size: 22pt; font-weight: 800; color: <?= $secondaryColor ?>; letter-spacing: 4pt; line-height: 1; text-align: right; }
.exec-doc-ref { color: #fff; text-align: right; font-size: 9pt; margin-top: 5pt; opacity: 0.9; letter-spacing: 0.7pt; }

/* Strip méta */
.exec-meta-strip { background: <?= $secondaryColor ?>; padding: 5pt 13mm; }
.exec-meta-strip table { width: 100%; }
.exec-meta-strip td { padding: 1pt 5pt 1pt 0; vertical-align: top; font-size: 7.5pt; color: <?= $primaryColor ?>; }
.exec-meta-strip strong { display: block; font-size: 6.5pt; text-transform: uppercase; letter-spacing: 1.2pt; font-weight: 700; opacity: 0.7; margin-bottom: 1pt; }

/* CONTENU compact */
.exec-content { padding: 9mm 13mm 6mm; }

/* PARTIES */
.exec-parties { width: 100%; margin-bottom: 10pt; border-collapse: separate; border-spacing: 8pt 0; }
.exec-parties td { vertical-align: top; padding: 8pt 10pt; width: 50%; background: #f4f7f7; border-top: 2.5pt solid <?= $primaryColor ?>; }
.exec-parties td.client-cell { border-top-color: <?= $secondaryColor ?>; }
.exec-party-title { font-size: 7.5pt; text-transform: uppercase; letter-spacing: 1.5pt; color: <?= $primaryColor ?>; font-weight: 700; margin: 0 0 5pt; padding-bottom: 3pt; border-bottom: 0.5pt solid #cdd8d8; }
.exec-parties .client-cell .exec-party-title { color: <?= $secondaryColor ?>; }
.exec-parties p { margin: 1pt 0; line-height: 1.4; font-size: 8.5pt; }
.exec-parties strong { color: <?= $primaryColor ?>; }
.exec-parties .lbl { color: #999; font-weight: 700; font-size: 7.5pt; }

/* ITEMS EN CARTES compactes */
.exec-items-title { font-size: 8pt; text-transform: uppercase; letter-spacing: 2pt; color: <?= $primaryColor ?>; font-weight: 700; margin: 4pt 0 5pt 0; padding-bottom: 3pt; border-bottom: 1.2pt solid <?= $secondaryColor ?>; }

.exec-item-card { width: 100%; border-collapse: collapse; margin-bottom: 3pt; background: #fff; border: 0.5pt solid #dde6e6; border-radius: 4pt; }
.exec-item-card td { padding: 6pt 9pt; vertical-align: middle; }
.exec-item-card td.desc { width: 56%; border-right: 0.5pt solid #dde6e6; }
.exec-item-card td.qty { width: 8%; text-align: center; border-right: 0.5pt solid #eaf0f0; color: #666; font-size: 8.5pt; }
.exec-item-card td.unit { width: 14%; text-align: right; border-right: 0.5pt solid #eaf0f0; color: #666; font-size: 8.5pt; }
.exec-item-card td.tva { width: 8%; text-align: center; border-right: 0.5pt solid #eaf0f0; color: #666; font-size: 8.5pt; }
.exec-item-card td.total { width: 14%; text-align: right; font-weight: 700; color: <?= $primaryColor ?>; font-size: 9.5pt; background: <?= $primaryLight ?>; }

.exec-desc-title { font-weight: 700; color: <?= $primaryColor ?>; font-size: 8.5pt; }
.exec-desc-note { font-size: 7pt; color: #888; line-height: 1.3; margin-top: 1pt; }

.exec-items-header { width: 100%; border-collapse: collapse; margin-bottom: 3pt; font-size: 6.5pt; text-transform: uppercase; letter-spacing: 0.8pt; color: #999; font-weight: 600; }
.exec-items-header td { padding: 2pt 9pt; }
.exec-items-header td.desc { width: 56%; }
.exec-items-header td.qty { width: 8%; text-align: center; }
.exec-items-header td.unit { width: 14%; text-align: right; }
.exec-items-header td.tva { width: 8%; text-align: center; }
.exec-items-header td.total { width: 14%; text-align: right; }

/* TOTAUX compact */
.exec-totals-zone { margin-top: 11pt; }
.exec-totals-zone-table { width: 100%; border-collapse: separate; border-spacing: 11pt 0; }
.exec-totals-zone-table td { vertical-align: top; }
.exec-totals-zone-table td.left { width: 54%; }
.exec-totals-zone-table td.right { width: 46%; }

.exec-pay-card { background: <?= $primaryLight ?>; border-left: 3pt solid <?= $secondaryColor ?>; padding: 8pt 11pt; border-radius: 4pt; }
.exec-pay-card h3 { margin: 0 0 5pt 0; color: <?= $primaryColor ?>; font-size: 8.5pt; text-transform: uppercase; letter-spacing: 0.7pt; font-weight: 700; }

.prem-pay-lbl { color: #999; padding: 1.5pt 0; font-weight: 600; width: 28%; font-size: 8pt; }
.prem-pay-val { padding: 1.5pt 0; font-weight: 600; color: <?= $textColor ?>; font-size: 8pt; }

.exec-totals { width: 100%; border-collapse: collapse; }
.exec-totals td { padding: 4pt 9pt; font-size: 8.5pt; }
.exec-totals tr.line td { border-bottom: 0.4pt solid #dde6e6; }
.exec-totals td:first-child { color: #666; }
.exec-totals td:last-child { text-align: right; font-weight: 700; color: <?= $primaryColor ?>; }
.exec-totals .deduct td:last-child { color: #e0564a; }
.exec-totals .ttc-line td { background: <?= $primaryLight ?>; color: <?= $primaryColor ?>; font-weight: 700; padding: 6pt 9pt; }
.exec-totals .net-row td { background: <?= $primaryColor ?>; color: <?= $secondaryColor ?> !important; font-size: 11.5pt; padding: 9pt 9pt; font-weight: 800; letter-spacing: 0.4pt; }
.exec-totals .net-row td:first-child { color: #fff !important; }

/* AMOUNT WORDS compact */
.exec-amount-words { margin-top: 9pt; background: #fdf3dd; border: 0.6pt solid <?= $secondaryColor ?>; color: #c98a1e; padding: 6pt 10pt; border-radius: 4pt; line-height: 1.35; font-size: 8pt; }
.exec-amount-words strong { color: <?= $primaryColor ?>; }

/* LEGAL compact */
.exec-legal { margin-top: 8pt; padding-top: 6pt; border-top: 0.5pt solid #cdd8d8; color: #666; font-size: 7pt; line-height: 1.4; }
.exec-legal strong { color: <?= $primaryColor ?>; }

/* SIGNATURE compact */
.exec-sig-zone { width: 100%; margin-top: 11pt; }
.exec-sig-zone td { width: 50%; vertical-align: bottom; padding: 0 9pt; }
.exec-sig-zone td.right { text-align: center; }
.exec-stamp { width: 110pt; height: 42pt; border: 1.2pt dashed <?= $secondaryColor ?>; border-radius: 4pt; display: inline-block; line-height: 42pt; color: #999; font-size: 8pt; margin-bottom: 3pt; }

/* FOOTER compact */
.exec-footer { background: <?= $primaryColor ?>; color: rgba(255,255,255,0.9); padding: 6pt 13mm; font-size: 7pt; text-align: center; line-height: 1.35; margin-top: 9pt; letter-spacing: 0.4pt; }
.exec-footer .gold { color: <?= $secondaryColor ?>; }
</style>
</head>
<body>
<?= $watermarkHtml ?>

<!-- BANDE HEADER -->
<div class="exec-banner">
<table class="exec-banner-table"><tr>
    <td style="width:60%;">
        <?php if ($logoTag): ?>
            <div style="background:#fff;padding:5pt;display:inline-block;border-radius:4pt;vertical-align:middle;"><?= $logoTag ?></div>
        <?php else: ?>
            <table class="exec-monogram-table"><tr><td class="exec-monogram"><?= e($monogram) ?></td></tr></table>
        <?php endif; ?>
        <div class="exec-brand-text">
            <h1 class="exec-brand-name"><?= e($cabinet['name'] ?? '') ?></h1>
            <p class="exec-brand-tag">
                Expert-comptable &amp; Conseil fiscal<br>
                <?= !empty($cabinet['city']) ? e($cabinet['city']) . ', Maroc' : 'Maroc' ?>
            </p>
        </div>
    </td>
    <td style="width:40%;">
        <div class="exec-doc-title"><?= $docTitle ?></div>
        <div class="exec-doc-ref">№ <?= $docRef ?></div>
    </td>
</tr></table>
</div>

<div class="exec-meta-strip">
<table><tr>
    <td><strong>Date d'émission</strong><?= $docDate ?></td>
    <?php if ($docDueDate): ?><td><strong><?= $docDueLabel ?></strong><?= $docDueDate ?></td><?php endif; ?>
    <?php if (!empty($cabinet['ice'])): ?><td><strong>ICE Émetteur</strong><?= e($cabinet['ice']) ?></td><?php endif; ?>
    <?php if (!empty($client['ice'])):  ?><td><strong>ICE Client</strong><?= e($client['ice']) ?></td><?php endif; ?>
</tr></table>
</div>

<div class="exec-content">

    <table class="exec-parties"><tr>
        <td>
            <div class="exec-party-title">Émetteur</div>
            <p><strong><?= e($cabinet['name'] ?? '') ?></strong></p>
            <?php if (!empty($cabinet['address'])): ?><p><?= e($cabinet['address']) ?></p><?php endif; ?>
            <?php if (!empty($cabinet['city'])):    ?><p><?= e($cabinet['city']) ?></p><?php endif; ?>
            <?php if (!empty($cabinet['phone'])): ?><p><span class="lbl">Tél :</span> <?= e($cabinet['phone']) ?></p><?php endif; ?>
            <?php if (!empty($cabinet['email'])): ?><p><span class="lbl">Email :</span> <?= e($cabinet['email']) ?></p><?php endif; ?>
        </td>
        <td class="client-cell">
            <div class="exec-party-title">Destinataire</div>
            <p><strong><?= e($client['name'] ?? '') ?></strong></p>
            <?php if (!empty($client['address'])): ?><p><?= e($client['address']) ?></p><?php endif; ?>
            <?php if (!empty($client['city'])):    ?><p><?= e($client['city']) ?></p><?php endif; ?>
            <?php if (!empty($client['ice'])):     ?><p><span class="lbl">ICE :</span> <?= e($client['ice']) ?></p><?php endif; ?>
            <?php if (!empty($client['if'])):      ?><p><span class="lbl">IF :</span> <?= e($client['if']) ?></p><?php endif; ?>
            <?php if (!empty($client['rc'])):      ?><p><span class="lbl">RC :</span> <?= e($client['rc']) ?></p><?php endif; ?>
        </td>
    </tr></table>

    <div class="exec-items-title">Détail des prestations</div>

    <table class="exec-items-header"><tr>
        <td class="desc">Désignation</td>
        <?php if ($showQty):  ?><td class="qty">Qté</td><?php endif; ?>
        <?php if ($showUnit): ?><td class="unit">PU HT</td><?php endif; ?>
        <?php if ($showTva):  ?><td class="tva">TVA</td><?php endif; ?>
        <td class="total">Total HT</td>
    </tr></table>

    <?php foreach (($items ?? []) as $item):
        $qty   = (float)($item['quantity'] ?? 1);
        $unit  = (float)($item['unit_price'] ?? 0);
        $remise= (float)($item['discount'] ?? 0);
        $tva   = (float)($item['tva_rate'] ?? 20);
        $apresRemise = $qty * $unit - $remise;
        $rawDesc = (string)($item['description'] ?? '');
        $title = $rawDesc; $note = '';
        foreach ([' - ', ' – ', "\n"] as $sep) {
            $pos = mb_strpos($rawDesc, $sep);
            if ($pos !== false) {
                $title = trim(mb_substr($rawDesc, 0, $pos));
                $note  = trim(mb_substr($rawDesc, $pos + mb_strlen($sep)));
                break;
            }
        }
    ?>
    <table class="exec-item-card"><tr>
        <td class="desc">
            <div class="exec-desc-title"><?= e($title) ?></div>
            <?php if ($note): ?><div class="exec-desc-note"><?= e($note) ?></div><?php endif; ?>
        </td>
        <?php if ($showQty):  ?><td class="qty"><?= number_format($qty, 0) ?></td><?php endif; ?>
        <?php if ($showUnit): ?><td class="unit"><?= formatMoney($unit) ?></td><?php endif; ?>
        <?php if ($showTva):  ?><td class="tva"><?= number_format($tva, 0) ?>%</td><?php endif; ?>
        <td class="total"><?= formatMoney($apresRemise) ?></td>
    </tr></table>
    <?php endforeach; ?>

    <div class="exec-totals-zone">
    <table class="exec-totals-zone-table"><tr>
        <td class="left">
            <?php if ($paymentBlock): ?>
            <div class="exec-pay-card">
                <h3>Informations de paiement</h3>
                <?= $paymentBlock ?>
            </div>
            <?php endif; ?>
        </td>
        <td class="right">
            <table class="exec-totals">
                <tr class="line"><td>Total HT</td><td><?= formatMoney($totalHtPrem) ?></td></tr>
                <?php if ($totalRemisePrem > 0): ?>
                <tr class="line deduct"><td>Remise totale</td><td>− <?= formatMoney($totalRemisePrem) ?></td></tr>
                <?php endif; ?>
                <tr class="line"><td>TVA</td><td><?= formatMoney($totalTvaPrem) ?></td></tr>
                <tr class="ttc-line"><td>Total TTC</td><td><?= formatMoney($ttcPrem) ?></td></tr>
                <?php if ($timbrePrem > 0): ?>
                <tr class="line"><td>Timbre fiscal</td><td><?= formatMoney($timbrePrem) ?></td></tr>
                <?php endif; ?>
                <?php if ($rasTvaPrem > 0): ?>
                <tr class="line deduct"><td>Retenue TVA à la source</td><td>− <?= formatMoney($rasTvaPrem) ?></td></tr>
                <?php endif; ?>
                <?php if ($rasHtPrem > 0): ?>
                <tr class="line deduct"><td>Retenue HT 10%</td><td>− <?= formatMoney($rasHtPrem) ?></td></tr>
                <?php endif; ?>
                <tr class="net-row"><td>NET À PAYER</td><td><?= formatMoney($netPrem) ?></td></tr>
            </table>
        </td>
    </tr></table>
    </div>

    <?php if (!empty($template['show_amount_in_words']) && function_exists('numberToWordsFr')): ?>
    <div class="exec-amount-words">
        <strong>Arrêtée la présente <?= strtolower($docTitle) ?> à la somme de :</strong>
        <?= e(numberToWordsFr($netPrem)) ?> dirhams marocains<?= ($rasTvaPrem + $rasHtPrem) > 0 ? ' toutes retenues déduites' : '' ?>.
    </div>
    <?php endif; ?>

    <?php if ($legalMentions): ?>
    <div class="exec-legal">
        <strong>Mentions légales :</strong> <?= $legalMentions ?>
    </div>
    <?php endif; ?>

    <?php if (!empty($template['show_signature_block'])): ?>
    <table class="exec-sig-zone"><tr>
        <td></td>
        <td class="right">
            <div class="exec-stamp">Cachet &amp; Signature</div>
        </td>
    </tr></table>
    <?php endif; ?>

</div>

<div class="exec-footer">
    <span class="gold">◆</span> <?= e($cabinet['name'] ?? '') ?> — Expert-comptable <span class="gold">◆</span>
    <?php if (!empty($cabinet['email'])): ?> | <?= e($cabinet['email']) ?><?php endif; ?>
    <?php if (!empty($cabinet['phone'])): ?> | <?= e($cabinet['phone']) ?><?php endif; ?>
</div>

</body>
</html>
