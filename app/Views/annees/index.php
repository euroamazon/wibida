<!-- Annees / Exercices -->
<div class="flex-between mb-20">
    <h3><?= count($years) ?> exercice(s)</h3>
    <?php if (userCan('annees', 'create')): ?>
    <button class="btn btn-gold" data-modal="m-year">+ Nouvel exercice</button>
    <?php endif; ?>
</div>

<div class="card">
    <?php if (empty($years)): ?>
    <div class="empty-state"><p>Aucun exercice d&eacute;fini</p></div>
    <?php else: ?>
    <table>
        <thead><tr><th>Libell&eacute;</th><th>D&eacute;but</th><th>Fin</th><th>Dossiers</th><th>Actif</th><th>Statut</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($years as $y): ?>
        <tr>
            <td><strong><?= e($y['label']) ?></strong></td>
            <td><?= formatDate($y['start_date'] ?? null) ?></td>
            <td><?= formatDate($y['end_date'] ?? null) ?></td>
            <td><span class="badge bg-info"><?= $y['dossier_count'] ?></span></td>
            <td><?= $y['is_active'] ? '<span class="badge bg-success">Oui</span>' : '<span class="badge bg-muted">Non</span>' ?></td>
            <td><?= !empty($y['is_closed']) ? '<span class="badge bg-danger">Clôturé</span>' : '<span class="badge bg-success">Ouvert</span>' ?></td>
            <td class="table-actions">
                <?php if (!$y['is_active'] && empty($y['is_closed']) && userCan('annees', 'edit')): ?>
                <form method="POST" action="/annees/activate" style="display:inline;">
                    <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                    <input type="hidden" name="id" value="<?= $y['id'] ?>">
                    <button class="btn btn-sm btn-gold">Activer</button>
                </form>
                <?php endif; ?>
                <?php if (empty($y['is_closed']) && userCan('annees', 'edit')): ?>
                <form method="POST" action="/annees/close" style="display:inline;" data-confirm="Cl&ocirc;turer cet exercice ?">
                    <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                    <input type="hidden" name="id" value="<?= $y['id'] ?>">
                    <button class="btn btn-sm btn-danger">Cl&ocirc;turer</button>
                </form>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<!-- Modal Nouvel Exercice -->
<div class="moverlay" id="m-year">
<div class="modal">
    <div class="mh"><h3>Nouvel exercice</h3><button class="close" data-close-modal>&times;</button></div>
    <form method="POST" action="/annees/store">
    <div class="mb">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
        <div class="fg"><label>Libell&eacute; *</label><input type="text" name="label" required placeholder="Ex: 2025-2026"></div>
        <div class="form-row">
            <div class="fg"><label>Date d&eacute;but *</label><input type="date" name="start_date" required></div>
            <div class="fg"><label>Date fin *</label><input type="date" name="end_date" required></div>
        </div>
    </div>
    <div class="mf">
        <button type="button" class="btn btn-out" data-close-modal>Annuler</button>
        <button type="submit" class="btn btn-gold">Cr&eacute;er</button>
    </div>
    </form>
</div>
</div>
