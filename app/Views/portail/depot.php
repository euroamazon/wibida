<!-- Portail : page de dépôt -->
<div class="bc">
    <a href="/portail">🏠</a><span class="sep">/</span>
    <a href="/portail">Mon portail</a><span class="sep">/</span>
    <span class="cur"><?= e($period['label']) ?></span>
</div>

<!-- En-tête période -->
<div style="background:#fff;border-radius:10px;padding:20px;margin-bottom:20px;box-shadow:0 2px 6px rgba(0,0,0,.05);
            border-left:4px solid <?= $period['progress']['percentage'] >= 100 ? 'var(--success)' : (isset($period['days_left']) && $period['days_left'] < 0 ? 'var(--danger)' : 'var(--gold)') ?>;">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:20px;flex-wrap:wrap;">
        <div>
            <div style="font-size:.75rem;color:var(--text-light);letter-spacing:.5px;text-transform:uppercase;margin-bottom:3px;">
                <?= e($period['dossier_ref']) ?> · <?= e($period['dossier_label']) ?>
            </div>
            <h1 style="font-size:1.5rem;color:var(--navy);margin:0 0 6px 0;">
                <?php
                $voletIcon = match($period['volet']) { 'tva' => '💰', 'bilan' => '📊', 'social' => '👥', default => '📄' };
                ?>
                <?= $voletIcon ?> <?= e($period['label']) ?>
            </h1>
            <?php if (!empty($period['deadline'])): ?>
            <div style="color:var(--text-light);font-size:.88rem;">
                📅 Échéance :
                <strong><?= formatDate($period['deadline']) ?></strong>
                <?php if (isset($period['days_left'])): ?>
                    <?php if ($period['days_left'] < 0): ?>
                        — <span style="color:var(--danger);font-weight:600;">⚠️ <?= abs($period['days_left']) ?> jours de retard</span>
                    <?php elseif ($period['days_left'] <= 7): ?>
                        — <span style="color:var(--warn);font-weight:600;">⏰ Plus que <?= $period['days_left'] ?> jour(s)</span>
                    <?php else: ?>
                        — <span>Dans <?= $period['days_left'] ?> jours</span>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Progression visuelle -->
        <div style="min-width:180px;text-align:right;">
            <div style="font-size:2.2rem;font-weight:700;color:<?= $period['progress']['percentage'] >= 100 ? 'var(--success)' : 'var(--gold)' ?>;">
                <?= $period['progress']['percentage'] ?>%
            </div>
            <div style="color:var(--text-light);font-size:.82rem;margin-bottom:5px;">
                <?= $period['progress']['received'] ?> / <?= $period['progress']['total'] ?> documents
            </div>
            <div style="width:100%;height:6px;background:#eaf0f0;border-radius:6px;overflow:hidden;">
                <div style="width:<?= $period['progress']['percentage'] ?>%;height:100%;background:<?= $period['progress']['percentage'] >= 100 ? 'var(--success)' : 'var(--gold)' ?>;transition:.3s;"></div>
            </div>
        </div>
    </div>
</div>

<!-- Alert si complet -->
<?php if ($period['progress']['percentage'] >= 100): ?>
<div style="background:#e6f6ef;border-left:4px solid var(--success);border-radius:6px;padding:12px 16px;margin-bottom:20px;font-size:.9rem;color:#15663f;">
    ✅ <strong>Tous les documents ont été déposés !</strong>
    Votre cabinet va les traiter et vous recevrez une confirmation après validation.
</div>
<?php endif; ?>

