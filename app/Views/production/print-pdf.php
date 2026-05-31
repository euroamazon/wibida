<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Production — <?= e($session['dossier_ref'] ?? '') ?> — <?= e($periodLabel) ?></title>
<style>
    * { box-sizing: border-box; }
    body {
        font-family: 'Helvetica', Arial, sans-serif;
        font-size: 10pt;
        color: #155059;
        background: #fff;
        margin: 20px;
        line-height: 1.4;
    }
    .page-header {
        border-bottom: 3px solid #e0a82e;
        padding-bottom: 12px;
        margin-bottom: 20px;
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
    }
    .page-header h1 {
        margin: 0;
        color: #155059;
        font-size: 18pt;
    }
    .page-header .cabinet {
        text-align: right;
        color: #666;
        font-size: 9pt;
    }
    .meta-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 10px 30px;
        margin-bottom: 20px;
        padding: 10px 15px;
        background: #f4f7f7;
        border-left: 4px solid #e0a82e;
    }
    .meta-item strong { color: #155059; display: inline-block; min-width: 120px; }

    h2 {
        color: #155059;
        font-size: 13pt;
        margin: 25px 0 10px 0;
        padding-bottom: 5px;
        border-bottom: 2px solid #e0a82e;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 15px;
        font-size: 9pt;
    }
    th {
        background: #155059;
        color: #fff;
        padding: 7px 5px;
        text-align: left;
        font-weight: 600;
        font-size: 8.5pt;
    }
    th.num { text-align: right; }
    td {
        padding: 6px 5px;
        border-bottom: 1px solid #dde6e6;
    }
    td.num { text-align: right; font-variant-numeric: tabular-nums; }
    tr:nth-child(even) td { background: #f4f7f7; }
    tfoot tr td {
        background: #fdf3dd !important;
        font-weight: 700;
        border-top: 2px solid #e0a82e;
        border-bottom: none;
    }

    .synthese {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 10px;
        margin-top: 20px;
    }
    .synthese-card {
        padding: 12px;
        border-radius: 6px;
        border: 1px solid #dde6e6;
    }
    .synthese-card .label { font-size: 9pt; color: #666; margin-bottom: 4px; }
    .synthese-card .value { font-size: 14pt; font-weight: 700; color: #155059; }
    .synthese-card.ventes { background: #e6f1f9; border-color: #a9d0ec; }
    .synthese-card.ventes .value { color: #2d7fb8; }
    .synthese-card.achats { background: #fdf3dd; border-color: #f2c14e; }
    .synthese-card.achats .value { color: #c98a1e; }
    .synthese-card.payer { background: #fce9e7; border-color: #f0a59d; }
    .synthese-card.payer .value { color: #e0564a; }
    .synthese-card.credit { background: #e6f6ef; border-color: #8fe0bb; }
    .synthese-card.credit .value { color: #1f9d6b; }

    .footer {
        margin-top: 30px;
        padding-top: 15px;
        border-top: 1px solid #ddd;
        font-size: 8pt;
        color: #999;
        display: flex;
        justify-content: space-between;
    }
    .signature-block {
        margin-top: 40px;
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 50px;
    }
    .signature-box {
        border-top: 1px solid #666;
        padding-top: 5px;
        text-align: center;
        font-size: 9pt;
        color: #666;
    }

    .no-print { display: block; }

    @media print {
        body { margin: 10mm; font-size: 9pt; }
        .no-print { display: none !important; }
        table { page-break-inside: avoid; }
        h2 { page-break-after: avoid; }
        .synthese { page-break-inside: avoid; }
    }
    .print-toolbar {
        position: fixed; top: 10px; right: 10px;
        background: #155059; color: #fff; padding: 10px 16px;
        border-radius:10px; box-shadow: 0 2px 10px rgba(0,0,0,.2);
        font-size: 10pt;
        z-index: 999;
    }
    .print-toolbar button {
        background: #e0a82e; color: #155059; border: 0;
        padding: 6px 14px; border-radius:6px; cursor: pointer;
        font-weight: 700; margin-left: 8px;
    }
</style>
</head>
<body>

<!-- Barre d'outils pour imprimer (cachée à l'impression) -->
<div class="print-toolbar no-print">
    📄 Prêt à imprimer
    <button onclick="window.print()">🖨️ Imprimer / PDF</button>
    <button onclick="window.close()" style="background:#555;color:#fff;">Fermer</button>
</div>

<!-- En-tête -->
<div class="page-header">
    <div>
        <h1>📊 État Production</h1>
        <div style="color:#666;font-size:11pt;margin-top:4px;"><?= e($periodLabel) ?> — <?= e($session['client_name'] ?? '') ?></div>
    </div>
    <div class="cabinet">
        <strong><?= e($session['cabinet_name'] ?? 'Cabinet') ?></strong><br>
        Édité le <?= date('d/m/Y à H:i') ?>
    </div>
</div>

<!-- Méta -->
<div class="meta-grid">
    <div class="meta-item"><strong>Client :</strong> <?= e($session['client_name'] ?? '—') ?></div>
    <div class="meta-item"><strong>ICE :</strong> <?= e($session['client_ice'] ?? '—') ?></div>
    <div class="meta-item"><strong>Dossier :</strong> <?= e($session['dossier_ref'] ?? '—') ?></div>
    <div class="meta-item"><strong>Période :</strong> <?= e($periodLabel) ?></div>
</div>

<!-- Synthèse TVA -->
<h2>💰 Synthèse TVA</h2>
<div class="synthese">
    <div class="synthese-card ventes">
        <div class="label">TVA collectée (Ventes)</div>
        <div class="value"><?= number_format($totalTvaV, 2, ',', ' ') ?> MAD</div>
    </div>
    <div class="synthese-card achats">
        <div class="label">TVA déductible (Achats)</div>
        <div class="value"><?= number_format($totalTvaA, 2, ',', ' ') ?> MAD</div>
    </div>
    <div class="synthese-card <?= $tvaPayer >= 0 ? 'payer' : 'credit' ?>">
        <div class="label"><?= $tvaPayer >= 0 ? 'TVA à décaisser' : 'Crédit de TVA' ?></div>
        <div class="value"><?= number_format(abs($tvaPayer), 2, ',', ' ') ?> MAD</div>
    </div>
</div>

<!-- Tableau Ventes -->
<?php if (!empty($entries['ventes'])): ?>
<h2>📤 Ventes (<?= count($entries['ventes']) ?> lignes)</h2>
<table>
    <thead>
        <tr>
            <th style="width:30px;">#</th>
            <th style="width:80px;">Date</th>
            <th>Client</th>
            <th style="width:100px;">ICE</th>
            <th style="width:90px;">Réf. Fact.</th>
            <th class="num" style="width:80px;">HT (MAD)</th>
            <th class="num" style="width:50px;">TVA %</th>
            <th class="num" style="width:80px;">TVA (MAD)</th>
            <th class="num" style="width:85px;">TTC (MAD)</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($entries['ventes'] as $i => $e): ?>
        <tr>
            <td><?= $i + 1 ?></td>
            <td><?= !empty($e['date_piece']) && $e['date_piece'] !== '0000-00-00' ? date('d/m/Y', strtotime($e['date_piece'])) : '' ?></td>
            <td><?= e($e['tiers'] ?? '') ?></td>
            <td style="font-family:monospace;font-size:8pt;"><?= e($e['tiers_ice'] ?? '') ?></td>
            <td><?= e($e['reference'] ?? '') ?></td>
            <td class="num"><?= number_format((float)$e['montant_ht'], 2, ',', ' ') ?></td>
            <td class="num"><?= (float)$e['taux_tva'] ?>%</td>
            <td class="num"><?= number_format((float)$e['montant_tva'], 2, ',', ' ') ?></td>
            <td class="num"><?= number_format((float)$e['montant_ttc'], 2, ',', ' ') ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
    <tfoot>
        <tr>
            <td colspan="5" style="text-align:right;">TOTAL VENTES :</td>
            <td class="num"><?= number_format($totalHtV, 2, ',', ' ') ?></td>
            <td></td>
            <td class="num"><?= number_format($totalTvaV, 2, ',', ' ') ?></td>
            <td class="num"><?= number_format($totalTtcV, 2, ',', ' ') ?></td>
        </tr>
    </tfoot>
</table>
<?php endif; ?>

<!-- Tableau Achats -->
<?php if (!empty($entries['achats'])): ?>
<h2>📥 Achats (<?= count($entries['achats']) ?> lignes)</h2>
<table>
    <thead>
        <tr>
            <th style="width:30px;">#</th>
            <th style="width:80px;">Date</th>
            <th>Fournisseur</th>
            <th style="width:100px;">ICE</th>
            <th style="width:90px;">Réf. Fact.</th>
            <th class="num" style="width:80px;">HT (MAD)</th>
            <th class="num" style="width:50px;">TVA %</th>
            <th class="num" style="width:80px;">TVA (MAD)</th>
            <th class="num" style="width:85px;">TTC (MAD)</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($entries['achats'] as $i => $e): ?>
        <tr>
            <td><?= $i + 1 ?></td>
            <td><?= !empty($e['date_piece']) && $e['date_piece'] !== '0000-00-00' ? date('d/m/Y', strtotime($e['date_piece'])) : '' ?></td>
            <td><?= e($e['tiers'] ?? '') ?></td>
            <td style="font-family:monospace;font-size:8pt;"><?= e($e['tiers_ice'] ?? '') ?></td>
            <td><?= e($e['reference'] ?? '') ?></td>
            <td class="num"><?= number_format((float)$e['montant_ht'], 2, ',', ' ') ?></td>
            <td class="num"><?= (float)$e['taux_tva'] ?>%</td>
            <td class="num"><?= number_format((float)$e['montant_tva'], 2, ',', ' ') ?></td>
            <td class="num"><?= number_format((float)$e['montant_ttc'], 2, ',', ' ') ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
    <tfoot>
        <tr>
            <td colspan="5" style="text-align:right;">TOTAL ACHATS :</td>
            <td class="num"><?= number_format($totalHtA, 2, ',', ' ') ?></td>
            <td></td>
            <td class="num"><?= number_format($totalTvaA, 2, ',', ' ') ?></td>
            <td class="num"><?= number_format($totalTtcA, 2, ',', ' ') ?></td>
        </tr>
    </tfoot>
</table>
<?php endif; ?>

<!-- Signatures -->
<div class="signature-block">
    <div class="signature-box">Cabinet comptable</div>
    <div class="signature-box">Client</div>
</div>

<!-- Footer -->
<div class="footer">
    <div>Document généré par CabExpert — <?= e($session['cabinet_name'] ?? '') ?></div>
    <div>Page 1 / 1</div>
</div>

</body>
</html>
