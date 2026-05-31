<?php
$user = currentUser();
$cabinet = Tenant::cabinet();
$navMenu = buildNavMenu();
$unreadNotifs = NotificationHelper::unreadCount();
$currentUri = '/' . trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
$activeYear = activeYear();
$pageTitle = $pageTitle ?? 'CabExpert';
$initials = strtoupper(substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1));

// --- Branding (depuis paramètres plateforme) ---
$brandName = class_exists('PlatformSettings') ? PlatformSettings::appName() : 'CabExpert';
$brandLogo = class_exists('PlatformSettings') ? PlatformSettings::get('app_logo_url', '') : '';
$brandTagline = class_exists('PlatformSettings') ? PlatformSettings::get('app_tagline', '') : '';

// --- Banner période d'essai / abonnement ---
$showTrialBanner = false;
$trialBannerType = 'info'; // 'info' | 'warn' | 'danger'
$trialBannerText = '';

if (class_exists('CabinetPlan') && empty($user['is_super_admin'])) {
    $daysRemaining = CabinetPlan::daysRemaining();
    $onTrial = CabinetPlan::isOnTrial();

    if ($daysRemaining !== null && $daysRemaining >= 0 && $daysRemaining <= 14) {
        $showTrialBanner = true;

        if ($daysRemaining <= 2) {
            $trialBannerType = 'danger';
        } elseif ($daysRemaining <= 7) {
            $trialBannerType = 'warn';
        } else {
            $trialBannerType = 'info';
        }

        if ($onTrial) {
            if ($daysRemaining === 0) {
                $trialBannerText = '⚠️ Votre période d\'essai expire <strong>aujourd\'hui</strong>.';
            } elseif ($daysRemaining === 1) {
                $trialBannerText = '⚠️ Votre période d\'essai expire <strong>demain</strong>.';
            } else {
                $trialBannerText = '⏰ Votre période d\'essai expire dans <strong>'.$daysRemaining.' jours</strong>.';
            }
        } else {
            if ($daysRemaining === 0) {
                $trialBannerText = '⚠️ Votre abonnement expire <strong>aujourd\'hui</strong>.';
            } elseif ($daysRemaining === 1) {
                $trialBannerText = '⚠️ Votre abonnement expire <strong>demain</strong>.';
            } else {
                $trialBannerText = '⏰ Votre abonnement expire dans <strong>'.$daysRemaining.' jours</strong>.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="<?= Csrf::token() ?>">
<title><?= e($pageTitle) ?> — <?= e($brandName) ?></title>
<link rel="stylesheet" href="/css/style.css?v=<?= @filemtime(PUBLIC_PATH . "/css/style.css") ?: time() ?>">
<link rel="stylesheet" href="/css/responsive.css?v=<?= time() ?>">

<!-- ====================================================================
     RESPONSIVE INLINE — Garantit l'application même si responsive.css
     externe est mal chargé/caché par le navigateur Samsung Internet etc.
==================================================================== -->
<style id="responsive-inline-fix">
@media (max-width: 1024px) {
    /* Forcer le sidebar en mode overlay */
    .sidebar {
        position: fixed !important;
        top: 0 !important;
        bottom: 0 !important;
        left: -100vw !important;
        width: 280px !important;
        max-width: 80vw !important;
        height: 100vh !important;
        z-index: 99999 !important;
        background: #0b2b2f !important;
        transition: left 0.25s ease !important;
        box-shadow: 4px 0 30px rgba(0,0,0,0.3) !important;
        overflow-y: auto !important;
        -webkit-overflow-scrolling: touch !important;
        transform: none !important;
        -webkit-transform: none !important;
        display: flex !important;
        flex-direction: column !important;
        visibility: visible !important;
        opacity: 1 !important;
    }
    body.sidebar-open .sidebar,
    .sidebar.open {
        left: 0 !important;
    }
    .main {
        margin-left: 0 !important;
        width: 100% !important;
    }
    .sidebar-overlay {
        display: none;
        position: fixed !important;
        top: 0 !important;
        left: 0 !important;
        right: 0 !important;
        bottom: 0 !important;
        background: rgba(11,43,47, 0.55) !important;
        z-index: 99998 !important;
    }
    body.sidebar-open .sidebar-overlay {
        display: block !important;
    }
    .sidebar-toggle {
        display: flex !important;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        width: 44px;
        height: 44px;
        background: transparent;
        border: 0;
        padding: 0;
    }
    .sidebar-toggle .ham-bar {
        display: block;
        width: 22px;
        height: 2px;
        background: #0b2b2f;
        margin: 3px 0;
        transition: all 0.25s ease;
        border-radius:6px;
    }
    body.sidebar-open .sidebar-toggle .ham-bar:nth-child(1) {
        transform: translateY(5px) rotate(45deg);
    }
    body.sidebar-open .sidebar-toggle .ham-bar:nth-child(2) {
        opacity: 0;
    }
    body.sidebar-open .sidebar-toggle .ham-bar:nth-child(3) {
        transform: translateY(-5px) rotate(-45deg);
    }
    body.sidebar-open {
        overflow: hidden;
    }
    /* Espace en bas pour le bottom-nav */
    .content {
        padding-bottom: 80px !important;
    }
}
@media (max-width: 640px) {
    .sidebar { width: 85vw !important; max-width: 320px !important; }
}
</style>
<?php if (class_exists('PlatformSettings')) { echo PlatformSettings::brandingStyleBlock(); } ?>
<style>
/* Banner période d'essai */
.trial-banner {
    padding: 10px 20px;
    text-align: center;
    font-size: .9rem;
    font-weight: 500;
    border-bottom: 1px solid transparent;
}
.trial-banner.info    { background: #e6f1f9; color: #22808f; border-bottom-color: #e6f1f9; }
.trial-banner.warn    { background: #fdf3dd; color: #c98a1e; border-bottom-color: #f2c14e; }
.trial-banner.danger  { background: #fce9e7; color: #b8392f; border-bottom-color: #f0a59d; }
.trial-banner a { color: inherit; text-decoration: underline; font-weight: 600; margin-left: 10px; }

/* ===== Sidebar — Groupes drill-down ===== */
.sb-nav { padding: 6px 0 !important; }

.ng { margin: 0; }

.ng-head {
    width: 100%;
    background: transparent;
    border: 0;
    color: rgba(255,255,255,.55);
    font-size: .68rem;
    text-transform: uppercase;
    letter-spacing: 1.2px;
    font-weight: 700;
    padding: 11px 20px 10px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    cursor: pointer;
    transition: background .15s, color .15s;
    text-align: left;
}
.ng-head:hover {
    background: rgba(255,255,255,.04);
    color: rgba(255,255,255,.85);
}

.ng-chevron {
    font-size: .8rem;
    color: rgba(255,255,255,.4);
    transition: transform .25s;
    margin-left: 8px;
}
.ng[data-expanded="true"] .ng-chevron {
    transform: rotate(90deg);
    color: var(--gold, #e0a82e);
}
.ng[data-expanded="true"] .ng-head {
    color: var(--gold, #e0a82e);
}

.ng-items {
    max-height: 0;
    overflow: hidden;
    transition: max-height .3s ease;
}
.ng[data-expanded="true"] .ng-items {
    max-height: 800px;
}

/* Liens dans groupe : indentation pour bien voir la hiérarchie */
.ng-items .ni {
    padding-left: 32px;
    font-size: .87rem;
}

/* Groupe contenant l'item actif : indicateur visuel discret */
.ng[data-active="1"] .ng-head::before {
    content: '';
    position: absolute;
    left: 0;
    width: 3px;
    height: 18px;
    background: var(--gold, #e0a82e);
    border-radius: 0 2px 2px 0;
    margin-top: 0;
}
.ng-head { position: relative; }

/* ===== Topbar — Avatar + dropdown utilisateur ===== */
.user-menu {
    position: relative;
    display: inline-block;
}
.user-avatar-btn {
    background: transparent;
    border: 0;
    padding: 0;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
}
.user-avatar-img,
.user-avatar-btn .user-avatar {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid transparent;
    transition: border-color .15s, transform .15s;
}
.user-avatar-btn:hover .user-avatar-img,
.user-avatar-btn:hover .user-avatar {
    border-color: var(--gold, #e0a82e);
    transform: scale(1.05);
}
.user-avatar-btn[aria-expanded="true"] .user-avatar-img,
.user-avatar-btn[aria-expanded="true"] .user-avatar {
    border-color: var(--gold, #e0a82e);
}

.user-dropdown {
    position: absolute;
    top: calc(100% + 8px);
    right: 0;
    min-width: 240px;
    background: #fff;
    border: 1px solid #dde6e6;
    border-radius: 10px;
    box-shadow: 0 8px 24px rgba(0,0,0,.12);
    z-index: 1000;
    overflow: hidden;
    animation: dropdownOpen .15s ease;
}
@keyframes dropdownOpen {
    from { opacity: 0; transform: translateY(-4px); }
    to   { opacity: 1; transform: translateY(0); }
}

.user-dropdown-head {
    padding: 14px 16px;
    border-bottom: 1px solid #f3f4f6;
    background: linear-gradient(180deg, #f4f7f7 0%, #fff 100%);
}
.user-dropdown-head .ud-name {
    font-size: .92rem;
    font-weight: 600;
    color: var(--navy, #155059);
}
.user-dropdown-head .ud-meta {
    font-size: .78rem;
    color: #7e9094;
    margin-top: 2px;
}

.user-dropdown-items, .user-dropdown-footer {
    padding: 6px;
}
.user-dropdown-footer {
    border-top: 1px solid #f3f4f6;
}

.ud-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 9px 12px;
    border-radius: 6px;
    color: #3e5255;
    text-decoration: none;
    font-size: .88rem;
    transition: background .12s, color .12s;
    position: relative;
}
.ud-item:hover {
    background: #f3f4f6;
    color: var(--navy, #155059);
    text-decoration: none;
}
.ud-icon {
    width: 18px;
    text-align: center;
    font-size: 1rem;
}
.ud-badge {
    margin-left: auto;
    background: #e0564a;
    color: #fff;
    font-size: .68rem;
    padding: 2px 7px;
    border-radius: 10px;
    font-weight: 600;
}
.ud-logout { color: #e0564a; }
.ud-logout:hover { background: #fce9e7; color: #e0564a; }

/* ===== Sidebar — footer cliquable ===== */
.sb-footer-row {
    display: flex;
    align-items: center;
    gap: 8px;
}
.sb-footer-user {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 6px 8px;
    text-decoration: none;
    color: inherit;
    border-radius:10px;
    transition: background .12s;
    flex: 1;
    min-width: 0;
}
.sb-footer-user:hover {
    background: rgba(255,255,255,.06);
    text-decoration: none;
}
.sb-footer-avatar,
.sb-footer-avatar-img {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    flex-shrink: 0;
    object-fit: cover;
}
.sb-footer-avatar {
    background: var(--gold, #e0a82e);
    color: var(--navy, #155059);
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: .75rem;
}
.sb-footer-info {
    flex: 1;
    min-width: 0;
}
.sb-footer-name {
    font-size: .82rem;
    font-weight: 600;
    color: #fff;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.sb-footer-role {
    font-size: .7rem;
    color: rgba(255,255,255,.45);
}
.sb-footer-logout {
    color: rgba(255,255,255,.4);
    font-size: 1.1rem;
    flex-shrink: 0;
    padding: 4px 6px;
    border-radius:6px;
    text-decoration: none;
}
.sb-footer-logout:hover {
    color: #fff;
    background: rgba(255,255,255,.08);
    text-decoration: none;
}

/* ===========================================================
   NOTIFICATIONS DROPDOWN PANEL
   =========================================================== */
.notif-wrapper { position: relative; }

.notif-badge {
    background: transparent;
    border: 0;
    cursor: pointer;
    padding: 8px 10px;
    font-size: 1.1rem;
    color: var(--navy, #0b2b2f);
    position: relative;
    border-radius:10px;
    transition: background .15s;
    -webkit-tap-highlight-color: transparent;
}
.notif-badge:hover {
    background: rgba(11,43,47,.06);
}
.notif-badge .count {
    position: absolute;
    top: 0;
    right: 0;
    background: #e0564a;
    color: #fff;
    font-size: .65rem;
    font-weight: 700;
    padding: 2px 5px;
    border-radius:10px;
    min-width: 16px;
    text-align: center;
    line-height: 1.2;
    border: 2px solid #fff;
}

.notif-panel {
    position: absolute;
    top: calc(100% + 8px);
    right: 0;
    width: 380px;
    max-width: 95vw;
    background: #fff;
    border: 1px solid #dde6e6;
    border-radius:14px;
    box-shadow: 0 10px 40px rgba(11,43,47,.15);
    z-index: 1500;
    overflow: hidden;
    animation: notifSlideDown .2s ease;
}
@keyframes notifSlideDown {
    from { transform: translateY(-8px); opacity: 0; }
    to { transform: translateY(0); opacity: 1; }
}

.notif-panel-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 14px 18px;
    border-bottom: 1px solid #dde6e6;
    background: #f4f7f7;
}
.notif-panel-header h3 {
    margin: 0;
    font-size: .95rem;
    color: var(--navy, #0b2b2f);
}
.notif-mark-all {
    background: transparent;
    border: 0;
    color: var(--navy, #155059);
    font-size: .82rem;
    cursor: pointer;
    padding: 4px 8px;
    border-radius:6px;
    transition: background .15s;
}
.notif-mark-all:hover {
    background: rgba(21,80,89,.08);
}

.notif-panel-body {
    max-height: 480px;
    overflow-y: auto;
    -webkit-overflow-scrolling: touch;
}

.notif-loading,
.notif-empty {
    padding: 30px 20px;
    text-align: center;
    color: #9aa9ab;
    font-size: .88rem;
}
.notif-empty .icon {
    font-size: 2rem;
    margin-bottom: 8px;
    display: block;
}

.notif-item {
    display: flex;
    gap: 12px;
    padding: 14px 18px;
    border-bottom: 1px solid #f3f4f6;
    text-decoration: none;
    color: inherit;
    transition: background .12s;
    cursor: pointer;
    position: relative;
}
.notif-item:hover {
    background: #f4f7f7;
    text-decoration: none;
    color: inherit;
}
.notif-item.unread {
    background: #e6f1f9;
}
.notif-item.unread:hover {
    background: #e6f1f9;
}
.notif-item.unread::before {
    content: '';
    position: absolute;
    left: 6px;
    top: 50%;
    transform: translateY(-50%);
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: #155059;
}

.notif-icon {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    font-size: 1rem;
}
.notif-icon.info    { background: #e6f1f9; color: #155059; }
.notif-icon.success { background: #e6f6ef; color: #15663f; }
.notif-icon.warning { background: #fdf3dd; color: #c98a1e; }
.notif-icon.danger  { background: #fce9e7; color: #c0392b; }

.notif-content {
    flex: 1;
    min-width: 0;
}
.notif-title {
    font-weight: 600;
    color: var(--navy, #0b2b2f);
    font-size: .9rem;
    margin-bottom: 2px;
    line-height: 1.35;
}
.notif-message {
    font-size: .82rem;
    color: #7e9094;
    line-height: 1.4;
    overflow: hidden;
    text-overflow: ellipsis;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    margin-bottom: 4px;
}
.notif-time {
    font-size: .72rem;
    color: #9aa9ab;
}

.notif-panel-footer {
    padding: 12px 18px;
    border-top: 1px solid #dde6e6;
    text-align: center;
    background: #f4f7f7;
}
.notif-panel-footer a {
    color: var(--navy, #155059);
    text-decoration: none;
    font-size: .85rem;
    font-weight: 500;
}
.notif-panel-footer a:hover {
    text-decoration: underline;
}

/* Mobile : panneau en bottom-sheet */
@media (max-width: 640px) {
    .notif-panel {
        position: fixed !important;
        top: auto !important;
        bottom: 0 !important;
        left: 0 !important;
        right: 0 !important;
        width: 100% !important;
        max-width: 100% !important;
        border-radius:14px 16px 0 0 !important;
        max-height: 80vh !important;
        animation: notifSlideUp .25s ease;
    }
    @keyframes notifSlideUp {
        from { transform: translateY(100%); }
        to { transform: translateY(0); }
    }
}
</style>
</head>
<body>
<?php if (!empty($_SESSION['shadow_mode'])): ?>
<style>
.shadow-banner {
    position: sticky;
    top: 0;
    z-index: 1000;
    background: linear-gradient(135deg, #7a5bd6 0%, #5a3a8c 100%);
    color: #fff;
    padding: 8px 16px;
    font-size: .85rem;
    font-weight: 600;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    box-shadow: 0 2px 8px rgba(124,58,237,.3);
    flex-wrap: wrap;
}
.shadow-banner .sb-info { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
.shadow-banner .sb-pulse {
    width: 9px; height: 9px; border-radius: 50%; background: #f2c14e;
    box-shadow: 0 0 0 0 rgba(251,191,36,.7);
    animation: shadowPulse 2s infinite;
}
@keyframes shadowPulse {
    0%   { box-shadow: 0 0 0 0   rgba(251,191,36,.7); }
    70%  { box-shadow: 0 0 0 10px rgba(251,191,36,0); }
    100% { box-shadow: 0 0 0 0   rgba(251,191,36,0); }
}
.shadow-banner .sb-cabinet { background: rgba(255,255,255,.15); padding: 2px 10px; border-radius:14px; font-size: .78rem; }
.shadow-banner .sb-exit {
    background: #f2c14e; color: #0b2b2f;
    padding: 5px 14px; border-radius: 6px;
    text-decoration: none; font-weight: 700;
    font-size: .82rem; transition: all .15s;
    display: inline-flex; align-items: center; gap: 5px;
}
.shadow-banner .sb-exit:hover { background: #f2c14e; transform: translateY(-1px); }
</style>
<div class="shadow-banner">
    <div class="sb-info">
        <span class="sb-pulse"></span>
        <span>🛡️ Mode Shadow Super-Admin</span>
        <?php if (!empty($cabinet)): ?>
        <span class="sb-cabinet">📍 <strong><?= e($cabinet['name']) ?></strong></span>
        <?php endif; ?>
        <?php
        // Afficher l'identité impersonnée si différente de la session origine
        $impersonatedName = '';
        if (!empty($_SESSION['user'])) {
            $u = $_SESSION['user'];
            $impersonatedName = trim(($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? '')) ?: ($u['email'] ?? '');
        }
        $roleLabel = '';
        if (!empty($_SESSION['user']['role_label'])) {
            $roleLabel = (string)$_SESSION['user']['role_label'];
        } elseif (!empty($_SESSION['user']['role_name'])) {
            $roleLabel = ucfirst(str_replace('_', ' ', (string)$_SESSION['user']['role_name']));
        }
        ?>
        <?php if ($impersonatedName): ?>
        <span class="sb-cabinet">👤 Connecté comme : <strong><?= e($impersonatedName) ?></strong><?= $roleLabel ? ' (' . e($roleLabel) . ')' : '' ?></span>
        <?php endif; ?>
        <span style="opacity:.85;font-weight:400;font-size:.78rem;">Actions invisibles dans le journal du cabinet.</span>
    </div>
    <a href="/exit-shadow" class="sb-exit">⬅ Sortir & retour plateforme</a>
</div>
<?php endif; ?>

<?php $flash = getFlash(); if ($flash): ?>
<div id="flash-data" data-type="<?= e($flash['type']) ?>" data-message="<?= e($flash['message']) ?>"></div>
<?php endif; ?>

<div class="shell">
    <!-- Sidebar -->
    <nav class="sidebar">
        <div class="sb-head">
            <div>
                <?php if ($cabinet): ?>
                <div class="cabinet-name"><?= e($cabinet['name']) ?></div>
                <?php endif; ?>
                <?php if (!empty($brandLogo)): ?>
                <div class="logo" style="padding:6px 0;">
                    <img src="<?= e($brandLogo) ?>" alt="<?= e($brandName) ?>" style="max-height:42px;max-width:100%;object-fit:contain;">
                </div>
                <?php else: ?>
                <div class="logo"><?= e($brandName) ?></div>
                <?php endif; ?>
                <?php if ($activeYear): ?>
                <button class="btn btn-sm" style="margin-top:8px;background:rgba(255,255,255,.1);color:rgba(255,255,255,.7);border:1px solid rgba(255,255,255,.15);width:100%;" onclick="if(typeof openYearSelector==='function')openYearSelector()">
                    <?= e($activeYear['label']) ?>
                </button>
                <?php endif; ?>
            </div>
        </div>

        <div class="sb-nav">
            <?php
            // Identifier la section qui contient la route active (pour ouvrir par défaut)
            $activeSection = null;
            foreach ($navMenu as $section => $items) {
                foreach ($items as $item) {
                    if ($currentUri === $item['url'] || str_starts_with($currentUri, $item['url'] . '/')) {
                        $activeSection = $section;
                        break 2;
                    }
                }
            }
            ?>
            <?php foreach ($navMenu as $section => $items): ?>
            <?php
                $sectionKey = preg_replace('/[^a-z0-9]+/i', '-', strtolower($section));
                $isActive = ($activeSection === $section);
                $hasOnlyOneItem = (count($items) === 1);
            ?>
            <div class="ng" data-section="<?= e($sectionKey) ?>"<?= $isActive ? ' data-active="1"' : '' ?>>
                <button type="button" class="ng-head" onclick="toggleNavGroup(this)" aria-expanded="<?= $isActive ? 'true' : 'false' ?>">
                    <span class="ng-label"><?= e($section) ?></span>
                    <span class="ng-chevron">▸</span>
                </button>
                <div class="ng-items">
                    <?php foreach ($items as $item): ?>
                    <a href="<?= e($item['url']) ?>" class="ni<?= ($currentUri === $item['url'] || str_starts_with($currentUri, $item['url'] . '/')) ? ' active' : '' ?>">
                        <span class="icon"><?= $item['icon'] ?></span>
                        <span><?= e($item['label']) ?></span>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="sb-footer">
            <div class="sb-footer-row">
                <a href="/profile" class="sb-footer-user" title="Mon profil">
                    <?php if (!empty($user['avatar'])): ?>
                    <img src="<?= e($user['avatar']) ?>" alt="<?= e($user['first_name']) ?>" class="sb-footer-avatar-img">
                    <?php else: ?>
                    <span class="sb-footer-avatar"><?= $initials ?></span>
                    <?php endif; ?>
                    <div class="sb-footer-info">
                        <div class="sb-footer-name"><?= e($user['first_name'] . ' ' . $user['last_name']) ?></div>
                        <div class="sb-footer-role"><?= e($user['role_label'] ?? '') ?></div>
                    </div>
                </a>
                <a href="/logout" title="Déconnexion" class="sb-footer-logout">&#x2192;</a>
            </div>
        </div>
    </nav>

    <!-- Mobile sidebar overlay -->
    <div class="sidebar-overlay" id="sidebar-overlay" onclick="closeSidebar()"></div>

    <!-- Main -->
    <div class="main">
        <?php if ($showTrialBanner): ?>
        <div class="trial-banner <?= e($trialBannerType) ?>">
            <?= $trialBannerText ?>
            <span style="color:inherit;opacity:.85;">Contactez votre administrateur pour renouveler.</span>
        </div>
        <?php endif; ?>

        <div class="topbar">
            <div class="topbar-left">
                <button class="sidebar-toggle" onclick="toggleSidebar()" aria-label="Menu" aria-expanded="false">
                    <span class="ham-bar"></span>
                    <span class="ham-bar"></span>
                    <span class="ham-bar"></span>
                </button>
                <h2><?= e($pageTitle) ?></h2>
            </div>
            <div class="topbar-right">
                <input type="text" id="global-search" class="search-box" placeholder="Rechercher..." onkeydown="if(event.key==='Enter')globalSearch()">

                <!-- Notifications dropdown trigger -->
                <div class="notif-wrapper" style="position:relative;">
                    <button type="button" class="notif-badge" id="notif-bell-btn" onclick="toggleNotifPanel(event)" aria-label="Notifications" aria-expanded="false">
                        &#128276;
                        <span class="count" id="notif-count" <?= ($unreadNotifs > 0) ? '' : 'style="display:none;"' ?>><?= (int)$unreadNotifs ?></span>
                    </button>
                    <!-- Notifications panel (dropdown) -->
                    <div class="notif-panel" id="notif-panel" style="display:none;" role="dialog" aria-label="Centre de notifications">
                        <div class="notif-panel-header">
                            <h3>Notifications</h3>
                            <button type="button" class="notif-mark-all" onclick="markAllNotifsRead()" id="notif-mark-all-btn" title="Tout marquer comme lu">
                                ✓ Tout lire
                            </button>
                        </div>
                        <div class="notif-panel-body" id="notif-panel-body">
                            <div class="notif-loading">Chargement…</div>
                        </div>
                        <div class="notif-panel-footer">
                            <a href="/notifications">Voir toutes les notifications →</a>
                        </div>
                    </div>
                </div>

                <div class="user-menu" id="user-menu">
                    <button type="button" class="user-avatar-btn" onclick="toggleUserMenu()" aria-haspopup="true" aria-expanded="false">
                        <?php if (!empty($user['avatar'])): ?>
                            <img src="<?= e($user['avatar']) ?>" alt="<?= e($user['first_name']) ?>" class="user-avatar-img">
                        <?php else: ?>
                            <span class="user-avatar"><?= $initials ?></span>
                        <?php endif; ?>
                    </button>
                    <div class="user-dropdown" id="user-dropdown" hidden>
                        <div class="user-dropdown-head">
                            <div class="ud-name"><?= e(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) ?></div>
                            <div class="ud-meta">
                                <?= e($user['role_label'] ?? 'Utilisateur') ?>
                                <?php if (!empty($user['two_factor_enabled'])): ?>
                                · <span style="color:#1f9d6b; font-weight:600;" title="2FA activée">🔐 2FA</span>
                                <?php endif; ?>
                            </div>
                            <div class="ud-meta" style="font-size:.75rem; opacity:.7;"><?= e($user['email'] ?? '') ?></div>
                        </div>
                        <div class="user-dropdown-items">
                            <a href="/profile" class="ud-item">
                                <span class="ud-icon">👤</span>
                                <span>Mon profil</span>
                            </a>
                            <a href="/profile?tab=preferences" class="ud-item">
                                <span class="ud-icon">⚙️</span>
                                <span>Préférences</span>
                            </a>
                            <a href="/profile?tab=security" class="ud-item">
                                <span class="ud-icon">🔐</span>
                                <span>Sécurité</span>
                                <?php if (empty($user['two_factor_enabled'])): ?>
                                <span class="ud-badge" style="background:#e0a82e;" title="2FA non activée">!</span>
                                <?php endif; ?>
                            </a>
                            <a href="/notifications" class="ud-item">
                                <span class="ud-icon">🔔</span>
                                <span>Notifications</span>
                                <?php if (!empty($unreadNotifs)): ?>
                                <span class="ud-badge"><?= (int)$unreadNotifs ?></span>
                                <?php endif; ?>
                            </a>
                        </div>
                        <div class="user-dropdown-footer">
                            <a href="/logout" class="ud-item ud-logout">
                                <span class="ud-icon">🚪</span>
                                <span>Se déconnecter</span>
                            </a>
                        </div>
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
<script src="/js/cascade.js"></script>

<script>
/* ===== Sidebar drill-down — gestion des sections collapsibles ===== */
(function() {
    'use strict';

    var STORAGE_KEY = 'cabexpert_nav_groups';

    /**
     * Lit l'état des groupes depuis localStorage.
     * @returns {Object} { sectionKey: 'open'|'closed', ... }
     */
    function loadState() {
        try {
            var raw = localStorage.getItem(STORAGE_KEY);
            return raw ? JSON.parse(raw) : {};
        } catch (e) {
            return {};
        }
    }

    /**
     * Sauvegarde l'état des groupes dans localStorage.
     */
    function saveState(state) {
        try {
            localStorage.setItem(STORAGE_KEY, JSON.stringify(state));
        } catch (e) { /* quota plein, ignore */ }
    }

    /**
     * Initialise l'état au chargement :
     * - Section avec data-active="1" → toujours ouverte
     * - Fallback : section contenant un <a class="active"> → ouverte aussi (defensive)
     * - Autres sections : selon localStorage, sinon fermées
     */
    function initGroups() {
        var state = loadState();
        var groups = document.querySelectorAll('.sb-nav .ng');

        // Fallback : détecter la section active via le DOM (.ni.active)
        // au cas où le matching PHP aurait échoué (différence d'URL).
        var activeLink = document.querySelector('.sb-nav .ni.active');
        var activeSectionEl = activeLink ? activeLink.closest('.ng') : null;

        groups.forEach(function(g) {
            var key = g.getAttribute('data-section');
            var isActive = (g.getAttribute('data-active') === '1') || (g === activeSectionEl);

            // Si on détecte l'active via le DOM mais que data-active n'était pas mis,
            // on le pose maintenant pour que le CSS applique l'indicateur doré
            if (g === activeSectionEl && g.getAttribute('data-active') !== '1') {
                g.setAttribute('data-active', '1');
            }

            // Section active = ouverte par défaut
            if (isActive) {
                g.setAttribute('data-expanded', 'true');
                g.querySelector('.ng-head').setAttribute('aria-expanded', 'true');
                return;
            }
            // Sinon : préférence utilisateur, sinon fermée
            var saved = state[key];
            if (saved === 'open') {
                g.setAttribute('data-expanded', 'true');
                g.querySelector('.ng-head').setAttribute('aria-expanded', 'true');
            } else {
                g.setAttribute('data-expanded', 'false');
                g.querySelector('.ng-head').setAttribute('aria-expanded', 'false');
            }
        });
    }

    /**
     * Toggle d'un groupe (appelé par onclick de .ng-head).
     */
    window.toggleNavGroup = function(headEl) {
        var ng = headEl.closest('.ng');
        if (!ng) return;
        var expanded = ng.getAttribute('data-expanded') === 'true';
        var newState = !expanded;
        ng.setAttribute('data-expanded', newState ? 'true' : 'false');
        headEl.setAttribute('aria-expanded', newState ? 'true' : 'false');

        // Sauvegarder dans localStorage (sauf si c'est la section active, on n'override pas)
        var key = ng.getAttribute('data-section');
        var state = loadState();
        state[key] = newState ? 'open' : 'closed';
        saveState(state);
    };

    // Init au chargement DOM
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initGroups);
    } else {
        initGroups();
    }
})();

/* ===== Dropdown utilisateur (topbar) ===== */
(function() {
    'use strict';

    window.toggleUserMenu = function() {
        var btn = document.querySelector('#user-menu .user-avatar-btn');
        var dd = document.getElementById('user-dropdown');
        if (!btn || !dd) return;
        var isOpen = !dd.hasAttribute('hidden');
        if (isOpen) {
            dd.setAttribute('hidden', '');
            btn.setAttribute('aria-expanded', 'false');
        } else {
            dd.removeAttribute('hidden');
            btn.setAttribute('aria-expanded', 'true');
        }
    };

    // Fermer le dropdown si clic à l'extérieur
    document.addEventListener('click', function(e) {
        var menu = document.getElementById('user-menu');
        var dd = document.getElementById('user-dropdown');
        if (!menu || !dd) return;
        if (!menu.contains(e.target) && !dd.hasAttribute('hidden')) {
            dd.setAttribute('hidden', '');
            var btn = menu.querySelector('.user-avatar-btn');
            if (btn) btn.setAttribute('aria-expanded', 'false');
        }
    });

    // Fermer avec Escape
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            var dd = document.getElementById('user-dropdown');
            if (dd && !dd.hasAttribute('hidden')) {
                dd.setAttribute('hidden', '');
                var btn = document.querySelector('#user-menu .user-avatar-btn');
                if (btn) btn.setAttribute('aria-expanded', 'false');
            }
        }
    });
})();

/* ========== Responsive Sidebar ========== */
(function() {
    'use strict';

    window.toggleSidebar = function() {
        var body = document.body;
        var sidebar = document.querySelector('.sidebar');
        var toggle = document.querySelector('.sidebar-toggle');
        if (!sidebar) return;
        var willOpen = !sidebar.classList.contains('open');
        sidebar.classList.toggle('open');
        body.classList.toggle('sidebar-open');
        if (toggle) toggle.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
    };

    window.closeSidebar = function() {
        var body = document.body;
        var sidebar = document.querySelector('.sidebar');
        var toggle = document.querySelector('.sidebar-toggle');
        if (!sidebar) return;
        sidebar.classList.remove('open');
        body.classList.remove('sidebar-open');
        if (toggle) toggle.setAttribute('aria-expanded', 'false');
    };

    // Fermer le sidebar quand un lien est cliqué (sur mobile/tablet)
    document.addEventListener('click', function(e) {
        var link = e.target.closest('.sidebar .ni');
        if (!link) return;
        if (window.innerWidth <= 1024) {
            // Petit délai pour permettre la navigation
            setTimeout(closeSidebar, 100);
        }
    });

    // Swipe gauche pour fermer (touch only)
    var startX = null;
    var startY = null;
    document.addEventListener('touchstart', function(e) {
        if (!document.body.classList.contains('sidebar-open')) return;
        startX = e.touches[0].clientX;
        startY = e.touches[0].clientY;
    }, {passive: true});

    document.addEventListener('touchmove', function(e) {
        if (startX === null) return;
        var dx = e.touches[0].clientX - startX;
        var dy = Math.abs(e.touches[0].clientY - startY);
        // Swipe gauche significatif (>50px) et plus horizontal que vertical
        if (dx < -50 && dy < 50) {
            closeSidebar();
            startX = null;
        }
    }, {passive: true});

    document.addEventListener('touchend', function() {
        startX = null;
        startY = null;
    }, {passive: true});

    // Escape pour fermer
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && document.body.classList.contains('sidebar-open')) {
            closeSidebar();
        }
    });

    // Fermer si on redimensionne au-delà de 1024px (passage desktop)
    var resizeTimeout;
    window.addEventListener('resize', function() {
        clearTimeout(resizeTimeout);
        resizeTimeout = setTimeout(function() {
            if (window.innerWidth > 1024) {
                closeSidebar();
            }
        }, 150);
    });
})();
</script>

<!-- ====================================================================
     BOTTOM NAVIGATION (mobile/tablet only - hidden on desktop via CSS)
==================================================================== -->
<?php
// Détecter quelle section est active pour highlighter le bon item
$_currentUri = $currentUri ?? ($_SERVER['REQUEST_URI'] ?? '/');
$_isActive = function(string ...$paths) use ($_currentUri): string {
    foreach ($paths as $p) {
        if (str_starts_with($_currentUri, $p)) return 'active';
    }
    return '';
};
?>
<nav class="bottom-nav" id="bottom-nav" aria-label="Navigation rapide">
    <a href="/dashboard" class="bottom-nav-item <?= $_isActive('/dashboard', '/accueil') ?>">
        <span class="bn-icon">🏠</span>
        <span class="bn-label">Accueil</span>
    </a>
    <a href="/clients" class="bottom-nav-item <?= $_isActive('/clients') ?>">
        <span class="bn-icon">👥</span>
        <span class="bn-label">Clients</span>
    </a>
    <a href="/missions" class="bottom-nav-item <?= $_isActive('/missions', '/dossiers') ?>">
        <span class="bn-icon">📋</span>
        <span class="bn-label">Missions</span>
    </a>
    <a href="/facturation" class="bottom-nav-item <?= $_isActive('/facturation') ?>">
        <span class="bn-icon">💰</span>
        <span class="bn-label">Factures</span>
    </a>
    <a href="/profile" class="bottom-nav-item <?= $_isActive('/profile') ?>">
        <span class="bn-icon">👤</span>
        <span class="bn-label">Profil</span>
        <?php if (!empty($user['two_factor_enabled'])): ?>
        <?php else: ?>
        <span class="bn-badge" title="2FA non activée" style="background:#e0a82e;">!</span>
        <?php endif; ?>
    </a>
</nav>

<!-- ====================================================================
     FLOATING ACTION BUTTON (FAB) - selon la page courante
==================================================================== -->
<?php
// $_fabConfig peut être :
//   ['url' => '...', 'label' => '...']        → simple lien
//   ['modal' => 'm-xxx', 'label' => '...']    → ouvre une modale existante
$_fabConfig = null;
if (str_starts_with($_currentUri, '/clients') && !str_contains($_currentUri, '/show')) {
    $_fabConfig = ['url' => '/clients/form', 'label' => 'Ajouter un client'];
} elseif (str_starts_with($_currentUri, '/missions') && !str_contains($_currentUri, '/show')) {
    $_fabConfig = ['modal' => 'm-mission', 'label' => 'Nouvelle mission'];
} elseif (str_starts_with($_currentUri, '/facturation/factures')) {
    $_fabConfig = ['modal' => 'm-facture', 'label' => 'Nouvelle facture'];
} elseif (str_starts_with($_currentUri, '/facturation/devis')) {
    $_fabConfig = ['modal' => 'm-devis', 'label' => 'Nouveau devis'];
} elseif (str_starts_with($_currentUri, '/facturation/paiements')) {
    $_fabConfig = ['modal' => 'm-paiement', 'label' => 'Nouveau paiement'];
} elseif (str_starts_with($_currentUri, '/facturation') && !str_contains($_currentUri, '/show')) {
    $_fabConfig = ['url' => '/facturation/factures', 'label' => 'Voir les factures'];
} elseif (str_starts_with($_currentUri, '/dossiers') && !str_contains($_currentUri, '/show') && !str_contains($_currentUri, '/edit')) {
    $_fabConfig = ['modal' => 'm-dossier', 'label' => 'Nouveau dossier'];
} elseif (str_starts_with($_currentUri, '/taches') && !str_contains($_currentUri, '/show')) {
    $_fabConfig = ['modal' => 'm-tache', 'label' => 'Nouvelle tâche'];
}
?>
<?php if ($_fabConfig): ?>
    <?php if (isset($_fabConfig['url'])): ?>
        <a href="<?= e($_fabConfig['url']) ?>" class="fab" title="<?= e($_fabConfig['label']) ?>" aria-label="<?= e($_fabConfig['label']) ?>">+</a>
    <?php else: ?>
        <button type="button" class="fab" data-modal="<?= e($_fabConfig['modal']) ?>" title="<?= e($_fabConfig['label']) ?>" aria-label="<?= e($_fabConfig['label']) ?>">+</button>
    <?php endif; ?>
<?php endif; ?>

<!-- Responsive JS : auto-data-label, pull-to-refresh -->
<script src="/js/responsive.js?v=<?= time() ?>"></script>

<!-- Notifications dropdown + polling -->
<script>
(function() {
    'use strict';

    var POLL_INTERVAL = 60000; // 60 secondes
    var pollTimer = null;
    var panelOpen = false;

    function $(sel) { return document.querySelector(sel); }
    function $$(sel) { return document.querySelectorAll(sel); }

    /**
     * Toggle le panneau de notifications.
     */
    window.toggleNotifPanel = function(e) {
        if (e) e.stopPropagation();
        var panel = $('#notif-panel');
        if (!panel) return;
        if (panelOpen) {
            closeNotifPanel();
        } else {
            openNotifPanel();
        }
    };

    function openNotifPanel() {
        var panel = $('#notif-panel');
        var btn = $('#notif-bell-btn');
        if (!panel) return;
        panel.style.display = 'block';
        if (btn) btn.setAttribute('aria-expanded', 'true');
        panelOpen = true;
        loadNotifications();
    }

    window.closeNotifPanel = function() {
        var panel = $('#notif-panel');
        var btn = $('#notif-bell-btn');
        if (!panel) return;
        panel.style.display = 'none';
        if (btn) btn.setAttribute('aria-expanded', 'false');
        panelOpen = false;
    };

    /**
     * Charger les notifications via AJAX.
     */
    function loadNotifications() {
        var body = $('#notif-panel-body');
        if (!body) return;

        fetch('/notifications/latest', {
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function(r) { return r.ok ? r.json() : Promise.reject(r.status); })
        .then(function(data) {
            renderNotifications(data.notifications || []);
            updateBadge(data.unread_count || 0);
        })
        .catch(function(err) {
            body.innerHTML = '<div class="notif-empty"><span class="icon">⚠️</span>Impossible de charger les notifications</div>';
            console.error('Notif load error:', err);
        });
    }

    /**
     * Rendre la liste de notifs dans le panneau.
     */
    function renderNotifications(notifs) {
        var body = $('#notif-panel-body');
        if (!body) return;

        if (notifs.length === 0) {
            body.innerHTML = '<div class="notif-empty"><span class="icon">🔔</span>Aucune notification</div>';
            return;
        }

        var html = '';
        notifs.forEach(function(n) {
            var typeIcon = {
                'info':    'ℹ',
                'success': '✓',
                'warning': '⚠',
                'danger':  '!',
                'error':   '!'
            }[n.type] || 'ℹ';

            var typeClass = (n.type === 'error') ? 'danger' : (n.type || 'info');
            var unreadClass = (n.is_read == 0) ? 'unread' : '';
            var link = n.link || '#';

            html += '<a href="' + escapeAttr(link) + '" class="notif-item ' + unreadClass + '" data-id="' + n.id + '" onclick="markNotifRead(' + n.id + ', event)">';
            html += '<div class="notif-icon ' + typeClass + '">' + typeIcon + '</div>';
            html += '<div class="notif-content">';
            html += '<div class="notif-title">' + escapeHtml(n.title || '') + '</div>';
            if (n.message) {
                html += '<div class="notif-message">' + escapeHtml(n.message) + '</div>';
            }
            html += '<div class="notif-time">' + escapeHtml(n.ago || '') + '</div>';
            html += '</div>';
            html += '</a>';
        });

        body.innerHTML = html;
    }

    /**
     * Mettre à jour le badge (cloche).
     */
    function updateBadge(count) {
        var badge = $('#notif-count');
        if (!badge) return;
        if (count > 0) {
            badge.textContent = count > 99 ? '99+' : count;
            badge.style.display = 'inline-block';
        } else {
            badge.style.display = 'none';
        }
    }

    /**
     * Marquer une notif comme lue (au clic).
     */
    window.markNotifRead = function(id, e) {
        // Le lien est suivi normalement, on fait juste l'AJAX en parallèle
        var formData = new FormData();
        formData.append('id', id);

        fetch('/notifications/read', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: formData
        }).catch(function() {}); // silent
    };

    /**
     * Marquer toutes comme lues.
     */
    window.markAllNotifsRead = function() {
        fetch('/notifications/read-all', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function(r) { return r.ok ? r.json() : Promise.reject(r.status); })
        .then(function() {
            loadNotifications();
        })
        .catch(function(err) { console.error('Mark all error:', err); });
    };

    /**
     * Polling : refresh count toutes les X secondes.
     */
    function startPolling() {
        if (pollTimer) clearInterval(pollTimer);
        pollTimer = setInterval(function() {
            // Ne pas polluer si page invisible
            if (document.hidden) return;
            fetch('/notifications/count', {
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(function(r) { return r.ok ? r.json() : Promise.reject(r.status); })
            .then(function(data) { updateBadge(data.count || 0); })
            .catch(function() {}); // silent
        }, POLL_INTERVAL);
    }

    /**
     * Fermer le panel quand on clique en dehors.
     */
    document.addEventListener('click', function(e) {
        if (!panelOpen) return;
        var panel = $('#notif-panel');
        var btn = $('#notif-bell-btn');
        if (panel && !panel.contains(e.target) && btn && !btn.contains(e.target)) {
            closeNotifPanel();
        }
    });

    /**
     * Escape pour éviter XSS.
     */
    function escapeHtml(s) {
        var div = document.createElement('div');
        div.textContent = s == null ? '' : String(s);
        return div.innerHTML;
    }
    function escapeAttr(s) {
        return escapeHtml(s).replace(/"/g, '&quot;');
    }

    // Initialiser au DOMContentLoaded
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', startPolling);
    } else {
        startPolling();
    }
})();
</script>

<?= $scripts ?? '' ?>
</body>
</html>
