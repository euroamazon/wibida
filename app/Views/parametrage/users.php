<!-- Utilisateurs -->
<div class="flex-between mb-20">
    <form method="GET" action="/parametrage/users" style="display:flex;gap:10px;align-items:center;">
        <input type="text" name="search" placeholder="Rechercher un utilisateur..." value="<?= e($search) ?>">
        <button type="submit" class="btn btn-sm btn-out">Filtrer</button>
    </form>
    <?php if (userCan('parametrage', 'create')): ?>
    <button class="btn btn-gold" data-modal="m-user">+ Nouvel utilisateur</button>
    <?php endif; ?>
</div>

<div class="card">
    <?php if (empty($users)): ?>
    <div class="empty-state"><p>Aucun utilisateur trouv&eacute;</p></div>
    <?php else: ?>
    <table>
        <thead><tr><th>Nom</th><th>Email</th><th>R&ocirc;le</th><th>Statut</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): ?>
        <tr>
            <td><strong><?= e($u['first_name'] . ' ' . $u['last_name']) ?></strong></td>
            <td><?= e($u['email']) ?></td>
            <td><span class="badge bg-info"><?= e($u['role_label'] ?? $u['role_name'] ?? '-') ?></span></td>
            <td><span class="badge bg-<?= $u['status'] === 'active' ? 'success' : 'muted' ?>"><?= e(ucfirst($u['status'])) ?></span></td>
            <td class="table-actions">
                <?php if (userCan('parametrage', 'edit')): ?>
                <button class="btn btn-sm btn-out" data-modal="m-edit-user-<?= $u['id'] ?>">Modifier</button>
                <?php endif; ?>
                <?php if (userCan('parametrage', 'delete') && $u['id'] !== Auth::id()): ?>
                <form method="POST" action="/parametrage/users/delete" data-confirm="Supprimer cet utilisateur ?">
                    <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                    <input type="hidden" name="id" value="<?= $u['id'] ?>">
                    <button class="btn btn-sm btn-danger">Suppr.</button>
                </form>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?= $pagination->render('/parametrage/users') ?>
    <?php endif; ?>
</div>

<!-- Edit modals -->
<?php foreach ($users as $u): ?>
<div class="moverlay" id="m-edit-user-<?= $u['id'] ?>">
<div class="modal">
    <div class="mh"><h3>Modifier <?= e($u['first_name']) ?></h3><button class="close" data-close-modal>&times;</button></div>
    <form method="POST" action="/parametrage/users/update">
    <div class="mb">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
        <input type="hidden" name="id" value="<?= $u['id'] ?>">
        <div class="form-row">
            <div class="fg"><label>Pr&eacute;nom *</label><input type="text" name="first_name" value="<?= e($u['first_name']) ?>" required></div>
            <div class="fg"><label>Nom *</label><input type="text" name="last_name" value="<?= e($u['last_name']) ?>" required></div>
        </div>
        <div class="fg"><label>Email *</label><input type="email" name="email" value="<?= e($u['email']) ?>" required></div>
        <div class="fg"><label>Nouveau mot de passe</label><input type="password" name="password" placeholder="Laisser vide pour ne pas changer"></div>
        <div class="form-row">
            <div class="fg"><label>R&ocirc;le *</label>
                <select name="role_id" required>
                    <?php foreach ($roles as $r): ?>
                    <option value="<?= $r['id'] ?>" <?= $u['role_id'] == $r['id'] ? 'selected' : '' ?>><?= e($r['label'] ?? $r['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="fg"><label>Statut</label>
                <select name="status">
                    <option value="active" <?= $u['status'] === 'active' ? 'selected' : '' ?>>Actif</option>
                    <option value="inactive" <?= $u['status'] === 'inactive' ? 'selected' : '' ?>>Inactif</option>
                </select>
            </div>
        </div>
    </div>
    <div class="mf">
        <button type="button" class="btn btn-out" data-close-modal>Annuler</button>
        <button type="submit" class="btn btn-gold">Enregistrer</button>
    </div>
    </form>
</div>
</div>
<?php endforeach; ?>

<!-- Modal Nouvel Utilisateur -->
<div class="moverlay" id="m-user">
<div class="modal">
    <div class="mh"><h3>Nouvel utilisateur</h3><button class="close" data-close-modal>&times;</button></div>
    <form method="POST" action="/parametrage/users/store">
    <div class="mb">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
        <div class="form-row">
            <div class="fg"><label>Pr&eacute;nom *</label><input type="text" name="first_name" required></div>
            <div class="fg"><label>Nom *</label><input type="text" name="last_name" required></div>
        </div>
        <div class="fg"><label>Email *</label><input type="email" name="email" required></div>
        <div class="fg"><label>Mot de passe *</label><input type="password" name="password" required></div>
        <div class="fg"><label>R&ocirc;le *</label>
            <select name="role_id" required>
                <option value="">S&eacute;lectionner</option>
                <?php foreach ($roles as $r): ?>
                <option value="<?= $r['id'] ?>"><?= e($r['label'] ?? $r['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <div class="mf">
        <button type="button" class="btn btn-out" data-close-modal>Annuler</button>
        <button type="submit" class="btn btn-gold">Cr&eacute;er</button>
    </div>
    </form>
</div>
</div>
