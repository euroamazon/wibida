<!-- Types de taches -->
<div class="flex-between mb-20">
    <h3><?= count($taskTypes) ?> type(s) de t&acirc;ches</h3>
    <?php if (userCan('parametrage', 'create')): ?>
    <button class="btn btn-gold" data-modal="m-tasktype">+ Nouveau type</button>
    <?php endif; ?>
</div>

<div class="card">
    <?php if (empty($taskTypes)): ?>
    <div class="empty-state"><p>Aucun type de t&acirc;che d&eacute;fini</p></div>
    <?php else: ?>
    <table>
        <thead><tr><th>Couleur</th><th>Nom</th><th>Code</th><th>T&acirc;ches</th><th>Description</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($taskTypes as $tt): ?>
        <tr>
            <td><span style="display:inline-block;width:20px;height:20px;border-radius:50%;background:<?= e($tt['color'] ?? '#3498db') ?>;"></span></td>
            <td><strong><?= e($tt['name']) ?></strong></td>
            <td><span class="badge bg-navy-badge"><?= e($tt['code'] ?? '-') ?></span></td>
            <td><span class="badge bg-info"><?= $tt['task_count'] ?></span></td>
            <td class="text-muted"><?= e($tt['description'] ?? '-') ?></td>
            <td class="table-actions">
                <?php if (userCan('parametrage', 'edit')): ?>
                <button class="btn btn-sm btn-out" data-modal="m-edit-tt-<?= $tt['id'] ?>">Modifier</button>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?= $pagination->render('/parametrage/task-types') ?>
    <?php endif; ?>
</div>

<!-- Edit modals -->
<?php foreach ($taskTypes as $tt): ?>
<div class="moverlay" id="m-edit-tt-<?= $tt['id'] ?>">
<div class="modal">
    <div class="mh"><h3>Modifier <?= e($tt['name']) ?></h3><button class="close" data-close-modal>&times;</button></div>
    <form method="POST" action="/parametrage/task-types/update">
    <div class="mb">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
        <input type="hidden" name="id" value="<?= $tt['id'] ?>">
        <div class="fg"><label>Nom *</label><input type="text" name="name" value="<?= e($tt['name']) ?>" required></div>
        <div class="form-row">
            <div class="fg"><label>Code</label><input type="text" name="code" value="<?= e($tt['code'] ?? '') ?>"></div>
            <div class="fg"><label>Couleur</label><input type="color" name="color" value="<?= e($tt['color'] ?? '#3498db') ?>"></div>
        </div>
        <div class="fg"><label>Description</label><textarea name="description" rows="2"><?= e($tt['description'] ?? '') ?></textarea></div>
    </div>
    <div class="mf">
        <button type="button" class="btn btn-out" data-close-modal>Annuler</button>
        <button type="submit" class="btn btn-gold">Enregistrer</button>
    </div>
    </form>
</div>
</div>
<?php endforeach; ?>

<!-- Modal Nouveau Type -->
<div class="moverlay" id="m-tasktype">
<div class="modal">
    <div class="mh"><h3>Nouveau type de t&acirc;che</h3><button class="close" data-close-modal>&times;</button></div>
    <form method="POST" action="/parametrage/task-types/store">
    <div class="mb">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
        <div class="fg"><label>Nom *</label><input type="text" name="name" required></div>
        <div class="form-row">
            <div class="fg"><label>Code</label><input type="text" name="code"></div>
            <div class="fg"><label>Couleur</label><input type="color" name="color" value="#3498db"></div>
        </div>
        <div class="fg"><label>Description</label><textarea name="description" rows="2"></textarea></div>
    </div>
    <div class="mf">
        <button type="button" class="btn btn-out" data-close-modal>Annuler</button>
        <button type="submit" class="btn btn-gold">Cr&eacute;er</button>
    </div>
    </form>
</div>
</div>
