<?php
/**
 * Onglet Modules & Sous-modules — version Lot 2.
 *
 * Variables : $cabinet, $stats, $activeTab, $effective, $overrides, $planFeatures, $catalog
 *
 * Apports Lot 2 :
 *  - Barre d'outils (recherche + filtres + bulk + bascule vue)
 *  - Vues compacte / détaillée (préférence persistée localStorage)
 *  - Bulk actions sur sélection multiple
 *  - Toggles AJAX instantanés (pas de reload)
 *  - Comparateur Plan vs Effectif (panneau latéral)
 *  - Raccourcis clavier ('/', 'Esc', '?')
 */
$cabId = (int)$cabinet['id'];

$origin = function (string $key) use ($overrides, $planFeatures) {
    [$mod] = explode('.', $key);
    $hasOverride = array_key_exists($key, $overrides);
    $planHas     = !empty($planFeatures[$mod]);
    if ($hasOverride) {
        return $overrides[$key] ? 'override_on' : 'override_off';
    }
    return $planHas ? 'plan_on' : 'plan_off';
};

$badgeFor = function (string $orig) {
    return match ($orig) {
        'plan_on'      => ['Plan',           '#1f9d6b', '#e6f6ef'],
        'plan_off'     => ['Hors plan',      '#9aa9ab', '#eaf0f0'],
        'override_on'  => ['+ Override',     '#155059', '#e6f1f9'],
        'override_off' => ['– Override',     '#c98a1e', '#fdf3dd'],
        default        => ['—', '#7e9094', '#eaf0f0'],
    };
};

// Compteurs pour le bandeau
$totalMods       = count($catalog) > 0 ? array_sum(array_map('count', $catalog)) : 0;
$activeMods      = 0;
$overrideMods    = 0;
foreach ($catalog as $mods) {
    foreach ($mods as $slug => $m) {
        if (!empty($effective[$slug])) $activeMods++;
        if (array_key_exists($slug, $overrides)) $overrideMods++;
    }
}
?>

<?php include __DIR__ . '/_header.php'; ?>

