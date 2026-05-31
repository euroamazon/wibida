<?php
/**
 * Onglet Santé & Diagnostic — Lot 6.
 * Variables : $cabinet, $stats, $activeTab, $health, $summary, $usage, $quotas,
 *             $errorStats, $emailStats, $cronRuns
 */
$cabId = (int)$cabinet['id'];

$scoreColor = match($health['level']) {
    'excellent' => '#1f9d6b',
    'good'      => '#1f9d6b',
    'warning'   => '#e0a82e',
    'critical'  => '#e0564a',
    default     => '#9aa9ab',
};
$scoreLabel = match($health['level']) {
    'excellent' => 'Excellent',
    'good'      => 'Bon',
    'warning'   => 'À surveiller',
    'critical'  => 'Critique',
    default     => 'Inconnu',
};

// Calcul ancienneté du cabinet
$ageDays = null;
if (!empty($summary['first_user_at'])) {
    $ageDays = (int)floor((time() - strtotime($summary['first_user_at'])) / 86400);
}
?>

<?php include __DIR__ . '/_header.php'; ?>

<style>
.sa-grid { display: grid; grid-template-columns: 380px 1fr; gap: 16px; align-items: start; }
@media (max-width: 1100px) { .sa-grid { grid-template-columns: 1fr; } }

