<?php /** @var array $errors */ /** @var array $stats */ ?>
<style>
.err-stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; margin-bottom: 18px; }
.err-stat { background: white; padding: 16px; border-radius:10px; box-shadow: 0 1px 2px rgba(0,0,0,.05); border-left: 4px solid var(--gold); }
.err-stat.danger { border-left-color: #e0564a; }
.err-stat.warn { border-left-color: #e0a82e; }
.err-stat.ok { border-left-color: #1f9d6b; }
.err-stat .v { font-size: 1.6rem; font-weight: 700; color: var(--navy); }
.err-stat .l { font-size: .82rem; color: #888; margin-top: 4px; }

.err-table { background: white; border-radius:10px; overflow: hidden; box-shadow: 0 1px 2px rgba(0,0,0,.05); }
.err-table table { width: 100%; border-collapse: collapse; }
.err-table th { background: #f4f7f7; padding: 10px 12px; text-align: left; font-size: .78rem; text-transform: uppercase; color: #666; font-weight: 600; letter-spacing: .3px; }
.err-table td { padding: 12px; border-top: 1px solid #eaf0f0; font-size: .88rem; }
.err-table tr:hover td { background: #f4f7f7; }
.err-table tr.unseen td { background: #fdf3dd; }
.err-table tr.unseen td:first-child { border-left: 3px solid #e0a82e; }
.err-row-msg { font-weight: 600; color: var(--navy); }
.err-row-meta { font-size: .78rem; color: #888; margin-top: 3px; }

.lvl-badge { display: inline-block; padding: 2px 8px; border-radius:6px; font-size: .72rem; font-weight: 600; text-transform: uppercase; }
.lvl-notice { background: #e6f1f9; color: #2d7fb8; }
.lvl-warning { background: #fdf3dd; color: #c98a1e; }
.lvl-deprecated { background: #f0e7f6; color: #8e4fb8; }
.lvl-error { background: #fce9e7; color: #e0564a; }
.lvl-fatal { background: #fce9e7; color: #e0564a; font-weight: 700; }
.lvl-exception { background: #f6e3ee; color: #a8447a; font-weight: 700; }
.lvl-critical { background: #e0564a; color: white; font-weight: 700; }

.err-filters { background: white; padding: 14px; border-radius:10px; margin-bottom: 14px; display: flex; gap: 10px; flex-wrap: wrap; align-items: center; box-shadow: 0 1px 2px rgba(0,0,0,.05); }
.err-filters input, .err-filters select { padding: 7px 10px; border: 1px solid #ddd; border-radius:6px; font-size: .88rem; }
.err-filters input[name="search"] { flex: 1; min-width: 200px; }

.err-distrib { background: white; padding: 12px 16px; border-radius:10px; margin-bottom: 14px; display: flex; gap: 18px; flex-wrap: wrap; align-items: center; box-shadow: 0 1px 2px rgba(0,0,0,.05); font-size: .85rem; }
.err-distrib span { display: inline-flex; align-items: center; gap: 6px; }
</style>

<div class="bc">
    <a href="/platform/dashboard">🏠 Plateforme</a><span class="sep">/</span><span class="cur">Journal d'erreurs</span>
</div>

<h2 style="color:var(--navy);margin:14px 0 6px;">📋 Journal d'erreurs</h2>
<p style="color:#888;margin:0 0 14px;">Capture automatique de toutes les erreurs runtime de l'application.</p>

<!-- Stats -->
<div class="err-stats">
    <div class="err-stat <?= ((int)($stats['critical_unresolved'] ?? 0) > 0) ? 'danger' : 'ok' ?>">
        <div class="v"><?= (int)($stats['critical_unresolved'] ?? 0) ?></div>
        <div class="l">Erreurs critiques non résolues</div>
    </div>
    <div class="err-stat warn">
        <div class="v"><?= (int)($stats['unresolved'] ?? 0) ?></div>
        <div class="l">Total non résolues</div>
    </div>
    <div class="err-stat">
        <div class="v"><?= (int)($stats['last_24h'] ?? 0) ?></div>
        <div class="l">Dernières 24h</div>
    </div>
    <div class="err-stat <?= ((int)($stats['last_1h'] ?? 0) > 5) ? 'warn' : '' ?>">
        <div class="v"><?= (int)($stats['last_1h'] ?? 0) ?></div>
        <div class="l">Dernière heure</div>
    </div>
</div>

<!-- Distribution par niveau -->
<?php if (!empty($byLevel)): ?>
<div class="err-distrib">
    <strong>Distribution :</strong>
    <?php foreach ($byLevel as $lvl): ?>
    <span><span class="lvl-badge lvl-<?= e((string)($lvl['level'] ?? '')) ?>"><?= e((string)($lvl['level'] ?? '')) ?></span> <?= (int)$lvl['cnt'] ?></span>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- Filtres -->
<form method="GET" action="/platform/errors" class="err-filters">
    <input type="text" name="search" value="<?= e($search ?? '') ?>" placeholder="Recherche message, URL, fichier...">

    <select name="level">
        <option value="">— Tous niveaux —</option>
        <?php foreach (['critical','fatal','exception','error','warning','deprecated','notice'] as $lvl): ?>
        <option value="<?= $lvl ?>" <?= ($level ?? '') === $lvl ? 'selected' : '' ?>><?= ucfirst($lvl) ?></option>
        <?php endforeach; ?>
    </select>

    <select name="resolved">
        <option value="unresolved" <?= ($resolved ?? '') === 'unresolved' ? 'selected' : '' ?>>Non résolues</option>
        <option value="resolved" <?= ($resolved ?? '') === 'resolved' ? 'selected' : '' ?>>Résolues</option>
        <option value="all" <?= ($resolved ?? '') === 'all' ? 'selected' : '' ?>>Toutes</option>
    </select>

    <select name="cabinet_id">
        <option value="0">— Tous cabinets —</option>
        <?php foreach ($cabinets ?? [] as $c): ?>
        <option value="<?= (int)$c['id'] ?>" <?= ($cabinetId ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= e((string)($c['name'] ?? '')) ?></option>
        <?php endforeach; ?>
    </select>

    <button type="submit" class="btn btn-navy">Filtrer</button>
    <a href="/platform/errors" class="btn btn-out">Reset</a>

    <span style="margin-left:auto;display:flex;gap:8px;">
        <button type="button" class="btn btn-out" data-modal="m-settings">⚙️ Réglages</button>
        <form method="POST" action="/platform/errors/bulk-seen" style="display:inline;" onsubmit="return confirm('Marquer toutes les erreurs comme vues ?');">
            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
            <button type="submit" class="btn btn-out">👁️ Tout vu</button>
        </form>
    </span>
</form>

<!-- Tableau -->
<div class="err-table">
    <table>
        <thead>
            <tr>
                <th>Niveau</th>
                <th>Message</th>
                <th>URL</th>
                <th>Date</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($errors)): ?>
            <tr><td colspan="5" style="text-align:center;padding:40px;color:#888;">
                <?= ($resolved ?? '') === 'unresolved' ? '✨ Aucune erreur non résolue.' : 'Aucune erreur trouvée.' ?>
            </td></tr>
            <?php else: ?>
                <?php foreach ($errors as $err): ?>
                <tr class="<?= empty($err['seen_at']) ? 'unseen' : '' ?>">
                    <td><span class="lvl-badge lvl-<?= e((string)($err['level'] ?? '')) ?>"><?= e((string)($err['level'] ?? '')) ?></span></td>
                    <td>
                        <div class="err-row-msg"><?= e(mb_substr($err['message'], 0, 120)) ?><?= mb_strlen($err['message']) > 120 ? '…' : '' ?></div>
                        <div class="err-row-meta">
                            <?= e(basename($err['file'] ?? '?')) ?>:<?= (int)($err['line'] ?? 0) ?>
                            <?php if (!empty($err['error_type'])): ?>
                                · <?= e((string)($err['error_type'] ?? '')) ?>
                            <?php endif; ?>
                            <?php if (!empty($err['cabinet_name'])): ?>
                                · 🏢 <?= e((string)($err['cabinet_name'] ?? '')) ?>
                            <?php endif; ?>
                            <?php if (!empty($err['user_email'])): ?>
                                · 👤 <?= e((string)($err['user_email'] ?? '')) ?>
                            <?php endif; ?>
                            <?php if (!empty($err['email_sent'])): ?>
                                · ✉️
                            <?php endif; ?>
                        </div>
                    </td>
                    <td style="font-family:monospace;font-size:.8rem;color:#666;max-width:240px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                        <?= e($err['method'] ?? '') ?> <?= e($err['url'] ?? '—') ?>
                    </td>
                    <td style="white-space:nowrap;font-size:.82rem;color:#888;">
                        <?= formatDateTime($err['created_at']) ?>
                    </td>
                    <td style="white-space:nowrap;">
                        <a href="/platform/errors/show?id=<?= (int)$err['id'] ?>" class="btn btn-xs btn-out">Voir</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Pagination -->
<?php if (($totalPages ?? 1) > 1): ?>
<div style="display:flex;justify-content:center;gap:6px;margin-top:18px;">
    <?php $qs = $_GET; for ($p = 1; $p <= $totalPages; $p++): $qs['page'] = $p; ?>
    <a href="?<?= http_build_query($qs) ?>" style="padding:6px 12px;border:1px solid #ddd;border-radius:6px;text-decoration:none;color:<?= $p == ($page ?? 1) ? 'white' : '#333' ?>;background:<?= $p == ($page ?? 1) ? 'var(--navy)' : 'white' ?>;"><?= $p ?></a>
    <?php endfor; ?>
</div>
<?php endif; ?>

<!-- Modale Réglages -->
<div class="moverlay" id="m-settings">
    <div class="modal modal-lg">
        <div class="mh">
            <h3>⚙️ Réglages du logger d'erreurs</h3>
            <button class="close">×</button>
        </div>
        <form method="POST" action="/platform/errors/settings">
            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
            <div class="mb">
                <?php
                // Charger les settings du groupe 'errors'
                $db = Database::getInstance();
                $stmtSet = $db->query("SELECT setting_key, setting_value FROM settings WHERE cabinet_id = 0 AND `group` = 'errors'");
                $errSettings = [];
                foreach ($stmtSet->fetchAll() as $r) {
                    $errSettings[$r['setting_key']] = $r['setting_value'];
                }
                $logLevel       = $errSettings['log_level']                    ?? 'all';
                $emailEnabled   = ($errSettings['email_alerts_enabled']       ?? '1') === '1';
                $emailRecipient = $errSettings['email_alert_recipient']        ?? '';
                $throttle       = (int)($errSettings['email_alert_throttle_minutes'] ?? 15);
                $purgeDays      = (int)($errSettings['auto_purge_days']        ?? 30);
                ?>

                <div class="fg">
                    <label>Niveau de log</label>
                    <select name="log_level">
                        <option value="all" <?= $logLevel === 'all' ? 'selected' : '' ?>>Tout (notice, warning, deprecated, error...)</option>
                        <option value="critical" <?= $logLevel === 'critical' ? 'selected' : '' ?>>Critique uniquement (error, fatal, exception)</option>
                        <option value="off" <?= $logLevel === 'off' ? 'selected' : '' ?>>Désactivé</option>
                    </select>
                </div>

                <div class="fg">
                    <label>
                        <input type="checkbox" name="email_alerts_enabled" value="1" <?= $emailEnabled ? 'checked' : '' ?>>
                        Activer les alertes email pour les erreurs critiques
                    </label>
                </div>

                <div class="fg">
                    <label>Destinataire des alertes (vide = super admin)</label>
                    <input type="email" name="email_alert_recipient" value="<?= e($emailRecipient) ?>" placeholder="ton-email@example.com">
                </div>

                <div class="form-row">
                    <div class="fg">
                        <label>Délai anti-spam (minutes)</label>
                        <input type="number" name="email_alert_throttle_minutes" value="<?= $throttle ?>" min="1" max="1440">
                        <div class="help">Pas plus d'1 alerte / X minutes pour la même erreur</div>
                    </div>
                    <div class="fg">
                        <label>Auto-purge après (jours)</label>
                        <input type="number" name="auto_purge_days" value="<?= $purgeDays ?>" min="1" max="365">
                        <div class="help">Erreurs résolues supprimées après X jours</div>
                    </div>
                </div>

                <hr>

                <h4>🧪 Tester le logger</h4>
                <p style="font-size:.85rem;color:#666;">Déclenche une erreur volontaire pour vérifier que la chaîne fonctionne.</p>
                <div style="display:flex;gap:6px;flex-wrap:wrap;">
                    <?php foreach (['notice', 'warning', 'deprecated', 'error', 'exception', 'manual'] as $type): ?>
                    <form method="POST" action="/platform/errors/test" style="display:inline;">
                        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                        <input type="hidden" name="type" value="<?= $type ?>">
                        <button type="submit" class="btn btn-xs btn-out">Test <?= $type ?></button>
                    </form>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="mf">
                <button type="button" class="btn btn-out" data-close-modal>Annuler</button>
                <button type="submit" class="btn btn-navy">💾 Sauvegarder</button>
            </div>
        </form>
    </div>
</div>
