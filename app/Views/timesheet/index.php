<!-- Gestion des temps -->
<div class="bc">
    <a href="/mes-taches">&#x1F3E0;</a><span class="sep">/</span><span class="cur">Gestion des temps</span>
</div>

<!-- Timer Widget -->
<div class="ts-timer">
    <div class="ts-display" id="timer-display"><?= ($activeTimer ?? false) ? '00:00:00' : '00:00:00' ?></div>
    <?php if (!($activeTimer ?? false)): ?>
    <form method="POST" action="/timesheet/timer-start" style="display:flex;gap:10px;align-items:center;flex:1;">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
        <select name="dossier_id" class="fsel" style="background:var(--navy);color:#fff;border-color:rgba(255,255,255,.2);" id="ts-dossier">
            <option value="">Dossier</option>
            <?php foreach ($dossiers as $d): ?>
            <option value="<?= $d['id'] ?>"><?= e($d['ref'] . ' - ' . $d['label']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="mission_id" class="fsel" style="background:var(--navy);color:#fff;border-color:rgba(255,255,255,.2);" id="ts-mission">
            <option value="">Mission</option>
        </select>
        <button type="submit" class="ts-btn start">D&eacute;marrer</button>
    </form>
    <?php else: ?>
    <form method="POST" action="/timesheet/timer-stop" style="display:flex;gap:10px;align-items:center;flex:1;">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
        <input type="text" name="description" placeholder="Description du travail..." class="fsel" style="background:var(--navy);color:#fff;border-color:rgba(255,255,255,.2);flex:1;">
        <button type="submit" class="ts-btn stop">Arr&ecirc;ter</button>
    </form>
    <?php endif; ?>
</div>

<!-- Stat Cards -->
<div class="grid-3 mb-20">
    <div class="scard c-gold">
        <div class="sval"><?= $todayHours ?>h</div>
        <div class="slbl">Aujourd'hui</div>
        <div class="sico">&#x23F1;</div>
    </div>
    <div class="scard c-ok">
        <div class="sval"><?= $weekHours ?>h</div>
        <div class="slbl">Cette semaine</div>
        <div class="sico">&#x1F4CA;</div>
    </div>
    <div class="scard c-info">
        <div class="sval"><?= $monthHours ?>h</div>
        <div class="slbl">Ce mois</div>
        <div class="sico">&#x1F4C5;</div>
    </div>
</div>

<!-- Two Column Layout -->
<div class="two-col">
    <!-- Left: Time Entries Table -->
    <div class="card-flush">
        <div class="ch">
            <span class="ctitle">Mes entr&eacute;es de temps</span>
            <div style="display:flex;gap:8px;">
                <a href="/timesheet/export?date_from=<?= e($dateFrom ?? '') ?>&date_to=<?= e($dateTo ?? '') ?>" class="btn btn-sm btn-out">Exporter CSV</a>
                <button class="btn btn-sm btn-gold" data-modal="m-timesheet">+ Saisir</button>
            </div>
        </div>
        <div class="cb">
            <!-- Filters -->
            <form method="GET" action="/timesheet" class="fbar">
                <input type="date" name="date_from" value="<?= e($dateFrom ?? '') ?>" class="fsel">
                <input type="date" name="date_to" value="<?= e($dateTo ?? '') ?>" class="fsel">
                <select name="dossier_id" class="fsel">
                    <option value="">Tous les dossiers</option>
                    <?php foreach ($dossiers as $d): ?>
                    <option value="<?= $d['id'] ?>" <?= ($filterDossier ?? '') == $d['id'] ? 'selected' : '' ?>><?= e($d['ref'] . ' - ' . $d['label']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (userCan('timesheet', 'manage')): ?>
                <select name="user_id" class="fsel">
                    <option value="">Tous les utilisateurs</option>
                    <?php foreach ($users ?? [] as $u): ?>
                    <option value="<?= $u['id'] ?>" <?= ($filterUser ?? '') == $u['id'] ? 'selected' : '' ?>><?= e($u['first_name'] . ' ' . $u['last_name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php endif; ?>
                <button type="submit" class="btn btn-sm btn-out">Filtrer</button>
                <?php
                $hasNonDefaultFilter = !empty($filterDossier) || !empty($filterUser)
                    || (($dateFrom ?? '') !== date('Y-m-01'))
                    || (($dateTo ?? '') !== date('Y-m-t'));
                ?>
                <?php if ($hasNonDefaultFilter): ?>
                <a href="/timesheet" class="btn btn-sm btn-out" style="background:#f4f7f7;color:#888;">✕ Reset</a>
                <?php endif; ?>
            </form>
        </div>
        <?php if (empty($entries ?? $timesheets ?? [])): ?>
        <div class="cb"><div class="empty-state"><div class="icon">&#x23F1;</div><p>Aucune saisie de temps trouv&eacute;e</p></div></div>
        <?php else: ?>
        <table>
            <thead>
                <tr><th>Date</th><th>Dossier</th><th>Mission</th><th>Dur&eacute;e</th><th>Note</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php foreach (($entries ?? $timesheets ?? []) as $ts): ?>
            <tr>
                <td><?= formatDate($ts['date']) ?></td>
                <td><?= ($ts['dossier_ref'] ?? false) ? e($ts['dossier_ref'] . ' - ' . $ts['dossier_label']) : '<span class="text-muted">-</span>' ?></td>
                <td><?= e($ts['mission_label'] ?? '-') ?></td>
                <td><strong><?= number_format($ts['hours'], 2) ?>h</strong></td>
                <td class="text-muted"><?= e(mb_strimwidth($ts['description'] ?? '-', 0, 40, '...')) ?></td>
                <td class="table-actions">
                    <button class="btn btn-sm btn-out" data-modal="m-edit-<?= $ts['id'] ?>">Modifier</button>
                    <form method="POST" action="/timesheet/delete" data-confirm="Supprimer cette entr&eacute;e ?">
                        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                        <input type="hidden" name="id" value="<?= $ts['id'] ?>">
                        <button class="btn btn-sm btn-danger">Suppr.</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php if (isset($pagination)): ?>
        <?= $pagination->render('/timesheet') ?>
        <?php endif; ?>
        <?php endif; ?>
    </div>

    <!-- Right Column -->
    <div>
        <!-- Hours by Mission -->
        <div class="card-flush" style="margin-bottom:16px;" id="section-heures">
            <div class="ch">
                <span class="ctitle">Heures par mission</span>
            </div>
            <div class="cb">
                <?php
                $missionData = $missionsByDossier ?? [];
                if (empty($missionData)): ?>
                <div style="color:var(--muted);font-size:13px;">Aucune donn&eacute;e</div>
                <?php else:
                    $maxMissionHours = max(array_column($missionData, 'hours'));
                    foreach ($missionData as $md):
                        $pct = $maxMissionHours > 0 ? ($md['hours'] / $maxMissionHours) * 100 : 0;
                ?>
                <div class="cb-wrap">
                    <div class="cb-lbl">
                        <span><?= e($md['label'] ?? $md['mission_label'] ?? '-') ?></span>
                        <span><?= number_format($md['hours'], 1) ?>h</span>
                    </div>
                    <div class="cb-track"><div style="width:<?= $pct ?>%;height:100%;background:var(--gold);border-radius:10px;"></div></div>
                </div>
                <?php endforeach; endif; ?>
                <?php if (!empty($paginationMissionStats)): ?>
                    <?= $paginationMissionStats->render('/timesheet') ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Charge by Collaborator -->
        <div class="card-flush" id="section-charge">
            <div class="ch">
                <span class="ctitle">Charge par collaborateur</span>
            </div>
            <div class="cb">
                <?php
                $statsData = $userStats ?? [];
                if (empty($statsData)): ?>
                <div style="color:var(--muted);font-size:13px;">Aucune donn&eacute;e</div>
                <?php else:
                    $maxUserHours = max(array_column($statsData, 'hours'));
                    foreach ($statsData as $us):
                        $pct = $maxUserHours > 0 ? ($us['hours'] / $maxUserHours) * 100 : 0;
                ?>
                <div class="cb-wrap">
                    <div class="cb-lbl">
                        <span><?= e(($us['first_name'] ?? '') . ' ' . ($us['last_name'] ?? '')) ?></span>
                        <span><?= number_format($us['hours'], 1) ?>h</span>
                    </div>
                    <div class="cb-track"><div style="width:<?= $pct ?>%;height:100%;background:var(--info);border-radius:10px;"></div></div>
                </div>
                <?php endforeach; endif; ?>
                <?php if (!empty($paginationUserStats)): ?>
                    <?= $paginationUserStats->render('/timesheet') ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Modal Saisir du temps -->
<div class="moverlay" id="m-timesheet">
<div class="modal">
    <div class="mh"><h3>Saisir du temps</h3><button class="close" data-close-modal>&times;</button></div>
    <form method="POST" action="/timesheet/store">
    <div class="mb">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
        <div class="form-row">
            <div class="fg"><label>Date *</label><input type="date" name="date" value="<?= date('Y-m-d') ?>" required></div>
            <div class="fg"><label>Heures *</label><input type="number" name="hours" step="0.25" min="0.25" required></div>
        </div>
        <div class="form-row">
            <div class="fg"><label>Dossier</label>
                <select name="dossier_id" id="modal-dossier">
                    <option value="">Aucun</option>
                    <?php foreach ($dossiers as $d): ?>
                    <option value="<?= $d['id'] ?>"><?= e($d['ref'] . ' - ' . $d['label']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="fg"><label>Mission</label>
                <select name="mission_id" id="modal-mission">
                    <option value="">Aucune</option>
                </select>
            </div>
        </div>
        <?php if (userCan('timesheet', 'manage')): ?>
        <div class="fg"><label>Collaborateur</label>
            <select name="user_id">
                <?php foreach ($users ?? [] as $u): ?>
                <option value="<?= $u['id'] ?>" <?= $u['id'] == Auth::id() ? 'selected' : '' ?>><?= e($u['first_name'] . ' ' . $u['last_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php endif; ?>
        <div class="fg"><label>Description</label><textarea name="description" rows="3" placeholder="Description du travail effectu&eacute;..."></textarea></div>
    </div>
    <div class="mf">
        <button type="button" class="btn btn-out" data-close-modal>Annuler</button>
        <button type="submit" class="btn btn-gold">Enregistrer</button>
    </div>
    </form>
</div>
</div>

<!-- Modals Edit -->
<?php foreach (($entries ?? $timesheets ?? []) as $ts): ?>
<div class="moverlay" id="m-edit-<?= $ts['id'] ?>">
<div class="modal">
    <div class="mh"><h3>Modifier le temps</h3><button class="close" data-close-modal>&times;</button></div>
    <form method="POST" action="/timesheet/update">
    <div class="mb">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
        <input type="hidden" name="id" value="<?= $ts['id'] ?>">
        <div class="form-row">
            <div class="fg"><label>Date *</label><input type="date" name="date" value="<?= e($ts['date']) ?>" required></div>
            <div class="fg"><label>Heures *</label><input type="number" name="hours" step="0.25" min="0.25" value="<?= $ts['hours'] ?>" required></div>
        </div>
        <div class="form-row">
            <div class="fg"><label>Dossier</label>
                <select name="dossier_id">
                    <option value="">Aucun</option>
                    <?php foreach ($dossiers as $d): ?>
                    <option value="<?= $d['id'] ?>" <?= ($ts['dossier_id'] ?? '') == $d['id'] ? 'selected' : '' ?>><?= e($d['ref'] . ' - ' . $d['label']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="fg"><label>Mission</label>
                <select name="mission_id">
                    <option value="">Aucune</option>
                    <?php foreach ($missions ?? [] as $m): ?>
                    <option value="<?= $m['id'] ?>" <?= ($ts['mission_id'] ?? '') == $m['id'] ? 'selected' : '' ?>><?= e(($m['dossier_label'] ?? '') . ' / ' . $m['label']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="fg"><label>Description</label><textarea name="description" rows="3"><?= e($ts['description'] ?? '') ?></textarea></div>
    </div>
    <div class="mf">
        <button type="button" class="btn btn-out" data-close-modal>Annuler</button>
        <button type="submit" class="btn btn-gold">Mettre &agrave; jour</button>
    </div>
    </form>
</div>
</div>
<?php endforeach; ?>

<?php if ($activeTimer ?? false): ?>
<script>
(function(){
    var startTime = <?= (int)($timerStart ?? 0) ?>;
    var display = document.getElementById('timer-display');
    if (!display) return;
    function updateTimer() {
        var now = Math.floor(Date.now() / 1000);
        var elapsed = now - startTime;
        var h = Math.floor(elapsed / 3600);
        var m = Math.floor((elapsed % 3600) / 60);
        var s = elapsed % 60;
        display.textContent =
            String(h).padStart(2, '0') + ':' +
            String(m).padStart(2, '0') + ':' +
            String(s).padStart(2, '0');
    }
    updateTimer();
    setInterval(updateTimer, 1000);
})();
</script>
<?php endif; ?>

<script>
(function(){
    var missionsByDossier = <?= json_encode($missionsByDossier ?? []) ?>;

    function populateMissions(dossierSelect, missionSelect) {
        var dossierId = dossierSelect.value;
        missionSelect.innerHTML = '<option value="">Mission</option>';
        if (!dossierId || !Array.isArray(missionsByDossier)) return;
        missionsByDossier.forEach(function(m) {
            if (String(m.dossier_id) === String(dossierId)) {
                var opt = document.createElement('option');
                opt.value = m.id;
                opt.textContent = m.label || m.mission_label || '';
                missionSelect.appendChild(opt);
            }
        });
    }

    // Timer selects
    var tsDossier = document.getElementById('ts-dossier');
    var tsMission = document.getElementById('ts-mission');
    if (tsDossier && tsMission) {
        tsDossier.addEventListener('change', function(){ populateMissions(tsDossier, tsMission); });
    }

    // Modal selects
    var modalDossier = document.getElementById('modal-dossier');
    var modalMission = document.getElementById('modal-mission');
    if (modalDossier && modalMission) {
        modalDossier.addEventListener('change', function(){ populateMissions(modalDossier, modalMission); });
    }
})();
</script>