<style>
/* ============== Layout général Modules Lot 2 ============== */
.mod-toolbar {
    background: #fff;
    border-radius: 10px;
    padding: 12px 16px;
    box-shadow: 0 2px 6px rgba(0,0,0,.06);
    margin-bottom: 14px;
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    align-items: center;
}
.mod-search {
    position: relative;
    flex: 1 1 220px;
    min-width: 200px;
}
.mod-search input {
    width: 100%;
    padding: 8px 12px 8px 32px;
    border: 1px solid #b6c4c4;
    border-radius:10px;
    font-size: .88rem;
    background: #fff;
}
.mod-search::before {
    content: '🔍';
    position: absolute;
    left: 10px; top: 50%;
    transform: translateY(-50%);
    font-size: .85rem;
}
.mod-search input:focus { outline:0;border-color:#155059;box-shadow:0 0 0 3px rgba(21,80,89,.1); }
.mod-search .kbd {
    position: absolute;
    right: 8px; top: 50%;
    transform: translateY(-50%);
    padding: 1px 6px;
    background: #eaf0f0;
    color: #9aa9ab;
    border-radius:6px;
    font-size: .68rem;
    font-family: monospace;
    pointer-events: none;
}
.mod-filters {
    display: flex;
    gap: 4px;
    flex-wrap: wrap;
}
.filter-pill {
    padding: 6px 12px;
    background: #fff;
    color: #7e9094;
    border: 1px solid #b6c4c4;
    border-radius:14px;
    font-size: .78rem;
    font-weight: 600;
    cursor: pointer;
    transition: all .15s;
}
.filter-pill:hover { background: #eaf0f0; }
.filter-pill.active { background: #155059; color: #fff; border-color: #155059; }
.filter-pill .cnt {
    margin-left: 4px;
    background: rgba(255,255,255,.25);
    padding: 1px 6px;
    border-radius:10px;
    font-size: .68rem;
}
.filter-pill:not(.active) .cnt { background: #eaf0f0; color: #9aa9ab; }

.view-toggle {
    display: inline-flex;
    border: 1px solid #b6c4c4;
    border-radius:10px;
    overflow: hidden;
}
.view-toggle button {
    padding: 6px 11px;
    background: #fff;
    color: #7e9094;
    border: 0;
    font-size: .8rem;
    cursor: pointer;
    border-right: 1px solid #b6c4c4;
}
.view-toggle button:last-child { border-right: 0; }
.view-toggle button.active { background: #155059; color: #fff; }
.view-toggle button:hover:not(.active) { background: #eaf0f0; }

.btn-tool {
    padding: 7px 13px;
    background: #fff;
    color: #5a6b6e;
    border: 1px solid #b6c4c4;
    border-radius:10px;
    font-size: .82rem;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    transition: all .15s;
}
.btn-tool:hover { background: #eaf0f0; color: #155059; }
.btn-tool.danger { color: #e0564a; border-color: #f0a59d; }
.btn-tool.danger:hover { background: #fce9e7; }
.btn-tool.primary { background: #155059; color: #fff; border-color: #155059; }
.btn-tool.primary:hover { background: #155059; }

/* ============== Bandeau bulk actions (apparaît si sélection) ============== */
.bulk-bar {
    position: sticky;
    top: 8px;
    z-index: 50;
    background: linear-gradient(135deg, #155059 0%, #22808f 100%);
    color: #fff;
    border-radius: 10px;
    padding: 12px 18px;
    box-shadow: 0 6px 18px rgba(21,80,89,.25);
    margin-bottom: 12px;
    display: none;
    align-items: center;
    gap: 14px;
    flex-wrap: wrap;
    animation: slideDown .2s ease;
}
.bulk-bar.show { display: flex; }
@keyframes slideDown { from { opacity:0; transform: translateY(-8px); } to { opacity:1; transform: translateY(0); } }
.bulk-bar .count { font-weight: 700; font-size: .92rem; }
.bulk-bar .btn-bulk {
    padding: 7px 14px;
    background: rgba(255,255,255,.18);
    color: #fff;
    border: 1px solid rgba(255,255,255,.3);
    border-radius: 6px;
    font-size: .82rem;
    font-weight: 600;
    cursor: pointer;
}
.bulk-bar .btn-bulk:hover { background: rgba(255,255,255,.28); }
.bulk-bar .btn-bulk.warn { background: #f2c14e; color: #c98a1e; border-color: #f2c14e; }
.bulk-bar .btn-bulk.danger { background: #f0a59d; color: #b8392f; border-color: #f0a59d; }

/* ============== Cards modules (vue détaillée) ============== */
.mod-card {
    background: #fff;
    border-radius: 10px;
    padding: 14px 18px;
    box-shadow: 0 2px 6px rgba(0,0,0,.06);
    margin-bottom: 12px;
    transition: opacity .15s;
}
.mod-card.dimmed { opacity: .35; }
.mod-card.searching-hidden { display: none; }
.mod-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 8px 10px;
    border-radius:10px;
}
.mod-row.parent { padding: 0; }
.mod-checkbox-wrap {
    flex-shrink: 0;
    margin-right: 10px;
}
.mod-checkbox-wrap input[type=checkbox] {
    width: 16px; height: 16px;
    accent-color: #155059;
    cursor: pointer;
}
.mod-label { flex:1; min-width:0; }
.mod-label strong { display:block; font-size:.92rem; color:#155059; font-weight:700; }
.mod-label small  { font-size:.74rem; color:#9aa9ab; }
.mod-actions { display:flex; align-items:center; gap:6px; flex-shrink:0; }
.mod-badge {
    display: inline-block;
    padding: 2px 8px;
    border-radius:14px;
    font-size: .66rem;
    font-weight: 700;
}
.tog-switch {
    position: relative;
    display: inline-block;
    width: 40px; height: 22px;
    flex-shrink: 0;
}
.tog-switch input { display: none; }
.tog-slider {
    position: absolute;
    inset: 0;
    background: #b6c4c4;
    border-radius:18px;
    cursor: pointer;
    transition: background .2s;
}
.tog-slider::before {
    content: '';
    position: absolute;
    top: 2px; left: 2px;
    width: 18px; height: 18px;
    background: #fff;
    border-radius: 50%;
    transition: transform .2s;
    box-shadow: 0 1px 3px rgba(0,0,0,.2);
}
.tog-switch input:checked + .tog-slider { background: #1f9d6b; }
.tog-switch input:checked + .tog-slider::before { transform: translateX(18px); }
.tog-switch.busy .tog-slider { opacity:.5; cursor:wait; }
.tog-switch.busy .tog-slider::before {
    background: #f2c14e;
    animation: pulse 1s infinite;
}
@keyframes pulse { 50% { opacity:.5; } }

.sub-list {
    padding: 4px 0 0 14px;
    border-left: 2px solid #dde6e6;
    margin-left: 14px;
    margin-top: 6px;
}
.sub-list .mod-row { padding: 6px 8px; }
.sub-list .mod-row:hover { background:#f4f7f7; }
.sub-list .tog-switch { width: 34px; height: 18px; }
.sub-list .tog-switch input:checked + .tog-slider::before { transform: translateX(15px); }
.sub-list .tog-switch .tog-slider::before { width: 14px; height: 14px; }

.btn-reset-mod {
    padding: 3px 8px;
    background: #fff;
    color: #7e9094;
    border: 1px solid #b6c4c4;
    border-radius:6px;
    font-size: .68rem;
    cursor: pointer;
}
.btn-reset-mod:hover { background:#eaf0f0; color:#155059; }
.cat-title {
    margin: 18px 0 8px;
    color:#5a6b6e;
    font-size:.78rem;
    font-weight:700;
    text-transform:uppercase;
    letter-spacing:.06em;
}
.cat-title:first-of-type { margin-top: 0; }
.is-premium {
    background: linear-gradient(90deg,#fdf3dd 0%,#f2c14e 100%);
    color:#c98a1e;
    padding:1px 6px;
    border-radius:10px;
    font-size:.6rem;
    font-weight:700;
    margin-left:5px;
    vertical-align:middle;
}

/* ============== Vue compacte (table dense) ============== */
.compact-view {
    background: #fff;
    border-radius: 10px;
    box-shadow: 0 2px 6px rgba(0,0,0,.06);
    overflow: hidden;
}
.compact-view table { width:100%; border-collapse: collapse; }
.compact-view thead {
    background: #f4f7f7;
    border-bottom: 1px solid #dde6e6;
}
.compact-view th {
    padding: 10px 14px;
    text-align: left;
    font-size: .76rem;
    color: #5a6b6e;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .04em;
}
.compact-view td {
    padding: 8px 14px;
    border-bottom: 1px solid #eaf0f0;
    font-size: .86rem;
    vertical-align: middle;
}
.compact-view tr:hover td { background: #f4f7f7; }
.compact-view tr.searching-hidden { display: none; }
.compact-view tr.cat-sep td {
    padding: 12px 14px 6px;
    background: #eaf0f0;
    color: #7e9094;
    font-size: .72rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .05em;
    border-bottom: 0;
}

/* ============== Comparateur (drawer latéral) ============== */
.compare-overlay {
    position: fixed;
    inset: 0;
    background: rgba(15,28,79,.45);
    z-index: 100;
    display: none;
    animation: fadeIn .15s ease;
}
.compare-overlay.show { display: block; }
@keyframes fadeIn { from { opacity:0; } to { opacity:1; } }

.compare-drawer {
    position: fixed;
    top: 0; right: 0;
    width: 540px;
    max-width: 95vw;
    height: 100vh;
    background: #fff;
    z-index: 101;
    box-shadow: -8px 0 32px rgba(0,0,0,.18);
    display: flex;
    flex-direction: column;
    transform: translateX(100%);
    transition: transform .25s cubic-bezier(.4,0,.2,1);
}
.compare-drawer.show { transform: translateX(0); }

.compare-head {
    background: linear-gradient(135deg, #155059 0%, #22808f 100%);
    color: #fff;
    padding: 16px 20px;
    flex-shrink: 0;
}
.compare-head h3 { margin:0 0 4px; font-size:1.1rem; font-weight:700; color:#fff; }
.compare-head .close-btn {
    position: absolute;
    top: 14px; right: 14px;
    background: rgba(255,255,255,.15);
    color: #fff;
    border: 0;
    width: 28px; height: 28px;
    border-radius: 50%;
    cursor: pointer;
    font-size: 1rem;
    line-height: 1;
}
.compare-head .close-btn:hover { background: rgba(255,255,255,.25); }
.compare-summary {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 8px;
    margin-top: 10px;
    font-size: .76rem;
}
.compare-summary div {
    background: rgba(255,255,255,.12);
    border-radius: 6px;
    padding: 8px 10px;
    text-align: center;
}
.compare-summary div strong {
    display: block;
    font-size: 1.2rem;
    font-weight: 700;
    color: #fff;
    margin-bottom: 2px;
}
.compare-body {
    flex: 1;
    overflow-y: auto;
    padding: 8px 0;
}
.compare-row {
    display: grid;
    grid-template-columns: 1fr 70px 70px 28px;
    gap: 6px;
    padding: 8px 18px;
    align-items: center;
    border-bottom: 1px solid #eaf0f0;
    font-size: .82rem;
}
.compare-row.is-sub { padding-left: 32px; font-size: .78rem; color: #7e9094; }
.compare-row .col-status {
    text-align: center;
    font-weight: 700;
}
.compare-row .col-status.on  { color: #1f9d6b; }
.compare-row .col-status.off { color: #b6c4c4; }
.compare-row .col-diff { text-align: center; font-size: 1.05rem; }
.compare-row.has-override { background: #fdf3dd; }
.compare-row .badge-cat {
    display: inline-block;
    padding: 1px 6px;
    background: #eaf0f0;
    color: #7e9094;
    border-radius:6px;
    font-size: .62rem;
    font-weight: 700;
    margin-right: 5px;
}

/* ============== Toast ============== */
.toast {
    position: fixed;
    top: 20px;
    right: 20px;
    z-index: 200;
    background: #1f9d6b;
    color: #fff;
    padding: 10px 16px;
    border-radius:10px;
    font-size: .88rem;
    font-weight: 600;
    box-shadow: 0 6px 18px rgba(0,0,0,.18);
    transform: translateX(120%);
    transition: transform .25s cubic-bezier(.4,0,.2,1);
}
.toast.show { transform: translateX(0); }
.toast.error { background: #e0564a; }

/* ============== Modal raccourcis ============== */
.shortcuts-modal {
    position: fixed;
    inset: 0;
    background: rgba(15,28,79,.45);
    z-index: 150;
    display: none;
    align-items: center;
    justify-content: center;
}
.shortcuts-modal.show { display: flex; }
.shortcuts-modal .card {
    background: #fff;
    border-radius:14px;
    padding: 24px 28px;
    max-width: 420px;
    width: 90%;
    box-shadow: 0 20px 60px rgba(0,0,0,.25);
}
.shortcuts-modal h3 { margin:0 0 14px;color:#155059;font-size:1.05rem; }
.shortcuts-modal .row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 6px 0;
    border-bottom: 1px solid #eaf0f0;
    font-size: .88rem;
}
.shortcuts-modal kbd {
    background: #155059;
    color: #fff;
    padding: 2px 8px;
    border-radius:6px;
    font-size: .76rem;
    font-family: monospace;
    box-shadow: 0 2px 0 #0b2b2f;
}
</style>

<div style="max-width:1400px;" id="modules-page" data-cabinet-id="<?= $cabId ?>">

<!-- Bandeau info cabinet/plan -->
<div style="background:#e6f1f9;border:1px solid #e6f1f9;border-radius:10px;padding:11px 16px;margin-bottom:14px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
    <div style="font-size:.85rem;color:#155059;">
        💡 Plan actuel : <strong><?= e(ucfirst((string)($cabinet['plan'] ?? 'starter'))) ?></strong> ·
        <strong><?= $activeMods ?></strong>/<?= $totalMods ?> modules actifs ·
        <?php if ($overrideMods > 0): ?>
            <strong style="color:#c98a1e;"><?= $overrideMods ?> override(s)</strong>
        <?php else: ?>
            <span style="color:#9aa9ab;">aucun override</span>
        <?php endif; ?>
    </div>
    <div style="display:flex;gap:6px;flex-wrap:wrap;">
        <button type="button" class="btn-tool" id="btn-compare">
            ⚖️ Comparer Plan vs Effectif
        </button>
        <button type="button" class="btn-tool" id="btn-shortcuts" title="Raccourcis clavier">
            ⌨️
        </button>
    </div>
</div>

<!-- Toolbar : recherche + filtres + vue -->
<div class="mod-toolbar">
    <div class="mod-search">
        <input type="text" id="mod-search-input" placeholder="Rechercher un module ou sous-module…" autocomplete="off">
        <span class="kbd">/</span>
    </div>

    <div class="mod-filters">
        <button class="filter-pill active" data-filter="all">Tous <span class="cnt" id="cnt-all">—</span></button>
        <button class="filter-pill" data-filter="active">Actifs <span class="cnt" id="cnt-active">—</span></button>
        <button class="filter-pill" data-filter="inactive">Inactifs <span class="cnt" id="cnt-inactive">—</span></button>
        <button class="filter-pill" data-filter="overrides">Overrides <span class="cnt" id="cnt-overrides">—</span></button>
        <button class="filter-pill" data-filter="premium">Premium <span class="cnt" id="cnt-premium">—</span></button>
    </div>

    <div class="view-toggle" id="view-toggle">
        <button data-view="detailed" class="active" title="Vue détaillée">📋 Détaillée</button>
        <button data-view="compact" title="Vue compacte">📑 Compacte</button>
    </div>

    <?php if (!empty($overrides)): ?>
    <form method="POST" action="/platform/cabinets/modules/reset-all" onsubmit="return confirm('Réinitialiser TOUS les overrides (<?= count($overrides) ?>) ? Le cabinet utilisera 100% les modules du plan.');" style="margin:0;">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
        <input type="hidden" name="cabinet_id" value="<?= $cabId ?>">
        <button type="submit" class="btn-tool danger">
            🔄 Reset tous (<?= count($overrides) ?>)
        </button>
    </form>
    <?php endif; ?>
</div>

<!-- Bandeau bulk actions (sticky, apparaît si sélection) -->
<div class="bulk-bar" id="bulk-bar">
    <span class="count"><span id="bulk-count">0</span> élément(s) sélectionné(s)</span>
    <button type="button" class="btn-bulk" data-bulk-action="enable">✅ Tout activer</button>
    <button type="button" class="btn-bulk warn" data-bulk-action="disable">❌ Tout désactiver</button>
    <button type="button" class="btn-bulk" data-bulk-action="reset">↺ Reset au plan</button>
    <button type="button" class="btn-bulk danger" id="bulk-clear">Vider la sélection</button>
</div>

<!-- ============== VUE DÉTAILLÉE (par défaut) ============== -->
<div id="view-detailed">
<?php foreach ($catalog as $category => $modules): ?>
<div class="cat-title cat-section" data-cat="<?= e($category) ?>"><?= e($category) ?></div>

<?php foreach ($modules as $modSlug => $mod):
    $modOrigin = $origin($modSlug);
    $modActive = !empty($effective[$modSlug]);
    [$bL, $bC, $bBg] = $badgeFor($modOrigin);
    $isPremium = !empty($mod['is_premium']);
?>
<div class="mod-card"
     data-key="<?= e($modSlug) ?>"
     data-search="<?= e(strtolower($mod['label'] . ' ' . ($mod['description'] ?? '') . ' ' . $modSlug)) ?>"
     data-active="<?= $modActive ? '1' : '0' ?>"
     data-override="<?= array_key_exists($modSlug, $overrides) ? '1' : '0' ?>"
     data-premium="<?= $isPremium ? '1' : '0' ?>"
     data-cat="<?= e($mod['category'] ?? '') ?>">
    <div class="mod-row parent">
        <div class="mod-checkbox-wrap">
            <input type="checkbox" class="mod-select" data-key="<?= e($modSlug) ?>">
        </div>
        <div class="mod-label">
            <strong>
                <?= e($mod['icon']) ?> <?= e($mod['label']) ?>
                <?php if ($isPremium): ?><span class="is-premium">PREMIUM</span><?php endif; ?>
            </strong>
            <small><?= e($mod['description'] ?? '') ?></small>
        </div>
        <div class="mod-actions">
            <span class="mod-badge badge-pill" style="background:<?= e($bBg) ?>;color:<?= e($bC) ?>;">
                <?= e($bL) ?>
            </span>
            <label class="tog-switch">
                <input type="checkbox" class="mod-toggle" data-toggle-key="<?= e($modSlug) ?>" <?= $modActive ? 'checked' : '' ?>>
                <span class="tog-slider"></span>
            </label>
            <button type="button" class="btn-reset-mod btn-reset-key"
                    data-reset-key="<?= e($modSlug) ?>"
                    style="<?= in_array($modOrigin, ['override_on','override_off']) ? '' : 'visibility:hidden;' ?>"
                    title="Retour au défaut du plan">↺</button>
        </div>
    </div>

    <?php if (!empty($mod['submodules'])): ?>
    <div class="sub-list">
        <?php foreach ($mod['submodules'] as $subKey => $sub):
            $subOrigin = $origin($subKey);
            $subActive = !empty($effective[$subKey]);
            [$sL, $sC, $sBg] = $badgeFor($subOrigin);
            $subPremium = !empty($sub['is_premium']);
        ?>
        <div class="mod-row sub-row"
             data-key="<?= e($subKey) ?>"
             data-search="<?= e(strtolower($sub['label'] . ' ' . ($sub['description'] ?? '') . ' ' . $subKey)) ?>"
             data-active="<?= $subActive ? '1' : '0' ?>"
             data-override="<?= array_key_exists($subKey, $overrides) ? '1' : '0' ?>"
             data-premium="<?= $subPremium ? '1' : '0' ?>"
             data-parent="<?= e($modSlug) ?>">
            <div class="mod-checkbox-wrap">
                <input type="checkbox" class="mod-select" data-key="<?= e($subKey) ?>">
            </div>
            <div class="mod-label">
                <strong style="font-size:.82rem;font-weight:600;">
                    <?= e($sub['label']) ?>
                    <?php if ($subPremium): ?><span class="is-premium">PREMIUM</span><?php endif; ?>
                </strong>
                <?php if (!empty($sub['description'])): ?><small><?= e($sub['description']) ?></small><?php endif; ?>
            </div>
            <div class="mod-actions">
                <span class="mod-badge badge-pill" style="background:<?= e($sBg) ?>;color:<?= e($sC) ?>;font-size:.6rem;">
                    <?= e($sL) ?>
                </span>
                <label class="tog-switch">
                    <input type="checkbox" class="mod-toggle" data-toggle-key="<?= e($subKey) ?>" <?= $subActive ? 'checked' : '' ?>>
                    <span class="tog-slider"></span>
                </label>
                <button type="button" class="btn-reset-mod btn-reset-key"
                        data-reset-key="<?= e($subKey) ?>"
                        style="<?= in_array($subOrigin, ['override_on','override_off']) ? '' : 'visibility:hidden;' ?>"
                        title="Retour au défaut">↺</button>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>
<?php endforeach; ?>
<?php endforeach; ?>
</div>

<!-- ============== VUE COMPACTE ============== -->
<div id="view-compact" style="display:none;">
<div class="compact-view">
<table>
<thead>
<tr>
    <th style="width:30px;"><input type="checkbox" id="compact-select-all" title="Tout sélectionner"></th>
    <th>Module</th>
    <th style="width:90px;">Catégorie</th>
    <th style="width:100px;">État</th>
    <th style="width:80px;text-align:center;">Actif</th>
    <th style="width:50px;"></th>
</tr>
</thead>
<tbody>
<?php foreach ($catalog as $category => $modules): ?>
<tr class="cat-sep"><td colspan="6"><?= e($category) ?></td></tr>
<?php foreach ($modules as $modSlug => $mod):
    $modOrigin = $origin($modSlug);
    $modActive = !empty($effective[$modSlug]);
    [$bL, $bC, $bBg] = $badgeFor($modOrigin);
    $isPremium = !empty($mod['is_premium']);
?>
<tr class="compact-row"
    data-key="<?= e($modSlug) ?>"
    data-search="<?= e(strtolower($mod['label'] . ' ' . $modSlug)) ?>"
    data-active="<?= $modActive ? '1' : '0' ?>"
    data-override="<?= array_key_exists($modSlug, $overrides) ? '1' : '0' ?>"
    data-premium="<?= $isPremium ? '1' : '0' ?>">
    <td><input type="checkbox" class="mod-select" data-key="<?= e($modSlug) ?>"></td>
    <td>
        <strong><?= e($mod['icon']) ?> <?= e($mod['label']) ?></strong>
        <?php if ($isPremium): ?><span class="is-premium">PRM</span><?php endif; ?>
    </td>
    <td style="font-size:.74rem;color:#9aa9ab;"><?= e($category) ?></td>
    <td>
        <span class="mod-badge" style="background:<?= e($bBg) ?>;color:<?= e($bC) ?>;">
            <?= e($bL) ?>
        </span>
    </td>
    <td style="text-align:center;">
        <label class="tog-switch" style="vertical-align:middle;">
            <input type="checkbox" class="mod-toggle" data-toggle-key="<?= e($modSlug) ?>" <?= $modActive ? 'checked' : '' ?>>
            <span class="tog-slider"></span>
        </label>
    </td>
    <td>
        <button type="button" class="btn-reset-mod btn-reset-key"
                data-reset-key="<?= e($modSlug) ?>"
                style="<?= in_array($modOrigin, ['override_on','override_off']) ? '' : 'visibility:hidden;' ?>">↺</button>
    </td>
</tr>
<?php foreach ($mod['submodules'] ?? [] as $subKey => $sub):
    $subOrigin = $origin($subKey);
    $subActive = !empty($effective[$subKey]);
    [$sL, $sC, $sBg] = $badgeFor($subOrigin);
?>
<tr class="compact-row"
    data-key="<?= e($subKey) ?>"
    data-search="<?= e(strtolower($sub['label'] . ' ' . $subKey)) ?>"
    data-active="<?= $subActive ? '1' : '0' ?>"
    data-override="<?= array_key_exists($subKey, $overrides) ? '1' : '0' ?>"
    data-premium="<?= !empty($sub['is_premium']) ? '1' : '0' ?>"
    data-parent="<?= e($modSlug) ?>">
    <td><input type="checkbox" class="mod-select" data-key="<?= e($subKey) ?>"></td>
    <td style="padding-left:34px;color:#7e9094;font-size:.84rem;">
        ↳ <?= e($sub['label']) ?>
    </td>
    <td style="font-size:.7rem;color:#b6c4c4;">—</td>
    <td>
        <span class="mod-badge" style="background:<?= e($sBg) ?>;color:<?= e($sC) ?>;font-size:.6rem;">
            <?= e($sL) ?>
        </span>
    </td>
    <td style="text-align:center;">
        <label class="tog-switch" style="vertical-align:middle;">
            <input type="checkbox" class="mod-toggle" data-toggle-key="<?= e($subKey) ?>" <?= $subActive ? 'checked' : '' ?>>
            <span class="tog-slider"></span>
        </label>
    </td>
    <td>
        <button type="button" class="btn-reset-mod btn-reset-key"
                data-reset-key="<?= e($subKey) ?>"
                style="<?= in_array($subOrigin, ['override_on','override_off']) ? '' : 'visibility:hidden;' ?>">↺</button>
    </td>
</tr>
<?php endforeach; ?>
<?php endforeach; ?>
<?php endforeach; ?>
</tbody>
</table>
</div>
</div>

</div><!-- /#modules-page -->

<!-- ============== Comparateur Plan vs Effectif ============== -->
<div class="compare-overlay" id="compare-overlay"></div>
<div class="compare-drawer" id="compare-drawer" role="dialog" aria-label="Comparateur Plan vs Effectif">
    <div class="compare-head" style="position:relative;">
        <button type="button" class="close-btn" id="compare-close" title="Fermer (Esc)">✕</button>
        <h3>⚖️ Plan vs Effectif</h3>
        <div style="font-size:.78rem;opacity:.85;">Comparaison de ce que donne le plan brut et ce que voit le cabinet après overrides.</div>
        <div class="compare-summary" id="compare-summary">
            <!-- rempli en JS -->
        </div>
    </div>
    <div class="compare-body" id="compare-body">
        <p style="text-align:center;color:#9aa9ab;padding:30px;">Chargement…</p>
    </div>
</div>

<!-- ============== Modal raccourcis ============== -->
<div class="shortcuts-modal" id="shortcuts-modal">
    <div class="card">
        <h3>⌨️ Raccourcis clavier</h3>
        <div class="row"><span>Focus la recherche</span> <kbd>/</kbd></div>
        <div class="row"><span>Fermer (recherche / drawer / modal)</span> <kbd>Esc</kbd></div>
        <div class="row"><span>Afficher cette aide</span> <kbd>?</kbd></div>
        <div class="row"><span>Vider la sélection</span> <kbd>X</kbd></div>
        <div style="margin-top:14px;text-align:right;">
            <button type="button" class="btn-tool" id="shortcuts-close">Fermer</button>
        </div>
    </div>
</div>

<!-- Toast notification -->
<div class="toast" id="toast"></div>

<script>
(function(){
'use strict';
const CAB_ID = <?= $cabId ?>;
const TOKEN  = '<?= e(Csrf::token()) ?>';
const STORAGE_KEY = 'cabexpert.modules.view';

// ============ Helpers DOM ============
const $  = (sel, root) => (root || document).querySelector(sel);
const $$ = (sel, root) => Array.from((root || document).querySelectorAll(sel));

function showToast(msg, type) {
    const el = $('#toast');
    el.textContent = msg;
    el.classList.toggle('error', type === 'error');
    el.classList.add('show');
    clearTimeout(el._t);
    el._t = setTimeout(() => el.classList.remove('show'), 2200);
}

// ============ Toggles AJAX ============
async function postToggle(key, action) {
    const fd = new FormData();
    fd.append('_token', TOKEN);
    fd.append('cabinet_id', CAB_ID);
    fd.append('key', key);
    fd.append('action', action);
    const r = await fetch('/platform/cabinets/modules/toggle', {
        method: 'POST',
        body: fd,
        headers: { 'Accept': 'application/json' },
    });
    return r.json();
}

async function postBulk(keys, action) {
    const fd = new FormData();
    fd.append('_token', TOKEN);
    fd.append('cabinet_id', CAB_ID);
    fd.append('action', action);
    keys.forEach(k => fd.append('keys[]', k));
    const r = await fetch('/platform/cabinets/modules/bulk', {
        method: 'POST',
        body: fd,
        headers: { 'Accept': 'application/json' },
    });
    return r.json();
}

// Mise à jour visuelle d'une clé (toutes occurrences : vue détaillée + compacte)
function refreshKey(key, effective, overrides) {
    const isOn = !!effective[key];
    const hasOverride = Object.prototype.hasOwnProperty.call(overrides, key);
    const overrideValue = overrides[key];

    // Toutes les checkboxes toggle de cette clé
    $$('input[data-toggle-key="' + cssEscape(key) + '"]').forEach(cb => {
        cb.checked = isOn;
        cb.closest('.tog-switch')?.classList.remove('busy');
    });

    // Tous les badges de la clé : on doit déterminer son origine
    // Pour ça on relit le data-active / data-override sur le DOM parent
    const owners = $$('[data-key="' + cssEscape(key) + '"]');
    owners.forEach(el => {
        el.dataset.active   = isOn ? '1' : '0';
        el.dataset.override = hasOverride ? '1' : '0';
        // Update badge
        const badge = el.querySelector('.mod-badge');
        if (badge) {
            const planParent = key.includes('.') ? key.split('.')[0] : key;
            // On ne connaît pas planFeatures côté JS — on déduit de l'autre source : l'élément parent
            // Pour rester simple : si has_override = on→bleu / off→ambre, sinon on=vert / off=gris
            let label, color, bg;
            if (hasOverride) {
                if (overrideValue) { label = '+ Override'; color = '#155059'; bg = '#e6f1f9'; }
                else               { label = '– Override'; color = '#c98a1e'; bg = '#fdf3dd'; }
            } else {
                if (isOn) { label = 'Plan';      color = '#1f9d6b'; bg = '#e6f6ef'; }
                else      { label = 'Hors plan'; color = '#9aa9ab'; bg = '#eaf0f0'; }
            }
            badge.textContent = label;
            badge.style.background = bg;
            badge.style.color = color;
        }
        // Bouton reset visible si override
        const resetBtn = el.querySelector('.btn-reset-key');
        if (resetBtn) {
            resetBtn.style.visibility = hasOverride ? 'visible' : 'hidden';
        }
    });

    // Recalcul du compteur global filtre
    updateFilterCounts();
}

function cssEscape(s) {
    return String(s).replace(/(["\\])/g, '\\$1');
}

// ============ Recherche & filtres ============
const searchInput = $('#mod-search-input');
let activeFilter = 'all';
let activeView = 'detailed';

function applyFilters() {
    const q = searchInput.value.trim().toLowerCase();
    const all = $$('[data-search]');
    all.forEach(el => {
        const matchSearch = !q || el.dataset.search.includes(q);
        const isActive    = el.dataset.active === '1';
        const hasOverride = el.dataset.override === '1';
        const isPremium   = el.dataset.premium === '1';

        let matchFilter = true;
        switch (activeFilter) {
            case 'active':    matchFilter = isActive; break;
            case 'inactive':  matchFilter = !isActive; break;
            case 'overrides': matchFilter = hasOverride; break;
            case 'premium':   matchFilter = isPremium; break;
        }

        const visible = matchSearch && matchFilter;
        el.classList.toggle('searching-hidden', !visible);
    });

    // Cacher les sections de catégorie qui n'ont aucune card visible
    $$('.cat-section').forEach(catEl => {
        const catName = catEl.dataset.cat;
        const cards = $$('.mod-card[data-cat="' + cssEscape(catName) + '"]');
        const hasVisible = cards.some(c => !c.classList.contains('searching-hidden'));
        catEl.style.display = hasVisible ? '' : 'none';
    });
}

function updateFilterCounts() {
    const all = $$('#view-detailed [data-search]');
    let total = 0, active = 0, inactive = 0, overrides = 0, premium = 0;
    all.forEach(el => {
        total++;
        if (el.dataset.active === '1') active++; else inactive++;
        if (el.dataset.override === '1') overrides++;
        if (el.dataset.premium === '1') premium++;
    });
    $('#cnt-all').textContent       = total;
    $('#cnt-active').textContent    = active;
    $('#cnt-inactive').textContent  = inactive;
    $('#cnt-overrides').textContent = overrides;
    $('#cnt-premium').textContent   = premium;
}

searchInput.addEventListener('input', applyFilters);

$$('.filter-pill').forEach(p => {
    p.addEventListener('click', () => {
        $$('.filter-pill').forEach(x => x.classList.remove('active'));
        p.classList.add('active');
        activeFilter = p.dataset.filter;
        applyFilters();
    });
});

// ============ Bascule vue compacte / détaillée ============
function setView(view) {
    activeView = view;
    $('#view-detailed').style.display = (view === 'detailed') ? '' : 'none';
    $('#view-compact').style.display  = (view === 'compact')  ? '' : 'none';
    $$('#view-toggle button').forEach(b => b.classList.toggle('active', b.dataset.view === view));
    try { localStorage.setItem(STORAGE_KEY, view); } catch (e) {}
}
$$('#view-toggle button').forEach(b => b.addEventListener('click', () => setView(b.dataset.view)));

// Restaurer pref vue
try {
    const saved = localStorage.getItem(STORAGE_KEY);
    if (saved === 'compact' || saved === 'detailed') setView(saved);
} catch (e) {}

// ============ Sélection bulk ============
function getSelectedKeys() {
    const keys = new Set();
    $$('.mod-select:checked').forEach(cb => keys.add(cb.dataset.key));
    return Array.from(keys);
}

function syncBulkBar() {
    const keys = getSelectedKeys();
    const bar = $('#bulk-bar');
    if (keys.length > 0) {
        bar.classList.add('show');
        $('#bulk-count').textContent = keys.length;
    } else {
        bar.classList.remove('show');
    }
}

document.addEventListener('change', (e) => {
    if (e.target.classList && e.target.classList.contains('mod-select')) {
        // Synchroniser les checkboxes de la même clé entre vues
        const k = e.target.dataset.key;
        $$('.mod-select[data-key="' + cssEscape(k) + '"]').forEach(cb => {
            if (cb !== e.target) cb.checked = e.target.checked;
        });
        syncBulkBar();
    }
});

$('#compact-select-all')?.addEventListener('change', (e) => {
    const visible = $$('#view-compact .compact-row:not(.searching-hidden) .mod-select');
    visible.forEach(cb => cb.checked = e.target.checked);
    // sync vue détaillée
    visible.forEach(cb => {
        $$('.mod-select[data-key="' + cssEscape(cb.dataset.key) + '"]').forEach(o => { if (o !== cb) o.checked = e.target.checked; });
    });
    syncBulkBar();
});

$('#bulk-clear').addEventListener('click', () => {
    $$('.mod-select').forEach(cb => cb.checked = false);
    syncBulkBar();
});

$$('.btn-bulk[data-bulk-action]').forEach(btn => {
    btn.addEventListener('click', async () => {
        const keys = getSelectedKeys();
        if (!keys.length) return;
        const action = btn.dataset.bulkAction;
        const labels = { enable: 'activer', disable: 'désactiver', reset: 'reset au défaut du plan pour' };
        if (!confirm(`Confirmer ${labels[action]} ${keys.length} élément(s) ?`)) return;
        btn.disabled = true;
        try {
            const res = await postBulk(keys, action);
            if (!res.ok) {
                showToast(res.error || 'Erreur', 'error');
            } else {
                showToast(`✅ ${res.count} modification(s) appliquée(s)`);
                // Refresh tous les concernés depuis res.effective + res.overrides
                keys.forEach(k => refreshKey(k, res.effective, res.overrides));
                $$('.mod-select').forEach(cb => cb.checked = false);
                syncBulkBar();
            }
        } catch (err) {
            showToast('Erreur réseau', 'error');
        } finally {
            btn.disabled = false;
        }
    });
});

// ============ Toggles AJAX ============
document.addEventListener('change', async (e) => {
    if (!e.target.classList || !e.target.classList.contains('mod-toggle')) return;
    const key = e.target.dataset.toggleKey;
    const newState = e.target.checked;
    const sw = e.target.closest('.tog-switch');
    sw?.classList.add('busy');
    e.target.disabled = true;
    try {
        const res = await postToggle(key, newState ? 'enable' : 'disable');
        if (!res.ok) {
            showToast(res.error || 'Erreur', 'error');
            e.target.checked = !newState;
        } else {
            showToast(`✓ ${key} ${newState ? 'activé' : 'désactivé'}`);
            refreshKey(key, res.effective, res.overrides);
        }
    } catch (err) {
        showToast('Erreur réseau', 'error');
        e.target.checked = !newState;
    } finally {
        sw?.classList.remove('busy');
        e.target.disabled = false;
    }
});

// ============ Reset par clé (bouton ↺) ============
document.addEventListener('click', async (e) => {
    if (!e.target.classList || !e.target.classList.contains('btn-reset-key')) return;
    const key = e.target.dataset.resetKey;
    if (!confirm('Retour au défaut du plan pour : ' + key + ' ?')) return;
    e.target.disabled = true;
    try {
        const res = await postToggle(key, 'reset');
        if (res.ok) {
            showToast('✓ Reset appliqué');
            refreshKey(key, res.effective, res.overrides);
        } else {
            showToast(res.error || 'Erreur', 'error');
        }
    } catch (err) {
        showToast('Erreur réseau', 'error');
    } finally {
        e.target.disabled = false;
    }
});

// ============ Comparateur Plan vs Effectif ============
$('#btn-compare').addEventListener('click', openCompare);
$('#compare-close').addEventListener('click', closeCompare);
$('#compare-overlay').addEventListener('click', closeCompare);

async function openCompare() {
    $('#compare-overlay').classList.add('show');
    $('#compare-drawer').classList.add('show');
    $('#compare-body').innerHTML = '<p style="text-align:center;color:#9aa9ab;padding:30px;">Chargement…</p>';
    try {
        const r = await fetch('/platform/cabinets/modules/compare?id=' + CAB_ID, { headers: { 'Accept':'application/json' } });
        const data = await r.json();
        if (!data.ok) {
            $('#compare-body').innerHTML = '<p style="color:#e0564a;text-align:center;padding:30px;">Erreur de chargement.</p>';
            return;
        }
        renderCompare(data);
    } catch (e) {
        $('#compare-body').innerHTML = '<p style="color:#e0564a;text-align:center;padding:30px;">Erreur réseau.</p>';
    }
}

function closeCompare() {
    $('#compare-overlay').classList.remove('show');
    $('#compare-drawer').classList.remove('show');
}

function renderCompare(data) {
    // Résumé
    const s = data.summary;
    $('#compare-summary').innerHTML = `
        <div><strong>${s.active_in_plan}</strong>Plan</div>
        <div><strong>${s.active_effective}</strong>Effectif</div>
        <div style="background:rgba(34,197,94,.25);"><strong>+${s.added_overrides}</strong>Ajoutés</div>
        <div style="background:rgba(251,191,36,.25);"><strong>-${s.removed_overrides}</strong>Retirés</div>
    `;

    // Lignes (groupées par catégorie)
    const html = [];
    let lastCat = null;
    data.rows.forEach(row => {
        if (!row.is_submodule && row.category !== lastCat) {
            html.push(`<div style="padding:10px 18px 4px;font-size:.7rem;color:#9aa9ab;font-weight:700;text-transform:uppercase;letter-spacing:.05em;background:#f4f7f7;">${escapeHtml(row.category)}</div>`);
            lastCat = row.category;
        }
        const planCls = row.plan_active ? 'on' : 'off';
        const effCls  = row.effective   ? 'on' : 'off';
        const diff = (row.plan_active === row.effective) ? '' : (row.effective ? '➕' : '➖');
        const overrideClass = row.has_override ? 'has-override' : '';
        const subClass      = row.is_submodule ? 'is-sub' : '';
        html.push(`
            <div class="compare-row ${overrideClass} ${subClass}">
                <div>${escapeHtml(row.label)}</div>
                <div class="col-status ${planCls}">${row.plan_active ? '✓' : '✗'}</div>
                <div class="col-status ${effCls}">${row.effective ? '✓' : '✗'}</div>
                <div class="col-diff" title="${row.has_override ? 'Override actif' : ''}">${diff}</div>
            </div>
        `);
    });
    // Header de colonnes
    const headerHtml = `
        <div class="compare-row" style="background:#eaf0f0;font-weight:700;font-size:.74rem;color:#7e9094;text-transform:uppercase;letter-spacing:.04em;border-bottom:2px solid #dde6e6;">
            <div>Module</div>
            <div class="col-status">Plan</div>
            <div class="col-status">Effectif</div>
            <div class="col-diff">Δ</div>
        </div>
    `;
    $('#compare-body').innerHTML = headerHtml + html.join('');
}

function escapeHtml(s) {
    const div = document.createElement('div');
    div.textContent = String(s ?? '');
    return div.innerHTML;
}

// ============ Modal raccourcis ============
$('#btn-shortcuts').addEventListener('click', () => $('#shortcuts-modal').classList.add('show'));
$('#shortcuts-close').addEventListener('click', () => $('#shortcuts-modal').classList.remove('show'));
$('#shortcuts-modal').addEventListener('click', (e) => {
    if (e.target.id === 'shortcuts-modal') $('#shortcuts-modal').classList.remove('show');
});

// ============ Raccourcis clavier ============
document.addEventListener('keydown', (e) => {
    // Ignorer si on est dans un input (sauf Esc)
    const inInput = ['INPUT','TEXTAREA','SELECT'].includes(e.target.tagName) && e.target.id !== 'mod-search-input';

    if (e.key === 'Escape') {
        if ($('#shortcuts-modal').classList.contains('show')) {
            $('#shortcuts-modal').classList.remove('show');
            e.preventDefault();
            return;
        }
        if ($('#compare-drawer').classList.contains('show')) {
            closeCompare();
            e.preventDefault();
            return;
        }
        if (document.activeElement === searchInput) {
            searchInput.value = '';
            searchInput.blur();
            applyFilters();
            e.preventDefault();
        }
        return;
    }

    if (inInput) return;

    if (e.key === '/') {
        searchInput.focus();
        searchInput.select();
        e.preventDefault();
    } else if (e.key === '?') {
        $('#shortcuts-modal').classList.add('show');
        e.preventDefault();
    } else if (e.key === 'x' || e.key === 'X') {
        $$('.mod-select').forEach(cb => cb.checked = false);
        syncBulkBar();
    }
});

// ============ Init ============
updateFilterCounts();
syncBulkBar();
})();
</script>
