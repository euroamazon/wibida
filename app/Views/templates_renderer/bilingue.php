<?php
/**
 * Template "bilingue" — Bilingue FR/AR
 * Mentions en arabe en sus, idéal clients arabophones.
 *
 * Note technique : mPDF gère bien l'arabe avec font dejavusans.
 * On préfère donc forcer cette font-family pour ce template.
 */
include __DIR__ . '/_common.php';
$fontFamily = 'dejavusans'; // Force pour bon rendu arabe
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title><?= e($docTitle) . ' ' . $docRef ?></title>
<style>
@page { margin: 14mm 14mm; }
body { font-family: <?= $fontFamily ?>, sans-serif; font-size: 9pt; color: <?= $textColor ?>; line-height: 1.45; margin: 0; }

.bil-head { padding: 14pt 0; border-bottom: 2pt solid <?= $primaryColor ?>; margin-bottom: 14pt; }
.bil-head table { width: 100%; }
.bil-head td { vertical-align: top; }
.bil-head td.left { width: 50%; }
.bil-head td.right { width: 50%; text-align: right; direction: rtl; }
.bil-brand-fr { font-size: 16pt; font-weight: 700; color: <?= $primaryColor ?>; letter-spacing: 0.5pt; }
.bil-brand-ar { font-size: 16pt; font-weight: 700; color: <?= $primaryColor ?>; }
.bil-tag-fr { font-size: 8pt; color: <?= $secondaryColor ?>; text-transform: uppercase; letter-spacing: 2pt; margin-top: 3pt; }
.bil-tag-ar { font-size: 9pt; color: <?= $secondaryColor ?>; margin-top: 3pt; }

