<?php
/**
 * Page de saisie du code Email OTP.
 *
 * Variables disponibles :
 *   $user         : utilisateur en session
 *   $maskedEmail  : email masqué (k****@example.ma)
 *   $cooldown     : secondes avant renouvellement possible
 */
$brandName = class_exists('PlatformSettings') ? PlatformSettings::appName() : 'CabExpert';
$brandLogo = class_exists('PlatformSettings') ? PlatformSettings::get('app_logo_url', '') : '';
$brandTagline = class_exists('PlatformSettings') ? PlatformSettings::get('app_tagline', "Plateforme de gestion pour cabinets d'expertise comptable") : "";
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Code email — <?= e($brandName) ?></title>
<link rel="stylesheet" href="/css/style.css">
<?php if (class_exists('PlatformSettings')) { echo PlatformSettings::brandingStyleBlock(); } ?>
<style>
.tl-form .icon-2fa-big { font-size: 3rem; text-align: center; margin-bottom: 12px; line-height: 1; }
.user-info-box {
    background: #f4f7f7; border-radius:10px; padding: 12px 14px;
    font-size: .85rem; color: #54686b; margin: 16px 0 20px 0;
    border-left: 3px solid var(--gold, #e0a82e);
}
.user-info-box strong { color: var(--navy, #155059); }
.code-input {
    width: 100%; padding: 14px 16px; font-size: 1.6rem; text-align: center;
    letter-spacing: 8px; font-family: 'Courier New', monospace;
    border: 2px solid #c4d0d0; border-radius: 10px;
    transition: border-color .15s; box-sizing: border-box;
}
.code-input:focus { outline: 0; border-color: var(--navy, #155059); box-shadow: 0 0 0 4px rgba(21,80,89,.15); }
.help-link { display: block; text-align: center; margin-top: 16px; color: var(--navy, #155059); text-decoration: none; font-size: .88rem; }
.help-link:hover { text-decoration: underline; }
.logout-link { text-align: center; margin-top: 18px; font-size: .82rem; color: #7e9094; }
.logout-link a { color: #e0564a; text-decoration: none; }
.cooldown-info { font-size: .78rem; color: #7e9094; text-align: center; margin-top: 12px; }
</style>
</head>
<body>
<?php $flash = getFlash(); ?>
<div class="tl-split">
    <div class="tl-left">
        <?php if (!empty($brandLogo)): ?>
        <div style="margin-bottom:18px;"><img src="<?= e($brandLogo) ?>" alt="<?= e($brandName) ?>" style="max-height:60px;max-width:200px;object-fit:contain;"></div>
        <?php else: ?>
        <div class="logo"><?= e($brandName) ?></div>
        <?php endif; ?>
        <div class="tagline"><?= e($brandTagline) ?></div>

        <div style="display:flex;gap:20px;margin-top:20px;">
            <div style="text-align:center;"><div style="font-size:2rem;font-weight:700;color:var(--gold);">📧</div><div style="font-size:.8rem;color:rgba(255,255,255,.5);">Code par email</div></div>
            <div style="text-align:center;"><div style="font-size:2rem;font-weight:700;color:var(--gold);">10 min</div><div style="font-size:.8rem;color:rgba(255,255,255,.5);">Validité</div></div>
            <div style="text-align:center;"><div style="font-size:2rem;font-weight:700;color:var(--gold);">100%</div><div style="font-size:.8rem;color:rgba(255,255,255,.5);">Sécurisé</div></div>
        </div>

        <div style="margin-top:40px; padding:14px 18px; background:rgba(255,255,255,.06); border-radius:10px; max-width:340px;">
            <div style="font-size:.85rem; color:rgba(255,255,255,.85); line-height:1.5;">
                <strong style="color:var(--gold);">📧 Code envoyé</strong><br>
                <span style="color:rgba(255,255,255,.6);">Un code à 6 chiffres a été envoyé à votre adresse email. Vérifiez aussi votre dossier spam.</span>
            </div>
        </div>
    </div>

    <div class="tl-right">
        <div class="tl-form">

            <div class="icon-2fa-big">📧</div>
            <h2 style="text-align:center;">Vérification par email</h2>
            <p class="sub" style="text-align:center;">Saisissez le code envoyé à <?= e($maskedEmail) ?></p>

            <?php if ($flash): ?>
            <div class="alert alert-<?= $flash['type'] === 'error' ? 'error' : 'success' ?>"><?= e($flash['message']) ?></div>
            <?php endif; ?>

            <div class="user-info-box">
                Connecté en tant que <strong><?= e(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) ?></strong><br>
                <span style="font-size:.78rem; color:#7e9094;"><?= e($maskedEmail) ?></span>
            </div>

            <form method="POST" action="/2fa/verify-email">
                <?php if (class_exists('Csrf')): ?>
                <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                <?php endif; ?>

                <div class="fg">
                    <label>Code à 6 chiffres reçu par email</label>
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

            <!-- Renvoyer un code -->
            <form method="POST" action="/2fa/request-email" style="margin-top:14px;">
                <?php if (class_exists('Csrf')): ?>
                <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                <?php endif; ?>
                <button type="submit"
                        id="resend-btn"
                        <?= $cooldown > 0 ? 'disabled' : '' ?>
                        style="width:100%; padding:10px; background:transparent; color:var(--navy,#155059); border:1px dashed #c4d0d0; border-radius:10px; font-size:.88rem; cursor:<?= $cooldown > 0 ? 'not-allowed' : 'pointer' ?>;">
                    <?php if ($cooldown > 0): ?>
                    🔁 Renvoyer un code (<span id="cooldown-timer"><?= (int)$cooldown ?></span>s)
                    <?php else: ?>
                    🔁 Renvoyer un code
                    <?php endif; ?>
                </button>
            </form>

            <a href="/2fa/challenge" class="help-link">← Retour au code TOTP</a>

            <div class="logout-link">
                Pas vous ? <a href="/logout">Se déconnecter</a>
            </div>

        </div>
    </div>
</div>

<script>
// Auto-submit quand 6 chiffres saisis
const codeInput = document.getElementById('code');
if (codeInput) {
    codeInput.addEventListener('input', function() {
        this.value = this.value.replace(/\D/g, '');
        if (this.value.length === 6) {
            setTimeout(() => this.closest('form').submit(), 200);
        }
    });
}

// Cooldown countdown
let cooldown = <?= (int)$cooldown ?>;
const resendBtn = document.getElementById('resend-btn');
const timerEl = document.getElementById('cooldown-timer');
if (cooldown > 0 && resendBtn && timerEl) {
    const interval = setInterval(() => {
        cooldown--;
        if (cooldown <= 0) {
            clearInterval(interval);
            resendBtn.disabled = false;
            resendBtn.style.cursor = 'pointer';
            resendBtn.innerHTML = '🔁 Renvoyer un code';
        } else {
            timerEl.textContent = cooldown;
        }
    }, 1000);
}
</script>
</body></html>
