<?php
/**
 * Vue : page principale IA cabinet — drag & drop + résultats.
 * Variables : $quotaCheck, $aiEnabled, $aiModel, $cabinetId
 */
$used = (int)($quotaCheck['used'] ?? 0);
$quota = (int)($quotaCheck['quota'] ?? 0);
$unlimited = !empty($quotaCheck['unlimited']);
$pctUsed = $quotaCheck['pct_used'] ?? 0;
$remaining = (int)($quotaCheck['remaining'] ?? 0);

$quotaColor = $unlimited ? '#1f9d6b' : ($pctUsed >= 90 ? '#e0564a' : ($pctUsed >= 80 ? '#c98a1e' : ($pctUsed >= 50 ? '#e0a82e' : '#1f9d6b')));
?>

<div style="padding:24px;max-width:1100px;margin:0 auto;">

    <!-- Header -->
    <div style="margin-bottom:18px;">
        <h1 style="font-size:1.7rem;color:var(--navy);margin:0 0 4px 0;">🤖 Assistant IA — Extraction</h1>
        <p style="color:#7e9094;margin:0;font-size:.92rem;">
            Glissez-déposez une facture ou une pièce comptable pour en extraire automatiquement les informations.
        </p>
    </div>

    <!-- Statut IA + Quota -->
    <div style="display:grid;grid-template-columns:2fr 1fr;gap:14px;margin-bottom:22px;">

        <!-- État IA -->
        <div style="background:#fff;border-radius:10px;padding:14px 18px;box-shadow:0 2px 6px rgba(0,0,0,.06);border-left:4px solid <?= $aiEnabled ? '#1f9d6b' : '#e0564a' ?>;">
            <div style="display:flex;align-items:center;gap:10px;">
                <span style="font-size:1.5rem;"><?= $aiEnabled ? '✅' : '🚫' ?></span>
                <div>
                    <div style="font-weight:700;color:var(--navy);font-size:.95rem;">
                        <?= $aiEnabled ? 'IA active' : 'IA désactivée par l\'administrateur' ?>
                    </div>
                    <?php if ($aiEnabled): ?>
                    <div style="font-size:.78rem;color:#9aa9ab;margin-top:2px;">
                        Modèle : <code style="background:#eaf0f0;padding:1px 5px;border-radius:6px;font-size:.72rem;"><?= e($aiModel) ?></code>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Quota -->
        <div style="background:#fff;border-radius:10px;padding:14px 18px;box-shadow:0 2px 6px rgba(0,0,0,.06);border-left:4px solid <?= $quotaColor ?>;">
            <div style="font-size:.74rem;color:#666;text-transform:uppercase;letter-spacing:1px;font-weight:600;">📊 Quota mois</div>
            <div style="font-size:1.2rem;font-weight:800;color:<?= $quotaColor ?>;margin-top:2px;line-height:1;">
                <?= $unlimited ? '∞ illimité' : ($used . ' / ' . $quota) ?>
            </div>
            <?php if (!$unlimited && $quota > 0): ?>
            <div style="margin-top:6px;height:5px;background:#eaf0f0;border-radius:6px;overflow:hidden;">
                <div style="height:100%;width:<?= min(100, $pctUsed) ?>%;background:<?= $quotaColor ?>;"></div>
            </div>
            <div style="font-size:.72rem;color:#9aa9ab;margin-top:3px;">
                <?= $remaining ?> extraction<?= $remaining > 1 ? 's' : '' ?> restante<?= $remaining > 1 ? 's' : '' ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!$aiEnabled): ?>
    <div style="background:#fdf3dd;border:1px solid #f2c14e;border-radius:10px;padding:14px 18px;margin-bottom:22px;color:#c98a1e;">
        ⚠️ <strong>Extraction IA non disponible.</strong> L'administrateur de la plateforme doit activer l'IA dans les paramètres.
    </div>
    <?php elseif (!$unlimited && $remaining === 0): ?>
    <div style="background:#fce9e7;border:1px solid #f0a59d;border-radius:10px;padding:14px 18px;margin-bottom:22px;color:#b8392f;">
        🚫 <strong>Quota mensuel atteint (<?= $used ?> / <?= $quota ?>).</strong> Vous pourrez utiliser à nouveau l'extraction le mois prochain, ou contactez votre administrateur cabinet pour augmenter le quota.
    </div>
    <?php else: ?>

    <!-- Section : type de document -->
    <div style="background:#fff;border-radius:10px;padding:18px 22px;box-shadow:0 2px 6px rgba(0,0,0,.06);margin-bottom:18px;">
        <h3 style="margin:0 0 12px;color:var(--navy);font-size:1rem;font-weight:700;">📂 Type de document à extraire</h3>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:10px;">
            <?php
            $sections = [
                'achats'  => ['icon' => '🧾', 'label' => 'Facture fournisseur', 'desc' => 'Achat / dépense'],
                'ventes'  => ['icon' => '💰', 'label' => 'Facture de vente',    'desc' => 'Client'],
                'banque'  => ['icon' => '🏦', 'label' => 'Relevé bancaire',     'desc' => 'Mouvements'],
                'caisse'  => ['icon' => '💵', 'label' => 'Caisse / reçu',       'desc' => 'Espèces'],
                'paie'    => ['icon' => '👤', 'label' => 'Bulletin de paie',    'desc' => 'Salaire'],
            ];
            foreach ($sections as $key => $cfg):
            ?>
            <label class="section-radio" style="cursor:pointer;display:block;">
                <input type="radio" name="section" value="<?= e($key) ?>" <?= $key === 'achats' ? 'checked' : '' ?> style="display:none;">
                <div class="section-card" style="border:2px solid #dde6e6;border-radius:10px;padding:10px;text-align:center;transition:all .15s;background:#fff;">
                    <div style="font-size:1.6rem;line-height:1;"><?= $cfg['icon'] ?></div>
                    <div style="font-size:.82rem;font-weight:700;color:var(--navy);margin-top:6px;"><?= e($cfg['label']) ?></div>
                    <div style="font-size:.7rem;color:#9aa9ab;margin-top:2px;"><?= e($cfg['desc']) ?></div>
                </div>
            </label>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Drop zone -->
    <div id="dropZone" style="background:#fff;border:3px dashed #b6c4c4;border-radius:14px;padding:48px 24px;text-align:center;cursor:pointer;transition:all .2s;margin-bottom:18px;">
        <div style="font-size:3.5rem;margin-bottom:14px;">📄</div>
        <div style="font-size:1.05rem;font-weight:700;color:var(--navy);margin-bottom:6px;">
            Glissez-déposez un PDF ou cliquez pour parcourir
        </div>
        <div style="font-size:.84rem;color:#7e9094;">
            Formats : PDF, JPG, PNG, WEBP · Taille max : 20 Mo
        </div>
        <input type="file" id="fileInput" accept=".pdf,.jpg,.jpeg,.png,.webp,.gif" style="display:none;">
    </div>

    <!-- Loader -->
    <div id="loader" style="display:none;background:#fff;border-radius:10px;padding:30px;text-align:center;box-shadow:0 2px 6px rgba(0,0,0,.06);margin-bottom:18px;">
        <div style="font-size:2rem;">⏳</div>
        <div style="font-weight:700;color:var(--navy);margin-top:10px;">Extraction en cours...</div>
        <div style="font-size:.82rem;color:#7e9094;margin-top:4px;">Analyse du document avec l'IA, environ 5-15 secondes</div>
        <div style="margin-top:14px;height:3px;background:#eaf0f0;border-radius:6px;overflow:hidden;">
            <div id="loaderBar" style="height:100%;width:0%;background:linear-gradient(90deg,#155059,#e0a82e);transition:width 12s linear;"></div>
        </div>
    </div>

    <!-- Résultat -->
    <div id="resultBox" style="display:none;"></div>

    <?php endif; ?>

