<!-- Dashboard KPI Facturation -->
<?php
$periodOptions = [
    'month'    => 'Mois en cours',
    'quarter'  => 'Trimestre en cours',
    '12months' => '12 derniers mois',
    'year'     => 'Année en cours',
];
$currentPeriod = input('period', '12months');
?>

<div class="bc">
    <a href="/mes-taches">🏠</a><span class="sep">/</span>
    <a href="/facturation">Facturation</a><span class="sep">/</span>
    <span class="cur">Dashboard KPI</span>
</div>

<!-- Onglets -->
<div class="ptabs">
    <button class="ptab" onclick="location.href='/facturation?tab=factures'">Factures</button>
    <button class="ptab" onclick="location.href='/facturation?tab=devis'">Devis</button>
    <button class="ptab" onclick="location.href='/facturation?tab=paiements'">Paiements</button>
    <button class="ptab" onclick="location.href='/facturation?tab=relances'">Relances</button>
    <button class="ptab" onclick="location.href='/facturation/recurring'">🔄 Récurrences</button>
    <button class="ptab on" onclick="location.href='/facturation/kpi'">📊 KPI</button>
    <button class="ptab" onclick="location.href='/facturation/pipeline'">🎯 Pipeline</button>
    <button class="ptab" onclick="location.href='/facturation/export'">📤 Export</button>
</div>

<!-- Sélecteur période -->
<div style="display:flex;gap:8px;align-items:center;margin-bottom:18px;flex-wrap:wrap;">
    <span style="color:#666;font-size:.9rem;">Période :</span>
    <?php foreach ($periodOptions as $key => $label): ?>
    <a href="/facturation/kpi?period=<?= e($key) ?>"
       style="padding:6px 14px;background:<?= $currentPeriod === $key ? 'var(--navy)' : '#f4f7f7' ?>;color:<?= $currentPeriod === $key ? 'white' : '#555' ?>;border-radius:6px;text-decoration:none;font-size:.85rem;font-weight:500;">
       <?= e($label) ?>
    </a>
    <?php endforeach; ?>
    <span style="margin-left:auto;color:#888;font-size:.85rem;"><?= e($periodLabel) ?></span>
</div>

<!-- KPI Cards -->
<div style="display:grid;grid-template-columns:repeat(4, 1fr);gap:14px;margin-bottom:20px;">
    <?php
    $cards = [
        ['icon' => '💰', 'label' => 'CA Total', 'value' => $kpis['ca_total'], 'var' => $kpis['var_total'], 'color' => '#e0a82e'],
        ['icon' => '✅', 'label' => 'Encaissé', 'value' => $kpis['ca_paid'], 'var' => $kpis['var_paid'], 'color' => '#15663f'],
        ['icon' => '⏳', 'label' => 'En attente', 'value' => $kpis['ca_pending'], 'var' => null, 'color' => '#c98a1e'],
        ['icon' => '⚠️', 'label' => 'En retard', 'value' => $kpis['ca_overdue'], 'var' => null, 'color' => '#e0564a'],
    ];
    foreach ($cards as $card):
    ?>
    <div style="background:#fff;border-radius:10px;padding:18px;box-shadow:0 1px 2px rgba(0,0,0,.06);border-left:4px solid <?= $card['color'] ?>;">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;">
            <div>
                <div style="color:#888;font-size:.78rem;text-transform:uppercase;letter-spacing:.5px;font-weight:600;"><?= $card['icon'] ?> <?= e($card['label']) ?></div>
                <div style="color:var(--navy);font-size:1.3rem;font-weight:bold;margin-top:6px;"><?= formatMoney($card['value']) ?></div>
                <?php if ($card['var'] !== null): ?>
                <div style="font-size:.78rem;margin-top:4px;color:<?= $card['var'] >= 0 ? '#15663f' : '#e0564a' ?>;">
                    <?= $card['var'] >= 0 ? '↑' : '↓' ?> <?= abs($card['var']) ?>% vs période préc.
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Stats secondaires -->
<div style="display:grid;grid-template-columns:repeat(4, 1fr);gap:14px;margin-bottom:20px;">
    <div style="background:#fff;border-radius:10px;padding:14px;box-shadow:0 1px 2px rgba(0,0,0,.06);">
        <div style="color:#888;font-size:.78rem;text-transform:uppercase;">📊 Factures émises</div>
        <div style="color:var(--navy);font-size:1.4rem;font-weight:bold;margin-top:4px;"><?= (int)$kpis['invoices_count'] ?></div>
    </div>
    <div style="background:#fff;border-radius:10px;padding:14px;box-shadow:0 1px 2px rgba(0,0,0,.06);">
        <div style="color:#888;font-size:.78rem;text-transform:uppercase;">↩ Avoirs émis</div>
        <div style="color:#a8447a;font-size:1.4rem;font-weight:bold;margin-top:4px;"><?= (int)$kpis['credits_count'] ?></div>
    </div>
    <div style="background:#fff;border-radius:10px;padding:14px;box-shadow:0 1px 2px rgba(0,0,0,.06);">
        <div style="color:#888;font-size:.78rem;text-transform:uppercase;">👥 Clients actifs</div>
        <div style="color:var(--navy);font-size:1.4rem;font-weight:bold;margin-top:4px;"><?= (int)$kpis['clients_count'] ?></div>
    </div>
    <div style="background:#fff;border-radius:10px;padding:14px;box-shadow:0 1px 2px rgba(0,0,0,.06);">
        <div style="color:#888;font-size:.78rem;text-transform:uppercase;">⏱ Délai moy. paiement</div>
        <div style="color:var(--navy);font-size:1.4rem;font-weight:bold;margin-top:4px;"><?= number_format($avgDelay, 1) ?> j</div>
    </div>
