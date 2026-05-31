<?php
/**
 * Page de challenge 2FA — design aligné sur /login (split-screen).
 *
 * Variables disponibles :
 *   $user                 : utilisateur en session
 *   $blocked              : bool (anti-brute-force)
 *   $blockedFor           : int secondes
 *   $remainingBackupCodes : int
 */
$brandName = class_exists('PlatformSettings') ? PlatformSettings::appName() : 'CabExpert';
$brandLogo = class_exists('PlatformSettings') ? PlatformSettings::get('app_logo_url', '') : '';
$brandTagline = class_exists('PlatformSettings') ? PlatformSettings::get('app_tagline', "Plateforme de gestion pour cabinets d'expertise comptable") : "Plateforme de gestion pour cabinets d'expertise comptable";
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Vérification 2FA — <?= e($brandName) ?></title>
<link rel="stylesheet" href="/css/style.css">
<?php if (class_exists('PlatformSettings')) { echo PlatformSettings::brandingStyleBlock(); } ?>
<?php if (class_exists('Csrf')): ?>
<meta name="csrf-token" content="<?= Csrf::token() ?>">
<?php endif; ?>
<style>
/* Spécifique 2FA challenge — extension du style login */
.tl-form .icon-2fa-big {
    font-size: 3rem;
    text-align: center;
    margin-bottom: 12px;
    line-height: 1;
}