<!-- Accès rapide à la saisie comptable (avec IA) -->
<?php if (($period['volet'] ?? '') === 'tva'): ?>
<div style="background:linear-gradient(135deg, #ece1f9, #e6f1f9);border-radius:10px;padding:18px 22px;margin-bottom:20px;display:flex;justify-content:space-between;align-items:center;gap:15px;flex-wrap:wrap;box-shadow:0 2px 6px rgba(0,0,0,.05);">
    <div>
        <div style="font-weight:700;color:var(--navy);font-size:1rem;margin-bottom:3px;">
            📝 Saisie comptable de cette période
        </div>
        <div style="color:var(--text-light);font-size:.82rem;">
            Remplissez votre tableau de ventes, achats et banque — l'IA peut pré-remplir depuis vos PDF.
        </div>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a href="/portail/saisie?period_id=<?= (int)$period['id'] ?>&section=ventes" style="padding:10px 16px;background:var(--gold);color:var(--navy);text-decoration:none;border-radius:6px;font-weight:600;font-size:.85rem;">🧾 Ventes</a>
        <a href="/portail/saisie?period_id=<?= (int)$period['id'] ?>&section=achats" style="padding:10px 16px;background:#fff;color:var(--navy);text-decoration:none;border-radius:6px;font-weight:600;font-size:.85rem;border:1px solid var(--gold);">🛒 Achats</a>
        <a href="/portail/saisie?period_id=<?= (int)$period['id'] ?>&section=banque" style="padding:10px 16px;background:#fff;color:var(--navy);text-decoration:none;border-radius:6px;font-weight:600;font-size:.85rem;border:1px solid var(--gold);">🏦 Banque</a>
    </div>
</div>
<?php endif; ?>

<!-- Flash messages -->
<?php $_flash = getFlash(); ?>
<?php if ($_flash && $_flash['type'] === 'success'): ?>
<div style="background:#e6f6ef;border-left:4px solid var(--success);border-radius:6px;padding:12px 16px;margin-bottom:20px;font-size:.9rem;color:#15663f;"><?= e($_flash['message']) ?></div>
<?php elseif ($_flash && $_flash['type'] === 'error'): ?>
<div style="background:#fce9e7;border-left:4px solid var(--danger);border-radius:6px;padding:12px 16px;margin-bottom:20px;font-size:.9rem;color:#e0564a;"><?= e($_flash['message']) ?></div>
<?php endif; ?>

<!-- Liste des demandes groupées par section -->
<?php if (empty($bySection)): ?>
    <div class="card" style="padding:40px;text-align:center;">
        <p style="color:var(--text-light);">Aucune demande de documents pour cette période.</p>
    </div>
