<?php
/**
 * Vue : Calendrier mensuel des échéances fiscales (Lot 3).
 * Variables : $year, $month, $byDay, $instances, $collaborators, $clients
 */

$statusMeta = TaxObligationService::STATUSES;
$categoryColors = TaxObligationService::CATEGORIES;

$monthNames = [
    1 => 'Janvier', 2 => 'Février', 3 => 'Mars', 4 => 'Avril', 5 => 'Mai', 6 => 'Juin',
    7 => 'Juillet', 8 => 'Août', 9 => 'Septembre', 10 => 'Octobre', 11 => 'Novembre', 12 => 'Décembre'
];

$firstDay = mktime(0, 0, 0, $month, 1, $year);
$daysInMonth = (int)date('t', $firstDay);
$startDow = (int)date('N', $firstDay); // 1=Lun ... 7=Dim
$today = date('Y-m-d');

// Navigation
$prevMonth = $month - 1; $prevYear = $year;
if ($prevMonth < 1) { $prevMonth = 12; $prevYear--; }
$nextMonth = $month + 1; $nextYear = $year;
if ($nextMonth > 12) { $nextMonth = 1; $nextYear++; }
?>

<style>
.cal-wrap { max-width: 1400px; margin: 0 auto; }

.cal-header {
    background: linear-gradient(135deg, #0b2b2f 0%, #155059 100%);
    color: #fff; padding: 18px 24px; border-radius: 14px;
    margin-bottom: 14px;
    display: flex; justify-content: space-between; align-items: center;
    flex-wrap: wrap; gap: 14px;
    box-shadow: 0 4px 14px rgba(15,28,79,.18);
}
.cal-header h1 { margin: 0; color: #fff; font-size: 1.4rem; }
.cal-header .sub { font-size: .82rem; opacity: .85; margin-top: 2px; }

.cal-nav { display: flex; align-items: center; gap: 8px; }
.cal-nav-btn {
    background: rgba(255,255,255,.13); color: #fff; border: 0;
    padding: 8px 14px; border-radius:10px;
    font-weight: 600; cursor: pointer; text-decoration: none;
    font-size: .85rem; transition: all .15s;
    display: inline-flex; align-items: center; gap: 5px;
}
.cal-nav-btn:hover { background: rgba(255,255,255,.22); }
.cal-nav-btn.today { background: #e0a82e; }
.cal-nav-btn.today:hover { background: #c98a1e; }
.cal-month-title { font-size: 1rem; font-weight: 700; margin: 0 8px; }

.cal-tabs { display: flex; gap: 4px; background: #fff; border-radius: 10px; padding: 4px; box-shadow: 0 2px 6px rgba(0,0,0,.05); margin-bottom: 12px; }
.cal-tabs a {
    flex: 1; text-align: center; padding: 9px 14px;
    border-radius:10px; text-decoration: none;
    font-size: .85rem; font-weight: 600; color: #7e9094;
    transition: all .15s;
}
.cal-tabs a.active { background: linear-gradient(135deg, #155059 0%, #155059 100%); color: #fff; }
.cal-tabs a:not(.active):hover { background: #eaf0f0; color: #155059; }

.cal-filters {
    background: #fff; border-radius: 10px; padding: 12px 16px;
    margin-bottom: 14px; display: flex; gap: 10px; flex-wrap: wrap; align-items: end;
    box-shadow: 0 2px 6px rgba(0,0,0,.05);
}
.cal-filters .fg label { font-size: .72rem; color: #7e9094; font-weight: 700; display: block; margin-bottom: 3px; text-transform: uppercase; letter-spacing: .03em; }
.cal-filters .fg select { padding: 7px 11px; border: 1px solid #b6c4c4; border-radius: 6px; font-size: .82rem; min-width: 160px; }
.cal-filters .fg.tight select { min-width: 120px; }

.cal-grid {
    display: grid; grid-template-columns: repeat(7, 1fr);
    gap: 4px; background: #fff; border-radius:14px; padding: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,.06);
}
.cal-dow {
    text-align: center; font-weight: 700; font-size: .72rem;
    color: #7e9094; padding: 8px 0;
    text-transform: uppercase; letter-spacing: .04em;
}
.cal-day {
    background: #f4f7f7; border: 1px solid #dde6e6;
    border-radius:10px; min-height: 110px; padding: 6px;
    position: relative;
    transition: all .12s;
}
.cal-day:hover { background: #fff; border-color: #b6c4c4; box-shadow: 0 2px 8px rgba(0,0,0,.06); }
.cal-day.empty { background: transparent; border: 0; }
.cal-day.today { background: #fdf3dd; border-color: #e0a82e; }
.cal-day.today .day-num { color: #c98a1e; }
.cal-day.weekend { background: #eaf0f0; }
.cal-day.has-events { border-left: 3px solid var(--c, #155059); }

.day-num { font-weight: 700; color: #5a6b6e; font-size: .82rem; margin-bottom: 5px; }
.cal-event {
    display: block; padding: 3px 6px; margin-bottom: 3px;
    border-radius:6px; font-size: .68rem;
    text-decoration: none; color: #155059;
    background: #fff; border: 1px solid #dde6e6;
    overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
    cursor: pointer; transition: all .12s;
}
.cal-event:hover { background: #155059; color: #fff; transform: translateX(1px); }
.cal-event .ic { margin-right: 3px; }
.cal-event.late { background: #fce9e7; border-color: #f0a59d; color: #c0392b; }
.cal-event.late:hover { background: #e0564a; color: #fff; }
.cal-event.done { background: #e6f6ef; border-color: #8fe0bb; color: #15663f; }
.cal-event.done:hover { background: #1f9d6b; color: #fff; }
.cal-event.in-progress { background: #e6f1f9; border-color: #a9d0ec; color: #155059; }

.cal-more {
    display: block; text-align: center;
    background: #eaf0f0; color: #7e9094;
    font-size: .68rem; padding: 2px;
    border-radius:6px; cursor: pointer;
    margin-top: 2px;
}
.cal-more:hover { background: #155059; color: #fff; }

.cal-stats {
    display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
    gap: 10px; margin-bottom: 14px;
}
.cal-stat {
    background: #fff; border-radius: 10px; padding: 12px 14px;
    border-left: 4px solid var(--c, #155059);
    box-shadow: 0 1px 3px rgba(0,0,0,.04);
}
.cal-stat .lbl { font-size: .72rem; color: #7e9094; font-weight: 700; text-transform: uppercase; }
.cal-stat .val { font-size: 1.4rem; font-weight: 700; color: #0b2b2f; line-height: 1.1; }
</style>

<div class="cal-wrap">

<!-- Header -->
<div class="cal-header">
    <div>
        <h1>📅 Calendrier des obligations fiscales</h1>
        <div class="sub">Vue mensuelle des échéances · clique sur une échéance pour la traiter</div>
    </div>
    <div class="cal-nav">
        <a href="?year=<?= $prevYear ?>&month=<?= $prevMonth ?>" class="cal-nav-btn">◀ <?= e($monthNames[$prevMonth]) ?></a>
        <span class="cal-month-title"><?= e($monthNames[$month]) ?> <?= $year ?></span>
        <a href="?year=<?= $nextYear ?>&month=<?= $nextMonth ?>" class="cal-nav-btn"><?= e($monthNames[$nextMonth]) ?> ▶</a>
        <a href="?" class="cal-nav-btn today">📍 Aujourd'hui</a>
    </div>
</div>

<!-- Tabs entre vues -->
<div class="cal-tabs">
    <a href="/fiscal">📊 Tableau de bord</a>
    <a href="/fiscal/calendar" class="active">📅 Calendrier</a>
    <a href="/fiscal/list">📋 Liste à faire</a>
    <a href="/fiscal/clients">👥 Vue clients</a>
    <a href="/fiscal/reports">📈 Reporting</a>
</div>

<!-- Stats du mois -->
<?php
$totalMonth = count($instances);
$doneMonth = $lateMonth = $pendingMonth = 0;
foreach ($instances as $i) {
    if ($i['status'] === 'done') $doneMonth++;
    elseif ($i['status'] === 'late') $lateMonth++;
    elseif (in_array($i['status'], ['pending', 'in_progress'])) $pendingMonth++;
}
?>
<div class="cal-stats">
    <div class="cal-stat" style="--c:#155059;">
        <div class="lbl">📅 Total mois</div>
        <div class="val"><?= $totalMonth ?></div>
    </div>
    <div class="cal-stat" style="--c:#7e9094;">
        <div class="lbl">⏳ À faire</div>
        <div class="val"><?= $pendingMonth ?></div>
    </div>
    <div class="cal-stat" style="--c:#1f9d6b;">
        <div class="lbl">✅ Faites</div>
        <div class="val"><?= $doneMonth ?></div>
    </div>
    <div class="cal-stat" style="--c:#e0564a;">
        <div class="lbl">🚨 En retard</div>
        <div class="val"><?= $lateMonth ?></div>
    </div>
</div>

<!-- Filtres -->
<form method="GET" class="cal-filters">
    <input type="hidden" name="year" value="<?= $year ?>">
    <input type="hidden" name="month" value="<?= $month ?>">
    <div class="fg">
        <label>Collaborateur</label>
        <select name="assigned_to">
            <option value="0">— Tous —</option>
            <?php foreach ($collaborators as $u):
                $name = trim(($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? '')) ?: $u['email']; ?>
            <option value="<?= (int)$u['id'] ?>" <?= inputInt('assigned_to', 0) === (int)$u['id'] ? 'selected' : '' ?>><?= e($name) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="fg">
        <label>Client</label>
        <select name="client_id">
            <option value="0">— Tous —</option>
            <?php foreach ($clients as $cl): ?>
            <option value="<?= (int)$cl['id'] ?>" <?= inputInt('client_id', 0) === (int)$cl['id'] ? 'selected' : '' ?>><?= e($cl['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="fg tight">
        <label>Catégorie</label>
        <select name="category">
            <option value="">— Toutes —</option>
            <?php foreach ($categoryColors as $catKey => $cat): ?>
            <option value="<?= e($catKey) ?>" <?= input('category') === $catKey ? 'selected' : '' ?>><?= e($cat['icon']) ?> <?= e($cat['label']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="fg" style="flex:0 0 auto;">
        <label>&nbsp;</label>
        <button type="submit" class="cal-nav-btn" style="background:#e0a82e;">🔍 Filtrer</button>
    </div>
</form>

<!-- Calendrier -->
<div class="cal-grid">
    <?php foreach (['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'] as $dow): ?>
    <div class="cal-dow"><?= e($dow) ?></div>
    <?php endforeach; ?>

    <?php // Cases vides avant le 1er jour
    for ($i = 1; $i < $startDow; $i++): ?>
    <div class="cal-day empty"></div>
    <?php endfor;

    for ($d = 1; $d <= $daysInMonth; $d++):
        $dateStr = sprintf('%04d-%02d-%02d', $year, $month, $d);
        $isToday = $dateStr === $today;
        $dow = (int)date('N', mktime(0, 0, 0, $month, $d, $year));
        $isWeekend = ($dow === 6 || $dow === 7);
        $events = $byDay[$d] ?? [];
        $maxVisible = 3;
        $hasMore = count($events) > $maxVisible;
        $extraClass = $isToday ? 'today' : ($isWeekend ? 'weekend' : '');
        if (!empty($events)) $extraClass .= ' has-events';

        // Couleur dominante
        $borderColor = '#155059';
        if (!empty($events)) {
            $hasLate = false;
            foreach ($events as $e) if ($e['status'] === 'late') { $hasLate = true; break; }
            if ($hasLate) $borderColor = '#e0564a';
            elseif (!empty($events[0]['color'])) $borderColor = $events[0]['color'];
        }
    ?>
    <div class="cal-day <?= e($extraClass) ?>" style="--c:<?= e($borderColor) ?>;">
        <div class="day-num"><?= $d ?></div>
        <?php foreach (array_slice($events, 0, $maxVisible) as $i):
            $statusClass = $i['status'];
            $title = $i['client_name'] . ' · ' . $i['obligation_name'] . ' · ' . $i['period_label'];
        ?>
        <a href="/fiscal/list?status%5B%5D=pending&status%5B%5D=in_progress&status%5B%5D=late&client_id=<?= (int)$i['client_id'] ?>"
           class="cal-event <?= e($statusClass) ?>" title="<?= e($title) ?>">
            <span class="ic"><?= e($i['icon'] ?? '📋') ?></span><?= e(mb_substr($i['client_name'], 0, 14)) ?>
        </a>
        <?php endforeach; ?>
        <?php if ($hasMore): ?>
        <a href="/fiscal/list?date_from=<?= $dateStr ?>&date_to=<?= $dateStr ?>" class="cal-more">+ <?= count($events) - $maxVisible ?> autres</a>
        <?php endif; ?>
    </div>
    <?php endfor;

    // Cases vides après
    $totalCells = ceil(($startDow - 1 + $daysInMonth) / 7) * 7;
    $remaining = $totalCells - ($startDow - 1 + $daysInMonth);
    for ($i = 0; $i < $remaining; $i++): ?>
    <div class="cal-day empty"></div>
    <?php endfor; ?>
</div>

</div>
