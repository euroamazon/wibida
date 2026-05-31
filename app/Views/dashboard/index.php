<!-- Dashboard avec graphiques + respect des permissions -->
<div class="bc">
    <a href="/mes-taches">🏠</a><span class="sep">/</span><span class="cur">Tableau de bord</span>
</div>

<!-- Info si utilisateur junior : données filtrées -->
<?php if ($shouldFilter && $canKpiCards): ?>
<div style="background:#e6f1f9;border-left:4px solid #2d7fb8;border-radius:6px;padding:10px 14px;margin-bottom:15px;font-size:.85rem;color:#155059;">
    ℹ️ Vue personnalisée : les statistiques affichées correspondent uniquement à <strong>vos missions et tâches</strong>.
</div>
<?php endif; ?>

<!-- KPI Cards (si permission) -->
<?php if ($canKpiCards): ?>
<div class="stats4">
    <div class="scard c-gold">
        <div class="sval"><?= $totalDossiers ?></div>
        <div class="slbl">
            <?= $shouldFilter ? 'Mes dossiers' : 'Dossiers actifs' ?>
            <?php if (!empty($kpiTrends['dossiers_current_month'])): ?>
                <span style="color:var(--success);font-size:.75rem;">
                    +<?= $kpiTrends['dossiers_current_month'] ?> ce mois
                </span>
            <?php endif; ?>
        </div>
    </div>
    <div class="scard c-ok">
        <div class="sval"><?= $totalMissions ?></div>
        <div class="slbl"><?= $shouldFilter ? 'Mes missions' : 'Missions' ?></div>
    </div>
    <div class="scard c-warn">
        <div class="sval"><?= $tachesActives ?></div>
        <div class="slbl"><?= $shouldFilter ? 'Mes tâches actives' : 'Tâches actives' ?></div>
    </div>
    <div class="scard c-bad">
        <div class="sval"><?= $tachesRetard ?></div>
        <div class="slbl">En retard</div>
    </div>
</div>
<?php endif; ?>

<!-- Row 1 : CA + Statuts factures (selon permissions) -->
<?php if ($canRevenueChart || $canInvoiceStatus): ?>
<div class="two-col" style="margin-top:20px;">

    <?php if ($canRevenueChart && $chartRevenue): ?>
    <div class="card">
        <div class="ch">
            <span class="ctitle">📈 Évolution du chiffre d'affaires</span>
            <?php if (isset($kpiTrends['revenue_trend'])): ?>
                <span style="font-size:.85rem;color:<?= $kpiTrends['revenue_trend'] >= 0 ? 'var(--success)' : 'var(--danger)' ?>;font-weight:600;">
                    <?= $kpiTrends['revenue_trend'] >= 0 ? '↑' : '↓' ?>
                    <?= abs($kpiTrends['revenue_trend']) ?>% vs mois dernier
                </span>
            <?php endif; ?>
        </div>
        <div class="cb">
            <div style="position:relative;height:280px;">
                <canvas id="chartRevenue"></canvas>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($canInvoiceStatus && $chartInvoiceStatus): ?>
    <div class="card">
        <div class="ch"><span class="ctitle">🍩 Statuts des factures</span></div>
        <div class="cb">
            <?php if (empty($chartInvoiceStatus['data'])): ?>
                <div class="empty"><div class="ei">📄</div><p>Aucune facture</p></div>
            <?php else: ?>
                <div style="position:relative;height:280px;">
                    <canvas id="chartInvoiceStatus"></canvas>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

</div>
<?php endif; ?>

<!-- Row 2 : Tâches trend + Top collaborateurs (selon permissions) -->
<?php if ($canTasksTrend || $canTopCollaborateurs): ?>
<div class="two-col" style="margin-top:20px;">

    <?php if ($canTasksTrend && $chartTasksTrend): ?>
    <div class="card">
        <div class="ch">
            <span class="ctitle">✅ Activité hebdomadaire des tâches</span>
            <?php if ($shouldFilter): ?><span style="font-size:.75rem;color:var(--text-light);">(vos tâches)</span><?php endif; ?>
        </div>
        <div class="cb">
            <div style="position:relative;height:240px;">
                <canvas id="chartTasksTrend"></canvas>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($canTopCollaborateurs && $chartTopCollaborateurs): ?>
    <div class="card">
        <div class="ch"><span class="ctitle">👥 Top collaborateurs (heures ce mois)</span></div>
        <div class="cb">
            <?php if (empty($chartTopCollaborateurs['data'])): ?>
                <div class="empty"><div class="ei">👥</div><p>Aucune saisie de temps ce mois</p></div>
            <?php else: ?>
                <div style="position:relative;height:240px;">
                    <canvas id="chartTopCollaborateurs"></canvas>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