<?php else: ?>

    <?php foreach ($bySection as $section => $requests):
        $sectionReceived = count(array_filter($requests, fn($r) => in_array($r['status'], ['received', 'validated'])));
        $sectionTotal = count($requests);
    ?>
    <div style="background:#fff;border-radius:10px;margin-bottom:15px;box-shadow:0 2px 6px rgba(0,0,0,.05);overflow:hidden;">
        <!-- En-tête de section -->
        <div style="padding:12px 20px;background:linear-gradient(to right, var(--navy), #155059);color:#fff !important;display:flex;justify-content:space-between;align-items:center;">
            <span style="margin:0;font-size:1.05rem;font-weight:600;color:#fff !important;letter-spacing:.3px;">📂 <?= e($section) ?></span>
            <span style="background:rgba(255,255,255,.2);padding:3px 12px;border-radius:14px;font-size:.78rem;font-weight:600;color:#fff !important;">
                <?= $sectionReceived ?> / <?= $sectionTotal ?>
            </span>
        </div>

        <!-- Liste demandes -->
        <?php foreach ($requests as $req):
            $isReceived = in_array($req['status'], ['received', 'validated']);
            $isRejected = $req['status'] === 'rejected';
            $isValidated = $req['status'] === 'validated';
        ?>
        <div class="req-block" data-request-id="<?= (int)$req['id'] ?>" style="border-top:1px solid #eaf0f0;">
            <!-- Ligne catégorie -->
            <div style="padding:15px 20px;display:flex;justify-content:space-between;align-items:center;gap:15px;flex-wrap:wrap;">
                <!-- Infos catégorie -->
                <div style="flex:1;min-width:280px;">
                    <div style="display:flex;align-items:center;gap:10px;margin-bottom:4px;flex-wrap:wrap;">
                        <span style="font-size:1.3rem;"><?= $req['cat_icon'] ?></span>
                        <span style="font-weight:600;color:var(--navy);font-size:.95rem;"><?= e($req['cat_label']) ?></span>
                        <?php if ($isValidated): ?>
                            <span style="background:#e6f6ef;color:#1f9d6b;padding:2px 8px;border-radius:10px;font-size:.7rem;font-weight:500;">🔒 Validé</span>
                        <?php elseif ($isReceived): ?>
                            <span style="background:#e6f1f9;color:#2d7fb8;padding:2px 8px;border-radius:10px;font-size:.7rem;font-weight:500;">📩 Reçu</span>
                        <?php elseif ($isRejected): ?>
                            <span style="background:#fce9e7;color:#e0564a;padding:2px 8px;border-radius:10px;font-size:.7rem;font-weight:500;">❌ Refusé</span>
                        <?php else: ?>
                            <span style="background:#fdf3dd;color:#c98a1e;padding:2px 8px;border-radius:10px;font-size:.7rem;font-weight:500;">⏳ À déposer</span>
                        <?php endif; ?>
                        <?php if ((int)$req['file_count'] > 0): ?>
                            <span style="background:#eaf0f0;color:#666;padding:2px 8px;border-radius:10px;font-size:.7rem;font-weight:500;"><?= (int)$req['file_count'] ?> fichier<?= (int)$req['file_count'] > 1 ? 's' : '' ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($req['cat_description'])): ?>
                    <div style="color:var(--text-light);font-size:.8rem;padding-left:33px;">
                        <?= e($req['cat_description']) ?>
                    </div>
                    <?php endif; ?>
                    <?php if ($isReceived && !empty($req['received_at'])): ?>
                    <div style="color:var(--text-light);font-size:.72rem;padding-left:33px;margin-top:3px;">
                        📅 Déposé le <?= formatDateTime($req['received_at']) ?>
                    </div>
                    <?php endif; ?>
                    <?php if ($isRejected && !empty($req['rejected_reason'])): ?>
                    <div style="background:#fce9e7;color:#e0564a;padding:8px 12px;border-radius:6px;margin-top:6px;font-size:.8rem;">
                        <strong>Motif du refus :</strong> <?= e($req['rejected_reason']) ?>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Action dépôt -->
                <div style="display:flex;gap:6px;align-items:center;">
                    <?php if ($isReceived && !$isValidated): ?>
                    <button type="button" class="toggle-files-btn"
                            data-target="files-<?= (int)$req['id'] ?>"
                            style="padding:6px 10px;background:#eaf0f0;color:var(--navy);border:1px solid #ddd;border-radius:6px;font-size:.78rem;cursor:pointer;">
                        👁️ Voir fichiers
                    </button>
                    <?php elseif ($isValidated): ?>
                    <button type="button" class="toggle-files-btn"
                            data-target="files-<?= (int)$req['id'] ?>"
                            style="padding:6px 10px;background:#eaf0f0;color:var(--navy);border:1px solid #ddd;border-radius:6px;font-size:.78rem;cursor:pointer;">
                        👁️ Voir fichiers
                    </button>
                    <?php endif; ?>

                    <?php if (!$isValidated): ?>
                    <form method="POST" action="/portail/request-upload" enctype="multipart/form-data" style="display:inline-flex;align-items:center;gap:8px;margin:0;" class="upload-form" data-cat-label="<?= e($req['cat_label']) ?>" data-cat-icon="<?= e($req['cat_icon'] ?? '📄') ?>">
                        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                        <input type="hidden" name="request_id" value="<?= (int)$req['id'] ?>">

                        <?php if (!$isReceived || $isRejected): ?>
                        <label style="position:relative;cursor:pointer;padding:6px 12px;background:var(--gold);color:var(--navy);border-radius:6px;font-size:.82rem;font-weight:600;">
                            📎 Choisir fichier(s)
                            <input type="file" name="documents[]" required multiple class="upload-input"
                                   accept=".pdf,.jpg,.jpeg,.png,.xlsx,.xls,.csv,.doc,.docx"
                                   style="position:absolute;opacity:0;width:0;height:0;">
                        </label>
                        <?php else: ?>
                        <label style="position:relative;cursor:pointer;padding:6px 10px;background:#fff;color:var(--navy);border:1px solid var(--gold);border-radius:6px;font-size:.78rem;font-weight:600;">
                            ➕ Ajouter
                            <input type="file" name="documents[]" required multiple class="upload-input"
                                   accept=".pdf,.jpg,.jpeg,.png,.xlsx,.xls,.csv,.doc,.docx"
                                   style="position:absolute;opacity:0;width:0;height:0;">
                        </label>
                        <?php endif; ?>
                    </form>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Liste des fichiers (chargée en Ajax au clic) -->
            <?php if ($isReceived): ?>
            <div id="files-<?= (int)$req['id'] ?>" class="files-list" data-loaded="0" style="display:none;padding:0 20px 15px 53px;">
                <div class="files-placeholder" style="color:var(--text-light);font-size:.82rem;padding:8px 0;">
                    <span class="loader-dots">Chargement</span>
                </div>
            </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endforeach; ?>

