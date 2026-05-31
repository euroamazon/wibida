<?php
/**
 * Page profil utilisateur — 4 onglets : Mes infos, Sécurité, Préférences, Mon activité.
 *
 * Variables disponibles :
 *   $userData    : infos user (incl. role_label, cabinet_name, avatar)
 *   $stats       : stats perso (tâches, missions, heures, etc.)
 *   $preferences : tableau associatif des préférences
 *   $tab         : onglet actif (info|security|preferences|activity)
 */

$initialsAvatar = strtoupper(
    substr($userData['first_name'] ?? '', 0, 1) .
    substr($userData['last_name']  ?? '', 0, 1)
);

// Couleur d'avatar dérivée du nom (fallback si pas de photo)
$avatarColor = '#' . substr(md5($userData['first_name'] . $userData['last_name']), 0, 6);

// Helper pour formater une date
$fmt = function($dt) {
    if (empty($dt)) return '—';
    $ts = is_numeric($dt) ? (int)$dt : strtotime($dt);
    return $ts ? date('d/m/Y H:i', $ts) : '—';
};

$fmtDate = function($dt) {
    if (empty($dt)) return '—';
    $ts = is_numeric($dt) ? (int)$dt : strtotime($dt);
    return $ts ? date('d/m/Y', $ts) : '—';
};
?>

<style>
.profile-container { max-width: 1100px; margin: 0 auto; }

