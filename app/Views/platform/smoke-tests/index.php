<?php /** @var array $cabinets */ /** @var int $totalRoutes */ ?>
<style>
.st-header { background: white; padding: 24px; border-radius: 10px; margin-bottom: 18px; box-shadow: 0 1px 3px rgba(0,0,0,.08); }
.st-stats { display: grid; grid-template-columns: repeat(5, 1fr); gap: 12px; margin: 16px 0; }
.st-stat { padding: 14px; border-radius:10px; text-align: center; }
.st-stat .v { font-size: 1.8rem; font-weight: 800; }
.st-stat .l { font-size: .78rem; color: #555; text-transform: uppercase; letter-spacing: .3px; margin-top: 4px; }
.st-stat.total { background: #eaf0f0; }
.st-stat.pass { background: #e6f6ef; color: #15663f; }
.st-stat.fail { background: #fce9e7; color: #b8392f; }
.st-stat.warn { background: #fdf3dd; color: #c98a1e; }
.st-stat.skip { background: #e2e3e5; color: #555; }

.st-progress { width: 100%; height: 6px; background: #eaf0f0; border-radius:6px; overflow: hidden; margin: 12px 0; }
.st-progress-bar { height: 100%; background: linear-gradient(90deg, #e0a82e, #e0a82e); width: 0%; transition: width .3s ease; }

.st-results { background: white; border-radius: 10px; box-shadow: 0 1px 3px rgba(0,0,0,.08); overflow: hidden; }
.st-group { border-bottom: 1px solid #eaf0f0; }
.st-group-h { padding: 14px 20px; background: #f4f7f7; font-weight: 700; color: var(--navy); display: flex; justify-content: space-between; align-items: center; }
.st-result { padding: 10px 20px; border-bottom: 1px solid #eaf0f0; display: grid; grid-template-columns: 30px 1fr auto auto; gap: 12px; align-items: center; font-size: .88rem; }
.st-result:last-child { border-bottom: none; }
.st-result.pass { background: white; }
.st-result.fail { background: #fce9e7; }
.st-result.warn { background: #fdf3dd; }
.st-result.skip { background: #f4f7f7; opacity: .6; }
.st-result-icon { font-size: 1.2rem; text-align: center; }
.st-result-name { font-weight: 600; color: var(--navy); }
.st-result-path { font-family: monospace; font-size: .78rem; color: #666; word-break: break-all; }
.st-result-meta { font-size: .78rem; color: #888; }
.st-result-msg { font-size: .82rem; color: #e0564a; }
.st-result.warn .st-result-msg { color: #c98a1e; }
.st-result.pass .st-result-msg { color: #15663f; }

.st-empty { padding: 40px; text-align: center; color: #888; }
</style>

<div class="bc">
    <a href="/platform/dashboard">🏠 Plateforme</a><span class="sep">/</span><span class="cur">Smoke Tests</span>
</div>

<div class="st-header">
    <h2 style="margin:0 0 8px;color:var(--navy);">🧪 Smoke Tests automatiques</h2>
    <p style="color:#666;margin:0 0 16px;">
        Exécute une batterie de tests qui visite <strong><?= (int)$totalRoutes ?> routes</strong> de l'application
        et détecte automatiquement : erreurs HTTP 500, méthodes manquantes, fatales PHP, pages vides, warnings, deprecations.
    </p>

    <div style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap;">
        <div class="fg" style="margin-bottom:0;flex:0 0 220px;">
            <label>Cabinet à tester</label>
            <select id="cabinet_id">
                <?php foreach ($cabinets as $c): ?>
                <option value="<?= (int)$c['id'] ?>"><?= e((string)($c['name'] ?? '')) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="fg" style="margin-bottom:0;flex:1;min-width:240px;">
            <label>URL de base (vide = auto-détectée)</label>
            <input type="text" id="base_url" placeholder="auto: <?= e((string)((!empty($_SERVER['HTTPS']) ? 'https' : 'http') . '://[slug].' . Tenant::mainDomain())) ?>">
        </div>
    </div>

    <div style="background:#fdf3dd;border:1px solid #f2c14e;border-radius:6px;padding:12px 16px;margin:14px 0 8px;font-size:.85rem;color:#666;">
        ℹ️ <strong>Authentification recommandée</strong> : CabExpert isole les sessions par cabinet. Pour tester un cabinet précis, fournissez les identifiants d'un utilisateur de ce cabinet ci-dessous. Sinon les tests vont retourner "auth perdue" sur toutes les routes.
    </div>

    <div style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap;">
        <div class="fg" style="margin-bottom:0;flex:1;min-width:200px;">
            <label>Email (utilisateur du cabinet)</label>
            <input type="email" id="auth_email" placeholder="admin@cabexpert.com" autocomplete="off">
        </div>
        <div class="fg" style="margin-bottom:0;flex:1;min-width:200px;">
            <label>Mot de passe</label>
            <input type="password" id="auth_password" placeholder="••••••••" autocomplete="off">
        </div>
        <button id="btn-run" class="btn btn-navy" style="height:38px;">▶️ Lancer les tests</button>
        <a href="/platform/smoke-tests/history" class="btn btn-out" style="height:38px;line-height:22px;">📋 Historique</a>
    </div>

    <!-- Profile client (pour tester /portail/*) -->
    <details style="margin-top:14px;background:#f4f7f7;border-radius:6px;padding:10px 14px;">
        <summary style="cursor:pointer;font-weight:600;color:#555;font-size:.9rem;">
            🧑‍💼 Profile client (optionnel) — pour tester le portail client
        </summary>
        <div style="margin-top:10px;font-size:.82rem;color:#666;margin-bottom:10px;">
            ℹ️ Les routes <code>/portail/*</code> nécessitent un user dont l'email matche un client du cabinet.
            Si tu fournis ces identifiants, ces routes seront testées avec ce profile au lieu d'être skippées.
        </div>
        <div style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap;">
            <div class="fg" style="margin-bottom:0;flex:1;min-width:200px;">
                <label>Email du user-client</label>
                <input type="email" id="client_email" placeholder="contact@atlas.ma" autocomplete="off">
            </div>
            <div class="fg" style="margin-bottom:0;flex:1;min-width:200px;">
                <label>Mot de passe</label>
                <input type="password" id="client_password" placeholder="••••••••" autocomplete="off">
            </div>
        </div>
    </details>
</div>

<!-- Progress -->
<div id="progress-section" style="display:none;background:white;padding:18px 24px;border-radius:10px;box-shadow:0 1px 3px rgba(0,0,0,.08);margin-bottom:18px;">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
        <strong id="progress-text">⏳ Démarrage...</strong>
        <span id="progress-time" style="color:#888;font-size:.85rem;"></span>
    </div>
    <div class="st-progress"><div class="st-progress-bar" id="progress-bar"></div></div>
</div>

<!-- Stats -->
<div id="stats-section" style="display:none;">
    <div class="st-stats">
        <div class="st-stat total"><div class="v" id="stat-total">0</div><div class="l">Total</div></div>
        <div class="st-stat pass"><div class="v" id="stat-pass">0</div><div class="l">✅ OK</div></div>
        <div class="st-stat fail"><div class="v" id="stat-fail">0</div><div class="l">❌ Échec</div></div>
        <div class="st-stat warn"><div class="v" id="stat-warn">0</div><div class="l">⚠️ Avert.</div></div>
        <div class="st-stat skip"><div class="v" id="stat-skip">0</div><div class="l">⏭️ Skip</div></div>
    </div>

    <!-- Barre d'export -->
    <div id="export-bar" style="background:white;padding:12px 16px;border-radius:10px;margin-bottom:14px;display:flex;gap:8px;align-items:center;flex-wrap:wrap;box-shadow:0 1px 2px rgba(0,0,0,.05);">
        <span style="font-size:.88rem;color:#555;margin-right:auto;">📋 <strong>Exporter le rapport en Markdown</strong> (à coller dans GitHub, mail, chat...)</span>
        <a id="btn-export-preview" href="#" class="btn btn-navy" target="_blank">👁️ Aperçu + Copier</a>
        <a id="btn-export-failonly" href="#" class="btn btn-out" target="_blank">❌ Échecs uniquement</a>
        <a id="btn-export-download" href="#" class="btn btn-out">⬇️ Télécharger .md</a>
    </div>
</div>

<!-- Résultats -->
<div id="results-section" class="st-results" style="display:none;"></div>

<script>
const btn = document.getElementById('btn-run');
const progressSection = document.getElementById('progress-section');
const progressText = document.getElementById('progress-text');
const progressBar = document.getElementById('progress-bar');
const progressTime = document.getElementById('progress-time');
const statsSection = document.getElementById('stats-section');
const resultsSection = document.getElementById('results-section');

btn.addEventListener('click', async () => {
    btn.disabled = true;
    btn.textContent = '⏳ En cours...';
    progressSection.style.display = 'block';
    statsSection.style.display = 'none';
    resultsSection.style.display = 'none';
    resultsSection.innerHTML = '';

    progressText.textContent = '⏳ Démarrage des tests...';
    progressBar.style.width = '5%';
    progressTime.textContent = '';

    const startTime = Date.now();
    const timer = setInterval(() => {
        const elapsed = Math.floor((Date.now() - startTime) / 1000);
        progressTime.textContent = elapsed + 's écoulées';
    }, 1000);

    const cabinetId = document.getElementById('cabinet_id').value;
    const baseUrl = document.getElementById('base_url').value.trim();
    const authEmail = document.getElementById('auth_email').value.trim();
    const authPassword = document.getElementById('auth_password').value;
    const clientEmail = document.getElementById('client_email').value.trim();
    const clientPassword = document.getElementById('client_password').value;

    const body = new URLSearchParams();
    body.append('_token', <?= json_encode(Csrf::token()) ?>);
    body.append('cabinet_id', cabinetId);
    if (baseUrl) body.append('base_url', baseUrl);
    if (authEmail) body.append('auth_email', authEmail);
    if (authPassword) body.append('auth_password', authPassword);
    if (clientEmail) body.append('client_email', clientEmail);
    if (clientPassword) body.append('client_password', clientPassword);

    progressBar.style.width = '50%';
    progressText.textContent = '🔍 Tests en cours (peut prendre 30-60s)...';

    try {
        const response = await fetch('/platform/smoke-tests/run', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: body.toString(),
        });

        // Lire d'abord le texte brut pour gérer les cas où ce n'est pas du JSON valide
        const rawText = await response.text();

        if (!response.ok) {
            let errMsg = 'HTTP ' + response.status;
            try {
                const errData = JSON.parse(rawText);
                if (errData.error) errMsg = errData.error;
                if (errData.hint) errMsg += '\n💡 ' + errData.hint;
                if (errData.file) errMsg += '\n📍 Fichier : ' + errData.file;
                if (errData.trace && errData.trace.length) {
                    errMsg += '\n🔍 Stack :\n' + errData.trace.join('\n');
                }
            } catch (e) {
                // Pas du JSON → c'est probablement une page d'erreur HTML
                // Extraire le texte brut entre les balises
                const cleanText = rawText.replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim();
                errMsg += '\n📄 Réponse (extrait) : ' + cleanText.substring(0, 400);
            }
            throw new Error(errMsg);
        }

        // Tenter le parse JSON sur la réponse OK
        let data;
        try {
            data = JSON.parse(rawText);
        } catch (e) {
            // La réponse a HTTP 200 mais n'est pas du JSON → warning PHP a pollué la sortie
            const cleanText = rawText.replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim();
            throw new Error(
                'Réponse non-JSON reçue du serveur.\n' +
                '📄 Extrait : ' + cleanText.substring(0, 400) + '\n' +
                '💡 Allez voir /platform/errors pour le détail technique.'
            );
        }
        clearInterval(timer);

        progressBar.style.width = '100%';
        progressText.textContent = '✅ Terminé en ' + Math.floor(data.duration_ms / 1000) + 's (' + data.stats.total + ' routes testées)';

        // Stats
        document.getElementById('stat-total').textContent = data.stats.total;
        document.getElementById('stat-pass').textContent = data.stats.pass;
        document.getElementById('stat-fail').textContent = data.stats.fail;
        document.getElementById('stat-warn').textContent = data.stats.warn;
        document.getElementById('stat-skip').textContent = data.stats.skip;
        statsSection.style.display = 'block';

        // Liens d'export (utilisent le dernier run en BDD = celui qu'on vient de faire)
        // Sans ?id, l'endpoint export récupère le run le plus récent.
        const expPreview  = document.getElementById('btn-export-preview');
        const expFailOnly = document.getElementById('btn-export-failonly');
        const expDownload = document.getElementById('btn-export-download');
        if (expPreview)  expPreview.href  = '/platform/smoke-tests/export?mode=preview';
        if (expFailOnly) expFailOnly.href = '/platform/smoke-tests/export?mode=preview&fail_only=1';
        if (expDownload) expDownload.href = '/platform/smoke-tests/export';

        // Si aucun fail, on cache le bouton "Échecs uniquement"
        if (expFailOnly) {
            expFailOnly.style.display = (data.stats.fail > 0) ? 'inline-block' : 'none';
        }

        // Résultats groupés
        renderResults(data.results);
        resultsSection.style.display = 'block';

    } catch (err) {
        clearInterval(timer);
        // Afficher l'erreur en mode "pre" pour conserver les retours à la ligne
        const errorBlock = document.createElement('pre');
        errorBlock.style.cssText = 'background:#fce9e7;color:#e0564a;padding:14px;border-radius:6px;border-left:4px solid #e0564a;margin-top:10px;font-family:monospace;font-size:.82rem;white-space:pre-wrap;word-break:break-word;max-height:400px;overflow:auto;';
        errorBlock.textContent = err.message;
        progressText.textContent = '❌ Erreur lors du smoke test :';
        progressBar.style.background = '#e0564a';
        // Insère le bloc juste après progressText
        progressText.parentNode.parentNode.appendChild(errorBlock);
    } finally {
        btn.disabled = false;
        btn.textContent = '▶️ Relancer les tests';
    }
});

function renderResults(results) {
    // Grouper par 'group'
    const groups = {};
    for (const r of results) {
        const g = r.group || 'Other';
        if (!groups[g]) groups[g] = { pass: 0, fail: 0, warn: 0, skip: 0, items: [] };
        groups[g][r.status]++;
        groups[g].items.push(r);
    }

    let html = '';
    for (const [groupName, group] of Object.entries(groups)) {
        const failBadge = group.fail > 0 ? `<span style="background:#fce9e7;color:#b8392f;padding:2px 8px;border-radius:6px;font-size:.75rem;font-weight:600;">${group.fail} fail</span>` : '';
        const warnBadge = group.warn > 0 ? `<span style="background:#fdf3dd;color:#c98a1e;padding:2px 8px;border-radius:6px;font-size:.75rem;font-weight:600;">${group.warn} warn</span>` : '';
        const skipBadge = group.skip > 0 ? `<span style="background:#e2e3e5;color:#555;padding:2px 8px;border-radius:6px;font-size:.75rem;">${group.skip} skip</span>` : '';

        html += `<div class="st-group">
            <div class="st-group-h">
                <span>📁 ${escapeHtml(groupName)}</span>
                <span style="display:flex;gap:6px;">
                    <span style="color:#15663f;font-weight:600;">${group.pass} ✓</span>
                    ${failBadge} ${warnBadge} ${skipBadge}
                </span>
            </div>`;

        for (const r of group.items) {
            const icon = { pass: '✅', fail: '❌', warn: '⚠️', skip: '⏭️' }[r.status] || '?';
            html += `<div class="st-result ${r.status}">
                <div class="st-result-icon">${icon}</div>
                <div>
                    <div class="st-result-name">${escapeHtml(r.name)}</div>
                    <div class="st-result-path">${escapeHtml(r.path)}</div>
                    ${r.message && r.message !== 'OK' ? `<div class="st-result-msg">${escapeHtml(r.message)}</div>` : ''}
                    ${r.details && r.details.length ? `<div class="st-result-msg" style="font-size:.75rem;font-family:monospace;">${r.details.map(escapeHtml).join('<br>')}</div>` : ''}
                </div>
                <div class="st-result-meta">${r.http_code || '-'}</div>
                <div class="st-result-meta">${r.duration_ms} ms<br>${formatBytes(r.size_bytes)}</div>
            </div>`;
        }
        html += '</div>';
    }
    resultsSection.innerHTML = html;
}

function escapeHtml(str) {
    if (str == null) return '';
    return String(str).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
}

function formatBytes(b) {
    if (b < 1024) return b + ' B';
    if (b < 1024*1024) return (b/1024).toFixed(1) + ' KB';
    return (b/1024/1024).toFixed(1) + ' MB';
}
</script>
