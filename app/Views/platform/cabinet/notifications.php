<?php
/**
 * Onglet Notifications super admin par cabinet — Lot 5.
 * Variables : $cabinet, $stats, $activeTab, $config, $triggerLabels
 */
$cabId = (int)$cabinet['id'];

// Catégoriser les triggers (pour grouper visuellement)
$triggerCategories = [
    'Quotas & Usage'  => ['quota_80', 'quota_100'],
    'Abonnement'      => ['trial_ending_7', 'subscription_ending_7', 'payment_failed'],
    'Santé technique' => ['errors_fatal'],
    'Utilisateurs'    => ['user_created', 'first_login_new_user'],
];
?>

<?php include __DIR__ . '/_header.php'; ?>

<style>
.nf-grid { display: grid; grid-template-columns: 1fr 1.4fr; gap: 16px; }
@media (max-width: 1100px) { .nf-grid { grid-template-columns: 1fr; } }
.nf-card {
    background: #fff;
    border-radius: 10px;
    padding: 18px 20px;
    box-shadow: 0 2px 6px rgba(0,0,0,.06);
    margin-bottom: 14px;
}
.nf-card h3 {
    margin: 0 0 12px;
    color: #155059;
    font-size: 1.05rem;
    font-weight: 700;
}
.nf-channel {
    background: #f4f7f7;
    border: 1px solid #dde6e6;
    border-radius:10px;
    padding: 12px 14px;
    margin-bottom: 12px;
}
.nf-channel.active { background: #e6f6ef; border-color: #e6f6ef; }
.nf-channel h4 {
    margin: 0 0 6px;
    font-size: .92rem;
    color: #155059;
    display: flex;
    align-items: center;
    gap: 7px;
}
.nf-channel small { font-size: .75rem; color: #7e9094; }
.nf-channel input[type=text], .nf-channel input[type=email] {
    width: 100%;
    padding: 7px 10px;
    border: 1px solid #b6c4c4;
    border-radius: 6px;
    font-size: .85rem;
    margin-top: 6px;
    font-family: monospace;
}

.nf-cat-title {
    margin: 16px 0 6px;
    color: #5a6b6e;
    font-size: .76rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .05em;
}
.nf-cat-title:first-child { margin-top: 0; }
.nf-trigger {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    padding: 10px 12px;
    border-radius:10px;
    transition: background .12s;
    border: 1px solid transparent;
    margin-bottom: 5px;
}
.nf-trigger:hover { background: #f4f7f7; }
.nf-trigger.enabled { background: #e6f6ef; border-color: #e6f6ef; }
.nf-trigger .icn { font-size: 1.1rem; flex-shrink: 0; margin-top: 1px; }
.nf-trigger .meta { flex: 1; min-width: 0; }
.nf-trigger .lbl { font-weight: 700; color: #155059; font-size: .88rem; }
.nf-trigger .desc { font-size: .76rem; color: #7e9094; margin-top: 2px; }

.tog-switch {
    position: relative;
    display: inline-block;
    width: 38px; height: 22px;
    flex-shrink: 0;
}
.tog-switch input { display: none; }
.tog-slider {
    position: absolute; inset: 0;
    background: #b6c4c4;
    border-radius:18px;
    cursor: pointer;
    transition: background .2s;
}
.tog-slider::before {
    content: ''; position: absolute;
    top: 2px; left: 2px;
    width: 18px; height: 18px;
    background: #fff;
    border-radius: 50%;
    transition: transform .2s;
    box-shadow: 0 1px 3px rgba(0,0,0,.2);
}
.tog-switch input:checked + .tog-slider { background: #1f9d6b; }
.tog-switch input:checked + .tog-slider::before { transform: translateX(16px); }

.btn-nf {
    padding: 9px 18px;
    border-radius:10px;
    border: 0;
    font-size: .88rem;
    font-weight: 700;
    cursor: pointer;
}
.btn-nf.primary { background: #1f9d6b; color: #fff; }
.btn-nf.primary:hover { background: #1f9d6b; }
.btn-nf.secondary { background: #fff; color: #155059; border: 1px solid #b6c4c4; }
.btn-nf.secondary:hover { background: #eaf0f0; }
</style>

<form method="POST" action="/platform/cabinets/notifications/save" id="nf-form">
<input type="hidden" name="_token" value="<?= Csrf::token() ?>">
<input type="hidden" name="cabinet_id" value="<?= $cabId ?>">

<div style="max-width:1400px;">

<div class="nf-grid">

    <!-- Colonne gauche : canaux -->
    <div>
        <div class="nf-card">
            <h3>📡 Canaux de réception</h3>
            <p style="margin:0 0 14px;font-size:.85rem;color:#7e9094;">
                Définissez où les super admins reçoivent les alertes pour ce cabinet. Plusieurs canaux peuvent être combinés.
            </p>

            <div class="nf-channel <?= !empty($config['channels']['in_app']) ? 'active' : '' ?>">
                <h4>
                    🔔 Notifications in-app
                    <label class="tog-switch" style="margin-left:auto;">
                        <input type="checkbox" name="in_app" value="1" <?= !empty($config['channels']['in_app']) ? 'checked' : '' ?>>
                        <span class="tog-slider"></span>
                    </label>
                </h4>
                <small>Affichage dans la cloche notifications de tous les super admins.</small>
            </div>

            <div class="nf-channel <?= !empty($config['channels']['email']) ? 'active' : '' ?>">
                <h4>📧 Email(s)</h4>
                <small>Une ou plusieurs adresses séparées par virgule (max 5).</small>
                <input type="text" name="email"
                       value="<?= e((string)$config['channels']['email']) ?>"
                       placeholder="admin@aco.ma, billing@aco.ma">
            </div>

            <div class="nf-channel <?= !empty($config['channels']['slack_webhook']) ? 'active' : '' ?>">
                <h4>💬 Webhook Slack</h4>
                <small>URL d'incoming webhook (format <code></code>).</small>
                <input type="text" name="slack_webhook"
                       value="<?= e((string)$config['channels']['slack_webhook']) ?>"
                       placeholder="">
            </div>

            <div style="margin-top:14px;display:flex;gap:8px;flex-wrap:wrap;">
                <button type="submit" class="btn-nf primary">💾 Enregistrer</button>
                <button type="button" class="btn-nf secondary" id="btn-test">🧪 Test</button>
            </div>
        </div>

        <div class="nf-card" style="background:#e6f1f9;border:1px solid #e6f1f9;">
            <h3 style="color:#155059;">💡 Comment ça marche</h3>
            <p style="margin:0;font-size:.84rem;color:#155059;line-height:1.5;">
                Quand un déclencheur (à droite) survient pour ce cabinet, une notification est envoyée
                sur tous les canaux activés ici. Les triggers sont vérifiés :
            </p>
            <ul style="margin:8px 0 0 18px;font-size:.82rem;color:#155059;">
                <li>Quotas : par le cron <code>/cron/usage-snapshots</code> (1× par jour)</li>
                <li>Trial / abonnement expirant : à venir dans un prochain lot</li>
                <li>Erreurs fatales : déclenché par <code>ErrorLogger</code> dès l'incident</li>
            </ul>
        </div>
    </div>

    <!-- Colonne droite : déclencheurs -->
    <div class="nf-card">
        <h3>🎯 Déclencheurs (triggers)</h3>
        <p style="margin:0 0 14px;font-size:.85rem;color:#7e9094;">
            Activez les événements pour lesquels vous voulez être prévenu pour ce cabinet.
        </p>

        <?php foreach ($triggerCategories as $catLabel => $triggerKeys): ?>
        <div class="nf-cat-title"><?= e($catLabel) ?></div>
        <?php foreach ($triggerKeys as $key):
            if (!isset($triggerLabels[$key])) continue;
            $t = $triggerLabels[$key];
            $enabled = !empty($config['triggers'][$key]);
        ?>
        <label class="nf-trigger <?= $enabled ? 'enabled' : '' ?>">
            <span class="icn"><?= e($t['icon']) ?></span>
            <div class="meta">
                <div class="lbl"><?= e($t['label']) ?></div>
                <div class="desc"><?= e($t['desc']) ?></div>
            </div>
            <span class="tog-switch">
                <input type="checkbox" name="triggers[<?= e($key) ?>]" value="1" <?= $enabled ? 'checked' : '' ?>>
                <span class="tog-slider"></span>
            </span>
        </label>
        <?php endforeach; ?>
        <?php endforeach; ?>
    </div>

</div>

</div>
</form>

<!-- Form caché pour le bouton Test -->
<form method="POST" action="/platform/cabinets/notifications/test" id="nf-test-form" style="display:none;">
    <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
    <input type="hidden" name="cabinet_id" value="<?= $cabId ?>">
</form>

<script>
(function(){
'use strict';
// Highlight visuel à la cocher/décocher
document.querySelectorAll('.nf-trigger input[type=checkbox]').forEach(cb => {
    cb.addEventListener('change', () => {
        cb.closest('.nf-trigger').classList.toggle('enabled', cb.checked);
    });
});
document.querySelectorAll('.nf-channel input[type=checkbox], .nf-channel input[type=text]').forEach(inp => {
    inp.addEventListener('change', () => {
        const channel = inp.closest('.nf-channel');
        const cb = channel.querySelector('input[type=checkbox]');
        const txt = channel.querySelector('input[type=text]');
        const isActive = (cb && cb.checked) || (txt && txt.value.trim() !== '');
        channel.classList.toggle('active', isActive);
    });
});

// Bouton test : sauvegarde puis test (sinon test sur ancienne valeur)
document.getElementById('btn-test').addEventListener('click', () => {
    if (confirm('Cela va sauvegarder la configuration actuelle puis envoyer une notification de test sur tous les canaux activés. Continuer ?')) {
        // Sauvegarde le form principal
        const mainForm = document.getElementById('nf-form');
        const fd = new FormData(mainForm);
        fetch(mainForm.action, { method: 'POST', body: fd })
            .then(() => {
                // Puis trigger le test
                document.getElementById('nf-test-form').submit();
            });
    }
});
})();
</script>
