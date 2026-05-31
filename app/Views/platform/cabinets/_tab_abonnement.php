<?php
/** Partial : Onglet Abonnement.
 *  Variables : $cabinet, $plan, $allPlans, $statusColors */

$status = (string)($cabinet['status'] ?? 'active');
$sc = $statusColors[$status] ?? $statusColors['active'];

// Calcul progression de l'abonnement
$startDate = !empty($cabinet['subscription_starts_at']) ? strtotime((string)$cabinet['subscription_starts_at']) : null;
$endDate = !empty($cabinet['subscription_ends_at']) ? strtotime((string)$cabinet['subscription_ends_at']) : null;
$progressPct = null;
$daysLeft = null;
$daysTotal = null;
if ($startDate && $endDate && $endDate > $startDate) {
    $now = time();
    $daysTotal = (int)(($endDate - $startDate) / 86400);
    $daysLeft = max(0, (int)(($endDate - $now) / 86400));
    $progressPct = max(0, min(100, (($now - $startDate) / ($endDate - $startDate)) * 100));
}
?>

<div class="cp3-grid-2">
    <!-- Plan actuel -->
    <div class="cp3-card">
        <div class="cp3-card-head">
            <h3>💳 Plan actuel</h3>
            <a href="/platform/plans" class="more">Gérer les plans →</a>
        </div>
        <?php if ($plan): ?>
        <div style="padding:14px;background:linear-gradient(135deg, #f4f7f7 0%, #eaf0f0 100%);border-radius:10px;margin-bottom:14px;border-left:4px solid #155059;">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:10px;flex-wrap:wrap;">
                <div>
                    <div style="font-size:1.3rem;font-weight:700;color:#0b2b2f;"><?= e((string)$plan['name']) ?></div>
                    <div style="font-size:.78rem;color:#7e9094;font-family:monospace;margin-top:2px;"><?= e((string)$plan['slug']) ?></div>
                </div>
                <div style="text-align:right;">
                    <div style="font-size:1.5rem;font-weight:700;color:#1f9d6b;line-height:1;"><?= e(formatMoney((float)$plan['price_monthly'])) ?></div>
                    <div style="font-size:.78rem;color:#7e9094;">par mois</div>
                </div>
            </div>
            <?php if (!empty($plan['description'])): ?>
            <div style="font-size:.85rem;color:#5a6b6e;margin-top:10px;line-height:1.4;"><?= e((string)$plan['description']) ?></div>
            <?php endif; ?>
        </div>

        <div class="cp3-row"><span class="lbl">Tarif annuel</span><span class="val"><?= e(formatMoney((float)$plan['price_yearly'])) ?></span></div>
        <?php if (!empty($plan['trial_days'])): ?>
        <div class="cp3-row"><span class="lbl">Période d'essai</span><span class="val"><?= (int)$plan['trial_days'] ?> jours</span></div>
        <?php endif; ?>
        <?php if (!empty($plan['max_users'])): ?>
        <div class="cp3-row"><span class="lbl">Utilisateurs max</span><span class="val"><?= (int)$plan['max_users'] >= 99999 ? '∞' : number_format((int)$plan['max_users'], 0, ',', ' ') ?></span></div>
        <?php endif; ?>
        <?php if (!empty($plan['max_storage_mb'])): ?>
        <div class="cp3-row"><span class="lbl">Stockage</span><span class="val"><?= (int)$plan['max_storage_mb'] >= 99999 ? '∞' : number_format((int)$plan['max_storage_mb'], 0, ',', ' ') . ' Mo' ?></span></div>
        <?php endif; ?>
        <?php else: ?>
        <div class="cp3-empty"><div class="icn">💳</div><div class="ttl">Aucun plan rattaché</div></div>
        <?php endif; ?>
    </div>

    <!-- Statut & échéances -->
    <div class="cp3-card">
        <div class="cp3-card-head">
            <h3>📅 Statut & échéances</h3>
        </div>
        <div class="cp3-row"><span class="lbl">État</span>
            <span class="val"><span class="cp3-pill" style="background:<?= e($sc['bg']) ?>;color:<?= e($sc['fg']) ?>;"><?= e($sc['label']) ?></span></span>
        </div>
        <?php if (!empty($cabinet['trial_ends_at'])): ?>
        <div class="cp3-row"><span class="lbl">Fin de l'essai</span><span class="val"><?= e(formatDate($cabinet['trial_ends_at'])) ?></span></div>
        <?php endif; ?>
        <?php if ($startDate): ?>
        <div class="cp3-row"><span class="lbl">Début abonnement</span><span class="val"><?= e(formatDate($cabinet['subscription_starts_at'])) ?></span></div>
        <?php endif; ?>
        <?php if ($endDate): ?>
        <div class="cp3-row"><span class="lbl">Fin abonnement</span><span class="val"><?= e(formatDate($cabinet['subscription_ends_at'])) ?></span></div>
        <?php endif; ?>

        <?php if ($progressPct !== null): ?>
        <div style="margin-top:14px;padding-top:14px;border-top:1px solid #eaf0f0;">
            <div style="display:flex;justify-content:space-between;font-size:.78rem;color:#7e9094;margin-bottom:6px;">
                <span><?= (int)($daysTotal - $daysLeft) ?> jours écoulés</span>
                <span><?= (int)$daysLeft ?> jours restants</span>
            </div>
            <div style="height:8px;background:#dde6e6;border-radius:6px;overflow:hidden;">
                <div style="height:100%;width:<?= $progressPct ?>%;background:linear-gradient(90deg,
                    <?= $progressPct > 85 ? '#e0564a 0%, #e0564a' : ($progressPct > 70 ? '#e0a82e 0%, #f2c14e' : '#1f9d6b 0%, #1f9d6b') ?> 100%);transition:width .5s;"></div>
            </div>
            <?php if ($daysLeft < 30 && $daysLeft >= 0): ?>
            <div style="margin-top:8px;padding:8px 12px;background:#fdf3dd;border-radius:6px;font-size:.8rem;color:#c98a1e;">
                ⚠️ Renouvellement à prévoir dans <?= (int)$daysLeft ?> jour(s).
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<div class="cp3-grid-1">
    <!-- Actions rapides -->
    <div class="cp3-card">
        <div class="cp3-card-head">
            <h3>⚙️ Actions rapides</h3>
        </div>

        <?php if ((string)$cabinet['status'] === 'trial'): ?>
        <form method="POST" action="/platform/cabinets/extend-trial" class="cp3-form-block">
            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
            <input type="hidden" name="id" value="<?= (int)$cabinet['id'] ?>">
            <label class="lbl">⏰ Prolonger la période d'essai</label>
            <div class="row">
                <input type="number" name="days" value="14" min="1" max="90" placeholder="Jours">
                <button type="submit" class="cp3-btn">Prolonger</button>
            </div>
        </form>
        <?php endif; ?>

        <form method="POST" action="/platform/cabinets/renew" class="cp3-form-block">
            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
            <input type="hidden" name="id" value="<?= (int)$cabinet['id'] ?>">
            <label class="lbl">🔄 Renouveler l'abonnement</label>
            <div class="row">
                <input type="number" name="months" value="12" min="1" max="36" placeholder="Mois">
                <button type="submit" class="cp3-btn gold">Renouveler</button>
            </div>
        </form>
    </div>

    <!-- Changer de plan -->
    <div class="cp3-card">
        <div class="cp3-card-head">
            <h3>🔀 Changer de plan</h3>
        </div>
        <form method="POST" action="/platform/plans/assign">
            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
            <input type="hidden" name="cabinet_id" value="<?= (int)$cabinet['id'] ?>">
            <div class="cp3-form-block">
                <label class="lbl">Nouveau plan</label>
                <select name="plan_slug" required>
                    <option value="">— Sélectionner —</option>
                    <?php foreach ($allPlans as $p): if ($p['slug'] === ($cabinet['plan'] ?? '')) continue; ?>
                    <option value="<?= e((string)$p['slug']) ?>">
                        <?= e((string)$p['name']) ?> — <?= e(formatMoney((float)$p['price_monthly'])) ?>/mois
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="cp3-btn gold" style="width:100%;justify-content:center;">🔗 Rattacher au nouveau plan</button>
        </form>
        <?php if (count($allPlans) > 1): ?>
        <div style="margin-top:10px;font-size:.78rem;color:#9aa9ab;">
            💡 Le changement est immédiat et engage le cabinet sur 1 an.
        </div>
        <?php endif; ?>
    </div>
</div>
