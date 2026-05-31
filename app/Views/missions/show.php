<!-- Mission detail -->
<div class="flex-between mb-20">
    <div>
        <span class="badge bg-navy-badge"><?= e($mission['ref']) ?></span>
        <?= statusBadge($mission['status']) ?>
    </div>
    <div class="btn-group">
        <a href="/dossiers/show?id=<?= $mission['dossier_id'] ?>" class="btn btn-sm btn-out">&larr; Dossier <?= e($mission['dossier_ref']) ?></a>
        <a href="/missions" class="btn btn-sm btn-out">&larr; Toutes les missions</a>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <h3>Informations</h3>
        <div style="margin-top:10px;">
            <div class="flex-between" style="padding:6px 0;border-bottom:1px solid var(--border);"><span class="text-muted">Dossier</span><strong><a href="/dossiers/show?id=<?= $mission['dossier_id'] ?>"><?= e($mission['dossier_label']) ?></a></strong></div>
            <div class="flex-between" style="padding:6px 0;border-bottom:1px solid var(--border);"><span class="text-muted">Nature</span><strong><?= e($mission['nature_name'] ?? '-') ?></strong></div>
            <div class="flex-between" style="padding:6px 0;border-bottom:1px solid var(--border);"><span class="text-muted">Responsable</span><strong><?= e(($mission['resp_first'] ?? '') . ' ' . ($mission['resp_last'] ?? '-')) ?></strong></div>
            <div class="flex-between" style="padding:6px 0;border-bottom:1px solid var(--border);"><span class="text-muted">&Eacute;ch&eacute;ance</span><strong><?= formatDate($mission['due_date'] ?? null) ?></strong></div>
            <div class="flex-between" style="padding:6px 0;border-bottom:1px solid var(--border);"><span class="text-muted">Priorit&eacute;</span><strong><?= e(ucfirst($mission['priority'] ?? 'normale')) ?></strong></div>
            <div class="flex-between" style="padding:6px 0;border-bottom:1px solid var(--border);"><span class="text-muted">Cr&eacute;&eacute; le</span><strong><?= formatDate($mission['created_at']) ?></strong></div>
        </div>
        <?php if (!empty($mission['description'])): ?>
        <div style="margin-top:10px;padding:10px;background:var(--cream);border-radius:var(--r);font-size:.85rem;">
            <?= nl2br(e($mission['description'])) ?>
        </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <h3>Progression</h3>
        <div style="margin-top:15px;text-align:center;">
            <div style="font-size:2rem;font-weight:700;color:var(--navy);"><?= $mission['progress'] ?? 0 ?>%</div>
            <?= progressBar($mission['progress'] ?? 0) ?>
        </div>
        <div class="stats4" style="grid-template-columns:repeat(2,1fr);margin-top:15px;">
            <div class="kpi">
                <div class="kpi-icon bg-info">&#128203;</div>
                <div><div class="kpi-value"><?= count($taches) ?></div><div class="kpi-label">T&acirc;ches</div></div>
            </div>
            <div class="kpi">
                <div class="kpi-icon bg-success">&#10003;</div>
                <div><div class="kpi-value"><?= count(array_filter($taches, fn($t) => $t['status'] === 'termine')) ?></div><div class="kpi-label">Termin&eacute;es</div></div>
            </div>
        </div>
        <?php if (userCan('missions', 'edit')): ?>
        <form method="POST" action="/missions/update" style="margin-top:15px;">
            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
            <input type="hidden" name="id" value="<?= $mission['id'] ?>">
            <input type="hidden" name="label" value="<?= e($mission['label']) ?>">
            <input type="hidden" name="dossier_id" value="<?= $mission['dossier_id'] ?>">
            <input type="hidden" name="nature_id" value="<?= $mission['nature_id'] ?? '' ?>">
            <input type="hidden" name="responsable_id" value="<?= $mission['responsable_id'] ?? '' ?>">
            <input type="hidden" name="priority" value="<?= $mission['priority'] ?? 'normale' ?>">
            <input type="hidden" name="due_date" value="<?= $mission['due_date'] ?? '' ?>">
            <input type="hidden" name="description" value="<?= e($mission['description'] ?? '') ?>">
            <div class="form-row">
                <div class="fg">
                    <label>Statut</label>
                    <select name="status">
                        <option value="non_demarre" <?= ($mission['status'] ?? '') === 'non_demarre' ? 'selected' : '' ?>>Non d&eacute;marr&eacute;</option>
                        <option value="en_cours" <?= ($mission['status'] ?? '') === 'en_cours' ? 'selected' : '' ?>>En cours</option>
                        <option value="en_revue" <?= ($mission['status'] ?? '') === 'en_revue' ? 'selected' : '' ?>>En revue</option>
                        <option value="termine" <?= ($mission['status'] ?? '') === 'termine' ? 'selected' : '' ?>>Termin&eacute;</option>
                        <option value="suspendu" <?= ($mission['status'] ?? '') === 'suspendu' ? 'selected' : '' ?>>Suspendu</option>
                    </select>
                </div>
                <div class="fg">
                    <label>Progression</label>
                    <input type="number" name="progress" min="0" max="100" value="<?= $mission['progress'] ?? 0 ?>">
                </div>
            </div>
            <button type="submit" class="btn btn-sm btn-gold" style="margin-top:5px;">Mettre &agrave; jour</button>
        </form>
        <?php endif; ?>
    </div>
