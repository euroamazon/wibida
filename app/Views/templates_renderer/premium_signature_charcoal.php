<?php
/**
 * Template "premium_signature_charcoal" — Premium Signature (Anthracite) - VERSION COMPACTE 1 PAGE
 * Structure C : ligne dorée séparatrice, sceau circulaire, signatures formelles. Optimisé 1 page A4.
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
body { font-family: <?= $fontFamily ?>, sans-serif; font-size: 9pt; color: <?= $textColor ?>; line-height: 1.4; margin: 0; }

.sig-page { padding: 0 0 6mm; position: relative; }

/* HEADER compact */
.sig-header { padding: 9mm 13mm 4mm; text-align: center; }
.sig-monogram { width: 52pt; height: 52pt; background: <?= $primaryColor ?>; color: <?= $secondaryColor ?>; font-size: 17pt; font-weight: 800; text-align: center; vertical-align: middle; border: 1.5pt solid <?= $secondaryColor ?>; border-radius: 50%; display: inline-block; letter-spacing: 1.2pt; }
.sig-monogram-table { display: inline-table; }
.sig-monogram-table td { width: 52pt; height: 52pt; padding: 0; text-align: center; vertical-align: middle; }

.sig-brand-name { font-size: 18pt; font-weight: 700; color: <?= $primaryColor ?>; letter-spacing: 3pt; text-transform: uppercase; margin: 8pt 0 2pt 0; }
.sig-brand-tag { font-size: 8pt; color: #666; letter-spacing: 2pt; text-transform: uppercase; margin: 0; }

.sig-divider { text-align: center; margin: 7pt 0 7pt; }
.sig-divider .line { display: inline-block; width: 60pt; height: 1.5pt; background: <?= $secondaryColor ?>; vertical-align: middle; margin: 0 6pt; }
.sig-divider .diamond { color: <?= $secondaryColor ?>; font-size: 11pt; vertical-align: middle; }

/* TITRE compact */
.sig-doctitle-zone { text-align: center; margin: 0 0 9pt; }
.sig-doctitle { display: inline-block; font-size: 21pt; font-weight: 800; letter-spacing: 6pt; color: <?= $primaryColor ?>; padding: 5pt 28pt; border-top: 1.2pt solid <?= $secondaryColor ?>; border-bottom: 1.2pt solid <?= $secondaryColor ?>; }
.sig-doc-ref { font-size: 9.5pt; color: <?= $secondaryColor ?>; margin-top: 5pt; letter-spacing: 1.5pt; font-weight: 700; }
.sig-doc-date { font-size: 8pt; color: #666; margin-top: 2pt; letter-spacing: 0.4pt; }
.sig-doc-date strong { color: <?= $primaryColor ?>; }

.sig-content { padding: 0 13mm; }

/* PARTIES compact */
.sig-parties { width: 100%; margin-top: 6pt; margin-bottom: 9pt; border-collapse: collapse; }
.sig-parties td { width: 50%; vertical-align: top; padding: 6pt 12pt; }
.sig-parties td.from { border-right: 0.8pt solid <?= $secondaryColor ?>; }
.sig-party-lbl { display: inline-block; font-size: 7.5pt; text-transform: uppercase; letter-spacing: 2.5pt; color: <?= $secondaryColor ?>; font-weight: 700; margin-bottom: 5pt; padding-bottom: 2pt; border-bottom: 0.5pt solid <?= $secondaryColor ?>; }
.sig-parties strong { color: <?= $primaryColor ?>; }
.sig-parties p { margin: 1pt 0; font-size: 8.5pt; line-height: 1.4; }
.sig-parties .lbl { color: #999; font-weight: 700; font-size: 7.5pt; }

/* TABLE ITEMS compact */
.sig-items { width: 100%; border-collapse: collapse; margin: 8pt 0; }
.sig-items thead th { padding: 6pt 7pt; border-top: 1.2pt solid <?= $primaryColor ?>; border-bottom: 1.2pt solid <?= $primaryColor ?>; font-size: 7.5pt; text-transform: uppercase; letter-spacing: 1.5pt; color: <?= $primaryColor ?>; font-weight: 700; }
.sig-items tbody td { padding: 6pt 7pt; border-bottom: 0.5pt solid #dde6e6; vertical-align: top; font-size: 8.5pt; }
.sig-items tbody tr:last-child td { border-bottom: 1.2pt solid <?= $primaryColor ?>; }
.sig-cell-r { text-align: right; }
.sig-cell-c { text-align: center; }
.sig-cell-strong { font-weight: 700; color: <?= $primaryColor ?>; }
.sig-desc-title { font-weight: 700; color: <?= $primaryColor ?>; margin-bottom: 1pt; font-size: 8.5pt; }
.sig-desc-note { font-size: 7pt; color: #888; line-height: 1.3; font-style: italic; }

/* TOTAUX 2 colonnes : breakdown gauche + sceau circulaire droite */
.sig-totals-zone { width: 100%; margin-top: 11pt; border-collapse: collapse; }
.sig-totals-zone td { vertical-align: middle; padding: 0; }
.sig-totals-zone td.breakdown { width: 60%; padding-right: 13pt; }
.sig-totals-zone td.seal { width: 40%; text-align: center; }

.sig-breakdown { width: 100%; border-collapse: collapse; }
.sig-breakdown td { padding: 4pt 10pt; font-size: 8.5pt; }
.sig-breakdown tr.line td { border-bottom: 0.4pt dashed #ccc; }
.sig-breakdown td:first-child { color: #666; letter-spacing: 0.3pt; }
.sig-breakdown td:last-child { text-align: right; font-weight: 700; color: <?= $primaryColor ?>; }
.sig-breakdown .deduct td:last-child { color: #e0564a; }
.sig-breakdown .ttc-line td { padding-top: 6pt; padding-bottom: 6pt; border-top: 0.8pt solid <?= $primaryColor ?>; border-bottom: 0.8pt solid <?= $primaryColor ?>; font-size: 9.5pt; color: <?= $primaryColor ?>; }

/* SCEAU CIRCULAIRE compact */
.sig-seal-circle { width: 100pt; height: 100pt; background: <?= $primaryColor ?>; border: 3pt solid <?= $secondaryColor ?>; border-radius: 50%; display: inline-block; text-align: center; vertical-align: middle; padding: 4pt; }
.sig-seal-table { display: inline-table; }
.sig-seal-table td { width: 100pt; height: 100pt; padding: 0; text-align: center; vertical-align: middle; }
.sig-seal-lbl { font-size: 6.5pt; text-transform: uppercase; letter-spacing: 2.5pt; color: <?= $secondaryColor ?>; font-weight: 700; }
.sig-seal-amount { font-size: 14pt; font-weight: 800; color: #fff; line-height: 1.05; margin: 3pt 0 2pt; }
.sig-seal-currency { font-size: 7pt; color: <?= $secondaryColor ?>; letter-spacing: 1pt; font-weight: 600; text-transform: uppercase; }

/* AMOUNT WORDS compact */
.sig-amount-words { margin-top: 9pt; padding: 7pt 13pt; border-top: 0.8pt solid <?= $secondaryColor ?>; border-bottom: 0.8pt solid <?= $secondaryColor ?>; text-align: center; font-size: 8pt; font-style: italic; color: <?= $primaryColor ?>; line-height: 1.4; }
.sig-amount-words strong { font-style: normal; color: <?= $primaryColor ?>; }

/* PAYMENT compact */
.sig-payment { margin-top: 7pt; padding: 6pt 11pt; background: #f4f7f7; border-left: 3pt solid <?= $secondaryColor ?>; border-radius: 3pt; }
.sig-payment-title { font-size: 7.5pt; text-transform: uppercase; letter-spacing: 1.5pt; color: <?= $primaryColor ?>; font-weight: 700; margin-bottom: 3pt; }
.prem-pay-lbl { color: #888; padding: 1pt 0; font-weight: 600; width: 25%; font-size: 8pt; }
.prem-pay-val { padding: 1pt 0; color: <?= $textColor ?>; font-size: 8pt; }

/* SIGNATURE FORMELLE compact */
.sig-formal { margin-top: 11pt; }
.sig-formal-table { width: 100%; border-collapse: collapse; }
.sig-formal-table td { width: 50%; padding: 16pt 11pt 5pt; text-align: center; border-top: 0.8pt solid <?= $secondaryColor ?>; vertical-align: bottom; }
.sig-formal-lbl { font-size: 7.5pt; text-transform: uppercase; letter-spacing: 1.5pt; color: #888; font-weight: 600; margin-bottom: 2pt; }
.sig-formal-name { font-weight: 700; color: <?= $primaryColor ?>; font-size: 9pt; margin-top: 3pt; }
.sig-formal-title { font-size: 7pt; color: #999; font-style: italic; margin-top: 1pt; }

/* LEGAL compact */
.sig-legal { margin-top: 9pt; padding: 6pt 13mm; border-top: 0.8pt solid <?= $secondaryColor ?>; color: #666; font-size: 7pt; line-height: 1.4; text-align: center; letter-spacing: 0.3pt; }
.sig-legal::before { content: '◆ '; color: <?= $secondaryColor ?>; }
.sig-legal::after  { content: ' ◆'; color: <?= $secondaryColor ?>; }
.sig-legal strong { color: <?= $primaryColor ?>; }
</style>
</head>
<body>
<?= $watermarkHtml ?>

<div class="sig-page">

    <div class="sig-header">
        <?php if ($logoTag): ?>
            <div style="margin-bottom:4pt;"><?= $logoTag ?></div>
        <?php else: ?>
            <table class="sig-monogram-table"><tr><td class="sig-monogram"><?= e($monogram) ?></td></tr></table>
        <?php endif; ?>
        <h1 class="sig-brand-name"><?= e($cabinet['name'] ?? '') ?></h1>
        <p class="sig-brand-tag">— Expert-comptable &amp; Conseil fiscal —</p>

        <div class="sig-divider">
            <span class="line"></span>
            <span class="diamond">◆</span>
            <span class="line"></span>
        </div>
    </div>

    <div class="sig-doctitle-zone">
        <div class="sig-doctitle"><?= $docTitle ?></div>
        <div class="sig-doc-ref">№ <?= $docRef ?></div>
        <div class="sig-doc-date">
            <strong>Émis le :</strong> <?= $docDate ?>
            <?php if ($docDueDate): ?>&nbsp;◆&nbsp;<strong><?= $docDueLabel ?> :</strong> <?= $docDueDate ?><?php endif; ?>
        </div>
    </div>

    <div class="sig-content">

    <table class="sig-parties"><tr>
        <td class="from">
            <span class="sig-party-lbl">Émetteur</span><br>
            <p><strong><?= e($cabinet['name'] ?? '') ?></strong></p>
            <?php if (!empty($cabinet['address'])): ?><p><?= e($cabinet['address']) ?></p><?php endif; ?>
            <?php if (!empty($cabinet['city'])):    ?><p><?= e($cabinet['city']) ?></p><?php endif; ?>
            <?php if (!empty($cabinet['phone'])):   ?><p><span class="lbl">Tél :</span> <?= e($cabinet['phone']) ?></p><?php endif; ?>
            <?php if (!empty($cabinet['email'])):   ?><p><span class="lbl">Email :</span> <?= e($cabinet['email']) ?></p><?php endif; ?>
        </td>
        <td>
            <span class="sig-party-lbl">Destinataire</span><br>
            <p><strong><?= e($client['name'] ?? '') ?></strong></p>
            <?php if (!empty($client['address'])): ?><p><?= e($client['address']) ?></p><?php endif; ?>
            <?php if (!empty($client['city'])):    ?><p><?= e($client['city']) ?></p><?php endif; ?>
            <?php if (!empty($client['ice'])):     ?><p><span class="lbl">ICE :</span> <?= e($client['ice']) ?></p><?php endif; ?>
            <?php if (!empty($client['if'])):      ?><p><span class="lbl">IF :</span> <?= e($client['if']) ?></p><?php endif; ?>
            <?php if (!empty($client['rc'])):      ?><p><span class="lbl">RC :</span> <?= e($client['rc']) ?></p><?php endif; ?>
        </td>
    </tr></table>

    <table class="sig-items">
    <thead><tr>
        <th style="text-align:left;">Désignation</th>
        <?php if ($showQty):  ?><th class="sig-cell-c" style="width:8%;">Qté</th><?php endif; ?>
        <?php if ($showUnit): ?><th class="sig-cell-r" style="width:14%;">PU HT</th><?php endif; ?>
        <?php if ($showTva):  ?><th class="sig-cell-c" style="width:8%;">TVA</th><?php endif; ?>
        <?php if ($showDisc): ?><th class="sig-cell-r" style="width:10%;">Remise</th><?php endif; ?>
        <th class="sig-cell-r" style="width:14%;">Total HT</th>
    </tr></thead>
    <tbody>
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
    <tr>
        <td>
            <div class="sig-desc-title"><?= e($title) ?></div>
            <?php if ($note): ?><div class="sig-desc-note"><?= e($note) ?></div><?php endif; ?>
        </td>
        <?php if ($showQty):  ?><td class="sig-cell-c"><?= number_format($qty, 0) ?></td><?php endif; ?>
        <?php if ($showUnit): ?><td class="sig-cell-r"><?= formatMoney($unit) ?></td><?php endif; ?>
        <?php if ($showTva):  ?><td class="sig-cell-c"><?= number_format($tva, 0) ?>%</td><?php endif; ?>
        <?php if ($showDisc): ?><td class="sig-cell-r"><?= $remise > 0 ? formatMoney($remise) : '—' ?></td><?php endif; ?>
        <td class="sig-cell-r sig-cell-strong"><?= formatMoney($apresRemise) ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
    </table>

    <table class="sig-totals-zone"><tr>
        <td class="breakdown">
            <table class="sig-breakdown">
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
                <tr class="line deduct"><td>Retenue TVA</td><td>− <?= formatMoney($rasTvaPrem) ?></td></tr>
                <?php endif; ?>
                <?php if ($rasHtPrem > 0): ?>
                <tr class="line deduct"><td>Retenue HT 10%</td><td>− <?= formatMoney($rasHtPrem) ?></td></tr>
                <?php endif; ?>
            </table>
        </td>
        <td class="seal">
            <table class="sig-seal-table"><tr><td class="sig-seal-circle">
                <div class="sig-seal-lbl">Net à payer</div>
                <div class="sig-seal-amount"><?= number_format($netPrem, 0, ',', ' ') ?></div>
                <div class="sig-seal-currency">MAD</div>
            </td></tr></table>
        </td>
    </tr></table>

    <?php if (!empty($template['show_amount_in_words']) && function_exists('numberToWordsFr')): ?>
    <div class="sig-amount-words">
        <strong>Arrêtée la présente <?= strtolower($docTitle) ?> à la somme de :</strong>
        <?= e(numberToWordsFr($netPrem)) ?> dirhams marocains<?= ($rasTvaPrem + $rasHtPrem) > 0 ? ' toutes retenues déduites' : '' ?>.
    </div>
    <?php endif; ?>

    <?php if ($paymentBlock): ?>
    <div class="sig-payment">
        <div class="sig-payment-title">Informations de paiement</div>
        <?= $paymentBlock ?>
    </div>
    <?php endif; ?>

    <?php if (!empty($template['show_signature_block'])): ?>
    <div class="sig-formal">
    <table class="sig-formal-table"><tr>
        <td>
            <div class="sig-formal-lbl"><?= $isQuote ? 'Bon pour accord' : 'Reçu et accepté' ?></div>
            <div class="sig-formal-name">Le client</div>
            <div class="sig-formal-title">(date, signature, cachet)</div>
        </td>
        <td>
            <div class="sig-formal-lbl">Cachet &amp; Signature</div>
            <div class="sig-formal-name"><?= e($cabinet['name'] ?? '') ?></div>
            <div class="sig-formal-title">L'expert-comptable</div>
        </td>
    </tr></table>
    </div>
    <?php endif; ?>

    </div>

    <?php if ($legalMentions): ?>
    <div class="sig-legal">
        <strong><?= e($cabinet['name'] ?? '') ?></strong> — <?= $legalMentions ?>
    </div>
    <?php endif; ?>

</div>

</body>
</html>