.bil-doctitle { background: <?= $primaryColor ?>; color: #fff; padding: 10pt 14pt; margin-bottom: 14pt; }
.bil-doctitle table { width: 100%; }
.bil-doctitle td { vertical-align: middle; }
.bil-doctitle .fr { font-size: 13pt; font-weight: 700; letter-spacing: 3pt; }
.bil-doctitle .ar { font-size: 14pt; font-weight: 700; text-align: right; direction: rtl; }
.bil-doctitle .ref { color: <?= $secondaryColor ?>; font-size: 11pt; text-align: center; font-weight: 600; }

.bil-meta { width: 100%; margin-bottom: 14pt; border-collapse: collapse; }
.bil-meta td { padding: 6pt 10pt; border: 0.5pt solid <?= $primaryColor ?>; width: 25%; font-size: 8pt; }
.bil-meta strong { color: <?= $primaryColor ?>; display: block; font-size: 7.5pt; text-transform: uppercase; letter-spacing: 1pt; margin-bottom: 2pt; }
.bil-meta .ar-lbl { color: <?= $secondaryColor ?>; font-size: 8pt; }

.bil-parties { width: 100%; border-collapse: collapse; margin-bottom: 14pt; }
.bil-parties td { width: 50%; vertical-align: top; padding: 10pt 12pt; }
.bil-parties td.from { background: #f4f7f7; border-left: 3pt solid <?= $primaryColor ?>; }
.bil-parties td.to   { background: #f4f7f7; border-left: 3pt solid <?= $secondaryColor ?>; }
.bil-party-lbl { font-size: 7.5pt; text-transform: uppercase; letter-spacing: 2pt; font-weight: 700; margin-bottom: 6pt; }
.bil-party-lbl .ar { font-size: 9pt; margin-left: 8pt; letter-spacing: 0; }
.bil-parties td.from .bil-party-lbl { color: <?= $primaryColor ?>; }
.bil-parties td.to   .bil-party-lbl { color: <?= $secondaryColor ?>; }

.bil-items { width: 100%; border-collapse: collapse; margin-bottom: 14pt; }
.bil-items thead th { background: <?= $primaryColor ?>; color: #fff; padding: 7pt 8pt; font-size: 8pt; font-weight: 600; }
.bil-items thead th .ar { display: block; font-size: 8.5pt; color: <?= $secondaryColor ?>; margin-top: 2pt; font-weight: 600; }
.bil-items tbody td { padding: 7pt 8pt; border-bottom: 0.5pt solid #dde6e6; }
.bil-items tbody tr:nth-child(even) td { background: #f4f7f7; }

.bil-totals { width: 280pt; margin-left: auto; margin-bottom: 14pt; border-collapse: collapse; }
.bil-totals td { padding: 6pt 12pt; }
.bil-totals tr.line td { border-bottom: 0.5pt dotted #ccc; }
.bil-totals .lbl { color: #555; }
.bil-totals .lbl .ar { color: <?= $secondaryColor ?>; margin-right: 6pt; font-size: 9pt; }
.bil-totals .amt { text-align: right; font-weight: 600; }
.bil-totals .grand td { background: <?= $primaryColor ?>; color: #fff; padding: 11pt 12pt; font-size: 11pt; font-weight: 700; }
.bil-totals .grand .lbl { color: #fff; }
.bil-totals .grand .lbl .ar { color: <?= $secondaryColor ?>; }
.bil-totals .grand .amt { color: <?= $secondaryColor ?>; }

.bil-words { padding: 10pt 12pt; background: #f4f7f7; border-left: 3pt solid <?= $secondaryColor ?>; margin: 12pt 0; font-size: 9pt; }
.bil-words .fr { display: block; margin-bottom: 4pt; }
.bil-words .ar { display: block; direction: rtl; text-align: right; font-size: 9.5pt; color: <?= $primaryColor ?>; }
.bil-words strong { color: <?= $primaryColor ?>; }

.bil-terms { padding: 10pt 12pt; margin-top: 12pt; border: 1pt solid #cdd8d8; font-size: 8.5pt; line-height: 1.55; }
.bil-terms-title { font-weight: 700; color: <?= $primaryColor ?>; font-size: 9pt; text-transform: uppercase; letter-spacing: 1pt; margin-bottom: 5pt; }

.bil-signature { width: 100%; margin: 20pt 0 8pt; border-collapse: collapse; }
.bil-signature td { width: 50%; padding: 26pt 12pt 6pt; text-align: center; border-top: 1pt solid <?= $secondaryColor ?>; font-size: 8.5pt; color: #555; }
.bil-signature td .ar { display: block; color: <?= $primaryColor ?>; font-size: 9pt; margin-top: 2pt; }

.bil-legal { background: <?= $primaryColor ?>; color: #fff; padding: 8pt 14pt; margin-top: 14pt; font-size: 7.5pt; text-align: center; letter-spacing: 0.4pt; }
</style>
</head>
<body>
<?= $watermarkHtml ?>

<div class="bil-head">
<table><tr>
    <td class="left">
        <?php if ($showLogoInHeader && $logoTag): ?><div style="margin-bottom:5pt;"><?= $logoTag ?></div><?php endif; ?>
        <?php if ($showCabinetName): ?><div class="bil-brand-fr"><?= e($cabinet['name'] ?? '') ?></div><?php endif; ?>
        <?php if ($showTagline): ?><div class="bil-tag-fr"><?= e($tagline) ?></div><?php endif; ?>
    </td>
    <td class="right">
        <?php if ($showCabinetName): ?><div class="bil-brand-ar"><?= e($cabinet['name'] ?? '') ?></div><?php endif; ?>
        <?php if ($showTagline): ?><div class="bil-tag-ar">مكتب الخبرة المحاسباتية</div><?php endif; ?>
    </td>
</tr></table>
</div>

<div class="bil-doctitle">
<table><tr>
    <td class="fr"><?= $docTitle ?></td>
    <td class="ref">N° <?= $docRef ?> · <?= $docTitleAr ?> رقم <?= $docRef ?></td>
    <td class="ar"><?= $docTitleAr ?></td>
</tr></table>
</div>

<table class="bil-meta">
<tr>
    <td>
        <strong>Date / التاريخ</strong>
        <?= $docDate ?>
    </td>
    <?php if ($docDueDate): ?>
    <td>
        <strong><?= $docDueLabel ?> / <?= $isQuote ? 'الصلاحية' : 'تاريخ الاستحقاق' ?></strong>
        <?= $docDueDate ?>
    </td>
    <?php endif; ?>
    <?php if (!empty($cabinet['ice'])): ?>
    <td>
        <strong>ICE émetteur / المعرف الموحد</strong>
        <?= e($cabinet['ice']) ?>
    </td>
    <?php endif; ?>
    <?php if (!empty($client['ice'])): ?>
    <td>
        <strong>ICE client / المعرف الموحد للزبون</strong>
        <?= e($client['ice']) ?>
    </td>
    <?php endif; ?>
</tr>
</table>

<table class="bil-parties"><tr>
    <td class="from">
        <div class="bil-party-lbl">Émetteur <span class="ar">المُصدِر</span></div>
        <?= $cabinetBlock ?>
    </td>
    <td class="to">
        <div class="bil-party-lbl">Destinataire <span class="ar">المرسل إليه</span></div>
        <?= $clientBlock ?>
    </td>
</tr></table>

<table class="bil-items">
<thead><tr>
    <th style="text-align:left;">
        Description
        <span class="ar">الوصف</span>
    </th>
    <?php if ($showQty):  ?><th style="width:55pt;text-align:center;">Qté <span class="ar">الكمية</span></th><?php endif; ?>
    <?php if ($showUnit): ?><th style="width:75pt;text-align:right;">P.U. HT <span class="ar">السعر</span></th><?php endif; ?>
    <?php if ($showDisc): ?><th style="width:55pt;text-align:right;">Remise <span class="ar">تخفيض</span></th><?php endif; ?>
    <?php if ($showTva):  ?><th style="width:50pt;text-align:center;">TVA <span class="ar">ض.ق.م</span></th><?php endif; ?>
    <th style="width:80pt;text-align:right;">Total HT <span class="ar">المجموع</span></th>
</tr></thead>
<tbody><?= $itemsRows ?></tbody>
</table>

<table class="bil-totals">
    <tr class="line"><td class="lbl">Sous-total HT <span class="ar">المجموع قبل الضريبة</span></td><td class="amt"><?= formatMoney($totalHt) ?></td></tr>
    <?php if ($totalRemise > 0): ?><tr class="line"><td class="lbl">Remise <span class="ar">تخفيض</span></td><td class="amt">− <?= formatMoney($totalRemise) ?></td></tr><?php endif; ?>
    <tr class="line"><td class="lbl">TVA <span class="ar">الضريبة على القيمة المضافة</span></td><td class="amt"><?= formatMoney($totalTva) ?></td></tr>
    <?php if ($timbre > 0): ?><tr class="line"><td class="lbl">Timbre fiscal <span class="ar">الطابع الضريبي</span></td><td class="amt"><?= formatMoney($timbre) ?></td></tr><?php endif; ?>
    <?php if ($ras > 0): ?><tr class="line"><td class="lbl">Retenue à la source <span class="ar">الاقتطاع من المنبع</span></td><td class="amt">− <?= formatMoney($ras) ?></td></tr><?php endif; ?>
    <tr class="grand"><td class="lbl">NET À PAYER <span class="ar">المبلغ الصافي للأداء</span></td><td class="amt"><?= formatMoney($net) ?></td></tr>
</table>

<?php if (!empty($template['show_amount_in_words']) && function_exists('numberToWordsFr')): ?>
<div class="bil-words">
    <span class="fr">Arrêté à la somme de : <strong><?= e(numberToWordsFr($net)) ?> dirhams</strong></span>
    <span class="ar">حُدّد المبلغ في : <strong><?= number_format($net, 2, ',', ' ') ?> درهم</strong></span>
</div>
<?php endif; ?>

<?php if ($footerText): ?>
<div class="bil-terms">
    <div class="bil-terms-title"><?= $isQuote ? 'Conditions d\'acceptation / شروط القبول' : 'Conditions de paiement / شروط الأداء' ?></div>
    <?= $footerText ?>
</div>
<?php endif; ?>

<?php if (!empty($template['show_signature_block'])): ?>
<table class="bil-signature"><tr>
    <td>
        Signature & cachet émetteur
        <span class="ar">توقيع وختم المُصدِر</span>
    </td>
    <td>
        <?= $isQuote ? 'Bon pour accord' : 'Reçu et accepté' ?>
        <span class="ar"><?= $isQuote ? 'موافقة الزبون' : 'تم استلامه وقبوله' ?></span>
    </td>
</tr></table>
<?php endif; ?>

<?php if ($legalMentions): ?>
<div class="bil-legal"><?= $legalMentions ?></div>
<?php endif; ?>

</body>
</html>
