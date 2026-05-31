<!-- Tab QUOTAS -->
<h2>📊 Usage et quotas</h2>
<div class="panel-subtitle">Suivi temps réel de l'usage des cabinets vs limites du plan.</div>

<!-- Totaux plateforme -->
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px;margin-bottom:24px;">
    <div style="background:#e6f1f9;padding:14px 18px;border-radius:10px;">
        <div style="font-size:.78rem;color:#2d7fb8;font-weight:500;">Cabinets</div>
        <div style="font-size:1.6rem;font-weight:700;color:#155059;"><?= (int)$platform_totals['nb_cabinets'] ?></div>
    </div>
    <div style="background:#e6f6ef;padding:14px 18px;border-radius:10px;">
        <div style="font-size:.78rem;color:#1f9d6b;font-weight:500;">Utilisateurs</div>
        <div style="font-size:1.6rem;font-weight:700;color:#15663f;"><?= (int)$platform_totals['total_users'] ?></div>
    </div>
    <div style="background:#ece1f9;padding:14px 18px;border-radius:10px;">
        <div style="font-size:.78rem;color:#7a5bd6;font-weight:500;">Clients</div>
        <div style="font-size:1.6rem;font-weight:700;color:#4a3578;"><?= (int)$platform_totals['total_clients'] ?></div>
    </div>
    <div style="background:#fdf3dd;padding:14px 18px;border-radius:10px;">
        <div style="font-size:.78rem;color:#c98a1e;font-weight:500;">Stockage total</div>
        <div style="font-size:1.6rem;font-weight:700;color:#c98a1e;"><?= number_format((float)$platform_totals['total_storage_mb'], 0, ',', ' ') ?> Mo</div>
    </div>
    <?php if ($platform_totals['warning_count'] > 0 || $platform_totals['exceeded_count'] > 0): ?>
    <div style="background:#fce9e7;padding:14px 18px;border-radius:10px;">
        <div style="font-size:.78rem;color:#e0564a;font-weight:500;">⚠️ Alertes</div>
        <div style="font-size:1.6rem;font-weight:700;color:#e0564a;">
            <?= (int)$platform_totals['warning_count'] + (int)$platform_totals['exceeded_count'] ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Config seuils -->
<form method="POST" action="/platform/settings/quotas" style="margin-bottom:30px;">
    <input type="hidden" name="_token" value="<?= Csrf::token() ?>">

    <h3 style="font-size:1rem;color:var(--navy);margin:0 0 10px 0;">⚙️ Seuils d'alerte</h3>

    <div class="form-row">
        <div>
            <div class="form-label">Seuil d'avertissement</div>
            <div class="form-help">Alerte quand le % atteint ce niveau</div>
        </div>
        <div class="form-control">
            <div class="form-inline">
                <input type="number" name="quota_warning_threshold" min="50" max="100" value="<?= e($quotas_cfg['quota_warning_threshold'] ?? 80) ?>" style="width:100px;"> %
            </div>
        </div>
    </div>

    <div class="form-row">
        <div>
            <div class="form-label">Action en cas de dépassement</div>
            <div class="form-help">Que faire quand un cabinet dépasse sa limite ?</div>
        </div>
        <div class="form-control">
            <select name="quota_exceeded_action" style="max-width:300px;">
                <option value="warn"   <?= ($quotas_cfg['quota_exceeded_action'] ?? '') === 'warn'   ? 'selected' : '' ?>>⚠️ Juste alerter (rien ne change)</option>
                <option value="notify" <?= ($quotas_cfg['quota_exceeded_action'] ?? '') === 'notify' ? 'selected' : '' ?>>✉️ Envoyer un email au cabinet</option>
                <option value="block"  <?= ($quotas_cfg['quota_exceeded_action'] ?? '') === 'block'  ? 'selected' : '' ?>>🚫 Bloquer nouveaux uploads</option>
            </select>
        </div>
    </div>

    <div class="save-bar">
        <button type="submit" class="btn-save">💾 Enregistrer seuils</button>
    </div>
</form>

<!-- Tableau détail par cabinet -->
<div style="display:flex;justify-content:space-between;align-items:center;margin:30px 0 10px 0;flex-wrap:wrap;gap:10px;">
    <h3 style="font-size:1rem;color:var(--navy);margin:0;">
        🏢 Usage par cabinet
        <?php if (!empty($quotas_total_count)): ?>
        <span style="font-size:.78rem;color:#888;font-weight:400;">(<?= (int)$quotas_total_count ?> au total)</span>
        <?php endif; ?>
    </h3>

    <!-- Barre de recherche (partial réutilisable) -->
    <?php
    $search = $quotas_search ?? '';
    $search_label = '🔍 Filtrer par nom...';
    $search_action = '/platform/settings';
    $search_hidden = ['tab' => 'quotas'];
    $search_width = '200px';
    include APP_PATH . '/Views/partials/_search_bar.php';
    ?>
</div>

<?php if (empty($cabinets_usage)): ?>
<div class="alert-info">
    <?php if (!empty($quotas_search)): ?>
    Aucun cabinet trouvé pour la recherche "<strong><?= e($quotas_search) ?></strong>".
    <?php else: ?>
    Aucun cabinet enregistré.
    <?php endif; ?>
