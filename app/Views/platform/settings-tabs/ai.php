<!-- Tab IA (basé sur la config existante) -->
<h2>🤖 Extraction IA (Claude)</h2>
<div class="panel-subtitle">Configuration de l'API Anthropic pour l'extraction automatique des PDF.</div>

<?php
$aiEnabled = ($ai['ai_enabled'] ?? '0') === '1';
$usageCount = (int)($ai['ai_usage_count'] ?? 0);
$usageMonth = $ai['ai_usage_month'] ?? date('Y-m');
?>

<?php if ($aiEnabled): ?>
<div class="alert-success">
    ✅ <strong>IA activée</strong> — Les clients peuvent utiliser l'extraction automatique dans le portail.
</div>
<?php else: ?>
<div class="alert-warning">
    ⚪ <strong>IA désactivée</strong> — Les clients saisiront leurs opérations manuellement.
</div>
<?php endif; ?>

<form method="POST" action="/platform/ai-settings/save">
    <input type="hidden" name="_token" value="<?= Csrf::token() ?>">

    <div class="form-row">
        <div>
            <div class="form-label">Clé API Anthropic *</div>
            <div class="form-help">
                Obtenir sur <a href="https://console.anthropic.com/settings/keys" target="_blank">console.anthropic.com</a><br>
                La clé est affichée masquée — laissez telle quelle pour ne pas la modifier.
            </div>
        </div>
        <div class="form-control">
            <input type="password" name="anthropic_api_key" id="apiKey" value="<?= e($ai['anthropic_api_key_masked'] ?? '') ?>" placeholder="sk-ant-..." autocomplete="new-password" style="font-family:monospace;">
            <div style="margin-top:8px;">
                <button type="button" onclick="testAiKey()" id="btnTestAi" class="btn-secondary">🧪 Tester la clé</button>
                <span id="testAiResult" style="margin-left:10px;font-size:.85rem;"></span>
            </div>
        </div>
    </div>

    <div class="form-row">
        <div>
            <div class="form-label">Modèle Claude</div>
            <div class="form-help">Haiku est largement suffisant pour factures marocaines</div>
        </div>
        <div class="form-control">
            <select name="ai_model" style="max-width:500px;">
                <option value="claude-haiku-4-5-20251001" <?= ($ai['ai_model'] ?? '') === 'claude-haiku-4-5-20251001' ? 'selected' : '' ?>>
                    Claude Haiku 4.5 — Rapide, économique (~0.002€/facture) — RECOMMANDÉ
                </option>
                <option value="claude-sonnet-4-6" <?= ($ai['ai_model'] ?? '') === 'claude-sonnet-4-6' ? 'selected' : '' ?>>
                    Claude Sonnet 4.6 — Équilibré (~0.005€/facture)
                </option>
                <option value="claude-opus-4-7" <?= ($ai['ai_model'] ?? '') === 'claude-opus-4-7' ? 'selected' : '' ?>>
                    Claude Opus 4.7 — Précision max (~0.025€/facture)
                </option>
            </select>
        </div>
    </div>

    <div class="form-row">
        <div>
            <div class="form-label">Activer IA pour les clients</div>
            <div class="form-help">Si désactivé, le bouton "🤖 Extraire" n'apparaîtra pas dans le portail</div>
        </div>
        <div class="form-control">
            <label class="toggle-switch">
                <input type="checkbox" name="ai_enabled" value="1" <?= $aiEnabled ? 'checked' : '' ?>>
                <span><strong>Activer l'extraction IA</strong></span>
            </label>
        </div>
    </div>

    <div class="save-bar">
        <button type="submit" class="btn-save">💾 Enregistrer IA</button>
    </div>
</form>

<!-- Stats usage -->
<div style="background:#fdf3dd;padding:16px 20px;border-radius:10px;margin-top:24px;border-left:4px solid #c98a1e;">
    <div style="font-weight:700;color:var(--navy);margin-bottom:6px;">📊 Usage du mois (<?= e($usageMonth) ?>)</div>
    <div style="font-size:.88rem;color:#666;">
        <?= $usageCount ?> appel<?= $usageCount > 1 ? 's' : '' ?> IA effectué<?= $usageCount > 1 ? 's' : '' ?>
        · Coût estimé : <strong><?= number_format($usageCount * 0.002, 3) ?> €</strong>
        <span style="color:var(--text-light);">(~0.002€/document avec Haiku)</span>
    </div>
</div>

<script>
function testAiKey() {
    const btn = document.getElementById('btnTestAi');
    const result = document.getElementById('testAiResult');
    const key = document.getElementById('apiKey').value;

    btn.disabled = true;
    btn.textContent = '⏳ Test...';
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
    }).catch(() => {
        btn.disabled = false;
        btn.textContent = '🧪 Tester la clé';
        result.innerHTML = '<span style="color:#e0564a;">❌ Erreur réseau</span>';
    });
}
</script>
