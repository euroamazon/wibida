<?php
function formatBackupSize(int $bytes): string {
    if ($bytes <= 0) return '0 o';
    $units = ['o', 'Ko', 'Mo', 'Go', 'To'];
    $i = floor(log($bytes, 1024));
    return round($bytes / pow(1024, $i), 1) . ' ' . $units[$i];
}

$dailyEnabled   = ($settings['backup_daily'] ?? '1') === '1';
$weeklyEnabled  = ($settings['backup_weekly'] ?? '1') === '1';
$monthlyEnabled = ($settings['backup_monthly'] ?? '1') === '1';
// $totalSize est déjà calculé dans le contrôleur (sur TOUTES les sauvegardes, pas que la page)
$totalSize = $totalSize ?? 0;
?>
<!-- Sauvegardes -->
<div class="bc"><a href="/mes-taches">🏠</a><span class="sep">/</span><span class="cur">Sauvegardes</span></div>

<div class="two-col">
    <!-- Left column -->
    <div>
        <div class="card-flush">
            <div class="ch"><span class="ctitle">Planification</span></div>
            <div class="cb">
                <form method="POST" action="/sauvegardes/settings" id="backup-settings-form">
                    <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                    <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid var(--border);">
                        <span style="font-weight:500;">Sauvegarde quotidienne</span>
                        <label style="display:flex;align-items:center;gap:6px;cursor:pointer;">
                            <input type="checkbox" name="backup_daily" value="1" <?= $dailyEnabled ? 'checked' : '' ?>>
                            <span style="font-size:12px;">02:00</span>
                        </label>
                    </div>
                    <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid var(--border);">
                        <span style="font-weight:500;">Sauvegarde hebdomadaire</span>
                        <label style="display:flex;align-items:center;gap:6px;cursor:pointer;">
                            <input type="checkbox" name="backup_weekly" value="1" <?= $weeklyEnabled ? 'checked' : '' ?>>
                            <span style="font-size:12px;">Dimanche 03:00</span>
                        </label>
                    </div>
                    <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 0;">
                        <span style="font-weight:500;">Sauvegarde mensuelle</span>
                        <label style="display:flex;align-items:center;gap:6px;cursor:pointer;">
                            <input type="checkbox" name="backup_monthly" value="1" <?= $monthlyEnabled ? 'checked' : '' ?>>
                            <span style="font-size:12px;">1er du mois 04:00</span>
                        </label>
                    </div>
                </form>
                <?php if (userCan('sauvegardes', 'create')): ?>
                <form method="POST" action="/sauvegardes/create" style="margin-top:12px;">
                    <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                    <input type="hidden" name="label" value="Sauvegarde du <?= date('d/m/Y H:i') ?>">
                    <input type="hidden" name="type" value="full">
                    <button type="submit" class="btn btn-navy" style="width:100%;justify-content:center;">🔄 Lancer une sauvegarde maintenant</button>
                </form>
                <?php endif; ?>
            </div>
        </div>

        <div class="card-flush">
            <div class="ch"><span class="ctitle">Statistiques stockage</span></div>
            <div class="cb">
                <div class="cb-wrap">
                    <div class="cb-lbl"><span>Espace utilis&eacute;</span><span><?= formatBackupSize($totalSize) ?> / 50 Go</span></div>
                    <div class="cb-track">
                        <?php $pct = $totalSize > 0 ? min(round($totalSize / (50 * 1024 * 1024 * 1024) * 100), 100) : 0; ?>
                        <div class="cb-fill" style="width:<?= $pct ?>%;background:var(--info);border-radius:10px;"></div>
                    </div>
                </div>
                <div style="margin-top:14px;display:flex;justify-content:space-between;font-size:12px;color:var(--muted);">
                    <span>Sauvegardes conserv&eacute;es : <?= (int)($totalBackups ?? count($backups)) ?></span>
                    <span>R&eacute;tention : 90 jours</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Right column -->
    <div class="card-flush">
        <div class="ch"><span class="ctitle">Historique des sauvegardes</span></div>
        <div>
            <?php if (empty($backups)): ?>
            <div class="empty-state"><p>Aucune sauvegarde</p></div>
            <?php else: ?>
                <?php foreach ($backups as $b):
                    $isSuccess = ($b['status'] ?? '') === 'completed';
                ?>
                <div style="display:flex;align-items:center;gap:12px;padding:12px 16px;border-bottom:1px solid var(--border);">
                    <span style="font-size:18px;"><?= $isSuccess ? '✅' : '❌' ?></span>
                    <div style="flex:1;">
                        <strong style="font-size:13px;"><?= e($b['label'] ?? ucfirst($b['type'] ?? 'Compl&egrave;te')) ?></strong>
                        <div style="font-size:11px;color:var(--muted);">
                            <?= formatDateTime($b['created_at'] ?? null) ?>
                            &middot; <?= formatBackupSize((int)($b['size'] ?? 0)) ?>
                            &middot; <?= e(ucfirst($b['type'] ?? 'full')) ?>
                        </div>
                    </div>
                    <span class="badge bg-<?= $isSuccess ? 'success' : 'warn' ?>"><?= $isSuccess ? 'Succ&egrave;s' : ucfirst(e($b['status'] ?? '-')) ?></span>
                    <div class="table-actions" style="display:flex;gap:4px;">
                        <?php if ($isSuccess): ?>
                        <a href="/sauvegardes/download?id=<?= $b['id'] ?>" class="btn btn-xs btn-out" title="T&eacute;l&eacute;charger">⬇ T&eacute;l&eacute;charger</a>
                        <?php endif; ?>
                        <?php if (userCan('sauvegardes', 'delete')): ?>
                        <form method="POST" action="/sauvegardes/delete" style="margin:0;" onsubmit="return confirm('Supprimer cette sauvegarde ?')">
                            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                            <input type="hidden" name="id" value="<?= $b['id'] ?>">
                            <button type="submit" class="btn btn-xs btn-out" title="Supprimer">🗑</button>
                        </form>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
            <?= $pagination->render('/sauvegardes') ?>
        </div>
    </div>
</div>
