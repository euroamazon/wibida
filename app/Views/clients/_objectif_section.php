<?php
/**
 * Vue partial : section Objectif sur la fiche client.
 * Variables disponibles : $client, $objectiveProgress (array de computeProgress)
 */
$p = $objectiveProgress;
$hasObj = !empty($p['has_objective']);
$year = (int)$p['year'];
$currentYear = (int)date('Y');
$isCurrentYear = ($year === $currentYear);
$isFutureYear = ($year > $currentYear);

$target = (float)$p['revenue_target'];
$ytd = (float)$p['ytd_revenue'];
$projection = (float)$p['projection_annual'];
$pctAchieved = (float)$p['pct_achieved'];
$pctProjection = (float)$p['projection_pct'];
$marginTarget = (float)$p['margin_pct_target'];
$ytdMarginPct = (float)$p['ytd_margin_pct'];
$remaining = (float)$p['remaining_target'];
$remainingPerMonth = (float)$p['remaining_per_month'];

$statusColor = $p['status_color'];

// Couleur marge
$marginStatusColor = $p['margin_status'] === 'on_track' ? '#1f9d6b' : ($p['margin_status'] === 'warning' ? '#e0a82e' : '#e0564a');
?>

<div id="section-objectif" style="background:#fff;border-radius:10px;padding:24px;box-shadow:0 2px 6px rgba(0,0,0,.06);margin-bottom:20px;border-top:4px solid <?= e($statusColor) ?>;">

    <!-- Header -->
    <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:14px;margin-bottom:18px;border-bottom:2px solid var(--gold);padding-bottom:12px;">
        <div>
            <h2 style="font-size:1.2rem;color:var(--navy);margin:0;display:flex;align-items:center;gap:8px;">
                🎯 Objectif <?= (int)$year ?>
                <?php if ($hasObj): ?>
                <span style="background:<?= e($statusColor) ?>20;color:<?= e($statusColor) ?>;padding:2px 10px;border-radius:10px;font-size:.78rem;font-weight:700;">
                    <?= $p['status_icon'] ?> <?= e($p['status_label']) ?>
                </span>
                <?php endif; ?>
            </h2>
            <p style="margin:4px 0 0;color:#7e9094;font-size:.86rem;">
                <?php if ($hasObj): ?>
                Cible : <strong><?= number_format($target, 0, ',', ' ') ?> MAD</strong>
                · Marge cible : <strong><?= number_format($marginTarget, 1, ',', ' ') ?>%</strong>
                <?php else: ?>
                Aucun objectif défini pour <?= (int)$year ?>
                <?php endif; ?>
            </p>
        </div>
        <a href="/clients/objectifs?year=<?= (int)$year ?>" style="background:#fff;color:#155059;border:1px solid #b6c4c4;padding:7px 14px;border-radius:6px;text-decoration:none;font-size:.82rem;font-weight:600;">
            ✏️ <?= $hasObj ? 'Modifier' : 'Définir' ?>
        </a>
    </div>

    <?php if (!$hasObj): ?>
    <!-- Empty state -->
    <div style="text-align:center;padding:30px 20px;color:#9aa9ab;">
        <div style="font-size:2.5rem;margin-bottom:10px;">🎯</div>
        <p style="margin:0 0 12px;font-size:.9rem;">Aucun objectif défini pour ce client en <?= (int)$year ?>.</p>
        <a href="/clients/objectifs?year=<?= (int)$year ?>" style="display:inline-block;background:linear-gradient(135deg,#155059,#155059);color:#fff;padding:8px 18px;border-radius:6px;text-decoration:none;font-size:.85rem;font-weight:600;">
            Définir un objectif →
        </a>
    </div>

    <?php elseif ($isFutureYear): ?>
    <div style="background:#e6f1f9;color:#155059;border-radius:10px;padding:14px 16px;margin-bottom:14px;font-size:.86rem;">
        ℹ️ Objectif <?= (int)$year ?> planifié : <strong><?= number_format($target, 0, ',', ' ') ?> MAD</strong>.
        Le suivi sera disponible dès le 1er janvier <?= (int)$year ?>.
    </div>

    <?php else: ?>

    <!-- 4 KPIs -->
    <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:18px;">

        <div style="background:#f4f7f7;border-radius:10px;padding:12px 14px;border-left:3px solid #155059;">
            <div style="font-size:.7rem;color:#666;text-transform:uppercase;letter-spacing:1px;font-weight:600;">🎯 Cible annuelle</div>
            <div style="font-size:1.4rem;font-weight:800;color:#155059;margin-top:3px;line-height:1;">
                <?= number_format($target, 0, ',', ' ') ?>
            </div>
            <div style="font-size:.72rem;color:#9aa9ab;margin-top:4px;">MAD · soit <?= number_format($p['monthly_target'], 0, ',', ' ') ?>/mois</div>
        </div>

        <div style="background:#f4f7f7;border-radius:10px;padding:12px 14px;border-left:3px solid #22808f;">
            <div style="font-size:.7rem;color:#666;text-transform:uppercase;letter-spacing:1px;font-weight:600;">💰 Réalisé YTD</div>
            <div style="font-size:1.4rem;font-weight:800;color:#22808f;margin-top:3px;line-height:1;">
                <?= number_format($ytd, 0, ',', ' ') ?>
            </div>
            <div style="font-size:.72rem;color:#9aa9ab;margin-top:4px;">MAD · <?= number_format($pctAchieved, 1, ',', ' ') ?>% atteint</div>
        </div>

        <div style="background:#f4f7f7;border-radius:10px;padding:12px 14px;border-left:3px solid <?= e($statusColor) ?>;">
            <div style="font-size:.7rem;color:#666;text-transform:uppercase;letter-spacing:1px;font-weight:600;">📊 Projection</div>
            <div style="font-size:1.4rem;font-weight:800;color:<?= e($statusColor) ?>;margin-top:3px;line-height:1;">
                <?= number_format($projection, 0, ',', ' ') ?>
            </div>
            <div style="font-size:.72rem;color:#9aa9ab;margin-top:4px;">MAD · <?= number_format($pctProjection, 1, ',', ' ') ?>% projection</div>
        </div>

        <div style="background:#f4f7f7;border-radius:10px;padding:12px 14px;border-left:3px solid <?= $marginStatusColor ?>;">
            <div style="font-size:.7rem;color:#666;text-transform:uppercase;letter-spacing:1px;font-weight:600;">📈 Marge réelle</div>
            <div style="font-size:1.4rem;font-weight:800;color:<?= $marginStatusColor ?>;margin-top:3px;line-height:1;">
                <?= number_format($ytdMarginPct, 1, ',', ' ') ?>%
            </div>
            <div style="font-size:.72rem;color:#9aa9ab;margin-top:4px;">vs cible <?= number_format($marginTarget, 1, ',', ' ') ?>%</div>
        </div>
    </div>

    <!-- Barre de progression -->
    <div style="margin-bottom:14px;">
        <div style="display:flex;justify-content:space-between;font-size:.82rem;color:#7e9094;margin-bottom:4px;">
            <span>Progression : <strong style="color:<?= e($statusColor) ?>;"><?= number_format($pctAchieved, 1, ',', ' ') ?>%</strong></span>
            <span>Reste : <strong><?= number_format($remaining, 0, ',', ' ') ?> MAD</strong></span>
        </div>
        <div style="height:14px;background:#eaf0f0;border-radius:10px;overflow:hidden;position:relative;">
            <div style="height:100%;width:<?= min(100, $pctAchieved) ?>%;background:linear-gradient(90deg,<?= e($statusColor) ?>,<?= e($statusColor) ?>cc);border-radius:10px;transition:width .5s;"></div>
            <?php if ($pctAchieved < 100 && $isCurrentYear):
                // Marquer la position attendue à ce jour (mois écoulés / 12 × 100)
                $expectedPct = ($p['months_elapsed'] / 12) * 100;
            ?>
            <div style="position:absolute;top:-2px;bottom:-2px;left:<?= min(100, $expectedPct) ?>%;width:2px;background:#155059;" title="Position attendue à ce stade de l'année"></div>
            <?php endif; ?>
        </div>
        <?php if ($isCurrentYear): ?>
        <div style="display:flex;justify-content:space-between;font-size:.72rem;color:#9aa9ab;margin-top:3px;">
            <span>0 MAD</span>
            <span style="color:#155059;font-weight:600;">| Position attendue (<?= round($expectedPct) ?>%)</span>
            <span><?= number_format($target, 0, ',', ' ') ?> MAD</span>
        </div>
        <?php endif; ?>
    </div>

    <!-- Recommandation -->
    <?php if (!empty($p['recommendation'])): ?>
    <?php
    $recoBg = $p['status'] === 'on_track' ? '#e6f6ef' : ($p['status'] === 'warning' ? '#fdf3dd' : '#fce9e7');
    $recoColor = $p['status'] === 'on_track' ? '#1f9d6b' : ($p['status'] === 'warning' ? '#c98a1e' : '#b8392f');
    ?>
    <div style="background:<?= $recoBg ?>;color:<?= $recoColor ?>;border-radius:10px;padding:12px 16px;font-size:.86rem;line-height:1.6;">
        <?= $p['recommendation'] ?>
    </div>
    <?php endif; ?>

    <!-- Lien vers vue globale -->
    <div style="margin-top:14px;text-align:center;">
        <a href="/clients/objectifs?year=<?= (int)$year ?>" style="color:#155059;font-size:.82rem;text-decoration:none;font-weight:600;">
            🎯 Voir les objectifs de tous les clients →
        </a>
    </div>

    <?php endif; ?>

</div>

<style>
@media (max-width: 900px) {
    #section-objectif div[style*="grid-template-columns:repeat(4,1fr)"] {
        grid-template-columns: repeat(2,1fr) !important;
    }
}
</style>
