<?php
/**
 * Platform - Gestion des Plans d'abonnement
 * Variables dispo :
 *  - $plans              : liste des plans (avec features_array et cabinets_count)
 *  - $cabinetsByPlan     : cabinets regroupés par slug de plan
 *  - $allCabinets        : liste de tous les cabinets
 *  - $availableFeatures  : ['slug' => 'Label'] des modules activables
 */
?>

<!-- En-tête : actions -->
<div class="flex-between mb-20">
    <div>
        <p class="text-muted" style="margin:0;">
            <?= count($plans) ?> plan(s) au total ·
            Créez et gérez les plans d'abonnement, puis rattachez-les aux cabinets.
        </p>
    </div>
    <div style="display:flex;gap:10px;">
        <button class="btn btn-out" data-modal="m-assign-plan">🔗 Rattacher un cabinet</button>
        <button class="btn btn-gold" data-modal="m-new-plan">+ Nouveau plan</button>
    </div>
</div>

<!-- Liste des plans -->
<?php if (empty($plans)): ?>
    <div class="empty-state">
        <div class="icon">💳</div>
        <p>Aucun plan défini pour le moment.</p>
        <button class="btn btn-gold" data-modal="m-new-plan">Créer le premier plan</button>
    </div>
<?php else: ?>

<div class="grid-3" style="gap:20px;">
<?php foreach ($plans as $plan): ?>
    <div class="card" style="border-top:4px solid <?= $plan['is_active'] ? 'var(--gold)' : '#999' ?>;">
        <!-- En-tête du plan -->
        <div class="flex-between" style="align-items:flex-start;">
            <div>
                <h3 style="margin:0;"><?= e($plan['name']) ?></h3>
                <div class="text-muted fs-sm"><?= e($plan['slug']) ?></div>
            </div>
            <?php if ($plan['is_active']): ?>
                <span class="badge bg-success">Actif</span>
            <?php else: ?>
                <span class="badge bg-danger">Inactif</span>
            <?php endif; ?>
        </div>

        <!-- Tarif -->
        <div style="margin:15px 0;text-align:center;">
            <div style="font-size:1.8rem;font-weight:700;color:var(--navy);">
                <?= formatMoney($plan['price_monthly']) ?>
            </div>
            <div class="text-muted fs-sm">par mois</div>
            <div class="text-muted fs-sm" style="margin-top:4px;">
                <?= formatMoney($plan['price_yearly']) ?> / an
            </div>
        </div>

        <!-- Limites -->
        <div style="text-align:left;font-size:.9rem;padding:10px 0;border-top:1px solid var(--border);border-bottom:1px solid var(--border);">
            <div class="check-item">
                <span class="check-ok">✓</span>
                <strong><?= (int)$plan['max_users'] ?></strong>&nbsp;utilisateurs max
            </div>
            <div class="check-item">
                <span class="check-ok">✓</span>
                <strong><?= number_format((int)$plan['max_storage_mb'], 0, ',', ' ') ?></strong>&nbsp;Mo de stockage
            </div>
            <?php if (!empty($plan['trial_days']) && (int)$plan['trial_days'] > 0): ?>
            <div class="check-item">
                <span class="check-ok" style="color:var(--gold);">🎁</span>
                <strong><?= (int)$plan['trial_days'] ?></strong>&nbsp;jours d'essai gratuit
            </div>
            <?php endif; ?>
            <div class="check-item">
                <span class="check-ok">✓</span>
                <strong><?= count(array_filter((array)($plan['features_array'] ?? []))) ?></strong>&nbsp;/ <?= count($availableFeatures) ?> modules activés
            </div>
        </div>

        <!-- Modules activés (aperçu) -->
        <div style="font-size:.8rem;margin:10px 0;max-height:120px;overflow-y:auto;">
            <?php foreach ($availableFeatures as $fSlug => $fLabel): ?>
                <div style="padding:2px 0;color:<?= $plan['features_array'][$fSlug] ? 'var(--success)' : '#bbb' ?>;">
                    <?= $plan['features_array'][$fSlug] ? '✓' : '✕' ?> <?= e($fLabel) ?>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Nb cabinets rattachés -->
        <div style="margin:10px 0;padding:8px;background:#eaf0f0;border-radius:6px;text-align:center;font-size:.85rem;">
            <strong><?= (int)$plan['cabinets_count'] ?></strong> cabinet(s) rattaché(s)
            <?php if (!empty($cabinetsByPlan[$plan['slug']])): ?>
                <div style="margin-top:6px;font-size:.75rem;color:#666;">
                    <?php foreach (array_slice($cabinetsByPlan[$plan['slug']], 0, 3) as $c): ?>
                        · <?= e($c['name']) ?><br>
                    <?php endforeach; ?>
                    <?php if (count($cabinetsByPlan[$plan['slug']]) > 3): ?>
                        … et <?= count($cabinetsByPlan[$plan['slug']]) - 3 ?> autre(s)
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Actions -->
        <div class="actions" style="display:flex;gap:8px;flex-wrap:wrap;margin-top:10px;">
            <button
                class="btn btn-sm btn-navy"
                data-modal="m-edit-plan-<?= $plan['id'] ?>"
                type="button">
                ✏️ Modifier
            </button>
            <form method="POST" action="/platform/plans/delete" style="display:inline;"
                  onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer ce plan ?\n\nSi des cabinets y sont rattachés, il sera seulement désactivé.');">
                <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                <input type="hidden" name="id" value="<?= $plan['id'] ?>">
                <button type="submit" class="btn btn-sm btn-danger">🗑 Supprimer</button>
            </form>
        </div>
    </div>

    <!-- Modal Modifier plan -->
    <div class="moverlay" id="m-edit-plan-<?= $plan['id'] ?>">
    <div class="modal modal-lg">
        <div class="mh">
            <h3>Modifier le plan : <?= e($plan['name']) ?></h3>
            <button class="close" data-close-modal type="button">&times;</button>
        </div>
        <form method="POST" action="/platform/plans/update">
        <div class="mb">
            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
            <input type="hidden" name="id" value="<?= $plan['id'] ?>">

            <div class="form-row">
                <div class="fg">
                    <label>Nom du plan *</label>
                    <input type="text" name="name" value="<?= e($plan['name']) ?>" required>
                </div>
                <div class="fg">
                    <label>Slug (non modifiable)</label>
                    <input type="text" value="<?= e($plan['slug']) ?>" disabled>
                </div>
            </div>

            <div class="form-row">
                <div class="fg">
                    <label>Prix mensuel (<?= e(App::getInstance()->config('currency_symbol', 'DH')) ?>)</label>
                    <input type="number" name="price_monthly" step="0.01" min="0"
                           value="<?= e($plan['price_monthly']) ?>" required>
                </div>
                <div class="fg">
                    <label>Prix annuel (<?= e(App::getInstance()->config('currency_symbol', 'DH')) ?>)</label>
                    <input type="number" name="price_yearly" step="0.01" min="0"
                           value="<?= e($plan['price_yearly']) ?>" required>
                </div>
            </div>

            <div class="form-row">
                <div class="fg">
                    <label>Utilisateurs max</label>
                    <input type="number" name="max_users" min="1"
                           value="<?= (int)$plan['max_users'] ?>" required>
                </div>
                <div class="fg">
                    <label>Stockage (Mo)</label>
                    <input type="number" name="max_storage_mb" min="100" step="100"
                           value="<?= (int)$plan['max_storage_mb'] ?>" required>
                </div>
            </div>

            <div class="fg">
                <label>Période d'essai (jours) 🎁</label>
                <input type="number" name="trial_days" min="0" max="365"
                       value="<?= (int)($plan['trial_days'] ?? 0) ?>">
                <small class="text-muted">
                    Nombre de jours d'essai gratuit offerts aux nouveaux cabinets inscrits à ce plan.
                    Mettre 0 pour désactiver l'essai.
                </small>
            </div>

            <div class="fg">
                <label style="display:flex;align-items:center;gap:8px;">
                    <input type="checkbox" name="is_active" value="1"
                           <?= $plan['is_active'] ? 'checked' : '' ?>>
                    Plan actif (visible à la création d'un cabinet)
                </label>
            </div>

            <hr style="margin:15px 0;border-color:var(--border);">
            <h4 style="margin-bottom:10px;">Modules activés pour ce plan</h4>
            <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:8px;font-size:.9rem;">
                <?php foreach ($availableFeatures as $fSlug => $fLabel): ?>
                <label style="display:flex;align-items:center;gap:6px;padding:4px;">
                    <input type="checkbox" name="features[]" value="<?= e($fSlug) ?>"
                           <?= !empty($plan['features_array'][$fSlug]) ? 'checked' : '' ?>>
                    <?= e($fLabel) ?>
                </label>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="mf">
            <button type="button" class="btn btn-out" data-close-modal>Annuler</button>
            <button type="submit" class="btn btn-gold">Enregistrer</button>
        </div>
        </form>
    </div>
    </div>

<?php endforeach; ?>
</div>

<?php endif; ?>


<!-- ============================================================ -->
<!-- Modal : Nouveau plan -->
<!-- ============================================================ -->
<div class="moverlay" id="m-new-plan">
<div class="modal modal-lg">
    <div class="mh">
        <h3>Nouveau plan</h3>
        <button class="close" data-close-modal type="button">&times;</button>
    </div>
    <form method="POST" action="/platform/plans/store">
    <div class="mb">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">

        <div class="form-row">
            <div class="fg">
                <label>Nom du plan *</label>
                <input type="text" name="name" required placeholder="Ex : Premium">
            </div>
            <div class="fg">
                <label>Slug (optionnel)</label>
                <input type="text" name="slug" placeholder="auto-généré si vide">
                <small class="text-muted">Identifiant unique, en minuscules (ex: premium)</small>
            </div>
        </div>

        <div class="form-row">
            <div class="fg">
                <label>Prix mensuel (<?= e(App::getInstance()->config('currency_symbol', 'DH')) ?>) *</label>
                <input type="number" name="price_monthly" step="0.01" min="0" value="0" required>
            </div>
            <div class="fg">
                <label>Prix annuel (<?= e(App::getInstance()->config('currency_symbol', 'DH')) ?>) *</label>
                <input type="number" name="price_yearly" step="0.01" min="0" value="0" required>
            </div>
        </div>

        <div class="form-row">
            <div class="fg">
                <label>Utilisateurs max *</label>
                <input type="number" name="max_users" min="1" value="5" required>
            </div>
            <div class="fg">
                <label>Stockage (Mo) *</label>
                <input type="number" name="max_storage_mb" min="100" step="100" value="1000" required>
            </div>
        </div>

        <div class="fg">
            <label>Période d'essai (jours) 🎁</label>
            <input type="number" name="trial_days" min="0" max="365" value="14">
            <small class="text-muted">
                Nombre de jours d'essai gratuit pour les nouveaux cabinets.
                Mettre 0 pour désactiver l'essai.
            </small>
        </div>

        <div class="fg">
            <label style="display:flex;align-items:center;gap:8px;">
                <input type="checkbox" name="is_active" value="1" checked>
                Plan actif
            </label>
        </div>

        <hr style="margin:15px 0;border-color:var(--border);">
        <h4 style="margin-bottom:10px;">Modules inclus dans ce plan</h4>
        <div style="margin-bottom:8px;">
            <button type="button" class="btn btn-sm btn-out" onclick="
                this.closest('form').querySelectorAll('input[name=\'features[]\']').forEach(cb => cb.checked = true);
            ">Tout cocher</button>
            <button type="button" class="btn btn-sm btn-out" onclick="
                this.closest('form').querySelectorAll('input[name=\'features[]\']').forEach(cb => cb.checked = false);
            ">Tout décocher</button>
        </div>
        <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:8px;font-size:.9rem;">
            <?php foreach ($availableFeatures as $fSlug => $fLabel): ?>
            <label style="display:flex;align-items:center;gap:6px;padding:4px;">
                <input type="checkbox" name="features[]" value="<?= e($fSlug) ?>">
                <?= e($fLabel) ?>
            </label>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="mf">
        <button type="button" class="btn btn-out" data-close-modal>Annuler</button>
        <button type="submit" class="btn btn-gold">Créer le plan</button>
    </div>
    </form>
</div>
</div>


<!-- ============================================================ -->
<!-- Modal : Rattacher un cabinet à un plan -->
<!-- ============================================================ -->
<div class="moverlay" id="m-assign-plan">
<div class="modal">
    <div class="mh">
        <h3>Rattacher un cabinet à un plan</h3>
        <button class="close" data-close-modal type="button">&times;</button>
    </div>
    <form method="POST" action="/platform/plans/assign">
    <div class="mb">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">

        <div class="fg">
            <label>Cabinet *</label>
            <select name="cabinet_id" required>
                <option value="">— Sélectionner un cabinet —</option>
                <?php foreach ($allCabinets as $c): ?>
                <option value="<?= (int)$c['id'] ?>">
                    <?= e($c['name']) ?>
                    (actuellement : <?= e($c['plan'] ?? '—') ?>)
                </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="fg">
            <label>Nouveau plan *</label>
            <select name="plan_id" required>
                <option value="">— Sélectionner un plan —</option>
                <?php foreach ($plans as $p): ?>
                    <?php if (!$p['is_active']) continue; ?>
                <option value="<?= (int)$p['id'] ?>">
                    <?= e($p['name']) ?> — <?= formatMoney($p['price_monthly']) ?>/mois
                    (<?= (int)$p['max_users'] ?> utilisateurs)
                </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div style="background:#fdf3dd;border-left:3px solid var(--gold);padding:10px;font-size:.85rem;border-radius:6px;">
            ℹ️ L'affectation va :
            <ul style="margin:6px 0 0 18px;">
                <li>Mettre à jour le plan du cabinet</li>
                <li>Appliquer les limites du nouveau plan (utilisateurs max, stockage)</li>
                <li>Clôturer l'abonnement actif actuel</li>
                <li>Créer un nouvel abonnement d'un an</li>
            </ul>
        </div>
    </div>
    <div class="mf">
        <button type="button" class="btn btn-out" data-close-modal>Annuler</button>
        <button type="submit" class="btn btn-gold">Rattacher</button>
    </div>
    </form>
</div>
</div>
