<?php
/**
 * Template "premium_corporate_emerald" — Premium Corporate (Émeraude) - VERSION COMPACTE 1 PAGE
 * Structure A : Header 2 cartes + table items + paiement/totaux 2 colonnes.
 * Optimisé pour tenir sur 1 page A4 avec 3-6 items.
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

.prem-page { padding: 0 0 8mm; position: relative; }
.prem-top-accent { height: 7pt; background: <?= $primaryColor ?>; }
.prem-content { padding: 9mm 13mm 0; }

/* HEADER compact */
.prem-header { width: 100%; padding-bottom: 9pt; border-bottom: 0.6pt solid <?= $borderColor ?>; }
.prem-header td { vertical-align: top; }
.prem-header .brand-cell { width: 60%; }
.prem-header .title-cell { width: 40%; text-align: right; }

.prem-monogram { width: 46pt; height: 46pt; background: <?= $primaryColor ?>; color: #fff; font-size: 15pt; font-weight: 700; text-align: center; vertical-align: middle; border-radius: 8pt; display: inline-block; }
.prem-monogram-table { display: inline-table; }
.prem-monogram-table td { width: 46pt; height: 46pt; padding: 0; text-align: center; vertical-align: middle; }

.prem-brand-text { display: inline-block; vertical-align: middle; padding-left: 9pt; }
.prem-brand-name { font-size: 13pt; font-weight: 700; color: <?= $primaryColor ?>; letter-spacing: 0.4pt; text-transform: uppercase; margin: 0; }
.prem-brand-tag { color: #7e9094; font-size: 7.5pt; line-height: 1.4; margin: 3pt 0 0 0; }

.prem-doc-title { font-size: 22pt; font-weight: 700; color: <?= $primaryColor ?>; letter-spacing: 2.5pt; margin: 2pt 0; line-height: 1; }
.prem-status { display: inline-block; background: <?= $primaryLight ?>; color: <?= $primaryColor ?>; padding: 3pt 8pt; border-radius: 10pt; font-weight: 700; font-size: 7.5pt; margin-top: 2pt; }

/* SECTION : 2 cards compactes */
.prem-section-grid { width: 100%; margin-top: 10pt; border-collapse: separate; border-spacing: 8pt 0; }
.prem-section-grid td { width: 50%; vertical-align: top; padding: 0; }
.prem-card { background: <?= $primaryLight ?>; border: 0.6pt solid <?= $borderColor ?>; border-radius: 6pt; padding: 9pt 11pt; }
.prem-card h2 { margin: 0 0 6pt 0; font-size: 8pt; text-transform: uppercase; color: <?= $primaryColor ?>; letter-spacing: 0.8pt; padding-bottom: 4pt; border-bottom: 0.6pt solid <?= $borderColor ?>; font-weight: 700; }
.prem-card p { margin: 1pt 0; line-height: 1.4; font-size: 8.5pt; }
.prem-card strong { color: <?= $primaryColor ?>; }
.prem-card .lbl { color: #7e9094; font-weight: 700; }

.prem-meta-table { width: 100%; border-collapse: collapse; }
.prem-meta-table td { padding: 1pt 0; vertical-align: top; font-size: 8.5pt; }
.prem-meta-table td:first-child { color: #7e9094; font-weight: 700; width: 42%; }

/* TABLE ITEMS compact */
.prem-items { width: 100%; border-collapse: collapse; margin-top: 12pt; }
.prem-items thead th { background: <?= $primaryColor ?>; color: #fff; padding: 6pt 7pt; text-align: left; font-size: 7.5pt; text-transform: uppercase; letter-spacing: 0.5pt; font-weight: 600; }
.prem-items tbody td { padding: 6pt 7pt; border-bottom: 0.5pt solid <?= $borderColor ?>; vertical-align: top; }
.prem-items tbody tr[data-zebra="even"] td { background: <?= $primaryUltralight ?>; }
.prem-cell-r { text-align: right; }
.prem-cell-c { text-align: center; }
.prem-cell-strong { font-weight: 700; color: <?= $primaryColor ?>; }
.prem-desc-title { font-weight: 700; color: <?= $primaryColor ?>; margin-bottom: 1pt; font-size: 8.5pt; }
.prem-desc-note { font-size: 7pt; color: #7e9094; line-height: 1.3; }

/* BOTTOM SECTION compact */
.prem-bottom { width: 100%; margin-top: 12pt; border-collapse: separate; border-spacing: 12pt 0; }
.prem-bottom td { vertical-align: top; }
.prem-bottom .pay-cell { width: 54%; }
.prem-bottom .totals-cell { width: 46%; }

.prem-pay-card { border-left: 3pt solid <?= $primaryColor ?>; background: <?= $primaryLight ?>; padding: 8pt 10pt; border-radius: 4pt; }
.prem-pay-card h3 { margin: 0 0 5pt 0; color: <?= $primaryColor ?>; font-size: 8.5pt; text-transform: uppercase; letter-spacing: 0.5pt; font-weight: 700; }
.prem-pay-lbl { color: #7e9094; padding: 2pt 0; font-weight: 600; width: 28%; font-size: 8pt; }
.prem-pay-val { padding: 2pt 0; font-weight: 600; color: <?= $textColor ?>; font-size: 8pt; }

.prem-totals { width: 100%; border-collapse: collapse; }
.prem-totals td { padding: 4pt 7pt; border-bottom: 0.4pt solid <?= $borderColor ?>; font-size: 8.5pt; }
.prem-totals td:first-child { color: #7e9094; }
.prem-totals td:last-child { text-align: right; font-weight: 700; color: <?= $primaryColor ?>; }
.prem-totals .deduct td:last-child { color: #b8392f; }
.prem-totals .net-row td { background: <?= $primaryColor ?>; color: #fff !important; font-size: 11pt; padding: 8pt 7pt; border-bottom: 0; }
.prem-totals .net-row td:last-child { color: <?= $secondaryColor ?> !important; }

/* AMOUNT IN WORDS compact */
.prem-amount-words { margin-top: 9pt; background: #fdf3dd; border: 0.6pt solid #f2c14e; color: #c98a1e; padding: 6pt 10pt; border-radius: 5pt; line-height: 1.35; font-size: 8pt; }

/* LEGAL compact */
.prem-legal { margin-top: 9pt; padding-top: 6pt; border-top: 0.5pt solid <?= $borderColor ?>; color: #7e9094; font-size: 7pt; line-height: 1.4; }
.prem-legal strong { color: <?= $primaryColor ?>; }

/* SIGNATURE compact */
.prem-sig-zone { width: 100%; margin-top: 10pt; }
.prem-sig-zone td { width: 50%; vertical-align: bottom; }
.prem-sig-zone td.right { text-align: center; }
.prem-stamp { width: 110pt; height: 42pt; border: 1.2pt dashed #b6c4c4; border-radius: 7pt; display: inline-block; line-height: 42pt; color: #7e9094; font-size: 8pt; margin-bottom: 3pt; }

/* FOOTER compact */
.prem-footer { padding: 5pt 13mm; margin-top: 9pt; border-top: 0.5pt solid <?= $borderColor ?>; color: #7e9094; font-size: 7pt; text-align: center; line-height: 1.35; }
</style>
</head>
<body>
<?= $watermarkHtml ?>

<div class="prem-page">
    <div class="prem-top-accent"></div>

    <div class="prem-content">

        <!-- HEADER -->
        <table class="prem-header"><tr>
            <td class="brand-cell">
                <?php if ($logoTag): ?>
                    <?= $logoTag ?>
                    <div class="prem-brand-text">
                        <h1 class="prem-brand-name"><?= e($cabinet['name'] ?? '') ?></h1>
                        <p class="prem-brand-tag">
                            Expert-comptable &amp; Conseil fiscal<br>
                            <?= !empty($cabinet['city']) ? e($cabinet['city']) . ', Maroc' : 'Maroc' ?><br>
                            <?php if (!empty($cabinet['email'])): ?><?= e($cabinet['email']) ?><?php endif; ?>
                            <?php if (!empty($cabinet['phone'])): ?> | <?= e($cabinet['phone']) ?><?php endif; ?>
                        </p>
                    </div>
                <?php else: ?>
                    <table class="prem-monogram-table"><tr><td class="prem-monogram"><?= e($monogram) ?></td></tr></table>
                    <div class="prem-brand-text">
                        <h1 class="prem-brand-name"><?= e($cabinet['name'] ?? '') ?></h1>
                        <p class="prem-brand-tag">
                            Expert-comptable &amp; Conseil fiscal<br>
                            <?= !empty($cabinet['city']) ? e($cabinet['city']) . ', Maroc' : 'Maroc' ?><br>
                            <?php if (!empty($cabinet['email'])): ?><?= e($cabinet['email']) ?><?php endif; ?>
                            <?php if (!empty($cabinet['phone'])): ?> | <?= e($cabinet['phone']) ?><?php endif; ?>
                        </p>
                    </div>
                <?php endif; ?>
            </td>
            <td class="title-cell">
                <div class="prem-doc-title"><?= $docTitle ?></div>
                <div class="prem-status">Honoraires professionnels</div>
            </td>
        </tr></table>

        <!-- 2 CARTES : Facturé à / Détails -->
        <table class="prem-section-grid"><tr>
            <td>
                <div class="prem-card">
                    <h2>Facturé à</h2>
                    <p><strong><?= e($client['name'] ?? '') ?></strong></p>
                    <?php if (!empty($client['address'])): ?><p><?= e($client['address']) ?></p><?php endif; ?>
                    <?php if (!empty($client['city'])):    ?><p><?= e($client['city']) ?></p><?php endif; ?>
                    <?php if (!empty($client['ice'])):     ?><p><span class="lbl">ICE :</span> <?= e($client['ice']) ?></p><?php endif; ?>
                    <?php if (!empty($client['if'])):      ?><p><span class="lbl">IF :</span> <?= e($client['if']) ?></p><?php endif; ?>
                    <?php if (!empty($client['rc'])):      ?><p><span class="lbl">RC :</span> <?= e($client['rc']) ?></p><?php endif; ?>
                </div>
            </td>
            <td>
                <div class="prem-card">
                    <h2>Détails <?= strtolower($docTitle) ?></h2>
                    <table class="prem-meta-table">
                        <tr><td>N° <?= strtolower($docTitle) ?></td><td><strong><?= $docRef ?></strong></td></tr>
                        <tr><td>Date</td><td><?= $docDate ?></td></tr>
                        <?php if ($docDueDate): ?>
                        <tr><td><?= $docDueLabel ?></td><td><?= $docDueDate ?></td></tr>
                        <?php endif; ?>
                        <?php if (!empty($doc['period'])): ?>
                        <tr><td>Période</td><td><?= e($doc['period']) ?></td></tr>
                        <?php endif; ?>
                    </table>
                </div>
            </td>
        </tr></table>

        <!-- TABLE ITEMS -->
        <table class="prem-items">
        <thead><tr>
            <th style="width:48%;">Désignation</th>
            <?php if ($showQty):  ?><th class="prem-cell-c" style="width:8%;">Qté</th><?php endif; ?>
            <?php if ($showUnit): ?><th class="prem-cell-r" style="width:14%;">PU HT</th><?php endif; ?>
            <?php if ($showTva):  ?><th class="prem-cell-r" style="width:8%;">TVA</th><?php endif; ?>
            <?php if ($showDisc): ?><th class="prem-cell-r" style="width:10%;">Remise</th><?php endif; ?>
            <th class="prem-cell-r" style="width:14%;">Total HT</th>
        </tr></thead>
        <tbody><?= $itemsRowsPremium ?></tbody>
        </table>

        <!-- BOTTOM : Paiement + Totaux -->
        <table class="prem-bottom"><tr>
            <td class="pay-cell">
                <?php if ($paymentBlock): ?>
                <div class="prem-pay-card">
                    <h3>Informations de paiement</h3>
                    <?= $paymentBlock ?>
                </div>
                <?php endif; ?>
            </td>
            <td class="totals-cell">
                <table class="prem-totals">
                    <tr><td>Total HT</td><td><?= formatMoney($totalHtPrem) ?></td></tr>
                    <?php if ($totalRemisePrem > 0): ?>
                    <tr class="deduct"><td>Remise totale</td><td>− <?= formatMoney($totalRemisePrem) ?></td></tr>
                    <?php endif; ?>
                    <tr><td>TVA</td><td><?= formatMoney($totalTvaPrem) ?></td></tr>
                    <tr><td>Total TTC</td><td><?= formatMoney($ttcPrem) ?></td></tr>
                    <?php if ($timbrePrem > 0): ?>
                    <tr><td>Timbre fiscal</td><td><?= formatMoney($timbrePrem) ?></td></tr>
                    <?php endif; ?>
                    <?php if ($rasTvaPrem > 0): ?>
                    <tr class="deduct"><td>Retenue TVA à la source</td><td>− <?= formatMoney($rasTvaPrem) ?></td></tr>
                    <?php endif; ?>
                    <?php if ($rasHtPrem > 0): ?>
                    <tr class="deduct"><td>Retenue HT 10%</td><td>− <?= formatMoney($rasHtPrem) ?></td></tr>
                    <?php endif; ?>
                    <tr class="net-row"><td>Net à payer</td><td><?= formatMoney($netPrem) ?></td></tr>
                </table>
            </td>
        </tr></table>

        <!-- MONTANT EN LETTRES -->
        <?php if (!empty($template['show_amount_in_words']) && function_exists('numberToWordsFr')): ?>
        <div class="prem-amount-words">
            <strong>Arrêtée la présente <?= strtolower($docTitle) ?> à la somme de :</strong>
            <?= e(numberToWordsFr($netPrem)) ?> dirhams marocains<?= ($rasTvaPrem + $rasHtPrem) > 0 ? ' toutes retenues déduites' : '' ?>.
        </div>
        <?php endif; ?>

        <!-- MENTIONS LÉGALES -->
        <?php if ($legalMentions): ?>
        <div class="prem-legal">
            <strong><?= e($cabinet['name'] ?? '') ?> :</strong> <?= $legalMentions ?>
        </div>
        <?php endif; ?>

        <!-- SIGNATURE -->
        <?php if (!empty($template['show_signature_block'])): ?>
        <table class="prem-sig-zone"><tr>
            <td></td>
            <td class="right">
                <div class="prem-stamp">Cachet &amp; Signature</div>
            </td>
        </tr></table>
        <?php endif; ?>

    </div>

    <!-- FOOTER -->
    <div class="prem-footer">
        <?= e($cabinet['name'] ?? '') ?> — Expert-comptable<?= !empty($cabinet['city']) ? ' — ' . e($cabinet['city']) : '' ?>
        <?php if (!empty($cabinet['email'])): ?> | <?= e($cabinet['email']) ?><?php endif; ?>
        <?php if (!empty($cabinet['phone'])): ?> | <?= e($cabinet['phone']) ?><?php endif; ?>
    </div>

</div>

</body>
</html>