</div>
<?php endif; ?>

<!-- Row 3 : Workload + Activity (selon permissions) -->
<div class="two-col" style="margin-top:20px;">

    <?php if ($canWorkload): ?>
    <div class="card">
        <div class="ch"><span class="ctitle">⚖️ Charge des collaborateurs (tâches actives)</span></div>
        <div class="cb">
            <?php if (empty($workload)): ?>
                <div class="empty"><div class="ei">👥</div><p>Aucun collaborateur</p></div>
            <?php else: ?>
                <?php
                    $maxTasks = 1;
                    foreach ($workload as $w) {
                        if ($w['task_count'] > $maxTasks) $maxTasks = $w['task_count'];
                    }
                ?>
                <?php foreach ($workload as $w):
                    $pct = $maxTasks > 0 ? round(($w['task_count'] / $maxTasks) * 100) : 0;
                    if ($pct > 80)      { $color = 'var(--danger)'; }
                    elseif ($pct > 60)  { $color = 'var(--warn)'; }
                    else                { $color = 'var(--success)'; }
                ?>
                <div class="cb-wrap">
                    <div class="cb-lbl">
                        <span><?= e($w['first_name'] . ' ' . $w['last_name']) ?></span>
                        <span><?= $w['task_count'] ?> tâches</span>
                    </div>
                    <div class="cb-track">
                        <div class="cb-fill" style="width:<?= $pct ?>%;background:<?= $color ?>;"></div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Activité récente : toujours visible -->
    <div class="card" id="section-activity" <?= !$canWorkload ? 'style="grid-column: 1 / -1;"' : '' ?>>
        <div class="ch"><span class="ctitle">🔔 Activité récente</span></div>
        <div class="cb">
            <?php if (empty($recentActivity)): ?>
                <div class="empty"><div class="ei">🔔</div><p>Aucune activité récente</p></div>
            <?php else: ?>
                <?php foreach ($recentActivity as $act): ?>
                <div style="margin-bottom:6px;display:flex;align-items:flex-start;gap:8px;">
                    <span style="font-size:14px;">🔵</span>
                    <div>
                        <div style="font-size:13px;font-weight:500;">
                            <?= e(($act['first_name'] ?? '') . ' ' . ($act['last_name'] ?? '')) ?>
                            — <?= e($act['action']) ?>
                            <?php if (!empty($act['entity_type'])): ?>
                                <span style="color:var(--muted);">(<?= e($act['entity_type']) ?>)</span>
                            <?php endif; ?>
                        </div>
                        <div style="font-size:11px;color:var(--muted);"><?= formatDate($act['created_at']) ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php if (!empty($paginationActivity)): ?>
                    <?= $paginationActivity->render('/dashboard') ?>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Prochaines échéances fiscales (toujours visible) -->
<?php if (!empty($upcomingEvents) || (!empty($paginationEvents) && $paginationEvents->total > 0)): ?>
<div class="card card-flush" style="margin-top:20px;" id="section-events">
    <div class="ch"><span class="ctitle">📆 Prochaines échéances (30 jours)</span></div>
    <?php if (!empty($upcomingEvents)): ?>
    <table>
        <thead>
            <tr><th>Type</th><th>Titre</th><th>Date</th></tr>
        </thead>
        <tbody>
            <?php foreach ($upcomingEvents as $ev): ?>
            <tr>
                <td><?= statusBadge(strtoupper(e($ev['type'])), $ev['type'] === 'tva' ? 'info' : ($ev['type'] === 'is' ? 'purple' : 'warn')) ?></td>
                <td><strong><?= e($ev['title']) ?></strong></td>
                <td><?= formatDate($ev['date']) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
    <?php if (!empty($paginationEvents)): ?>
        <div style="padding:0 16px;">
            <?= $paginationEvents->render('/dashboard') ?>
        </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- Chart.js CDN + initialisation -->
