<!-- API & Integrations -->
<div class="flex-between mb-20">
    <div class="btn-group">
        <a href="/api-management" class="btn btn-sm btn-out">Cl&eacute;s API</a>
        <a href="/api-management/logs" class="btn btn-sm btn-out">Logs</a>
    </div>
    <?php if (userCan('api', 'create')): ?>
    <button class="btn btn-gold" data-modal="m-apikey">+ Nouvelle cl&eacute;</button>
    <?php endif; ?>
</div>

<?php if (isset($apiKeys)): ?>
<div class="card">
    <div class="card-header"><h3>Cl&eacute;s API (<?= count($apiKeys) ?>)</h3></div>
    <?php if (empty($apiKeys)): ?>
    <div class="empty-state"><p>Aucune cl&eacute; API</p></div>
    <?php else: ?>
    <table>
        <thead><tr><th>Libell&eacute;</th><th>Pr&eacute;fixe</th><th>Permissions</th><th>Cr&eacute;&eacute; par</th><th>Expire le</th><th>Statut</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($apiKeys as $k): ?>
        <tr>
            <td><strong><?= e($k['label']) ?></strong></td>
            <td><code><?= e($k['key_prefix'] ?? '-') ?></code></td>
            <td><span class="badge bg-info"><?= e($k['permissions'] ?? 'read') ?></span></td>
            <td><?= e(($k['first_name'] ?? '') . ' ' . ($k['last_name'] ?? '')) ?></td>
            <td><?= formatDate($k['expires_at'] ?? null) ?: 'Jamais' ?></td>
            <td><span class="badge bg-<?= ($k['status'] ?? '') === 'active' ? 'success' : 'danger' ?>"><?= e(ucfirst($k['status'] ?? '-')) ?></span></td>
            <td class="table-actions">
                <?php if (($k['status'] ?? '') === 'active' && userCan('api', 'edit')): ?>
                <form method="POST" action="/api-management/keys/revoke" data-confirm="R&eacute;voquer cette cl&eacute; ?">
                    <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                    <input type="hidden" name="id" value="<?= $k['id'] ?>">
                    <button class="btn btn-sm btn-danger">R&eacute;voquer</button>
                </form>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php if (isset($logs)): ?>
<div class="card">
    <div class="card-header"><h3>Logs API (<?= count($logs) ?>)</h3></div>
    <?php if (empty($logs)): ?>
    <div class="empty-state"><p>Aucun log</p></div>
    <?php else: ?>
    <table>
        <thead><tr><th>Date</th><th>Cl&eacute;</th><th>Endpoint</th><th>M&eacute;thode</th><th>Code</th><th>IP</th></tr></thead>
        <tbody>
        <?php foreach ($logs as $l): ?>
        <tr>
            <td><?= formatDateTime($l['created_at'] ?? null) ?></td>
            <td><?= e($l['key_label'] ?? '-') ?></td>
            <td><code><?= e($l['endpoint'] ?? '-') ?></code></td>
            <td><span class="badge bg-info"><?= e($l['method'] ?? '-') ?></span></td>
            <td><?= e($l['status_code'] ?? '-') ?></td>
            <td><?= e($l['ip_address'] ?? '-') ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?= isset($pagination) ? $pagination->render('/api-management/logs') : '' ?>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- Modal Nouvelle Cle -->
<div class="moverlay" id="m-apikey">
<div class="modal">
    <div class="mh"><h3>Nouvelle cl&eacute; API</h3><button class="close" data-close-modal>&times;</button></div>
    <form method="POST" action="/api-management/keys/store">
    <div class="mb">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
        <div class="fg"><label>Libell&eacute; *</label><input type="text" name="label" required></div>
        <div class="form-row">
            <div class="fg"><label>Permissions</label>
                <select name="permissions">
                    <option value="read">Lecture seule</option>
                    <option value="read_write">Lecture/&Eacute;criture</option>
                    <option value="full">Acc&egrave;s complet</option>
                </select>
            </div>
            <div class="fg"><label>Expiration</label><input type="date" name="expires_at"></div>
        </div>
    </div>
    <div class="mf">
        <button type="button" class="btn btn-out" data-close-modal>Annuler</button>
        <button type="submit" class="btn btn-gold">G&eacute;n&eacute;rer</button>
    </div>
    </form>
</div>
</div>
