<!-- Gestion des conges -->
<div class="flex-between mb-20">
    <form method="GET" action="/rh/conges" style="display:flex;gap:10px;align-items:center;">
        <select name="status">
            <option value="">Tous les statuts</option>
            <option value="en_attente" <?= ($statusFilter ?? '') === 'en_attente' ? 'selected' : '' ?>>En attente</option>
            <option value="approuve" <?= ($statusFilter ?? '') === 'approuve' ? 'selected' : '' ?>>Approuv&eacute;</option>
            <option value="refuse" <?= ($statusFilter ?? '') === 'refuse' ? 'selected' : '' ?>>Refus&eacute;</option>
        </select>
        <button type="submit" class="btn btn-sm btn-out">Filtrer</button>
    </form>
    <div class="btn-group">
        <a href="/rh" class="btn btn-sm btn-out">&larr; Employ&eacute;s</a>
        <?php if (userCan('rh', 'create')): ?>
        <button class="btn btn-gold" data-modal="m-conge">+ Nouvelle demande</button>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <?php if (empty($conges)): ?>
    <div class="empty-state"><p>Aucune demande de cong&eacute;</p></div>
    <?php else: ?>
    <table>
        <thead><tr><th>Employ&eacute;</th><th>Type</th><th>D&eacute;but</th><th>Fin</th><th>Motif</th><th>Statut</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($conges as $c): ?>
        <tr>
            <td><strong><?= e(($c['first_name'] ?? '') . ' ' . ($c['last_name'] ?? '')) ?></strong></td>
            <td><span class="badge bg-info"><?= e(ucfirst($c['type'] ?? '-')) ?></span></td>
            <td><?= formatDate($c['start_date'] ?? null) ?></td>
            <td><?= formatDate($c['end_date'] ?? null) ?></td>
            <td class="text-muted"><?= e(mb_strimwidth($c['reason'] ?? '-', 0, 50, '...')) ?></td>
            <td><?= statusBadge($c['status']) ?></td>
            <td class="table-actions">
                <?php if (($c['status'] ?? '') === 'en_attente' && userCan('rh', 'edit')): ?>
                <form method="POST" action="/rh/conges/update" style="display:inline;">
                    <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                    <input type="hidden" name="id" value="<?= $c['id'] ?>">
                    <input type="hidden" name="action" value="approve">
                    <button class="btn btn-sm btn-gold">Approuver</button>
                </form>
                <form method="POST" action="/rh/conges/update" style="display:inline;">
                    <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                    <input type="hidden" name="id" value="<?= $c['id'] ?>">
                    <input type="hidden" name="action" value="reject">
                    <button class="btn btn-sm btn-danger">Refuser</button>
                </form>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?= isset($pagination) ? $pagination->render('/rh/conges') : '' ?>
    <?php endif; ?>
</div>

<!-- Modal Nouvelle Demande -->
<div class="moverlay" id="m-conge">
<div class="modal">
    <div class="mh"><h3>Nouvelle demande de cong&eacute;</h3><button class="close" data-close-modal>&times;</button></div>
    <form method="POST" action="/rh/conges/store">
    <div class="mb">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
        <div class="fg"><label>Employ&eacute; *</label>
            <select name="user_id" required>
                <option value="">S&eacute;lectionner</option>
                <?php foreach ($employees as $emp): ?>
                <option value="<?= $emp['id'] ?>"><?= e($emp['first_name'] . ' ' . $emp['last_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="fg"><label>Type</label>
            <select name="type">
                <option value="conge_annuel">Cong&eacute; annuel</option>
                <option value="maladie">Maladie</option>
                <option value="maternite">Maternit&eacute;</option>
                <option value="sans_solde">Sans solde</option>
                <option value="autre">Autre</option>
            </select>
        </div>
        <div class="form-row">
            <div class="fg"><label>Date d&eacute;but *</label><input type="date" name="start_date" required></div>
            <div class="fg"><label>Date fin *</label><input type="date" name="end_date" required></div>
        </div>
        <div class="fg"><label>Motif</label><textarea name="reason" rows="2"></textarea></div>
    </div>
    <div class="mf">
        <button type="button" class="btn btn-out" data-close-modal>Annuler</button>
        <button type="submit" class="btn btn-gold">Cr&eacute;er</button>
    </div>
    </form>
</div>
</div>