<?php endif; ?>

<!-- Info footer -->
<div style="background:#e6f1f9;border-left:4px solid #2d7fb8;border-radius:6px;padding:12px 16px;margin-top:20px;font-size:.85rem;color:#155059;line-height:1.5;">
    <strong>💡 Comment utiliser cette page ?</strong><br>
    <strong>📎 Choisir fichier(s)</strong> : déposez un ou plusieurs fichiers à la fois (Ctrl/Cmd + clic pour sélection multiple).<br>
    <strong>👁️ Voir fichiers</strong> : consultez la liste des documents déposés, prévisualisez les PDF/images, téléchargez ou supprimez (tant que non validés par le cabinet).<br>
    <strong>🔒 Validés</strong> : les documents validés par votre cabinet sont figés (non supprimables) pour garantir l'intégrité comptable.<br>
    Formats acceptés : PDF, images (JPG/PNG), Excel (XLSX), Word (DOC/DOCX).
</div>


<!-- ============================================================================
     MODAL DE CONFIRMATION AVANT DÉPÔT (multi-fichiers)
     ============================================================================ -->
<div id="confirmModal" style="display:none;position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(0,0,0,.55);z-index:9999;align-items:center;justify-content:center;padding:20px;">
    <div style="background:#fff;border-radius:14px;max-width:580px;width:100%;max-height:90vh;overflow:hidden;display:flex;flex-direction:column;box-shadow:0 10px 40px rgba(0,0,0,.25);">

        <!-- Header -->
        <div style="background:linear-gradient(to right, var(--navy), #155059);color:#fff;padding:18px 24px;">
            <h3 style="margin:0;font-size:1.1rem;color:#fff !important;font-weight:600;">⚠️ Confirmation du dépôt</h3>
        </div>

        <!-- Body scrollable -->
        <div style="padding:22px 24px;overflow-y:auto;flex:1;">
            <p style="color:var(--text-light);font-size:.92rem;margin:0 0 12px 0;line-height:1.5;">
                Vous êtes sur le point de déposer <strong id="confirmFileCount" style="color:var(--navy);">1 fichier</strong> :
            </p>

            <!-- Liste des fichiers (générée en JS) -->
            <div id="confirmFileList" style="background:#f4f7f7;border:1px solid #dde6e6;border-radius:10px;padding:10px;margin-bottom:18px;max-height:240px;overflow-y:auto;">
                <!-- Rempli dynamiquement -->
            </div>

            <!-- Catégorie cible -->
            <p style="color:var(--text-light);font-size:.92rem;margin:0 0 8px 0;">
                Dans la catégorie :
            </p>
            <div style="background:#fdf3dd;border:2px solid var(--gold);border-radius:10px;padding:14px;margin-bottom:18px;">
                <div style="display:flex;align-items:center;gap:10px;">
                    <span id="confirmCatIcon" style="font-size:1.6rem;">📂</span>
                    <div>
                        <div id="confirmCatLabel" style="font-weight:700;color:var(--navy);font-size:1rem;">—</div>
                        <div style="font-size:.78rem;color:#c98a1e;margin-top:2px;">Vérifiez bien que tous les documents correspondent à cette catégorie</div>
                    </div>
                </div>
            </div>

            <!-- Case à cocher de confirmation -->
            <label style="display:flex;align-items:flex-start;gap:10px;cursor:pointer;padding:12px;background:#e6f1f9;border:1px solid #cfe6f5;border-radius:10px;">
                <input type="checkbox" id="confirmCheckbox" style="margin-top:3px;width:16px;height:16px;cursor:pointer;flex-shrink:0;">
                <span style="font-size:.85rem;color:var(--navy);line-height:1.4;">
                    Je confirme que <strong id="confirmPluralLabel">le fichier déposé correspond</strong> bien à la catégorie <strong id="confirmCatLabelBis">sélectionnée</strong>.
                </span>
            </label>
        </div>

        <!-- Actions -->
        <div style="padding:14px 24px;background:#f4f7f7;border-top:1px solid #eee;display:flex;justify-content:flex-end;gap:10px;flex-shrink:0;">
            <button type="button" onclick="cancelUpload()" style="padding:10px 20px;background:#fff;color:#666;border:1px solid #ddd;border-radius:6px;cursor:pointer;font-size:.88rem;font-weight:500;">
                ❌ Annuler
            </button>
            <button type="button" id="confirmUploadBtn" onclick="confirmUpload()" disabled
                    style="padding:10px 22px;background:#c4d0d0;color:#888;border:0;border-radius:6px;cursor:not-allowed;font-size:.88rem;font-weight:600;">
                ✅ Confirmer et envoyer
            </button>
        </div>
    </div>