</div>
<?php else: ?>
<div style="overflow-x:auto;">
<table style="width:100%;border-collapse:collapse;font-size:.88rem;">
    <thead>
        <tr style="background:#eaf0f0;">
            <th style="padding:10px;text-align:left;border-bottom:2px solid #ddd;">Cabinet</th>
            <th style="padding:10px;text-align:left;border-bottom:2px solid #ddd;">Plan</th>
            <th style="padding:10px;text-align:center;border-bottom:2px solid #ddd;">Users</th>
            <th style="padding:10px;text-align:center;border-bottom:2px solid #ddd;">Stockage</th>
            <th style="padding:10px;text-align:center;border-bottom:2px solid #ddd;">Clients</th>
            <th style="padding:10px;text-align:center;border-bottom:2px solid #ddd;">Dossiers</th>
            <th style="padding:10px;text-align:center;border-bottom:2px solid #ddd;">Statut</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($cabinets_usage as $u):
            $statusColor = match($u['overall_status']) {
                'warning' => '#c98a1e', 'exceeded' => '#e0564a', default => '#1f9d6b'
            };
            $statusLabel = match($u['overall_status']) {
                'warning' => '⚠️ Attention', 'exceeded' => '🚨 Dépassé', default => '✅ OK'
            };
        ?>
        <tr style="border-bottom:1px solid #eee;">
            <td style="padding:10px;font-weight:600;color:var(--navy);"><?= e($u['cabinet_name']) ?></td>
            <td style="padding:10px;"><?= e($u['plan_name']) ?></td>
            <td style="padding:10px;text-align:center;font-family:monospace;">
                <?= (int)$u['users']['current'] ?> / <?= (int)$u['users']['max'] ?>
                <?php if ($u['users']['percent'] !== null): ?>
                <div style="background:#eee;height:4px;border-radius:6px;margin-top:4px;overflow:hidden;">
                    <div style="background:<?= $u['users']['percent'] >= 100 ? '#e0564a' : ($u['users']['percent'] >= 80 ? '#c98a1e' : '#1f9d6b') ?>;height:100%;width:<?= min(100, (int)$u['users']['percent']) ?>%;"></div>
                </div>
                <?php endif; ?>
            </td>
            <td style="padding:10px;text-align:center;font-family:monospace;">
                <?= number_format((float)$u['storage']['current_mb'], 0, ',', ' ') ?> / <?= number_format((int)$u['storage']['max_mb'], 0, ',', ' ') ?> Mo
                <?php if ($u['storage']['percent'] !== null): ?>
                <div style="background:#eee;height:4px;border-radius:6px;margin-top:4px;overflow:hidden;">
                    <div style="background:<?= $u['storage']['percent'] >= 100 ? '#e0564a' : ($u['storage']['percent'] >= 80 ? '#c98a1e' : '#1f9d6b') ?>;height:100%;width:<?= min(100, (int)$u['storage']['percent']) ?>%;"></div>
                </div>
                <?php endif; ?>
            </td>
            <td style="padding:10px;text-align:center;"><?= (int)$u['clients']['current'] ?></td>
            <td style="padding:10px;text-align:center;"><?= (int)$u['dossiers']['current'] ?></td>
            <td style="padding:10px;text-align:center;">
                <span style="color:<?= $statusColor ?>;font-weight:600;font-size:.78rem;"><?= $statusLabel ?></span>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
</div>

<!-- Pagination simple (sans partial pour éviter conflits) -->
<?php
$pag = $quotas_pagination ?? null;
$itemsCount = isset($cabinets_usage) && is_array($cabinets_usage) ? count($cabinets_usage) : 0;
if (!empty($pag) && is_array($pag) && !empty($pag['show'])):
    $totalPages = (int)($pag['total_pages'] ?? 1);
    $currentPage = (int)($pag['page'] ?? 1);
    $hasPrev = !empty($pag['has_prev']);
    $hasNext = !empty($pag['has_next']);
?>
<div style="display:flex;justify-content:space-between;align-items:center;margin-top:18px;padding:12px 0;border-top:1px solid #eee;flex-wrap:wrap;gap:10px;">
    <div style="font-size:.82rem;color:#666;">
        Page <strong><?= $currentPage ?></strong> sur <strong><?= $totalPages ?></strong>
        <?php if ($itemsCount > 0): ?>
        · <?= $itemsCount ?> cabinet(s) affiché(s) sur <?= (int)($pag['total'] ?? 0) ?>
        <?php endif; ?>
    </div>
    <div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;">
        <?php if ($hasPrev): ?>
        <a href="?tab=quotas&page=<?= max(1, $currentPage - 1) ?><?= !empty($quotas_search) ? '&q=' . urlencode($quotas_search) : '' ?>"
           style="background:#fff;border:1px solid #ddd;padding:6px 12px;border-radius:6px;text-decoration:none;color:#155059;font-size:.82rem;">‹ Précédent</a>
        <?php else: ?>
        <span style="background:#eaf0f0;border:1px solid #eee;padding:6px 12px;border-radius:6px;color:#aaa;font-size:.82rem;">‹ Précédent</span>
        <?php endif; ?>

        <span style="background:#155059;color:#fff;padding:6px 12px;border-radius:6px;font-size:.82rem;font-weight:700;"><?= $currentPage ?></span>

        <?php if ($hasNext): ?>
        <a href="?tab=quotas&page=<?= $currentPage + 1 ?><?= !empty($quotas_search) ? '&q=' . urlencode($quotas_search) : '' ?>"
           style="background:#fff;border:1px solid #ddd;padding:6px 12px;border-radius:6px;text-decoration:none;color:#155059;font-size:.82rem;">Suivant ›</a>
        <?php else: ?>
        <span style="background:#eaf0f0;border:1px solid #eee;padding:6px 12px;border-radius:6px;color:#aaa;font-size:.82rem;">Suivant ›</span>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<?php endif; ?>
