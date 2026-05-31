<!-- Calendrier - Vue Semaine -->
<?php $h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); ?>

<div class="bc">
    <a href="/dashboard">🏠</a><span class="sep">/</span>
    <a href="/calendrier">Calendrier</a><span class="sep">/</span>
    <span class="cur">Semaine</span>
</div>

<!-- View switcher -->
<div style="display:flex; gap:6px; margin-bottom:14px; flex-wrap:wrap;">
    <a href="/calendrier?view=month" class="btn btn-sm btn-out" style="padding:6px 14px; text-decoration:none; border-radius:6px;">📅 Mois</a>
    <a href="/calendrier?view=week" class="btn btn-sm" style="background:#155059; color:#fff; padding:6px 14px; text-decoration:none; border-radius:6px; font-weight:600;">📆 Semaine</a>
    <a href="/calendrier?view=day" class="btn btn-sm btn-out" style="padding:6px 14px; text-decoration:none; border-radius:6px;">📋 Jour</a>
    <a href="/calendrier?view=agenda" class="btn btn-sm btn-out" style="padding:6px 14px; text-decoration:none; border-radius:6px;">📜 Agenda</a>
    <div style="flex:1;"></div>
    <button type="button" onclick="getIcalUrl()" class="btn btn-sm btn-out" style="padding:6px 14px; border-radius:6px; cursor:pointer;">🔗 Sync iCal</button>
</div>

<!-- Week navigation -->
<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; flex-wrap:wrap; gap:10px;">
    <div style="display:flex; gap:10px; align-items:center;">
        <a href="/calendrier?view=week&date=<?= $h($prevWeek) ?>" class="btn btn-out btn-sm">← Semaine préc.</a>
        <span style="font-family:'Fraunces', serif; font-size:18px; color:var(--navy);"><?= $h($weekLabel) ?></span>
        <a href="/calendrier?view=week&date=<?= $h($nextWeek) ?>" class="btn btn-out btn-sm">Semaine suiv. →</a>
        <a href="/calendrier?view=week&date=<?= date('Y-m-d') ?>" class="btn btn-out btn-sm">Aujourd'hui</a>
    </div>
    <?php if (userCan('calendrier', 'create')): ?>
        <button class="btn btn-navy btn-sm" onclick="openModal('m-event')">+ Échéance</button>
    <?php endif; ?>
</div>

<!-- Week grid : 7 colonnes -->
<div style="display:grid; grid-template-columns:repeat(7,1fr); gap:6px;">
    <?php foreach ($weekDays as $day): ?>
    <div style="background:<?= $day['is_today'] ? '#e6f1f9' : '#fff' ?>; border:<?= $day['is_today'] ? '2px solid #2d7fb8' : '1px solid #dde6e6' ?>; border-radius:10px; padding:10px 8px; min-height:300px;">
        <div style="text-align:center; padding-bottom:8px; border-bottom:1px solid #dde6e6; margin-bottom:8px;">
            <div style="font-size:.72rem; color:#7e9094; text-transform:uppercase; font-weight:600;"><?= $h(substr($day['day_name'], 0, 3)) ?></div>
            <div style="font-size:1.3rem; font-weight:700; color:<?= $day['is_today'] ? '#2d7fb8' : '#155059' ?>;"><?= $day['day_num'] ?></div>
        </div>

        <?php if (empty($day['events'])): ?>
            <div style="color:#b6c4c4; font-size:.72rem; text-align:center; padding:20px 0;">·</div>
        <?php else: ?>
            <?php foreach ($day['events'] as $ev): ?>
                <div style="background:<?= $h($ev['color']) ?>15; border-left:3px solid <?= $h($ev['color']) ?>; padding:5px 7px; margin-bottom:4px; border-radius:6px; cursor:pointer;" title="<?= $h($ev['title']) ?>">
                    <?php if (!empty($ev['time_start'])): ?>
                        <div style="font-size:.7rem; color:#7e9094; font-weight:600;"><?= $h(substr($ev['time_start'], 0, 5)) ?></div>
                    <?php endif; ?>
                    <div style="font-size:.75rem; color:#103c42; line-height:1.3; overflow:hidden; text-overflow:ellipsis;">
                        <?= $h($ev['title']) ?>
                    </div>
                    <?php if (!empty($ev['client_name'])): ?>
                        <div style="font-size:.65rem; color:#9aa9ab; margin-top:2px;">👤 <?= $h($ev['client_name']) ?></div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
</div>

<!-- Légende -->
<div style="margin-top:16px; padding:12px 16px; background:#f4f7f7; border-radius:10px; font-size:.85rem;">
    <strong style="color:#155059;">Légende :</strong>
    <span style="margin-left:10px;"><span style="display:inline-block; width:10px; height:10px; background:#e0564a; border-radius:6px; margin-right:4px;"></span>TVA</span>
    <span style="margin-left:8px;"><span style="display:inline-block; width:10px; height:10px; background:#2d7fb8; border-radius:6px; margin-right:4px;"></span>CNSS</span>
    <span style="margin-left:8px;"><span style="display:inline-block; width:10px; height:10px; background:#e0a82e; border-radius:6px; margin-right:4px;"></span>IS</span>
    <span style="margin-left:8px;"><span style="display:inline-block; width:10px; height:10px; background:#1f9d6b; border-radius:6px; margin-right:4px;"></span>IR / RDV</span>
    <span style="margin-left:8px;"><span style="display:inline-block; width:10px; height:10px; background:#7a5bd6; border-radius:6px; margin-right:4px;"></span>Bilan</span>
</div>

<!-- Modal créer (réutilise celui du mois) -->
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
                        <input type="date" name="date" required value="<?= date('Y-m-d') ?>">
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
                        <label>Dossier (optionnel)</label>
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
        .then(function(data) {
            if (data.success) {
                prompt('URL iCal :', data.url);
            }
        });
}
</script>