</div>


<script>
// ============================================================================
// Système de confirmation avant upload (MULTI-FICHIERS)
// ============================================================================
let pendingForm = null;

document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.upload-input').forEach(input => {
        input.addEventListener('change', function(e) {
            if (!this.files || this.files.length === 0) return;

            const form = this.closest('.upload-form');
            const files = this.files;
            const catLabel = form.dataset.catLabel || 'Document';
            const catIcon = form.dataset.catIcon || '📄';

            showConfirmModal(form, files, catLabel, catIcon);
        });
    });

    document.getElementById('confirmCheckbox').addEventListener('change', function() {
        const btn = document.getElementById('confirmUploadBtn');
        if (this.checked) {
            btn.disabled = false;
            btn.style.background = 'var(--success, #1f9d6b)';
            btn.style.color = '#fff';
            btn.style.cursor = 'pointer';
        } else {
            btn.disabled = true;
            btn.style.background = '#c4d0d0';
            btn.style.color = '#888';
            btn.style.cursor = 'not-allowed';
        }
    });

    document.getElementById('confirmModal').addEventListener('click', function(e) {
        if (e.target === this) cancelUpload();
    });
});

function showConfirmModal(form, files, catLabel, catIcon) {
    pendingForm = form;
    const count = files.length;
    const plural = count > 1 ? 's' : '';

    // Texte pluriel
    document.getElementById('confirmFileCount').textContent = count + ' fichier' + plural;
    document.getElementById('confirmPluralLabel').textContent =
        count > 1 ? 'les ' + count + ' fichiers déposés correspondent' : 'le fichier déposé correspond';

    // Remplir liste fichiers
    const listDiv = document.getElementById('confirmFileList');
    listDiv.innerHTML = '';
    let totalSize = 0;
    for (let i = 0; i < count; i++) {
        const file = files[i];
        totalSize += file.size;
        const item = document.createElement('div');
        item.style.cssText = 'display:flex;align-items:center;gap:10px;padding:8px;border-bottom:1px solid #eaf0f0;';
        if (i === count - 1) item.style.borderBottom = 'none';
        item.innerHTML =
            '<span style="font-size:1.3rem;flex-shrink:0;">' + getFileIcon(file.name) + '</span>' +
            '<div style="flex:1;min-width:0;">' +
                '<div style="font-weight:500;color:var(--navy);font-size:.88rem;word-break:break-word;">' + escapeHtml(file.name) + '</div>' +
                '<div style="font-size:.73rem;color:var(--text-light);margin-top:1px;">' + formatFileSize(file.size) + '</div>' +
            '</div>';
        listDiv.appendChild(item);
    }

    // Total (si > 1 fichier)
    if (count > 1) {
        const total = document.createElement('div');
        total.style.cssText = 'padding:8px;border-top:2px solid #dde6e6;margin-top:5px;font-size:.78rem;color:var(--text-light);text-align:right;font-weight:600;';
        total.textContent = 'Total : ' + formatFileSize(totalSize);
        listDiv.appendChild(total);
    }

    // Catégorie cible
    document.getElementById('confirmCatIcon').textContent = catIcon;
    document.getElementById('confirmCatLabel').textContent = catLabel;
    document.getElementById('confirmCatLabelBis').textContent = catLabel;

    // Reset
    document.getElementById('confirmCheckbox').checked = false;
    const btn = document.getElementById('confirmUploadBtn');
    btn.disabled = true;
    btn.style.background = '#c4d0d0';
    btn.style.color = '#888';
    btn.style.cursor = 'not-allowed';
    btn.textContent = '✅ Confirmer et envoyer';

    document.getElementById('confirmModal').style.display = 'flex';
}