</div>

<!-- Taches de la mission -->
<div class="card">
    <div class="card-header">
        <h3>T&acirc;ches (<?= count($taches) ?>)</h3>
        <?php if (userCan('taches', 'create')): ?>
        <button class="btn btn-sm btn-gold" data-modal="m-tache">+ Nouvelle t&acirc;che</button>
        <?php endif; ?>
    </div>
    <?php if (empty($taches)): ?>
    <div class="empty-state"><p>Aucune t&acirc;che</p></div>
    <?php else: ?>
    <table>
        <thead><tr><th>R&eacute;f.</th><th>T&acirc;che</th><th>Assign&eacute; &agrave;</th><th>Statut</th><th>Progression</th><th>Priorit&eacute;</th><th>&Eacute;ch&eacute;ance</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($taches as $t): ?>
        <tr>
            <td><?= e($t['ref'] ?? '-') ?></td>
            <td><a href="/taches/show?id=<?= $t['id'] ?>"><?= e($t['label']) ?></a></td>
            <td><?= e(($t['assigned_first'] ?? '') . ' ' . ($t['assigned_last'] ?? '-')) ?></td>
            <td><?= statusBadge($t['status']) ?></td>
            <td style="width:100px;"><?= progressBar($t['progress'] ?? 0) ?></td>
            <td><?= e(ucfirst($t['priority'] ?? 'normale')) ?></td>
            <td><?= formatDate($t['due_date'] ?? null) ?></td>
            <td class="table-actions">
                <a href="/taches/show?id=<?= $t['id'] ?>" class="btn btn-sm btn-out">Voir</a>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<!-- Modal Nouvelle Tache -->
<div class="moverlay" id="m-tache">
<div class="modal">
    <div class="mh"><h3>Nouvelle t&acirc;che</h3><button class="close" data-close-modal>&times;</button></div>
    <form method="POST" action="/taches/store">
    <div class="mb">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
        <input type="hidden" name="mission_id" value="<?= $mission['id'] ?>">
        <div class="fg"><label>Intitul&eacute; *</label><input type="text" name="label" required></div>
        <div class="form-row">
            <div class="fg"><label>Assign&eacute; &agrave;</label>
                <select name="assigned_to">
                    <option value="">Non assign&eacute;</option>
                    <?php foreach ($users as $u): ?>
                    <option value="<?= $u['id'] ?>"><?= e($u['first_name'] . ' ' . $u['last_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="fg"><label>&Eacute;ch&eacute;ance</label><input type="date" name="due_date"></div>
        </div>
        <div class="form-row">
            <div class="fg"><label>Priorit&eacute;</label>
                <select name="priority">
                    <option value="basse">Basse</option>
                    <option value="normale" selected>Normale</option>
                    <option value="haute">Haute</option>
                    <option value="urgente">Urgente</option>
                </select>
            </div>
            <div class="fg"><label>Heures estim&eacute;es</label><input type="number" name="estimated_hours" step="0.5" min="0"></div>
        </div>
        <div class="fg"><label>Description</label><textarea name="description" rows="3"></textarea></div>
    </div>
    <div class="mf">
        <button type="button" class="btn btn-out" data-close-modal>Annuler</button>
        <button type="submit" class="btn btn-gold">Cr&eacute;er</button>
    </div>
    </form>
</div>
</div>
