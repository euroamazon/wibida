<!-- Types de missions -->
<div class="flex-between mb-20">
    <h3><?= count($natures) ?> type(s) de missions</h3>
    <?php if (userCan('parametrage', 'create')): ?>
    <button class="btn btn-gold" data-modal="m-nature">+ Nouveau type</button>
    <?php endif; ?>
</div>

<div class="card">
    <?php if (empty($natures)): ?>
    <div class="empty-state"><p>Aucun type de mission d&eacute;fini</p></div>
    <?php else: ?>
    <table>
        <thead><tr><th>Nom</th><th>Code</th><th>Heures par d&eacute;faut</th><th>Missions</th><th>Description</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($natures as $n): ?>
        <tr>
            <td><strong><?= e($n['name']) ?></strong></td>
            <td><span class="badge bg-navy-badge"><?= e($n['code'] ?? '-') ?></span></td>
            <td><?= $n['default_hours'] ?? 0 ?>h</td>
            <td><span class="badge bg-info"><?= $n['mission_count'] ?></span></td>
            <td class="text-muted"><?= e($n['description'] ?? '-') ?></td>
            <td class="table-actions">
                <?php if (userCan('parametrage', 'edit')): ?>
                <button class="btn btn-sm btn-out" data-modal="m-edit-nature-<?= $n['id'] ?>">Modifier</button>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?= $pagination->render('/parametrage/natures') ?>
    <?php endif; ?>
</div>

<!-- Edit modals -->
<?php foreach ($natures as $n): ?>
<div class="moverlay" id="m-edit-nature-<?= $n['id'] ?>">
<div class="modal">
    <div class="mh"><h3>Modifier <?= e($n['name']) ?></h3><button class="close" data-close-modal>&times;</button></div>
    <form method="POST" action="/parametrage/natures/update">
    <div class="mb">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
        <input type="hidden" name="id" value="<?= $n['id'] ?>">
        <div class="fg"><label>Nom *</label><input type="text" name="name" value="<?= e($n['name']) ?>" required></div>
        <div class="form-row">
            <div class="fg"><label>Code</label><input type="text" name="code" value="<?= e($n['code'] ?? '') ?>"></div>
            <div class="fg"><label>Heures par d&eacute;faut</label><input type="number" name="default_hours" step="0.5" value="<?= $n['default_hours'] ?? 0 ?>"></div>
        </div>
        <div class="fg"><label>Description</label><textarea name="description" rows="2"><?= e($n['description'] ?? '') ?></textarea></div>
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
<div class="moverlay" id="m-nature">
<div class="modal">
    <div class="mh"><h3>Nouveau type de mission</h3><button class="close" data-close-modal>&times;</button></div>
    <form method="POST" action="/parametrage/natures/store">
    <div class="mb">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
        <div class="fg"><label>Nom *</label><input type="text" name="name" required></div>
        <div class="form-row">
            <div class="fg"><label>Code</label><input type="text" name="code"></div>
            <div class="fg"><label>Heures par d&eacute;faut</label><input type="number" name="default_hours" step="0.5" value="0"></div>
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
