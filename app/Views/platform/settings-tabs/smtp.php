<!-- Tab SMTP -->
<h2>✉️ Configuration SMTP (envoi d'emails)</h2>
<div class="panel-subtitle">Serveur d'envoi pour les notifications par email, mots de passe oubliés, etc.</div>

<div class="alert-info">
    💡 <strong>Conseil :</strong> Si vous hébergez chez Infomaniak, utilisez le raccourci ci-dessous pour pré-remplir automatiquement le serveur et le port.
</div>

<form method="POST" action="/platform/settings/smtp-preset-infomaniak" style="margin-bottom:20px;">
    <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
    <button type="submit" class="btn-secondary">🇨🇭 Pré-remplir pour Infomaniak (SSL 465)</button>
</form>

<form method="POST" action="/platform/settings/smtp">
    <input type="hidden" name="_token" value="<?= Csrf::token() ?>">

    <div class="form-row">
        <div>
            <div class="form-label">Activer SMTP</div>
            <div class="form-help">Si désactivé, aucun email ne sera envoyé (seulement notifications in-app)</div>
        </div>
        <div class="form-control">
            <label class="toggle-switch">
                <input type="checkbox" name="smtp_enabled" value="1" <?= ($smtp['smtp_enabled'] ?? '0') === '1' ? 'checked' : '' ?>>
                <span><strong>Activer l'envoi d'emails</strong></span>
            </label>
        </div>
    </div>

    <div class="form-row">
        <div>
            <div class="form-label">Serveur SMTP *</div>
            <div class="form-help">Ex: mail.infomaniak.com, smtp.gmail.com</div>
        </div>
        <div class="form-control">
            <input type="text" name="smtp_host" value="<?= e($smtp['smtp_host'] ?? '') ?>" placeholder="mail.infomaniak.com">
        </div>
    </div>

    <div class="form-row">
        <div>
            <div class="form-label">Port *</div>
            <div class="form-help">465 (SSL), 587 (TLS), 25 (non chiffré)</div>
        </div>
        <div class="form-control">
            <div class="form-inline">
                <input type="number" name="smtp_port" value="<?= e($smtp['smtp_port'] ?? '465') ?>" style="width:100px;">
                <select name="smtp_encryption" style="width:150px;">
                    <option value="ssl" <?= ($smtp['smtp_encryption'] ?? '') === 'ssl' ? 'selected' : '' ?>>SSL (port 465)</option>
                    <option value="tls" <?= ($smtp['smtp_encryption'] ?? '') === 'tls' ? 'selected' : '' ?>>STARTTLS (port 587)</option>
                    <option value="none" <?= ($smtp['smtp_encryption'] ?? '') === 'none' ? 'selected' : '' ?>>Aucun (port 25)</option>
                </select>
            </div>
        </div>
    </div>

    <div class="form-row">
        <div>
            <div class="form-label">Nom d'utilisateur *</div>
            <div class="form-help">Généralement l'adresse email complète</div>
        </div>
        <div class="form-control">
            <input type="text" name="smtp_username" value="<?= e($smtp['smtp_username'] ?? '') ?>" placeholder="no-reply@votre-domaine.com" autocomplete="off">
        </div>
    </div>

    <div class="form-row">
        <div>
            <div class="form-label">Mot de passe *</div>
            <div class="form-help">Le mot de passe de cette adresse email</div>
        </div>
        <div class="form-control">
            <input type="password" name="smtp_password" value="<?= e($smtp['smtp_password_masked'] ?? '') ?>" placeholder="••••••••••" autocomplete="new-password">
            <div class="form-help" style="margin-top:4px;">Laissez tel quel pour conserver l'actuel</div>
        </div>
    </div>

    <div class="form-row">
        <div>
            <div class="form-label">Email expéditeur "From" *</div>
            <div class="form-help">Adresse affichée comme émetteur</div>
        </div>
        <div class="form-control">
            <input type="email" name="smtp_from_email" value="<?= e($smtp['smtp_from_email'] ?? '') ?>" placeholder="no-reply@cabexpert.com">
        </div>
    </div>

    <div class="form-row">
        <div>
            <div class="form-label">Nom expéditeur "From"</div>
            <div class="form-help">Nom affiché avec l'email (ex: "CabExpert")</div>
        </div>
        <div class="form-control">
            <input type="text" name="smtp_from_name" value="<?= e($smtp['smtp_from_name'] ?? 'CabExpert') ?>">
        </div>
    </div>

    <div class="save-bar">
        <button type="submit" class="btn-save">💾 Enregistrer SMTP</button>
    </div>
</form>

<!-- Test SMTP -->
<div style="background:#f4f7f7;padding:20px;border-radius:10px;margin-top:24px;">
    <h3 style="margin:0 0 10px 0;font-size:1rem;color:var(--navy);">🧪 Tester la configuration</h3>
    <p style="color:var(--text-light);font-size:.85rem;margin:0 0 12px 0;">
        Envoie un email de test à l'adresse indiquée pour vérifier que SMTP fonctionne.
    </p>
    <div style="display:flex;gap:10px;flex-wrap:wrap;">
        <input type="email" id="testSmtpEmail" placeholder="Votre email pour recevoir le test" style="flex:1;min-width:250px;padding:9px 12px;border:1px solid #ddd;border-radius:6px;">
        <button type="button" onclick="testSmtp()" id="btnTestSmtp" class="btn-secondary">📤 Envoyer test</button>
    </div>
    <div id="testSmtpResult" style="margin-top:10px;font-size:.88rem;"></div>
</div>

<script>
function testSmtp() {
    const email = document.getElementById('testSmtpEmail').value.trim();
    if (!email) { alert('Saisissez une adresse email'); return; }
    const btn = document.getElementById('btnTestSmtp');
    const res = document.getElementById('testSmtpResult');
    btn.disabled = true;
    btn.textContent = '⏳ Envoi...';
    res.innerHTML = '';

    const body = new URLSearchParams();
    body.append('_token', <?= json_encode(Csrf::token()) ?>);
    body.append('test_email', email);

    fetch('/platform/settings/smtp-test', {
        method: 'POST',
        credentials: 'same-origin',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: body.toString(),
    }).then(r => r.json()).then(d => {
        btn.disabled = false;
        btn.textContent = '📤 Envoyer test';
        if (d.success) {
            res.innerHTML = '<div style="padding:10px;background:#e6f6ef;color:#15663f;border-radius:6px;border-left:4px solid #1f9d6b;">✅ Email envoyé ! Vérifiez votre boîte de réception (et les spams).</div>';
        } else {
            res.innerHTML = '<div style="padding:10px;background:#fce9e7;color:#e0564a;border-radius:6px;border-left:4px solid #e0564a;">❌ ' + (d.error || 'Erreur inconnue') + '</div>';
        }
    }).catch(err => {
        btn.disabled = false;
        btn.textContent = '📤 Envoyer test';
        res.innerHTML = '<div style="padding:10px;background:#fce9e7;color:#e0564a;border-radius:6px;">❌ Erreur réseau</div>';
    });
}
</script>

<!-- ===========================================================
     QUOTA SMTP CENTRAL (CabExpert)
=========================================================== -->
<?php
$quotaPerDay = (int)PlatformSettings::getInt('smtp_global_quota_per_day', 100);

// Stats utilisation par cabinet (aujourd'hui + 7 derniers jours)
$db = Database::getInstance();
try {
    $statsToday = $db->query("
        SELECT
            c.id, c.name,
            COALESCE(SUM(CASE WHEN DATE(el.created_at) = CURDATE()
                         AND el.status IN ('sent','opened','clicked')
                         AND (el.template_type IS NULL OR el.template_type != 'test_smtp')
                         THEN 1 ELSE 0 END), 0) AS today_count,
            COALESCE(SUM(CASE WHEN el.created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
                         AND el.status IN ('sent','opened','clicked')
                         AND (el.template_type IS NULL OR el.template_type != 'test_smtp')
                         THEN 1 ELSE 0 END), 0) AS week_count,
            (SELECT COUNT(*) FROM settings s
                WHERE s.cabinet_id = c.id AND s.setting_key = 'smtp_host' AND s.setting_value != '') AS has_own_smtp
        FROM cabinets c
        LEFT JOIN email_logs el ON el.cabinet_id = c.id
        WHERE c.deleted_at IS NULL
        GROUP BY c.id, c.name
        ORDER BY today_count DESC, c.name
    ")->fetchAll();
} catch (Throwable $e) {
    $statsToday = [];
}
?>

<div style="background:white;border-radius:10px;padding:20px;margin-top:24px;box-shadow:0 1px 2px rgba(0,0,0,.06);">
    <h3 style="margin:0 0 14px;color:var(--navy);font-size:1.1rem;">📊 Quota SMTP partagé</h3>
    <p style="font-size:.88rem;color:#555;margin-bottom:14px;">
        Limite quotidienne d'emails envoyés <strong>par cabinet</strong> via le SMTP partagé.
        Au-delà, le cabinet est invité à configurer son propre serveur SMTP. Cette limite protège la réputation IP du serveur.
    </p>

    <form method="POST" action="/platform/settings/smtp-quota" style="display:flex;gap:10px;align-items:flex-end;margin-bottom:24px;">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
        <div class="fg" style="margin-bottom:0;flex:0 0 200px;">
            <label>Quota par jour, par cabinet</label>
            <input type="number" name="smtp_global_quota_per_day" value="<?= (int)$quotaPerDay ?>" min="0" max="10000">
            <div class="form-help">0 = pas de limite</div>
        </div>
        <button type="submit" class="btn btn-gold">💾 Enregistrer</button>
    </form>

    <h4 style="margin:20px 0 10px;color:var(--navy);font-size:.95rem;">📈 Utilisation par cabinet</h4>
    <table style="width:100%;border-collapse:collapse;font-size:.88rem;">
        <thead>
            <tr style="border-bottom:2px solid #eaf0f0;color:#666;">
                <th style="text-align:left;padding:8px 6px;">Cabinet</th>
                <th style="text-align:center;padding:8px 6px;">SMTP utilisé</th>
                <th style="text-align:right;padding:8px 6px;">Aujourd'hui</th>
                <th style="text-align:right;padding:8px 6px;">7 derniers jours</th>
                <th style="text-align:center;padding:8px 6px;">État</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($statsToday)): ?>
            <tr><td colspan="5" style="text-align:center;padding:20px;color:#888;font-style:italic;">Aucune donnée d'envoi pour le moment.</td></tr>
            <?php else: ?>
                <?php foreach ($statsToday as $row): ?>
                <?php
                $today = (int)$row['today_count'];
                $usage = $quotaPerDay > 0 ? ($today / $quotaPerDay) * 100 : 0;
                $hasOwn = (int)$row['has_own_smtp'] > 0;
                ?>
                <tr style="border-bottom:1px solid #eaf0f0;">
                    <td style="padding:8px 6px;"><strong><?= htmlspecialchars($row['name']) ?></strong></td>
                    <td style="text-align:center;padding:8px 6px;">
                        <?php if ($hasOwn): ?>
                        <span style="background:#fdf3dd;color:#c98a1e;padding:2px 8px;border-radius:6px;font-size:.75rem;font-weight:600;">Propre</span>
                        <?php else: ?>
                        <span style="background:#e6f1f9;color:#155059;padding:2px 8px;border-radius:6px;font-size:.75rem;font-weight:600;">Partagé</span>
                        <?php endif; ?>
                    </td>
                    <td style="text-align:right;padding:8px 6px;font-weight:600;">
                        <?= $today ?> / <?= $quotaPerDay ?: '∞' ?>
                    </td>
                    <td style="text-align:right;padding:8px 6px;color:#666;"><?= (int)$row['week_count'] ?></td>
                    <td style="text-align:center;padding:8px 6px;">
                        <?php if ($hasOwn): ?>
                        <span style="color:#888;font-size:.78rem;">— illimité</span>
                        <?php elseif ($quotaPerDay == 0): ?>
                        <span style="color:#888;font-size:.78rem;">— illimité</span>
                        <?php elseif ($usage >= 100): ?>
                        <span style="background:#fce9e7;color:#b8392f;padding:2px 8px;border-radius:6px;font-size:.75rem;font-weight:600;">🚫 Bloqué</span>
                        <?php elseif ($usage >= 80): ?>
                        <span style="background:#fdf3dd;color:#c98a1e;padding:2px 8px;border-radius:6px;font-size:.75rem;font-weight:600;">⚠️ <?= round($usage) ?>%</span>
                        <?php else: ?>
                        <span style="background:#e6f6ef;color:#15663f;padding:2px 8px;border-radius:6px;font-size:.75rem;font-weight:600;">✅ <?= round($usage) ?>%</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <div style="margin-top:16px;padding:10px 14px;background:#f4f7f7;border-radius:6px;font-size:.82rem;color:#555;">
        💡 <strong>Note :</strong> Les cabinets avec leur propre SMTP ne sont pas limités par ce quota.
        Les emails de test (bouton "Tester la config") ne comptent pas dans le quota.
    </div>
</div>