</div>

<!-- Graphique évolution mensuelle -->
<div style="background:#fff;border-radius:10px;padding:20px;margin-bottom:20px;box-shadow:0 1px 2px rgba(0,0,0,.06);">
    <h3 style="margin:0 0 14px;color:var(--navy);font-size:1rem;">📈 Évolution mensuelle</h3>
    <canvas id="chart-monthly" style="max-height:300px;"></canvas>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">

    <!-- Top clients -->
    <div id="section-topclients" style="background:#fff;border-radius:10px;padding:20px;box-shadow:0 1px 2px rgba(0,0,0,.06);">
        <h3 style="margin:0 0 14px;color:var(--navy);font-size:1rem;">🏆 Top Clients (<?= (int)($totalTopClients ?? count($topClients)) ?>)</h3>
        <?php if (empty($topClients)): ?>
        <p style="color:#888;font-style:italic;">Aucune donnée pour cette période.</p>
        <?php else: ?>
        <table style="width:100%;border-collapse:collapse;font-size:.88rem;">
            <thead>
                <tr style="border-bottom:2px solid #eaf0f0;color:#666;">
                    <th style="text-align:left;padding:8px 6px;">#</th>
                    <th style="text-align:left;padding:8px 6px;">Client</th>
                    <th style="text-align:center;padding:8px 6px;">Factures</th>
                    <th style="text-align:right;padding:8px 6px;">CA</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $startIndex = isset($paginationTopClients) ? $paginationTopClients->offset() : 0;
                foreach ($topClients as $i => $c): ?>
                <tr style="border-bottom:1px solid #eaf0f0;">
                    <td style="padding:8px 6px;color:#888;"><?= $startIndex + $i + 1 ?></td>
                    <td style="padding:8px 6px;"><?= e($c['name']) ?></td>
                    <td style="padding:8px 6px;text-align:center;"><?= (int)$c['invoices_count'] ?></td>
                    <td style="padding:8px 6px;text-align:right;font-weight:600;color:var(--navy);"><?= formatMoney($c['ca']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php if (isset($paginationTopClients)): ?>
            <?= $paginationTopClients->render('/facturation/kpi') ?>
        <?php endif; ?>
        <?php endif; ?>
    </div>

    <!-- Répartition par TVA -->
    <div id="section-tva" style="background:#fff;border-radius:10px;padding:20px;box-shadow:0 1px 2px rgba(0,0,0,.06);">
        <h3 style="margin:0 0 14px;color:var(--navy);font-size:1rem;">🏷️ Répartition par TVA (<?= (int)($totalByTva ?? count($byTva)) ?>)</h3>
        <?php if (empty($byTva)): ?>
        <p style="color:#888;font-style:italic;">Aucune donnée.</p>
        <?php else: ?>
        <canvas id="chart-tva" style="max-height:200px;"></canvas>
        <table style="width:100%;border-collapse:collapse;font-size:.85rem;margin-top:10px;">
            <thead>
                <tr style="border-bottom:2px solid #eaf0f0;color:#666;">
                    <th style="text-align:left;padding:6px;">Taux</th>
                    <th style="text-align:right;padding:6px;">Base HT</th>
                    <th style="text-align:right;padding:6px;">TVA</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($byTva as $row): ?>
                <tr style="border-bottom:1px solid #eaf0f0;">
                    <td style="padding:6px;"><?= number_format((float)$row['tva_rate'], 0) ?>%</td>
                    <td style="padding:6px;text-align:right;"><?= formatMoney($row['base_ht']) ?></td>
                    <td style="padding:6px;text-align:right;font-weight:600;"><?= formatMoney($row['tva']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php if (isset($paginationByTva)): ?>
            <?= $paginationByTva->render('/facturation/kpi') ?>
        <?php endif; ?>
        <?php endif; ?>
    </div>

    <!-- Top dossiers -->
    <div id="section-topdossiers" style="background:#fff;border-radius:10px;padding:20px;box-shadow:0 1px 2px rgba(0,0,0,.06);">
        <h3 style="margin:0 0 14px;color:var(--navy);font-size:1rem;">📁 Top Dossiers (<?= (int)($totalTopDossiers ?? count($topDossiers)) ?>)</h3>
        <?php if (empty($topDossiers)): ?>
        <p style="color:#888;font-style:italic;">Aucune donnée.</p>
        <?php else: ?>
        <table style="width:100%;border-collapse:collapse;font-size:.88rem;">
            <thead>
                <tr style="border-bottom:2px solid #eaf0f0;color:#666;">
                    <th style="text-align:left;padding:6px;">Dossier</th>
                    <th style="text-align:center;padding:6px;">Factures</th>
                    <th style="text-align:right;padding:6px;">CA</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($topDossiers as $d): ?>
                <tr style="border-bottom:1px solid #eaf0f0;">
                    <td style="padding:6px;">
                        <strong><?= e($d['ref']) ?></strong> — <?= e(mb_strimwidth($d['label'], 0, 30, '…')) ?>
                    </td>
                    <td style="padding:6px;text-align:center;"><?= (int)$d['invoices_count'] ?></td>
                    <td style="padding:6px;text-align:right;font-weight:600;"><?= formatMoney($d['ca']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php if (isset($paginationTopDossiers)): ?>
            <?= $paginationTopDossiers->render('/facturation/kpi') ?>
        <?php endif; ?>
        <?php endif; ?>
    </div>

    <!-- Répartition par statut + recouvrement -->
    <div style="background:#fff;border-radius:10px;padding:20px;box-shadow:0 1px 2px rgba(0,0,0,.06);">
        <h3 style="margin:0 0 14px;color:var(--navy);font-size:1rem;">📑 Statuts & Recouvrement</h3>

        <div style="background:#f4f7f7;border-radius:6px;padding:14px;margin-bottom:12px;">
            <div style="font-size:.85rem;color:#888;text-transform:uppercase;">Taux de recouvrement</div>
            <div style="font-size:1.8rem;font-weight:bold;color:<?= $recoveryRate >= 80 ? '#15663f' : ($recoveryRate >= 50 ? '#c98a1e' : '#e0564a') ?>;">
                <?= number_format($recoveryRate, 1) ?>%
            </div>
            <div style="font-size:.78rem;color:#888;">% factures payées sur la période</div>
        </div>

        <?php if (!empty($byStatus)): ?>
        <h4 style="margin:14px 0 8px;color:#666;font-size:.85rem;text-transform:uppercase;">Par statut</h4>
        <table style="width:100%;font-size:.85rem;">
            <?php
            $statusLabels = [
                'brouillon' => ['Brouillon', '#666'],
                'envoyee'   => ['Envoyée', '#c98a1e'],
                'payee'     => ['Payée', '#15663f'],
                'partielle' => ['Partielle', '#155059'],
                'impayee'   => ['Impayée', '#b8392f'],
                'annulee'   => ['Annulée', '#999'],
            ];
            foreach ($byStatus as $row):
                $info = $statusLabels[$row['status']] ?? [$row['status'], '#666'];
            ?>
            <tr>
                <td style="padding:5px 0;"><span style="color:<?= $info[1] ?>;font-weight:600;"><?= e($info[0]) ?></span></td>
                <td style="text-align:center;padding:5px 0;color:#888;"><?= (int)$row['count'] ?></td>
                <td style="text-align:right;padding:5px 0;font-weight:600;"><?= formatMoney($row['ca']) ?></td>
            </tr>
            <?php endforeach; ?>
        </table>
        <?php endif; ?>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<script>
// Évolution mensuelle
const monthlyData = <?= json_encode($monthly, JSON_UNESCAPED_UNICODE) ?>;
const ctxMonthly = document.getElementById('chart-monthly');
if (ctxMonthly && monthlyData.length > 0) {
    new Chart(ctxMonthly, {
        type: 'bar',
        data: {
            labels: monthlyData.map(m => m.month_label),
            datasets: [
                {
                    label: 'CA total (MAD)',
                    data: monthlyData.map(m => parseFloat(m.ca)),
                    backgroundColor: '#e0a82e',
                    borderRadius: 4,
                },
                {
                    label: 'Encaissé (MAD)',
                    data: monthlyData.map(m => parseFloat(m.paid)),
                    backgroundColor: '#15663f',
                    borderRadius: 4,
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom' } },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { callback: v => v.toLocaleString('fr-FR') + ' MAD' }
                }
            }
        }
    });
}

// Répartition TVA (camembert)
const tvaData = <?= json_encode($byTva, JSON_UNESCAPED_UNICODE) ?>;
const ctxTva = document.getElementById('chart-tva');
if (ctxTva && tvaData.length > 0) {
    const colors = ['#e0a82e', '#0b2b2f', '#2d7fb8', '#15663f', '#c98a1e', '#999'];
    new Chart(ctxTva, {
        type: 'doughnut',
        data: {
            labels: tvaData.map(t => 'TVA ' + parseFloat(t.tva_rate).toFixed(0) + '%'),
            datasets: [{
                data: tvaData.map(t => parseFloat(t.base_ht)),
                backgroundColor: colors,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'right', labels: { font: { size: 11 } } } }
        }
    });
}
</script>