</div>

<style>
.section-radio input[type="radio"]:checked + .section-card {
    border-color: #155059 !important;
    background: #15505914 !important;
    box-shadow: 0 2px 8px rgba(21,80,89,.15);
}
.section-radio:hover .section-card {
    border-color: #9aa9ab;
}
#dropZone:hover, #dropZone.drag-over {
    border-color: #155059 !important;
    background: #1550590d;
}
.confidence-badge {
    display: inline-block;
    padding: 1px 6px;
    border-radius:10px;
    font-size: .7rem;
    font-weight: 700;
    margin-left: 4px;
    vertical-align: middle;
}
.field-hint {
    font-size: .72rem;
    color: #9aa9ab;
    margin-top: 2px;
}
.entry-card {
    background: #f4f7f7;
    border: 1px solid #dde6e6;
    border-radius:10px;
    padding: 14px 16px;
    margin-bottom: 10px;
}
.entry-card h4 {
    margin: 0 0 10px;
    color: #155059;
    font-size: .95rem;
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.entry-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 12px;
}
.entry-field label {
    display: block;
    font-size: .76rem;
    color: #7e9094;
    font-weight: 600;
    margin-bottom: 3px;
}
.entry-field .val {
    font-size: .9rem;
    color: #155059;
    font-weight: 600;
    background: #fff;
    padding: 6px 10px;
    border-radius:6px;
    border: 1px solid #dde6e6;
}
.entry-field .val.empty {
    color: #9aa9ab;
    font-style: italic;
    font-weight: 400;
}
@keyframes pulseBar {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.6; }
}
</style>

