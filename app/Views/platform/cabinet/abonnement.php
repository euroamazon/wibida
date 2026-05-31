<?php
/**
 * Onglet Abonnement — Lot 4.
 * Variables : $cabinet, $stats, $activeTab, $currentPlan, $availablePlans,
 *             $timeline, $mrr, $arr, $endDate, $daysRemaining
 */
$cabId = (int)$cabinet['id'];

$status = (string)($cabinet['status'] ?? '');
$statusColor = match($status) {
    'active'    => '#1f9d6b',
    'trial'     => '#e0a82e',
    'suspended' => '#e0564a',
    'expired'   => '#9aa9ab',
    default     => '#7e9094',
};
$statusLabel = match($status) {
    'active'    => 'Abonnement actif',
    'trial'     => 'Période d\'essai',
    'suspended' => 'Suspendu',
    'expired'   => 'Expiré',
    default     => ucfirst($status),
};

// Couleur du compteur jours restants
$daysColor = '#9aa9ab';
if ($daysRemaining !== null) {
    if ($daysRemaining < 0)       $daysColor = '#e0564a';
    elseif ($daysRemaining <= 7)  $daysColor = '#e0564a';
    elseif ($daysRemaining <= 30) $daysColor = '#e0a82e';
    else                          $daysColor = '#1f9d6b';
}

// Mapping event_type → icône + label
$eventMeta = [
    'created'         => ['icon' => '🆕', 'label' => 'Cabinet créé',           'color' => '#155059'],
    'plan_changed'    => ['icon' => '🔄', 'label' => 'Changement de plan',     'color' => '#155059'],
    'trial_extended' => ['icon' => '⏳', 'label' => 'Trial prolongé',         'color' => '#e0a82e'],
    'renewed'         => ['icon' => '🔁', 'label' => 'Renouvellement',         'color' => '#1f9d6b'],
    'suspended'       => ['icon' => '⛔', 'label' => 'Suspendu',                'color' => '#e0564a'],
    'reactivated'     => ['icon' => '✅', 'label' => 'Réactivé',                'color' => '#1f9d6b'],
    'expired'         => ['icon' => '⌛', 'label' => 'Expiré (auto)',           'color' => '#9aa9ab'],
    'cancelled'       => ['icon' => '🛑', 'label' => 'Résilié',                 'color' => '#e0564a'],
    'manual_billing'  => ['icon' => '💵', 'label' => 'Facturation manuelle',   'color' => '#1f9d6b'],
];
?>

<?php include __DIR__ . '/_header.php'; ?>

