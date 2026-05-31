<?php
/**
 * Vue : configuration des 4 niveaux d'auto-relance.
 * Variables : $rules, $statsByLevel, $pendingCount, $cabinetId
 */
$levelConfig = [
    1 => ['icon' => '🟢', 'label' => 'J+7 — Rappel courtois',  'color' => '#1f9d6b', 'description' => 'Premier rappel amical, ton informel'],
    2 => ['icon' => '🟡', 'label' => 'J+15 — Relance ferme',    'color' => '#e0a82e', 'description' => 'Relance plus appuyée'],
    3 => ['icon' => '🟠', 'label' => 'J+30 — Mise en demeure',  'color' => '#c98a1e', 'description' => 'Avertissement avec mention contentieux'],
    4 => ['icon' => '🔴', 'label' => 'J+45 — Dernier recours',  'color' => '#e0564a', 'description' => 'Dernière relance avant action judiciaire'],
];

$flash = getFlash();
?>

<div style="padding:24px;max-width:1200px;margin:0 auto;">

    <!-- Breadcrumb + titre -->
    <div style="margin-bottom:18px;">
        <a href="/parametrage" style="color:var(--text-light);text-decoration:none;font-size:.85rem;">← Paramétrage</a>
        <h1 style="font-size:1.6rem;color:var(--navy);margin:8px 0 4px 0;">
            🔔 Auto-relances factures impayées
        </h1>
        <p style="color:#7e9094;margin:0;font-size:.92rem;">
            Configuration des relances automatiques par email pour les factures impayées.
        </p>
    </div>

    <?php if ($flash): ?>
    <div style="margin-bottom:16px;padding:12px 16px;border-radius:10px;background:<?= $flash['type']==='success'?'#e6f6ef':($flash['type']==='error'?'#fce9e7':'#fdf3dd') ?>;color:<?= $flash['type']==='success'?'#1f9d6b':($flash['type']==='error'?'#b8392f':'#c98a1e') ?>;font-size:.88rem;">
        <?= e($flash['message']) ?>
    </div>
    <?php endif; ?>

    <!-- Stats résumé -->
    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-bottom:22px;">
        <div style="background:#fff;border-radius:10px;padding:14px 18px;box-shadow:0 2px 6px rgba(0,0,0,.06);border-left:4px solid #22808f;">
            <div style="font-size:.74rem;color:#666;text-transform:uppercase;letter-spacing:1px;font-weight:600;">📤 Envoyées (30j)</div>
            <div style="font-size:1.6rem;font-weight:800;color:var(--navy);margin-top:4px;">
                <?= array_sum($statsByLevel) ?>
            </div>
        </div>
        <div style="background:#fff;border-radius:10px;padding:14px 18px;box-shadow:0 2px 6px rgba(0,0,0,.06);border-left:4px solid <?= $pendingCount > 0 ? '#c98a1e' : '#1f9d6b' ?>;">
            <div style="font-size:.74rem;color:#666;text-transform:uppercase;letter-spacing:1px;font-weight:600;">📥 En attente d'envoi</div>
            <div style="font-size:1.6rem;font-weight:800;color:var(--navy);margin-top:4px;">
                <?= (int)$pendingCount ?>
            </div>
        </div>
        <div style="background:#fff;border-radius:10px;padding:14px 18px;box-shadow:0 2px 6px rgba(0,0,0,.06);border-left:4px solid #e0a82e;">
            <div style="font-size:.74rem;color:#666;text-transform:uppercase;letter-spacing:1px;font-weight:600;">⚙️ Niveaux actifs</div>
            <div style="font-size:1.6rem;font-weight:800;color:var(--navy);margin-top:4px;">
                <?= count(array_filter($rules, fn($r) => (int)$r['is_enabled'] === 1)) ?> / 4
            </div>
        </div>
    </div>

    <!-- Avertissement si tout est désactivé -->
    <?php if (count(array_filter($rules, fn($r) => (int)$r['is_enabled'] === 1)) === 0): ?>
    <div style="background:#fdf3dd;border:1px solid #f2c14e;border-radius:10px;padding:14px 18px;margin-bottom:22px;color:#c98a1e;">
        ℹ️ <strong>Toutes les règles sont désactivées.</strong> Les relances ne seront pas envoyées tant qu'au moins une règle n'est pas activée.
        Active une règle ci-dessous puis enregistre.
    </div>
    <?php endif; ?>

    <!-- Lien queue si en attente -->
    <?php if ($pendingCount > 0): ?>
    <div style="background:linear-gradient(135deg,#22808f 0%,#22808f 100%);color:#fff;border-radius:10px;padding:14px 18px;margin-bottom:22px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
        <div>
            📥 <strong><?= (int)$pendingCount ?> relance<?= $pendingCount > 1 ? 's' : '' ?></strong> en attente d'envoi (mode semi-auto).
        </div>
        <a href="/facturation/auto-relances-queue" style="background:#fff;color:#22808f;padding:8px 16px;border-radius:6px;text-decoration:none;font-weight:600;font-size:.85rem;">
            → Voir la queue
        </a>
    </div>
    <?php endif; ?>

    <!-- Formulaire -->
    <form method="POST" action="/parametrage/auto-relances/save" id="rulesForm">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">

        <!-- 4 niveaux -->
        <?php foreach ($rules as $rule):
            $level = (int)$rule['level'];
            $cfg = $levelConfig[$level] ?? null;
            if (!$cfg) continue;
            $stat30d = (int)($statsByLevel[$level] ?? 0);
        ?>
        <div style="background:#fff;border-radius:10px;box-shadow:0 2px 6px rgba(0,0,0,.06);margin-bottom:16px;overflow:hidden;">

            <!-- Header niveau -->
            <div style="padding:14px 20px;background:<?= e($cfg['color']) ?>10;border-bottom:1px solid <?= e($cfg['color']) ?>30;border-left:4px solid <?= e($cfg['color']) ?>;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
                <div style="display:flex;align-items:center;gap:12px;">
                    <span style="font-size:1.4rem;"><?= $cfg['icon'] ?></span>
                    <div>
                        <h3 style="margin:0;color:var(--navy);font-size:1.05rem;font-weight:700;">
                            <?= e($cfg['label']) ?>
                        </h3>
                        <p style="margin:2px 0 0;font-size:.78rem;color:#7e9094;">
                            <?= e($cfg['description']) ?>
                            <?php if ($stat30d > 0): ?>
                            · <strong style="color:<?= e($cfg['color']) ?>;"><?= $stat30d ?> envoi<?= $stat30d > 1 ? 's' : '' ?> 30j</strong>
                            <?php endif; ?>
                        </p>
                    </div>
                </div>

                <!-- Toggles enabled + auto -->
                <div style="display:flex;gap:14px;align-items:center;flex-wrap:wrap;">
                    <label style="display:flex;align-items:center;gap:6px;font-size:.85rem;color:var(--navy);cursor:pointer;font-weight:600;">
                        <input type="checkbox" name="levels[<?= $level ?>][is_enabled]" value="1"
                               <?= ((int)$rule['is_enabled'] === 1) ? 'checked' : '' ?>
                               style="width:16px;height:16px;cursor:pointer;accent-color:<?= e($cfg['color']) ?>;">
                        <span>Activé</span>
                    </label>
                    <label style="display:flex;align-items:center;gap:6px;font-size:.85rem;color:var(--navy);cursor:pointer;font-weight:600;">
                        <input type="checkbox" name="levels[<?= $level ?>][auto_send]" value="1"
                               <?= ((int)$rule['auto_send'] === 1) ? 'checked' : '' ?>
                               style="width:16px;height:16px;cursor:pointer;accent-color:#7a5bd6;">
                        <span>🤖 Envoi auto</span>
                    </label>
                </div>
            </div>

            <!-- Body — config -->
            <div style="padding:18px 20px;">
                <div style="display:grid;grid-template-columns:200px 1fr;gap:14px;margin-bottom:14px;align-items:center;">
                    <label style="font-size:.85rem;color:var(--navy);font-weight:600;">Délai (jours après échéance) :</label>
                    <div style="display:flex;align-items:center;gap:8px;">
                        <input type="number" name="levels[<?= $level ?>][days_after_due]"
                               value="<?= (int)$rule['days_after_due'] ?>"
                               min="1" max="365" required
                               style="width:80px;padding:6px 10px;border:1px solid #ddd;border-radius:6px;font-size:.88rem;">
                        <span style="color:#7e9094;font-size:.82rem;">jours après la date d'échéance</span>
                    </div>
                </div>

                <div style="margin-bottom:12px;">
                    <label style="display:block;font-size:.85rem;color:var(--navy);font-weight:600;margin-bottom:5px;">Sujet de l'email :</label>
                    <input type="text" name="levels[<?= $level ?>][subject]"
                           value="<?= e($rule['subject']) ?>"
                           required maxlength="500"
                           style="width:100%;padding:8px 12px;border:1px solid #ddd;border-radius:6px;font-size:.88rem;box-sizing:border-box;">
                </div>

                <div>
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:5px;">
                        <label style="font-size:.85rem;color:var(--navy);font-weight:600;">Corps de l'email (HTML) :</label>
                        <button type="button" onclick="previewTemplate(<?= $level ?>)"
                                style="background:#155059;color:#fff;padding:5px 12px;border:0;border-radius:6px;font-size:.78rem;cursor:pointer;font-weight:600;">
                            👁 Prévisualiser
                        </button>
                    </div>
                    <textarea name="levels[<?= $level ?>][template_html]"
                              required rows="8"
                              style="width:100%;padding:10px 12px;border:1px solid #ddd;border-radius:6px;font-size:.82rem;font-family:'Courier New', monospace;box-sizing:border-box;line-height:1.5;"><?= e($rule['template_html']) ?></textarea>
                </div>

                <!-- Variables disponibles -->
                <div style="margin-top:10px;padding:10px 12px;background:#f4f7f7;border-radius:6px;font-size:.78rem;color:#7e9094;">
                    <strong style="color:var(--navy);">Variables disponibles :</strong>
                    <code style="background:#fff;padding:2px 5px;border-radius:6px;cursor:pointer;" onclick="insertVar(<?= $level ?>, '{{client.name}}')">{{client.name}}</code>
                    <code style="background:#fff;padding:2px 5px;border-radius:6px;cursor:pointer;" onclick="insertVar(<?= $level ?>, '{{invoice.ref}}')">{{invoice.ref}}</code>
                    <code style="background:#fff;padding:2px 5px;border-radius:6px;cursor:pointer;" onclick="insertVar(<?= $level ?>, '{{invoice.total_ttc}}')">{{invoice.total_ttc}}</code>
                    <code style="background:#fff;padding:2px 5px;border-radius:6px;cursor:pointer;" onclick="insertVar(<?= $level ?>, '{{invoice.amount_due}}')">{{invoice.amount_due}}</code>
                    <code style="background:#fff;padding:2px 5px;border-radius:6px;cursor:pointer;" onclick="insertVar(<?= $level ?>, '{{invoice.date_echeance}}')">{{invoice.date_echeance}}</code>
                    <code style="background:#fff;padding:2px 5px;border-radius:6px;cursor:pointer;" onclick="insertVar(<?= $level ?>, '{{invoice.days_overdue}}')">{{invoice.days_overdue}}</code>
                    <code style="background:#fff;padding:2px 5px;border-radius:6px;cursor:pointer;" onclick="insertVar(<?= $level ?>, '{{cabinet.name}}')">{{cabinet.name}}</code>
                    <code style="background:#fff;padding:2px 5px;border-radius:6px;cursor:pointer;" onclick="insertVar(<?= $level ?>, '{{cabinet.signature}}')">{{cabinet.signature}}</code>
                    <span style="color:#9aa9ab;font-style:italic;">(clic pour insérer)</span>
                </div>
            </div>
        </div>
        <?php endforeach; ?>

        <!-- Aide modes -->
        <div style="background:#e6f1f9;border:1px solid #cfe6f5;border-radius:10px;padding:14px 18px;margin-bottom:18px;font-size:.85rem;color:#155059;line-height:1.6;">
            💡 <strong>Comprendre les modes :</strong><br>
            ✅ <strong>Activé</strong> : la règle est prise en compte (sinon elle est totalement ignorée).<br>
            🤖 <strong>Envoi auto</strong> : l'email est envoyé automatiquement par le cron quotidien (8h du matin).<br>
            ✋ <strong>Sans envoi auto</strong> = mode <strong>semi-automatique</strong> : la facture est mise en queue (page <a href="/facturation/auto-relances-queue" style="color:#155059;">"Queue auto-relances"</a>) et tu valides manuellement chaque envoi.
        </div>

        <!-- Boutons -->
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
            <a href="/parametrage" style="color:#7e9094;text-decoration:none;font-size:.88rem;">← Annuler</a>
            <button type="submit" style="padding:10px 24px;background:linear-gradient(135deg,#155059,#155059);color:#fff;border:0;border-radius:6px;font-size:.92rem;font-weight:600;cursor:pointer;">
                💾 Enregistrer les règles
            </button>
        </div>
    </form>

