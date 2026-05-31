<!-- Page de test des paramétrages -->
<style>
    .test-card { background:#fff;border-radius:14px;padding:20px 24px;box-shadow:0 2px 6px rgba(0,0,0,.05);margin-bottom:16px; }
    .test-card h3 { margin:0 0 6px 0;font-size:1.05rem;color:var(--navy); }
    .test-card .desc { color:var(--text-light);font-size:.85rem;margin-bottom:14px; }
    .test-status { display:inline-block;padding:4px 12px;border-radius:14px;font-size:.78rem;font-weight:600; }
    .ok { background:#e6f6ef;color:#15663f; }
    .ko { background:#fdf3dd;color:#c98a1e; }
    .test-actions { display:flex;gap:8px;flex-wrap:wrap;align-items:center; }
    .test-input { padding:9px 12px;border:1px solid #ddd;border-radius:6px;font-size:.88rem;flex:1;min-width:200px; }
    .btn-test { padding:9px 18px;background:#155059;color:#fff;border:0;border-radius:6px;cursor:pointer;font-size:.85rem;font-weight:600; }
    .btn-test:hover { background:#155059; }
    .btn-test:disabled { background:#888;cursor:wait; }
    .test-result { margin-top:10px;padding:8px 12px;border-radius:6px;font-size:.85rem; }
    .result-ok { background:#e6f6ef;color:#15663f;border-left:3px solid #1f9d6b; }
    .result-ko { background:#fce9e7;color:#e0564a;border-left:3px solid #e0564a; }
</style>

<div style="padding:20px;max-width:1100px;margin:0 auto;">

<!-- Header -->
<div style="background:linear-gradient(135deg,var(--navy),#155059);color:#fff;padding:24px 28px;border-radius:14px;margin-bottom:24px;">
    <h1 style="color:#fff;margin:0 0 6px 0;">🧪 Tests des paramétrages</h1>
    <p style="color:rgba(255,255,255,.85);margin:0;font-size:.92rem;">Vérification rapide que chaque configuration est bien branchée et fonctionnelle.</p>
</div>

<a href="/platform/settings" style="display:inline-block;margin-bottom:20px;color:var(--navy);text-decoration:none;font-size:.88rem;">← Retour aux paramètres</a>

<!-- 1. SMTP -->
<div class="test-card">
    <h3>✉️ Test SMTP (envoi email)</h3>
    <div class="desc">
        Statut : <?php if ($smtpOk): ?><span class="test-status ok">✅ Configuré</span><?php else: ?><span class="test-status ko">⚪ Non configuré</span><?php endif; ?>
        <?php if (!$smtpOk): ?><br><a href="/platform/settings?tab=smtp" style="color:var(--gold);">→ Configurer SMTP</a><?php endif; ?>
    </div>
    <div class="test-actions">
        <input type="email" id="smtpEmail" class="test-input" placeholder="Votre email pour recevoir le test">
        <button class="btn-test" onclick="testAction('smtp', {email: document.getElementById('smtpEmail').value})">📤 Envoyer email test</button>
    </div>
    <div class="test-result" id="r_smtp" style="display:none;"></div>
</div>

<!-- 2. IA -->
<div class="test-card">
    <h3>🤖 IA Claude</h3>
    <div class="desc">
        Statut : <?php if ($aiOk): ?><span class="test-status ok">✅ Activée</span><?php else: ?><span class="test-status ko">⚪ Désactivée</span><?php endif; ?>
        <br>Tester via : <a href="/platform/settings?tab=ai" style="color:var(--gold);">Configuration IA</a> (bouton "🧪 Tester la clé")
    </div>
</div>

<!-- 3. Notification email -->
<div class="test-card">
    <h3>🔔 Notification email (simulation)</h3>
    <div class="desc">
        Envoie un email de test type "notification" à l'adresse indiquée. Vérifie que SMTP + branding sont bien intégrés ensemble.
    </div>
    <div class="test-actions">
        <input type="email" id="notifEmail" class="test-input" placeholder="Votre email pour recevoir la notif test">
        <button class="btn-test" onclick="testAction('send_test_notif', {email: document.getElementById('notifEmail').value})">📤 Envoyer notif test</button>
    </div>
    <div class="test-result" id="r_send_test_notif" style="display:none;"></div>
</div>

<!-- 4. Quotas -->
<div class="test-card">
    <h3>📊 Quotas</h3>
    <div class="desc">
        Vue d'ensemble : <strong><?= (int)$totals['nb_cabinets'] ?> cabinets</strong>,
        <strong><?= (int)$totals['total_users'] ?> users</strong>,
        <strong><?= number_format((float)$totals['total_storage_mb'], 0, ',', ' ') ?> Mo</strong> stockés.
        <?php if ($totals['warning_count'] > 0 || $totals['exceeded_count'] > 0): ?>
        <br>⚠️ <strong><?= (int)$totals['warning_count'] + (int)$totals['exceeded_count'] ?> cabinet(s)</strong> en alerte.
        <?php else: ?>
        <br>✅ Tous les cabinets dans les limites.
        <?php endif; ?>
    </div>
    <div class="test-actions">
        <a href="/platform/settings?tab=quotas" class="btn-test" style="text-decoration:none;display:inline-block;">📊 Voir détail par cabinet</a>
    </div>
</div>

<!-- 5. Branding -->
<div class="test-card">
    <h3>🏢 Branding</h3>
    <div class="desc">
        Nom actuel : <strong style="color:var(--navy);"><?= e($appName) ?></strong>
        <br>Le titre de cette page contient ce nom (voir l'onglet du navigateur).
        <br>Email support : <strong><?= e(PlatformSettings::supportEmail()) ?></strong>
    </div>
    <div class="test-actions">
        <a href="/platform/settings?tab=branding" class="btn-test" style="text-decoration:none;display:inline-block;">🎨 Modifier branding</a>
    </div>
</div>

<!-- 6. Bandeau global -->
<div class="test-card">
    <h3>📣 Bandeau d'annonce global</h3>
    <div class="desc">
        Statut : <?php if ($banner): ?><span class="test-status ok">✅ Actif</span> "<?= e($banner['message']) ?>"<?php else: ?><span class="test-status ko">⚪ Inactif</span><?php endif; ?>
        <br><em>Test rapide :</em> active un bandeau temporaire que vous verrez sur toutes les pages.
    </div>
    <div class="test-actions">
        <button class="btn-test" onclick="testAction('banner_30s', {})">🧪 Activer un bandeau test</button>
        <a href="/platform/settings?tab=maintenance" style="font-size:.85rem;color:var(--text-light);">→ Désactiver/configurer</a>
    </div>
    <div class="test-result" id="r_banner_30s" style="display:none;"></div>
</div>

<!-- 7. Mode maintenance -->
<div class="test-card">
    <h3>🚧 Mode maintenance</h3>
    <div class="desc">
        Statut : <?php if ($maintenance): ?><span class="test-status ko">🚨 ACTIF — utilisateurs bloqués</span><?php else: ?><span class="test-status ok">✅ Inactif</span><?php endif; ?>
        <br><em>Test :</em> active la maintenance. Vous resterez connecté en super-admin, mais les autres users verront la page de maintenance.
    </div>
    <div class="test-actions">
        <button class="btn-test" onclick="testAction('maintenance_30s', {})" style="background:#e0564a;">🚧 Activer maintenance (test)</button>
        <a href="/platform/settings?tab=maintenance" style="font-size:.85rem;color:var(--text-light);">→ Désactiver/configurer</a>
    </div>
    <div class="test-result" id="r_maintenance_30s" style="display:none;"></div>
</div>

<!-- 8. Politique mot de passe -->
<div class="test-card">
    <h3>🔒 Politique mot de passe</h3>
    <div class="desc">
        Règle actuelle : <strong><?= e($passwordDesc) ?></strong>
        <br>Tapez un mot de passe pour vérifier s'il est conforme.
    </div>
    <div class="test-actions">
        <input type="password" id="pwdTest" class="test-input" placeholder="Tapez un mot de passe à tester">
        <button class="btn-test" onclick="testAction('password_test', {password: document.getElementById('pwdTest').value})">🧪 Tester</button>
    </div>
    <div class="test-result" id="r_password_test" style="display:none;"></div>
</div>

<!-- 9. Backups -->
<div class="test-card">
    <h3>💾 Backups</h3>
    <div class="desc">
        Tester via la page dédiée (lance un backup manuel et affiche l'historique).
    </div>
    <div class="test-actions">
        <a href="/platform/settings?tab=backups" class="btn-test" style="text-decoration:none;display:inline-block;">💾 Aller aux backups</a>
    </div>
</div>

</div>

<script>
const CSRF = <?= json_encode(Csrf::token()) ?>;

function testAction(action, params) {
    const resBox = document.getElementById('r_' + action);
    if (resBox) {
        resBox.style.display = 'block';
        resBox.className = 'test-result';
        resBox.innerHTML = '⏳ En cours...';
    }
    const body = new URLSearchParams();
    body.append('_token', CSRF);
    body.append('action', action);
    Object.entries(params || {}).forEach(([k, v]) => body.append(k, v));

    fetch('/platform/settings/test-action', {
        method: 'POST',
        credentials: 'same-origin',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: body.toString(),
    }).then(r => r.json()).then(d => {
        if (resBox) {
            if (d.success) {
                resBox.className = 'test-result result-ok';
                resBox.innerHTML = '✅ ' + (d.message || 'Succès');
            } else {
                resBox.className = 'test-result result-ko';
                resBox.innerHTML = '❌ ' + (d.error || 'Échec');
            }
        }
    }).catch(err => {
        if (resBox) {
            resBox.className = 'test-result result-ko';
            resBox.innerHTML = '❌ Erreur réseau : ' + err.message;
        }
    });
}
</script>
