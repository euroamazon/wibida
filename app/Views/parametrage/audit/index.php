<!-- Audit log viewer -->
<?php
$h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');

// Mapping action → icône + couleur
$actionIcons = [
    'created' => ['icon' => '➕', 'color' => '#1f9d6b'],
    'updated' => ['icon' => '✏️', 'color' => '#2d7fb8'],
    'deleted' => ['icon' => '🗑️', 'color' => '#e0564a'],
    'login'   => ['icon' => '🔑', 'color' => '#7a5bd6'],
    'logout'  => ['icon' => '🚪', 'color' => '#7e9094'],
    'view'    => ['icon' => '👁️', 'color' => '#7e9094'],
];
function actionMeta(string $action, array $map): array {
    foreach ($map as $key => $meta) {
        if (str_contains($action, $key)) return $meta;
    }
    return ['icon' => '⚡', 'color' => '#155059'];
}
?>

<div class="bc">
    <a href="/dashboard">🏠</a><span class="sep">/</span>
    <a href="/parametrage/settings">Paramétrage</a><span class="sep">/</span>
    <span class="cur">Journal d'audit</span>
</div>

<!-- Header -->
<div style="background:linear-gradient(135deg,#155059 0%,#22808f 100%); color:#fff; padding:20px 26px; border-radius:14px; margin-bottom:20px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:14px;">
    <div>
        <h1 style="margin:0 0 4px 0; font-size:1.4rem;">📋 Journal d'audit</h1>
        <p style="margin:0; opacity:.85; font-size:.88rem;"><?= $total ?> entrée(s) sur les <?= (int)$filterDays ?> derniers jours</p>
    </div>
    <a href="/parametrage/roles" style="background:rgba(255,255,255,.15); border:1px solid rgba(255,255,255,.3); color:#fff; padding:7px 14px; border-radius:6px; text-decoration:none; font-size:.85rem;">🔐 Gérer les rôles</a>
</div>

<!-- Top actions stats -->
<?php if (!empty($topActions)): ?>
<div style="background:#fff; border-radius:10px; padding:14px 18px; margin-bottom:18px; box-shadow:0 1px 3px rgba(0,0,0,.06);">
    <h3 style="margin:0 0 10px 0; color:#155059; font-size:.95rem;">📊 Top actions</h3>
    <div style="display:flex; gap:10px; flex-wrap:wrap;">
        <?php foreach ($topActions as $a):
            $meta = actionMeta($a['action'], $actionIcons);
        ?>
        <div style="background:<?= $meta['color'] ?>15; border-left:3px solid <?= $meta['color'] ?>; padding:6px 12px; border-radius:6px; font-size:.82rem;">
            <span><?= $meta['icon'] ?> <strong><?= $h($a['action']) ?></strong></span>
            <span style="color:<?= $meta['color'] ?>; margin-left:6px; font-weight:700;"><?= (int)$a['nb'] ?></span>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<!-- Filtres -->
