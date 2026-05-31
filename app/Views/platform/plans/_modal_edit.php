<?php
/** Partial : Modale d'édition d'un plan.
 *  Variable locale au foreach : $plan
 *  Hérite : $catalog, $quotas, $colors, $badges */
?>
<div class="moverlay" id="m-edit-plan-<?= (int)$plan['id'] ?>">
<div class="modal modal-lg" style="max-width:780px;">
    <div class="mh">
        <h3>✏️ Modifier le plan : <?= e($plan['name']) ?></h3>
        <button class="close" data-close-modal type="button">&times;</button>
    </div>
    <form method="POST" action="/platform/plans/update">
    <div class="mb">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
        <input type="hidden" name="id" value="<?= (int)$plan['id'] ?>">

        <div class="pp-modal-tabs">
            <button type="button" class="pp-modal-tab active" data-section="identity-<?= $plan['id'] ?>">📝 Identité</button>
            <button type="button" class="pp-modal-tab" data-section="pricing-<?= $plan['id'] ?>">💰 Tarification</button>
            <button type="button" class="pp-modal-tab" data-section="quotas-<?= $plan['id'] ?>">📊 Quotas</button>
            <button type="button" class="pp-modal-tab" data-section="modules-<?= $plan['id'] ?>">📦 Modules</button>
        </div>

        <div class="pp-modal-section active" id="section-identity-<?= $plan['id'] ?>">
            <div class="form-row">
                <div class="fg" style="flex:2;">
                    <label>Nom du plan *</label>
                    <input type="text" name="name" value="<?= e($plan['name']) ?>" required>
                </div>
                <div class="fg">
                    <label>Slug (non modifiable)</label>
                    <input type="text" value="<?= e($plan['slug']) ?>" disabled>
                </div>
            </div>
            <div class="fg">
                <label>Description</label>
                <textarea name="description" rows="2"><?= e((string)($plan['description'] ?? '')) ?></textarea>
            </div>
            <div class="form-row">
                <div class="fg">
                    <label>Badge</label>
                    <select name="badge">
                        <option value="">— Aucun —</option>
                        <?php foreach ($badges as $bn => $bc): ?>
                        <option value="<?= e($bn) ?>" <?= ($plan['badge'] ?? '') === $bn ? 'selected' : '' ?>>
                            <?= e($bn) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="fg">
                    <label>Couleur</label>
                    <div class="pp-color-picker">
                        <?php foreach ($colors as $ckey => $cmeta): ?>
                        <label class="pp-color-pick <?= ($plan['color'] ?? 'navy') === $ckey ? 'selected' : '' ?>">
                            <input type="radio" name="color" value="<?= e($ckey) ?>" <?= ($plan['color'] ?? 'navy') === $ckey ? 'checked' : '' ?>>
                            <span class="swatch" style="background:<?= e($cmeta['hex']) ?>;"></span>
                            <?= e($cmeta['label']) ?>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <div class="form-row">
                <div class="fg">
                    <label>Ordre d'affichage</label>
                    <input type="number" name="display_order" value="<?= (int)($plan['display_order'] ?? 99) ?>" min="1">
                </div>
                <div class="fg" style="display:flex;flex-direction:column;justify-content:center;gap:8px;padding-top:18px;">
                    <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                        <input type="checkbox" name="is_active" value="1" <?= !empty($plan['is_active']) ? 'checked' : '' ?>>
                        Plan actif
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                        <input type="checkbox" name="is_public" value="1" <?= !empty($plan['is_public']) ? 'checked' : '' ?>>
                        Public (visible page tarifs)
                    </label>
                </div>
            </div>
        </div>

        <div class="pp-modal-section" id="section-pricing-<?= $plan['id'] ?>">
            <div class="form-row">
                <div class="fg">
                    <label>Prix mensuel (MAD)</label>
                    <input type="number" name="price_monthly" step="0.01" min="0" value="<?= e($plan['price_monthly']) ?>" required>
                </div>
                <div class="fg">
                    <label>Prix annuel (MAD)</label>
                    <input type="number" name="price_yearly" step="0.01" min="0" value="<?= e($plan['price_yearly']) ?>" required>
                    <small class="text-muted">
                        Économie annuelle : <?= e(formatMoney($plan['yearly_savings'])) ?>
                        (<?= number_format($plan['yearly_savings_pct'], 1, ',', ' ') ?>%)
                    </small>
                </div>
            </div>
            <div class="fg">
                <label>🎁 Période d'essai (jours)</label>
                <input type="number" name="trial_days" min="0" max="365" value="<?= (int)($plan['trial_days'] ?? 0) ?>">
                <small class="text-muted">0 = pas d'essai gratuit. Recommandé : 14 jours.</small>
            </div>
        </div>

        <div class="pp-modal-section" id="section-quotas-<?= $plan['id'] ?>">
            <p class="text-muted fs-sm" style="margin-bottom:12px;">
                💡 Mettre <code>99999</code> pour signifier "illimité".
            </p>
            <div class="pp-quotas-edit">
                <?php foreach ($quotas as $qkey => $qmeta):
                    $val = $plan[$qkey] ?? 0;
                ?>
                <div class="pp-quota-edit">
                    <label><?= e($qmeta['icon']) ?> <?= e($qmeta['label']) ?> <?= $qmeta['unit'] ? '<small style="color:#9aa9ab">'.e($qmeta['unit']).'</small>' : '' ?></label>
                    <input type="number" name="<?= e($qkey) ?>" value="<?= (int)$val ?>" min="0">
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="pp-modal-section" id="section-modules-<?= $plan['id'] ?>">
            <p class="text-muted fs-sm" style="margin-bottom:12px;">
                💡 Coche un module pour l'activer. Les sous-modules apparaissent sous chaque module activé.
            </p>
            <?php foreach ($catalog as $catName => $catModules):
                $catActive = 0; $catTotal = count($catModules);
                foreach ($catModules as $mSlug => $m) if (!empty($plan['features_array'][$mSlug])) $catActive++;
            ?>
            <div class="pp-cat-block <?= $catActive > 0 ? 'open' : '' ?>" data-cat="<?= e($catName) ?>">
                <div class="pp-cat-head">
                    <span class="pp-cat-title"><?= e($catName) ?></span>
                    <span class="pp-cat-meta">
                        <span class="pp-cat-counter"><?= $catActive ?>/<?= $catTotal ?></span>
                        <span class="pp-cat-arrow">▶</span>
                    </span>
                </div>
                <div class="pp-cat-body">
                    <?php foreach ($catModules as $mSlug => $mod):
                        $isOn = !empty($plan['features_array'][$mSlug]);
                    ?>
                    <div class="pp-mod-row <?= $isOn ? 'checked' : '' ?>">
                        <label class="pp-mod-toggle">
                            <input type="checkbox" name="features[]" value="<?= e($mSlug) ?>" <?= $isOn ? 'checked' : '' ?> data-mod-toggle>
                            <span class="pp-mod-icon"><?= e($mod['icon'] ?? '⚙️') ?></span>
                            <span class="pp-mod-label"><?= e($mod['label'] ?? $mSlug) ?></span>
                        </label>
                        <?php if (!empty($mod['description'])): ?>
                        <div class="pp-mod-desc"><?= e($mod['description']) ?></div>
                        <?php endif; ?>
                        <?php if (!empty($mod['submodules'])): ?>
                        <div class="pp-submod-list">
                            <?php foreach ($mod['submodules'] as $subKey => $sub):
                                $isSubOn = !empty($plan['sub_features_array'][$subKey]);
                            ?>
                            <div class="pp-submod-row">
                                <label>
                                    <input type="checkbox" name="sub_features[]" value="<?= e($subKey) ?>" <?= $isSubOn ? 'checked' : '' ?>>
                                    <?= e($sub['label'] ?? $subKey) ?>
                                </label>
                                <?php if (!empty($sub['description'])): ?>
                                <span class="pp-submod-desc">— <?= e($sub['description']) ?></span>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="mf">
        <button type="button" class="btn btn-out" data-close-modal>Annuler</button>
        <button type="submit" class="btn btn-navy">💾 Enregistrer</button>
    </div>
    </form>
</div>
</div>
