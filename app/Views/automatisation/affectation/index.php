<!-- Affectation -->
<div class="flex-between mb-20">
    <div class="filters">
        <form method="GET" action="/affectation" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
            <select name="user_id">
                <option value="">Tous les collaborateurs</option>
                <?php foreach ($users as $u): ?>
                <option value="<?= $u['id'] ?>" <?= $filterUser == $u['id'] ? 'selected' : '' ?>><?= e($u['first_name'] . ' ' . $u['last_name']) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="status">
                <option value="">Toutes (à faire + en cours)</option>
                <option value="a_faire" <?= ($filterStatus ?? '') === 'a_faire' ? 'selected' : '' ?>>À faire uniquement</option>
                <option value="en_cours" <?= ($filterStatus ?? '') === 'en_cours' ? 'selected' : '' ?>>En cours uniquement</option>
            </select>
            <button type="submit" class="btn btn-sm btn-out">Filtrer</button>
            <?php if (!empty($filterUser) || !empty($filterStatus)): ?>
            <a href="/affectation" class="btn btn-sm btn-out" style="background:#f4f7f7;color:#888;">✕ Reset</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<!-- Collaborateurs -->
<div class="card mb-20">
    <h3>Collaborateurs</h3>
    <div class="stats4" style="grid-template-columns:repeat(auto-fill, minmax(200px, 1fr));margin-top:10px;">
        <?php foreach ($users as $u): ?>
        <div class="kpi" style="cursor:pointer;" onclick="window.location='/affectation?user_id=<?= $u['id'] ?>'">
            <div style="width:40px;height:40px;border-radius:50%;background:var(--navy);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:600;font-size:.8rem;">
                <?= strtoupper(substr($u['first_name'], 0, 1) . substr($u['last_name'], 0, 1)) ?>
            </div>
            <div>
                <div class="kpi-value" style="font-size:.95rem;"><?= e($u['first_name'] . ' ' . $u['last_name']) ?></div>
                <div class="kpi-label"><?= e($u['role_label'] ?? '-') ?></div>
                <div style="font-size:.75rem;margin-top:2px;">
                    <span class="badge bg-info"><?= $u['active_tasks'] ?> t&acirc;ches</span>
                    <span class="badge bg-warn"><?= $u['active_missions'] ?> missions</span>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Taches non assignees -->
<?php if (!empty($unassignedTaches)): ?>
<div class="card mb-20">
    <div class="card-header">
        <h3>T&acirc;ches non assign&eacute;es (<?= count($unassignedTaches) ?>)</h3>
    </div>
    <table>
        <thead><tr><th>R&eacute;f.</th><th>T&acirc;che</th><th>Mission</th><th>Priorit&eacute;</th><th>&Eacute;ch&eacute;ance</th><th>Affecter &agrave;</th></tr></thead>
        <tbody>
        <?php foreach ($unassignedTaches as $t): ?>
        <tr>
            <td><strong><?= e($t['ref']) ?></strong></td>
            <td><a href="/taches/show?id=<?= $t['id'] ?>"><?= e($t['label']) ?></a></td>
            <td><?= e($t['mission_label'] ?? '-') ?></td>
            <td>
                <span class="badge bg-<?= $t['priority'] === 'urgente' ? 'danger' : ($t['priority'] === 'haute' ? 'warn' : 'info') ?>">
                    <?= e(ucfirst($t['priority'] ?? 'normale')) ?>
                </span>
            </td>
            <td><?= formatDate($t['due_date'] ?? null) ?></td>
            <td>
                <form method="POST" action="/affectation/store" style="display:flex;gap:5px;">
                    <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                    <input type="hidden" name="tache_id" value="<?= $t['id'] ?>">
                    <select name="user_id" required style="min-width:140px;">
                        <option value="">Choisir...</option>
                        <?php foreach ($users as $u): ?>
                        <option value="<?= $u['id'] ?>"><?= e($u['first_name'] . ' ' . $u['last_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-sm btn-gold">Affecter</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<!-- Taches assignees -->
<div class="card">
    <div class="card-header">
        <h3>T&acirc;ches assign&eacute;es (<?= isset($pagination) ? (int)$pagination->total : count($taches) ?>)</h3>
    </div>
    <?php if (empty($taches)): ?>
    <div class="empty-state"><p>Aucune t&acirc;che assign&eacute;e</p></div>
    <?php else: ?>
    <table>
        <thead><tr><th>R&eacute;f.</th><th>T&acirc;che</th><th>Mission</th><th>Dossier</th><th>Assign&eacute; &agrave;</th><th>Statut</th><th>Progression</th><th>Priorit&eacute;</th><th>&Eacute;ch&eacute;ance</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($taches as $t): ?>
        <tr>
            <td><strong><?= e($t['ref']) ?></strong></td>
            <td><a href="/taches/show?id=<?= $t['id'] ?>"><?= e($t['label']) ?></a></td>
            <td><?= e($t['mission_label'] ?? '-') ?></td>
            <td><?= e($t['dossier_label'] ?? '-') ?></td>
            <td><?= e(($t['assigned_first'] ?? '') . ' ' . ($t['assigned_last'] ?? '')) ?></td>
            <td><?= statusBadge($t['status']) ?></td>
            <td style="width:100px;"><?= progressBar($t['progress'] ?? 0) ?></td>
            <td>
                <span class="badge bg-<?= ($t['priority'] ?? '') === 'urgente' ? 'danger' : (($t['priority'] ?? '') === 'haute' ? 'warn' : 'info') ?>">
                    <?= e(ucfirst($t['priority'] ?? 'normale')) ?>
                </span>
            </td>
            <td><?= formatDate($t['due_date'] ?? null) ?></td>
            <td class="table-actions">
                <form method="POST" action="/affectation/delete" data-confirm="Retirer l'affectation ?">
                    <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                    <input type="hidden" name="tache_id" value="<?= $t['id'] ?>">
                    <button class="btn btn-sm btn-danger">Retirer</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php if (isset($pagination)): ?>
    <?= $pagination->render('/affectation') ?>
    <?php endif; ?>
    <?php endif; ?>
</div>