.user-info-box {
    background: #f4f7f7;
    border-radius:10px;
    padding: 12px 14px;
    font-size: .85rem;
    color: #54686b;
    margin: 16px 0 20px 0;
    border-left: 3px solid var(--gold, #e0a82e);
}
.user-info-box strong { color: var(--navy, #155059); }
.user-info-box .email-line {
    font-size: .78rem;
    color: #7e9094;
    margin-top: 2px;
}

.code-input {
    width: 100%;
    padding: 14px 16px;
    font-size: 1.6rem;
    text-align: center;
    letter-spacing: 8px;
    font-family: 'Courier New', monospace;
    border: 2px solid #c4d0d0;
    border-radius: 10px;
    transition: border-color .15s, box-shadow .15s;
    box-sizing: border-box;
}
.code-input:focus {
    outline: 0;
    border-color: var(--navy, #155059);
    box-shadow: 0 0 0 4px rgba(21,80,89,.15);
}
.code-input.backup {
    font-size: 1.2rem;
    letter-spacing: 2px;
}

.help-link {
    display: block;
    text-align: center;
    margin-top: 16px;
    color: var(--navy, #155059);
    text-decoration: none;
    font-size: .88rem;
    cursor: pointer;
}
.help-link:hover { text-decoration: underline; }

.blocked-msg {
    background: #fce9e7;
    border: 1px solid #f0a59d;
    color: #c0392b;
    padding: 14px;
    border-radius:10px;
    text-align: center;
    margin-bottom: 16px;
}

.logout-link {
    text-align: center;
    margin-top: 18px;
    font-size: .82rem;
    color: #7e9094;
}
.logout-link a { color: #e0564a; text-decoration: none; }
.logout-link a:hover { text-decoration: underline; }

.backup-counter {
    text-align: center;
    font-size: .78rem;
    color: #7e9094;
    margin-top: 10px;
}
</style>
</head>
<body>
<?php $flash = getFlash(); ?>
<div class="tl-split">
    <!-- Côté gauche : branding (identique à /login) -->
    <div class="tl-left">
        <?php if (!empty($brandLogo)): ?>
        <div style="margin-bottom:18px;"><img src="<?= e($brandLogo) ?>" alt="<?= e($brandName) ?>" style="max-height:60px;max-width:200px;object-fit:contain;"></div>
        <?php else: ?>
        <div class="logo"><?= e($brandName) ?></div>
        <?php endif; ?>
        <div class="tagline"><?= e($brandTagline) ?></div>

        <!-- Stats spécifiques 2FA : sécurité -->
        <div style="display:flex;gap:20px;margin-top:20px;">
            <div style="text-align:center;">
                <div style="font-size:2rem;font-weight:700;color:var(--gold);">🔐</div>
                <div style="font-size:.8rem;color:rgba(255,255,255,.5);">2FA active</div>
            </div>
            <div style="text-align:center;">
                <div style="font-size:2rem;font-weight:700;color:var(--gold);">RFC</div>
                <div style="font-size:.8rem;color:rgba(255,255,255,.5);">6238 conforme</div>
            </div>
            <div style="text-align:center;">
                <div style="font-size:2rem;font-weight:700;color:var(--gold);">100%</div>
                <div style="font-size:.8rem;color:rgba(255,255,255,.5);">Sécurisé</div>
            </div>
        </div>

        <!-- Petite note d'info en bas -->
        <div style="margin-top:40px; padding:14px 18px; background:rgba(255,255,255,.06); border-radius:10px; max-width:340px;">
            <div style="font-size:.85rem; color:rgba(255,255,255,.85); line-height:1.5;">
                <strong style="color:var(--gold);">🛡️ Pourquoi cette étape ?</strong><br>
                <span style="color:rgba(255,255,255,.6);">Pour protéger les données comptables sensibles de votre cabinet, nous demandons une seconde vérification à chaque connexion.</span>
            </div>
        </div>
    </div>

    <!-- Côté droit : formulaire de vérification -->
    <div class="tl-right">
        <div class="tl-form">

            <div class="icon-2fa-big">🔐</div>
            <h2 style="text-align:center;">Vérification en deux étapes</h2>
            <p class="sub" id="subtitle-text" style="text-align:center;">Saisissez le code de votre application d'authentification</p>

            <?php if ($flash): ?>
            <div class="alert alert-<?= $flash['type'] === 'error' ? 'error' : ($flash['type'] === 'warn' ? 'warning' : 'info') ?>"><?= e($flash['message']) ?></div>
            <?php endif; ?>

            <div class="user-info-box">
                Connecté en tant que <strong><?= e(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) ?></strong>
                <div class="email-line"><?= e($user['email'] ?? '') ?></div>
            </div>

            <?php if ($blocked): ?>
            <div class="blocked-msg">
                ⚠️ <strong>Trop de tentatives</strong><br>
                <span style="font-size:.85rem;">Réessayez dans environ <?= max(1, ceil($blockedFor / 60)) ?> minute(s).</span>
            </div>
            <?php else: ?>

            <!-- Mode TOTP (par défaut) -->
            <form method="POST" action="/2fa/verify" id="form-totp">
                <?php if (class_exists('Csrf')): ?>
                <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                <?php endif; ?>

                <div class="fg">
                    <label>Code à 6 chiffres</label>
                    <input type="text"
                           id="code"
                           name="code"
                           class="code-input"
                           maxlength="6"
                           autocomplete="one-time-code"
                           inputmode="numeric"
                           pattern="[0-9]{6}"
                           autofocus
                           required>
                </div>

                <button type="submit" class="btn btn-navy btn-block btn-lg">✓ Vérifier</button>
            </form>

            <!-- Mode Backup code (caché par défaut) -->
            <form method="POST" action="/2fa/verify" id="form-backup" style="display:none;">
                <?php if (class_exists('Csrf')): ?>
                <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                <?php endif; ?>
                <input type="hidden" name="use_backup" value="1">

                <div class="fg">
                    <label>Code de secours (XXXX-XXXX)</label>
                    <input type="text"
                           id="backup_code"
                           name="code"
                           class="code-input backup"
                           maxlength="9"
                           placeholder="XXXX-XXXX"
                           autocomplete="off">
                </div>

                <button type="submit" class="btn btn-navy btn-block btn-lg">🔓 Utiliser ce code</button>

                <?php if ($remainingBackupCodes > 0): ?>
                <div class="backup-counter">
                    Il vous reste <?= (int)$remainingBackupCodes ?> code(s) de secours.
                </div>
                <?php endif; ?>
            </form>

            <a class="help-link" id="toggle-mode" onclick="toggleMode()">
                Je n'ai pas accès à mon application →
            </a>

            <?php if (!empty($user['email_2fa_enabled'])): ?>
            <!-- Bouton Email OTP fallback -->
            <form method="POST" action="/2fa/request-email" style="margin-top:14px;">
                <?php if (class_exists('Csrf')): ?>
                <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                <?php endif; ?>
                <button type="submit" style="width:100%; padding:11px; background:#fff; color:var(--navy,#155059); border:1px solid #c4d0d0; border-radius:10px; font-size:.92rem; cursor:pointer; transition:all .15s;"
                        onmouseover="this.style.background='#f4f7f7'" onmouseout="this.style.background='#fff'">
                    📧 Recevoir un code par email
                </button>
            </form>
            <?php endif; ?>

            <?php endif; ?>

            <div class="logout-link">
                Pas vous ? <a href="/logout">Se déconnecter</a>
            </div>

        </div>
    </div>
</div>

<script>
let isBackup = false;
function toggleMode() {
    isBackup = !isBackup;
    const formTotp = document.getElementById('form-totp');
    const formBackup = document.getElementById('form-backup');
    const subtitle = document.getElementById('subtitle-text');
    const link = document.getElementById('toggle-mode');

    if (isBackup) {
        formTotp.style.display = 'none';
        formBackup.style.display = 'block';
        subtitle.textContent = 'Saisissez l\'un de vos codes de secours';
        link.textContent = '← Retour au code TOTP';
        document.getElementById('backup_code').focus();
    } else {
        formTotp.style.display = 'block';
        formBackup.style.display = 'none';
        subtitle.textContent = 'Saisissez le code de votre application d\'authentification';
        link.textContent = 'Je n\'ai pas accès à mon application →';
        document.getElementById('code').focus();
    }
}

// Auto-submit quand 6 chiffres saisis (TOTP)
const codeInput = document.getElementById('code');
if (codeInput) {
    codeInput.addEventListener('input', function() {
        this.value = this.value.replace(/\D/g, '');
        if (this.value.length === 6) {
            setTimeout(() => document.getElementById('form-totp').submit(), 200);
        }
    });
}

// Auto-format du backup code
const backupInput = document.getElementById('backup_code');
if (backupInput) {
    backupInput.addEventListener('input', function() {
        let v = this.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
        if (v.length > 4) v = v.slice(0,4) + '-' + v.slice(4, 8);
        this.value = v;
    });
}
</script>

</body>
</html>
