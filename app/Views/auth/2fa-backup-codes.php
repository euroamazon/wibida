<?php
/**
 * Affichage des codes de secours.
 * VARIABLE : $codes (array de strings format XXXX-XXXX, déjà retiré de la session après affichage).
 *
 * Cette page n'est affichée qu'UNE SEULE FOIS après activation ou régénération.
 */
?>

<style>
.bc-container { max-width: 720px; margin: 0 auto; }

.bc-card {
    background: #fff;
    border: 1px solid #dde6e6;
    border-radius:14px;
    padding: 32px;
    margin-bottom: 20px;
}

.bc-success {
    background: linear-gradient(135deg, #1f9d6b 0%, #1f9d6b 100%);
    color: #fff;
    padding: 20px 24px;
    border-radius: 10px;
    margin-bottom: 24px;
    display: flex;
    align-items: center;
    gap: 16px;
}
.bc-success .ico { font-size: 2rem; }
.bc-success h2 { margin: 0; font-size: 1.2rem; }
.bc-success p  { margin: 4px 0 0 0; font-size: .9rem; opacity: .9; }

.bc-warn {
    background: #fce9e7;
    border: 2px solid #f0a59d;
    border-radius: 10px;
    padding: 20px;
    margin-bottom: 24px;
    color: #c0392b;
}
.bc-warn h3 {
    margin: 0 0 8px 0;
    font-size: 1.05rem;
    color: #c0392b;
}
.bc-warn ul {
    margin: 8px 0 0 0;
    padding-left: 20px;
    font-size: .9rem;
}
.bc-warn ul li { margin-bottom: 4px; }

.codes-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 10px;
    background: #f4f7f7;
    border: 2px dashed #c4d0d0;
    border-radius: 10px;
    padding: 20px;
    margin-bottom: 20px;
}
.code-item {
    background: #fff;
    border: 1px solid #dde6e6;
    padding: 12px 16px;
    border-radius: 6px;
    font-family: 'Courier New', monospace;
    font-size: 1.05rem;
    text-align: center;
    color: var(--navy, #155059);
    font-weight: 600;
    letter-spacing: 1px;
    user-select: all;
}

.bc-actions {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    margin-top: 20px;
    padding-top: 20px;
    border-top: 1px solid #dde6e6;
}
.btn {
    padding: 10px 20px;
    border-radius:10px;
    border: 0;
    font-size: .9rem;
    font-weight: 500;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all .15s;
}
.btn-primary { background: var(--navy, #155059); color: #fff; }
.btn-primary:hover { background: #155059; }
.btn-secondary { background: #f3f4f6; color: #54686b; border: 1px solid #c4d0d0; }
.btn-secondary:hover { background: #dde6e6; }
.btn-success { background: #1f9d6b; color: #fff; }
.btn-success:hover { background: #15663f; }

@media print {
    body { background: #fff !important; }
    .sidebar, .topbar, .bc-actions, .sb-footer, header, nav { display: none !important; }
    .bc-card { box-shadow: none !important; border: 1px solid #000 !important; }
    .codes-grid { background: #fff !important; }
}
</style>

<div class="bc-container">

    <div class="bc-success">
        <div class="ico">🎉</div>
        <div>
            <h2>2FA activée avec succès !</h2>
            <p>Votre compte est maintenant protégé par la double authentification.</p>
        </div>
    </div>

    <div class="bc-card">
        <h2 style="margin-top:0;">🔑 Vos 10 codes de secours</h2>
        <p style="color:#7e9094; margin-bottom:20px;">
            Ces codes vous permettent de vous connecter si vous perdez votre téléphone.
            <strong>Chaque code est à usage unique.</strong>
        </p>

        <div class="codes-grid" id="codes-grid">
            <?php foreach ($codes as $code): ?>
            <div class="code-item"><?= e($code) ?></div>
            <?php endforeach; ?>
        </div>

        <div class="bc-warn">
            <h3>⚠️ Conservez ces codes en lieu sûr</h3>
            <ul>
                <li><strong>Imprimez-les</strong> et rangez-les dans un endroit sécurisé</li>
                <li><strong>Téléchargez-les</strong> dans un fichier protégé (gestionnaire de mots de passe)</li>
                <li><strong>Ne les partagez avec personne</strong></li>
                <li><strong>Cette page ne sera plus jamais affichée.</strong> Si vous les perdez, vous devrez en générer de nouveaux (les anciens seront invalidés).</li>
            </ul>
        </div>

        <div class="bc-actions">
            <button onclick="window.print()" class="btn btn-primary">🖨️ Imprimer</button>
            <button onclick="downloadCodes()" class="btn btn-secondary">💾 Télécharger (.txt)</button>
            <button onclick="copyCodes()" class="btn btn-secondary" id="copy-btn">📋 Copier dans le presse-papier</button>
            <a href="/profile?tab=security" class="btn btn-success">✓ J'ai sauvegardé mes codes</a>
        </div>
    </div>

</div>

<script>
const codes = <?= json_encode($codes) ?>;

function downloadCodes() {
    const date = new Date().toLocaleString('fr-FR');
    const content = [
        'CabExpert — Codes de secours 2FA',
        '=================================',
        '',
        'Généré le : ' + date,
        '',
        'IMPORTANT : Conservez ces codes en lieu sûr.',
        'Chaque code est à usage unique.',
        '',
        '----- Codes -----',
        '',
        ...codes.map((c, i) => (i + 1).toString().padStart(2, '0') + '. ' + c),
        '',
        '-----------------',
        '',
        'En cas de perte de votre téléphone, utilisez l\'un de ces codes',
        'à la place du code TOTP lors de la connexion.',
    ].join('\n');

    const blob = new Blob([content], { type: 'text/plain;charset=utf-8' });
    const a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = 'cabexpert-2fa-backup-codes.txt';
    a.click();
    URL.revokeObjectURL(a.href);
}

function copyCodes() {
    const text = codes.join('\n');
    navigator.clipboard.writeText(text).then(() => {
        const btn = document.getElementById('copy-btn');
        const orig = btn.innerHTML;
        btn.innerHTML = '✓ Copié !';
        setTimeout(() => btn.innerHTML = orig, 2000);
    });
}
</script>