</div>

<!-- Modal preview -->
<div id="previewModal" style="display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,.6);z-index:9999;justify-content:center;align-items:center;padding:20px;">
    <div style="background:#fff;border-radius:14px;max-width:700px;width:100%;max-height:90vh;overflow:auto;box-shadow:0 20px 60px rgba(0,0,0,.3);">
        <div style="padding:16px 20px;border-bottom:1px solid #dde6e6;display:flex;justify-content:space-between;align-items:center;">
            <h3 style="margin:0;color:var(--navy);font-size:1.1rem;">👁 Prévisualisation email</h3>
            <button type="button" onclick="closePreview()" style="background:transparent;border:0;font-size:1.4rem;cursor:pointer;color:#7e9094;">&times;</button>
        </div>
        <div style="padding:20px;">
            <div style="background:#f4f7f7;padding:10px 14px;border-radius:6px;margin-bottom:16px;font-size:.84rem;">
                <strong>À :</strong> <span id="previewTo">—</span><br>
                <strong>Sujet :</strong> <span id="previewSubject">—</span>
            </div>
            <div id="previewIsDemo" style="display:none;background:#fdf3dd;color:#c98a1e;padding:8px 12px;border-radius:6px;margin-bottom:14px;font-size:.82rem;">
                ⚠️ Cet aperçu utilise des données fictives (aucune facture impayée trouvée).
            </div>
            <iframe id="previewFrame" style="width:100%;min-height:400px;border:1px solid #dde6e6;border-radius:6px;background:#fff;"></iframe>
        </div>
    </div>
