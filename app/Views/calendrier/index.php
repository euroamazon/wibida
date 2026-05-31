<!-- Breadcrumb -->
<div class="bc"><a href="/mes-taches">&#127968;</a><span class="sep">/</span><span class="cur">Calendrier fiscal</span></div>

<!-- View switcher -->
<div style="display:flex; gap:6px; margin-bottom:14px; flex-wrap:wrap;">
    <a href="/calendrier?view=month" class="btn btn-sm" style="background:#155059; color:#fff; padding:6px 14px; text-decoration:none; border-radius:6px; font-weight:600;">📅 Mois</a>
    <a href="/calendrier?view=week" class="btn btn-sm btn-out" style="padding:6px 14px; text-decoration:none; border-radius:6px;">📆 Semaine</a>
    <a href="/calendrier?view=day" class="btn btn-sm btn-out" style="padding:6px 14px; text-decoration:none; border-radius:6px;">📋 Jour</a>
    <a href="/calendrier?view=agenda" class="btn btn-sm btn-out" style="padding:6px 14px; text-decoration:none; border-radius:6px;">📜 Agenda</a>
    <div style="flex:1;"></div>
    <button type="button" onclick="getIcalUrl()" class="btn btn-sm btn-out" style="padding:6px 14px; border-radius:6px; cursor:pointer;">🔗 Sync iCal</button>
</div>

<!-- Filtres -->
<form method="GET" action="/calendrier" style="display:flex; gap:8px; margin-bottom:14px; flex-wrap:wrap;">
    <input type="hidden" name="view" value="month">
    <input type="hidden" name="year" value="<?= (int)$year ?>">
    <input type="hidden" name="month" value="<?= (int)$month ?>">
    <select name="type" onchange="this.form.submit()" style="padding:6px 10px; border:1px solid #c4d0d0; border-radius:6px; font-size:.85rem;">
        <option value="">Tous les types</option>
        <option value="tva" <?= ($_GET['type'] ?? '') === 'tva' ? 'selected' : '' ?>>TVA</option>
        <option value="cnss" <?= ($_GET['type'] ?? '') === 'cnss' ? 'selected' : '' ?>>CNSS</option>
        <option value="is" <?= ($_GET['type'] ?? '') === 'is' ? 'selected' : '' ?>>IS</option>
        <option value="ir" <?= ($_GET['type'] ?? '') === 'ir' ? 'selected' : '' ?>>IR</option>
        <option value="rdv" <?= ($_GET['type'] ?? '') === 'rdv' ? 'selected' : '' ?>>Rendez-vous</option>
        <option value="obligation" <?= ($_GET['type'] ?? '') === 'obligation' ? 'selected' : '' ?>>Obligations fiscales</option>
    </select>
    <?php if (!empty($clientsList ?? [])): ?>
    <select name="client_id" onchange="this.form.submit()" style="padding:6px 10px; border:1px solid #c4d0d0; border-radius:6px; font-size:.85rem;">
        <option value="">Tous les clients</option>
        <?php foreach ($clientsList as $c): ?>
            <option value="<?= (int)$c['id'] ?>" <?= ((int)($_GET['client_id'] ?? 0) === (int)$c['id']) ? 'selected' : '' ?>><?= e($c['name']) ?></option>
        <?php endforeach; ?>
    </select>
    <?php endif; ?>
</form>

<!-- Month navigation -->
<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;">
    <div style="display:flex;align-items:center;gap:14px;">
        <a href="/calendrier?year=<?= $prevYear ?>&month=<?= $prevMonth ?>" class="btn btn-out btn-sm">&larr; Mois pr&eacute;c&eacute;dent</a>
        <span style="font-family:'Fraunces', serif;font-size:18px;color:var(--navy);min-width:180px;text-align:center;"><?= e($monthLabel) ?></span>
        <a href="/calendrier?year=<?= $nextYear ?>&month=<?= $nextMonth ?>" class="btn btn-out btn-sm">Mois suivant &rarr;</a>
    </div>
    <?php if (userCan('calendrier', 'create')): ?>
    <button class="btn btn-navy btn-sm" onclick="openModal('m-event')">+ &Eacute;ch&eacute;ance</button>
    <?php endif; ?>
</div>

<script>
function getIcalUrl() {
    fetch('/calendrier/ical-url', { credentials: 'same-origin' })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.success) {
                prompt('URL de synchronisation iCal :\n(Copiez-collez dans Google Calendar / Outlook / Calendrier Mac)', data.url);
            }
        })
        .catch(function() { alert('Erreur'); });
}
</script>


<!-- Calendar legend -->
<div class="cal-legend">
    <span class="cal-legend-item"><span class="cal-dot" style="background:var(--danger);"></span>TVA</span>
    <span class="cal-legend-item"><span class="cal-dot" style="background:var(--info);"></span>CNSS</span>
    <span class="cal-legend-item"><span class="cal-dot" style="background:var(--warn);"></span>IS</span>
    <span class="cal-legend-item"><span class="cal-dot" style="background:var(--success);"></span>IR</span>
</div>