/* --- En-tête profil --- */
.profile-header {
    background: linear-gradient(135deg, var(--navy, #155059) 0%, #22808f 100%);
    color: #fff;
    padding: 32px 36px;
    border-radius:14px;
    margin-bottom: 24px;
    display: flex;
    align-items: center;
    gap: 24px;
    box-shadow: 0 4px 16px rgba(21,80,89,.15);
}
.profile-header .avatar-big {
    width: 96px;
    height: 96px;
    border-radius: 50%;
    border: 4px solid rgba(255,255,255,.2);
    background: var(--gold, #e0a82e);
    color: var(--navy, #155059);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2.2rem;
    font-weight: 700;
    flex-shrink: 0;
    overflow: hidden;
}
.profile-header .avatar-big img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.profile-header .ph-info { flex: 1; }
.profile-header .ph-info h1 {
    margin: 0 0 4px 0;
    font-family: 'Fraunces', Georgia, serif;
    font-size: 1.75rem;
    color: #fff;
}
.profile-header .ph-info .role {
    font-size: .95rem;
    color: rgba(255,255,255,.85);
    margin-bottom: 4px;
}
.profile-header .ph-info .meta {
    font-size: .82rem;
    color: rgba(255,255,255,.65);
}

/* --- Tabs --- */
.profile-tabs {
    display: flex;
    border-bottom: 2px solid #dde6e6;
    margin-bottom: 24px;
    gap: 4px;
    overflow-x: auto;
}
.profile-tabs a {
    padding: 12px 20px;
    color: #7e9094;
    text-decoration: none;
    border-bottom: 3px solid transparent;
    margin-bottom: -2px;
    font-weight: 500;
    font-size: .92rem;
    transition: all .15s;
    display: flex;
    align-items: center;
    gap: 6px;
    white-space: nowrap;
}
.profile-tabs a:hover { color: var(--navy, #155059); background: #f4f7f7; }
.profile-tabs a.active {
    color: var(--navy, #155059);
    border-bottom-color: var(--gold, #e0a82e);
    font-weight: 600;
}

/* --- Cards --- */
.profile-card {
    background: #fff;
    border: 1px solid #dde6e6;
    border-radius: 10px;
    padding: 24px 28px;
    margin-bottom: 20px;
}
.profile-card h2 {
    margin: 0 0 4px 0;
    font-size: 1.1rem;
    color: var(--navy, #155059);
}
.profile-card .card-desc {
    font-size: .85rem;
    color: #7e9094;
    margin-bottom: 18px;
}

/* --- Form rows --- */
.form-row {
    display: grid;
    grid-template-columns: 200px 1fr;
    gap: 20px;
    align-items: center;
    padding: 12px 0;
    border-bottom: 1px solid #f3f4f6;
}
.form-row:last-child { border-bottom: 0; }
.form-row label { font-size: .88rem; color: #54686b; font-weight: 500; }
.form-row input[type=text],
.form-row input[type=email],
.form-row input[type=password],
.form-row input[type=tel],
.form-row select {
    padding: 9px 12px;
    border: 1px solid #c4d0d0;
    border-radius:10px;
    font-size: .92rem;
    font-family: inherit;
    width: 100%;
    max-width: 420px;
    transition: border-color .15s, box-shadow .15s;
}
.form-row input:focus,
.form-row select:focus {
    outline: 0;
    border-color: var(--navy, #155059);
    box-shadow: 0 0 0 3px rgba(21,80,89,.1);
}
.form-row .readonly-value {
    font-size: .92rem;
    color: #103c42;
    font-weight: 500;
}
.form-row .hint {
    font-size: .78rem;
    color: #7e9094;
    margin-top: 4px;
}

.form-actions {
    margin-top: 18px;
    padding-top: 18px;
    border-top: 1px solid #f3f4f6;
    display: flex;
    gap: 10px;
}
.btn-primary {
    background: var(--navy, #155059);
    color: #fff;
    padding: 9px 20px;
    border: 0;
    border-radius:10px;
    font-size: .9rem;
    font-weight: 600;
    cursor: pointer;
    transition: background .15s;
}
.btn-primary:hover { background: #155059; }
.btn-secondary {
    background: #fff;
    color: #54686b;
    padding: 9px 20px;
    border: 1px solid #c4d0d0;
    border-radius:10px;
    font-size: .9rem;
    cursor: pointer;
}
.btn-danger {
    background: #fff;
    color: #e0564a;
    border: 1px solid #fce9e7;
    padding: 9px 16px;
    border-radius:10px;
    font-size: .85rem;
    cursor: pointer;
}
.btn-danger:hover { background: #fce9e7; }

/* --- Avatar uploader --- */
.avatar-uploader {
    display: flex;
    align-items: center;
    gap: 20px;
    padding: 16px 0;
}
.avatar-preview {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    overflow: hidden;
    background: var(--gold, #e0a82e);
    color: var(--navy, #155059);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.6rem;
    font-weight: 700;
    flex-shrink: 0;
}
.avatar-preview img { width: 100%; height: 100%; object-fit: cover; }

/* --- Switches (préférences) --- */
.switch-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 12px 0;
    border-bottom: 1px solid #f3f4f6;
}
.switch-row:last-child { border-bottom: 0; }
.switch-row .label-block { flex: 1; }
.switch-row .label-block .label-title { font-size: .92rem; font-weight: 500; color: #103c42; }
.switch-row .label-block .label-desc { font-size: .8rem; color: #7e9094; margin-top: 2px; }
.switch {
    position: relative;
    width: 44px;
    height: 24px;
    flex-shrink: 0;
}
.switch input {
    opacity: 0;
    width: 0;
    height: 0;
}
.switch-slider {
    position: absolute;
    cursor: pointer;
    inset: 0;
    background: #b6c4c4;
    border-radius:18px;
    transition: .25s;
}
.switch-slider::before {
    content: '';
    position: absolute;
    height: 18px;
    width: 18px;
    left: 3px;
    top: 3px;
    background: #fff;
    border-radius: 50%;
    transition: .25s;
}
.switch input:checked + .switch-slider { background: var(--navy, #155059); }
.switch input:checked + .switch-slider::before { transform: translateX(20px); }

/* --- Stats cards (activité) --- */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 16px;
    margin-bottom: 20px;
}
.stat-card {
    background: #fff;
    border: 1px solid #dde6e6;
    border-radius: 10px;
    padding: 18px 20px;
    border-left: 4px solid var(--gold, #e0a82e);
}
.stat-card .stat-label { font-size: .78rem; color: #7e9094; text-transform: uppercase; letter-spacing: .5px; }
.stat-card .stat-value { font-size: 1.8rem; color: var(--navy, #155059); font-weight: 700; margin-top: 4px; }
.stat-card .stat-sub { font-size: .8rem; color: #9aa9ab; margin-top: 2px; }

/* --- Password strength --- */
.password-strength {
    height: 4px;
    background: #dde6e6;
    border-radius:6px;
    margin-top: 6px;
    overflow: hidden;
}
.password-strength-bar {
    height: 100%;
    width: 0;
    background: #e0564a;
    transition: width .25s, background .25s;
    border-radius:6px;
}
.password-strength-text { font-size: .75rem; color: #7e9094; margin-top: 4px; }

/* --- Flash messages --- */
.flash {
    padding: 12px 16px;
    border-radius:10px;
    margin-bottom: 18px;
    font-size: .9rem;
}
.flash.success { background: #e6f6ef; color: #15663f; border: 1px solid #8fe0bb; }
.flash.error   { background: #fce9e7; color: #c0392b; border: 1px solid #f0a59d; }

/* --- Responsive --- */
@media (max-width: 768px) {
    .profile-header { flex-direction: column; text-align: center; padding: 24px 20px; }
    .form-row { grid-template-columns: 1fr; gap: 6px; }
    .form-row label { font-weight: 600; }
}
</style>

<div class="profile-container">

    <?php // Note : les messages flash sont affichés automatiquement par le layout (toast en haut). ?>

    <!-- En-tête profil -->
    <div class="profile-header">
        <div class="avatar-big" style="<?= empty($userData['avatar']) ? "background: $avatarColor; color: #fff;" : '' ?>">
            <?php if (!empty($userData['avatar'])): ?>
                <img src="<?= e($userData['avatar']) ?>" alt="Avatar">
            <?php else: ?>
                <?= e($initialsAvatar) ?>
            <?php endif; ?>
        </div>
        <div class="ph-info">
            <h1><?= e(($userData['first_name'] ?? '') . ' ' . ($userData['last_name'] ?? '')) ?></h1>
            <div class="role"><?= e($userData['role_label'] ?? 'Utilisateur') ?> · <?= e($userData['cabinet_name'] ?? 'Cabinet') ?></div>
            <div class="meta">📧 <?= e($userData['email'] ?? '') ?>
                <?php if (!empty($userData['phone'])): ?> · 📞 <?= e($userData['phone']) ?><?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Onglets -->
    <div class="profile-tabs">
        <a href="/profile?tab=info"        class="<?= $tab === 'info' ? 'active' : '' ?>">👤 Mes informations</a>
        <a href="/profile?tab=security"    class="<?= $tab === 'security' ? 'active' : '' ?>">🔐 Sécurité</a>
        <a href="/profile?tab=preferences" class="<?= $tab === 'preferences' ? 'active' : '' ?>">⚙️ Préférences</a>
        <a href="/profile?tab=activity"    class="<?= $tab === 'activity' ? 'active' : '' ?>">📊 Mon activité</a>
    </div>

    <!-- ============================================================ -->
    <!--  ONGLET 1 : MES INFORMATIONS                                   -->
    <!-- ============================================================ -->
    <?php if ($tab === 'info'): ?>

    <!-- Photo de profil -->
    <div class="profile-card">
        <h2>Photo de profil</h2>
        <div class="card-desc">Une photo aide les autres collaborateurs à vous reconnaître. JPG, PNG, WEBP ou GIF, max 2 Mo.</div>

        <form method="POST" action="/profile/avatar" enctype="multipart/form-data" class="avatar-uploader">
            <?php if (class_exists('Csrf')): ?>
            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
            <?php endif; ?>
            <div class="avatar-preview" style="<?= empty($userData['avatar']) ? "background: $avatarColor; color: #fff;" : '' ?>">
                <?php if (!empty($userData['avatar'])): ?>
                    <img src="<?= e($userData['avatar']) ?>" alt="Avatar">
                <?php else: ?>
                    <?= e($initialsAvatar) ?>
                <?php endif; ?>
            </div>
            <div style="flex:1;">
                <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp,image/gif" style="margin-bottom:8px;">
                <div style="display:flex; gap:8px;">
                    <button type="submit" class="btn-primary">Uploader</button>
                    <?php if (!empty($userData['avatar'])): ?>
                    <button type="submit"
                            formaction="/profile/avatar-delete"
                            class="btn-danger"
                            onclick="return confirm('Supprimer la photo de profil ?')">Supprimer la photo</button>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>

    <!-- Infos perso -->
    <div class="profile-card">
        <h2>Informations personnelles</h2>
        <div class="card-desc">Mettez à jour votre nom, prénom et téléphone.</div>

        <form method="POST" action="/profile/save">
            <?php if (class_exists('Csrf')): ?>
            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
            <?php endif; ?>

            <div class="form-row">
                <label for="first_name">Prénom</label>
                <input type="text" id="first_name" name="first_name" value="<?= e($userData['first_name'] ?? '') ?>" required maxlength="100">
            </div>
            <div class="form-row">
                <label for="last_name">Nom</label>
                <input type="text" id="last_name" name="last_name" value="<?= e($userData['last_name'] ?? '') ?>" required maxlength="100">
            </div>
            <div class="form-row">
                <label for="phone">Téléphone</label>
                <div>
                    <input type="tel" id="phone" name="phone" value="<?= e($userData['phone'] ?? '') ?>" maxlength="50" placeholder="+212 6 XX XX XX XX">
                    <div class="hint">Optionnel.</div>
                </div>
            </div>
            <div class="form-row">
                <label>Email</label>
                <div class="readonly-value">
                    <?= e($userData['email'] ?? '') ?>
                    <span class="hint" style="margin-left:8px;">Pour modifier votre email, contactez l'administrateur du cabinet.</span>
                </div>
            </div>
            <div class="form-row">
                <label>Rôle</label>
                <div class="readonly-value"><?= e($userData['role_label'] ?? '—') ?></div>
            </div>
            <div class="form-row">
                <label>Cabinet</label>
                <div class="readonly-value"><?= e($userData['cabinet_name'] ?? '—') ?></div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn-primary">💾 Enregistrer</button>
            </div>
        </form>
    </div>

    <?php endif; ?>

    <!-- ============================================================ -->
    <!--  ONGLET 2 : SÉCURITÉ                                            -->
    <!-- ============================================================ -->
    <?php if ($tab === 'security'): ?>

    <div class="profile-card">
        <h2>Changer de mot de passe</h2>
        <div class="card-desc">Choisissez un mot de passe d'au moins 8 caractères. Mélangez majuscules, minuscules, chiffres et symboles pour plus de sécurité.</div>

        <form method="POST" action="/profile/password" id="password-form">
            <?php if (class_exists('Csrf')): ?>
            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
            <?php endif; ?>

            <div class="form-row">
                <label for="old_password">Ancien mot de passe</label>
                <input type="password" id="old_password" name="old_password" required autocomplete="current-password">
            </div>
            <div class="form-row">
                <label for="new_password">Nouveau mot de passe</label>
                <div>
                    <input type="password" id="new_password" name="new_password" required minlength="8" autocomplete="new-password" oninput="checkPasswordStrength(this.value)">
                    <div class="password-strength"><div class="password-strength-bar" id="strength-bar"></div></div>
                    <div class="password-strength-text" id="strength-text">Saisissez au moins 8 caractères.</div>
                </div>
            </div>
            <div class="form-row">
                <label for="confirm_password">Confirmer</label>
                <input type="password" id="confirm_password" name="confirm_password" required minlength="8" autocomplete="new-password">
            </div>

            <div class="form-actions">
                <button type="submit" class="btn-primary">🔐 Changer le mot de passe</button>
            </div>
        </form>
    </div>

    <div class="profile-card">
        <h2>🔐 Authentification à deux facteurs (2FA)</h2>
        <div class="card-desc">Renforcez la sécurité de votre compte. À chaque connexion, vous devrez saisir un code à 6 chiffres généré par votre téléphone.</div>

        <?php
        $is2faEnabled = !empty($userData['two_factor_enabled']);
        $confirmedAt  = $userData['two_factor_confirmed_at'] ?? null;
        $remainingBC  = 0;
        if ($is2faEnabled && class_exists('BackupCodes')) {
            $remainingBC = BackupCodes::countRemaining((int)$userData['id']);
        }
        ?>

        <?php if (!$is2faEnabled): ?>
        <!-- 2FA non active -->
        <div style="background:#fdf3dd; border:1px solid #f2c14e; padding:14px 18px; border-radius:10px; margin-bottom:16px;">
            <div style="display:flex; align-items:center; gap:10px;">
                <span style="font-size:1.4rem;">⚠️</span>
                <div style="flex:1;">
                    <div style="font-weight:600; color:#c98a1e;">2FA désactivée</div>
                    <div style="font-size:.85rem; color:#c98a1e; margin-top:2px;">Votre compte n'est protégé que par votre mot de passe.</div>
                </div>
            </div>
        </div>

        <a href="/2fa/setup" class="btn-primary" style="text-decoration:none; display:inline-block;">
            🔐 Activer la 2FA
        </a>

        <?php else: ?>
        <!-- 2FA active -->
        <div style="background:#e6f6ef; border:1px solid #8fe0bb; padding:14px 18px; border-radius:10px; margin-bottom:16px;">
            <div style="display:flex; align-items:center; gap:10px;">
                <span style="font-size:1.4rem;">✅</span>
                <div style="flex:1;">
                    <div style="font-weight:600; color:#15663f;">2FA activée</div>
                    <div style="font-size:.85rem; color:#15663f; margin-top:2px;">
                        Activée le <?= e($fmtDate($confirmedAt)) ?>
                        · Méthode : Application TOTP (Google Authenticator etc.)
                    </div>
                </div>
            </div>
        </div>

        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:16px; margin-bottom:16px;">
            <div style="background:#f4f7f7; border:1px solid #dde6e6; padding:14px; border-radius:10px;">
                <div style="font-size:.78rem; color:#7e9094; text-transform:uppercase; letter-spacing:.5px;">Codes de secours</div>
                <div style="font-size:1.6rem; font-weight:700; color:<?= $remainingBC <= 2 ? '#e0564a' : 'var(--navy)' ?>; margin-top:4px;">
                    <?= $remainingBC ?> / 10
                </div>
                <div style="font-size:.78rem; color:#9aa9ab; margin-top:2px;">restant(s)</div>
            </div>
            <div style="background:#f4f7f7; border:1px solid #dde6e6; padding:14px; border-radius:10px;">
                <div style="font-size:.78rem; color:#7e9094; text-transform:uppercase; letter-spacing:.5px;">Méthode</div>
                <div style="font-size:1rem; font-weight:600; color:var(--navy); margin-top:6px;">📱 TOTP</div>
                <div style="font-size:.78rem; color:#9aa9ab; margin-top:2px;">App authenticator</div>
            </div>
        </div>

        <?php if ($remainingBC <= 2): ?>
        <div style="background:#fce9e7; border:1px solid #f0a59d; color:#c0392b; padding:12px 14px; border-radius:10px; margin-bottom:16px; font-size:.88rem;">
            ⚠️ Vous avez peu de codes de secours restants. Pensez à en générer de nouveaux.
        </div>
        <?php endif; ?>

        <!-- Régénération codes -->
        <details style="background:#f4f7f7; border:1px solid #dde6e6; padding:14px; border-radius:10px; margin-bottom:12px;">
            <summary style="cursor:pointer; font-weight:600; color:var(--navy);">🔑 Régénérer les codes de secours</summary>
            <p style="font-size:.85rem; color:#7e9094; margin:12px 0;">
                Les anciens codes seront immédiatement invalidés. Confirmez avec votre mot de passe.
            </p>
            <form method="POST" action="/2fa/regenerate-codes">
                <?php if (class_exists('Csrf')): ?>
                <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                <?php endif; ?>
                <input type="password" name="password" placeholder="Mot de passe" required style="padding:8px 12px; border:1px solid #c4d0d0; border-radius:6px; width:280px; max-width:100%;">
                <button type="submit" class="btn-primary" style="margin-left:8px;">Régénérer</button>
            </form>
        </details>

        <!-- Email OTP fallback (Lot B) -->
        <?php $emailFallbackEnabled = !empty($userData['email_2fa_enabled']); ?>
        <details style="background:#e6f1f9; border:1px solid #a9d0ec; padding:14px; border-radius:10px; margin-bottom:12px;" <?= !$emailFallbackEnabled ? 'open' : '' ?>>
            <summary style="cursor:pointer; font-weight:600; color:#155059;">
                📧 Recevoir un code par email (méthode de secours)
                <?php if ($emailFallbackEnabled): ?>
                <span class="badge" style="display:inline-block; background:#e6f6ef; color:#15663f; padding:2px 8px; border-radius:10px; font-size:.7rem; margin-left:8px;">Activé</span>
                <?php endif; ?>
            </summary>
            <p style="font-size:.85rem; color:#155059; margin:12px 0; line-height:1.5;">
                Si vous perdez votre téléphone, vous pourrez recevoir un code par email à l'adresse <strong><?= e($userData['email']) ?></strong>. Cette option ne remplace pas le TOTP, c'est un secours.
            </p>
            <?php if ($emailFallbackEnabled): ?>
            <form method="POST" action="/2fa/disable-email" onsubmit="return confirm('Désactiver l\'email comme méthode de secours ?');">
                <?php if (class_exists('Csrf')): ?>
                <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                <?php endif; ?>
                <button type="submit" class="btn-danger" style="font-size:.85rem;">Désactiver Email fallback</button>
            </form>
            <?php else: ?>
            <form method="POST" action="/2fa/enable-email">
                <?php if (class_exists('Csrf')): ?>
                <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                <?php endif; ?>
                <button type="submit" class="btn-primary" style="font-size:.85rem;">📧 Activer Email comme fallback</button>
            </form>
            <?php endif; ?>
        </details>

        <!-- Désactivation -->
        <details style="background:#fce9e7; border:1px solid #fce9e7; padding:14px; border-radius:10px;">
            <summary style="cursor:pointer; font-weight:600; color:#e0564a;">⚠️ Désactiver la 2FA</summary>
            <p style="font-size:.85rem; color:#c0392b; margin:12px 0;">
                Désactiver la 2FA réduit la sécurité de votre compte. Confirmez avec votre mot de passe.
            </p>
            <form method="POST" action="/2fa/disable" onsubmit="return confirm('Êtes-vous sûr de vouloir désactiver la 2FA ?');">
                <?php if (class_exists('Csrf')): ?>
                <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                <?php endif; ?>
                <input type="password" name="password" placeholder="Mot de passe" required style="padding:8px 12px; border:1px solid #c4d0d0; border-radius:6px; width:280px; max-width:100%;">
                <button type="submit" class="btn-danger" style="margin-left:8px;">Désactiver la 2FA</button>
            </form>
        </details>

        <?php endif; ?>
    </div>

    <script>
    function checkPasswordStrength(pwd) {
        const bar = document.getElementById('strength-bar');
        const text = document.getElementById('strength-text');
        let score = 0;
        if (pwd.length >= 8) score++;
        if (pwd.length >= 12) score++;
        if (/[a-z]/.test(pwd) && /[A-Z]/.test(pwd)) score++;
        if (/\d/.test(pwd)) score++;
        if (/[^a-zA-Z0-9]/.test(pwd)) score++;
        const labels = ['Très faible', 'Faible', 'Moyen', 'Bon', 'Excellent'];
        const colors = ['#e0564a', '#e0a82e', '#e0a82e', '#1f9d6b', '#1f9d6b'];
        const idx = Math.max(0, Math.min(score - 1, 4));
        bar.style.width = ((score / 5) * 100) + '%';
        bar.style.background = colors[idx];
        text.textContent = pwd.length === 0 ? 'Saisissez au moins 8 caractères.' : (labels[idx] || 'Très faible');
    }
    </script>

    <?php endif; ?>

    <!-- ============================================================ -->
    <!--  ONGLET 3 : PRÉFÉRENCES                                         -->
    <!-- ============================================================ -->
    <?php if ($tab === 'preferences'): ?>

    <form method="POST" action="/profile/preferences">
        <?php if (class_exists('Csrf')): ?>
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
        <?php endif; ?>

        <div class="profile-card">
            <h2>Affichage</h2>
            <div class="card-desc">Personnalisez l'apparence et la langue de l'interface.</div>

            <div class="form-row">
                <label for="language">Langue</label>
                <select id="language" name="language">
                    <option value="fr" <?= $preferences['language'] === 'fr' ? 'selected' : '' ?>>🇫🇷 Français</option>
                    <option value="en" <?= $preferences['language'] === 'en' ? 'selected' : '' ?>>🇬🇧 English</option>
                    <option value="ar" <?= $preferences['language'] === 'ar' ? 'selected' : '' ?>>🇲🇦 العربية</option>
                </select>
            </div>
            <div class="form-row">
                <label for="timezone">Fuseau horaire</label>
                <select id="timezone" name="timezone">
                    <option value="Africa/Casablanca" <?= $preferences['timezone'] === 'Africa/Casablanca' ? 'selected' : '' ?>>Casablanca (GMT+1)</option>
                    <option value="Europe/Paris"      <?= $preferences['timezone'] === 'Europe/Paris' ? 'selected' : '' ?>>Paris (GMT+1)</option>
                    <option value="Europe/London"     <?= $preferences['timezone'] === 'Europe/London' ? 'selected' : '' ?>>London (GMT)</option>
                    <option value="UTC"               <?= $preferences['timezone'] === 'UTC' ? 'selected' : '' ?>>UTC</option>
                </select>
            </div>
            <div class="form-row">
                <label for="date_format">Format date</label>
                <select id="date_format" name="date_format">
                    <option value="d/m/Y" <?= $preferences['date_format'] === 'd/m/Y' ? 'selected' : '' ?>>31/12/2026 (FR)</option>
                    <option value="Y-m-d" <?= $preferences['date_format'] === 'Y-m-d' ? 'selected' : '' ?>>2026-12-31 (ISO)</option>
                    <option value="m/d/Y" <?= $preferences['date_format'] === 'm/d/Y' ? 'selected' : '' ?>>12/31/2026 (US)</option>
                    <option value="d-M-Y" <?= $preferences['date_format'] === 'd-M-Y' ? 'selected' : '' ?>>31-Dec-2026</option>
                </select>
            </div>
            <div class="form-row">
                <label for="theme">Thème</label>
                <div>
                    <select id="theme" name="theme">
                        <option value="light" <?= $preferences['theme'] === 'light' ? 'selected' : '' ?>>☀️ Clair</option>
                        <option value="dark"  <?= $preferences['theme'] === 'dark' ? 'selected' : '' ?>>🌙 Sombre</option>
                        <option value="auto"  <?= $preferences['theme'] === 'auto' ? 'selected' : '' ?>>⚙️ Système</option>
                    </select>
                    <div class="hint">Le mode sombre sera appliqué dans une prochaine mise à jour.</div>
                </div>
            </div>
        </div>

        <div class="profile-card">
            <h2>Notifications email</h2>
            <div class="card-desc">Choisissez quels emails vous souhaitez recevoir.</div>

            <div class="switch-row">
                <div class="label-block">
                    <div class="label-title">Notifications générales</div>
                    <div class="label-desc">Recevoir les emails de notification du système.</div>
                </div>
                <label class="switch">
                    <input type="checkbox" name="notify_email" value="1" <?= !empty($preferences['notify_email']) ? 'checked' : '' ?>>
                    <span class="switch-slider"></span>
                </label>
            </div>
            <div class="switch-row">
                <div class="label-block">
                    <div class="label-title">Affectation de tâches</div>
                    <div class="label-desc">Quand une tâche m'est assignée.</div>
                </div>
                <label class="switch">
                    <input type="checkbox" name="notify_assignment" value="1" <?= !empty($preferences['notify_assignment']) ? 'checked' : '' ?>>
                    <span class="switch-slider"></span>
                </label>
            </div>
            <div class="switch-row">
                <div class="label-block">
                    <div class="label-title">Factures & paiements</div>
                    <div class="label-desc">Alertes sur les factures impayées et paiements reçus.</div>
                </div>
                <label class="switch">
                    <input type="checkbox" name="notify_invoice" value="1" <?= !empty($preferences['notify_invoice']) ? 'checked' : '' ?>>
                    <span class="switch-slider"></span>
                </label>
            </div>
            <div class="switch-row">
                <div class="label-block">
                    <div class="label-title">Échéances fiscales</div>
                    <div class="label-desc">Rappels avant les échéances TVA, IS, CNSS.</div>
                </div>
                <label class="switch">
                    <input type="checkbox" name="notify_fiscal" value="1" <?= !empty($preferences['notify_fiscal']) ? 'checked' : '' ?>>
                    <span class="switch-slider"></span>
                </label>
            </div>
        </div>

        <div class="form-actions" style="border:0; padding:0;">
            <button type="submit" class="btn-primary">💾 Enregistrer les préférences</button>
        </div>
    </form>

    <?php endif; ?>

    <!-- ============================================================ -->
    <!--  ONGLET 4 : MON ACTIVITÉ                                        -->
    <!-- ============================================================ -->
    <?php if ($tab === 'activity'): ?>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-label">📋 Mes tâches</div>
            <div class="stat-value"><?= $stats['tasks_total'] ?></div>
            <div class="stat-sub"><?= $stats['tasks_done'] ?> terminées · <?= $stats['tasks_in_progress'] ?> en cours</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">🎯 Missions actives</div>
            <div class="stat-value"><?= $stats['missions_active'] ?></div>
            <div class="stat-sub">Dont je suis responsable</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">⏱ Heures ce mois</div>
            <div class="stat-value"><?= number_format($stats['hours_this_month'], 1, ',', ' ') ?></div>
            <div class="stat-sub">h saisies en <?= ucfirst(strftime('%B')) ?: date('F') ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">📊 Heures totales</div>
            <div class="stat-value"><?= number_format($stats['hours_total'], 0, ',', ' ') ?></div>
            <div class="stat-sub">h depuis le début</div>
        </div>
    </div>

    <div class="profile-card">
        <h2>Informations de connexion</h2>
        <div class="card-desc">Détails de votre compte et activité de connexion.</div>

        <div class="form-row">
            <label>Membre depuis</label>
            <div class="readonly-value"><?= e($fmtDate($stats['created_at'])) ?></div>
        </div>
        <div class="form-row">
            <label>Dernière connexion</label>
            <div class="readonly-value"><?= e($fmt($stats['last_login_at'])) ?></div>
        </div>
        <div class="form-row">
            <label>ID utilisateur</label>
            <div class="readonly-value">#<?= (int)($userData['id'] ?? 0) ?></div>
        </div>
        <div class="form-row">
            <label>Statut compte</label>
            <div class="readonly-value">
                <?php
                $statusBadge = match($userData['status'] ?? 'active') {
                    'active'    => '<span style="color:#1f9d6b;">● Actif</span>',
                    'inactive'  => '<span style="color:#9aa9ab;">● Inactif</span>',
                    'suspended' => '<span style="color:#e0564a;">● Suspendu</span>',
                    default     => '—'
                };
                echo $statusBadge;
                ?>
            </div>
        </div>
    </div>

    <div class="profile-card">
        <h2>Liens rapides</h2>
        <div class="card-desc">Accédez rapidement à vos tâches et missions.</div>
        <div style="display:flex; gap:10px; flex-wrap:wrap; padding:8px 0;">
            <a href="/mes-taches" class="btn-secondary" style="text-decoration:none; display:inline-block;">📋 Voir mes tâches</a>
            <a href="/timesheet" class="btn-secondary" style="text-decoration:none; display:inline-block;">⏱ Mes timesheets</a>
            <a href="/dashboard" class="btn-secondary" style="text-decoration:none; display:inline-block;">📈 Tableau de bord</a>
        </div>
    </div>

    <?php endif; ?>

</div>
