<?php
/**
 * Dashboard Plateforme Super Admin — version Pro.
 * Variables : $kpis, $mrrTrend, $acquisitionsTrend, $planDistribution,
 *             $topMRR, $trialExpiring, $mostEngaged, $alerts, $subscriptionEvents
 */

// Helper inline pour delta visuel
$deltaPill = function(float $pct, string $unit = '%'): string {
    $color = $pct > 0 ? '#1f9d6b' : ($pct < 0 ? '#e0564a' : '#9aa9ab');
    $arrow = $pct > 0 ? '↗' : ($pct < 0 ? '↘' : '→');
    $sign  = $pct > 0 ? '+' : '';
    return '<span style="color:' . $color . ';font-weight:700;font-size:.78rem;">'
         . $arrow . ' ' . $sign . number_format($pct, 1, ',', ' ') . $unit
         . '</span>';
};

// Couleurs plans pour donut
$planColors = [
    'starter'    => '#9aa9ab',
    'pro'        => '#22808f',
    'enterprise' => '#e0a82e',
];
$fallbackColors = ['#1f9d6b', '#e0a82e', '#e0564a', '#9a78e0', '#34a6b3', '#c75da0'];

// MRR mini-chart : trouver max pour proportionner
$mrrMax = 0.0;
foreach ($mrrTrend as $p) $mrrMax = max($mrrMax, (float)$p['mrr']);
$acqMax = 0;
foreach ($acquisitionsTrend as $p) $acqMax = max($acqMax, (int)$p['count']);

// Compte total alertes
$totalAlerts = count($alerts['fatal_errors_24h'])
             + count($alerts['quota_exceeded'])
             + count($alerts['inactive_30d'])
             + count($alerts['trials_expiring_7d']);
?>

<style>
/* ============== Layout général Dashboard Pro ============== */
.dp-wrap { max-width: 1500px; margin: 0 auto; }

.dp-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 18px;
}
.dp-header h1 {
    margin: 0;
    color: #0b2b2f;
    font-size: 1.6rem;
    font-weight: 700;
}
.dp-header .sub {
    color: #7e9094;
    font-size: .88rem;
    margin-top: 4px;
}
.dp-period-badge {
    background: #155059;
    color: #fff;
    padding: 6px 12px;
    border-radius:10px;
    font-size: .82rem;
    font-weight: 600;
}