<?php if ($canRevenueChart || $canInvoiceStatus || $canTasksTrend || $canTopCollaborateurs): ?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const NAVY = '#0b2b2f', GOLD = '#e0a82e', SUCCESS = '#1f9d6b', DANGER = '#e0564a';
    Chart.defaults.font.family = "-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif";
    Chart.defaults.font.size = 12;
    Chart.defaults.color = '#666';

    <?php if ($canRevenueChart && $chartRevenue): ?>
    const ctxRevenue = document.getElementById('chartRevenue');
    if (ctxRevenue) new Chart(ctxRevenue, {
        type: 'line',
        data: {
            labels: <?= json_encode($chartRevenue['labels']) ?>,
            datasets: [
                { label: 'Année courante', data: <?= json_encode($chartRevenue['current']) ?>,
                  borderColor: NAVY, backgroundColor: NAVY + '20', fill: true, tension: 0.3, borderWidth: 2, pointRadius: 3 },
                { label: 'Année précédente', data: <?= json_encode($chartRevenue['previous']) ?>,
                  borderColor: GOLD, borderDash: [5, 5], backgroundColor: 'transparent', fill: false, tension: 0.3, borderWidth: 2, pointRadius: 2 }
            ]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom' },
                tooltip: { callbacks: { label: ctx => ctx.dataset.label + ': ' + new Intl.NumberFormat('fr-MA').format(ctx.parsed.y) + ' DH' } }
            },
            scales: { y: { beginAtZero: true, ticks: { callback: v => v >= 1000 ? (v/1000)+'k' : v } } }
        }
    });
    <?php endif; ?>

    <?php if ($canInvoiceStatus && $chartInvoiceStatus && !empty($chartInvoiceStatus['data'])): ?>
    const ctxInvoiceStatus = document.getElementById('chartInvoiceStatus');
    if (ctxInvoiceStatus) new Chart(ctxInvoiceStatus, {
        type: 'doughnut',
        data: {
            labels: <?= json_encode($chartInvoiceStatus['labels']) ?>,
            datasets: [{
                data: <?= json_encode($chartInvoiceStatus['data']) ?>,
                backgroundColor: <?= json_encode($chartInvoiceStatus['colors']) ?>,
                borderWidth: 2, borderColor: '#fff'
            }]
        },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
    });
    <?php endif; ?>

    <?php if ($canTasksTrend && $chartTasksTrend): ?>
    const ctxTasksTrend = document.getElementById('chartTasksTrend');
    if (ctxTasksTrend) new Chart(ctxTasksTrend, {
        type: 'bar',
        data: {
            labels: <?= json_encode($chartTasksTrend['labels']) ?>,
            datasets: [
                { label: 'Complétées', data: <?= json_encode($chartTasksTrend['completed']) ?>, backgroundColor: SUCCESS, borderRadius: 4 },
                { label: 'En retard', data: <?= json_encode($chartTasksTrend['overdue']) ?>, backgroundColor: DANGER, borderRadius: 4 }
            ]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom' } },
            scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
        }
    });
    <?php endif; ?>

    <?php if ($canTopCollaborateurs && $chartTopCollaborateurs && !empty($chartTopCollaborateurs['data'])): ?>
    const ctxTopCollab = document.getElementById('chartTopCollaborateurs');
    if (ctxTopCollab) new Chart(ctxTopCollab, {
        type: 'bar',
        data: {
            labels: <?= json_encode($chartTopCollaborateurs['labels']) ?>,
            datasets: [{ label: 'Heures travaillées', data: <?= json_encode($chartTopCollaborateurs['data']) ?>, backgroundColor: GOLD, borderRadius: 4 }]
        },
        options: {
            indexAxis: 'y', responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { x: { beginAtZero: true, ticks: { callback: v => v + 'h' } } }
        }
    });
    <?php endif; ?>
});
</script>
<?php endif; ?>
