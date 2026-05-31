<!-- Calendrier - Vue Agenda -->
<?php
$h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$jourNoms = ['', 'Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi','Dimanche'];
?>

<div class="bc">
    <a href="/dashboard">🏠</a><span class="sep">/</span>
    <a href="/calendrier">Calendrier</a><span class="sep">/</span>
    <span class="cur">Agenda 30j</span>
</div>

<!-- View switcher -->
<div style="display:flex; gap:6px; margin-bottom:14px; flex-wrap:wrap;">
    <a href="/calendrier?view=month" class="btn btn-sm btn-out" style="padding:6px 14px; text-decoration:none; border-radius:6px;">📅 Mois</a>
    <a href="/calendrier?view=week" class="btn btn-sm btn-out" style="padding:6px 14px; text-decoration:none; border-radius:6px;">📆 Semaine</a>
    <a href="/calendrier?view=day" class="btn btn-sm btn-out" style="padding:6px 14px; text-decoration:none; border-radius:6px;">📋 Jour</a>
    <a href="/calendrier?view=agenda" class="btn btn-sm" style="background:#155059; color:#fff; padding:6px 14px; text-decoration:none; border-radius:6px; font-weight:600;">📜 Agenda</a>
    <div style="flex:1;"></div>
    <button type="button" onclick="getIcalUrl()" class="btn btn-sm btn-out" style="padding:6px 14px; border-radius:6px; cursor:pointer;">🔗 Sync iCal</button>
</div>

<h1 style="font-family:'Fraunces', serif; font-size:1.6rem; color:#155059; margin:0 0 18px 0;">📜 Agenda — 30 prochains jours</h1>

<div style="background:#fff; border-radius:14px; padding:24px; box-shadow:0 1px 3px rgba(0,0,0,.06);">
    <?php if (empty($eventsByDate)): ?>
        <div style="text-align:center; padding:50px 20px; color:#9aa9ab;">
            <div style="font-size:3rem; margin-bottom:10px;">📭</div>
            <p>Aucun événement prévu dans les 30 prochains jours.</p>
        </div>
    <?php else: ?>
        <?php foreach ($eventsByDate as $date => $events):
            $ts = strtotime($date);
            $isToday = $date === date('Y-m-d');
            $isTomorrow = $date === date('Y-m-d', strtotime('+1 day'));
            $dayName = $jourNoms[(int)date('N', $ts)];
            $dayNum = (int)date('j', $ts);
            $monthAbbr = ['','Jan','Fév','Mar','Avr','Mai','Juin','Juil','Août','Sep','Oct','Nov','Déc'][(int)date('n', $ts)];
        ?>
        <div style="display:flex; gap:20px; margin-bottom:18px; padding-bottom:18px; border-bottom:1px solid #f3f4f6;">
            <!-- Date column -->
            <div style="flex:0 0 80px; text-align:center; padding-top:4px;">
                <?php if ($isToday): ?>
                    <div style="background:#2d7fb8; color:#fff; padding:8px; border-radius:10px;">
                        <div style="font-size:.7rem; text-transform:uppercase; opacity:.85;">Aujourd'hui</div>
                        <div style="font-size:1.5rem; font-weight:700;"><?= $dayNum ?></div>
                    </div>
                <?php elseif ($isTomorrow): ?>
                    <div style="background:#e0a82e; color:#fff; padding:8px; border-radius:10px;">
                        <div style="font-size:.7rem; text-transform:uppercase; opacity:.85;">Demain</div>
                        <div style="font-size:1.5rem; font-weight:700;"><?= $dayNum ?></div>
                    </div>
                <?php else: ?>
                    <div style="padding:8px;">
                        <div style="font-size:.7rem; color:#7e9094; text-transform:uppercase;"><?= $h($dayName) ?></div>
                        <div style="font-size:1.5rem; font-weight:700; color:#155059;"><?= $dayNum ?></div>
                        <div style="font-size:.78rem; color:#7e9094;"><?= $h($monthAbbr) ?></div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Events column -->
            <div style="flex:1; min-width:0;">
                <?php foreach ($events as $ev): ?>
                <div style="background:<?= $h($ev['color']) ?>10; border-left:3px solid <?= $h($ev['color']) ?>; padding:10px 14px; margin-bottom:6px; border-radius:6px;">
                    <div style="display:flex; justify-content:space-between; align-items:start; gap:10px; flex-wrap:wrap;">
                        <div style="flex:1; min-width:200px;">
                            <div style="font-weight:600; color:#103c42;"><?= $h($ev['title']) ?></div>
                            <div style="font-size:.78rem; color:#7e9094; margin-top:2px;">
                                <?php if (!empty($ev['time_start'])): ?>
                                    🕐 <?= $h(substr($ev['time_start'], 0, 5)) ?>
                                    <?php if (!empty($ev['time_end'])): ?>→ <?= $h(substr($ev['time_end'], 0, 5)) ?><?php endif; ?>
                                    ·
                                <?php endif; ?>
                                <?php if (!empty($ev['client_name'])): ?>👤 <?= $h($ev['client_name']) ?><?php endif; ?>
                                <?php if (!empty($ev['location'])): ?> · 📍 <?= $h($ev['location']) ?><?php endif; ?>
                            </div>
                        </div>
                        <span style="background:<?= $h($ev['color']) ?>; color:#fff; padding:2px 8px; border-radius:10px; font-size:.65rem; font-weight:600; text-transform:uppercase;">
                            <?= $h($ev['type']) ?>
                        </span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<script>
function getIcalUrl() {
    fetch('/calendrier/ical-url', { credentials: 'same-origin' })
        .then(function(r) { return r.json(); })
        .then(function(data) { if (data.success) prompt('URL iCal :', data.url); });
}
</script>