</div>

<script>
function previewTemplate(level) {
    // Sauvegarder d'abord les valeurs en cours dans le formulaire (sans soumettre)
    // mais comme le serveur n'a pas encore les nouvelles valeurs, on prévisualise depuis ce qui est en DB
    fetch('/parametrage/auto-relances/preview?level=' + level, {
        headers: { 'Accept': 'application/json' },
        credentials: 'same-origin'
    })
    .then(r => r.json())
    .then(data => {
        if (!data.ok) {
            alert('Erreur preview : ' + (data.error || 'inconnue'));
            return;
        }
        document.getElementById('previewTo').textContent = data.to;
        document.getElementById('previewSubject').textContent = data.subject;
        document.getElementById('previewIsDemo').style.display = data.is_demo ? 'block' : 'none';

        // Charger le HTML dans l'iframe
        const iframe = document.getElementById('previewFrame');
        iframe.srcdoc = data.body_html;

        document.getElementById('previewModal').style.display = 'flex';
    })
    .catch(err => alert('Erreur : ' + err.message));
}

function closePreview() {
    document.getElementById('previewModal').style.display = 'none';
}

function insertVar(level, varName) {
    const ta = document.querySelector('textarea[name="levels[' + level + '][template_html]"]');
    if (!ta) return;
    const start = ta.selectionStart;
    const end = ta.selectionEnd;
    ta.value = ta.value.substring(0, start) + varName + ta.value.substring(end);
    ta.selectionStart = ta.selectionEnd = start + varName.length;
    ta.focus();
}

// Fermer modal en cliquant en dehors
document.getElementById('previewModal').addEventListener('click', function(e) {
    if (e.target === this) closePreview();
});
</script>

<style>
@media (max-width: 768px) {
    div[style*="grid-template-columns:repeat(3,1fr)"],
    div[style*="grid-template-columns:200px 1fr"] {
        grid-template-columns: 1fr !important;
    }
}
</style>
