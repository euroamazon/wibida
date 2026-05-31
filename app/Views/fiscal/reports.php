<?php
/**
 * Vue : Reporting obligations fiscales (Lot 4).
 * Variables : $report (avec global, by_category, by_month, top_late_clients, collaborator_perf, compliance_rate), $year
 */

$kpis = $report['global'];
$byCategory = $report['by_category'];
$byMonth = $report['by_month'];
$topLate = $report['top_late_clients'];
$collabPerf = $report['collaborator_perf'];
$complianceRate = $report['compliance_rate'];

$categoryColors = TaxObligationService::CATEGORIES;
$monthNames = ['Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Jun', 'Jul', 'Aoû', 'Sep', 'Oct', 'Nov', 'Déc'];

// Max pour heatmap mensuelle
$maxMonth = 0;
foreach ($byMonth as $m) if ($m['total'] > $maxMonth) $maxMonth = $m['total'];
$maxMonth = max(1, $maxMonth);
?>

<style>
.frep-wrap { max-width: 1400px; margin: 0 auto; }

.frep-header {
    background: linear-gradient(135deg, #0b2b2f 0%, #155059 100%);
    color: #fff; padding: 18px 24px; border-radius: 14px;
    margin-bottom: 14px; display: flex; justify-content: space-between; align-items: center;
    flex-wrap: wrap; gap: 14px; box-shadow: 0 4px 14px rgba(15,28,79,.18);
}
.frep-header h1 { margin: 0; color: #fff; font-size: 1.4rem; }
.frep-header .sub { font-size: .82rem; opacity: .85; margin-top: 2px; }
.frep-header-actions { display: flex; gap: 8px; }
.frep-btn {
    background: rgba(255,255,255,.13); color: #fff; border: 0;
    padding: 8px 14px; border-radius:10px;
    text-decoration: none; font-weight: 600; font-size: .85rem;
    transition: all .15s; cursor: pointer;
}
.frep-btn:hover { background: rgba(255,255,255,.22); }
.frep-btn.gold { background: #e0a82e; }
.frep-btn.gold:hover { background: #c98a1e; }

.frep-tabs { display: flex; gap: 4px; background: #fff; border-radius: 10px; padding: 4px; box-shadow: 0 2px 6px rgba(0,0,0,.05); margin-bottom: 12px; }
.frep-tabs a { flex: 1; text-align: center; padding: 9px 14px; border-radius:10px; text-decoration: none; font-size: .85rem; font-weight: 600; color: #7e9094; transition: all .15s; }
.frep-tabs a.active { background: linear-gradient(135deg, #155059 0%, #155059 100%); color: #fff; }
.frep-tabs a:not(.active):hover { background: #eaf0f0; color: #155059; }

/* KPIs */
.frep-kpis {
    display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 12px; margin-bottom: 14px;
}
.frep-kpi {
    background: #fff; border-radius:14px; padding: 14px 18px;
    border-left: 4px solid var(--c, #155059);
    box-shadow: 0 2px 6px rgba(0,0,0,.05);
    position: relative;
}
.frep-kpi .ico { position: absolute; top: 12px; right: 14px; font-size: 1.4rem; opacity: .25; }
.frep-kpi .lbl { font-size: .7rem; color: #7e9094; text-transform: uppercase; font-weight: 700; letter-spacing: .04em; }
.frep-kpi .val { font-size: 1.6rem; font-weight: 700; color: #0b2b2f; line-height: 1.1; margin-top: 2px; }
.frep-kpi .sub { font-size: .72rem; color: #9aa9ab; margin-top: 2px; }

/* Compliance gauge */
.compliance-gauge {
    background: #fff; border-radius:14px; padding: 22px 26px;
    margin-bottom: 14px; box-shadow: 0 2px 6px rgba(0,0,0,.05);
    display: flex; align-items: center; gap: 26px; flex-wrap: wrap;
}
.compliance-circle {
    width: 130px; height: 130px; border-radius: 50%;
    display: flex; flex-direction: column; align-items: center; justify-content: center;
    color: #fff; font-weight: 700; flex-shrink: 0;
    background: conic-gradient(var(--c, #1f9d6b) calc(var(--p, 0) * 1%), #eaf0f0 0);
    position: relative;
}
.compliance-circle::before {
    content: ''; position: absolute; inset: 12px; background: #fff; border-radius: 50%;
}
.compliance-circle .num, .compliance-circle .lbl { position: relative; z-index: 1; color: #0b2b2f; }
.compliance-circle .num { font-size: 2rem; }
.compliance-circle .lbl { font-size: .68rem; opacity: .7; text-transform: uppercase; letter-spacing: .04em; }

.compliance-txt { flex: 1; min-width: 240px; }
.compliance-txt h3 { margin: 0 0 6px; color: #155059; font-size: 1.1rem; }
.compliance-txt p { margin: 0; color: #7e9094; font-size: .88rem; line-height: 1.5; }

/* Cards */
.frep-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 14px; }
@media (max-width: 1100px) { .frep-grid { grid-template-columns: 1fr; } }

.frep-card {
    background: #fff; border-radius:14px; padding: 18px 22px;
    box-shadow: 0 2px 6px rgba(0,0,0,.05);
}
.frep-card h3 {
    margin: 0 0 14px; color: #155059; font-size: 1rem; font-weight: 700;
    display: flex; align-items: center; gap: 6px;
    padding-bottom: 10px; border-bottom: 2px solid #eaf0f0;
}

/* Heatmap mensuelle */
.heatmap {
    display: grid; grid-template-columns: repeat(12, 1fr); gap: 4px;
    margin-bottom: 14px;
}
.heatmap-cell {
    aspect-ratio: 1;
    border-radius: 6px;
    display: flex; align-items: center; justify-content: center;
    font-weight: 700; font-size: .8rem;
    background: #eaf0f0; color: #9aa9ab;
    transition: all .15s; cursor: pointer; position: relative;
}
.heatmap-cell:hover { transform: scale(1.06); z-index: 1; box-shadow: 0 4px 12px rgba(0,0,0,.1); }
.heatmap-cell .lbl { position: absolute; bottom: -16px; font-size: .65rem; color: #7e9094; font-weight: 600; }
.heatmap-cell.has-late { color: #fff; }

/* Top late clients */
.client-row {
    display: grid; grid-template-columns: 1fr auto;
    padding: 10px 12px; border-radius:10px;
    background: #fce9e7; margin-bottom: 6px;
    border-left: 3px solid #e0564a;
    align-items: center;
}
.client-row .name { font-weight: 700; color: #0b2b2f; font-size: .9rem; }
.client-row .meta { font-size: .72rem; color: #7e9094; margin-top: 2px; }
.client-row .stat { text-align: right; }
.client-row .stat .num { font-weight: 700; color: #e0564a; font-size: 1.1rem; }
.client-row .stat .sub { font-size: .68rem; color: #c0392b; }

/* Categories bar chart */
.cat-bar {
    margin-bottom: 8px; padding: 8px 12px;
    background: #f4f7f7; border-radius: 6px;
    border-left: 4px solid var(--c, #155059);
}
.cat-bar-head { display: flex; justify-content: space-between; font-size: .82rem; margin-bottom: 5px; }
.cat-bar-head .name { font-weight: 700; color: #0b2b2f; }
.cat-bar-head .nums { color: #7e9094; font-size: .75rem; }
.cat-bar-track { height: 8px; background: #dde6e6; border-radius:6px; overflow: hidden; display: flex; }
.cat-bar-segment { height: 100%; transition: width .5s; }
.cat-bar-segment.done { background: #1f9d6b; }
.cat-bar-segment.pending { background: #9aa9ab; }
.cat-bar-segment.late { background: #e0564a; }

/* Collab perf */
.collab-row {
    display: grid; grid-template-columns: 1fr 1fr 1fr 1fr;
    padding: 8px 12px; border-bottom: 1px solid #eaf0f0;
    font-size: .85rem; align-items: center;
}
.collab-row.head { background: #f4f7f7; font-weight: 700; color: #5a6b6e; font-size: .72rem; text-transform: uppercase; letter-spacing: .03em; }
.collab-row .num { font-weight: 700; }
.collab-row .num.done { color: #1f9d6b; }
.collab-row .num.late { color: #e0564a; }

.frep-empty { padding: 30px 20px; text-align: center; color: #9aa9ab; }
.frep-empty .icn { font-size: 2.5rem; opacity: .4; margin-bottom: 8px; }
</style>

<div class="frep-wrap">

<!-- Header -->
<div class="frep-header">
    <div>
        <h1>📈 Reporting obligations fiscales</h1>
        <div class="sub">Année <?= $year ?> · Performance et conformité du cabinet</div>
    </div>
    <div class="frep-header-actions">
        <form method="GET" style="display:inline;">
            <select name="year" onchange="this.form.submit();" style="padding:7px 11px;border:0;border-radius:6px;background:rgba(255,255,255,.13);color:#fff;font-weight:600;">
                <?php for ($y = (int)date('Y') + 1; $y >= 2024; $y--): ?>
                <option value="<?= $y ?>" <?= $y === $year ? 'selected' : '' ?> style="background:#155059;"><?= $y ?></option>
                <?php endfor; ?>
            </select>
        </form>
        <a href="/fiscal/reports/export?year=<?= $year ?>" class="frep-btn gold">📊 Export Excel</a>
    </div>
</div>

<!-- Tabs -->
<div class="frep-tabs">
    <a href="/fiscal">📊 Tableau de bord</a>
    <a href="/fiscal/calendar">📅 Calendrier</a>
    <a href="/fiscal/list">📋 Liste à faire</a>
    <a href="/fiscal/clients">👥 Vue clients</a>
    <a href="/fiscal/reports" class="active">📈 Reporting</a>
</div>

<?php if ((int)$kpis['total'] === 0): ?>
<div class="frep-card">
    <div class="frep-empty">
        <div class="icn">📭</div>
        <div style="font-weight:700;color:#7e9094;margin-bottom:6px;">Aucune donnée pour <?= $year ?></div>
        <div style="font-size:.85rem;">Les statistiques apparaîtront dès que des échéances seront générées et traitées.</div>
    </div>
</div>
<?php else: ?>

<!-- Compliance gauge -->
<div class="compliance-gauge">
    <?php
    $rate = (float)$complianceRate;
    $rateColor = $rate >= 90 ? '#1f9d6b' : ($rate >= 70 ? '#e0a82e' : '#e0564a');
    $rateLabel = $rate >= 90 ? 'Excellent' : ($rate >= 70 ? 'Correct' : 'À améliorer');
    ?>
    <div class="compliance-circle" style="--p:<?= $rate ?>; --c:<?= e($rateColor) ?>;">
        <span class="num"><?= number_format($rate, 1, ',', ' ') ?>%</span>
        <span class="lbl"><?= e($rateLabel) ?></span>
    </div>
    <div class="compliance-txt">
        <h3>🎯 Taux de respect des échéances</h3>
        <p>
            Sur les <strong><?= (int)$kpis['done'] + (int)$kpis['late'] ?> échéances clôturées</strong> en <?= $year ?>,
            <strong><?= (int)$kpis['on_time'] ?></strong> ont été traitées dans les temps.
            <?php if ($rate >= 90): ?>
            🎉 Bravo, ton cabinet est performant !
            <?php elseif ($rate >= 70): ?>
            👍 Performance correcte, mais possibilité d'amélioration.
            <?php else: ?>
            ⚠️ Action requise pour éviter pénalités clients.
            <?php endif; ?>
        </p>
    </div>
</div>

<!-- KPIs -->
<div class="frep-kpis">
    <div class="frep-kpi" style="--c:#155059;">
        <span class="ico">📋</span>
        <div class="lbl">Total échéances</div>
        <div class="val"><?= (int)$kpis['total'] ?></div>
        <div class="sub">générées en <?= $year ?></div>
    </div>
    <div class="frep-kpi" style="--c:#1f9d6b;">
        <span class="ico">✅</span>
        <div class="lbl">Faites</div>
        <div class="val"><?= (int)$kpis['done'] ?></div>
        <div class="sub">dont <?= (int)$kpis['on_time'] ?> à temps</div>
    </div>
    <div class="frep-kpi" style="--c:#e0564a;">
        <span class="ico">🚨</span>
        <div class="lbl">En retard</div>
        <div class="val"><?= (int)$kpis['late'] ?></div>
        <div class="sub">non clôturées</div>
    </div>
    <div class="frep-kpi" style="--c:#7e9094;">
        <span class="ico">⏳</span>
        <div class="lbl">À faire</div>
        <div class="val"><?= (int)$kpis['pending'] + (int)$kpis['in_progress'] ?></div>
        <div class="sub">en attente / en cours</div>
    </div>
</div>

<!-- Heatmap mensuelle -->
<div class="frep-card" style="margin-bottom:14px;">
    <h3>📅 Charge mensuelle <span style="font-weight:500;color:#9aa9ab;font-size:.78rem;">— total échéances par mois</span></h3>
    <div class="heatmap" style="margin-bottom:24px;">
        <?php for ($m = 1; $m <= 12; $m++):
            $data = $byMonth[$m];
            $total = (int)$data['total'];
            $intensity = $total > 0 ? min(1, $total / $maxMonth) : 0;
            // Couleur en fonction du nombre de retards
            $hasLate = $data['late'] > 0;
            if ($hasLate) {
                $opacity = 0.3 + ($intensity * 0.7);
                $bgColor = "rgba(220, 38, 38, $opacity)";
                $cellClass = 'has-late';
            } else {
                $opacity = 0.2 + ($intensity * 0.7);
                $bgColor = "rgba(21,80,89, $opacity)";
                $cellClass = $total > 0 ? 'has-late' : '';
            }
            $tooltip = $monthNames[$m - 1] . ' ' . $year . ' : ' . $total . ' échéance(s)';
            if ($data['done'] > 0) $tooltip .= ' · ' . $data['done'] . ' faites';
            if ($data['late'] > 0) $tooltip .= ' · ' . $data['late'] . ' en retard';
        ?>
        <div class="heatmap-cell <?= e($cellClass) ?>" style="background:<?= e($bgColor) ?>;" title="<?= e($tooltip) ?>">
            <?= $total ?>
            <span class="lbl"><?= e($monthNames[$m - 1]) ?></span>
        </div>
        <?php endfor; ?>
    </div>
</div>

<div class="frep-grid">
    <!-- Par catégorie -->
    <div class="frep-card">
        <h3>🏷️ Par catégorie</h3>
        <?php if (empty($byCategory)): ?>
        <div class="frep-empty"><div class="icn">📊</div>Pas de données</div>
        <?php else: foreach ($byCategory as $c):
            $cm = $categoryColors[$c['category']] ?? ['icon' => '📋', 'color' => '#155059', 'label' => $c['category']];
            $total = (int)$c['total']; $done = (int)$c['done']; $late = (int)$c['late']; $pending = (int)$c['pending'];
            $pctDone = $total > 0 ? ($done / $total) * 100 : 0;
            $pctPending = $total > 0 ? ($pending / $total) * 100 : 0;
            $pctLate = $total > 0 ? ($late / $total) * 100 : 0;
        ?>
        <div class="cat-bar" style="--c:<?= e($cm['color']) ?>;">
            <div class="cat-bar-head">
                <span class="name"><?= e($cm['icon']) ?> <?= e($cm['label']) ?></span>
                <span class="nums">
                    ✅ <?= $done ?> · ⏳ <?= $pending ?>
                    <?php if ($late > 0): ?>· 🚨 <?= $late ?><?php endif; ?>
                    · Total <?= $total ?>
                </span>
            </div>
            <div class="cat-bar-track">
                <div class="cat-bar-segment done" style="width:<?= $pctDone ?>%;"></div>
                <div class="cat-bar-segment pending" style="width:<?= $pctPending ?>%;"></div>
                <div class="cat-bar-segment late" style="width:<?= $pctLate ?>%;"></div>
            </div>
        </div>
        <?php endforeach; endif; ?>
    </div>

    <!-- Top retards -->
    <div class="frep-card">
        <h3>🚨 Top clients à risque</h3>
        <?php if (empty($topLate)): ?>
        <div class="frep-empty">
            <div class="icn">🎯</div>
            <div style="font-weight:700;color:#1f9d6b;margin-bottom:4px;">Aucun retard</div>
            <div style="font-size:.85rem;">Excellent !</div>
        </div>
        <?php else: foreach ($topLate as $cl): ?>
        <a href="/fiscal/list?status%5B%5D=late&client_id=<?= (int)$cl['id'] ?>" class="client-row" style="text-decoration:none;color:inherit;">
            <div>
                <div class="name">🏢 <?= e($cl['name']) ?></div>
                <div class="meta">Retard maximum : <?= (int)$cl['max_days_late'] ?> jour(s)</div>
            </div>
            <div class="stat">
                <div class="num"><?= (int)$cl['total_late'] ?></div>
                <div class="sub">en retard</div>
            </div>
        </a>
        <?php endforeach; endif; ?>
    </div>
</div>

<!-- Performance collaborateurs -->
<div class="frep-card">
    <h3>👥 Performance collaborateurs <span style="font-weight:500;color:#9aa9ab;font-size:.78rem;">— échéances assignées</span></h3>

    <?php if (empty($collabPerf)): ?>
    <div class="frep-empty">
        <div class="icn">👥</div>
        <div>Aucune échéance assignée à un collaborateur en <?= $year ?>.</div>
    </div>
    <?php else: ?>
    <div class="collab-row head">
        <div>Collaborateur</div>
        <div>Total assigné</div>
        <div>Faites (à temps)</div>
        <div>Retards</div>
    </div>
    <?php foreach ($collabPerf as $c):
        $name = trim(($c['first_name'] ?? '') . ' ' . ($c['last_name'] ?? ''));
        $total = (int)$c['total_assigned']; $done = (int)$c['done']; $onTime = (int)$c['on_time']; $late = (int)$c['late'];
        $rate = $total > 0 ? round(($onTime / $total) * 100) : 0;
    ?>
    <div class="collab-row">
        <div>👤 <?= e($name) ?></div>
        <div class="num"><?= $total ?></div>
        <div class="num done"><?= $done ?> <span style="font-weight:500;color:#9aa9ab;">(<?= $onTime ?>)</span></div>
        <div class="num <?= $late > 0 ? 'late' : '' ?>"><?= $late ?></div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php endif; ?>

</div>
