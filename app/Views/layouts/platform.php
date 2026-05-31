<?php
$user = currentUser();
$pageTitle = $pageTitle ?? 'Platform';

// Branding
$brandName = class_exists('PlatformSettings') ? PlatformSettings::appName() : 'CabExpert';
$brandLogo = class_exists('PlatformSettings') ? PlatformSettings::get('app_logo_url', '') : '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="<?= Csrf::token() ?>">
<title><?= e($pageTitle) ?> — <?= e($brandName) ?> Platform</title>
<link rel="stylesheet" href="/css/style.css">
<?php if (class_exists('PlatformSettings')) { echo PlatformSettings::brandingStyleBlock(); } ?>
</head>
<body>
<?php $flash = getFlash(); if ($flash): ?>
<div id="flash-data" data-type="<?= e($flash['type']) ?>" data-message="<?= e($flash['message']) ?>"></div>
<?php endif; ?>

<div class="shell">
    <nav class="sidebar">
        <div class="sb-head">
            <div>
                <?php if (!empty($brandLogo)): ?>
                <div class="logo" style="padding:6px 0;"><img src="<?= e($brandLogo) ?>" alt="<?= e($brandName) ?>" style="max-height:42px;max-width:100%;object-fit:contain;"></div>
                <?php else: ?>
                <div class="logo"><?= e($brandName) ?></div>
                <?php endif; ?>
                <div class="cabinet-name">Super Administration</div>
            </div>
        </div>
        <div class="sb-nav">
            <div class="ns">Plateforme</div>
            <a href="/platform" class="ni<?= $currentUri === '/platform' ? ' active' : '' ?>">
                <span class="icon">📊</span><span>Dashboard</span>
            </a>
            <a href="/platform/cabinets" class="ni<?= str_starts_with($currentUri ?? '', '/platform/cabinets') ? ' active' : '' ?>">
                <span class="icon">🏢</span><span>Cabinets</span>
            </a>
            <a href="/platform/activity" class="ni<?= ($currentUri ?? '') === '/platform/activity' ? ' active' : '' ?>">
                <span class="icon">📋</span><span>Journal d'activité</span>
            </a>
            <a href="/platform/plans" class="ni<?= ($currentUri ?? '') === '/platform/plans' ? ' active' : '' ?>">
                <span class="icon">💳</span><span>Plans</span>
            </a>
            <a href="/platform/settings" class="ni<?= (($currentUri ?? '') === '/platform/settings' || (str_starts_with($currentUri ?? '', '/platform/settings') && ($currentUri ?? '') !== '/platform/settings/test')) ? ' active' : '' ?>">
                <span class="icon">⚙️</span><span>Paramètres</span>
            </a>
            <a href="/platform/settings/test" class="ni<?= ($currentUri ?? '') === '/platform/settings/test' ? ' active' : '' ?>">
                <span class="icon">🧪</span><span>Tests</span>
            </a>
            <a href="/platform/ai-usage" class="ni<?= ($currentUri ?? '') === '/platform/ai-usage' ? ' active' : '' ?>">
                <span class="icon">🤖</span><span>Monitoring IA</span>
            </a>
            <a href="/platform/ai-debug" class="ni<?= ($currentUri ?? '') === '/platform/ai-debug' ? ' active' : '' ?>">
                <span class="icon">🐛</span><span>Debug IA</span>
            </a>

            <div class="ns" style="margin-top:14px;">Qualité</div>
            <a href="/platform/errors" class="ni<?= str_starts_with($currentUri ?? '', '/platform/errors') ? ' active' : '' ?>">
                <span class="icon">🚨</span><span>Journal d'erreurs</span>
                <?php
                // Badge avec nb erreurs critiques non résolues
                try {
                    $cntErrCritical = (int)Database::getInstance()->query(
                        "SELECT COUNT(*) FROM error_logs
                         WHERE resolved_at IS NULL
                           AND level IN ('error','fatal','exception','critical')"
                    )->fetchColumn();
                    if ($cntErrCritical > 0) {
                        echo '<span style="margin-left:auto;background:#e0564a;color:white;font-size:.7rem;padding:1px 7px;border-radius:10px;font-weight:700;">' . $cntErrCritical . '</span>';
                    }
                } catch (Throwable $e) {
                    // Table error_logs absente ou BDD HS, on ne casse pas la sidebar
                }
                ?>
            </a>
            <a href="/platform/smoke-tests" class="ni<?= str_starts_with($currentUri ?? '', '/platform/smoke-tests') ? ' active' : '' ?>">
                <span class="icon">🧪</span><span>Smoke tests</span>
            </a>
        </div>
        <div class="sb-footer">
            <a href="/platform/logout">Déconnexion</a>
        </div>
    </nav>

    <div class="main">
        <div class="topbar">
            <div class="topbar-left">
                <button class="sidebar-toggle" onclick="document.querySelector('.sidebar').classList.toggle('open')">☰</button>
                <h2><?= e($pageTitle) ?></h2>
            </div>
            <div class="topbar-right">
                <div class="user-info">
                    <div class="user-avatar" style="background:var(--gold);color:var(--navy);">SA</div>
                    <div>
                        <div class="fw-600"><?= e(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) ?></div>
                        <div class="fs-sm text-muted">Super Admin</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="content">
            <?= $content ?? '' ?>
        </div>
    </div>
</div>

<script src="/js/app.js"></script>
<?= $scripts ?? '' ?>
</body>
</html>