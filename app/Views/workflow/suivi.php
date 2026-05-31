<!-- Suivi des travaux -->
<div class="flex-between mb-20">
    <form method="GET" action="/suivi" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
        <select name="dossier_id">
            <option value="">Tous les dossiers</option>
            <?php foreach ($dossiers as $d): ?>
            <option value="<?= $d['id'] ?>" <?= ($filterDossier ?? 0) == $d['id'] ? 'selected' : '' ?>><?= e($d['ref'] . ' - ' . $d['label']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="user_id">
            <option value="">Tous les collaborateurs</option>
            <?php foreach ($users as $u): ?>
            <option value="<?= $u['id'] ?>" <?= ($filterUser ?? 0) == $u['id'] ? 'selected' : '' ?>><?= e($u['first_name'] . ' ' . $u['last_name']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="status">
            <option value="">Tous les statuts</option>
            <option value="en_cours" <?= ($filterStatus ?? '') === 'en_cours' ? 'selected' : '' ?>>En cours</option>
            <option value="non_demarre" <?= ($filterStatus ?? '') === 'non_demarre' ? 'selected' : '' ?>>Non d&eacute;marr&eacute;</option>
            <option value="termine" <?= ($filterStatus ?? '') === 'termine' ? 'selected' : '' ?>>Termin&eacute;</option>
        </select>
        <button type="submit" class="btn btn-sm btn-out">Filtrer</button>
        <?php if (!empty($filterDossier) || !empty($filterUser) || !empty($filterStatus) || !empty($filterMission)): ?>
        <a href="/suivi" class="btn btn-sm btn-out" style="background:#f4f7f7;color:#888;">✕ Reset</a>
        <?php endif; ?>
    </form>
</div>

<div class="grid-3 mb-20">
    <div class="card stat-card"><div class="stat-value"><?= count($dossiers) ?></div><div class="stat-label">Dossiers actifs</div></div>
    <div class="card stat-card"><div class="stat-value"><?= count($missions) ?></div><div class="stat-label">Missions</div></div>
    <div class="card stat-card"><div class="stat-value"><?= count($taches) ?></div><div class="stat-label">T&acirc;ches</div></div>
</div>

<!-- Missions -->
<div class="card" id="section-missions">
    <div class="card-header"><h3>Missions (<?= isset($paginationMissions) ? (int)$paginationMissions->total : count($missions) ?>)</h3></div>
    <?php if (empty($missions)): ?>
    <div class="empty-state"><p>Aucune mission</p></div>
    <?php else: ?>
    <table>
        <thead><tr><th>R&eacute;f.</th><th>Mission</th><th>Nature</th><th>Responsable</th><th>T&acirc;ches</th><th>Progression</th><th>Statut</th><th>&Eacute;ch&eacute;ance</th></tr></thead>
        <tbody>
        <?php foreach ($missions as $m): ?>
        <tr>
            <td><strong><?= e($m['ref']) ?></strong></td>
            <td><a href="/missions/show?id=<?= $m['id'] ?>"><?= e($m['label']) ?></a></td>
            <td><?= e($m['nature_name'] ?? '-') ?></td>
            <td><?= e(($m['resp_first'] ?? '') . ' ' . ($m['resp_last'] ?? '')) ?></td>
            <td><span class="badge bg-info"><?= $m['tache_count'] ?></span></td>
            <td style="width:100px;"><?= progressBar($m['progress'] ?? 0) ?></td>
            <td><?= statusBadge($m['status']) ?></td>
            <td><?= formatDate($m['due_date'] ?? null) ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php if (isset($paginationMissions)): ?>
        <div style="padding:0 16px;">
            <?= $paginationMissions->render('/suivi') ?>
        </div>
    <?php endif; ?>
    <?php endif; ?>
</div>

<!-- Taches -->
<div class="card" id="section-taches">
    <div class="card-header"><h3>T&acirc;ches (<?= isset($pagination) ? (int)$pagination->total : count($taches) ?>)</h3></div>
    <?php if (empty($taches)): ?>
    <div class="empty-state"><p>Aucune t&acirc;che</p></div>
    <?php else: ?>
    <table>
        <thead><tr><th>R&eacute;f.</th><th>T&acirc;che</th><th>Assign&eacute; &agrave;</th><th>Priorit&eacute;</th><th>Progression</th><th>Statut</th><th>&Eacute;ch&eacute;ance</th><th>Mise &agrave; jour</th></tr></thead>
        <tbody>
        <?php foreach ($taches as $t): ?>
        <tr>
            <td><strong><?= e($t['ref']) ?></strong></td>
            <td><a href="/taches/show?id=<?= $t['id'] ?>"><?= e($t['label']) ?></a></td>
            <td><?= e(($t['assigned_first'] ?? '') . ' ' . ($t['assigned_last'] ?? '')) ?></td>
            <td><span class="badge bg-<?= ($t['priority'] ?? '') === 'urgente' ? 'danger' : (($t['priority'] ?? '') === 'haute' ? 'warn' : 'info') ?>"><?= e(ucfirst($t['priority'] ?? 'normale')) ?></span></td>
            <td style="width:80px;"><?= progressBar($t['progress'] ?? 0) ?></td>
            <td><?= statusBadge($t['status']) ?></td>
            <td><?= formatDate($t['due_date'] ?? null) ?></td>
            <td>
                <form method="POST" action="/suivi/update" style="display:flex;gap:5px;align-items:center;">
                    <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                    <input type="hidden" name="tache_id" value="<?= $t['id'] ?>">
                    <select name="status" style="font-size:.8rem;padding:2px;">
                        <option value="a_faire" <?= ($t['status'] ?? '') === 'a_faire' ? 'selected' : '' ?>>A faire</option>
                        <option value="en_cours" <?= ($t['status'] ?? '') === 'en_cours' ? 'selected' : '' ?>>En cours</option>
                        <option value="termine" <?= ($t['status'] ?? '') === 'termine' ? 'selected' : '' ?>>Termin&eacute;</option>
                    </select>
                    <input type="number" name="progress" value="<?= $t['progress'] ?? 0 ?>" min="0" max="100" style="width:55px;font-size:.8rem;padding:2px;">
                    <button class="btn btn-sm btn-gold" style="padding:2px 6px;">OK</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php if (isset($pagination)): ?>
    <?= $pagination->render('/suivi') ?>
    <?php endif; ?>
    <?php endif; ?>
</div>

<!-- Recent Updates -->
<div class="card">
    <div class="card-header"><h3>Mises &agrave; jour r&eacute;centes</h3></div>
    <?php if (empty($recentUpdates)): ?>
    <div class="empty-state"><p>Aucune mise &agrave; jour</p></div>
    <?php else: ?>
    <div style="padding:10px;">
        <?php foreach ($recentUpdates as $upd): ?>
        <div style="display:flex;gap:10px;padding:8px 0;border-bottom:1px solid var(--border);">
            <div style="min-width:35px;height:35px;border-radius:50%;background:var(--navy);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:600;font-size:.75rem;">
                <?= strtoupper(substr($upd['first_name'] ?? '?', 0, 1) . substr($upd['last_name'] ?? '', 0, 1)) ?>
            </div>
            <div style="flex:1;">
                <strong><?= e(($upd['first_name'] ?? '') . ' ' . ($upd['last_name'] ?? '')) ?></strong>
                <span class="text-muted fs-sm">a mis &agrave; jour</span>
                <a href="/taches/show?id=<?= $upd['tache_id'] ?>"><?= e($upd['tache_ref'] ?? '') ?> - <?= e($upd['tache_label'] ?? '') ?></a>
                <span class="text-muted fs-sm">&middot; <?= formatDateTime($upd['created_at']) ?></span>
                <?php if (!empty($upd['comment'])): ?>
                <div style="margin-top:4px;padding:6px;background:var(--cream);border-radius:var(--r);font-size:.82rem;"><?= e($upd['comment']) ?></div>
                <?php endif; ?>
            </div>
            <div><?= statusBadge($upd['status'] ?? '') ?> <span class="text-muted fs-sm"><?= $upd['progress'] ?? 0 ?>%</span></div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>