<style>
.sub-hero {
    background: linear-gradient(135deg, #fff 0%, #f4f7f7 100%);
    border-radius:14px;
    padding: 24px;
    box-shadow: 0 2px 6px rgba(0,0,0,.06);
    margin-bottom: 16px;
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 18px;
    align-items: stretch;
}
.sub-hero-cell {
    border-right: 1px solid #eaf0f0;
    padding-right: 18px;
}
.sub-hero-cell:last-child { border-right: 0; }
.sub-hero-label {
    font-size: .72rem;
    color: #7e9094;
    text-transform: uppercase;
    letter-spacing: .05em;
    font-weight: 700;
    margin-bottom: 6px;
}
.sub-hero-value {
    font-size: 1.65rem;
    font-weight: 700;
    color: #0b2b2f;
    line-height: 1.1;
}
.sub-hero-sub {
    font-size: .82rem;
    color: #7e9094;
    margin-top: 4px;
}

.sub-actions {
    background: #fff;
    border-radius: 10px;
    padding: 14px 18px;
    box-shadow: 0 2px 6px rgba(0,0,0,.06);
    margin-bottom: 16px;
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}
.btn-action {
    padding: 8px 16px;
    border: 1px solid #b6c4c4;
    border-radius:10px;
    background: #fff;
    color: #5a6b6e;
    font-size: .85rem;
    font-weight: 600;
    cursor: pointer;
    transition: all .15s;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 5px;
}
.btn-action:hover { background: #eaf0f0; color: #155059; }
.btn-action.primary { background: #155059; color: #fff; border-color: #155059; }
.btn-action.primary:hover { background: #155059; color: #fff; }
.btn-action.success { background: #1f9d6b; color: #fff; border-color: #1f9d6b; }
.btn-action.success:hover { background: #1f9d6b; color: #fff; }
.btn-action.warn { background: #e0a82e; color: #fff; border-color: #e0a82e; }
.btn-action.warn:hover { background: #c98a1e; color: #fff; }
.btn-action.danger { background: #fff; color: #e0564a; border-color: #f0a59d; }
.btn-action.danger:hover { background: #fce9e7; }

.sub-grid {
    display: grid;
    grid-template-columns: 1fr 1.4fr;
    gap: 16px;
    align-items: start;
}
@media (max-width: 1100px) { .sub-grid { grid-template-columns: 1fr; } }

/* Carte plan actuel */
.plan-card {
    background: #fff;
    border-radius: 10px;
    padding: 18px 20px;
    box-shadow: 0 2px 6px rgba(0,0,0,.06);
}
.plan-card h3 {
    margin: 0 0 12px;
    color: #155059;
    font-size: 1.05rem;
    font-weight: 700;
}
.plan-current {
    background: linear-gradient(135deg, #155059 0%, #22808f 100%);
    color: #fff;
    padding: 16px 18px;
    border-radius:10px;
    margin-bottom: 14px;
}
.plan-current .name {
    font-size: 1.3rem;
    font-weight: 700;
    margin-bottom: 4px;
}
.plan-current .price {
    font-size: 2rem;
    font-weight: 700;
    margin: 8px 0;
}
.plan-current .price small { font-size: .9rem; opacity: .85; font-weight: 500; }
.plan-current .features-mini {
    font-size: .76rem;
    opacity: .9;
    line-height: 1.5;
}
.plan-list-row {
    display: flex;
    justify-content: space-between;
    padding: 9px 0;
    border-bottom: 1px solid #eaf0f0;
    font-size: .86rem;
}
.plan-list-row:last-child { border-bottom: 0; }
.plan-list-row .lbl { color: #7e9094; }
.plan-list-row .val { font-weight: 700; color: #155059; }

/* Timeline */
.timeline-card {
    background: #fff;
    border-radius: 10px;
    padding: 18px 20px;
    box-shadow: 0 2px 6px rgba(0,0,0,.06);
}
.timeline-card h3 {
    margin: 0 0 14px;
    color: #155059;
    font-size: 1.05rem;
    font-weight: 700;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.timeline-card h3 .count {
    font-size: .76rem;
    color: #9aa9ab;
    font-weight: 500;
}
.timeline {
    position: relative;
    padding-left: 28px;
}
.timeline::before {
    content: '';
    position: absolute;
    top: 4px; bottom: 4px;
    left: 11px;
    width: 2px;
    background: #dde6e6;
}
.tl-event {
    position: relative;
    padding: 8px 0 14px;
}
.tl-event:last-child { padding-bottom: 0; }
.tl-dot {
    position: absolute;
    left: -22px;
    top: 10px;
    width: 22px;
    height: 22px;
    border-radius: 50%;
    background: #fff;
    border: 2px solid currentColor;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: .8rem;
}
.tl-head {
    display: flex;
    justify-content: space-between;
    align-items: baseline;
    margin-bottom: 3px;
    flex-wrap: wrap;
    gap: 6px;
}
.tl-label {
    font-weight: 700;
    color: #155059;
    font-size: .9rem;
}
.tl-date {
    font-size: .75rem;
    color: #9aa9ab;
}
.tl-detail {
    font-size: .82rem;
    color: #5a6b6e;
    line-height: 1.45;
}
.tl-meta {
    display: inline-block;
    background: #eaf0f0;
    color: #7e9094;
    padding: 2px 8px;
    border-radius: 10px;
    font-size: .7rem;
    margin-right: 5px;
    margin-top: 4px;
}
.tl-empty {
    text-align: center;
    padding: 30px 20px;
    color: #9aa9ab;
    font-size: .9rem;
}

/* Modal générique */
.sub-modal-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(15,28,79,.5);
    z-index: 100;
    display: none;
    align-items: center;
    justify-content: center;
}
.sub-modal-backdrop.show { display: flex; }
.sub-modal {
    background: #fff;
    border-radius:14px;
    width: 90%;
    max-width: 540px;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: 0 20px 60px rgba(0,0,0,.25);
    padding: 20px 24px;
}
.sub-modal h3 {
    margin: 0 0 14px;
    color: #155059;
    font-size: 1.1rem;
    font-weight: 700;
}
.sub-modal .field { margin-bottom: 14px; }
.sub-modal label {
    display: block;
    font-size: .78rem;
    color: #5a6b6e;
    font-weight: 600;
    margin-bottom: 4px;
}
.sub-modal input[type=text], .sub-modal input[type=number], .sub-modal input[type=date], .sub-modal select, .sub-modal textarea {
    width: 100%;
    padding: 8px 10px;
    border: 1px solid #b6c4c4;
    border-radius: 6px;
    font-size: .9rem;
}
.sub-modal textarea { resize: vertical; min-height: 60px; font-family: inherit; }
.sub-modal-foot {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
    margin-top: 14px;
    border-top: 1px solid #eaf0f0;
    padding-top: 12px;
}

.plan-radio {
    border: 2px solid #dde6e6;
    border-radius:10px;
    padding: 11px 14px;
    margin-bottom: 8px;
    cursor: pointer;
    transition: all .15s;
}
.plan-radio:hover { border-color: #155059; background: #f4f7f7; }
.plan-radio.current { border-color: #155059; background: #e6f1f9; }
.plan-radio input { margin-right: 10px; }
.plan-radio .pl-name { font-weight: 700; color: #155059; font-size: .92rem; }
.plan-radio .pl-price { float: right; font-weight: 700; color: #1f9d6b; font-size: .92rem; }
.plan-radio .pl-detail { font-size: .76rem; color: #7e9094; margin-top: 3px; padding-left: 24px; }
</style>

<div style="max-width:1400px;" id="abo-page" data-cabinet-id="<?= $cabId ?>">

<!-- Hero : statut + dates clés + MRR -->
<div class="sub-hero">
    <div class="sub-hero-cell">
        <div class="sub-hero-label">Statut</div>
        <div class="sub-hero-value" style="color:<?= e($statusColor) ?>;">
            <?= e($statusLabel) ?>
        </div>
        <div class="sub-hero-sub">
            <?php if ($status === 'trial'): ?>Période d'essai en cours
            <?php elseif ($status === 'active'): ?>Abonnement actif
            <?php elseif ($status === 'suspended'): ?>Accès bloqué pour les utilisateurs
            <?php elseif ($status === 'expired'): ?>Le cabinet est en lecture seule
            <?php endif; ?>
        </div>
    </div>

    <div class="sub-hero-cell">
        <div class="sub-hero-label">Plan actuel</div>
        <div class="sub-hero-value">
            <?= e(ucfirst((string)($cabinet['plan'] ?? 'starter'))) ?>
        </div>
        <div class="sub-hero-sub">
            <?php if ($currentPlan): ?>
                <?= e(formatMoney((float)$currentPlan['price_monthly'])) ?> / mois
            <?php else: ?>
                Aucun plan rattaché
            <?php endif; ?>
        </div>
    </div>

    <div class="sub-hero-cell">
        <div class="sub-hero-label">Fin de période</div>
        <div class="sub-hero-value" style="font-size:1.2rem;color:<?= e($daysColor) ?>;">
            <?= $endDate ? e(formatDate($endDate)) : '—' ?>
        </div>
        <div class="sub-hero-sub" style="color:<?= e($daysColor) ?>;font-weight:600;">
            <?php if ($daysRemaining !== null): ?>
                <?php if ($daysRemaining < 0): ?>
                    ⚠ Expiré depuis <?= abs($daysRemaining) ?> jour(s)
                <?php elseif ($daysRemaining === 0): ?>
                    ⚠ Expire aujourd'hui
                <?php else: ?>
                    <?= $daysRemaining ?> jour(s) restant(s)
                <?php endif; ?>
            <?php else: ?>
                Pas de date définie
            <?php endif; ?>
        </div>
    </div>

    <div class="sub-hero-cell">
        <div class="sub-hero-label">MRR / ARR</div>
        <div class="sub-hero-value" style="color:#1f9d6b;">
            <?= e(formatMoney($mrr)) ?>
        </div>
        <div class="sub-hero-sub">
            <?= e(formatMoney($arr)) ?> / an
            <?php if ($status !== 'active'): ?>
                <span style="color:#9aa9ab;"> (non comptabilisé)</span>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Actions principales -->
<div class="sub-actions">
    <button type="button" class="btn-action primary" data-modal="modal-change-plan">
        🔄 Changer de plan
    </button>
    <button type="button" class="btn-action success" data-modal="modal-extend">
        ⏳ Prolonger
    </button>
    <button type="button" class="btn-action" data-modal="modal-billed">
        💵 Marquer facturé
    </button>
    <?php if ($status !== 'suspended' && $status !== 'expired'): ?>
    <button type="button" class="btn-action warn" data-modal="modal-suspend">
        ⛔ Suspendre
    </button>
    <?php endif; ?>
    <?php if ($status === 'suspended' || $status === 'expired'): ?>
    <form method="POST" action="/platform/cabinets/abonnement/reactivate" style="margin:0;">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
        <input type="hidden" name="cabinet_id" value="<?= $cabId ?>">
        <button type="submit" class="btn-action success" onclick="return confirm('Réactiver le cabinet ?');">
            ✅ Réactiver
        </button>
    </form>
    <?php endif; ?>
    <?php if ($status !== 'expired'): ?>
    <button type="button" class="btn-action danger" data-modal="modal-cancel">
        🛑 Résilier
    </button>
    <?php endif; ?>
</div>

<!-- Grille principale : plan détaillé + timeline -->
<div class="sub-grid">

    <!-- Colonne gauche : détail du plan actuel -->
    <div class="plan-card">
        <h3>📋 Plan actuel : <?= e($currentPlan['name'] ?? ucfirst((string)($cabinet['plan'] ?? 'starter'))) ?></h3>

        <?php if ($currentPlan): ?>
        <div class="plan-current">
            <div class="name"><?= e($currentPlan['name']) ?></div>
            <div class="price">
                <?= e(formatMoney((float)$currentPlan['price_monthly'])) ?>
                <small>/ mois</small>
            </div>
            <?php if (!empty($currentPlan['price_yearly'])): ?>
            <div style="font-size:.85rem;opacity:.85;">
                💰 Forfait annuel : <?= e(formatMoney((float)$currentPlan['price_yearly'])) ?>
            </div>
            <?php endif; ?>
        </div>

        <div class="plan-list-row">
            <span class="lbl">Slug du plan</span>
            <span class="val"><code style="background:#eaf0f0;padding:1px 6px;border-radius:6px;"><?= e($currentPlan['slug']) ?></code></span>
        </div>
        <div class="plan-list-row">
            <span class="lbl">Utilisateurs max</span>
            <span class="val"><?= (int)$currentPlan['max_users'] ?></span>
        </div>
        <div class="plan-list-row">
            <span class="lbl">Stockage max</span>
            <span class="val"><?= number_format((int)$currentPlan['max_storage_mb'], 0, ',', ' ') ?> Mo</span>
        </div>
        <div class="plan-list-row">
            <span class="lbl">Période d'essai</span>
            <span class="val"><?= (int)($currentPlan['trial_days'] ?? 0) ?> jours</span>
        </div>
        <div class="plan-list-row">
            <span class="lbl">Plan actif</span>
            <span class="val">
                <?php if ((int)($currentPlan['is_active'] ?? 0) === 1): ?>
                    <span style="color:#1f9d6b;">✓ Oui</span>
                <?php else: ?>
                    <span style="color:#e0564a;">✗ Non (catalogue désactivé)</span>
                <?php endif; ?>
            </span>
        </div>

        <?php else: ?>
        <div style="background:#fce9e7;color:#c0392b;border:1px solid #fce9e7;padding:14px;border-radius:10px;font-size:.85rem;">
            ⚠️ Aucun plan trouvé pour le slug <code><?= e((string)($cabinet['plan'] ?? '—')) ?></code>.
            Le plan a peut-être été supprimé ou désactivé. Sélectionnez un nouveau plan via "Changer de plan".
        </div>
        <?php endif; ?>

        <div style="margin-top:12px;font-size:.78rem;color:#9aa9ab;">
            <a href="/platform/plans" style="color:#155059;font-weight:600;">→ Gérer le catalogue de plans</a>
        </div>
    </div>

    <!-- Colonne droite : timeline -->
    <div class="timeline-card">
        <h3>
            📜 Historique
            <span class="count"><?= count($timeline) ?> événement(s)</span>
        </h3>

        <?php if (empty($timeline)): ?>
        <div class="tl-empty">
            <div style="font-size:2rem;opacity:.5;margin-bottom:6px;">📭</div>
            Aucun événement enregistré.
        </div>
        <?php else: ?>
        <div class="timeline">
            <?php foreach ($timeline as $ev):
                $type = $ev['event_type'] ?? '';
                $meta = $eventMeta[$type] ?? ['icon' => '📌', 'label' => $type, 'color' => '#7e9094'];
            ?>
            <div class="tl-event" style="color:<?= e($meta['color']) ?>;">
                <div class="tl-dot"><?= e($meta['icon']) ?></div>
                <div class="tl-head">
                    <span class="tl-label"><?= e($meta['label']) ?></span>
                    <span class="tl-date" title="<?= e($ev['created_at']) ?>"><?= e(formatDateTime($ev['created_at'])) ?></span>
                </div>
                <div class="tl-detail">
                    <?php if ($type === 'plan_changed'): ?>
                        <span class="tl-meta"><?= e($ev['previous_plan'] ?? '—') ?> → <?= e($ev['new_plan'] ?? '—') ?></span>
                        <?php if (!empty($ev['amount'])): ?>
                            <span class="tl-meta">💰 <?= e(formatMoney((float)$ev['amount'])) ?></span>
                        <?php endif; ?>
                    <?php elseif (in_array($type, ['trial_extended','renewed'], true)): ?>
                        <?php if (!empty($ev['previous_end_date']) && !empty($ev['new_end_date'])): ?>
                            <span class="tl-meta"><?= e(formatDate($ev['previous_end_date'])) ?> → <?= e(formatDate($ev['new_end_date'])) ?></span>
                        <?php endif; ?>
                    <?php elseif (in_array($type, ['suspended','reactivated','cancelled','expired'], true)): ?>
                        <span class="tl-meta">Statut : <?= e($ev['previous_status'] ?? '—') ?> → <?= e($ev['new_status'] ?? '—') ?></span>
                    <?php elseif ($type === 'manual_billing' && !empty($ev['amount'])): ?>
                        <span class="tl-meta">💵 <?= e(formatMoney((float)$ev['amount'])) ?></span>
                    <?php endif; ?>

                    <?php if (!empty($ev['notes'])): ?>
                        <div style="margin-top:4px;font-style:italic;color:#7e9094;">"<?= e($ev['notes']) ?>"</div>
                    <?php endif; ?>

                    <?php if (!empty($ev['triggered_by_email'])): ?>
                        <div style="margin-top:3px;font-size:.72rem;color:#9aa9ab;">
                            👤 Par <?= e(trim((string)$ev['triggered_by_name'])) ?: e($ev['triggered_by_email']) ?>
                        </div>
                    <?php else: ?>
                        <div style="margin-top:3px;font-size:.72rem;color:#9aa9ab;">
                            🤖 Action automatique
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

</div>

</div>

<!-- =================== MODAL CHANGER DE PLAN =================== -->
<div class="sub-modal-backdrop" id="modal-change-plan">
    <div class="sub-modal">
        <form method="POST" action="/platform/cabinets/abonnement/change-plan">
            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
            <input type="hidden" name="cabinet_id" value="<?= $cabId ?>">
            <h3>🔄 Changer le plan d'abonnement</h3>

            <div class="field">
                <label>Sélectionnez le nouveau plan *</label>
                <?php foreach ($availablePlans as $p):
                    $isCurrent = (string)$p['slug'] === (string)($cabinet['plan'] ?? '');
                ?>
                <label class="plan-radio <?= $isCurrent ? 'current' : '' ?>">
                    <input type="radio" name="plan_slug" value="<?= e($p['slug']) ?>" <?= $isCurrent ? 'checked' : '' ?> required>
                    <span class="pl-name"><?= e($p['name']) ?> <?php if ($isCurrent): ?><span style="font-size:.7rem;color:#155059;">(actuel)</span><?php endif; ?></span>
                    <span class="pl-price"><?= e(formatMoney((float)$p['price_monthly'])) ?>/mois</span>
                    <div class="pl-detail">
                        <?= (int)$p['max_users'] ?> users · <?= number_format((int)$p['max_storage_mb'],0,',',' ') ?> Mo ·
                        <code style="background:#fff;padding:1px 5px;border-radius:6px;font-size:.7rem;"><?= e($p['slug']) ?></code>
                        <?php if (!in_array($p['slug'], ['starter','pro','enterprise'], true)): ?>
                            <span style="color:#c98a1e;">⚠ Plan custom</span>
                        <?php endif; ?>
                    </div>
                </label>
                <?php endforeach; ?>
            </div>

            <div class="field">
                <label>Date de fin (laisser vide = +1 an)</label>
                <input type="date" name="end_date">
            </div>

            <div class="field">
                <label>Note interne (optionnelle)</label>
                <textarea name="notes" placeholder="Ex: Upgrade suite à demande client le 04/05/2026"></textarea>
            </div>

            <div style="background:#fdf3dd;border:1px solid #f2c14e;color:#c98a1e;padding:9px 12px;border-radius:6px;font-size:.78rem;">
                ℹ️ <strong>Note technique</strong> : la colonne <code>cabinets.plan</code> est un ENUM strict
                <code>starter/pro/enterprise</code>. Les plans custom seront stockés en fallback <code>starter</code>
                mais leurs features et quotas réels viennent du plan via <code>CabinetPlan</code>.
            </div>

            <div class="sub-modal-foot">
                <button type="button" class="btn-action" data-close-modal>Annuler</button>
                <button type="submit" class="btn-action primary">Appliquer le changement</button>
            </div>
        </form>
    </div>
</div>

<!-- =================== MODAL PROLONGER =================== -->
<div class="sub-modal-backdrop" id="modal-extend">
    <div class="sub-modal">
        <form method="POST" action="/platform/cabinets/abonnement/extend">
            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
            <input type="hidden" name="cabinet_id" value="<?= $cabId ?>">
            <h3>⏳ Prolonger <?= $status === 'trial' ? 'la période d\'essai' : 'l\'abonnement' ?></h3>

            <div class="field">
                <label>Nombre de jours à ajouter *</label>
                <div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:8px;">
                    <button type="button" class="btn-action" data-set-days="7">+7j</button>
                    <button type="button" class="btn-action" data-set-days="15">+15j</button>
                    <button type="button" class="btn-action" data-set-days="30">+30j</button>
                    <button type="button" class="btn-action" data-set-days="90">+90j</button>
                    <button type="button" class="btn-action" data-set-days="365">+1 an</button>
                </div>
                <input type="number" name="days" id="extend-days" min="1" max="365" value="30" required>
            </div>

            <div class="field">
                <label>Note interne (optionnelle)</label>
                <textarea name="notes" placeholder="Ex: Geste commercial, paiement à venir, etc."></textarea>
            </div>

            <div class="sub-modal-foot">
                <button type="button" class="btn-action" data-close-modal>Annuler</button>
                <button type="submit" class="btn-action success">Prolonger</button>
            </div>
        </form>
    </div>
</div>

<!-- =================== MODAL FACTURATION MANUELLE =================== -->
<div class="sub-modal-backdrop" id="modal-billed">
    <div class="sub-modal">
        <form method="POST" action="/platform/cabinets/abonnement/mark-billed">
            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
            <input type="hidden" name="cabinet_id" value="<?= $cabId ?>">
            <h3>💵 Marquer facturé manuellement</h3>

            <p style="margin:0 0 14px;color:#7e9094;font-size:.85rem;">
                Enregistre un événement de facturation dans l'historique (utile pour traçabilité quand le paiement
                a été reçu hors plateforme).
            </p>

            <div class="field">
                <label>Montant en MAD *</label>
                <input type="number" name="amount" min="0" step="0.01" placeholder="<?= $currentPlan ? (float)$currentPlan['price_monthly'] : '0' ?>" required>
            </div>

            <div class="field">
                <label>Note (référence facture, méthode, etc.)</label>
                <textarea name="notes" placeholder="Ex: Virement bancaire reçu le 04/05/2026, ref FAC-2026-001"></textarea>
            </div>

            <div class="sub-modal-foot">
                <button type="button" class="btn-action" data-close-modal>Annuler</button>
                <button type="submit" class="btn-action success">Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<!-- =================== MODAL SUSPENDRE =================== -->
<div class="sub-modal-backdrop" id="modal-suspend">
    <div class="sub-modal">
        <form method="POST" action="/platform/cabinets/abonnement/suspend">
            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
            <input type="hidden" name="cabinet_id" value="<?= $cabId ?>">
            <h3>⛔ Suspendre le cabinet</h3>

            <div style="background:#fce9e7;border:1px solid #fce9e7;color:#c0392b;padding:11px 14px;border-radius:10px;margin-bottom:14px;font-size:.85rem;">
                ⚠️ <strong>Attention</strong> : les utilisateurs ne pourront plus se connecter au cabinet.
                Les crons et données restent en place. Réactivable à tout moment.
            </div>

            <div class="field">
                <label>Raison de la suspension *</label>
                <textarea name="reason" placeholder="Ex: Impayé, demande client, fraude détectée..." required></textarea>
            </div>

            <div class="sub-modal-foot">
                <button type="button" class="btn-action" data-close-modal>Annuler</button>
                <button type="submit" class="btn-action warn">Suspendre</button>
            </div>
        </form>
    </div>
</div>

<!-- =================== MODAL RÉSILIER =================== -->
<div class="sub-modal-backdrop" id="modal-cancel">
    <div class="sub-modal">
        <form method="POST" action="/platform/cabinets/abonnement/cancel">
            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
            <input type="hidden" name="cabinet_id" value="<?= $cabId ?>">
            <h3>🛑 Résilier l'abonnement</h3>

            <div style="background:#fce9e7;border:1px solid #fce9e7;color:#c0392b;padding:11px 14px;border-radius:10px;margin-bottom:14px;font-size:.85rem;">
                ⚠️ <strong>Action grave</strong> : le cabinet passe en statut <code>expired</code> immédiatement.
                Les données restent intactes, mais les utilisateurs verront une page "Abonnement expiré".
                Vous pouvez toujours réactiver après.
            </div>

            <div class="field">
                <label>Raison de la résiliation *</label>
                <textarea name="reason" placeholder="Ex: Demande explicite du cabinet, fin de contrat..." required></textarea>
            </div>

            <div class="sub-modal-foot">
                <button type="button" class="btn-action" data-close-modal>Annuler</button>
                <button type="submit" class="btn-action danger" onclick="return confirm('Confirmer la résiliation ?');">Résilier</button>
            </div>
        </form>
    </div>
</div>

<script>
(function(){
'use strict';
const $  = (s, r) => (r||document).querySelector(s);
const $$ = (s, r) => Array.from((r||document).querySelectorAll(s));

// Ouvrir modal
$$('[data-modal]').forEach(btn => {
    btn.addEventListener('click', () => {
        const id = btn.dataset.modal;
        $('#' + id)?.classList.add('show');
    });
});

// Fermer modal
$$('[data-close-modal]').forEach(btn => {
    btn.addEventListener('click', () => {
        btn.closest('.sub-modal-backdrop')?.classList.remove('show');
    });
});

// Clic sur le voile
$$('.sub-modal-backdrop').forEach(bd => {
    bd.addEventListener('click', (e) => {
        if (e.target === bd) bd.classList.remove('show');
    });
});

// Esc
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        $$('.sub-modal-backdrop.show').forEach(m => m.classList.remove('show'));
    }
});

// Boutons +Xj rapides dans la modal Prolonger
$$('[data-set-days]').forEach(btn => {
    btn.addEventListener('click', () => {
        $('#extend-days').value = btn.dataset.setDays;
    });
});
})();
</script>
