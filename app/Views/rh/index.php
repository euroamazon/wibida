<!-- Ressources humaines -->
<div class="grid-3 mb-20">
    <div class="card stat-card"><div class="stat-value"><?= $totalEmployees ?></div><div class="stat-label">Total employ&eacute;s</div></div>
    <div class="card stat-card"><div class="stat-value"><?= $activeEmployees ?></div><div class="stat-label">Actifs</div></div>
    <div class="card stat-card"><div class="stat-value"><?= $onLeave ?></div><div class="stat-label">En cong&eacute;</div></div>
</div>

<div class="flex-between mb-20">
    <form method="GET" action="/rh" style="display:flex;gap:10px;align-items:center;">
        <input type="text" name="search" placeholder="🔍 Rechercher un employ&eacute;..." value="<?= e($search) ?>">
        <button type="submit" class="btn btn-sm btn-out">Filtrer</button>
        <?php if (!empty($search)): ?>
        <a href="/rh" class="btn btn-sm btn-out" style="background:#f4f7f7;color:#888;">✕ Reset</a>
        <?php endif; ?>
    </form>
    <div class="btn-group">
        <a href="/rh/conges" class="btn btn-sm btn-out">Cong&eacute;s</a>
        <?php if (userCan('rh', 'create')): ?>
        <button class="btn btn-gold" data-modal="m-employee">+ Nouveau profil</button>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <?php if (empty($employees)): ?>
    <div class="empty-state"><p>Aucun employ&eacute;</p></div>
    <?php else: ?>
    <table>
        <thead><tr><th>Nom</th><th>Email</th><th>Poste</th><th>D&eacute;partement</th><th>Date embauche</th><th>Contrat</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($employees as $emp): ?>
        <tr>
            <td><strong><?= e(($emp['first_name'] ?? '') . ' ' . ($emp['last_name'] ?? '')) ?></strong></td>
            <td><?= e($emp['email'] ?? '-') ?></td>
            <td><?= e($emp['position'] ?? '-') ?></td>
            <td><?= e($emp['department'] ?? '-') ?></td>
            <td><?= formatDate($emp['hire_date'] ?? null) ?></td>
            <td><span class="badge"><?= e(strtoupper($emp['contract_type'] ?? '-')) ?></span></td>
            <td class="table-actions">
                <?php if (userCan('rh', 'edit')): ?>
                <button class="btn btn-sm btn-out" data-modal="m-edit-emp-<?= $emp['id'] ?>">Modifier</button>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?= $pagination->render('/rh') ?>
    <?php endif; ?>
</div>

<!-- Edit modals -->
<?php foreach ($employees as $emp): ?>
<div class="moverlay" id="m-edit-emp-<?= $emp['id'] ?>">
<div class="modal">
    <div class="mh"><h3>Modifier <?= e(($emp['first_name'] ?? '') . ' ' . ($emp['last_name'] ?? '')) ?></h3><button class="close" data-close-modal>&times;</button></div>
    <form method="POST" action="/rh/update">
    <div class="mb">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
        <input type="hidden" name="id" value="<?= $emp['id'] ?>">
        <div class="form-row">
            <div class="fg"><label>Poste *</label><input type="text" name="position" value="<?= e($emp['position'] ?? '') ?>" required></div>
            <div class="fg"><label>D&eacute;partement</label><input type="text" name="department" value="<?= e($emp['department'] ?? '') ?>"></div>
        </div>
        <div class="form-row">
            <div class="fg"><label>Date embauche</label><input type="date" name="hire_date" value="<?= e($emp['hire_date'] ?? '') ?>"></div>
            <div class="fg"><label>Type de contrat</label>
                <select name="contract_type">
                    <option value="cdi" <?= ($emp['contract_type'] ?? '') === 'cdi' ? 'selected' : '' ?>>CDI</option>
                    <option value="cdd" <?= ($emp['contract_type'] ?? '') === 'cdd' ? 'selected' : '' ?>>CDD</option>
                    <option value="stage" <?= ($emp['contract_type'] ?? '') === 'stage' ? 'selected' : '' ?>>Stage</option>
                    <option value="freelance" <?= ($emp['contract_type'] ?? '') === 'freelance' ? 'selected' : '' ?>>Freelance</option>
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

<!-- Modal Nouveau Profil -->
<div class="moverlay" id="m-employee">
<div class="modal">
    <div class="mh"><h3>Nouveau profil employ&eacute;</h3><button class="close" data-close-modal>&times;</button></div>
    <form method="POST" action="/rh/store">
    <div class="mb">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
        <div class="fg"><label>Utilisateur *</label>
            <select name="user_id" required>
                <option value="">S&eacute;lectionner</option>
                <?php foreach ($users as $u): ?>
                <option value="<?= $u['id'] ?>"><?= e($u['first_name'] . ' ' . $u['last_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-row">
            <div class="fg"><label>Poste *</label><input type="text" name="position" required></div>
            <div class="fg"><label>D&eacute;partement</label><input type="text" name="department"></div>
        </div>
        <div class="form-row">
            <div class="fg"><label>Date embauche</label><input type="date" name="hire_date"></div>
            <div class="fg"><label>Type de contrat</label>
                <select name="contract_type">
                    <option value="cdi">CDI</option>
                    <option value="cdd">CDD</option>
                    <option value="stage">Stage</option>
                    <option value="freelance">Freelance</option>
                </select>
            </div>
        </div>
    </div>
    <div class="mf">
        <button type="button" class="btn btn-out" data-close-modal>Annuler</button>
        <button type="submit" class="btn btn-gold">Cr&eacute;er</button>
    </div>
    </form>
</div>
</div>
