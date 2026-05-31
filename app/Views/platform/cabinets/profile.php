<?php
/**
 * Platform — Profil cabinet (super admin) — V3 Pro
 *
 * Variables :
 *  $cabinet, $cabinetAdmin, $plan, $allPlans
 *  $tab, $kpis, $sparkline, $topUsers, $topClients, $recentDocs
 *  $healthData, $activityLogs, $activityFilter, $allUsers, $notifications, $quotas
 */

$tab = $tab ?? 'profile';

$tabsMeta = [
    'profile'       => ['icon' => '🏢', 'label' => 'Identité'],
    'abonnement'    => ['icon' => '💳', 'label' => 'Abonnement'],
    'activite'      => ['icon' => '📋', 'label' => 'Activité'],
    'sante'         => ['icon' => '🩺', 'label' => 'Santé'],
    'quotas'        => ['icon' => '📊', 'label' => 'Quotas'],
    'modules'       => ['icon' => '📦', 'label' => 'Modules'],
    'notifications' => ['icon' => '🔔', 'label' => 'Notifications'],
];

$statusColors = [
    'active'    => ['bg' => '#e6f6ef', 'fg' => '#15663f', 'label' => 'Actif'],
    'trial'     => ['bg' => '#fdf3dd', 'fg' => '#c98a1e', 'label' => 'Essai'],
    'suspended' => ['bg' => '#fce9e7', 'fg' => '#c0392b', 'label' => 'Suspendu'],
    'expired'   => ['bg' => '#fce9e7', 'fg' => '#c0392b', 'label' => 'Expiré'],
    'pending'   => ['bg' => '#e6f1f9', 'fg' => '#155059', 'label' => 'En attente'],
];
$status = (string)($cabinet['status'] ?? 'active');
$sc = $statusColors[$status] ?? $statusColors['active'];

// Helper pour formatter taille
$formatSize = function($bytes) {
    if ($bytes < 1024) return $bytes . ' o';
    if ($bytes < 1048576) return round($bytes / 1024, 1) . ' Ko';
    if ($bytes < 1073741824) return round($bytes / 1048576, 1) . ' Mo';
    return round($bytes / 1073741824, 2) . ' Go';
};
?>

<style>
/* ════════════════════════════════════════════════════════════════
   CABINET PROFILE V3 — DESIGN SYSTEM PRO
═══════════════════════════════════════════════════════════════════ */

.cp3-wrap { max-width: 1400px; margin: 0 auto; }