<form method="GET" action="/parametrage/audit" style="background:#fff; padding:14px 18px; border-radius:10px; margin-bottom:18px; display:grid; grid-template-columns:repeat(auto-fit, minmax(160px,1fr)); gap:10px; align-items:end; box-shadow:0 1px 3px rgba(0,0,0,.06);">
    <div>
        <label style="display:block; font-size:.78rem; color:#7e9094; margin-bottom:3px;">Action contient</label>
        <input type="text" name="action" value="<?= $h($filterAction) ?>" placeholder="ex: created" style="width:100%; padding:7px 10px; border:1px solid #c4d0d0; border-radius:6px; font-size:.85rem;">
    </div>
    <div>
        <label style="display:block; font-size:.78rem; color:#7e9094; margin-bottom:3px;">Utilisateur</label>
        <select name="user_id" style="width:100%; padding:7px 10px; border:1px solid #c4d0d0; border-radius:6px; font-size:.85rem;">
            <option value="">Tous</option>
            <?php foreach ($usersList as $u): ?>
                <option value="<?= (int)$u['id'] ?>" <?= ((int)$filterUser === (int)$u['id']) ? 'selected' : '' ?>><?= $h($u['first_name']) ?> <?= $h($u['last_name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label style="display:block; font-size:.78rem; color:#7e9094; margin-bottom:3px;">Entité</label>
        <select name="entity_type" style="width:100%; padding:7px 10px; border:1px solid #c4d0d0; border-radius:6px; font-size:.85rem;">
            <option value="">Tous</option>
            <?php foreach ($entityTypes as $et): ?>
                <option value="<?= $h($et) ?>" <?= $filterEntity === $et ? 'selected' : '' ?>><?= $h($et) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label style="display:block; font-size:.78rem; color:#7e9094; margin-bottom:3px;">Période</label>
        <select name="days" style="width:100%; padding:7px 10px; border:1px solid #c4d0d0; border-radius:6px; font-size:.85rem;">
            <?php foreach ([7, 30, 90, 180, 365] as $d): ?>
                <option value="<?= $d ?>" <?= (int)$filterDays === $d ? 'selected' : '' ?>><?= $d ?> jours</option>
            <?php endforeach; ?>
        </select>
    </div>
    <button type="submit" class="btn btn-navy" style="padding:8px 16px;">🔍 Filtrer</button>
</form>

<!-- Logs table -->
<div style="background:#fff; border-radius:10px; box-shadow:0 1px 3px rgba(0,0,0,.06); overflow:hidden;">
    <?php if (empty($logs)): ?>
        <div style="text-align:center; padding:50px 20px; color:#9aa9ab;">
            <div style="font-size:3rem; margin-bottom:10px;">📭</div>
            <p>Aucune entrée d'audit pour ces critères.</p>
        </div>
    <?php else: ?>
    <div style="overflow-x:auto;">
    <table style="width:100%; border-collapse:collapse; font-size:.85rem;">
        <thead>
            <tr style="background:#f4f7f7; border-bottom:2px solid #dde6e6;">
                <th style="padding:10px 12px; text-align:left; color:#54686b; white-space:nowrap;">Date</th>
                <th style="padding:10px 12px; text-align:left; color:#54686b;">Action</th>
                <th style="padding:10px 12px; text-align:left; color:#54686b;">Utilisateur</th>
                <th style="padding:10px 12px; text-align:left; color:#54686b;">Entité</th>
                <th style="padding:10px 12px; text-align:left; color:#54686b;">IP</th>
                <th style="padding:10px 12px; text-align:center; color:#54686b;">Détails</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($logs as $log):
                $meta = actionMeta($log['action'], $actionIcons);
                $authorName = trim(($log['first_name'] ?? '') . ' ' . ($log['last_name'] ?? '')) ?: '— Système —';
            ?>
            <tr style="border-bottom:1px solid #f3f4f6;">
                <td style="padding:9px 12px; color:#7e9094; white-space:nowrap;">
                    <?= date('d/m/Y H:i', strtotime($log['created_at'])) ?>
                </td>
                <td style="padding:9px 12px;">
                    <span style="background:<?= $meta['color'] ?>15; color:<?= $meta['color'] ?>; padding:3px 10px; border-radius:10px; font-size:.78rem; font-weight:600;">
                        <?= $meta['icon'] ?> <?= $h($log['action']) ?>
                    </span>
                </td>
                <td style="padding:9px 12px; color:#103c42;"><?= $h($authorName) ?></td>
                <td style="padding:9px 12px; color:#7e9094;">
                    <?php if ($log['entity_type']): ?>
                        <code style="background:#f3f4f6; padding:2px 6px; border-radius:6px; font-size:.78rem;"><?= $h($log['entity_type']) ?><?= $log['entity_id'] ? '#' . (int)$log['entity_id'] : '' ?></code>
                    <?php endif; ?>
                </td>
                <td style="padding:9px 12px; color:#9aa9ab; font-size:.78rem; font-family:monospace;"><?= $h($log['ip_address'] ?? '—') ?></td>
                <td style="padding:9px 12px; text-align:center;">
                    <?php if ($log['old_values'] || $log['new_values']): ?>
                        <button type="button" onclick="viewDetails(<?= (int)$log['id'] ?>)" class="btn btn-out btn-sm" style="padding:3px 10px; font-size:.78rem;">👁️</button>
                    <?php else: ?>
                        <span style="color:#b6c4c4;">—</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    </div>

    <!-- Pagination -->
    <?php if ($pagination->pages() > 1): ?>
    <div style="padding:14px 18px; border-top:1px solid #dde6e6; display:flex; justify-content:space-between; align-items:center; font-size:.85rem; color:#7e9094;">
        <span>Page <?= $pagination->currentPage ?> / <?= $pagination->pages() ?> · <?= $total ?> entrées total</span>
        <div style="display:flex; gap:6px;">
            <?php if ($pagination->currentPage > 1): ?>
                <a href="?<?= http_build_query(array_merge($_GET, ['page' => $pagination->currentPage - 1])) ?>" class="btn btn-out btn-sm">← Préc.</a>
            <?php endif; ?>
            <?php if ($pagination->currentPage < $pagination->pages()): ?>
                <a href="?<?= http_build_query(array_merge($_GET, ['page' => $pagination->currentPage + 1])) ?>" class="btn btn-out btn-sm">Suiv. →</a>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
    <?php endif; ?>
</div>

<!-- Modal détails -->
<div class="moverlay" id="m-audit-details">
    <div class="modal modal-lg">
        <div class="mh">
            <h3>📋 Détails de l'entrée</h3>
            <button class="close" data-close-modal type="button">&times;</button>
        </div>
        <div class="mb" id="audit-details-body">
            <div style="text-align:center; padding:30px;">Chargement…</div>
        </div>
        <div class="mf">
            <button type="button" class="btn btn-navy" data-close-modal>Fermer</button>
        </div>
    </div>
</div>

<script>
function viewDetails(id) {
    var modal = document.getElementById('m-audit-details');
    var body = document.getElementById('audit-details-body');
    body.innerHTML = '<div style="text-align:center; padding:30px;">Chargement…</div>';

    // Show modal
    if (typeof openModal === 'function') {
        openModal('m-audit-details');
    } else {
        modal.classList.add('show');
        modal.style.display = 'flex';
    }

    fetch('/parametrage/audit/show?id=' + id, { credentials: 'same-origin' })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (!data.success) {
                body.innerHTML = '<div style="color:#e0564a; padding:20px;">' + (data.error || 'Erreur') + '</div>';
                return;
            }
            var log = data.log;
            var html = '<div style="margin-bottom:14px;"><strong>Action :</strong> <code>' + log.action + '</code></div>';
            html += '<div style="margin-bottom:14px;"><strong>Date :</strong> ' + log.created_at + '</div>';
            html += '<div style="margin-bottom:14px;"><strong>Utilisateur :</strong> ' + (log.author_name || '—') + '</div>';
            html += '<div style="margin-bottom:14px;"><strong>Entité :</strong> ' + (log.entity_type || '—') + (log.entity_id ? ' #' + log.entity_id : '') + '</div>';
            html += '<div style="margin-bottom:14px;"><strong>IP :</strong> <code>' + (log.ip_address || '—') + '</code></div>';
            html += '<div style="margin-bottom:14px;"><strong>User-agent :</strong> <small style="color:#7e9094;">' + (log.user_agent || '—') + '</small></div>';

            if (log.old_values_decoded) {
                html += '<div style="margin-bottom:10px;"><strong>Avant :</strong></div>';
                html += '<pre style="background:#fce9e7; border-left:3px solid #e0564a; padding:10px; border-radius:6px; font-size:.78rem; overflow:auto;">' + JSON.stringify(log.old_values_decoded, null, 2) + '</pre>';
            }
            if (log.new_values_decoded) {
                html += '<div style="margin:10px 0;"><strong>Après :</strong></div>';
                html += '<pre style="background:#e6f6ef; border-left:3px solid #1f9d6b; padding:10px; border-radius:6px; font-size:.78rem; overflow:auto;">' + JSON.stringify(log.new_values_decoded, null, 2) + '</pre>';
            }
            body.innerHTML = html;
        })
        .catch(function() {
            body.innerHTML = '<div style="color:#e0564a; padding:20px;">Erreur réseau</div>';
        });
}
</script>
