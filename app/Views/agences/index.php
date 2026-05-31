<!-- Multi-agences -->
<div class="bc"><a href="/mes-taches">🏠</a><span class="sep">/</span><span class="cur">Multi-agences</span></div>

<div class="card-flush">
    <div class="ch">
        <span class="ctitle">Agences (<?= count($agences) ?>)</span>
        <?php if (userCan('agences', 'create')): ?>
        <button class="btn btn-navy" data-modal="m-agence">+ Nouvelle agence</button>
        <?php endif; ?>
    </div>

    <!-- Recherche (utile si beaucoup d'agences) -->
    <form method="GET" action="/agences" style="display:flex;gap:8px;align-items:center;padding:12px 18px;border-bottom:1px solid #eaf0f0;flex-wrap:wrap;">
        <input type="text" name="search" value="<?= e($search ?? '') ?>" placeholder="🔍 Nom, adresse, email, téléphone..." style="flex:1;min-width:240px;padding:7px 11px;border:1px solid #ddd;border-radius:6px;font-size:.85rem;">
        <button type="submit" class="btn btn-sm btn-navy">Filtrer</button>
        <?php if (!empty($search)): ?>
        <a href="/agences" class="btn btn-sm btn-out" style="background:#f4f7f7;color:#888;">✕ Reset</a>
        <?php endif; ?>
    </form>

    <?php if (empty($agences)): ?>
    <div class="empty-state"><p><?= !empty($search) ? 'Aucune agence trouvée pour cette recherche.' : 'Aucune agence' ?></p></div>
    <?php else: ?>
    <table>
        <thead><tr><th>Agence</th><th>Ville</th><th>Responsable</th><th>Dossiers</th><th>CA</th><th>Statut</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($agences as $a): ?>
        <tr>
            <td><strong><?= e($a['name']) ?></strong></td>
            <td><?= e($a['city'] ?? $a['address'] ?? '-') ?></td>
            <td><?= e(trim(($a['manager_first'] ?? '') . ' ' . ($a['manager_last'] ?? '')) ?: '-') ?></td>
            <td><?= $a['dossier_count'] ?? 0 ?></td>
            <td><?= isset($a['ca']) ? number_format($a['ca'], 0, ',', ' ') : '-' ?></td>
            <td><?= statusBadge($a['status'] ?? 'inactive') ?></td>
            <td class="table-actions">
                <?php if (userCan('agences', 'edit')): ?>
                <button class="btn btn-sm btn-out" data-modal="m-edit-ag-<?= $a['id'] ?>">Modifier</button>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<!-- Edit modals -->
<?php foreach ($agences as $a): ?>
<div class="moverlay" id="m-edit-ag-<?= $a['id'] ?>">
<div class="modal">
    <div class="mh"><h3>Modifier <?= e($a['name']) ?></h3><button class="close" data-close-modal>&times;</button></div>
    <form method="POST" action="/agences/update">
    <div class="mb">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
        <input type="hidden" name="id" value="<?= $a['id'] ?>">
        <div class="fg"><label>Nom *</label><input type="text" name="name" value="<?= e($a['name']) ?>" required></div>
        <div class="fg"><label>Adresse</label><input type="text" name="address" value="<?= e($a['address'] ?? '') ?>"></div>
        <div class="form-row">
            <div class="fg"><label>T&eacute;l&eacute;phone</label><input type="text" name="phone" value="<?= e($a['phone'] ?? '') ?>"></div>
            <div class="fg"><label>Email</label><input type="email" name="email" value="<?= e($a['email'] ?? '') ?>"></div>
        </div>
        <div class="form-row">
            <div class="fg"><label>Responsable</label><input type="number" name="manager_id" value="<?= e($a['manager_id'] ?? '') ?>" placeholder="ID utilisateur"></div>
            <div class="fg"><label>Statut</label>
                <select name="status">
                    <option value="active" <?= ($a['status'] ?? '') === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="inactive" <?= ($a['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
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

<!-- Modal Nouvelle Agence -->
<div class="moverlay" id="m-agence">
<div class="modal">
    <div class="mh"><h3>Nouvelle agence</h3><button class="close" data-close-modal>&times;</button></div>
    <form method="POST" action="/agences/store">
    <div class="mb">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
        <div class="fg"><label>Nom *</label><input type="text" name="name" required></div>
        <div class="fg"><label>Adresse</label><input type="text" name="address"></div>
        <div class="form-row">
            <div class="fg"><label>T&eacute;l&eacute;phone</label><input type="text" name="phone"></div>
            <div class="fg"><label>Email</label><input type="email" name="email"></div>
        </div>
        <div class="fg"><label>Responsable (ID)</label><input type="number" name="manager_id" placeholder="ID utilisateur"></div>
    </div>
    <div class="mf">
        <button type="button" class="btn btn-out" data-close-modal>Annuler</button>
        <button type="submit" class="btn btn-gold">Cr&eacute;er</button>
    </div>
    </form>
</div>
</div>
