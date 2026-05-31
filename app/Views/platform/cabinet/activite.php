<?php
/**
 * Onglet Activité — Lot 5.
 * Variables : $cabinet, $stats, $activeTab, $logins, $actions, $errors, $errorStats, $emailStats
 */
$cabId = (int)$cabinet['id'];
?>

<?php include __DIR__ . '/_header.php'; ?>

<style>
.act-summary {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 12px;
    margin-bottom: 16px;
}
.act-stat {
    background: #fff;
    border-radius: 10px;
    padding: 14px 16px;
    box-shadow: 0 2px 6px rgba(0,0,0,.06);
}
.act-stat .lbl { font-size: .72rem; color: #7e9094; text-transform: uppercase; letter-spacing: .04em; font-weight: 700; margin-bottom: 5px; }
.act-stat .val { font-size: 1.5rem; font-weight: 700; color: #0b2b2f; line-height: 1; }
.act-stat .sub { font-size: .76rem; color: #9aa9ab; margin-top: 3px; }
.act-stat.crit .val { color: #e0564a; }
.act-stat.warn .val { color: #e0a82e; }
.act-stat.ok .val { color: #1f9d6b; }

.act-grid { display: grid; grid-template-columns: 1fr 1.6fr; gap: 16px; }
@media (max-width: 1100px) { .act-grid { grid-template-columns: 1fr; } }

.act-card {
    background: #fff;
    border-radius: 10px;
    padding: 16px 18px;
    box-shadow: 0 2px 6px rgba(0,0,0,.06);
    margin-bottom: 14px;
}
.act-card h3 {
    margin: 0 0 12px;
    color: #155059;
    font-size: 1rem;
    font-weight: 700;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.act-card h3 .count { font-size: .72rem; color: #9aa9ab; font-weight: 500; }

.act-row {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    padding: 9px 0;
    border-bottom: 1px solid #eaf0f0;
    font-size: .85rem;
}
.act-row:last-child { border-bottom: 0; }
.act-row .icn { font-size: 1rem; flex-shrink: 0; margin-top: 1px; }
.act-row .meta { flex: 1; min-width: 0; }
.act-row .top { display: flex; justify-content: space-between; gap: 8px; flex-wrap: wrap; align-items: baseline; }
.act-row .lbl { font-weight: 700; color: #155059; }
.act-row .when { font-size: .72rem; color: #9aa9ab; white-space: nowrap; }
.act-row .desc { font-size: .76rem; color: #7e9094; margin-top: 2px; line-height: 1.45; }

.act-row.error { background: #fce9e7; border-radius: 6px; padding: 9px 10px; margin: 4px -2px; border-bottom: 0; }
.act-row.error.fatal { background: #fce9e7; }
.act-row.error.warning { background: #fdf3dd; }

.act-empty {
    text-align: center;
    padding: 24px 16px;
    color: #9aa9ab;
    font-size: .85rem;
}

.email-bars {
    display: grid;
    grid-template-columns: 1fr 1fr 1fr;
    gap: 8px;
    margin-top: 8px;
}
.email-bars > div {
    text-align: center;
    padding: 9px 6px;
    border-radius:10px;
    font-size: .76rem;
}
.email-bars > div strong { display: block; font-size: 1.3rem; font-weight: 700; line-height: 1; margin-bottom: 3px; }
.email-bars .sent   { background: #e6f6ef; color: #15663f; }
.email-bars .failed { background: #fce9e7; color: #c0392b; }
.email-bars .queued { background: #fdf3dd; color: #c98a1e; }
</style>

<div style="max-width:1400px;">

<!-- Sommaire -->
<div class="act-summary">
    <div class="act-stat">
        <div class="lbl">Logins récents</div>
        <div class="val"><?= count($logins) ?></div>
        <div class="sub">utilisateur(s) connecté(s)</div>
    </div>
    <div class="act-stat">
        <div class="lbl">Actions auditées</div>
        <div class="val"><?= count($actions) ?></div>
        <div class="sub">dernières 50</div>
    </div>
    <div class="act-stat <?= (int)$errorStats['fatal'] > 0 ? 'crit' : ((int)$errorStats['errors'] > 5 ? 'warn' : 'ok') ?>">
        <div class="lbl">Erreurs 7j</div>
        <div class="val"><?= (int)$errorStats['total'] ?></div>
        <div class="sub">
            <?php if ((int)$errorStats['fatal'] > 0): ?>
                <span style="color:#e0564a;font-weight:600;"><?= (int)$errorStats['fatal'] ?> fatal</span> ·
            <?php endif; ?>
            <?= (int)$errorStats['last_24h'] ?> sur 24h
        </div>
    </div>
    <div class="act-stat <?= (int)$emailStats['failed'] > 5 ? 'warn' : 'ok' ?>">
        <div class="lbl">Emails 30j</div>
        <div class="val"><?= (int)$emailStats['total'] ?></div>
        <div class="sub">
            <?php if ((int)$emailStats['failed'] > 0): ?>
                <span style="color:#e0564a;font-weight:600;"><?= (int)$emailStats['failed'] ?> échec(s)</span>
            <?php else: ?>
                tous envoyés ✓
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="act-grid">

    <!-- Colonne gauche -->
    <div>
        <!-- Derniers logins -->
        <div class="act-card">
            <h3>👥 Derniers logins<span class="count"><?= count($logins) ?></span></h3>
            <?php if (empty($logins)): ?>
            <div class="act-empty">Aucun login enregistré.</div>
            <?php else: ?>
            <?php foreach ($logins as $u):
                $name = trim((string)($u['first_name'] ?? '') . ' ' . (string)($u['last_name'] ?? ''));
                $name = $name !== '' ? $name : (string)($u['email'] ?? '');
            ?>
            <div class="act-row">
                <span class="icn">🔓</span>
                <div class="meta">
                    <div class="top">
                        <span class="lbl"><?= e($name) ?></span>
                        <span class="when"><?= e(formatDateTime($u['last_login_at'])) ?></span>
                    </div>
                    <div class="desc"><?= e((string)($u['email'] ?? '')) ?></div>
                </div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Stats emails -->
        <div class="act-card">
            <h3>📧 Emails (30 derniers jours)</h3>
            <?php if ((int)$emailStats['total'] === 0): ?>
            <div class="act-empty">Aucun email envoyé sur la période.</div>
            <?php else: ?>
            <div class="email-bars">
                <div class="sent">
                    <strong><?= (int)$emailStats['sent'] ?></strong>
                    Envoyés
                </div>
                <div class="failed">
                    <strong><?= (int)$emailStats['failed'] ?></strong>
                    Échecs
                </div>
                <div class="queued">
                    <strong><?= (int)$emailStats['queued'] ?></strong>
                    En attente
                </div>
            </div>
            <?php
              $total = max(1, (int)$emailStats['total']);
              $rate = round((int)$emailStats['sent'] * 100 / $total, 1);
            ?>
            <div style="margin-top:10px;font-size:.78rem;color:#7e9094;text-align:center;">
                Taux de succès : <strong style="color:<?= $rate >= 95 ? '#1f9d6b' : ($rate >= 80 ? '#e0a82e' : '#e0564a') ?>;">
                    <?= number_format($rate, 1, ',', ' ') ?>%
                </strong>
            </div>
            <?php endif; ?>
        </div>

        <!-- Erreurs récentes -->
        <div class="act-card">
            <h3>🚨 Erreurs récentes<span class="count">7 derniers jours</span></h3>
            <?php if (empty($errors)): ?>
            <div class="act-empty">
                <div style="font-size:1.6rem;margin-bottom:5px;">✅</div>
                Aucune erreur récente.
            </div>
            <?php else: ?>
            <?php foreach (array_slice($errors, 0, 8) as $err):
                $level = (string)($err['level'] ?? 'error');
                $cls = in_array($level, ['fatal','critical'], true) ? 'fatal' : ($level === 'warning' ? 'warning' : '');
            ?>
            <div class="act-row error <?= e($cls) ?>">
                <span class="icn"><?= $level === 'fatal' ? '🔴' : ($level === 'warning' ? '🟡' : '⚠️') ?></span>
                <div class="meta">
                    <div class="top">
                        <span class="lbl" style="color:<?= $cls === 'fatal' ? '#c0392b' : '#c98a1e' ?>;">
                            <?= e((string)($err['error_type'] ?? $level)) ?>
                        </span>
                        <span class="when"><?= e(formatDateTime($err['created_at'])) ?></span>
                    </div>
                    <div class="desc"><?= e(mb_substr((string)$err['message'], 0, 200)) ?></div>
                    <?php if (!empty($err['file'])): ?>
                    <div style="font-size:.7rem;color:#9aa9ab;margin-top:3px;font-family:monospace;">
                        <?= e(basename((string)$err['file'])) ?>:<?= (int)($err['line'] ?? 0) ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
            <?php if (count($errors) > 8): ?>
            <div style="text-align:center;margin-top:10px;">
                <a href="/platform/errors" style="color:#155059;font-size:.82rem;font-weight:600;">→ Voir toutes les erreurs (<?= count($errors) ?>)</a>
            </div>
            <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Colonne droite : actions auditées -->
    <div class="act-card">
        <h3>📜 Actions auditées<span class="count">dernières <?= count($actions) ?></span></h3>
        <?php if (empty($actions)): ?>
        <div class="act-empty">Aucune action auditée pour ce cabinet.</div>
        <?php else: ?>
        <?php foreach ($actions as $a):
            $action = (string)($a['action'] ?? '');
            $icon = CabinetActivity::auditIcon($action);
            $userName = trim((string)($a['user_name'] ?? ''));
            $userEmail = (string)($a['user_email'] ?? '');
            $userDisplay = $userName !== '' ? $userName : ($userEmail ?: 'Système');
        ?>
        <div class="act-row">
            <span class="icn"><?= e($icon) ?></span>
            <div class="meta">
                <div class="top">
                    <span class="lbl"><?= e($action) ?></span>
                    <span class="when"><?= e(formatDateTime($a['created_at'])) ?></span>
                </div>
                <div class="desc">
                    👤 <?= e($userDisplay) ?>
                    <?php if (!empty($a['entity_type']) && !empty($a['entity_id'])): ?>
                        · 🎯 <?= e((string)$a['entity_type']) ?>#<?= (int)$a['entity_id'] ?>
                    <?php endif; ?>
                    <?php if (!empty($a['ip_address'])): ?>
                        · 🌐 <code style="font-size:.7rem;background:#eaf0f0;padding:1px 5px;border-radius:6px;"><?= e((string)$a['ip_address']) ?></code>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>

</div>

</div>
