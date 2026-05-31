<?php
/**
 * Vue : /platform/scenarios — Lancement des scénarios métier
 *
 * @var array $cabinets    Liste cabinets [['id'=>, 'name'=>], ...]
 * @var array $scenarios   Liste scénarios [['key'=>, 'label'=>, 'description'=>, 'group'=>, 'steps_count'=>], ...]
 */
?>
<style>
.sc-header { background: white; padding: 24px; border-radius: 10px; margin-bottom: 18px; box-shadow: 0 1px 3px rgba(0,0,0,.08); }
.sc-grid { display: grid; grid-template-columns: 320px 1fr; gap: 18px; }
@media (max-width: 900px) { .sc-grid { grid-template-columns: 1fr; } }

.sc-list { background: white; border-radius: 10px; padding: 16px; box-shadow: 0 1px 3px rgba(0,0,0,.08); height: fit-content; }
.sc-item { padding: 12px; border: 2px solid #eaf0f0; border-radius:10px; margin-bottom: 10px; cursor: pointer; transition: all .15s; }
.sc-item:hover { border-color: #e0a82e; background: #f4f7f7; }
.sc-item.active { border-color: #e0a82e; background: #f4f7f7; box-shadow: 0 2px 8px rgba(224,168,46,.2); }
.sc-item-label { font-weight: 700; color: var(--navy); margin-bottom: 4px; }
.sc-item-desc { font-size: .8rem; color: #666; line-height: 1.4; }
.sc-item-meta { font-size: .72rem; color: #999; margin-top: 6px; }

.sc-runner { background: white; border-radius: 10px; padding: 20px; box-shadow: 0 1px 3px rgba(0,0,0,.08); }
.sc-empty { text-align: center; padding: 40px; color: #888; }

.sc-stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin: 14px 0; }
.sc-stat { padding: 12px; border-radius:10px; text-align: center; }
.sc-stat .v { font-size: 1.6rem; font-weight: 800; }
.sc-stat .l { font-size: .72rem; color: #555; text-transform: uppercase; letter-spacing: .3px; margin-top: 2px; }
.sc-stat.total { background: #eaf0f0; }
.sc-stat.pass { background: #e6f6ef; color: #15663f; }
.sc-stat.fail { background: #fce9e7; color: #b8392f; }
.sc-stat.duration { background: #e6f1f9; color: #155059; }

.sc-step { padding: 10px 14px; border-bottom: 1px solid #eaf0f0; display: grid; grid-template-columns: 30px 1fr auto; gap: 10px; align-items: center; font-size: .9rem; }
.sc-step:last-child { border-bottom: none; }
.sc-step.pass { background: #e6f6ef; }
.sc-step.fail { background: #fce9e7; }
.sc-step-icon { font-size: 1.2rem; text-align: center; }
.sc-step-name { font-weight: 600; color: var(--navy); }
.sc-step-msg { font-size: .82rem; color: #666; margin-top: 2px; }
.sc-step.fail .sc-step-msg { color: #e0564a; font-weight: 600; }
.sc-step-meta { font-size: .72rem; color: #888; }

.sc-cleanup { background: #fdf3dd; border: 1px solid #f2c14e; border-radius: 6px; padding: 10px 14px; margin-top: 14px; font-size: .85rem; color: #555; }
.sc-cleanup-item { padding: 4px 0; font-size: .8rem; }
</style>

<div class="bc">
    <a href="/platform/dashboard">🏠 Plateforme</a><span class="sep">/</span><span class="cur">Scénarios métier</span>
</div>

<div class="sc-header">
    <h2 style="margin:0 0 8px;color:var(--navy);">🎬 Scénarios métier automatisés</h2>
    <p style="color:#666;margin:0 0 8px;">
        Tests bout-en-bout des workflows critiques. Chaque scénario crée des données de test,
        exécute une série d'étapes vérifiables, puis nettoie les données créées.
    </p>
    <p style="color:#888;margin:0;font-size:.85rem;">
        ℹ️ <strong>Cabinet recommandé</strong> : "Cabinet Démo SARL" (id=100). Les scénarios créent leurs propres données de test (préfixées <code>SCN-</code>) et les suppriment automatiquement à la fin.
    </p>

    <div style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap;margin-top:14px;">
        <div class="fg" style="margin-bottom:0;flex:0 0 280px;">
            <label>Cabinet de test</label>
            <select id="cabinet_id">
                <?php foreach ($cabinets as $c): ?>
                <option value="<?= (int)$c['id'] ?>" <?= ((int)$c['id'] === 100) ? 'selected' : '' ?>>
                    <?= e((string)($c['name'] ?? '')) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <a href="/platform/scenarios/history" class="btn btn-out" style="height:38px;line-height:22px;">📋 Historique</a>
    </div>
</div>

<div class="sc-grid">
    <!-- Liste des scénarios disponibles -->
    <div class="sc-list">
        <h3 style="margin:0 0 12px;font-size:1rem;color:var(--navy);">📦 Scénarios disponibles</h3>
        <?php foreach ($scenarios as $sc): ?>
        <div class="sc-item" data-key="<?= e($sc['key']) ?>" onclick="selectScenario('<?= e($sc['key']) ?>', this)">
            <div class="sc-item-label"><?= e($sc['label']) ?></div>
            <div class="sc-item-desc"><?= e($sc['description']) ?></div>
            <div class="sc-item-meta">
                <?= (int)$sc['steps_count'] ?> étapes · Groupe : <?= e($sc['group']) ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Zone d'exécution / résultats -->
    <div class="sc-runner">
        <div id="runner-empty" class="sc-empty">
            👈 Sélectionne un scénario à gauche, puis clique sur <strong>Lancer</strong>
        </div>

        <div id="runner-active" style="display:none;">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:12px;">
                <div>
                    <h3 id="active-label" style="margin:0;color:var(--navy);"></h3>
                    <p id="active-desc" style="color:#666;margin:4px 0 0;font-size:.88rem;"></p>
                </div>
                <button id="btn-run" class="btn btn-navy" style="height:38px;">▶️ Lancer</button>
            </div>

            <!-- Progress -->
            <div id="progress-section" style="display:none;background:#f4f7f7;padding:12px 16px;border-radius:10px;margin:12px 0;">
                <div style="display:flex;justify-content:space-between;align-items:center;font-size:.9rem;">
                    <strong id="progress-text">⏳ Exécution...</strong>
                    <span id="progress-time" style="color:#888;"></span>
                </div>
            </div>

            <!-- Résultats -->
            <div id="results-section" style="display:none;">
                <div class="sc-stats">
                    <div class="sc-stat total"><div class="v" id="stat-total">0</div><div class="l">Étapes</div></div>
                    <div class="sc-stat pass"><div class="v" id="stat-pass">0</div><div class="l">✅ OK</div></div>
                    <div class="sc-stat fail"><div class="v" id="stat-fail">0</div><div class="l">❌ Échec</div></div>
                    <div class="sc-stat duration"><div class="v" id="stat-duration">0</div><div class="l">ms</div></div>
                </div>

                <div id="status-bar" style="padding:10px 14px;border-radius:6px;margin:8px 0 14px;font-weight:600;"></div>

                <h4 style="margin:14px 0 8px;color:var(--navy);font-size:.95rem;">📋 Détail des étapes</h4>
                <div id="steps-list" style="border:1px solid #eaf0f0;border-radius:10px;overflow:hidden;"></div>

                <div id="cleanup-section" style="display:none;" class="sc-cleanup">
                    <strong>🧹 Cleanup automatique</strong>
                    <div id="cleanup-list" style="margin-top:6px;"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
let selectedScenario = null;

function selectScenario(key, elem) {
    document.querySelectorAll('.sc-item').forEach(el => el.classList.remove('active'));
    elem.classList.add('active');
    selectedScenario = key;

    // Recharger les infos du scénario
    const label = elem.querySelector('.sc-item-label').textContent;
    const desc = elem.querySelector('.sc-item-desc').textContent;
    document.getElementById('active-label').textContent = label;
    document.getElementById('active-desc').textContent = desc;

    document.getElementById('runner-empty').style.display = 'none';
    document.getElementById('runner-active').style.display = 'block';

    // Reset résultats précédents
    document.getElementById('progress-section').style.display = 'none';
    document.getElementById('results-section').style.display = 'none';
}

document.getElementById('btn-run').addEventListener('click', async () => {
    if (!selectedScenario) return alert('Sélectionne un scénario d\'abord');

    const cabinetId = document.getElementById('cabinet_id').value;
    const btn = document.getElementById('btn-run');
    btn.disabled = true;
    btn.textContent = '⏳ En cours...';

    document.getElementById('progress-section').style.display = 'block';
    document.getElementById('results-section').style.display = 'none';

    const startTime = Date.now();
    const timer = setInterval(() => {
        const elapsed = Math.floor((Date.now() - startTime) / 1000);
        document.getElementById('progress-time').textContent = elapsed + 's';
    }, 1000);

    const body = new URLSearchParams();
    body.append('_token', <?= json_encode(Csrf::token()) ?>);
    body.append('cabinet_id', cabinetId);
    body.append('scenario', selectedScenario);

    try {
        const response = await fetch('/platform/scenarios/run', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: body.toString(),
        });

        const rawText = await response.text();
        let data;
        try {
            data = JSON.parse(rawText);
        } catch (e) {
            throw new Error('Réponse non-JSON : ' + rawText.substring(0, 500));
        }

        if (!response.ok) {
            throw new Error(data.error || 'HTTP ' + response.status);
        }

        clearInterval(timer);
        renderReport(data);

    } catch (err) {
        clearInterval(timer);
        alert('Erreur : ' + err.message);
    } finally {
        btn.disabled = false;
        btn.textContent = '▶️ Lancer';
        document.getElementById('progress-section').style.display = 'none';
    }
});

function renderReport(data) {
    document.getElementById('results-section').style.display = 'block';

    // Stats
    document.getElementById('stat-total').textContent    = data.stats?.total ?? 0;
    document.getElementById('stat-pass').textContent     = data.stats?.pass ?? 0;
    document.getElementById('stat-fail').textContent     = data.stats?.fail ?? 0;
    document.getElementById('stat-duration').textContent = data.duration_ms ?? 0;

    // Status bar
    const statusBar = document.getElementById('status-bar');
    if (data.status === 'pass') {
        statusBar.style.background = '#e6f6ef';
        statusBar.style.color = '#15663f';
        statusBar.textContent = '✅ Scénario complet réussi !';
    } else {
        statusBar.style.background = '#fce9e7';
        statusBar.style.color = '#b8392f';
        statusBar.textContent = '❌ ' + (data.message || 'Échec');
    }

    // Steps
    const stepsList = document.getElementById('steps-list');
    stepsList.innerHTML = '';
    (data.steps || []).forEach(step => {
        const div = document.createElement('div');
        div.className = 'sc-step ' + (step.ok ? 'pass' : 'fail');
        div.innerHTML = `
            <div class="sc-step-icon">${step.ok ? '✅' : '❌'}</div>
            <div>
                <div class="sc-step-name">${escapeHtml(step.name)}</div>
                <div class="sc-step-msg">${escapeHtml(step.message)}</div>
            </div>
            <div class="sc-step-meta">${step.duration_ms} ms</div>
        `;
        stepsList.appendChild(div);
    });

    // Cleanup
    const cleanup = data.cleanup || null;
    if (cleanup && cleanup.count > 0) {
        document.getElementById('cleanup-section').style.display = 'block';
        const cleanupList = document.getElementById('cleanup-list');
        cleanupList.innerHTML = `Effectué ${cleanup.count} suppression(s) en ${cleanup.duration_ms} ms :<br>`;
        (cleanup.results || []).forEach(c => {
            const item = document.createElement('div');
            item.className = 'sc-cleanup-item';
            item.innerHTML = (c.ok ? '✅ ' : '❌ ') + escapeHtml(c.description) + ' (' + c.duration_ms + ' ms)';
            cleanupList.appendChild(item);
        });
    } else {
        document.getElementById('cleanup-section').style.display = 'none';
    }
}

function escapeHtml(s) {
    return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
}
</script>