/* Score gauge */
.sa-score-card {
    background: #fff;
    border-radius:14px;
    padding: 24px;
    box-shadow: 0 2px 6px rgba(0,0,0,.06);
    text-align: center;
    margin-bottom: 14px;
}
.sa-gauge {
    position: relative;
    width: 200px;
    height: 200px;
    margin: 0 auto 14px;
}
.sa-gauge svg { transform: rotate(-90deg); }
.sa-gauge .gauge-bg { fill: none; stroke: #eaf0f0; stroke-width: 14; }
.sa-gauge .gauge-fill { fill: none; stroke-width: 14; stroke-linecap: round; transition: stroke-dasharray .8s cubic-bezier(.4,0,.2,1); }
.sa-gauge .gauge-text {
    position: absolute;
    inset: 0;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
}
.sa-gauge .gauge-num { font-size: 3rem; font-weight: 700; line-height: 1; }
.sa-gauge .gauge-lbl { font-size: .85rem; color: #7e9094; font-weight: 600; margin-top: 4px; }

.sa-checks { background: #fff; border-radius: 10px; padding: 14px 18px; box-shadow: 0 2px 6px rgba(0,0,0,.06); }
.sa-checks h4 { margin: 0 0 10px; color: #155059; font-size: .95rem; font-weight: 700; }
.sa-check {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 7px 0;
    border-bottom: 1px solid #eaf0f0;
    font-size: .85rem;
}
.sa-check:last-child { border-bottom: 0; }
.sa-check .ic { width: 20px; flex-shrink: 0; text-align: center; }
.sa-check.ok       .ic::before { content: '✅'; }
.sa-check.warning  .ic::before { content: '⚠️'; }
.sa-check.critical .ic::before { content: '🔴'; }
.sa-check.info     .ic::before { content: 'ℹ️'; }

/* Right column */
.sa-card {
    background: #fff;
    border-radius: 10px;
    padding: 16px 18px;
    box-shadow: 0 2px 6px rgba(0,0,0,.06);
    margin-bottom: 14px;
}
.sa-card h3 { margin: 0 0 12px; color: #155059; font-size: 1.02rem; font-weight: 700; }

.sa-metrics {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
    gap: 10px;
}
.sa-metric {
    background: #f4f7f7;
    border-radius:10px;
    padding: 12px 14px;
}
.sa-metric .lbl { font-size: .7rem; color: #7e9094; text-transform: uppercase; letter-spacing: .04em; font-weight: 700; }
.sa-metric .val { font-size: 1.4rem; font-weight: 700; color: #0b2b2f; line-height: 1; margin-top: 5px; }
.sa-metric .sub { font-size: .72rem; color: #9aa9ab; margin-top: 3px; }

.sa-table { width: 100%; border-collapse: collapse; font-size: .85rem; }
.sa-table th { text-align: left; padding: 8px 10px; background: #eaf0f0; color: #5a6b6e; font-size: .72rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; }
.sa-table td { padding: 9px 10px; border-bottom: 1px solid #eaf0f0; }
.sa-table tr:last-child td { border-bottom: 0; }
.sa-table .succ { color: #1f9d6b; font-weight: 700; }
.sa-table .fail { color: #e0564a; font-weight: 700; }

.sa-actions { display: flex; flex-wrap: wrap; gap: 8px; }
.sa-action-btn {
    padding: 8px 14px;
    background: #fff;
    border: 1px solid #b6c4c4;
    border-radius:10px;
    color: #5a6b6e;
    font-size: .85rem;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
}
.sa-action-btn:hover { background: #eaf0f0; color: #155059; }

.sa-info-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 8px 16px;
    font-size: .85rem;
}
.sa-info-grid .lbl { color: #7e9094; }
.sa-info-grid .val { font-weight: 600; color: #0b2b2f; text-align: right; }
</style>

<div style="max-width:1400px;">

<div class="sa-grid">

    <!-- Colonne gauche : score santé + checks -->
    <div>
        <div class="sa-score-card">
            <h3 style="margin:0 0 8px;color:#155059;font-size:1rem;font-weight:700;">🩺 Score de santé</h3>

            <?php
              $circumference = 2 * M_PI * 90;
              $offset = $circumference - ($circumference * (int)$health['score'] / 100);
            ?>
            <div class="sa-gauge">
                <svg viewBox="0 0 200 200" width="200" height="200">
                    <circle class="gauge-bg" cx="100" cy="100" r="90"></circle>
                    <circle class="gauge-fill" cx="100" cy="100" r="90"
                            stroke="<?= e($scoreColor) ?>"
                            stroke-dasharray="<?= ($circumference - $offset) ?> <?= $circumference ?>"></circle>
                </svg>
                <div class="gauge-text">
                    <div class="gauge-num" style="color:<?= e($scoreColor) ?>;"><?= (int)$health['score'] ?></div>
                    <div class="gauge-lbl">/ 100</div>
                </div>
            </div>

            <div style="font-size:1.1rem;font-weight:700;color:<?= e($scoreColor) ?>;margin-bottom:4px;">
                <?= e($scoreLabel) ?>
            </div>
            <div style="font-size:.78rem;color:#7e9094;">
                Calculé sur l'activité, les erreurs, les emails et les quotas.
            </div>
        </div>

        <div class="sa-checks">
            <h4>📋 Détail des vérifications</h4>
            <?php foreach ($health['checks'] as $check): ?>
            <div class="sa-check <?= e($check['status']) ?>">
                <span class="ic"></span>
                <span style="flex:1;"><?= e($check['label']) ?></span>
                <?php if ((int)$check['penalty'] > 0): ?>
                    <span style="font-size:.72rem;color:#e0564a;font-weight:600;">-<?= (int)$check['penalty'] ?></span>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Colonne droite : informations détaillées -->
    <div>
        <!-- Métriques clés -->
        <div class="sa-card">
            <h3>📊 Métriques clés</h3>
            <div class="sa-metrics">
                <div class="sa-metric">
                    <div class="lbl">Utilisateurs</div>
                    <div class="val"><?= (int)$summary['users_active'] ?></div>
                    <div class="sub">/ <?= (int)$summary['users_total'] ?> total</div>
                </div>
                <div class="sa-metric">
                    <div class="lbl">Clients</div>
                    <div class="val"><?= (int)$summary['clients_active'] ?></div>
                    <div class="sub">actifs</div>
                </div>
                <div class="sa-metric">
                    <div class="lbl">Documents</div>
                    <div class="val"><?= number_format((int)$summary['documents_count'], 0, ',', ' ') ?></div>
                    <div class="sub"><?= (int)$summary['storage_mb'] ?> Mo</div>
                </div>
                <div class="sa-metric">
                    <div class="lbl">Factures</div>
                    <div class="val"><?= (int)$summary['invoices_total'] ?></div>
                    <div class="sub">
                        <?php if ((int)$summary['invoices_unpaid'] > 0): ?>
                            <span style="color:#e0a82e;"><?= (int)$summary['invoices_unpaid'] ?> impayées</span>
                        <?php else: ?>
                            tout payé ✓
                        <?php endif; ?>
                    </div>
                </div>
                <div class="sa-metric">
                    <div class="lbl">Erreurs 7j</div>
                    <div class="val" style="color:<?= (int)$errorStats['fatal'] > 0 ? '#e0564a' : ((int)$errorStats['errors'] > 5 ? '#e0a82e' : '#1f9d6b') ?>;">
                        <?= (int)$errorStats['total'] ?>
                    </div>
                    <div class="sub">
                        <?php if ((int)$errorStats['fatal'] > 0): ?>
                            <?= (int)$errorStats['fatal'] ?> fatal(s)
                        <?php else: ?>
                            <?= (int)$errorStats['last_24h'] ?> sur 24h
                        <?php endif; ?>
                    </div>
                </div>
                <div class="sa-metric">
                    <div class="lbl">Emails 30j</div>
                    <div class="val"><?= (int)$emailStats['total'] ?></div>
                    <div class="sub">
                        <?php if ((int)$emailStats['failed'] > 0): ?>
                            <span style="color:#e0564a;"><?= (int)$emailStats['failed'] ?> échec(s)</span>
                        <?php else: ?>
                            tous envoyés ✓
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Informations diverses -->
        <div class="sa-card">
            <h3>ℹ️ Informations</h3>
            <div class="sa-info-grid">
                <span class="lbl">Cabinet ID</span>
                <span class="val">#<?= $cabId ?></span>

                <span class="lbl">Slug</span>
                <span class="val"><code style="background:#eaf0f0;padding:1px 6px;border-radius:6px;"><?= e((string)($cabinet['slug'] ?? '—')) ?></code></span>

                <span class="lbl">Plan actuel</span>
                <span class="val"><?= e(ucfirst((string)($cabinet['plan'] ?? 'starter'))) ?></span>

                <span class="lbl">Statut</span>
                <span class="val"><?= e(ucfirst((string)($cabinet['status'] ?? '—'))) ?></span>

                <span class="lbl">Créé le</span>
                <span class="val"><?= !empty($cabinet['created_at']) ? e(formatDateTime($cabinet['created_at'])) : '—' ?></span>

                <span class="lbl">Premier user</span>
                <span class="val">
                    <?= !empty($summary['first_user_at']) ? e(formatDateTime($summary['first_user_at'])) : '—' ?>
                    <?php if ($ageDays !== null): ?>
                        <span style="color:#9aa9ab;font-size:.78rem;">(<?= $ageDays ?>j)</span>
                    <?php endif; ?>
                </span>

                <span class="lbl">Dernier login</span>
                <span class="val"><?= !empty($summary['last_login_at']) ? e(formatDateTime($summary['last_login_at'])) : '—' ?></span>

                <span class="lbl">Dernière action</span>
                <span class="val"><?= !empty($summary['last_audit_at']) ? e(formatDateTime($summary['last_audit_at'])) : '—' ?></span>
            </div>
        </div>

        <!-- Crons récents (global super admin) -->
        <div class="sa-card">
            <h3>⚙️ Crons récents (plateforme)</h3>
            <?php if (empty($cronRuns)): ?>
            <p style="color:#9aa9ab;font-size:.85rem;text-align:center;padding:14px 0;">
                Aucun cron exécuté récemment.
            </p>
            <?php else: ?>
            <table class="sa-table">
                <thead>
                <tr>
                    <th>Nom</th>
                    <th>Exécuté</th>
                    <th>Statut</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($cronRuns as $cr):
                    $success = !empty($cr['success']);
                ?>
                <tr>
                    <td><code style="background:#eaf0f0;padding:1px 6px;border-radius:6px;font-size:.78rem;"><?= e((string)$cr['cron_name']) ?></code></td>
                    <td><?= !empty($cr['started_at']) ? e(formatDateTime($cr['started_at'])) : '—' ?></td>
                    <td>
                        <?php if ($success): ?>
                            <span class="succ">✓ OK</span>
                        <?php else: ?>
                            <span class="fail">✗ Échec</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>

        <!-- Actions diagnostic -->
        <div class="sa-card">
            <h3>🛠️ Actions diagnostic</h3>
            <div class="sa-actions">
                <form method="POST" action="/platform/cabinets/sante/clear-cache" style="margin:0;">
                    <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                    <input type="hidden" name="cabinet_id" value="<?= $cabId ?>">
                    <button type="submit" class="sa-action-btn" title="Force la relecture du plan/features depuis la BDD">
                        ♻️ Vider cache CabinetPlan
                    </button>
                </form>
                <form method="POST" action="/platform/cabinets/quotas/snapshot" style="margin:0;">
                    <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                    <input type="hidden" name="cabinet_id" value="<?= $cabId ?>">
                    <button type="submit" class="sa-action-btn">
                        📸 Snapshot d'usage maintenant
                    </button>
                </form>
                <a href="/platform/cabinets/access?id=<?= $cabId ?>" class="sa-action-btn">
                    ⚡ Se connecter au cabinet
                </a>
                <a href="/platform/errors" class="sa-action-btn">
                    🔍 Voir toutes les erreurs
                </a>
                <a href="/platform/cabinets/debug?id=<?= $cabId ?>" class="sa-action-btn" target="_blank">
                    🔬 Mode debug
                </a>
            </div>
        </div>
    </div>

</div>

</div>