<!-- Calendar grid -->
<div class="cal-grid">
    <div class="cal-header">Lun</div>
    <div class="cal-header">Mar</div>
    <div class="cal-header">Mer</div>
    <div class="cal-header">Jeu</div>
    <div class="cal-header">Ven</div>
    <div class="cal-header">Sam</div>
    <div class="cal-header">Dim</div>

    <?php
    // Previous month filler days
    $firstDay = mktime(0, 0, 0, $month, 1, $year);
    $startWeekday = (int)date('N', $firstDay); // 1=Monday
    $prevMonthDays = (int)date('t', mktime(0, 0, 0, $month - 1, 1, $year));
    for ($i = $startWeekday - 1; $i > 0; $i--):
        $d = $prevMonthDays - $i + 1;
    ?>
    <div class="cal-day other-month">
        <div class="day-num"><?= $d ?></div>
    </div>
    <?php endfor; ?>

    <?php
    $daysInMonth = (int)date('t', $firstDay);
    $today = date('Y-m-d');
    $eventsByDay = [];
    foreach ($events as $ev) {
        $day = (int)date('j', strtotime($ev['date']));
        $eventsByDay[$day][] = $ev;
    }

    $typeColors = [
        'tva' => 'var(--danger)',
        'cnss' => 'var(--info)',
        'is' => 'var(--warn)',
        'ir' => 'var(--success)',
    ];

    for ($dayNum = 1; $dayNum <= $daysInMonth; $dayNum++):
        $dateStr = sprintf('%04d-%02d-%02d', $year, $month, $dayNum);
        $isToday = ($dateStr === $today);
        $dayEvents = $eventsByDay[$dayNum] ?? [];
    ?>
    <div class="cal-day<?= $isToday ? ' today' : '' ?>">
        <div class="day-num"><?= $dayNum ?></div>
        <?php foreach ($dayEvents as $ev):
            $color = $typeColors[$ev['type'] ?? ''] ?? 'var(--navy)';
        ?>
        <div class="event" style="background:<?= $color ?>;color:#fff;" title="<?= e($ev['title']) ?>"><?= e($ev['title']) ?></div>
        <?php endforeach; ?>
    </div>
    <?php endfor; ?>

    <?php
    // Next month filler days
    $totalCells = ($startWeekday - 1) + $daysInMonth;
    $remainder = $totalCells % 7;
    if ($remainder > 0):
        for ($i = 1; $i <= 7 - $remainder; $i++):
    ?>
    <div class="cal-day other-month">
        <div class="day-num"><?= $i ?></div>
    </div>
    <?php endfor; endif; ?>
</div>

<!-- Upcoming deadlines -->
<div class="card-flush" style="margin-top:20px;">
    <div style="padding:12px 16px;border-bottom:1px solid var(--border);">
        <h3 style="margin:0;font-family:'Fraunces', serif;font-size:16px;color:var(--navy);">&Eacute;ch&eacute;ances du mois (<?= (int)($totalEvents ?? count($events)) ?>)</h3>
    </div>
    <?php if (empty($events)): ?>
    <div class="empty-state"><p>Aucune &eacute;ch&eacute;ance ce mois</p></div>
    <?php else: ?>
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Type</th>
                <th>Obligation</th>
                <th>Concern&eacute;</th>
                <th>Statut</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($events as $ev): ?>
        <tr>
            <td><?= formatDate($ev['date'] ?? null) ?></td>
            <td><span class="badge bg-<?= match($ev['type'] ?? '') { 'tva' => 'danger', 'cnss' => 'info', 'is' => 'warn', 'ir' => 'success', default => 'info' } ?>"><?= e(strtoupper($ev['type'] ?? '-')) ?></span></td>
            <td><strong><?= e($ev['title']) ?></strong></td>
            <td>
                <?php if (!empty($ev['dossier_id'])):
                    $dossierLabel = '-';
                    foreach ($dossiers as $d) {
                        if ($d['id'] == $ev['dossier_id']) { $dossierLabel = $d['ref'] . ' - ' . $d['label']; break; }
                    }
                ?>
                <?= e($dossierLabel) ?>
                <?php else: ?>
                -
                <?php endif; ?>
            </td>
            <td><?= statusBadge($ev['status'] ?? 'a_venir') ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <div style="padding:0 16px;">
        <?= $pagination->render('/calendrier') ?>
    </div>
    <?php endif; ?>
</div>

<!-- Modal Echeance -->
<div class="moverlay" id="m-event">
<div class="modal">
    <div class="mh"><h3>Nouvelle &eacute;ch&eacute;ance fiscale</h3><button class="close" data-close-modal>&times;</button></div>
    <form method="POST" action="/calendrier/store">
    <div class="mb">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
        <div class="fg"><label>Titre *</label><input type="text" name="title" required></div>
        <div class="form-row">
            <div class="fg"><label>Date *</label><input type="date" name="date" required></div>
            <div class="fg"><label>Type</label>
                <select name="type">
                    <?php foreach ($eventTypes as $code => $label): ?>
                    <option value="<?= $code ?>"><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-row">
            <div class="fg"><label>Dossier</label>
                <select name="dossier_id">
                    <option value="">Aucun</option>
                    <?php foreach ($dossiers as $d): ?>
                    <option value="<?= $d['id'] ?>"><?= e($d['ref'] . ' - ' . $d['label']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="fg"><label>R&eacute;currence</label>
                <select name="recurrence_rule">
                    <option value="">Aucune</option>
                    <option value="mensuel">Mensuel</option>
                    <option value="trimestriel">Trimestriel</option>
                    <option value="annuel">Annuel</option>
                </select>
            </div>
        </div>
        <div class="fg"><label>Notes</label><textarea name="notes" rows="2"></textarea></div>
    </div>
    <div class="mf">
        <button type="button" class="btn btn-out" data-close-modal>Annuler</button>
        <button type="submit" class="btn btn-navy">Cr&eacute;er</button>
    </div>
    </form>
</div>
</div>
