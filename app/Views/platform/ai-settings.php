<!-- Platform : Configuration IA -->
<div style="max-width: 800px; margin: 0 auto; padding: 20px;">

    <div style="margin-bottom: 20px;">
        <h1 style="margin: 0 0 6px 0;">🤖 Configuration IA (Claude)</h1>
        <div style="color: var(--text-light); font-size: .88rem;">
            Extraction automatique des données depuis les PDF uploadés par les clients.
        </div>
    </div>

    <?php if (isset($aiEnabled) && $aiEnabled): ?>
    <div style="background: #e6f6ef; border-left: 4px solid #1f9d6b; padding: 10px 16px; border-radius: 6px; margin-bottom: 20px; font-size: .88rem; color: #15663f;">
        <strong>✅ IA activée</strong> — Les clients peuvent utiliser l'extraction automatique dans le portail.
    </div>
    <?php else: ?>
    <div style="background: #fdf3dd; border-left: 4px solid #c98a1e; padding: 10px 16px; border-radius: 6px; margin-bottom: 20px; font-size: .88rem; color: #c98a1e;">
        <strong>⚪ IA désactivée</strong> — Les clients saisiront leurs opérations manuellement.
    </div>
    <?php endif; ?>

    <form method="POST" action="/platform/ai-settings/save" style="background: #fff; padding: 24px; border-radius: 10px; box-shadow: 0 2px 6px rgba(0,0,0,.06);">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">

        <!-- Clé API -->
        <div style="margin-bottom: 20px;">
            <label style="display: block; font-weight: 600; color: var(--navy); margin-bottom: 6px;">
                Clé API Anthropic
                <span style="color: #e0564a;">*</span>
            </label>
            <input type="password" name="anthropic_api_key" id="apiKey"
                   value="<?= e($apiKeyMasked) ?>"
                   placeholder="sk-ant-..."
                   autocomplete="new-password"
                   style="width: 100%; padding: 10px 12px; border: 1px solid #ddd; border-radius: 6px; font-family: monospace; font-size: .88rem;">
            <div style="font-size: .78rem; color: var(--text-light); margin-top: 5px;">
                Obtenir une clé sur <a href="https://console.anthropic.com/settings/keys" target="_blank" style="color: var(--gold);">console.anthropic.com</a>.
                La clé est affichée masquée ; laissez-la telle quelle pour ne pas la modifier.
            </div>
            <button type="button" onclick="testKey()" id="btnTest"
                    style="margin-top: 8px; padding: 6px 14px; background: #7a5bd6; color: #fff; border: 0; border-radius: 6px; cursor: pointer; font-size: .82rem;">
                🧪 Tester la clé
            </button>
            <span id="testResult" style="margin-left: 10px; font-size: .82rem;"></span>
        </div>

        <!-- Modèle -->
        <div style="margin-bottom: 20px;">
            <label style="display: block; font-weight: 600; color: var(--navy); margin-bottom: 6px;">
                Modèle Claude
            </label>
            <select name="ai_model" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px; font-size: .88rem;">
                <option value="claude-haiku-4-5-20251001" <?= $model === 'claude-haiku-4-5-20251001' ? 'selected' : '' ?>>
                    Claude Haiku 4.5 — Rapide, économique (~0.001€/facture) — RECOMMANDÉ
                </option>
                <option value="claude-sonnet-4-6" <?= $model === 'claude-sonnet-4-6' ? 'selected' : '' ?>>
                    Claude Sonnet 4.6 — Équilibre vitesse/précision (~0.005€/facture)
                </option>
                <option value="claude-opus-4-7" <?= $model === 'claude-opus-4-7' ? 'selected' : '' ?>>
                    Claude Opus 4.7 — Précision maximale (~0.025€/facture)
                </option>
            </select>
            <div style="font-size: .78rem; color: var(--text-light); margin-top: 5px;">
                Haiku 4.5 est largement suffisant pour les factures marocaines standards.
            </div>
        </div>

        <!-- Activation -->
        <div style="margin-bottom: 24px; padding: 12px; background: #eaf0f0; border-radius: 6px;">
            <label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                <input type="checkbox" name="ai_enabled" value="1" <?= $aiEnabled ? 'checked' : '' ?>
                       style="width: 18px; height: 18px; cursor: pointer;">
                <div>
                    <div style="font-weight: 600; color: var(--navy);">Activer l'extraction IA pour les clients</div>
                    <div style="font-size: .78rem; color: var(--text-light);">Les boutons "🤖 Extraire" apparaîtront dans le portail.</div>
                </div>
            </label>
        </div>

        <!-- Usage -->
        <div style="margin-bottom: 20px; padding: 14px; background: #fdf3dd; border-radius: 6px; border-left: 4px solid #c98a1e;">
            <div style="font-weight: 600; color: var(--navy); margin-bottom: 6px;">📊 Usage du mois (<?= $usageMonth ?>)</div>
            <div style="font-size: .88rem; color: #666;">
                <?= $usageCount ?> appel<?= $usageCount > 1 ? 's' : '' ?> IA effectué<?= $usageCount > 1 ? 's' : '' ?>
                · Coût estimé : <strong><?= number_format($usageCount * 0.002, 2) ?> €</strong>
                <span style="color: var(--text-light);">(~0.002€ par document)</span>
            </div>
        </div>

        <!-- Actions -->
        <div style="display: flex; gap: 10px;">
            <button type="submit" style="padding: 10px 24px; background: var(--gold); color: var(--navy); border: 0; border-radius: 6px; font-weight: 700; cursor: pointer;">
                💾 Enregistrer
            </button>
            <a href="/platform" style="padding: 10px 20px; background: #eaf0f0; color: var(--navy); border: 1px solid #ddd; border-radius: 6px; text-decoration: none; display: inline-block;">
                Annuler
            </a>
        </div>
    </form>

    <!-- Aide -->
    <div style="margin-top: 24px; padding: 16px; background: #e6f1f9; border-radius:10px; border-left: 4px solid #2d7fb8;">
        <div style="font-weight: 600; color: #155059; margin-bottom: 8px;">💡 Comment ça marche ?</div>
        <div style="font-size: .85rem; color: #103c42; line-height: 1.6;">
            Quand le client clique sur <strong>"🤖 Extraire"</strong> sur un document PDF :<br>
            1. Le PDF est envoyé chiffré à l'API Anthropic<br>
            2. Claude analyse et extrait les données structurées (date, tiers, HT, TVA, TTC, ICE...)<br>
            3. Les données reviennent en JSON et pré-remplissent le tableau de saisie<br>
            4. Le client vérifie, corrige si besoin, puis envoie au cabinet<br>
            <br>
            <strong>Coûts</strong> : environ <strong>0.002 €/document</strong> avec Haiku 4.5.<br>
            <strong>Vitesse</strong> : 3-8 secondes par document.<br>
            <strong>Précision</strong> : 90-99% sur factures standards.
        </div>
    </div>
</div>

<script>
function testKey() {
    const btn = document.getElementById('btnTest');
    const result = document.getElementById('testResult');
    const key = document.getElementById('apiKey').value;

    btn.disabled = true;
    btn.textContent = '⏳ Test en cours...';
    result.textContent = '';

    const body = new URLSearchParams();
    body.append('_token', <?= json_encode(Csrf::token()) ?>);
    body.append('anthropic_api_key', key);

    fetch('/platform/ai-settings/test', {
        method: 'POST',
        credentials: 'same-origin',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: body.toString(),
    }).then(r => r.json()).then(d => {
        btn.disabled = false;
        btn.textContent = '🧪 Tester la clé';
        if (d.success) {
            result.innerHTML = '<span style="color:#1f9d6b;font-weight:600;">✅ ' + (d.message || 'Clé valide') + '</span>';
        } else {
            result.innerHTML = '<span style="color:#e0564a;font-weight:600;">❌ ' + (d.error || 'Erreur') + '</span>';
        }
    }).catch(err => {
        btn.disabled = false;
        btn.textContent = '🧪 Tester la clé';
        result.innerHTML = '<span style="color:#e0564a;font-weight:600;">❌ Erreur réseau</span>';
    });
}
</script>
