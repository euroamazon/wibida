<?php
/**
 * Page setup 2FA — affichage du QR code + champ pour confirmer le 1er code.
 *
 * Variables disponibles :
 *   $secret           : secret base32 brut
 *   $secretFormatted  : secret avec espaces tous les 4 chars
 *   $otpAuthUrl       : URL otpauth://...
 *   $qrUrl            : URL du QR code (api.qrserver.com)
 */
?>

<style>
.twofa-setup-container { max-width: 700px; margin: 0 auto; }

.twofa-card {
    background: #fff;
    border: 1px solid #dde6e6;
    border-radius: 10px;
    padding: 28px 32px;
    margin-bottom: 20px;
}
.twofa-card h2 {
    margin: 0 0 6px 0;
    font-size: 1.2rem;
    color: var(--navy, #155059);
}
.twofa-card .desc {
    font-size: .9rem;
    color: #7e9094;
    margin-bottom: 18px;
}

.steps-list {
    display: grid;
    grid-template-columns: 36px 1fr;
    gap: 12px 18px;
    margin-bottom: 24px;
}
.step-num {
    width: 36px;
    height: 36px;
    background: var(--navy, #155059);
    color: #fff;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
}
.step-content { padding-top: 6px; }
.step-content h3 {
    margin: 0 0 4px 0;
    font-size: 1rem;
    color: #103c42;
}
.step-content p { margin: 0 0 12px 0; color: #7e9094; font-size: .88rem; }

.qr-box {
    background: #f4f7f7;
    border: 1px solid #dde6e6;
    border-radius: 10px;
    padding: 24px;
    text-align: center;
    margin: 16px 0;
}
.qr-box img {
    display: block;
    margin: 0 auto 12px;
    width: 220px;
    height: 220px;
    border-radius:10px;
    background: #fff;
    padding: 8px;
}

.secret-manual {
    background: #fff;
    border: 1px dashed #c4d0d0;
    padding: 12px 16px;
    border-radius:10px;
    font-family: 'Courier New', monospace;
    font-size: .95rem;
    letter-spacing: 1px;
    color: var(--navy, #155059);
    word-break: break-all;
    user-select: all;
}

.app-icons {
    display: flex;
    gap: 16px;
    flex-wrap: wrap;
    margin-top: 8px;
}
.app-icon {
    background: #f3f4f6;
    padding: 8px 14px;
    border-radius: 6px;
    font-size: .85rem;
    color: #54686b;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

.code-confirm-input {
    width: 100%;
    max-width: 280px;
    padding: 12px 16px;
    font-size: 1.4rem;
    text-align: center;
    letter-spacing: 8px;
    font-family: 'Courier New', monospace;
    border: 2px solid #c4d0d0;
    border-radius: 10px;
    transition: border-color .15s, box-shadow .15s;
}
.code-confirm-input:focus {
    outline: 0;
    border-color: var(--navy, #155059);
    box-shadow: 0 0 0 4px rgba(21,80,89,.15);
}

.btn-primary {
    background: var(--navy, #155059);
    color: #fff;
    padding: 11px 22px;
    border: 0;
    border-radius:10px;
    font-size: .95rem;
    font-weight: 600;
    cursor: pointer;
}
.btn-primary:hover { background: #155059; }
.btn-cancel {
    background: #fff;
    color: #7e9094;
    border: 1px solid #c4d0d0;
    padding: 11px 22px;
    border-radius:10px;
    font-size: .95rem;
    cursor: pointer;
    text-decoration: none;
    display: inline-block;
}

.warn-box {
    background: #fdf3dd;
    border: 1px solid #f2c14e;
    border-radius:10px;
    padding: 14px;
    color: #c98a1e;
    font-size: .88rem;
    margin-top: 16px;
}
</style>

<div class="twofa-setup-container">

    <div class="twofa-card">
        <h2>🔐 Activer la double authentification</h2>
        <div class="desc">Renforcez la sécurité de votre compte en quelques minutes.</div>

        <div class="steps-list">

            <!-- Étape 1 : Installer l'app -->
            <div class="step-num">1</div>
            <div class="step-content">
                <h3>Installez une application d'authentification</h3>
                <p>Téléchargez l'une de ces applications gratuites sur votre smartphone :</p>
                <div class="app-icons">
                    <span class="app-icon">📱 Google Authenticator</span>
                    <span class="app-icon">📱 Microsoft Authenticator</span>
                    <span class="app-icon">📱 Authy</span>
                    <span class="app-icon">📱 1Password</span>
                </div>
            </div>

            <!-- Étape 2 : Scanner le QR -->
            <div class="step-num">2</div>
            <div class="step-content">
                <h3>Scannez ce QR code avec votre application</h3>
                <p>Ouvrez votre application, ajoutez un nouveau compte et scannez ce QR code :</p>
                <div class="qr-box">
                    <img src="<?= e($qrUrl) ?>" alt="QR Code 2FA">
                    <details style="margin-top:12px;">
                        <summary style="cursor:pointer; color:#7e9094; font-size:.85rem;">Impossible de scanner ? Saisir manuellement</summary>
                        <div style="margin-top:10px; text-align:left;">
                            <p style="font-size:.85rem; color:#7e9094; margin-bottom:8px;">Saisissez ce code dans votre application :</p>
                            <div class="secret-manual"><?= e($secretFormatted) ?></div>
                            <p style="font-size:.78rem; color:#9aa9ab; margin-top:8px;">
                                Type : <strong>Time-based</strong> · Algorithme : <strong>SHA1</strong> ·
                                Digits : <strong>6</strong> · Période : <strong>30s</strong>
                            </p>
                        </div>
                    </details>
                </div>
            </div>

            <!-- Étape 3 : Confirmer -->
            <div class="step-num">3</div>
            <div class="step-content">
                <h3>Saisissez le code à 6 chiffres affiché par l'application</h3>
                <p>Pour vérifier que tout fonctionne :</p>

                <form method="POST" action="/2fa/enable" style="margin-top:8px;">
                    <?php if (class_exists('Csrf')): ?>
                    <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                    <?php endif; ?>
                    <input type="text"
                           name="code"
                           class="code-confirm-input"
                           maxlength="6"
                           pattern="[0-9]{6}"
                           autocomplete="one-time-code"
                           inputmode="numeric"
                           placeholder="000000"
                           required
                           autofocus>

                    <div style="margin-top:14px; display:flex; gap:10px; flex-wrap:wrap;">
                        <button type="submit" class="btn-primary">✓ Activer la 2FA</button>
                        <a href="/profile?tab=security" class="btn-cancel">Annuler</a>
                    </div>
                </form>

            </div>
        </div>

        <div class="warn-box">
            ⚠️ <strong>Important :</strong> Une fois la 2FA activée, vous devrez saisir un code à chaque connexion.
            Vous recevrez aussi 10 codes de secours à conserver précieusement (ils dépanneront si vous perdez votre téléphone).
        </div>
    </div>

</div>

<script>
// Auto-format : ne garder que les chiffres
document.querySelectorAll('.code-confirm-input').forEach(input => {
    input.addEventListener('input', function() {
        this.value = this.value.replace(/\D/g, '');
    });
});
</script>
