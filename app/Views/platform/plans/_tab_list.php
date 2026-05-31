<?php
/** Partial : Onglet Liste des plans (cards grille + édition).
 *  Variables héritées de plans.php */
?>

<?php if (empty($plans)): ?>
<div class="pp-empty-tab">
    <div class="icn">💳</div>
    <h3>Aucun plan configuré</h3>
    <p>Crée ton premier plan pour permettre à tes futurs cabinets de s'abonner.</p>
    <div style="margin-top:18px;"><button class="btn btn-gold" data-modal="m-new-plan">+ Créer le premier plan</button></div>
</div>
<?php else: ?>

<div style="background:#fdf3dd;border-left:4px solid #e0a82e;padding:8px 14px;border-radius:6px;font-size:.82rem;color:#c98a1e;margin-bottom:14px;">
    💡 Survole une carte pour faire apparaître la poignée de déplacement (⋮⋮) en haut à gauche, puis glisse pour réordonner.
</div>

<div class="pp-grid">
<?php foreach ($plans as $plan):
    $colorHex = $colors[$plan['color']]['hex'] ?? '#155059';
    $modulesCount = 0; $modulesTotal = 0;
    foreach ($catalog as $catModules) {
        foreach ($catModules as $mSlug => $mod) {
            $modulesTotal++;
            if (!empty($plan['features_array'][$mSlug])) $modulesCount++;
        }
    }
    $modulesPct = $modulesTotal > 0 ? ($modulesCount * 100 / $modulesTotal) : 0;
?>
    <div class="pp-card <?= $plan['is_active'] ? '' : 'inactive' ?>" data-plan-id="<?= (int)$plan['id'] ?>" style="--c:<?= e($colorHex) ?>;">
        <span class="pp-drag-handle" title="Glisser pour réordonner">⋮⋮</span>
        <?php if (!empty($plan['badge'])):
            $badgeColor = $badges[$plan['badge']] ?? '#e0a82e';
        ?>
        <div class="pp-card-badge" style="--badge-c:<?= e($badgeColor) ?>;background:<?= e($badgeColor) ?>;">
            <?= e($plan['badge']) ?>
        </div>
        <?php endif; ?>

        <div class="pp-card-head">
            <div class="pp-card-name"><?= e($plan['name']) ?></div>
            <div class="pp-card-slug"><?= e($plan['slug']) ?></div>
            <?php if (!empty($plan['description'])): ?>
            <div class="pp-card-desc"><?= e(mb_substr((string)$plan['description'], 0, 110)) ?><?= mb_strlen((string)$plan['description']) > 110 ? '…' : '' ?></div>
            <?php endif; ?>
        </div>

        <div class="pp-price-block">
            <div class="pp-price-monthly">
                <?= e(formatMoney((float)$plan['price_monthly'])) ?> <small>/ mois</small>
            </div>
            <div class="pp-price-yearly">
                ou <?= e(formatMoney((float)$plan['price_yearly'])) ?>/an
                <?php if ($plan['yearly_savings_pct'] > 0): ?>
                <span class="savings">— économie <?= number_format($plan['yearly_savings_pct'], 0, ',', ' ') ?>%</span>
                <?php endif; ?>
            </div>
            <?php if (!empty($plan['trial_days']) && (int)$plan['trial_days'] > 0): ?>
            <div class="pp-trial-pill">🎁 <?= (int)$plan['trial_days'] ?> jours d'essai gratuit</div>
            <?php endif; ?>
        </div>

        <div class="pp-quotas">
            <?php foreach ($quotas as $qkey => $qmeta):
                $val = $plan[$qkey] ?? null;
                if ($val === null) continue;
                $valDisplay = (int)$val >= 99999 ? '∞' : number_format((int)$val, 0, ',', ' ');
            ?>
            <div class="pp-quota">
                <span class="ico"><?= e($qmeta['icon']) ?></span>
                <span><strong><?= e($valDisplay) ?></strong> <?= e($qmeta['unit']) ?: e($qmeta['label']) ?></span>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="pp-modules-summary">
            <div class="pp-modules-count">
                <span class="lbl">📦 Modules activés</span>
                <span class="val"><?= $modulesCount ?> / <?= $modulesTotal ?></span>
            </div>
            <div class="pp-modules-progress">
                <div class="bar" style="width:<?= $modulesPct ?>%;background:linear-gradient(90deg, <?= e($colorHex) ?> 0%, <?= e($colorHex) ?>cc 100%);"></div>
            </div>
        </div>

        <div class="pp-card-foot">
            <div class="pp-card-stats">
                <span class="nb">🏢 <?= (int)$plan['cabinets_count'] ?> cabinet(s)</span>
                <?php if ($plan['mrr'] > 0): ?>
                <span class="mrr">💰 <?= e(formatMoney((float)$plan['mrr'])) ?>/mois</span>
                <?php endif; ?>
            </div>
            <div class="pp-card-actions">
                <button class="pp-btn" data-modal="m-edit-plan-<?= (int)$plan['id'] ?>" type="button">✏️ Modifier</button>
                <form method="POST" action="/platform/plans/duplicate" style="flex:1;display:flex;">
                    <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                    <input type="hidden" name="id" value="<?= (int)$plan['id'] ?>">
                    <button type="submit" class="pp-btn" style="width:100%;">📋 Dupliquer</button>
                </form>
                <form method="POST" action="/platform/plans/toggle-active" style="flex:1;display:flex;">
                    <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                    <input type="hidden" name="id" value="<?= (int)$plan['id'] ?>">
                    <button type="submit" class="pp-btn <?= $plan['is_active'] ? 'gold' : '' ?>" style="width:100%;">
                        <?= $plan['is_active'] ? '⏸️ Désactiver' : '▶️ Activer' ?>
                    </button>
                </form>
                <form method="POST" action="/platform/plans/delete" style="flex:1;display:flex;"
                      onsubmit="return confirm('Supprimer le plan « <?= e(addslashes($plan['name'])) ?> » ?\n\nSi des cabinets y sont rattachés, il sera seulement désactivé.');">
                    <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                    <input type="hidden" name="id" value="<?= (int)$plan['id'] ?>">
                    <button type="submit" class="pp-btn danger" style="width:100%;">🗑️</button>
                </form>
            </div>
        </div>
    </div>

    <?php include APP_PATH . '/Views/platform/plans/_modal_edit.php'; ?>

<?php endforeach; ?>
</div>
<?php endif; ?>