function confirmUpload() {
    if (!pendingForm) return;
    const btn = document.getElementById('confirmUploadBtn');
    btn.textContent = '⏳ Envoi en cours...';
    btn.disabled = true;
    btn.style.cursor = 'wait';
    pendingForm.submit();
}

function cancelUpload() {
    document.getElementById('confirmModal').style.display = 'none';
    if (pendingForm) {
        const input = pendingForm.querySelector('.upload-input');
        if (input) input.value = '';
    }
    pendingForm = null;
}

function formatFileSize(bytes) {
    if (bytes < 1024) return bytes + ' o';
    if (bytes < 1024*1024) return (bytes/1024).toFixed(1) + ' Ko';
    return (bytes/(1024*1024)).toFixed(2) + ' Mo';
}

function getFileIcon(filename) {
    const ext = filename.split('.').pop().toLowerCase();
    const map = {
        pdf: '📕',
        jpg: '🖼️', jpeg: '🖼️', png: '🖼️', gif: '🖼️', webp: '🖼️',
        xlsx: '📊', xls: '📊', csv: '📊',
        doc: '📄', docx: '📄',
        zip: '🗜️', rar: '🗜️',
    };
    return map[ext] || '📎';
}

function escapeHtml(s) {
    if (!s) return '';
    return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}


// ============================================================================
// GED CLIENT : liste fichiers, preview, suppression
// ============================================================================

document.addEventListener('DOMContentLoaded', function() {
    // Toggle affichage liste fichiers (bouton "Voir fichiers")
    document.querySelectorAll('.toggle-files-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const target = document.getElementById(this.dataset.target);
            if (!target) return;

            const isVisible = target.style.display !== 'none';
            if (isVisible) {
                target.style.display = 'none';
                this.textContent = '👁️ Voir fichiers';
            } else {
                target.style.display = 'block';
                this.textContent = '🙈 Masquer fichiers';
                // Charger en Ajax si pas encore chargé
                if (target.dataset.loaded === '0') {
                    loadFilesForRequest(target);
                }
            }
        });
    });
});

function loadFilesForRequest(container) {
    const block = container.closest('.req-block');
    const requestId = block?.dataset?.requestId;
    if (!requestId) return;

    const placeholder = container.querySelector('.files-placeholder');
    if (placeholder) placeholder.innerHTML = '<span style="color:var(--text-light);">⏳ Chargement des fichiers...</span>';

    fetch('/portail/request-files?request_id=' + encodeURIComponent(requestId), {
        credentials: 'same-origin',
        headers: {'X-Requested-With': 'XMLHttpRequest'}
    })
    .then(r => r.json())
    .then(data => {
        if (data.error) {
            container.innerHTML = '<div style="color:#e0564a;font-size:.82rem;padding:6px 0;">❌ ' + escapeHtml(data.error) + '</div>';
            return;
        }
        renderFilesList(container, data, requestId);
        container.dataset.loaded = '1';
    })
    .catch(err => {
        container.innerHTML = '<div style="color:#e0564a;font-size:.82rem;padding:6px 0;">❌ Erreur : ' + err.message + '</div>';
    });
}

