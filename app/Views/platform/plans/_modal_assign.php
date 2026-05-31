<?php
/** Partial : Modale "Rattacher un cabinet à un plan".
 *  Hérite : $allCabinets, $plans */
?>
<div class="moverlay" id="m-assign-plan">
<div class="modal" style="max-width:520px;">
    <div class="mh">
        <h3>🔗 Rattacher un cabinet à un plan</h3>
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
                    <?php if (!empty($c['plan'])): ?>
                    (actuellement : <?= e($c['plan']) ?>)
                    <?php endif; ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="fg">
            <label>Nouveau plan *</label>
            <select name="plan_slug" required>
                <option value="">— Sélectionner un plan —</option>
                <?php foreach ($plans as $p): if (empty($p['is_active'])) continue; ?>
                <option value="<?= e($p['slug']) ?>">
                    <?= e($p['name']) ?> — <?= e(formatMoney((float)$p['price_monthly'])) ?>/mois
                </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div style="background:#fdf3dd;border-left:4px solid #e0a82e;padding:10px 14px;border-radius:6px;font-size:.82rem;color:#c98a1e;margin-top:14px;">
            ⚠️ Le changement est immédiat et engage le cabinet sur 1 an (fin programmée à <?= e(date('d/m/Y', strtotime('+1 year'))) ?>).
            L'événement sera tracé dans l'historique.
        </div>
    </div>
    <div class="mf">
        <button type="button" class="btn btn-out" data-close-modal>Annuler</button>
        <button type="submit" class="btn btn-navy">🔗 Rattacher</button>
    </div>
    </form>
</div>
</div>