<script>
(function () {
    const dropZone   = document.getElementById('dropZone');
    const fileInput  = document.getElementById('fileInput');
    const loader     = document.getElementById('loader');
    const loaderBar  = document.getElementById('loaderBar');
    const resultBox  = document.getElementById('resultBox');

    if (!dropZone) return; // page désactivée (quota ou IA off)

    // Click sur la zone = ouvrir file picker
    dropZone.addEventListener('click', () => fileInput.click());
    fileInput.addEventListener('change', (e) => {
        if (e.target.files.length > 0) handleFile(e.target.files[0]);
    });

    // Drag & drop
    ['dragenter','dragover'].forEach(ev =>
        dropZone.addEventListener(ev, (e) => { e.preventDefault(); dropZone.classList.add('drag-over'); }));
    ['dragleave','drop'].forEach(ev =>
        dropZone.addEventListener(ev, (e) => { e.preventDefault(); dropZone.classList.remove('drag-over'); }));
    dropZone.addEventListener('drop', (e) => {
        if (e.dataTransfer.files.length > 0) handleFile(e.dataTransfer.files[0]);
    });

    let pollingInterval = null;
    let currentJobId = null;

    function handleFile(file) {
        // Validation côté client
        const validTypes = ['application/pdf','image/jpeg','image/png','image/webp','image/gif'];
        if (!validTypes.includes(file.type)) {
            alert('❌ Format non supporté. Utilisez PDF, JPG ou PNG.');
            return;
        }
        if (file.size > 20 * 1024 * 1024) {
            alert('❌ Fichier trop volumineux (max 20 Mo)');
            return;
        }

        const section = document.querySelector('input[name="section"]:checked').value;

        // UI : afficher loader async, masquer résultat
        dropZone.style.display = 'none';
        resultBox.style.display = 'none';
        loader.style.display = 'block';
        loader.innerHTML = `
            <div style="font-size:2rem;">📤</div>
            <div style="font-weight:700;color:var(--navy);margin-top:10px;">Upload en cours...</div>
            <div style="font-size:.82rem;color:#7e9094;margin-top:4px;">Envoi du fichier au serveur</div>
        `;

        const fd = new FormData();
        fd.append('_token', '<?= Csrf::token() ?>');
        fd.append('file', file);
        fd.append('section', section);

        // Upload (rapide, juste sauvegarde)
        fetch('/cabinet/ai/extract-upload', {
            method: 'POST',
            body: fd,
            credentials: 'same-origin',
        })
        .then(r => r.json().then(d => ({ ok: r.ok, status: r.status, data: d })))
        .then(({ ok, status, data }) => {
            if (!ok || !data.success) {
                loader.style.display = 'none';
                renderError(data.error || 'Erreur création du job');
                return;
            }
            currentJobId = data.job_id;
            // Démarrer le polling
            startPolling(file, section, data.job_id);
        })
        .catch(err => {
            loader.style.display = 'none';
            renderError('Erreur réseau : ' + err.message);
        });
    }

    function startPolling(file, section, jobId) {
        let pollCount = 0;
        const maxPolls = 240; // 240 × 3s = 12 minutes max
        const startTs = Date.now();

        // Mettre l'UI en "queue" mode
        renderJobStatus({ status: 'pending', queue_position: '?', file_name: file.name }, file, section);

        if (pollingInterval) clearInterval(pollingInterval);

        pollingInterval = setInterval(() => {
            pollCount++;
            if (pollCount > maxPolls) {
                clearInterval(pollingInterval);
                renderError('Timeout polling — l\'extraction prend trop de temps. Vérifiez l\'historique.');
                return;
            }

            fetch('/cabinet/ai/job-status?job_id=' + jobId, {
                credentials: 'same-origin',
            })
            .then(r => r.json())
            .then(data => {
                if (!data.success || !data.job) {
                    clearInterval(pollingInterval);
                    renderError(data.error || 'Job introuvable');
                    return;
                }
                const job = data.job;
                const elapsed = Math.floor((Date.now() - startTs) / 1000);

                if (job.status === 'done') {
                    clearInterval(pollingInterval);
                    pollingInterval = null;
                    renderJobDone(file, section, job, elapsed);
                } else if (job.status === 'failed') {
                    clearInterval(pollingInterval);
                    pollingInterval = null;
                    renderError('Extraction échouée : ' + (job.error_message || 'erreur inconnue'));
                } else if (job.status === 'cancelled') {
                    clearInterval(pollingInterval);
                    pollingInterval = null;
                    renderError('Extraction annulée.');
                } else {
                    // pending ou processing : continue polling
                    renderJobStatus(job, file, section, elapsed);
                }
            })
            .catch(err => {
                console.error('Polling error:', err);
                // continue polling, ne pas arrêter
            });
        }, 3000); // poll toutes les 3 secondes

        // Premier poll immédiat
        setTimeout(() => {
            const evt = new Event('immediate-poll');
        }, 100);
    }

    function renderJobStatus(job, file, section, elapsed) {
        elapsed = elapsed || 0;
        const isProcessing = job.status === 'processing';
        const icon = isProcessing ? '⚡' : '⏳';
        const title = isProcessing ? 'Extraction en cours...' : 'En file d\'attente';
        const subtitle = isProcessing
            ? `L'IA analyse votre document (${formatTime(elapsed)})`
            : (job.queue_position && job.queue_position !== '?'
                ? `Position dans la queue : #${job.queue_position} · Le cron traite la queue toutes les 5 min`
                : `Job créé · En attente du prochain cycle de traitement`);

        loader.innerHTML = `
            <div style="font-size:3rem;">${icon}</div>
            <div style="font-weight:700;color:var(--navy);margin-top:10px;font-size:1.1rem;">${escapeHtml(title)}</div>
            <div style="font-size:.85rem;color:#7e9094;margin-top:6px;">${escapeHtml(subtitle)}</div>
            <div style="margin-top:20px;font-size:.8rem;color:#9aa9ab;">📄 ${escapeHtml(file.name)}</div>
            <div style="margin-top:18px;height:4px;background:#eaf0f0;border-radius:6px;overflow:hidden;max-width:400px;margin-left:auto;margin-right:auto;">
                <div style="height:100%;width:${isProcessing ? '60' : '20'}%;background:linear-gradient(90deg,#155059,#e0a82e);${isProcessing ? 'animation:pulseBar 2s infinite;' : ''}"></div>
            </div>
            <div style="margin-top:18px;display:flex;justify-content:center;gap:10px;">
                <button type="button" onclick="cancelCurrentJob()"
                    style="background:#fff;color:#e0564a;border:1px solid #f0a59d;padding:7px 14px;border-radius:6px;font-size:.82rem;cursor:pointer;font-weight:600;">
                    ❌ Annuler
                </button>
                <a href="/cabinet/ai/jobs" target="_blank"
                    style="background:#fff;color:#155059;border:1px solid #b6c4c4;padding:7px 14px;border-radius:6px;font-size:.82rem;text-decoration:none;font-weight:600;">
                    📜 Voir tous les jobs
                </a>
            </div>
            <div style="margin-top:12px;font-size:.74rem;color:#9aa9ab;">
                Vous pouvez fermer cet onglet : le job continue en arrière-plan.
            </div>
        `;
    }

    function renderJobDone(file, section, job, elapsed) {
        loader.style.display = 'none';
        // Reconstruit les données comme l'ancien format pour réutiliser renderResult
        const result = job.result || {};
        result.success = true;
        result.entries = result.entries || [];
        result.confidence = job.confidence || result.confidence || 0;
        result.cost_eur = job.cost_eur || result.cost_eur || 0;
        result.elapsed_ms = elapsed * 1000;

        renderResult(file, section, result, true);
    }

    function formatTime(seconds) {
        if (seconds < 60) return seconds + 's';
        return Math.floor(seconds / 60) + 'min ' + (seconds % 60) + 's';
    }

    window.cancelCurrentJob = function () {
        if (!currentJobId) return;
        if (!confirm('Annuler cette extraction ?')) return;

        const fd = new FormData();
        fd.append('_token', '<?= Csrf::token() ?>');
        fd.append('job_id', currentJobId);

        fetch('/cabinet/ai/job-cancel', {
            method: 'POST',
            body: fd,
            credentials: 'same-origin',
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                if (pollingInterval) clearInterval(pollingInterval);
                pollingInterval = null;
                loader.style.display = 'none';
                window.location.reload();
            } else {
                alert('❌ ' + (data.error || 'Annulation impossible'));
            }
        });
    };

    function renderError(msg) {
        dropZone.style.display = 'block';
        resultBox.innerHTML = '<div style="background:#fce9e7;color:#b8392f;padding:14px 18px;border-radius:10px;border:1px solid #f0a59d;">❌ <strong>' + escapeHtml(msg) + '</strong></div>';
        resultBox.style.display = 'block';
    }

    function renderResult(file, section, data, ok) {
        if (!ok || !data.success) {
            renderError(data.error || 'Extraction échouée.');
            return;
        }

        const entries = data.entries || [];
        const confidence = data.confidence ?? 0;
        const cost = data.cost_eur ?? 0;
        const time = data.elapsed_ms ?? null;
        const quota = data.quota || {};

        const confColor = confidence >= 85 ? '#1f9d6b' : (confidence >= 60 ? '#e0a82e' : '#e0564a');
        const confEmoji = confidence >= 85 ? '🟢' : (confidence >= 60 ? '🟡' : '🔴');

        let html = `
            <div style="background:#fff;border-radius:10px;padding:18px 22px;box-shadow:0 2px 6px rgba(0,0,0,.06);margin-bottom:14px;">
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:12px;">
                    <div>
                        <h3 style="margin:0;color:#155059;font-size:1.1rem;">✅ Extraction réussie</h3>
                        <div style="font-size:.78rem;color:#7e9094;margin-top:3px;">
                            📄 ${escapeHtml(file.name)} · ${entries.length} ligne${entries.length > 1 ? 's' : ''} extraite${entries.length > 1 ? 's' : ''}
                        </div>
                    </div>
                    <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                        <span style="background:${confColor}15;color:${confColor};padding:5px 12px;border-radius:14px;font-size:.82rem;font-weight:700;">
                            ${confEmoji} Confiance ${confidence}%
                        </span>
                        ${cost ? '<span style="background:#fdf3dd;color:#c98a1e;padding:5px 12px;border-radius:14px;font-size:.78rem;font-weight:600;">💰 ' + cost.toFixed(4).replace('.',',') + '€</span>' : ''}
                    </div>
                </div>
        `;

        // Quota mis à jour
        if (quota.quota > 0 && !quota.unlimited) {
            const newPct = Math.round((quota.used / quota.quota) * 100);
            html += `
                <div style="font-size:.8rem;color:#7e9094;margin-bottom:14px;background:#f4f7f7;padding:8px 12px;border-radius:6px;">
                    📊 Quota mis à jour : <strong>${quota.used} / ${quota.quota}</strong> (${quota.remaining} restantes)
                </div>
            `;
        }

        // Cards par entry
        if (entries.length === 0) {
            html += '<div style="text-align:center;padding:30px;color:#9aa9ab;">⚠️ Aucune donnée extraite.</div>';
        } else {
            entries.forEach((entry, idx) => {
                html += renderEntryCard(entry, idx, section, confColor);
            });
        }

        // Boutons
        html += `
                <div style="margin-top:18px;display:flex;justify-content:space-between;flex-wrap:wrap;gap:10px;">
                    <button type="button" onclick="window.location.reload()" style="padding:9px 18px;background:#fff;color:#155059;border:1px solid #b6c4c4;border-radius:6px;font-size:.85rem;cursor:pointer;font-weight:600;">
                        🔄 Nouvelle extraction
                    </button>
                    <button type="button" onclick="copyToClipboard()" style="padding:9px 18px;background:linear-gradient(135deg,#155059,#155059);color:#fff;border:0;border-radius:6px;font-size:.85rem;cursor:pointer;font-weight:600;">
                        📋 Copier les données (JSON)
                    </button>
                </div>
            </div>
        `;

        resultBox.innerHTML = html;
        resultBox.style.display = 'block';
        window.lastExtractedData = entries;

        // Scroll vers résultat
        resultBox.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    function renderEntryCard(entry, idx, section, mainColor) {
        const fields = getFieldsForSection(section);
        let html = `<div class="entry-card">`;
        html += `<h4>📌 Ligne ${idx + 1}`;
        if (entry.confidence !== undefined) {
            const ec = entry.confidence;
            const eColor = ec >= 85 ? '#1f9d6b' : (ec >= 60 ? '#e0a82e' : '#e0564a');
            html += `<span class="confidence-badge" style="background:${eColor}15;color:${eColor};">${ec}%</span>`;
        }
        html += `</h4><div class="entry-grid">`;

        fields.forEach(f => {
            const val = entry[f.key];
            const isEmpty = val === null || val === undefined || val === '';
            let displayVal = isEmpty ? '—' : escapeHtml(String(val));

            // Formatage spécial montants
            if (!isEmpty && f.type === 'money' && !isNaN(parseFloat(val))) {
                displayVal = parseFloat(val).toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' MAD';
            }

            // Validation ICE
            let iceWarn = '';
            if (f.key === 'tiers_ice' && !isEmpty) {
                if (entry.ice_valid === false) {
                    iceWarn = '<div class="field-hint" style="color:#e0564a;">⚠️ ICE invalide (doit faire 15 chiffres)</div>';
                } else if (entry.ice_valid === true) {
                    iceWarn = '<div class="field-hint" style="color:#1f9d6b;">✓ Format ICE valide</div>';
                }
            }

            html += `
                <div class="entry-field">
                    <label>${escapeHtml(f.label)}</label>
                    <div class="val ${isEmpty ? 'empty' : ''}">${displayVal}</div>
                    ${iceWarn}
                </div>
            `;
        });

        html += `</div></div>`;
        return html;
    }

    function getFieldsForSection(section) {
        // Champs communs aux factures (achats / ventes)
        // ⚠️ Ces noms doivent matcher exactement ceux de AiExtractor::parseResponse()
        const common = [
            { key: 'date_piece',   label: 'Date',         type: 'date' },
            { key: 'tiers',        label: 'Tiers',        type: 'text' },
            { key: 'tiers_ice',    label: 'ICE',          type: 'text' },
            { key: 'reference',    label: 'N° pièce',     type: 'text' },
            { key: 'description',  label: 'Description',  type: 'text' },
            { key: 'montant_ht',   label: 'Montant HT',   type: 'money' },
            { key: 'taux_tva',     label: 'Taux TVA (%)', type: 'text' },
            { key: 'montant_tva',  label: 'Montant TVA',  type: 'money' },
            { key: 'montant_ttc',  label: 'Montant TTC',  type: 'money' },
            { key: 'mode_paiement',label: 'Mode paiement',type: 'text' },
        ];
        const sectionFields = {
            'banque': [
                { key: 'date_piece',   label: 'Date',          type: 'date' },
                { key: 'tiers',        label: 'Tiers',         type: 'text' },
                { key: 'reference',    label: 'Référence',     type: 'text' },
                { key: 'description',  label: 'Libellé',       type: 'text' },
                { key: 'mode_paiement',label: 'Mode',          type: 'text' },
                { key: 'montant_ttc',  label: 'Montant',       type: 'money' },
            ],
            'caisse': [
                { key: 'date_piece',   label: 'Date',         type: 'date' },
                { key: 'tiers',        label: 'Tiers',        type: 'text' },
                { key: 'description',  label: 'Description',  type: 'text' },
                { key: 'reference',    label: 'N° reçu',      type: 'text' },
                { key: 'montant_ttc',  label: 'Montant',      type: 'money' },
            ],
            'paie': [
                { key: 'date_piece',   label: 'Date',          type: 'date' },
                { key: 'tiers',        label: 'Employé',       type: 'text' },
                { key: 'description',  label: 'Description',   type: 'text' },
                { key: 'montant_ht',   label: 'Salaire brut',  type: 'money' },
                { key: 'montant_ttc',  label: 'Net à payer',   type: 'money' },
            ],
        };
        return sectionFields[section] || common;
    }

    function escapeHtml(s) {
        return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    window.copyToClipboard = function () {
        if (!window.lastExtractedData) return;
        const text = JSON.stringify(window.lastExtractedData, null, 2);
        navigator.clipboard.writeText(text).then(() => {
            alert('✅ Données copiées dans le presse-papier');
        }).catch(() => {
            alert('❌ Impossible de copier');
        });
    };
})();
</script>
