<!-- Missions -->
<div class="flex-between mb-20">
    <div class="filters">
        <form method="GET" action="/missions" style="display:flex;gap:10px;align-items:center;">
            <input type="text" name="search" placeholder="Rechercher..." value="<?= e($search) ?>">
            <select name="status">
                <option value="">Tous les statuts</option>
                <option value="non_demarre" <?= $status === 'non_demarre' ? 'selected' : '' ?>>Non demarr&eacute;</option>
                <option value="en_cours" <?= $status === 'en_cours' ? 'selected' : '' ?>>En cours</option>
                <option value="en_revue" <?= $status === 'en_revue' ? 'selected' : '' ?>>En revue</option>
                <option value="termine" <?= $status === 'termine' ? 'selected' : '' ?>>Termin&eacute;</option>
                <option value="suspendu" <?= $status === 'suspendu' ? 'selected' : '' ?>>Suspendu</option>
            </select>
            <?php if ($dossierId): ?>
            <input type="hidden" name="dossier_id" value="<?= $dossierId ?>">
            <?php endif; ?>
            <button type="submit" class="btn btn-sm btn-out">Filtrer</button>
            <?php if (!empty($search) || !empty($status)): ?>
            <a href="/missions<?= $dossierId ? '?dossier_id=' . (int)$dossierId : '' ?>" class="btn btn-sm btn-out" style="background:#f4f7f7;color:#888;">✕ Reset</a>
            <?php endif; ?>
        </form>
    </div>
    <div class="btn-group">
        <?php if (userCan('missions', 'create')): ?>
        <button class="btn btn-gold" data-modal="m-mission">+ Nouvelle mission</button>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <?php if (empty($missions)): ?>
    <div class="empty-state"><div class="icon">📋</div><p>Aucune mission trouv&eacute;e</p></div>
    <?php else: ?>
    <table id="tbl-missions">
        <thead><tr><th>R&eacute;f.</th><th>Mission</th><th>Dossier</th><th>Nature</th><th>Responsable</th><th>T&acirc;ches</th><th>Statut</th><th>Progression</th><th>&Eacute;ch&eacute;ance</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($missions as $m): ?>
        <tr>
            <td><strong><?= e($m['ref']) ?></strong></td>
            <td><a href="/missions/show?id=<?= $m['id'] ?>"><?= e($m['label']) ?></a></td>
            <td><a href="/dossiers/show?id=<?= $m['dossier_id'] ?? '' ?>"><?= e($m['dossier_label'] ?? '-') ?></a></td>
            <td><?= e($m['nature_name'] ?? '-') ?></td>
            <td><?= e(($m['resp_first'] ?? '') . ' ' . ($m['resp_last'] ?? '')) ?></td>
            <td><span class="badge bg-info"><?= $m['tache_count'] ?></span></td>
            <td><?= statusBadge($m['status']) ?></td>
            <td style="width:100px;"><?= progressBar($m['progress'] ?? 0) ?></td>
            <td><?= formatDate($m['due_date'] ?? null) ?></td>
            <td class="table-actions">
                <a href="/missions/show?id=<?= $m['id'] ?>" class="btn btn-sm btn-out">Voir</a>
                <?php if (userCan('missions', 'delete')): ?>
                <form method="POST" action="/missions/delete" data-confirm="Supprimer cette mission ?">
                    <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                    <input type="hidden" name="id" value="<?= $m['id'] ?>">
                    <button class="btn btn-sm btn-danger">Suppr.</button>
                </form>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?= $pagination->render('/missions') ?>
    <?php endif; ?>
</div>

<!-- Modal Nouvelle Mission -->
<div class="moverlay" id="m-mission">
<div class="modal">
    <div class="mh"><h3>Nouvelle mission</h3><button class="close" data-close-modal>&times;</button></div>
    <form method="POST" action="/missions/store">
    <div class="mb">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
        <div class="fg"><label>Intitul&eacute; *</label><input type="text" name="label" required></div>
        <div class="form-row">
            <div class="fg"><label>Dossier *</label>
                <select name="dossier_id" required>
                    <option value="">S&eacute;lectionner</option>
                    <?php foreach ($dossiers as $d): ?>
                    <option value="<?= $d['id'] ?>" <?= $dossierId == $d['id'] ? 'selected' : '' ?>><?= e($d['ref'] . ' - ' . $d['label']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="fg"><label>Nature</label>
                <select name="nature_id">
                    <option value="">Aucune</option>
                    <?php foreach ($natures as $n): ?>
                    <option value="<?= $n['id'] ?>"><?= e($n['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-row">
            <div class="fg"><label>Responsable</label>
                <select name="responsable_id">
                    <option value="">Aucun</option>
                    <?php foreach ($users as $u): ?>
                    <option value="<?= $u['id'] ?>"><?= e($u['first_name'] . ' ' . $u['last_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="fg"><label>&Eacute;ch&eacute;ance</label><input type="date" name="due_date"></div>
        </div>
        <div class="form-row">
            <div class="fg"><label>Statut</label>
                <select name="status">
                    <option value="non_demarre">Non d&eacute;marr&eacute;</option>
                    <option value="en_cours">En cours</option>
                </select>
            </div>
            <div class="fg"><label>Priorit&eacute;</label>
                <select name="priority">
                    <option value="basse">Basse</option>
                    <option value="normale" selected>Normale</option>
                    <option value="haute">Haute</option>
                    <option value="urgente">Urgente</option>
                </select>
            </div>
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
