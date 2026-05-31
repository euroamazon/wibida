<!-- Tab NOTIFICATIONS -->
<?php $events = json_decode($notifications['notif_email_events'] ?? '{}', true) ?: []; ?>

<h2>🔔 Règles de notifications</h2>
<div class="panel-subtitle">Contrôle quels événements envoient des emails (en plus des notifications in-app).</div>

<?php if (!PlatformSettings::smtpConfigured()): ?>
<div class="alert-warning">
    ⚠️ <strong>SMTP non configuré.</strong> Les emails ne pourront pas être envoyés tant que vous n'avez pas configuré SMTP dans l'onglet précédent. Les notifications in-app continueront de fonctionner.
</div>
<?php endif; ?>

<form method="POST" action="/platform/settings/notifications">
    <input type="hidden" name="_token" value="<?= Csrf::token() ?>">

    <div class="form-row">
        <div>
            <div class="form-label">Activer les emails</div>
            <div class="form-help">Active l'envoi d'emails en plus des notifications in-app</div>
        </div>
        <div class="form-control">
            <label class="toggle-switch">
                <input type="checkbox" name="notif_email_enabled" value="1" <?= ($notifications['notif_email_enabled'] ?? '0') === '1' ? 'checked' : '' ?>>
                <span><strong>Envoyer des emails de notification</strong></span>
            </label>
        </div>
    </div>

    <div class="form-row">
        <div>
            <div class="form-label">Fréquence de regroupement</div>
            <div class="form-help">Temps réel = un email par événement. Digest = un résumé périodique.</div>
        </div>
        <div class="form-control">
            <select name="notif_digest_frequency" style="max-width:300px;">
                <option value="realtime" <?= ($notifications['notif_digest_frequency'] ?? '') === 'realtime' ? 'selected' : '' ?>>⚡ Temps réel (un email par événement)</option>
                <option value="hourly"   <?= ($notifications['notif_digest_frequency'] ?? '') === 'hourly'   ? 'selected' : '' ?>>⏰ Digest horaire</option>
                <option value="daily"    <?= ($notifications['notif_digest_frequency'] ?? '') === 'daily'    ? 'selected' : '' ?>>📅 Digest quotidien (recommandé)</option>
            </select>
        </div>
    </div>

    <h3 style="margin:30px 0 6px 0;font-size:1rem;color:var(--navy);">📋 Événements déclencheurs</h3>
    <div style="font-size:.82rem;color:var(--text-light);margin-bottom:14px;">Cochez les événements qui doivent envoyer un email :</div>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:10px;">

        <label class="toggle-switch" style="cursor:pointer;">
            <input type="checkbox" name="event_document_uploaded" value="1" <?= !empty($events['document_uploaded']) ? 'checked' : '' ?>>
            <div>
                <div><strong>📤 Document uploadé</strong></div>
                <div class="toggle-desc">Client dépose un document dans le portail → cabinet notifié</div>
            </div>
        </label>

        <label class="toggle-switch" style="cursor:pointer;">
            <input type="checkbox" name="event_saisie_submitted" value="1" <?= !empty($events['saisie_submitted']) ? 'checked' : '' ?>>
            <div>
                <div><strong>📝 Saisie envoyée</strong></div>
                <div class="toggle-desc">Client envoie sa saisie comptable → cabinet notifié</div>
            </div>
        </label>

        <label class="toggle-switch" style="cursor:pointer;">
            <input type="checkbox" name="event_saisie_validated" value="1" <?= !empty($events['saisie_validated']) ? 'checked' : '' ?>>
            <div>
                <div><strong>✅ Saisie validée</strong></div>
                <div class="toggle-desc">Cabinet valide la saisie client → client notifié</div>
            </div>
        </label>

        <label class="toggle-switch" style="cursor:pointer;">
            <input type="checkbox" name="event_saisie_rejected" value="1" <?= !empty($events['saisie_rejected']) ? 'checked' : '' ?>>
            <div>
                <div><strong>❌ Saisie refusée</strong></div>
                <div class="toggle-desc">Cabinet refuse la saisie → client notifié avec motif</div>
            </div>
        </label>

        <label class="toggle-switch" style="cursor:pointer;">
            <input type="checkbox" name="event_period_deadline" value="1" <?= !empty($events['period_deadline']) ? 'checked' : '' ?>>
            <div>
                <div><strong>⏰ Échéance approche</strong></div>
                <div class="toggle-desc">Rappel 3 jours avant une deadline</div>
            </div>
        </label>

        <label class="toggle-switch" style="cursor:pointer;">
            <input type="checkbox" name="event_user_invited" value="1" <?= !empty($events['user_invited']) ? 'checked' : '' ?>>
            <div>
                <div><strong>👤 Invitation utilisateur</strong></div>
                <div class="toggle-desc">Nouvel utilisateur créé → email avec identifiants</div>
            </div>
        </label>

        <label class="toggle-switch" style="cursor:pointer;">
            <input type="checkbox" name="event_quota_exceeded" value="1" <?= !empty($events['quota_exceeded']) ? 'checked' : '' ?>>
            <div>
                <div><strong>🚨 Quota dépassé</strong></div>
                <div class="toggle-desc">Alerte super-admin quand un cabinet dépasse ses limites</div>
            </div>
        </label>
    </div>

    <div class="save-bar">
        <button type="submit" class="btn-save">💾 Enregistrer notifications</button>
    </div>
</form>
