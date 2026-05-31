<?php
/** Partial : Modale de création d'un plan.
 *  Hérite : $catalog, $quotas, $colors, $badges */
?>
<div class="moverlay" id="m-new-plan">
<div class="modal modal-lg" style="max-width:780px;">
    <div class="mh">
        <h3>+ Nouveau plan</h3>
        <button class="close" data-close-modal type="button">&times;</button>
    </div>
    <form method="POST" action="/platform/plans/store">
    <div class="mb">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">

        <div class="pp-modal-tabs">
            <button type="button" class="pp-modal-tab active" data-section="new-identity">📝 Identité</button>
            <button type="button" class="pp-modal-tab" data-section="new-pricing">💰 Tarification</button>
            <button type="button" class="pp-modal-tab" data-section="new-quotas">📊 Quotas</button>
            <button type="button" class="pp-modal-tab" data-section="new-modules">📦 Modules</button>
        </div>

        <div class="pp-modal-section active" id="section-new-identity">
            <div class="form-row">
                <div class="fg" style="flex:2;">
                    <label>Nom du plan *</label>
                    <input type="text" name="name" required placeholder="ex : Business">
                </div>
                <div class="fg">
                    <label>Slug</label>
                    <input type="text" name="slug" placeholder="auto-généré si vide" pattern="[a-z0-9\-]+">
                </div>
            </div>
            <div class="fg">
                <label>Description</label>
                <textarea name="description" rows="2" placeholder="Pour qui est ce plan ?"></textarea>
            </div>
            <div class="form-row">
                <div class="fg">
                    <label>Badge</label>
                    <select name="badge">
                        <option value="">— Aucun —</option>
                        <?php foreach ($badges as $bn => $bc): ?>
                        <option value="<?= e($bn) ?>"><?= e($bn) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="fg">
                    <label>Couleur</label>
                    <div class="pp-color-picker">
                        <?php foreach ($colors as $ckey => $cmeta): ?>
                        <label class="pp-color-pick <?= $ckey === 'navy' ? 'selected' : '' ?>">
                            <input type="radio" name="color" value="<?= e($ckey) ?>" <?= $ckey === 'navy' ? 'checked' : '' ?>>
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
                    <input type="number" name="display_order" value="99" min="1">
                </div>
                <div class="fg" style="display:flex;flex-direction:column;justify-content:center;gap:8px;padding-top:18px;">
                    <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                        <input type="checkbox" name="is_active" value="1" checked>
                        Plan actif
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                        <input type="checkbox" name="is_public" value="1" checked>
                        Public
                    </label>
                </div>
            </div>
        </div>

        <div class="pp-modal-section" id="section-new-pricing">
            <div class="form-row">
                <div class="fg">
                    <label>Prix mensuel (MAD)</label>
                    <input type="number" name="price_monthly" step="0.01" min="0" value="0" required>
                </div>
                <div class="fg">
                    <label>Prix annuel (MAD)</label>
                    <input type="number" name="price_yearly" step="0.01" min="0" value="0" required>
                </div>
            </div>
            <div class="fg">
                <label>🎁 Période d'essai (jours)</label>
                <input type="number" name="trial_days" min="0" max="365" value="14">
            </div>
        </div>

        <div class="pp-modal-section" id="section-new-quotas">
            <p class="text-muted fs-sm" style="margin-bottom:12px;">
                💡 Mettre <code>99999</code> pour signifier "illimité".
            </p>
            <div class="pp-quotas-edit">
                <?php
                  $defaults = ['max_users'=>5,'max_storage_mb'=>1000,'max_clients'=>100,'max_invoices_month'=>200,'max_emails_month'=>1000,'max_ai_extractions'=>50];
                  foreach ($quotas as $qkey => $qmeta):
                ?>
                <div class="pp-quota-edit">
                    <label><?= e($qmeta['icon']) ?> <?= e($qmeta['label']) ?> <?= $qmeta['unit'] ? '<small style="color:#9aa9ab">'.e($qmeta['unit']).'</small>' : '' ?></label>
                    <input type="number" name="<?= e($qkey) ?>" value="<?= (int)($defaults[$qkey] ?? 0) ?>" min="0">
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="pp-modal-section" id="section-new-modules">
            <p class="text-muted fs-sm" style="margin-bottom:12px;">
                💡 Tous les modules sont décochés par défaut. Active uniquement ceux que ce plan inclut.
            </p>
            <?php foreach ($catalog as $catName => $catModules): ?>
            <div class="pp-cat-block">
                <div class="pp-cat-head">
                    <span class="pp-cat-title"><?= e($catName) ?></span>
                    <span class="pp-cat-meta">
                        <span class="pp-cat-counter">0/<?= count($catModules) ?></span>
                        <span class="pp-cat-arrow">▶</span>
                    </span>
                </div>
                <div class="pp-cat-body">
                    <?php foreach ($catModules as $mSlug => $mod): ?>
                    <div class="pp-mod-row">
                        <label class="pp-mod-toggle">
                            <input type="checkbox" name="features[]" value="<?= e($mSlug) ?>" data-mod-toggle>
                            <span class="pp-mod-icon"><?= e($mod['icon'] ?? '⚙️') ?></span>
                            <span class="pp-mod-label"><?= e($mod['label'] ?? $mSlug) ?></span>
                        </label>
                        <?php if (!empty($mod['description'])): ?>
                        <div class="pp-mod-desc"><?= e($mod['description']) ?></div>
                        <?php endif; ?>
                        <?php if (!empty($mod['submodules'])): ?>
                        <div class="pp-submod-list">
                            <?php foreach ($mod['submodules'] as $subKey => $sub): ?>
                            <div class="pp-submod-row">
                                <label>
                                    <input type="checkbox" name="sub_features[]" value="<?= e($subKey) ?>">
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
        <button type="submit" class="btn btn-gold">+ Créer le plan</button>
    </div>
    </form>
</div>
</div>
