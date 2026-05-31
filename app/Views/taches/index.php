<!-- Taches -->
<div class="flex-between mb-20">
    <div class="filters">
        <form method="GET" action="/taches" style="display:flex;gap:10px;align-items:center;">
            <input type="text" name="search" placeholder="Rechercher..." value="<?= e($search) ?>">
            <select name="status">
                <option value="">Tous les statuts</option>
                <option value="a_faire" <?= $status === 'a_faire' ? 'selected' : '' ?>>A faire</option>
                <option value="en_cours" <?= $status === 'en_cours' ? 'selected' : '' ?>>En cours</option>
                <option value="en_revue" <?= $status === 'en_revue' ? 'selected' : '' ?>>En revue</option>
                <option value="termine" <?= $status === 'termine' ? 'selected' : '' ?>>Termin&eacute;</option>
                <option value="bloque" <?= $status === 'bloque' ? 'selected' : '' ?>>Bloqu&eacute;</option>
            </select>
            <select name="assigned_to">
                <option value="">Tous les collaborateurs</option>
                <?php foreach ($users as $u): ?>
                <option value="<?= $u['id'] ?>" <?= $assignedTo == $u['id'] ? 'selected' : '' ?>><?= e($u['first_name'] . ' ' . $u['last_name']) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if ($missionId): ?>
            <input type="hidden" name="mission_id" value="<?= $missionId ?>">
            <?php endif; ?>
            <button type="submit" class="btn btn-sm btn-out">Filtrer</button>
            <?php if (!empty($search) || !empty($status) || !empty($assignedTo)): ?>
            <a href="/taches<?= $missionId ? '?mission_id=' . (int)$missionId : '' ?>" class="btn btn-sm btn-out" style="background:#f4f7f7;color:#888;">✕ Reset</a>
            <?php endif; ?>
        </form>
    </div>
    <div class="btn-group">
        <?php if (userCan('taches', 'create')): ?>
        <button class="btn btn-gold" data-modal="m-tache">+ Nouvelle t&acirc;che</button>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <?php if (empty($taches)): ?>
    <div class="empty-state"><div class="icon">&#9745;</div><p>Aucune t&acirc;che trouv&eacute;e</p></div>
    <?php else: ?>
    <table id="tbl-taches">
        <thead><tr><th>R&eacute;f.</th><th>T&acirc;che</th><th>Mission</th><th>Dossier</th><th>Assign&eacute; &agrave;</th><th>Statut</th><th>Progression</th><th>Priorit&eacute;</th><th>&Eacute;ch&eacute;ance</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($taches as $t): ?>
        <tr>
            <td><strong><?= e($t['ref']) ?></strong></td>
            <td><a href="/taches/show?id=<?= $t['id'] ?>"><?= e($t['label']) ?></a></td>
            <td><a href="/missions/show?id=<?= $t['mission_id'] ?? '' ?>"><?= e($t['mission_label'] ?? '-') ?></a></td>
            <td><?= e($t['dossier_label'] ?? '-') ?></td>
            <td><?= e(($t['assigned_first'] ?? '') . ' ' . ($t['assigned_last'] ?? '-')) ?></td>
            <td><?= statusBadge($t['status']) ?></td>
            <td style="width:100px;"><?= progressBar($t['progress'] ?? 0) ?></td>
            <td><?= e(ucfirst($t['priority'] ?? 'normale')) ?></td>
            <td><?= formatDate($t['due_date'] ?? null) ?></td>
            <td class="table-actions">
                <a href="/taches/show?id=<?= $t['id'] ?>" class="btn btn-sm btn-out">Voir</a>
                <?php if (userCan('taches', 'delete')): ?>
                <form method="POST" action="/taches/delete" data-confirm="Supprimer cette t&acirc;che ?">
                    <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                    <input type="hidden" name="id" value="<?= $t['id'] ?>">
                    <button class="btn btn-sm btn-danger">Suppr.</button>
                </form>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?= $pagination->render('/taches') ?>
    <?php endif; ?>
</div>

<!-- Modal Nouvelle Tache -->
<div class="moverlay" id="m-tache">
<div class="modal">
    <div class="mh"><h3>Nouvelle t&acirc;che</h3><button class="close" data-close-modal>&times;</button></div>
    <form method="POST" action="/taches/store">
    <div class="mb">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
        <div class="fg"><label>Intitul&eacute; *</label><input type="text" name="label" required></div>
        <div class="form-row">
            <div class="fg"><label>Mission *</label>
                <select name="mission_id" required>
                    <option value="">S&eacute;lectionner</option>
                    <?php foreach ($missions as $m): ?>
                    <option value="<?= $m['id'] ?>" <?= $missionId == $m['id'] ? 'selected' : '' ?>><?= e($m['ref'] . ' - ' . $m['label'] . ' (' . ($m['dossier_label'] ?? '') . ')') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="fg"><label>Assign&eacute; &agrave;</label>
                <select name="assigned_to">
                    <option value="">Non assign&eacute;</option>
                    <?php foreach ($users as $u): ?>
                    <option value="<?= $u['id'] ?>"><?= e($u['first_name'] . ' ' . $u['last_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-row">
            <div class="fg"><label>&Eacute;ch&eacute;ance</label><input type="date" name="due_date"></div>
            <div class="fg"><label>Priorit&eacute;</label>
                <select name="priority">
                    <option value="basse">Basse</option>
                    <option value="normale" selected>Normale</option>
                    <option value="haute">Haute</option>
                    <option value="urgente">Urgente</option>
                </select>
            </div>
        </div>
        <div class="fg"><label>Heures estim&eacute;es</label><input type="number" name="estimated_hours" step="0.5" min="0"></div>
        <div class="fg"><label>Description</label><textarea name="description" rows="3"></textarea></div>
    </div>
    <div class="mf">
        <button type="button" class="btn btn-out" data-close-modal>Annuler</button>
        <button type="submit" class="btn btn-gold">Cr&eacute;er</button>
    </div>
    </form>
</div>
</div>