/* ============== KPI cards ============== */
.dp-kpis {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 14px;
    margin-bottom: 18px;
}
.dp-kpi {
    background: linear-gradient(135deg, #fff 0%, #f4f7f7 100%);
    border-radius:14px;
    padding: 18px 20px;
    box-shadow: 0 2px 6px rgba(0,0,0,.06);
    position: relative;
    overflow: hidden;
}
.dp-kpi::before {
    content: '';
    position: absolute;
    top: 0; right: 0;
    width: 4px; height: 100%;
    background: var(--kpi-accent, #155059);
}
.dp-kpi.mrr  { --kpi-accent: #1f9d6b; }
.dp-kpi.arr  { --kpi-accent: #e0a82e; }
.dp-kpi.act  { --kpi-accent: #155059; }
.dp-kpi.acq  { --kpi-accent: #9a78e0; }

.dp-kpi-icon {
    font-size: 1.8rem;
    line-height: 1;
    margin-bottom: 6px;
    opacity: .9;
}
.dp-kpi-label {
    font-size: .72rem;
    color: #7e9094;
    text-transform: uppercase;
    letter-spacing: .04em;
    font-weight: 700;
    margin-bottom: 4px;
}
.dp-kpi-value {
    font-size: 1.85rem;
    font-weight: 700;
    color: #0b2b2f;
    line-height: 1.1;
    margin-bottom: 4px;
}
.dp-kpi-foot {
    font-size: .78rem;
    color: #7e9094;
    display: flex;
    align-items: center;
    gap: 6px;
}

/* ============== Graphiques ============== */
.dp-charts {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 14px;
    margin-bottom: 18px;
}
@media (max-width: 1100px) { .dp-charts { grid-template-columns: 1fr; } }

.dp-chart-card {
    background: #fff;
    border-radius: 10px;
    padding: 16px 20px;
    box-shadow: 0 2px 6px rgba(0,0,0,.06);
}
.dp-chart-card h3 {
    margin: 0 0 12px;
    color: #155059;
    font-size: 1rem;
    font-weight: 700;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.dp-chart-card h3 .sub-title {
    font-size: .72rem;
    color: #9aa9ab;
    font-weight: 500;
}

.line-chart {
    height: 180px;
    position: relative;
    margin: 8px 0 6px;
}
.line-chart svg { width: 100%; height: 100%; display: block; }
.line-chart .gridline { stroke: #eaf0f0; stroke-width: 1; }
.line-chart .axis-text { fill: #9aa9ab; font-size: 10px; }
.line-chart .data-line {
    fill: none;
    stroke: #1f9d6b;
    stroke-width: 2.5;
    stroke-linejoin: round;
    stroke-linecap: round;
}
.line-chart .data-area {
    fill: url(#area-gradient);
    opacity: .15;
}
.line-chart .data-point {
    fill: #1f9d6b;
    stroke: #fff;
    stroke-width: 2;
    cursor: pointer;
    transition: r .15s;
}
.line-chart .data-point:hover { r: 6; }

.bar-chart {
    height: 180px;
    display: grid;
    grid-template-columns: repeat(12, 1fr);
    gap: 4px;
    align-items: end;
    padding: 8px 0;
}
.bar-wrap {
    position: relative;
    height: 100%;
    display: flex;
    flex-direction: column;
    justify-content: flex-end;
}
.bar-wrap .bar {
    background: linear-gradient(to top, #155059 0%, #22808f 100%);
    border-radius:6px 3px 0 0;
    min-height: 2px;
    transition: opacity .15s;
}
.bar-wrap.acq .bar { background: linear-gradient(to top, #9a78e0 0%, #b89ae8 100%); }
.bar-wrap:hover .bar { opacity: .8; }
.bar-wrap .lbl {
    text-align: center;
    font-size: .65rem;
    color: #9aa9ab;
    margin-top: 4px;
}
.bar-wrap .tip {
    position: absolute;
    top: -22px;
    left: 50%;
    transform: translateX(-50%);
    background: #155059;
    color: #fff;
    padding: 2px 6px;
    border-radius:6px;
    font-size: .68rem;
    font-weight: 700;
    opacity: 0;
    transition: opacity .15s;
    white-space: nowrap;
    pointer-events: none;
}
.bar-wrap:hover .tip { opacity: 1; }

/* Donut chart */
.donut-wrap {
    display: grid;
    grid-template-columns: 200px 1fr;
    gap: 18px;
    align-items: center;
}
@media (max-width: 600px) { .donut-wrap { grid-template-columns: 1fr; } }
.donut-svg { width: 200px; height: 200px; margin: 0 auto; }
.donut-legend { display: flex; flex-direction: column; gap: 7px; }
.donut-legend-item {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: .85rem;
    color: #5a6b6e;
}
.donut-legend-item .dot { width: 12px; height: 12px; border-radius: 50%; flex-shrink: 0; }
.donut-legend-item .lbl { flex: 1; font-weight: 600; }
.donut-legend-item .val { color: #155059; font-weight: 700; }
.donut-legend-item .sub { color: #9aa9ab; font-size: .76rem; }

/* Funnel statuts */
.funnel-row {
    display: grid;
    grid-template-columns: 100px 1fr 60px;
    gap: 10px;
    align-items: center;
    padding: 8px 0;
    border-bottom: 1px solid #eaf0f0;
}
.funnel-row:last-child { border-bottom: 0; }
.funnel-row .lbl { font-weight: 700; font-size: .85rem; }
.funnel-row .bar-c { background: #eaf0f0; border-radius: 6px; height: 20px; overflow: hidden; }
.funnel-row .bar-c .bar {
    height: 100%;
    border-radius: 6px;
    transition: width .5s cubic-bezier(.4,0,.2,1);
}
.funnel-row .nb { text-align: right; font-weight: 700; color: #0b2b2f; font-size: .9rem; }

/* ============== Top cabinets ============== */
.dp-top {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 14px;
    margin-bottom: 18px;
}
@media (max-width: 1100px) { .dp-top { grid-template-columns: 1fr; } }

.dp-top-card {
    background: #fff;
    border-radius: 10px;
    padding: 16px 18px;
    box-shadow: 0 2px 6px rgba(0,0,0,.06);
}
.dp-top-card h3 {
    margin: 0 0 12px;
    color: #155059;
    font-size: .95rem;
    font-weight: 700;
}
.top-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 8px 0;
    border-bottom: 1px solid #eaf0f0;
    font-size: .85rem;
}
.top-row:last-child { border-bottom: 0; }
.top-row .meta { flex: 1; min-width: 0; }
.top-row .name {
    font-weight: 700;
    color: #155059;
    text-decoration: none;
    display: block;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.top-row .name:hover { color: #e0a82e; }
.top-row .sub {
    font-size: .72rem;
    color: #9aa9ab;
    margin-top: 2px;
}
.top-row .val {
    font-weight: 700;
    color: #1f9d6b;
    font-size: .9rem;
    flex-shrink: 0;
    margin-left: 10px;
}
.top-row .val.warn { color: #e0a82e; }
.top-row .val.crit { color: #e0564a; }
.dp-empty {
    text-align: center;
    color: #9aa9ab;
    font-size: .82rem;
    padding: 18px 8px;
}

/* ============== Alertes ============== */
.dp-alerts-card {
    background: #fff;
    border-radius: 10px;
    padding: 18px 20px;
    box-shadow: 0 2px 6px rgba(0,0,0,.06);
    margin-bottom: 18px;
}
.dp-alerts-card h3 {
    margin: 0 0 14px;
    color: #155059;
    font-size: 1rem;
    font-weight: 700;
    display: flex;
    align-items: center;
    gap: 8px;
}
.alert-badge {
    background: #e0564a;
    color: #fff;
    padding: 1px 8px;
    border-radius:14px;
    font-size: .72rem;
    font-weight: 700;
}
.alert-tabs {
    display: flex;
    gap: 4px;
    border-bottom: 2px solid #dde6e6;
    margin-bottom: 12px;
    flex-wrap: wrap;
}
.alert-tab {
    padding: 7px 12px;
    color: #7e9094;
    border: 0;
    background: transparent;
    font-size: .82rem;
    font-weight: 600;
    border-bottom: 3px solid transparent;
    margin-bottom: -2px;
    cursor: pointer;
    border-radius:6px 5px 0 0;
}
.alert-tab:hover { color: #155059; background: #f4f7f7; }
.alert-tab.active { color: #155059; border-bottom-color: #e0a82e; font-weight: 700; }
.alert-tab .count {
    margin-left: 4px;
    background: #eaf0f0;
    padding: 1px 6px;
    border-radius: 10px;
    font-size: .68rem;
}
.alert-tab.active .count { background: #155059; color: #fff; }
.alert-tab.has-issues .count { background: #fce9e7; color: #c0392b; }
.alert-pane { display: none; }
.alert-pane.active { display: block; }
.alert-pane table { width: 100%; border-collapse: collapse; font-size: .85rem; }
.alert-pane th, .alert-pane td {
    text-align: left;
    padding: 8px 10px;
    border-bottom: 1px solid #eaf0f0;
}
.alert-pane th { font-size: .72rem; color: #5a6b6e; text-transform: uppercase; letter-spacing: .04em; font-weight: 700; }
.alert-pane tr:last-child td { border-bottom: 0; }
.alert-pane a { color: #155059; text-decoration: none; font-weight: 700; }
.alert-pane a:hover { color: #e0a82e; }

/* ============== Activité globale ============== */
.dp-activity-card {
    background: #fff;
    border-radius: 10px;
    padding: 18px 20px;
    box-shadow: 0 2px 6px rgba(0,0,0,.06);
}
.dp-activity-card h3 {
    margin: 0 0 12px;
    color: #155059;
    font-size: 1rem;
    font-weight: 700;
}
.activity-row {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    padding: 9px 0;
    border-bottom: 1px solid #eaf0f0;
    font-size: .85rem;
}
.activity-row:last-child { border-bottom: 0; }
.activity-row .icn { font-size: 1rem; flex-shrink: 0; margin-top: 1px; }
.activity-row .meta { flex: 1; min-width: 0; }
.activity-row .top { display: flex; justify-content: space-between; gap: 8px; flex-wrap: wrap; }
.activity-row .lbl { font-weight: 700; color: #155059; }
.activity-row .when { font-size: .72rem; color: #9aa9ab; white-space: nowrap; }
.activity-row .desc { font-size: .76rem; color: #7e9094; margin-top: 2px; }
</style>

<div class="dp-wrap">

<!-- Header -->
<div class="dp-header">
    <div>
        <h1>📊 Dashboard plateforme</h1>
        <div class="sub">
            <?= e($kpis['period_label']) ?> · Vision globale du SaaS · Comparaison vs <?= e($kpis['period_label_prev']) ?>
        </div>
    </div>
    <div class="dp-period-badge">
        🗓️ <?= e($kpis['period_label']) ?>
    </div>
</div>

<!-- KPIs -->
<div class="dp-kpis">
    <div class="dp-kpi mrr">
        <div class="dp-kpi-icon">💰</div>
        <div class="dp-kpi-label">MRR — Revenu mensuel</div>
        <div class="dp-kpi-value"><?= e(formatMoney($kpis['mrr'])) ?></div>
        <div class="dp-kpi-foot">
            <?= $deltaPill($kpis['mrr_delta_pct']) ?>
            vs <?= e(formatMoney($kpis['mrr_prev'])) ?>
        </div>
    </div>

    <div class="dp-kpi arr">
        <div class="dp-kpi-icon">💎</div>
        <div class="dp-kpi-label">ARR — Annualisé</div>
        <div class="dp-kpi-value"><?= e(formatMoney($kpis['arr'])) ?></div>
        <div class="dp-kpi-foot">
            <span style="color:#9aa9ab;">MRR × 12</span>
        </div>
    </div>

    <div class="dp-kpi act">
        <div class="dp-kpi-icon">🏢</div>
        <div class="dp-kpi-label">Cabinets actifs payants</div>
        <div class="dp-kpi-value"><?= (int)$kpis['active_cabinets'] ?></div>
        <div class="dp-kpi-foot">
            <span style="color:<?= $kpis['active_delta'] > 0 ? '#1f9d6b' : ($kpis['active_delta'] < 0 ? '#e0564a' : '#9aa9ab') ?>;font-weight:700;">
                <?= $kpis['active_delta'] > 0 ? '+' : '' ?><?= (int)$kpis['active_delta'] ?>
            </span>
            vs <?= (int)$kpis['active_cabinets_prev'] ?> en <?= e($kpis['period_label_prev']) ?>
        </div>
    </div>

    <div class="dp-kpi acq">
        <div class="dp-kpi-icon">🆕</div>
        <div class="dp-kpi-label">Nouveaux ce mois</div>
        <div class="dp-kpi-value"><?= (int)$kpis['new_this_month'] ?></div>
        <div class="dp-kpi-foot">
            <?= $deltaPill($kpis['new_delta_pct']) ?>
            vs <?= (int)$kpis['new_prev_month'] ?>
        </div>
    </div>
</div>

<!-- Graphiques -->
<div class="dp-charts">

    <!-- Évolution MRR 12 mois -->
    <div class="dp-chart-card">
        <h3>
            📈 Évolution MRR — 12 derniers mois
            <span class="sub-title">en MAD / mois</span>
        </h3>
        <?php if (empty($mrrTrend) || $mrrMax <= 0): ?>
        <div class="dp-empty" style="padding:50px 0;">Pas encore de données.</div>
        <?php else: ?>
        <div class="line-chart">
            <?php
              $w = 600; $h = 160;
              $padL = 8; $padR = 8; $padT = 10; $padB = 24;
              $count = count($mrrTrend);
              $stepX = ($w - $padL - $padR) / max(1, $count - 1);
              $points = [];
              foreach ($mrrTrend as $i => $p) {
                  $x = $padL + $i * $stepX;
                  $y = $padT + ($h - $padT - $padB) * (1 - ((float)$p['mrr'] / $mrrMax));
                  $points[] = [$x, $y, $p];
              }
              $linePath = '';
              foreach ($points as $i => [$x, $y, $p]) {
                  $linePath .= ($i === 0 ? 'M' : 'L') . round($x, 1) . ' ' . round($y, 1) . ' ';
              }
              $areaPath = $linePath . 'L' . round(end($points)[0], 1) . ' ' . ($h - $padB) . ' L' . round($points[0][0], 1) . ' ' . ($h - $padB) . ' Z';
            ?>
            <svg viewBox="0 0 <?= $w ?> <?= $h ?>" preserveAspectRatio="none">
                <defs>
                    <linearGradient id="area-gradient" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="#1f9d6b" stop-opacity=".4"/>
                        <stop offset="100%" stop-color="#1f9d6b" stop-opacity="0"/>
                    </linearGradient>
                </defs>
                <?php for ($g = 0; $g <= 3; $g++):
                    $gy = $padT + ($h - $padT - $padB) * ($g / 3);
                ?>
                <line class="gridline" x1="<?= $padL ?>" y1="<?= $gy ?>" x2="<?= $w - $padR ?>" y2="<?= $gy ?>"></line>
                <?php endfor; ?>

                <path class="data-area" d="<?= e($areaPath) ?>"></path>
                <path class="data-line" d="<?= e($linePath) ?>"></path>

                <?php foreach ($points as [$x, $y, $p]): ?>
                <circle class="data-point" cx="<?= round($x,1) ?>" cy="<?= round($y,1) ?>" r="3.5">
                    <title><?= e($p['month_label']) ?> : <?= e(formatMoney((float)$p['mrr'])) ?></title>
                </circle>
                <?php endforeach; ?>

                <?php foreach ($points as $i => [$x, $y, $p]): ?>
                <text class="axis-text" x="<?= round($x,1) ?>" y="<?= $h - 6 ?>" text-anchor="middle"><?= e($p['month_label']) ?></text>
                <?php endforeach; ?>
            </svg>
        </div>
        <div style="text-align:right;font-size:.78rem;color:#7e9094;margin-top:6px;">
            Pic : <strong style="color:#1f9d6b;"><?= e(formatMoney($mrrMax)) ?></strong>
        </div>
        <?php endif; ?>
    </div>

    <!-- Acquisitions par mois -->
    <div class="dp-chart-card">
        <h3>
            🆕 Acquisitions — 12 derniers mois
            <span class="sub-title">nouveaux cabinets / mois</span>
        </h3>
        <?php if (empty($acquisitionsTrend) || $acqMax <= 0): ?>
        <div class="dp-empty" style="padding:50px 0;">Aucune acquisition récente.</div>
        <?php else: ?>
        <div class="bar-chart">
            <?php foreach ($acquisitionsTrend as $p):
                $hb = $acqMax > 0 ? ((int)$p['count'] / $acqMax * 100) : 0;
            ?>
            <div class="bar-wrap acq">
                <div class="tip"><?= (int)$p['count'] ?> cabinet(s)</div>
                <div class="bar" style="height:<?= $hb ?>%"></div>
                <div class="lbl"><?= e($p['month_label']) ?></div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php $totalAcq = array_sum(array_column($acquisitionsTrend, 'count')); ?>
        <div style="text-align:right;font-size:.78rem;color:#7e9094;margin-top:6px;">
            Total : <strong style="color:#9a78e0;"><?= $totalAcq ?> cabinet(s)</strong> sur 12 mois
        </div>
        <?php endif; ?>
    </div>

    <!-- Funnel statuts -->
    <div class="dp-chart-card">
        <h3>
            🔄 Statuts cabinets
            <span class="sub-title"><?= (int)$kpis['total_cabinets'] ?> au total</span>
        </h3>
        <?php
          $sc = $kpis['status_counts'];
          $maxStatus = max(1, $sc['active'], $sc['trial'], $sc['suspended'], $sc['expired']);
          $statusList = [
              ['key' => 'active',    'label' => '✅ Actifs',     'color' => '#1f9d6b'],
              ['key' => 'trial',     'label' => '⏳ Essai',      'color' => '#e0a82e'],
              ['key' => 'suspended', 'label' => '⛔ Suspendus',  'color' => '#e0564a'],
              ['key' => 'expired',   'label' => '⌛ Expirés',     'color' => '#9aa9ab'],
          ];
        ?>
        <?php foreach ($statusList as $s):
            $n = (int)($sc[$s['key']] ?? 0);
            $pctW = $maxStatus > 0 ? ($n / $maxStatus * 100) : 0;
        ?>
        <div class="funnel-row">
            <div class="lbl" style="color:<?= e($s['color']) ?>;"><?= e($s['label']) ?></div>
            <div class="bar-c"><div class="bar" style="width:<?= $pctW ?>%;background:<?= e($s['color']) ?>;"></div></div>
            <div class="nb"><?= $n ?></div>
        </div>
        <?php endforeach; ?>

        <div style="margin-top:14px;padding-top:10px;border-top:1px solid #eaf0f0;font-size:.78rem;color:#7e9094;display:flex;justify-content:space-between;">
            <span>👥 Utilisateurs total : <strong style="color:#155059;"><?= (int)$kpis['total_users'] ?></strong></span>
            <?php if ($kpis['total_cabinets'] > 0): ?>
            <span>📊 Conversion trial→actif : <strong style="color:#1f9d6b;">
                <?= number_format($sc['active'] * 100 / max(1, $sc['active'] + $sc['trial']), 1, ',', ' ') ?>%
            </strong></span>
            <?php endif; ?>
        </div>
    </div>

    <!-- Répartition par plan (donut) -->
    <div class="dp-chart-card">
        <h3>
            🎯 Répartition par plan
            <span class="sub-title">tous statuts</span>
        </h3>
        <?php if (empty($planDistribution)): ?>
        <div class="dp-empty" style="padding:50px 0;">Aucun cabinet rattaché à un plan.</div>
        <?php else: ?>
        <div class="donut-wrap">
            <?php
              $totalDonut = array_sum(array_column($planDistribution, 'nb'));
              $cx = 100; $cy = 100; $rd = 70;
              $startAngle = -90;
              $segments = [];
              foreach ($planDistribution as $i => $p) {
                  $nb = (int)$p['nb'];
                  if ($totalDonut <= 0) continue;
                  $angle = 360 * $nb / $totalDonut;
                  $endAngle = $startAngle + $angle;
                  $largeArc = $angle > 180 ? 1 : 0;
                  $x1 = $cx + $rd * cos(deg2rad($startAngle));
                  $y1 = $cy + $rd * sin(deg2rad($startAngle));
                  $x2 = $cx + $rd * cos(deg2rad($endAngle));
                  $y2 = $cy + $rd * sin(deg2rad($endAngle));
                  $color = $planColors[$p['slug']] ?? $fallbackColors[$i % count($fallbackColors)];
                  $segments[] = [
                      'path'  => "M $cx $cy L " . round($x1,2) . " " . round($y1,2) . " A $rd $rd 0 $largeArc 1 " . round($x2,2) . " " . round($y2,2) . " Z",
                      'color' => $color,
                      'plan'  => $p,
                  ];
                  $startAngle = $endAngle;
              }
            ?>
            <svg class="donut-svg" viewBox="0 0 200 200">
                <?php foreach ($segments as $s): ?>
                <path d="<?= e($s['path']) ?>" fill="<?= e($s['color']) ?>" stroke="#fff" stroke-width="2">
                    <title><?= e((string)$s['plan']['plan_name']) ?> : <?= (int)$s['plan']['nb'] ?> cabinet(s)</title>
                </path>
                <?php endforeach; ?>
                <circle cx="<?= $cx ?>" cy="<?= $cy ?>" r="38" fill="#fff"/>
                <text x="<?= $cx ?>" y="<?= $cy - 2 ?>" text-anchor="middle" font-size="22" font-weight="700" fill="#155059"><?= (int)$totalDonut ?></text>
                <text x="<?= $cx ?>" y="<?= $cy + 14 ?>" text-anchor="middle" font-size="9" fill="#9aa9ab">cabinets</text>
            </svg>

            <div class="donut-legend">
                <?php foreach ($segments as $s):
                    $p = $s['plan'];
                    $pct = $totalDonut > 0 ? round((int)$p['nb'] * 100 / $totalDonut, 1) : 0;
                ?>
                <div class="donut-legend-item">
                    <span class="dot" style="background:<?= e($s['color']) ?>"></span>
                    <span class="lbl"><?= e((string)$p['plan_name']) ?></span>
                    <span class="val"><?= (int)$p['nb'] ?></span>
                    <span class="sub">(<?= number_format($pct, 1, ',', ' ') ?>%)</span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

</div>

<!-- Top cabinets -->
<div class="dp-top">

    <div class="dp-top-card">
        <h3>🏆 Top 5 MRR</h3>
        <?php if (empty($topMRR)): ?>
        <div class="dp-empty">Aucun cabinet payant actif.</div>
        <?php else: foreach ($topMRR as $c): ?>
        <div class="top-row">
            <div class="meta">
                <a href="/platform/cabinets/profile?id=<?= (int)$c['id'] ?>" class="name"><?= e((string)$c['name']) ?></a>
                <div class="sub"><?= e(ucfirst((string)$c['plan'])) ?> · <?= (int)$c['user_count'] ?> users</div>
            </div>
            <div class="val"><?= e(formatMoney((float)$c['price_monthly'])) ?>/mois</div>
        </div>
        <?php endforeach; endif; ?>
    </div>

    <div class="dp-top-card">
        <h3>⏳ Trials expirant &lt; 7j</h3>
        <?php if (empty($trialExpiring)): ?>
        <div class="dp-empty">
            <div style="font-size:1.5rem;opacity:.5;margin-bottom:4px;">😌</div>
            Aucun trial à risque.
        </div>
        <?php else: foreach ($trialExpiring as $c):
            $cls = (int)$c['days_left'] <= 2 ? 'crit' : 'warn';
        ?>
        <div class="top-row">
            <div class="meta">
                <a href="/platform/cabinets/abonnement?id=<?= (int)$c['id'] ?>" class="name"><?= e((string)$c['name']) ?></a>
                <div class="sub">Fin <?= e(formatDate($c['trial_ends_at'])) ?></div>
            </div>
            <div class="val <?= e($cls) ?>"><?= (int)$c['days_left'] ?>j</div>
        </div>
        <?php endforeach; endif; ?>
    </div>

    <div class="dp-top-card">
        <h3>🔥 Plus engagés (7j)</h3>
        <?php if (empty($mostEngaged)): ?>
        <div class="dp-empty">Aucune activité sur 7j.</div>
        <?php else: foreach ($mostEngaged as $c): ?>
        <div class="top-row">
            <div class="meta">
                <a href="/platform/cabinets/activite?id=<?= (int)$c['id'] ?>" class="name"><?= e((string)$c['name']) ?></a>
                <div class="sub"><?= !empty($c['last_login']) ? 'Dernier login ' . e(formatDateTime($c['last_login'])) : '' ?></div>
            </div>
            <div class="val"><?= (int)$c['active_users'] ?> users</div>
        </div>
        <?php endforeach; endif; ?>
    </div>

</div>

<!-- Alertes inter-cabinets -->
<div class="dp-alerts-card">
    <h3>
        🚨 Alertes inter-cabinets
        <?php if ($totalAlerts > 0): ?>
            <span class="alert-badge"><?= $totalAlerts ?></span>
        <?php else: ?>
            <span style="color:#1f9d6b;font-size:.85rem;font-weight:700;margin-left:auto;">✓ Tout va bien</span>
        <?php endif; ?>
    </h3>

    <div class="alert-tabs">
        <button class="alert-tab active <?= count($alerts['fatal_errors_24h'])>0?'has-issues':'' ?>" data-pane="errs">
            🔴 Erreurs fatales 24h <span class="count"><?= count($alerts['fatal_errors_24h']) ?></span>
        </button>
        <button class="alert-tab <?= count($alerts['quota_exceeded'])>0?'has-issues':'' ?>" data-pane="quota">
            📊 Quotas dépassés <span class="count"><?= count($alerts['quota_exceeded']) ?></span>
        </button>
        <button class="alert-tab <?= count($alerts['inactive_30d'])>0?'has-issues':'' ?>" data-pane="inactive">
            💔 Inactifs 30j <span class="count"><?= count($alerts['inactive_30d']) ?></span>
        </button>
        <button class="alert-tab <?= count($alerts['trials_expiring_7d'])>0?'has-issues':'' ?>" data-pane="trials">
            ⏰ Trials &lt; 7j <span class="count"><?= count($alerts['trials_expiring_7d']) ?></span>
        </button>
    </div>

    <div class="alert-pane active" id="pane-errs">
        <?php if (empty($alerts['fatal_errors_24h'])): ?>
        <div class="dp-empty" style="padding:24px;">
            <div style="font-size:1.6rem;opacity:.5;margin-bottom:5px;">✅</div>
            Aucune erreur fatale dans les dernières 24 heures.
        </div>
        <?php else: ?>
        <table>
            <thead><tr><th>Cabinet</th><th>Nb erreurs</th><th>Dernière</th><th>Échantillon</th></tr></thead>
            <tbody>
            <?php foreach ($alerts['fatal_errors_24h'] as $err): ?>
            <tr>
                <td><a href="/platform/cabinets/sante?id=<?= (int)$err['cabinet_id'] ?>"><?= e((string)$err['cabinet_name']) ?></a></td>
                <td><strong style="color:#e0564a;"><?= (int)$err['nb'] ?></strong></td>
                <td><?= e(formatDateTime($err['last_at'])) ?></td>
                <td style="color:#7e9094;font-family:monospace;font-size:.75rem;"><?= e(mb_substr((string)$err['sample_message'], 0, 80)) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>

    <div class="alert-pane" id="pane-quota">
        <?php if (empty($alerts['quota_exceeded'])): ?>
        <div class="dp-empty" style="padding:24px;">
            <div style="font-size:1.6rem;opacity:.5;margin-bottom:5px;">✅</div>
            Aucun quota dépassé sur les 7 derniers jours.
        </div>
        <?php else: ?>
        <table>
            <thead><tr><th>Cabinet</th><th>Quota</th><th>Usage</th><th>Détecté</th></tr></thead>
            <tbody>
            <?php foreach ($alerts['quota_exceeded'] as $a): ?>
            <tr>
                <td><a href="/platform/cabinets/quotas?id=<?= (int)$a['cabinet_id'] ?>"><?= e((string)$a['cabinet_name']) ?></a></td>
                <td><code style="background:#eaf0f0;padding:1px 6px;border-radius:6px;"><?= e((string)$a['quota_key']) ?></code></td>
                <td><strong style="color:#e0564a;"><?= (int)$a['usage_value'] ?></strong> / <?= (int)$a['quota_value'] ?></td>
                <td><?= e(formatDateTime($a['notified_at'])) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>

    <div class="alert-pane" id="pane-inactive">
        <?php if (empty($alerts['inactive_30d'])): ?>
        <div class="dp-empty" style="padding:24px;">
            <div style="font-size:1.6rem;opacity:.5;margin-bottom:5px;">✅</div>
            Tous les cabinets sont actifs.
        </div>
        <?php else: ?>
        <table>
            <thead><tr><th>Cabinet</th><th>Plan</th><th>Statut</th><th>Dernier login</th></tr></thead>
            <tbody>
            <?php foreach ($alerts['inactive_30d'] as $c): ?>
            <tr>
                <td><a href="/platform/cabinets/activite?id=<?= (int)$c['id'] ?>"><?= e((string)$c['name']) ?></a></td>
                <td><?= e(ucfirst((string)$c['plan'])) ?></td>
                <td><?= e(ucfirst((string)$c['status'])) ?></td>
                <td style="color:#e0564a;font-weight:600;"><?= e(formatDateTime($c['last_login'])) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>

    <div class="alert-pane" id="pane-trials">
        <?php if (empty($alerts['trials_expiring_7d'])): ?>
        <div class="dp-empty" style="padding:24px;">
            <div style="font-size:1.6rem;opacity:.5;margin-bottom:5px;">😌</div>
            Aucun trial à risque dans les 7 prochains jours.
        </div>
        <?php else: ?>
        <table>
            <thead><tr><th>Cabinet</th><th>Plan</th><th>Fin trial</th><th>Reste</th></tr></thead>
            <tbody>
            <?php foreach ($alerts['trials_expiring_7d'] as $c): ?>
            <tr>
                <td><a href="/platform/cabinets/abonnement?id=<?= (int)$c['id'] ?>"><?= e((string)$c['name']) ?></a></td>
                <td><?= e(ucfirst((string)$c['plan'])) ?></td>
                <td><?= e(formatDate($c['trial_ends_at'])) ?></td>
                <td><strong style="color:<?= (int)$c['days_left'] <= 2 ? '#e0564a' : '#e0a82e' ?>;"><?= (int)$c['days_left'] ?>j</strong></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<!-- Activité globale super admin -->
<div class="dp-activity-card">
    <h3>📜 Activité super admin récente</h3>
    <?php if (empty($subscriptionEvents)): ?>
    <div class="dp-empty" style="padding:24px;">Aucun événement récent.</div>
    <?php else:
        $eventIcons = [
            'created'         => '🆕',
            'plan_changed'    => '🔄',
            'trial_extended'  => '⏳',
            'renewed'         => '🔁',
            'suspended'       => '⛔',
            'reactivated'     => '✅',
            'expired'         => '⌛',
            'cancelled'       => '🛑',
            'manual_billing'  => '💵',
        ];
        foreach ($subscriptionEvents as $ev):
            $icon = $eventIcons[$ev['event_type']] ?? '📌';
            $userName = trim((string)($ev['triggered_by_name'] ?? ''));
            $by = $userName !== '' ? $userName : ((string)($ev['triggered_by_email'] ?? '') ?: '🤖 automatique');
    ?>
    <div class="activity-row">
        <span class="icn"><?= e($icon) ?></span>
        <div class="meta">
            <div class="top">
                <span class="lbl">
                    <a href="/platform/cabinets/abonnement?id=<?= (int)$ev['cabinet_id'] ?>" style="color:#155059;text-decoration:none;">
                        <?= e((string)$ev['cabinet_name']) ?>
                    </a>
                    — <?= e(str_replace('_', ' ', (string)$ev['event_type'])) ?>
                </span>
                <span class="when"><?= e(formatDateTime($ev['created_at'])) ?></span>
            </div>
            <div class="desc">
                <?php if (!empty($ev['previous_plan']) && !empty($ev['new_plan']) && $ev['previous_plan'] !== $ev['new_plan']): ?>
                    <?= e((string)$ev['previous_plan']) ?> → <strong><?= e((string)$ev['new_plan']) ?></strong> ·
                <?php endif; ?>
                <?php if (!empty($ev['amount'])): ?>
                    💰 <?= e(formatMoney((float)$ev['amount'])) ?> ·
                <?php endif; ?>
                👤 <?= e($by) ?>
                <?php if (!empty($ev['notes'])): ?>
                    <span style="color:#9aa9ab;"> — "<?= e(mb_substr((string)$ev['notes'], 0, 80)) ?>"</span>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endforeach; endif; ?>
</div>

</div>

<script>
(function(){
'use strict';
document.querySelectorAll('.alert-tab').forEach(tab => {
    tab.addEventListener('click', () => {
        document.querySelectorAll('.alert-tab').forEach(t => t.classList.remove('active'));
        document.querySelectorAll('.alert-pane').forEach(p => p.classList.remove('active'));
        tab.classList.add('active');
        document.getElementById('pane-' + tab.dataset.pane)?.classList.add('active');
    });
});
})();
</script>
