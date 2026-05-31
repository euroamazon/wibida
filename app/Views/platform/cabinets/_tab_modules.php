<?php
/** Partial : Onglet Modules.
 *  Variables : $cabinet, $plan */

$features = [];
if ($plan && !empty($plan['features'])) {
    $decoded = json_decode((string)$plan['features'], true);
    if (is_array($decoded)) $features = $decoded;
}

// Tenter d'enrichir avec le catalogue de CabinetPlan
$catalogFeatures = [];
if (class_exists('CabinetPlan')) {
    try { $catalogFeatures = CabinetPlan::availableFeatures(); } catch (\Throwable $e) {}
}

// Sub-features
$subFeatures = [];
if ($plan && !empty($plan['sub_features'])) {
    $decoded = json_decode((string)$plan['sub_features'], true);
    if (is_array($decoded)) $subFeatures = $decoded;
}

// Stats
$totalFeatures = 0;
$activeFeatures = 0;
foreach ($features as $key => $val) {
    $totalFeatures++;
    if (is_string($key) ? !empty($val) : true) $activeFeatures++;
}
?>

<!-- Stats top -->
<div class="cp3-grid-3" style="margin-bottom:14px;">
    <div class="cp3-kpi" style="--c:#1f9d6b;">
        <span class="kpi-icn">✅</span>
        <div class="kpi-lbl">Modules activés</div>
        <div class="kpi-val"><?= $activeFeatures ?></div>
        <div class="kpi-sub">sur ce plan</div>
    </div>
    <div class="cp3-kpi" style="--c:#155059;">
        <span class="kpi-icn">📦</span>
        <div class="kpi-lbl">Total dans le catalogue</div>
        <div class="kpi-val"><?= !empty($catalogFeatures) ? count($catalogFeatures) : $totalFeatures ?></div>
        <div class="kpi-sub">modules disponibles</div>
    </div>
    <div class="cp3-kpi" style="--c:#9a78e0;">
        <span class="kpi-icn">🎯</span>
        <div class="kpi-lbl">Sous-modules</div>
        <div class="kpi-val"><?= count($subFeatures) ?></div>
        <div class="kpi-sub">activés</div>
    </div>
</div>

<div class="cp3-card">
    <div class="cp3-card-head">
        <h3>📦 Modules activés <span class="sub">— hérités du plan <?= e((string)($plan['name'] ?? '—')) ?></span></h3>
        <a href="/platform/plans" class="more">Modifier le plan →</a>
    </div>

    <?php if (empty($features) && empty($catalogFeatures)): ?>
    <div class="cp3-empty">
        <div class="icn">📦</div>
        <div class="ttl">Aucun module configuré</div>
        <div class="sub">Le plan rattaché à ce cabinet n'a pas de modules définis.</div>
    </div>
    <?php else: ?>

    <?php
    // Si on a un catalogue, on liste tout (cochés + décochés)
    // Sinon on liste juste les features connues
    $allKeys = !empty($catalogFeatures) ? array_keys($catalogFeatures) : array_keys($features);
    $allKeys = array_unique(array_merge($allKeys, array_keys($features)));
    ?>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:8px;">
        <?php foreach ($allKeys as $featSlug):
            $featOn = !empty($features[$featSlug]);
            $featLabel = $catalogFeatures[$featSlug] ?? $featSlug;
        ?>
        <div style="display:flex;align-items:center;gap:8px;padding:9px 12px;border-radius:10px;background:<?= $featOn ? '#e6f6ef' : '#f4f7f7' ?>;border:1px solid <?= $featOn ? '#e6f6ef' : '#dde6e6' ?>;">
            <span style="font-size:1.1rem;flex-shrink:0;"><?= $featOn ? '✅' : '⬜' ?></span>
            <div style="flex:1;min-width:0;">
                <div style="font-weight:600;color:<?= $featOn ? '#1f9d6b' : '#9aa9ab' ?>;font-size:.85rem;line-height:1.2;"><?= e((string)$featLabel) ?></div>
                <code style="font-size:.7rem;color:#9aa9ab;background:transparent;padding:0;"><?= e($featSlug) ?></code>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if (!empty($subFeatures)): ?>
    <div style="margin-top:18px;padding-top:14px;border-top:1px solid #eaf0f0;">
        <div style="font-size:.85rem;color:#5a6b6e;font-weight:700;margin-bottom:8px;">🎯 Sous-modules activés</div>
        <div style="display:flex;flex-wrap:wrap;gap:6px;">
            <?php foreach ($subFeatures as $subKey => $subVal):
                if (empty($subVal)) continue;
            ?>
            <span style="display:inline-block;padding:4px 10px;background:#ece1f9;color:#7a5bd6;border-radius:14px;font-size:.78rem;font-weight:600;">
                <?= e((string)$subKey) ?>
            </span>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <div style="margin-top:18px;padding:12px 14px;background:#f4f7f7;border-radius:6px;font-size:.82rem;color:#7e9094;line-height:1.5;">
        💡 Pour modifier les modules de ce cabinet, va dans
        <a href="/platform/plans" style="color:#155059;font-weight:600;">Plans & Abonnements</a>
        et édite le plan correspondant. Tous les cabinets rattachés à ce plan hériteront des changements.
    </div>
</div>
