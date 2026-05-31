<!-- Platform : Paramètres -->
<style>
    .settings-header { background: linear-gradient(135deg, var(--navy), #155059); color: #fff; padding: 24px 28px; border-radius:14px; margin-bottom: 20px; }
    .settings-header h1 { color: #fff; margin: 0 0 6px 0; font-size: 1.5rem; }
    .settings-header p { color: rgba(255,255,255,.8); margin: 0; font-size: .9rem; }

    .tabs-nav { display: flex; gap: 4px; margin-bottom: 20px; background: #fff; padding: 6px; border-radius: 10px; box-shadow: 0 2px 6px rgba(0,0,0,.05); flex-wrap: wrap; }
    .tab-link { padding: 10px 18px; border-radius:10px; text-decoration: none; font-size: .88rem; font-weight: 500; color: var(--navy); transition: all .15s; white-space: nowrap; display: inline-flex; align-items: center; gap: 6px; }
    .tab-link:hover { background: #eaf0f0; }
    .tab-link.active { background: var(--gold); color: var(--navy); font-weight: 700; }

    .settings-panel { background: #fff; border-radius:14px; padding: 24px 28px; box-shadow: 0 2px 6px rgba(0,0,0,.05); }
    .settings-panel h2 { margin: 0 0 6px 0; font-size: 1.1rem; color: var(--navy); }
    .settings-panel .panel-subtitle { color: var(--text-light); font-size: .88rem; margin-bottom: 20px; padding-bottom: 14px; border-bottom: 1px solid #eee; }

    .form-row { display: grid; grid-template-columns: 280px 1fr; gap: 20px; align-items: start; padding: 12px 0; border-bottom: 1px solid #eaf0f0; }
    .form-row:last-child { border-bottom: 0; }
    .form-label { font-weight: 600; color: var(--navy); font-size: .9rem; }
    .form-help { font-size: .78rem; color: var(--text-light); margin-top: 4px; font-weight: 400; }
    .form-control input[type="text"],
    .form-control input[type="email"],
    .form-control input[type="password"],
    .form-control input[type="number"],
    .form-control input[type="url"],
    .form-control input[type="color"],
    .form-control select,
    .form-control textarea {
        width: 100%; padding: 9px 12px; border: 1px solid #ddd; border-radius: 6px;
        font-size: .9rem; font-family: inherit; box-sizing: border-box;
    }
    .form-control input:focus, .form-control select:focus, .form-control textarea:focus {
        border-color: var(--gold); box-shadow: 0 0 0 2px rgba(212,175,55,.2); outline: none;
    }
    .form-control input[type="color"] { height: 42px; cursor: pointer; padding: 4px; }
    .form-control textarea { resize: vertical; min-height: 80px; }
    .form-inline { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }

    .toggle-switch { display: flex; align-items: center; gap: 12px; padding: 10px; background: #f4f7f7; border-radius:10px; cursor: pointer; }
    .toggle-switch input[type="checkbox"] { width: 18px; height: 18px; cursor: pointer; }
    .toggle-switch strong { color: var(--navy); font-size: .92rem; }
    .toggle-switch .toggle-desc { font-size: .78rem; color: var(--text-light); margin-top: 2px; }

    .btn-save { padding: 11px 28px; background: var(--gold); color: var(--navy); border: 0; border-radius:10px; font-weight: 700; cursor: pointer; font-size: .92rem; }
    .btn-save:hover { background: #c98a1e; }
    .btn-secondary { padding: 9px 18px; background: #fff; color: var(--navy); border: 1px solid #ddd; border-radius:10px; font-weight: 500; cursor: pointer; font-size: .88rem; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; }
    .btn-secondary:hover { background: #eaf0f0; }
    .btn-danger { padding: 9px 18px; background: #e0564a; color: #fff; border: 0; border-radius:10px; font-weight: 500; cursor: pointer; font-size: .88rem; }

    .alert-info { background: #e6f1f9; border-left: 4px solid #2d7fb8; padding: 12px 16px; border-radius:10px; color: #155059; font-size: .88rem; margin-bottom: 18px; }
    .alert-warning { background: #fdf3dd; border-left: 4px solid #c98a1e; padding: 12px 16px; border-radius:10px; color: #c98a1e; font-size: .88rem; margin-bottom: 18px; }
    .alert-success { background: #e6f6ef; border-left: 4px solid #1f9d6b; padding: 12px 16px; border-radius:10px; color: #15663f; font-size: .88rem; margin-bottom: 18px; }

    .save-bar { display: flex; justify-content: flex-end; gap: 10px; margin-top: 24px; padding-top: 20px; border-top: 1px solid #eee; }
</style>

<div style="padding:20px;max-width:1200px;margin:0 auto;">

<!-- Flash -->
<?php $_flash = getFlash(); ?>
<?php if ($_flash && $_flash['type'] === 'success'): ?>
<div class="alert-success"><?= e($_flash['message']) ?></div>
<?php elseif ($_flash && $_flash['type'] === 'error'): ?>
<div class="alert-warning"><?= e($_flash['message']) ?></div>
<?php endif; ?>

<!-- Header -->
<div class="settings-header">
    <h1>⚙️ Paramètres plateforme</h1>
    <p>Configuration globale de <?= e(PlatformSettings::appName()) ?></p>
</div>

<!-- Onglets -->
<div class="tabs-nav">
    <a href="/platform/settings?tab=quotas" class="tab-link <?= $tab === 'quotas' ? 'active' : '' ?>">📊 Quotas</a>
    <a href="/platform/settings?tab=branding" class="tab-link <?= $tab === 'branding' ? 'active' : '' ?>">🏢 Branding</a>
    <a href="/platform/settings?tab=smtp" class="tab-link <?= $tab === 'smtp' ? 'active' : '' ?>">✉️ SMTP</a>
    <a href="/platform/settings?tab=notifications" class="tab-link <?= $tab === 'notifications' ? 'active' : '' ?>">🔔 Notifications</a>
    <a href="/platform/settings?tab=ai" class="tab-link <?= $tab === 'ai' ? 'active' : '' ?>">🤖 IA</a>
    <a href="/platform/settings?tab=backups" class="tab-link <?= $tab === 'backups' ? 'active' : '' ?>">💾 Backups</a>
    <a href="/platform/settings?tab=maintenance" class="tab-link <?= $tab === 'maintenance' ? 'active' : '' ?>">🚧 Maintenance</a>
    <a href="/platform/settings?tab=security" class="tab-link <?= $tab === 'security' ? 'active' : '' ?>">🔒 Sécurité</a>
</div>

<!-- Contenu onglet -->
<div class="settings-panel">
    <?php include APP_PATH . '/Views/platform/settings-tabs/' . $tab . '.php'; ?>
</div>

</div>