function renderFilesList(container, data, requestId) {
    const files = data.files || [];
    const isLocked = data.is_locked;

    if (files.length === 0) {
        container.innerHTML = '<div style="color:var(--text-light);font-size:.82rem;padding:6px 0;font-style:italic;">Aucun fichier déposé.</div>';
        return;
    }

    let html = '<div style="background:#f4f7f7;border-radius:6px;padding:8px;">';
    files.forEach((f, idx) => {
        html += '<div style="display:flex;align-items:center;gap:10px;padding:8px 10px;' +
                (idx < files.length - 1 ? 'border-bottom:1px solid #eee;' : '') + '">' +
            '<span style="font-size:1.25rem;flex-shrink:0;">' + f.icon + '</span>' +
            '<div style="flex:1;min-width:0;">' +
                '<div style="font-size:.88rem;color:var(--navy);font-weight:500;word-break:break-word;">' + escapeHtml(f.name) + '</div>' +
                '<div style="font-size:.72rem;color:var(--text-light);margin-top:2px;">' +
                    '📅 ' + escapeHtml(f.uploaded_label) + ' · ' + f.size_label +
                '</div>' +
            '</div>' +
            '<div style="display:flex;gap:4px;flex-shrink:0;">';

        if (f.previewable) {
            html += '<button type="button" onclick="previewFile(\'' + f.view_url + '\', \'' + escapeJs(f.name) + '\')" ' +
                    'title="Prévisualiser" ' +
                    'style="padding:5px 8px;background:#e6f1f9;color:#2d7fb8;border:0;border-radius:6px;cursor:pointer;font-size:.85rem;">👁️</button>';
        }
        html += '<a href="' + f.download_url + '" title="Télécharger" ' +
                'style="padding:5px 8px;background:#eaf0f0;color:var(--navy);border:1px solid #ddd;border-radius:6px;text-decoration:none;font-size:.85rem;">⬇️</a>';

        if (!isLocked) {
            html += '<button type="button" onclick="deleteFile(' + f.id + ', \'' + escapeJs(f.name) + '\', ' + requestId + ')" ' +
                    'title="Supprimer" ' +
                    'style="padding:5px 8px;background:#fce9e7;color:#e0564a;border:0;border-radius:6px;cursor:pointer;font-size:.85rem;">🗑️</button>';
        }

        html += '</div></div>';
    });
    html += '</div>';

    if (isLocked) {
        html += '<div style="color:#1f9d6b;font-size:.75rem;margin-top:6px;padding:6px 10px;background:#e6f6ef;border-radius:6px;">🔒 Documents validés par votre cabinet — non modifiables.</div>';
    }

    container.innerHTML = html;
}

function escapeJs(s) {
    return String(s || '').replace(/\\/g, '\\\\').replace(/'/g, "\\'").replace(/\n/g, '\\n');
}

// ---- PREVIEW FICHIER ----
function previewFile(url, name) {
    // Créer overlay plein écran avec iframe
    const overlay = document.createElement('div');
    overlay.id = 'previewOverlay';
    overlay.style.cssText = 'position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(0,0,0,.85);z-index:10000;display:flex;flex-direction:column;';
    overlay.innerHTML =
        '<div style="padding:12px 20px;background:var(--navy);color:#fff;display:flex;justify-content:space-between;align-items:center;">' +
            '<span style="font-weight:600;font-size:.95rem;color:#fff !important;">👁️ ' + escapeHtml(name) + '</span>' +
            '<div style="display:flex;gap:10px;">' +
                '<a href="' + url.replace('/view', '/download') + '" style="padding:6px 14px;background:var(--gold);color:var(--navy);border-radius:6px;text-decoration:none;font-size:.82rem;font-weight:600;">⬇️ Télécharger</a>' +
                '<button type="button" onclick="closePreview()" style="padding:6px 14px;background:#fff;color:var(--navy);border:0;border-radius:6px;cursor:pointer;font-size:.82rem;font-weight:600;">✖️ Fermer</button>' +
            '</div>' +
        '</div>' +
        '<iframe src="' + url + '" style="flex:1;border:0;background:#fff;"></iframe>';
    document.body.appendChild(overlay);
    document.body.style.overflow = 'hidden';

    // Fermer avec Escape
    document.addEventListener('keydown', escHandler);
}

function closePreview() {
    const o = document.getElementById('previewOverlay');
    if (o) o.remove();
    document.body.style.overflow = '';
    document.removeEventListener('keydown', escHandler);
}

function escHandler(e) {
    if (e.key === 'Escape') closePreview();
}

// ---- SUPPRESSION FICHIER ----
function deleteFile(docId, name, requestId) {
    if (!confirm('🗑️ Supprimer définitivement le fichier :\n\n« ' + name + ' »\n\nCette action est irréversible.')) {
        return;
    }

    // Soumettre via un form POST pour le CSRF
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = '/portail/document/delete';
    form.style.display = 'none';

    const tokenInput = document.createElement('input');
    tokenInput.name = '_token';
    tokenInput.value = '<?= Csrf::token() ?>';

    const idInput = document.createElement('input');
    idInput.name = 'id';
    idInput.value = docId;

    form.appendChild(tokenInput);
    form.appendChild(idInput);
    document.body.appendChild(form);
    form.submit();
}
</script>
