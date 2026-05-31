<!-- Dossiers clients -->
<div class="bc">
    <a href="/mes-taches">🏠</a><span class="sep">/</span><span class="cur">Dossiers clients</span>
</div>

<form method="GET" action="/dossiers" class="fbar">
    <input type="text" name="search" value="<?= e($search ?? '') ?>" placeholder="🔍 Réf, label, client..." class="fsel" style="min-width:200px;">
    <select name="sector" class="fsel">
        <option value="">Tous les secteurs</option>
        <?php foreach (($allSectors ?? []) as $s): ?>
        <option value="<?= e($s) ?>" <?= ($sector ?? '') === $s ? 'selected' : '' ?>><?= e($s) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="status" class="fsel">
        <option value="">Tous les statuts</option>
        <option value="actif" <?= ($status ?? '') === 'actif' ? 'selected' : '' ?>>Actif</option>
        <option value="en_cours" <?= ($status ?? '') === 'en_cours' ? 'selected' : '' ?>>En cours</option>
        <option value="cloture" <?= ($status ?? '') === 'cloture' ? 'selected' : '' ?>>Clôturé</option>
        <option value="suspendu" <?= ($status ?? '') === 'suspendu' ? 'selected' : '' ?>>Suspendu</option>
    </select>
    <button type="submit" class="btn btn-sm btn-out">Filtrer</button>
    <?php if (!empty($search) || !empty($sector) || !empty($status)): ?>
    <a href="/dossiers" class="btn btn-sm btn-out" style="background:#f4f7f7;color:#888;">✕ Reset</a>
    <?php endif; ?>
    <?php if (userCan('dossiers', 'create')): ?>
    <button type="button" class="btn btn-navy" style="margin-left:auto;" data-modal="m-dossier">+ Nouveau dossier</button>
    <?php endif; ?>
</form>

<div class="card-flush">
    <div class="ch">
        <span class="ctitle">Dossiers clients</span>
    </div>
    <?php if (empty($dossiers)): ?>
    <div class="empty-state"><div class="icon">📁</div><p>Aucun dossier trouvé</p></div>
    <?php else: ?>
    <table id="tbl-dossiers">
        <thead>
            <tr>
                <th>Réf.</th>
                <th>Client</th>
                <th>Secteur</th>
                <th>Responsable</th>
                <th>Missions</th>
                <th>Statut</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($dossiers as $d): ?>
        <tr>
            <td><strong><?= e($d['ref']) ?></strong></td>
            <td><?= e($d['client_name'] ?? '-') ?></td>
            <td><?= e($d['sector'] ?? '-') ?></td>
            <td><?= e(($d['resp_first'] ?? '') . ' ' . ($d['resp_last'] ?? '')) ?></td>
            <td><span class="badge bg-info"><?= $d['mission_count'] ?></span></td>
            <td><?= statusBadge($d['status']) ?></td>
            <td class="table-actions">
                <a href="/dossiers/show?id=<?= $d['id'] ?>" class="btn btn-out btn-sm">Voir</a>
                <?php if (userCan('dossiers', 'edit')): ?>
                <a href="/dossiers/edit?id=<?= $d['id'] ?>" class="btn btn-out btn-sm">Modifier</a>
                <?php endif; ?>
                <?php if (userCan('dossiers', 'delete')): ?>
                <form method="POST" action="/dossiers/delete" data-confirm="Supprimer ce dossier ?">
                    <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                    <input type="hidden" name="id" value="<?= $d['id'] ?>">
                    <button class="btn btn-sm btn-danger">Suppr.</button>
                </form>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?= $pagination->render('/dossiers') ?>
    <?php endif; ?>
</div>

<!-- Modal Nouveau Dossier -->
<div class="moverlay" id="m-dossier">
<div class="modal">
    <div class="mh"><h3>Nouveau dossier</h3><button class="close" data-close-modal>&times;</button></div>
    <form method="POST" action="/dossiers/store">
    <div class="mb">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
        <div class="fg"><label>Intitulé *</label><input type="text" name="label" required></div>
        <div class="form-row">
            <div class="fg"><label>Client *</label>
                <select name="client_id" required>
                    <option value="">Sélectionner</option>
                    <?php foreach ($clients as $c): ?>
                    <option value="<?= $c['id'] ?>"><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="fg"><label>Responsable</label>
                <select name="responsable_id">
                    <option value="">Aucun</option>
                    <?php foreach ($users as $u): ?>
                    <option value="<?= $u['id'] ?>"><?= e($u['first_name'] . ' ' . $u['last_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="fg"><label>Secteur d'activité</label><input type="text" name="sector"></div>
        <div class="fg"><label>Notes</label><textarea name="notes" rows="3"></textarea></div>
    </div>
    <div class="mf">
        <button type="button" class="btn btn-out" data-close-modal>Annuler</button>
        <button type="submit" class="btn btn-gold">Créer</button>
    </div>
    </form>
</div>
</div>
