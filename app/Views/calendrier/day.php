<!-- Calendrier - Vue Jour -->
<?php $h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); ?>

<div class="bc">
    <a href="/dashboard">🏠</a><span class="sep">/</span>
    <a href="/calendrier">Calendrier</a><span class="sep">/</span>
    <span class="cur">Jour</span>
</div>

<!-- View switcher -->
<div style="display:flex; gap:6px; margin-bottom:14px; flex-wrap:wrap;">
    <a href="/calendrier?view=month" class="btn btn-sm btn-out" style="padding:6px 14px; text-decoration:none; border-radius:6px;">📅 Mois</a>
    <a href="/calendrier?view=week" class="btn btn-sm btn-out" style="padding:6px 14px; text-decoration:none; border-radius:6px;">📆 Semaine</a>
    <a href="/calendrier?view=day" class="btn btn-sm" style="background:#155059; color:#fff; padding:6px 14px; text-decoration:none; border-radius:6px; font-weight:600;">📋 Jour</a>
    <a href="/calendrier?view=agenda" class="btn btn-sm btn-out" style="padding:6px 14px; text-decoration:none; border-radius:6px;">📜 Agenda</a>
    <div style="flex:1;"></div>
    <button type="button" onclick="getIcalUrl()" class="btn btn-sm btn-out" style="padding:6px 14px; border-radius:6px; cursor:pointer;">🔗 Sync iCal</button>
</div>

<!-- Day navigation -->
<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:18px; flex-wrap:wrap; gap:10px;">
    <div style="display:flex; gap:10px; align-items:center;">
        <a href="/calendrier?view=day&date=<?= $h($prevDay) ?>" class="btn btn-out btn-sm">← Hier</a>
        <span style="font-family:'Fraunces', serif; font-size:20px; color:var(--navy);"><?= $h($dayLabel) ?></span>
        <a href="/calendrier?view=day&date=<?= $h($nextDay) ?>" class="btn btn-out btn-sm">Demain →</a>
        <a href="/calendrier?view=day&date=<?= date('Y-m-d') ?>" class="btn btn-out btn-sm">Aujourd'hui</a>
    </div>
    <?php if (userCan('calendrier', 'create')): ?>
        <button class="btn btn-navy btn-sm" onclick="openModal('m-event')">+ Échéance</button>
    <?php endif; ?>
</div>

<!-- Day timeline -->
<div style="background:#fff; border-radius:14px; padding:24px; box-shadow:0 1px 3px rgba(0,0,0,.06); max-width:900px; margin:0 auto;">
    <?php if (empty($allEvents)): ?>
        <div style="text-align:center; padding:50px 20px; color:#9aa9ab;">
            <div style="font-size:3rem; margin-bottom:10px;">📭</div>
            <p style="font-size:1rem;">Aucun événement prévu ce jour.</p>
            <?php if (userCan('calendrier', 'create')): ?>
                <button class="btn btn-navy" onclick="openModal('m-event')" style="margin-top:10px;">+ Créer un événement</button>
            <?php endif; ?>
        </div>
    <?php else: ?>

        <h2 style="margin:0 0 16px 0; color:#155059; font-size:1.1rem;"><?= count($allEvents) ?> événement(s)</h2>

        <div style="position:relative; padding-left:30px;">
            <div style="position:absolute; left:10px; top:0; bottom:0; width:2px; background:#dde6e6;"></div>

            <?php foreach ($allEvents as $ev): ?>
            <div style="position:relative; margin-bottom:14px;">
                <!-- Dot -->
                <div style="position:absolute; left:-25px; top:8px; width:14px; height:14px; background:<?= $h($ev['color']) ?>; border-radius:50%; border:3px solid #fff; box-shadow:0 0 0 1px <?= $h($ev['color']) ?>;"></div>

                <!-- Card -->
                <div style="background:<?= $h($ev['color']) ?>10; border-left:3px solid <?= $h($ev['color']) ?>; padding:12px 16px; border-radius:10px;">
                    <div style="display:flex; justify-content:space-between; align-items:start; gap:12px; flex-wrap:wrap;">
                        <div style="flex:1; min-width:200px;">
                            <div style="font-weight:600; color:#103c42; font-size:1rem; margin-bottom:4px;"><?= $h($ev['title']) ?></div>
                            <?php if (!empty($ev['time_start'])): ?>
                                <div style="font-size:.85rem; color:<?= $h($ev['color']) ?>; font-weight:600;">
                                    🕐 <?= $h(substr($ev['time_start'], 0, 5)) ?>
                                    <?php if (!empty($ev['time_end'])): ?>
                                        → <?= $h(substr($ev['time_end'], 0, 5)) ?>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($ev['client_name'])): ?>
                                <div style="font-size:.85rem; color:#7e9094; margin-top:4px;">👤 <?= $h($ev['client_name']) ?></div>
                            <?php endif; ?>
                            <?php if (!empty($ev['location'])): ?>
                                <div style="font-size:.85rem; color:#7e9094;">📍 <?= $h($ev['location']) ?></div>
                            <?php endif; ?>
                            <?php if (!empty($ev['user_name'])): ?>
                                <div style="font-size:.85rem; color:#7e9094;">🧑 <?= $h($ev['user_name']) ?></div>
                            <?php endif; ?>
                            <?php if (!empty($ev['notes'])): ?>
                                <div style="font-size:.85rem; color:#54686b; margin-top:6px; padding-top:6px; border-top:1px solid #dde6e6;"><?= $h($ev['notes']) ?></div>
                            <?php endif; ?>
                        </div>
                        <span style="background:<?= $h($ev['color']) ?>; color:#fff; padding:3px 10px; border-radius:10px; font-size:.7rem; font-weight:600; text-transform:uppercase;">
                            <?= $h($ev['type']) ?>
                        </span>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

    <?php endif; ?>
</div>

<!-- Modal créer -->
<?php if (userCan('calendrier', 'create')): ?>
<div class="moverlay" id="m-event">
    <div class="modal">
        <div class="mh">
            <h3>+ Nouvelle échéance</h3>
            <button class="close" data-close-modal type="button">&times;</button>
        </div>
        <form method="POST" action="/calendrier/store">
            <div class="mb">
                <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                <div class="form-row">
                    <div class="fg">
                        <label>Titre *</label>
                        <input type="text" name="title" required>
                    </div>
                    <div class="fg">
                        <label>Date *</label>
                        <input type="date" name="date" required value="<?= $h($dayDate) ?>">
                    </div>
                </div>
                <div class="form-row">
                    <div class="fg">
                        <label>Type</label>
                        <select name="type">
                            <?php foreach ($eventTypes as $k => $lbl): ?>
                                <option value="<?= $h($k) ?>"><?= $h($lbl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="fg">
                        <label>Dossier</label>
                        <select name="dossier_id">
                            <option value="">— Aucun —</option>
                            <?php foreach ($dossiers as $d): ?>
                                <option value="<?= (int)$d['id'] ?>"><?= $h($d['label']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="fg">
                    <label>Notes</label>
                    <textarea name="notes" rows="3"></textarea>
                </div>
            </div>
            <div class="mf">
                <button type="button" class="btn btn-out" data-close-modal>Annuler</button>
                <button type="submit" class="btn btn-navy">Créer</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
function getIcalUrl() {
    fetch('/calendrier/ical-url', { credentials: 'same-origin' })
        .then(function(r) { return r.json(); })
        .then(function(data) { if (data.success) prompt('URL iCal :', data.url); });
}
</script>
