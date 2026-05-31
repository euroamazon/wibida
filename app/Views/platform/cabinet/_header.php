<?php
/**
 * Partial : entête + onglets de navigation pour la fiche cabinet.
 * Variables disponibles : $cabinet, $stats, $activeTab
 */
$cabId = (int)$cabinet['id'];
$tabs = [
    'profile'       => ['label' => 'Profil',           'icon' => '🪪'],
    'utilisateurs'  => ['label' => 'Utilisateurs',     'icon' => '👥'],
    'modules'       => ['label' => 'Modules',          'icon' => '🧩'],
    'quotas'        => ['label' => 'Quotas & Usage',   'icon' => '📊'],
    'abonnement'    => ['label' => 'Abonnement',       'icon' => '💳'],
    'notifications' => ['label' => 'Notifications',    'icon' => '🔔'],
    'activite'      => ['label' => 'Activité',         'icon' => '📈'],
    'sante'         => ['label' => 'Santé',            'icon' => '🩺'],
];

$statusBadgeColor = match($cabinet['status'] ?? '') {
    'active'    => '#1f9d6b',
    'trial'     => '#e0a82e',
    'suspended' => '#e0564a',
    'expired'   => '#9aa9ab',
    default     => '#7e9094',
};
$statusLabel = match($cabinet['status'] ?? '') {
    'active'    => 'Actif',
    'trial'     => 'Essai',
    'suspended' => 'Suspendu',
    'expired'   => 'Expiré',
    default     => ucfirst((string)($cabinet['status'] ?? 'inconnu')),
};
?>

<style>
.cab-header {
    background: linear-gradient(135deg, #155059 0%, #22808f 100%);
    color: #fff;
    padding: 22px 26px;
    border-radius:14px;
    margin-bottom: 18px;
    box-shadow: 0 4px 12px rgba(21,80,89,.15);
}
.cab-header h1 {
    margin: 0 0 8px;
    font-size: 1.6rem;
    font-weight: 700;
    color: #fff;
}
.cab-meta {
    display: flex;
    gap: 18px;
    flex-wrap: wrap;
    font-size: .85rem;
    opacity: .92;
}
.cab-meta-item {
    display: inline-flex;
    align-items: center;
    gap: 6px;
}
.cab-tabs {
    display: flex;
    gap: 4px;
    flex-wrap: wrap;
    border-bottom: 2px solid #dde6e6;
    margin-bottom: 18px;
    padding: 0 4px;
}
.cab-tab {
    padding: 10px 16px;
    color: #7e9094;
    text-decoration: none;
    font-size: .9rem;
    font-weight: 500;
    border-bottom: 3px solid transparent;
    margin-bottom: -2px;
    transition: all .15s;
    border-radius: 6px 6px 0 0;
}
.cab-tab:hover { color: #155059; background: #eaf0f0; }
.cab-tab.active {
    color: #155059;
    border-bottom-color: #e0a82e;
    font-weight: 700;
}
.cab-status-badge {
    display: inline-block;
    padding: 3px 10px;
    border-radius:18px;
    background: rgba(255,255,255,.2);
    font-size: .78rem;
    font-weight: 600;
}
.cab-flash {
    margin-bottom: 14px;
    padding: 11px 16px;
    border-radius:10px;
    font-size: .9rem;
}
.cab-flash.success { background: #e6f6ef; color: #15663f; border: 1px solid #e6f6ef; }
.cab-flash.error   { background: #fce9e7; color: #c0392b; border: 1px solid #fce9e7; }
.cab-flash.warning { background: #fdf3dd; color: #c98a1e; border: 1px solid #f2c14e; }
.cab-flash.info    { background: #e6f1f9; color: #155059; border: 1px solid #e6f1f9; }
</style>

<div class="bc" style="margin-bottom:14px;">
    <a href="/platform">🏠</a><span class="sep">/</span>
    <a href="/platform/cabinets">Cabinets</a><span class="sep">/</span>
    <span class="cur"><?= e((string)$cabinet['name']) ?></span>
</div>

<?php $flash = getFlash(); ?>
<?php if ($flash): ?>
<div class="cab-flash <?= e((string)$flash['type']) ?>">
    <?= e((string)$flash['message']) ?>
</div>
<?php endif; ?>

<div class="cab-header">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:14px;">
        <div>
            <h1>
                🏢 <?= e((string)$cabinet['name']) ?>
                <span class="cab-status-badge" style="background:<?= e($statusBadgeColor) ?>;color:#fff;">
                    <?= e($statusLabel) ?>
                </span>
            </h1>
            <div class="cab-meta">
                <span class="cab-meta-item">📧 <?= e((string)($cabinet['email'] ?? '—')) ?></span>
                <span class="cab-meta-item">🌐 <?= e((string)($cabinet['slug'] ?? '—')) ?>.app.wibida.com</span>
                <span class="cab-meta-item">💼 Plan : <strong><?= e(ucfirst((string)($cabinet['plan'] ?? 'starter'))) ?></strong></span>
                <span class="cab-meta-item">👤 <?= (int)($stats['user_count'] ?? 0) ?> users</span>
                <span class="cab-meta-item">🏢 <?= (int)($stats['client_count'] ?? 0) ?> clients</span>
                <?php if (!empty($stats['last_login'])): ?>
                    <span class="cab-meta-item">🕐 Dernier login : <?= e(formatDateTime($stats['last_login'])) ?></span>
                <?php endif; ?>
            </div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a href="<?= e(Tenant::loginUrlFor((string)($cabinet['slug'] ?? ''))) ?>" target="_blank"
               style="padding:7px 14px;background:rgba(255,255,255,.15);color:#fff;text-decoration:none;border-radius:10px;font-size:.85rem;font-weight:600;border:1px solid rgba(255,255,255,.3);">
                🔗 Ouvrir le cabinet
            </a>
            <a href="/platform/cabinets/access?id=<?= $cabId ?>"
               style="padding:7px 14px;background:#e0a82e;color:#0b2b2f;text-decoration:none;border-radius:10px;font-size:.85rem;font-weight:700;">
                ⚡ Se connecter en tant qu'admin
            </a>
        </div>
    </div>
</div>

<nav class="cab-tabs">
    <?php foreach ($tabs as $key => $tab):
        $url = "/platform/cabinets/{$key}?id={$cabId}";
        $isActive = ($activeTab === $key);
    ?>
        <a href="<?= e($url) ?>" class="cab-tab<?= $isActive ? ' active' : '' ?>">
            <?= e($tab['icon']) ?> <?= e($tab['label']) ?>
        </a>
    <?php endforeach; ?>
</nav>