/* === Breadcrumb === */
.cp3-crumb {
    display: flex; align-items: center; gap: 6px;
    font-size: .82rem; color: #9aa9ab;
    margin-bottom: 14px;
}
.cp3-crumb a { color: #7e9094; text-decoration: none; transition: color .15s; }
.cp3-crumb a:hover { color: #155059; }
.cp3-crumb .sep { color: #b6c4c4; }

/* === Hero card avec gradient === */
.cp3-hero {
    background: linear-gradient(135deg, #0b2b2f 0%, #155059 50%, #155059 100%);
    border-radius:14px;
    padding: 26px 30px;
    margin-bottom: 18px;
    color: #fff;
    position: relative;
    overflow: hidden;
    box-shadow: 0 6px 20px rgba(15,28,79,.18);
}
.cp3-hero::before {
    content: '';
    position: absolute;
    top: -100px; right: -100px;
    width: 300px; height: 300px;
    background: radial-gradient(circle, rgba(212,175,55,.18) 0%, transparent 70%);
    border-radius: 50%;
    pointer-events: none;
}
.cp3-hero-row { display: flex; justify-content: space-between; align-items: flex-start; gap: 18px; flex-wrap: wrap; position: relative; z-index: 1; }
.cp3-hero-left { flex: 1; min-width: 260px; }
.cp3-hero-avatar {
    display: inline-flex; align-items: center; justify-content: center;
    width: 56px; height: 56px;
    background: rgba(255,255,255,.12);
    border: 2px solid rgba(212,175,55,.4);
    border-radius: 14px;
    font-size: 1.7rem;
    margin-bottom: 10px;
    backdrop-filter: blur(10px);
}
.cp3-hero h1 { margin: 0 0 4px; font-size: 1.8rem; font-weight: 700; line-height: 1.1; }
.cp3-hero .slug-row { display: flex; align-items: center; gap: 6px; font-family: monospace; opacity: .85; font-size: .82rem; margin-bottom: 14px; }
.cp3-hero .copy-btn {
    background: rgba(255,255,255,.1); border: 0; color: rgba(255,255,255,.85);
    padding: 2px 7px; border-radius:6px; cursor: pointer; font-size: .68rem;
    transition: all .15s;
}
.cp3-hero .copy-btn:hover { background: rgba(212,175,55,.3); color: #fff; }

.cp3-hero-meta { display: flex; flex-wrap: wrap; gap: 8px; }
.cp3-hero-meta .pill {
    display: inline-flex; align-items: center; gap: 4px;
    padding: 4px 11px; border-radius: 14px;
    font-size: .76rem; font-weight: 600;
    background: rgba(255,255,255,.13);
    backdrop-filter: blur(8px);
    border: 1px solid rgba(255,255,255,.1);
}
.cp3-hero-meta .pill.gold { background: rgba(212,175,55,.25); border-color: rgba(212,175,55,.4); }

.cp3-hero-right { display: flex; flex-direction: column; gap: 8px; align-items: flex-end; }
.cp3-hero-right .btn-h {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 9px 16px; border-radius:10px;
    font-size: .85rem; font-weight: 600;
    text-decoration: none; cursor: pointer; border: 0;
    transition: all .15s;
    white-space: nowrap;
}
.cp3-hero-right .btn-h.primary { background: #e0a82e; color: #fff; box-shadow: 0 2px 8px rgba(212,175,55,.4); }
.cp3-hero-right .btn-h.primary:hover { background: #c98a1e; transform: translateY(-1px); box-shadow: 0 4px 12px rgba(212,175,55,.5); }
.cp3-hero-right .btn-h.ghost { background: rgba(255,255,255,.1); color: #fff; backdrop-filter: blur(8px); border: 1px solid rgba(255,255,255,.15); }
.cp3-hero-right .btn-h.ghost:hover { background: rgba(255,255,255,.18); }
.cp3-hero-right .actions-row { display: flex; gap: 6px; }

/* === Tabs === */
.cp3-tabs {
    display: flex; gap: 0;
    background: #fff;
    border-radius: 10px;
    padding: 4px;
    margin-bottom: 18px;
    box-shadow: 0 2px 6px rgba(0,0,0,.05);
    overflow-x: auto;
    flex-wrap: nowrap;
}
.cp3-tab {
    flex: 1; min-width: max-content;
    padding: 10px 14px;
    color: #7e9094; text-decoration: none;
    font-size: .85rem; font-weight: 600;
    border-radius:10px;
    text-align: center;
    transition: all .15s;
    white-space: nowrap;
}
.cp3-tab:hover { color: #155059; background: #f4f7f7; }
.cp3-tab.active {
    background: linear-gradient(135deg, #155059 0%, #155059 100%);
    color: #fff;
    box-shadow: 0 2px 6px rgba(21,80,89,.25);
}

/* === KPIs cards (top de chaque onglet) === */
.cp3-kpis {
    display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 12px; margin-bottom: 18px;
}
.cp3-kpi {
    background: #fff;
    border-radius:14px;
    padding: 14px 16px;
    box-shadow: 0 2px 6px rgba(0,0,0,.05);
    border-left: 4px solid var(--c, #155059);
    position: relative;
    transition: all .15s;
}
.cp3-kpi:hover { transform: translateY(-2px); box-shadow: 0 4px 14px rgba(0,0,0,.08); }
.cp3-kpi .kpi-icn { position: absolute; top: 12px; right: 14px; font-size: 1.2rem; opacity: .25; }
.cp3-kpi .kpi-lbl { font-size: .72rem; color: #7e9094; text-transform: uppercase; font-weight: 700; letter-spacing: .04em; }
.cp3-kpi .kpi-val { font-size: 1.6rem; font-weight: 700; color: #0b2b2f; line-height: 1.1; margin-top: 2px; }
.cp3-kpi .kpi-sub { font-size: .72rem; color: #9aa9ab; margin-top: 3px; }

/* === Generic cards === */
.cp3-grid-2 { display: grid; grid-template-columns: 2fr 1fr; gap: 14px; margin-bottom: 14px; }
.cp3-grid-1 { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 14px; }
.cp3-grid-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 14px; margin-bottom: 14px; }
@media (max-width: 1100px) { .cp3-grid-2, .cp3-grid-1, .cp3-grid-3 { grid-template-columns: 1fr; } }

.cp3-card {
    background: #fff;
    border-radius:14px;
    padding: 18px 22px;
    box-shadow: 0 2px 6px rgba(0,0,0,.05);
}
.cp3-card-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; flex-wrap: wrap; gap: 8px; }
.cp3-card h3 { margin: 0; color: #155059; font-size: 1rem; font-weight: 700; display: flex; align-items: center; gap: 6px; }
.cp3-card h3 .sub { font-size: .75rem; color: #9aa9ab; font-weight: 500; margin-left: 4px; }
.cp3-card .more {
    font-size: .78rem; color: #155059; text-decoration: none; font-weight: 600;
    padding: 4px 10px; border-radius: 6px; transition: all .15s;
}
.cp3-card .more:hover { background: #eaf0f0; }

/* === Info rows === */
.cp3-row {
    display: flex; justify-content: space-between;
    padding: 9px 0; border-bottom: 1px solid #eaf0f0;
    font-size: .88rem; gap: 10px; align-items: center;
}
.cp3-row:last-child { border-bottom: 0; }
.cp3-row .lbl { color: #7e9094; flex-shrink: 0; }
.cp3-row .val { color: #0b2b2f; font-weight: 600; text-align: right; word-break: break-word; display: flex; align-items: center; gap: 6px; justify-content: flex-end; }
.cp3-row code { background: #eaf0f0; padding: 2px 7px; border-radius:6px; font-size: .82rem; color: #155059; font-family: 'SF Mono', monospace; }
.cp3-row .copy { background: transparent; border: 0; color: #b6c4c4; cursor: pointer; padding: 2px; transition: color .15s; font-size: .85rem; }
.cp3-row .copy:hover { color: #155059; }

/* === Pills === */
.cp3-pill {
    display: inline-block; padding: 3px 10px;
    border-radius:14px; font-size: .72rem;
    font-weight: 700; letter-spacing: .02em;
}

/* === User card === */
.cp3-user-row {
    display: flex; gap: 12px; padding: 10px 0;
    border-bottom: 1px solid #eaf0f0; align-items: center;
}
.cp3-user-row:last-child { border-bottom: 0; }
.cp3-avatar {
    flex-shrink: 0; width: 38px; height: 38px;
    border-radius: 50%;
    background: linear-gradient(135deg, #155059 0%, #155059 100%);
    color: #fff; display: flex; align-items: center; justify-content: center;
    font-weight: 700; font-size: .85rem;
}
.cp3-user-row .info { flex: 1; min-width: 0; }
.cp3-user-row .info .name { font-weight: 700; color: #0b2b2f; font-size: .9rem; }
.cp3-user-row .info .role { font-size: .76rem; color: #7e9094; }
.cp3-user-row .info .last { font-size: .72rem; color: #9aa9ab; margin-top: 2px; }
.cp3-user-row .stat-mini { font-size: .76rem; color: #1f9d6b; font-weight: 700; text-align: right; flex-shrink: 0; }

/* === Sparkline === */
.cp3-spark { height: 60px; display: flex; align-items: flex-end; gap: 1px; }
.cp3-spark .bar {
    flex: 1; background: linear-gradient(180deg, #155059 0%, #2d7fb8 100%);
    border-radius:6px 2px 0 0;
    min-height: 2px;
    transition: opacity .15s;
    position: relative;
}
.cp3-spark .bar:hover { opacity: .7; }
.cp3-spark .bar:hover::after {
    content: attr(data-tip);
    position: absolute; bottom: 100%; left: 50%; transform: translateX(-50%);
    background: #155059; color: #fff;
    padding: 2px 7px; border-radius:6px;
    font-size: .68rem; white-space: nowrap;
    margin-bottom: 4px; z-index: 5;
}

/* === Quota cards (utilisé partout) === */
.cp3-quotas-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 12px; }
.cp3-quota {
    background: #f4f7f7;
    border-radius: 10px; padding: 14px;
    border: 1px solid #dde6e6;
    transition: all .15s;
}
.cp3-quota:hover { border-color: #b6c4c4; box-shadow: 0 2px 6px rgba(0,0,0,.04); }
.cp3-quota .qlbl { font-size: .72rem; color: #7e9094; font-weight: 700; text-transform: uppercase; letter-spacing: .03em; }
.cp3-quota .qval { font-size: 1.05rem; font-weight: 700; color: #0b2b2f; margin-top: 4px; }
.cp3-quota .qbar { height: 6px; background: #dde6e6; border-radius:6px; margin-top: 8px; overflow: hidden; }
.cp3-quota .qbar .fill { height: 100%; transition: width .5s; }
.cp3-quota.ok .fill { background: linear-gradient(90deg, #1f9d6b 0%, #1f9d6b 100%); }
.cp3-quota.warn .fill { background: linear-gradient(90deg, #e0a82e 0%, #f2c14e 100%); }
.cp3-quota.crit .fill { background: linear-gradient(90deg, #e0564a 0%, #e0564a 100%); }
.cp3-quota .qpct { font-size: .72rem; color: #9aa9ab; margin-top: 5px; text-align: right; }

/* === Health score === */
.cp3-health-main { display: flex; align-items: center; gap: 22px; padding: 8px 0; }
.cp3-health-circle {
    width: 120px; height: 120px; border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    flex-direction: column; flex-shrink: 0;
    color: #fff; font-weight: 700;
    box-shadow: 0 6px 16px rgba(0,0,0,.1);
    position: relative;
}
.cp3-health-circle.good { background: linear-gradient(135deg, #1f9d6b 0%, #1f9d6b 100%); }
.cp3-health-circle.warning { background: linear-gradient(135deg, #e0a82e 0%, #f2c14e 100%); }
.cp3-health-circle.bad { background: linear-gradient(135deg, #e0564a 0%, #e0564a 100%); }
.cp3-health-circle .num { font-size: 2.4rem; line-height: 1; }
.cp3-health-circle .lbl { font-size: .68rem; opacity: .9; margin-top: 3px; text-transform: uppercase; letter-spacing: .05em; }

.cp3-subscores { display: grid; gap: 10px; flex: 1; }
.cp3-subscore {
    display: grid; grid-template-columns: 30px 1fr auto;
    gap: 10px; align-items: center;
    padding: 8px 12px; background: #f4f7f7;
    border-radius:10px;
}
.cp3-subscore .icn { font-size: 1.1rem; }
.cp3-subscore .meta { display: flex; flex-direction: column; gap: 4px; min-width: 0; }
.cp3-subscore .meta-top { display: flex; justify-content: space-between; gap: 8px; align-items: center; }
.cp3-subscore .meta-top .lbl { font-weight: 700; color: #155059; font-size: .85rem; }
.cp3-subscore .meta-top .pct { font-size: .8rem; color: #7e9094; }
.cp3-subscore .bar { height: 5px; background: #dde6e6; border-radius:6px; overflow: hidden; }
.cp3-subscore .bar .fill { height: 100%; transition: width .5s; border-radius:6px; }
.cp3-subscore.good .fill { background: #1f9d6b; }
.cp3-subscore.warning .fill { background: #e0a82e; }
.cp3-subscore.bad .fill { background: #e0564a; }
.cp3-subscore .weight { font-size: .68rem; color: #9aa9ab; font-weight: 600; }

.cp3-issues-list { margin-top: 14px; }
.cp3-issue {
    display: flex; align-items: center; gap: 10px;
    padding: 10px 14px; border-radius:10px;
    margin-bottom: 6px; font-size: .85rem;
}
.cp3-issue.critical { background: #fce9e7; color: #c0392b; }
.cp3-issue.warning  { background: #fdf3dd; color: #c98a1e; }
.cp3-issue.info     { background: #e6f1f9; color: #155059; }

/* === Timeline === */
.cp3-timeline-row {
    display: flex; gap: 12px; padding: 12px 0;
    border-bottom: 1px solid #eaf0f0; align-items: flex-start; font-size: .88rem;
}
.cp3-timeline-row:last-child { border-bottom: 0; }
.cp3-timeline-row .icn {
    flex-shrink: 0; width: 36px; height: 36px;
    border-radius: 50%; background: #eaf0f0;
    display: flex; align-items: center; justify-content: center;
    font-size: 1rem;
}
.cp3-timeline-row .meta { flex: 1; min-width: 0; }
.cp3-timeline-row .top { display: flex; justify-content: space-between; gap: 10px; flex-wrap: wrap; align-items: center; }
.cp3-timeline-row .lbl { font-weight: 700; color: #155059; font-size: .9rem; }
.cp3-timeline-row .when { font-size: .75rem; color: #9aa9ab; white-space: nowrap; }
.cp3-timeline-row .desc { font-size: .8rem; color: #7e9094; margin-top: 4px; line-height: 1.5; }
.cp3-timeline-row .desc code { background: #eaf0f0; padding: 1px 6px; border-radius:6px; font-size: .76rem; color: #155059; }
.cp3-timeline-row.login .icn { background: #e6f1f9; }
.cp3-timeline-row.create .icn { background: #e6f6ef; }
.cp3-timeline-row.update .icn { background: #fdf3dd; }
.cp3-timeline-row.delete .icn { background: #fce9e7; }

/* === Filters bar === */
.cp3-filters {
    background: #fff; border-radius: 10px;
    padding: 14px 18px; margin-bottom: 14px;
    display: flex; gap: 10px; flex-wrap: wrap; align-items: end;
    box-shadow: 0 2px 6px rgba(0,0,0,.05);
}
.cp3-filters .fg { flex: 1; min-width: 150px; margin: 0; }
.cp3-filters label { font-size: .72rem; color: #7e9094; font-weight: 700; display: block; margin-bottom: 4px; text-transform: uppercase; letter-spacing: .03em; }
.cp3-filters select, .cp3-filters input { width: 100%; padding: 7px 11px; border: 1px solid #b6c4c4; border-radius: 6px; font-size: .85rem; background: #fff; transition: border-color .15s; }
.cp3-filters select:focus, .cp3-filters input:focus { outline: none; border-color: #155059; }

/* === Empty states === */
.cp3-empty { padding: 40px 20px; text-align: center; color: #9aa9ab; }
.cp3-empty .icn { font-size: 3rem; opacity: .4; margin-bottom: 8px; }
.cp3-empty .ttl { font-weight: 700; color: #7e9094; margin-bottom: 4px; font-size: .92rem; }
.cp3-empty .sub { font-size: .8rem; }

/* === Action buttons in cards === */
.cp3-btns { display: flex; gap: 6px; flex-wrap: wrap; }
.cp3-btn {
    padding: 7px 13px; border: 1px solid #b6c4c4; background: #fff; color: #155059;
    border-radius: 6px; font-size: .82rem; font-weight: 600; cursor: pointer;
    text-decoration: none; transition: all .12s;
    display: inline-flex; align-items: center; gap: 5px;
}
.cp3-btn:hover { background: #155059; color: #fff; border-color: #155059; }
.cp3-btn.gold { color: #c98a1e; border-color: #f2c14e; background: #fdf3dd; }
.cp3-btn.gold:hover { background: #e0a82e; color: #fff; border-color: #e0a82e; }
.cp3-btn.danger { color: #e0564a; border-color: #f0a59d; }
.cp3-btn.danger:hover { background: #e0564a; color: #fff; }

/* === Form blocks === */
.cp3-form-block { padding: 12px 0; }
.cp3-form-block + .cp3-form-block { border-top: 1px solid #eaf0f0; }
.cp3-form-block .lbl { font-size: .8rem; color: #5a6b6e; font-weight: 600; display: block; margin-bottom: 6px; }
.cp3-form-block .row { display: flex; gap: 8px; }
.cp3-form-block input, .cp3-form-block select { flex: 1; padding: 8px 11px; border: 1px solid #b6c4c4; border-radius: 6px; font-size: .85rem; }

/* === Document row (recent docs) === */
.cp3-doc-row {
    display: flex; gap: 10px; padding: 10px 0;
    border-bottom: 1px solid #eaf0f0; align-items: center;
}
.cp3-doc-row:last-child { border-bottom: 0; }
.cp3-doc-row .doc-icn {
    flex-shrink: 0; width: 38px; height: 38px;
    border-radius:10px; background: #eaf0f0;
    display: flex; align-items: center; justify-content: center;
    font-size: 1rem;
}
.cp3-doc-row .info { flex: 1; min-width: 0; }
.cp3-doc-row .info .name { font-weight: 600; color: #0b2b2f; font-size: .85rem; word-break: break-word; }
.cp3-doc-row .info .meta { font-size: .72rem; color: #9aa9ab; margin-top: 2px; }
.cp3-doc-row .size { font-size: .76rem; color: #7e9094; font-weight: 600; flex-shrink: 0; }
</style>

<div class="cp3-wrap">

<!-- Breadcrumb -->
<div class="cp3-crumb">
    <a href="/platform">🏠 Plateforme</a>
    <span class="sep">›</span>
    <a href="/platform/cabinets">Cabinets</a>
    <span class="sep">›</span>
    <span><?= e((string)$cabinet['name']) ?></span>
    <span class="sep">›</span>
    <span style="color:#155059;font-weight:600;"><?= e($tabsMeta[$tab]['label'] ?? 'Identité') ?></span>
</div>

<!-- HERO -->
<div class="cp3-hero">
    <div class="cp3-hero-row">
        <div class="cp3-hero-left">
            <div class="cp3-hero-avatar">🏢</div>
            <h1><?= e((string)$cabinet['name']) ?></h1>
            <div class="slug-row">
                <code><?= e((string)$cabinet['slug']) ?>.app.wibida.com</code>
                <button class="copy-btn" onclick="navigator.clipboard.writeText('<?= e((string)$cabinet['slug']) ?>.app.wibida.com');this.textContent='✓ Copié';setTimeout(()=>this.textContent='📋 Copier',1500);">📋 Copier</button>
            </div>
            <div class="cp3-hero-meta">
                <span class="cp3-pill" style="background:<?= e($sc['bg']) ?>;color:<?= e($sc['fg']) ?>;"><?= e($sc['label']) ?></span>
                <?php if ($plan): ?>
                <span class="pill gold">💳 <?= e((string)$plan['name']) ?></span>
                <?php endif; ?>
                <span class="pill">👥 <?= (int)$cabinet['user_count'] ?> utilisateur(s)</span>
                <span class="pill">🏢 <?= (int)$cabinet['client_count'] ?> client(s)</span>
                <?php if (!empty($cabinet['email'])): ?>
                <span class="pill">📧 <?= e((string)$cabinet['email']) ?></span>
                <?php endif; ?>
                <span class="pill">📅 Créé le <?= e(formatDate($cabinet['created_at'])) ?></span>
            </div>
        </div>
        <div class="cp3-hero-right">
            <a href="/platform/cabinets/access?id=<?= (int)$cabinet['id'] ?>" class="btn-h primary">🚀 Accéder au cabinet</a>
            <div class="actions-row">
                <a href="https://<?= e((string)$cabinet['slug']) ?>.app.wibida.com" target="_blank" class="btn-h ghost">↗ Site</a>
                <?php if ((string)$cabinet['status'] === 'active'): ?>
                <form method="POST" action="/platform/cabinets/suspend" onsubmit="return confirm('Suspendre ce cabinet ?');" style="display:inline;">
                    <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                    <input type="hidden" name="id" value="<?= (int)$cabinet['id'] ?>">
                    <button type="submit" class="btn-h ghost">⏸️ Suspendre</button>
                </form>
                <?php else: ?>
                <form method="POST" action="/platform/cabinets/activate" style="display:inline;">
                    <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                    <input type="hidden" name="id" value="<?= (int)$cabinet['id'] ?>">
                    <button type="submit" class="btn-h ghost">▶️ Activer</button>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- TABS -->
<div class="cp3-tabs">
    <?php foreach ($tabsMeta as $tk => $tm): ?>
    <a href="/platform/cabinets/<?= e($tk) ?>?id=<?= (int)$cabinet['id'] ?>"
       class="cp3-tab <?= $tab === $tk ? 'active' : '' ?>">
        <?= e($tm['icon']) ?> <?= e($tm['label']) ?>
    </a>
    <?php endforeach; ?>
</div>

<!-- KPIs -->
<?php if (!empty($kpis)): ?>
<div class="cp3-kpis">
    <?php foreach ($kpis as $k): ?>
    <div class="cp3-kpi" style="--c:<?= e((string)($k['color'] ?? '#155059')) ?>;">
        <span class="kpi-icn"><?= e((string)($k['icon'] ?? '')) ?></span>
        <div class="kpi-lbl"><?= e((string)$k['label']) ?></div>
        <div class="kpi-val"><?= e((string)$k['value']) ?></div>
        <?php if (!empty($k['sub'])): ?>
        <div class="kpi-sub"><?= e((string)$k['sub']) ?></div>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php
// Dispatcher de l'onglet
$partialFile = APP_PATH . '/Views/platform/cabinets/_tab_' . preg_replace('/[^a-z]/', '', $tab) . '.php';
if (is_file($partialFile)) include $partialFile;
?>

</div>
