<!-- Tab SÉCURITÉ -->
<h2>🔒 Sécurité et authentification</h2>
<div class="panel-subtitle">Politiques de mot de passe, sessions et tentatives de connexion.</div>

<form method="POST" action="/platform/settings/security">
    <input type="hidden" name="_token" value="<?= Csrf::token() ?>">

    <h3 style="margin:0 0 10px 0;font-size:1rem;color:var(--navy);">🔑 Politique mot de passe</h3>

    <div class="form-row">
        <div>
            <div class="form-label">Longueur minimum</div>
            <div class="form-help">Nombre minimum de caractères</div>
        </div>
        <div class="form-control">
            <div class="form-inline">
                <input type="number" name="password_min_length" min="4" max="32" value="<?= e($security['password_min_length'] ?? 8) ?>" style="width:100px;"> caractères
            </div>
        </div>
    </div>

    <div class="form-row">
        <div>
            <div class="form-label">Exigences</div>
            <div class="form-help">Cochez les règles à appliquer</div>
        </div>
        <div class="form-control">
            <div style="display:flex;flex-direction:column;gap:8px;">
                <label class="toggle-switch">
                    <input type="checkbox" name="password_require_uppercase" value="1" <?= ($security['password_require_uppercase'] ?? '0') === '1' ? 'checked' : '' ?>>
                    <span>Au moins une lettre majuscule (A-Z)</span>
                </label>
                <label class="toggle-switch">
                    <input type="checkbox" name="password_require_number" value="1" <?= ($security['password_require_number'] ?? '0') === '1' ? 'checked' : '' ?>>
                    <span>Au moins un chiffre (0-9)</span>
                </label>
                <label class="toggle-switch">
                    <input type="checkbox" name="password_require_special" value="1" <?= ($security['password_require_special'] ?? '0') === '1' ? 'checked' : '' ?>>
                    <span>Au moins un caractère spécial (!@#$...)</span>
                </label>
            </div>
        </div>
    </div>

    <h3 style="margin:30px 0 10px 0;font-size:1rem;color:var(--navy);">⏱ Sessions</h3>

    <div class="form-row">
        <div>
            <div class="form-label">Timeout de session</div>
            <div class="form-help">Déconnexion automatique après inactivité</div>
        </div>
        <div class="form-control">
            <div class="form-inline">
                <input type="number" name="session_timeout_minutes" min="10" max="1440" value="<?= e($security['session_timeout_minutes'] ?? 120) ?>" style="width:100px;"> minutes
            </div>
        </div>
    </div>

    <h3 style="margin:30px 0 10px 0;font-size:1rem;color:var(--navy);">🛡️ Protection brute force</h3>

    <div class="form-row">
        <div>
            <div class="form-label">Tentatives max avant blocage</div>
            <div class="form-help">Après ce nombre de mauvais mots de passe</div>
        </div>
        <div class="form-control">
            <div class="form-inline">
                <input type="number" name="max_login_attempts" min="3" max="20" value="<?= e($security['max_login_attempts'] ?? 5) ?>" style="width:100px;"> tentatives
            </div>
        </div>
    </div>

    <div class="form-row">
        <div>
            <div class="form-label">Durée du blocage</div>
            <div class="form-help">L'IP est bloquée pendant ce temps</div>
        </div>
        <div class="form-control">
            <div class="form-inline">
                <input type="number" name="lockout_duration_minutes" min="1" max="1440" value="<?= e($security['lockout_duration_minutes'] ?? 15) ?>" style="width:100px;"> minutes
            </div>
        </div>
    </div>

    <h3 style="margin:30px 0 10px 0;font-size:1rem;color:var(--navy);">🔐 2FA (double authentification)</h3>

    <div class="form-row">
        <div>
            <div class="form-label">2FA obligatoire pour admins</div>
            <div class="form-help">Force les cabinet_admin à activer le 2FA (futur)</div>
        </div>
        <div class="form-control">
            <label class="toggle-switch">
                <input type="checkbox" name="require_2fa_admin" value="1" <?= ($security['require_2fa_admin'] ?? '0') === '1' ? 'checked' : '' ?>>
                <span><strong>Exiger 2FA pour les admins</strong></span>
            </label>
            <div class="form-help" style="margin-top:8px;color:#c98a1e;">
                ⚠️ Cette option nécessite l'implémentation du 2FA (module futur).
            </div>
        </div>
    </div>

    <div class="save-bar">
        <button type="submit" class="btn-save">💾 Enregistrer sécurité</button>
    </div>
</form>
