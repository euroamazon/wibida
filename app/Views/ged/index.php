<!-- GED Intelligente - Gestion Electronique des Documents -->
<?php
function fileIcon(string $ext): string {
    $icons = [
        'pdf' => '<span style="color:#e0564a">&#128196;</span>',
        'doc' => '<span style="color:#155059">&#128462;</span>',
        'docx' => '<span style="color:#155059">&#128462;</span>',
        'xls' => '<span style="color:#1f9d6b">&#128202;</span>',
        'xlsx' => '<span style="color:#1f9d6b">&#128202;</span>',
        'csv' => '<span style="color:#1f9d6b">&#128202;</span>',
        'ppt' => '<span style="color:#e0564a">&#128202;</span>',
        'pptx' => '<span style="color:#e0564a">&#128202;</span>',
        'jpg' => '<span style="color:#e0a82e">&#128247;</span>',
        'jpeg' => '<span style="color:#e0a82e">&#128247;</span>',
        'png' => '<span style="color:#e0a82e">&#128247;</span>',
        'gif' => '<span style="color:#e0a82e">&#128247;</span>',
        'zip' => '<span style="color:#7e9094">&#128230;</span>',
        'rar' => '<span style="color:#7e9094">&#128230;</span>',
        'txt' => '<span style="color:#7e9094">&#128196;</span>',
    ];
    return $icons[$ext] ?? '<span>&#128196;</span>';
}
function formatFileSize(int $bytes): string {
    if ($bytes >= 1048576) return round($bytes / 1048576, 1) . ' MB';
    if ($bytes >= 1024) return round($bytes / 1024, 1) . ' KB';
    return $bytes . ' B';
}
function confidenceBadge(?int $conf): string {
    if ($conf === null) return '';
    if ($conf >= 80) { $bg = 'rgba(31,157,107,.12)'; $c = '#1f9d6b'; $lbl = 'Sûr'; }
    elseif ($conf >= 50) { $bg = 'rgba(224,168,46,.14)'; $c = '#c98a1e'; $lbl = 'À vérifier'; }
    else { $bg = 'rgba(224,86,74,.12)'; $c = '#e0564a'; $lbl = 'Incertain'; }
    return '<span class="conf-badge" style="background:' . $bg . ';color:' . $c . '">' . $conf . '% · ' . $lbl . '</span>';
}
$typeLabels = class_exists('GedClassifier') ? array_map(fn($t) => $t['label'], GedClassifier::DOC_TYPES) : [];
$monthsFr = [1=>'Jan',2=>'Fév',3=>'Mar',4=>'Avr',5=>'Mai',6=>'Juin',7=>'Juil',8=>'Août',9=>'Sep',10=>'Oct',11=>'Nov',12=>'Déc'];
?>

<style>
.ged-stats { display:grid; grid-template-columns:repeat(4,1fr); gap:14px; margin-bottom:18px; }
.ged-stat { background:#fff; border:1px solid var(--border); border-radius:14px; padding:16px 18px; position:relative; overflow:hidden; transition:transform .2s,box-shadow .2s; }
.ged-stat:hover { transform:translateY(-2px); box-shadow:var(--shadow); }
.ged-stat .v { font-family:'Fraunces',serif; font-size:1.7rem; color:var(--petrol-900,#0b2b2f); line-height:1; }
.ged-stat .l { font-size:.76rem; color:var(--muted); margin-top:4px; font-weight:500; }
.ged-stat .ico { position:absolute; right:14px; top:50%; transform:translateY(-50%); font-size:1.8rem; opacity:.18; }
.ged-stat.s-pending { border-left:4px solid #c98a1e; }
.ged-stat.s-ai { border-left:4px solid #2d7fb8; }
.ged-stat.s-ok { border-left:4px solid #1f9d6b; }
.ged-stat.s-dup { border-left:4px solid #e0564a; }
.conf-badge { display:inline-block; padding:3px 9px; border-radius:999px; font-size:.7rem; font-weight:600; white-space:nowrap; }
.type-chip { display:inline-flex; align-items:center; gap:5px; padding:3px 10px; border-radius:999px; background:var(--cream-2,#eaf0f0); color:var(--petrol-700,#155059); font-size:.74rem; font-weight:600; }
.dup-flag { display:inline-block; padding:2px 8px; border-radius:6px; background:rgba(224,86,74,.12); color:#e0564a; font-size:.68rem; font-weight:700; }
.ai-toggle { display:flex; align-items:center; gap:10px; padding:12px 14px; background:linear-gradient(135deg,rgba(52,166,179,.08),rgba(224,168,46,.06)); border:1px solid var(--border); border-radius:12px; margin-bottom:14px; }
.ai-toggle .ai-ico { font-size:1.4rem; }
.ai-toggle .ai-txt { flex:1; font-size:.84rem; }
.ai-toggle .ai-txt b { color:var(--petrol-700,#155059); }
.switch { position:relative; width:46px; height:26px; flex-shrink:0; }
.switch input { opacity:0; width:0; height:0; }
.switch .sl { position:absolute; inset:0; background:#c4d0d0; border-radius:999px; transition:.2s; cursor:pointer; }
.switch .sl::before { content:""; position:absolute; height:20px; width:20px; left:3px; top:3px; background:#fff; border-radius:50%; transition:.2s; }
.switch input:checked + .sl { background:var(--petrol-500,#22808f); }
.switch input:checked + .sl::before { transform:translateX(20px); }
.row-suggest { background:rgba(45,127,184,.04); }
.classify-cell { min-width:180px; }
.mini-extract { font-size:.7rem; color:var(--muted); margin-top:3px; }
.btn-validate { padding:4px 10px !important; font-size:.72rem !important; }
@media(max-width:768px){ .ged-stats{ grid-template-columns:repeat(2,1fr);} }
</style>

<div class="bc">
    <a href="/mes-taches">&#127968;</a><span class="sep">/</span><span class="cur">GED &ndash; Documents intelligents</span>
</div>

<!-- Statistiques de classement -->
<div class="ged-stats">
    <div class="ged-stat s-pending">
        <div class="ico">&#128193;</div>
        <div class="v"><?= (int)($stats['pending'] ?? 0) ?></div>
        <div class="l">À classer</div>
    </div>
    <div class="ged-stat s-ai">
        <div class="ico">&#129302;</div>
        <div class="v"><?= (int)($stats['ai_suggested'] ?? 0) ?></div>
        <div class="l">Suggérés par l'IA</div>
    </div>
    <div class="ged-stat s-ok">
        <div class="ico">&#9989;</div>
        <div class="v"><?= (int)($stats['confirmed'] ?? 0) ?></div>
        <div class="l">Classés / confirmés</div>
    </div>
    <div class="ged-stat s-dup">
        <div class="ico">&#128203;</div>
        <div class="v"><?= (int)($stats['duplicates'] ?? 0) ?></div>
        <div class="l">Doublons détectés</div>
    </div>
</div>

<form method="GET" action="/ged" class="fbar">
    <input type="text" name="search" class="fsel" style="width:240px" placeholder="🔍 Rechercher un document..." value="<?= e($search ?? '') ?>">
    <select name="type" class="fsel">
        <option value="">Tous types</option>
        <option value="pdf" <?= ($type ?? '') === 'pdf' ? 'selected' : '' ?>>PDF</option>
        <option value="excel" <?= ($type ?? '') === 'excel' ? 'selected' : '' ?>>Excel</option>
        <option value="image" <?= ($type ?? '') === 'image' ? 'selected' : '' ?>>Image</option>
    </select>
    <select name="year" class="fsel">
        <option value="">Toutes les ann&eacute;es</option>
        <?php for ($y = date('Y'); $y >= date('Y') - 5; $y--): ?>
        <option value="<?= $y ?>" <?= ($year ?? '') == $y ? 'selected' : '' ?>><?= $y ?></option>
        <?php endfor; ?>
    </select>
    <button type="submit" class="btn btn-sm btn-out">Filtrer</button>
    <?php if (!empty($search) || !empty($type) || !empty($year)): ?>
    <a href="/ged" class="btn btn-sm btn-out" style="background:#f4f7f7;color:#888;">✕ Reset</a>
    <?php endif; ?>
    <?php if (userCan('ged', 'create')): ?>
    <div style="margin-left:auto;display:flex;gap:8px">
        <a href="/ged/armoires" class="btn btn-out">&#128193; Armoires</a>
        <button type="button" class="btn btn-out" onclick="gedMatchRequests(this)">&#128279; Pointer les demandes</button>
        <button type="button" class="btn btn-out" data-modal="m-batch">&#128194; Import par lot</button>
        <button type="button" class="btn btn-navy" data-modal="m-upload">&#11014; Upload intelligent</button>
    </div>
    <?php endif; ?>
</form>

<div class="card-flush">
    <div style="padding:14px 16px 0;font-weight:700;font-size:14px;color:var(--petrol-700,#155059);">Documents récents</div>
    <?php if (empty($documents)): ?>
    <div class="empty-state"><div class="icon">&#128450;</div><p>Aucun document trouv&eacute;</p></div>
    <?php else: ?>
    <table>
        <thead>
            <tr>
                <th>Nom</th>
                <th>Classement IA</th>
                <th>Client / Dossier</th>
                <th>Période</th>
                <th>Date</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($documents as $doc): ?>
            <?php
              $isSuggested = ($doc['classification_status'] ?? '') === 'ai_suggested';
              $isDup = !empty($doc['is_duplicate_of']);
              $extracted = !empty($doc['extracted_data']) ? json_decode($doc['extracted_data'], true) : [];
            ?>
            <tr class="<?= $isSuggested ? 'row-suggest' : '' ?>">
                <td>
                    <?= fileIcon($doc['extension'] ?? '') ?>
                    <strong><?= e($doc['original_name']) ?></strong>
                    <?php if ($isDup): ?><span class="dup-flag" title="Doublon d'un document existant">DOUBLON</span><?php endif; ?>
                    <?php if (!empty($doc['description'])): ?>
                    <br><small style="color:#888"><?= e($doc['description']) ?></small>
                    <?php endif; ?>
                    <?php if (!empty($extracted['reference']) || !empty($extracted['montant_ttc'])): ?>
                    <div class="mini-extract">
                        <?php if (!empty($extracted['reference'])): ?>N° <?= e($extracted['reference']) ?><?php endif; ?>
                        <?php if (!empty($extracted['montant_ttc'])): ?> · <?= number_format((float)$extracted['montant_ttc'], 2, ',', ' ') ?> DH<?php endif; ?>
                    </div>
                    <?php endif; ?>
                </td>
                <td class="classify-cell">
                    <?php if (!empty($doc['detected_type'])): ?>
                        <span class="type-chip"><?= e($typeLabels[$doc['detected_type']] ?? $doc['detected_type']) ?></span>
                        <div style="margin-top:5px"><?= confidenceBadge(isset($doc['ai_confidence']) ? (int)$doc['ai_confidence'] : null) ?></div>
                        <?php if ($isSuggested && userCan('ged','create')): ?>
                        <div style="margin-top:6px">
                            <button class="btn btn-sm btn-success btn-validate" onclick="gedConfirm(<?= (int)$doc['id'] ?>, this)">&#10003; Valider</button>
                        </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <span style="color:#999;font-size:.78rem">Non classé</span>
                        <?php if (userCan('ged','create') && !empty($aiEnabled)): ?>
                        <div style="margin-top:5px">
                            <button class="btn btn-sm btn-out btn-validate" onclick="gedReclassify(<?= (int)$doc['id'] ?>, this)">&#129302; Analyser</button>
                        </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if (!empty($doc['client_name'])): ?>
                        <strong style="font-size:.82rem"><?= e($doc['client_name']) ?></strong><br>
                    <?php endif; ?>
                    <?php if (!empty($doc['dossier_label'])): ?>
                    <a href="/dossiers/show?id=<?= $doc['dossier_id'] ?>" style="font-size:.78rem"><?= e($doc['dossier_ref'] . ' - ' . $doc['dossier_label']) ?></a>
                    <?php elseif (empty($doc['client_name'])): ?>
                    <span style="color:#999">-</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php
                      $py = $doc['detected_period_year'] ?? null;
                      $pm = $doc['detected_period_month'] ?? null;
                      if ($py || $pm) {
                          echo '<span style="font-size:.8rem">' . ($pm ? ($monthsFr[(int)$pm] ?? '') . ' ' : '') . e((string)$py) . '</span>';
                      } else { echo '<span style="color:#999">-</span>'; }
                    ?>
                </td>
                <td style="font-size:.8rem"><?= formatDate($doc['created_at'] ?? '') ?></td>
                <td class="table-actions">
                    <?php
                      $comptableTypes = ['facture_vente','facture_achat','releve_bancaire','etat_caisse'];
                      $isComptable = in_array($doc['detected_type'] ?? '', $comptableTypes, true);
                      $analysable = in_array($doc['extension'] ?? '', ['pdf','jpg','jpeg','png','gif','webp']);
                    ?>
                    <?php if ($isComptable && $analysable && !empty($aiEnabled) && userCan('ged','create')): ?>
                    <button class="btn btn-sm btn-gold" title="Extraire les écritures" onclick="gedExtract(<?= (int)$doc['id'] ?>, '<?= e($doc['original_name']) ?>', this)">&#128202; Extraire</button>
                    <?php endif; ?>
                    <?php if (($doc['detected_type'] ?? '') === 'releve_bancaire' && $analysable && !empty($aiEnabled) && userCan('ged','create')): ?>
                    <button class="btn btn-sm btn-info" title="Rapprocher avec les factures" onclick="gedReconcile(<?= (int)$doc['id'] ?>, this)">&#128279; Rapprocher</button>
                    <?php endif; ?>
                    <?php if (in_array($doc['extension'] ?? '', ['pdf','jpg','jpeg','png','gif'])): ?>
                    <a href="/ged/preview?id=<?= $doc['id'] ?>" target="_blank" class="btn btn-sm btn-out" title="Aperçu">&#128065;</a>
                    <?php endif; ?>
                    <a href="/ged/download?id=<?= $doc['id'] ?>" class="btn btn-sm btn-out" title="Télécharger">&#11015;</a>
                    <?php if (userCan('ged', 'delete')): ?>
                    <form method="POST" action="/ged/delete" style="display:inline" data-confirm="Supprimer ce document ?">
                        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                        <input type="hidden" name="id" value="<?= $doc['id'] ?>">
                        <button class="btn btn-sm btn-danger" title="Supprimer">&#128465;</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?= $pagination->render('/ged') ?>
    <?php endif; ?>
</div>

<!-- Modal Upload intelligent -->
<div class="moverlay" id="m-upload">
<div class="modal">
    <div class="mh"><h3>&#11014; Upload intelligent</h3><button class="close" data-close-modal>&times;</button></div>
    <form method="POST" action="/ged/upload" enctype="multipart/form-data">
    <div class="mb">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">

        <?php if (!empty($aiEnabled)): ?>
        <div class="ai-toggle">
            <span class="ai-ico">&#129302;</span>
            <div class="ai-txt">
                <b>Classement automatique par IA</b><br>
                <span style="color:var(--muted)">L'IA détecte le type, le client, la période et les montants.</span>
            </div>
            <label class="switch">
                <input type="checkbox" name="use_ai" value="1" checked>
                <span class="sl"></span>
            </label>
        </div>
        <?php else: ?>
        <input type="hidden" name="use_ai" value="0">
        <div style="font-size:.78rem;color:var(--muted);margin-bottom:12px;padding:10px;background:var(--cream-2,#eaf0f0);border-radius:8px;">
            &#8505; Le classement IA n'est pas activé. Les documents seront pré-classés par règles (nom de fichier). Activez l'IA dans Paramètres &rsaquo; IA.
        </div>
        <?php endif; ?>

        <div class="fg">
            <label>Fichier *</label>
            <input type="file" name="document" required>
            <small style="color:#888">PDF, JPG, PNG analysables par IA. Aussi : DOC, XLS, ZIP… (max 20 MB)</small>
        </div>
        <div class="form-row">
            <div class="fg">
                <label>Dossier <span style="color:var(--muted);font-weight:400">(auto si détecté)</span></label>
                <select name="dossier_id">
                    <option value="">Détection automatique</option>
                    <?php foreach ($dossiers as $d): ?>
                    <option value="<?= $d['id'] ?>"><?= e($d['ref'] . ' - ' . $d['label']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="fg">
                <label>Mission</label>
                <select name="mission_id">
                    <option value="">Aucune mission</option>
                    <?php foreach ($missions as $m): ?>
                    <option value="<?= $m['id'] ?>"><?= e($m['label'] . ' (' . $m['dossier_label'] . ')') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="fg">
            <label>Catégorie <span style="color:var(--muted);font-weight:400">(auto si détectée)</span></label>
            <select name="category">
                <option value="">Détection automatique</option>
                <?php if (!empty($categories)): foreach ($categories as $cat): ?>
                <option value="<?= e($cat['code']) ?>"><?= e($cat['label']) ?></option>
                <?php endforeach; else: ?>
                <option value="comptable">Comptable</option>
                <option value="fiscal">Fiscal</option>
                <option value="juridique">Juridique</option>
                <option value="social">Social</option>
                <option value="administratif">Administratif</option>
                <option value="autre">Autre</option>
                <?php endif; ?>
            </select>
        </div>
        <div class="fg">
            <label>Description</label>
            <textarea name="description" rows="2" placeholder="Description optionnelle..."></textarea>
        </div>
    </div>
    <div class="mf">
        <button type="button" class="btn btn-out" data-close-modal>Annuler</button>
        <button type="submit" class="btn btn-gold">&#11014; Télécharger &amp; classer</button>
    </div>
    </form>
</div>
</div>

<!-- Modal Import par lot -->
<div class="moverlay" id="m-batch">
<div class="modal modal-lg">
    <div class="mh"><h3>&#128194; Import par lot &mdash; classement automatique</h3><button class="close" data-close-modal>&times;</button></div>
    <form method="POST" action="/ged/batch" enctype="multipart/form-data" id="batch-form">
    <div class="mb">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
        <?php if (!empty($aiEnabled)): ?>
        <div style="font-size:.84rem;color:var(--muted);margin-bottom:14px;">
            Déposez jusqu'à <b>50 documents</b> d'un coup. L'IA les classe automatiquement
            en arrière-plan (type, client, période). Vous pouvez fermer cette fenêtre, le
            traitement continue côté serveur.
        </div>
        <?php else: ?>
        <div style="font-size:.8rem;color:var(--muted);margin-bottom:14px;padding:10px;background:var(--cream-2,#eaf0f0);border-radius:8px;">
            &#8505; L'IA n'est pas activée : les documents seront pré-classés par règles (nom de fichier).
        </div>
        <?php endif; ?>

        <div id="drop-zone" style="border:2px dashed var(--border);border-radius:14px;padding:32px;text-align:center;cursor:pointer;transition:all .2s;background:var(--cream,#f4f7f7);">
            <div style="font-size:2.4rem;opacity:.5;margin-bottom:8px;">&#128194;</div>
            <div style="font-weight:600;color:var(--petrol-700,#155059);">Glissez vos fichiers ici</div>
            <div style="font-size:.8rem;color:var(--muted);margin-top:4px;">ou cliquez pour parcourir &middot; PDF, JPG, PNG (max 50 fichiers)</div>
            <input type="file" name="documents[]" id="batch-files" multiple accept=".pdf,.jpg,.jpeg,.png,.webp,.gif" style="display:none;">
        </div>

        <div id="file-list" style="margin-top:14px;max-height:220px;overflow-y:auto;"></div>

        <!-- Barre de progression (affichée après soumission) -->
        <div id="batch-progress" style="display:none;margin-top:16px;">
            <div style="display:flex;justify-content:space-between;font-size:.82rem;margin-bottom:6px;">
                <span style="font-weight:600;color:var(--petrol-700,#155059);">Classement en cours…</span>
                <span id="batch-progress-txt" style="color:var(--muted);"></span>
            </div>
            <div class="progress-bar" style="height:10px;"><div class="progress-fill bg-info" id="batch-progress-bar" style="width:0%;"></div></div>
            <div id="batch-progress-done" style="font-size:.8rem;color:var(--success,#1f9d6b);margin-top:8px;display:none;">
                &#10003; Classement terminé ! <a href="/ged" style="font-weight:600;">Rafraîchir la liste</a>
            </div>
        </div>
    </div>
    <div class="mf">
        <button type="button" class="btn btn-out" data-close-modal>Fermer</button>
        <button type="submit" class="btn btn-gold" id="batch-submit" disabled>&#128640; Lancer le classement</button>
    </div>
    </form>
</div>
</div>

<!-- Modal Extraction d'écritures -->
<div class="moverlay" id="m-extract">
<div class="modal modal-lg">
    <div class="mh"><h3>&#128202; Écritures extraites</h3><button class="close" data-close-modal>&times;</button></div>
    <div class="mb">
        <div id="extract-loading" style="text-align:center;padding:40px;">
            <div class="spinner spinner-lg" style="margin-bottom:14px;"></div>
            <div style="color:var(--muted);font-size:.9rem;">Analyse du document par l'IA en cours…</div>
        </div>
        <div id="extract-result" style="display:none;">
            <div id="extract-meta" style="font-size:.84rem;color:var(--muted);margin-bottom:12px;"></div>
            <div style="overflow-x:auto;">
                <table id="extract-table" style="font-size:.82rem;">
                    <thead><tr><th>Date</th><th>Réf.</th><th>Tiers</th><th>HT</th><th>TVA</th><th>TTC</th></tr></thead>
                    <tbody id="extract-tbody"></tbody>
                </table>
            </div>
            <div id="extract-notes" style="font-size:.78rem;color:var(--muted);margin-top:10px;"></div>
        </div>
        <div id="extract-error" style="display:none;padding:20px;color:var(--danger,#e0564a);font-size:.88rem;"></div>
    </div>
    <div class="mf">
        <input type="hidden" id="extract-doc-id" value="">
        <button type="button" class="btn btn-out" data-close-modal>Fermer</button>
        <button type="button" class="btn btn-success" id="extract-create-btn" style="display:none;" onclick="gedCreatePiece()">&#10003; Créer la pièce comptable</button>
    </div>
</div>
</div>

<!-- Modal Rapprochement bancaire -->
<div class="moverlay" id="m-reconcile">
<div class="modal modal-lg">
    <div class="mh"><h3>&#128279; Rapprochement bancaire</h3><button class="close" data-close-modal>&times;</button></div>
    <div class="mb">
        <div id="rec-loading" style="text-align:center;padding:40px;">
            <div class="spinner spinner-lg" style="margin-bottom:14px;"></div>
            <div style="color:var(--muted);font-size:.9rem;">Analyse du relevé et recherche des factures…</div>
        </div>
        <div id="rec-result" style="display:none;">
            <div id="rec-meta" style="font-size:.84rem;color:var(--muted);margin-bottom:14px;"></div>
            <div id="rec-operations"></div>
        </div>
        <div id="rec-error" style="display:none;padding:20px;color:var(--danger,#e0564a);font-size:.88rem;"></div>
    </div>
    <div class="mf">
        <button type="button" class="btn btn-out" data-close-modal>Fermer</button>
    </div>
</div>
</div>

<script>
/* Valider la suggestion de classement IA (clic) */
function gedConfirm(id, btn) {
    btn.disabled = true; btn.innerHTML = '…';
    var fd = new FormData();
    fd.append('id', id);
    fd.append('accepted', '1');
    fd.append('_token', '<?= Csrf::token() ?>');
    fetch('/ged/classify/confirm', { method:'POST', body:fd, headers:{'X-Requested-With':'XMLHttpRequest'} })
      .then(function(r){ return r.json(); })
      .then(function(d){
        if (d.success) {
            var row = btn.closest('tr');
            if (row) row.classList.remove('row-suggest');
            btn.outerHTML = '<span style="color:#1f9d6b;font-size:.74rem;font-weight:600">&#10003; Confirmé</span>';
        } else { alert(d.error || 'Erreur'); btn.disabled = false; btn.innerHTML = '&#10003; Valider'; }
      })
      .catch(function(){ alert('Erreur réseau'); btn.disabled = false; btn.innerHTML = '&#10003; Valider'; });
}

/* Lancer l'analyse IA sur un document non classé */
function gedReclassify(id, btn) {
    btn.disabled = true; btn.innerHTML = '&#129302; Analyse…';
    var fd = new FormData();
    fd.append('id', id);
    fd.append('_token', '<?= Csrf::token() ?>');
    fetch('/ged/classify/reclassify', { method:'POST', body:fd, headers:{'X-Requested-With':'XMLHttpRequest'} })
      .then(function(r){ return r.json(); })
      .then(function(d){
        if (d.success && d.classification) {
            location.reload();
        } else { alert(d.error || 'Analyse impossible'); btn.disabled = false; btn.innerHTML = '&#129302; Analyser'; }
      })
      .catch(function(){ alert('Erreur réseau'); btn.disabled = false; btn.innerHTML = '&#129302; Analyser'; });
}

/* ============ IMPORT PAR LOT ============ */
(function(){
    var dz = document.getElementById('drop-zone');
    var input = document.getElementById('batch-files');
    var list = document.getElementById('file-list');
    var submitBtn = document.getElementById('batch-submit');
    var form = document.getElementById('batch-form');
    if (!dz || !input) return;

    var pollTimer = null;

    dz.addEventListener('click', function(){ input.click(); });
    dz.addEventListener('dragover', function(e){ e.preventDefault(); dz.style.borderColor = '#34a6b3'; dz.style.background = '#eaf0f0'; });
    dz.addEventListener('dragleave', function(){ dz.style.borderColor = ''; dz.style.background = ''; });
    dz.addEventListener('drop', function(e){
        e.preventDefault(); dz.style.borderColor = ''; dz.style.background = '';
        input.files = e.dataTransfer.files;
        renderList();
    });
    input.addEventListener('change', renderList);

    function renderList() {
        var files = input.files;
        list.innerHTML = '';
        if (!files || files.length === 0) { submitBtn.disabled = true; return; }
        var max = 50;
        var html = '<div style="font-size:.82rem;font-weight:600;margin-bottom:6px;color:var(--petrol-700,#155059)">' + files.length + ' fichier(s) sélectionné(s)' + (files.length > max ? ' — max ' + max + ' !' : '') + '</div>';
        for (var i = 0; i < files.length && i < 60; i++) {
            var f = files[i];
            var kb = Math.round(f.size / 1024);
            html += '<div style="display:flex;justify-content:space-between;padding:6px 10px;border-bottom:1px solid #eaf0f0;font-size:.8rem;">'
                  + '<span>&#128196; ' + escapeHtml(f.name) + '</span>'
                  + '<span style="color:var(--muted)">' + kb + ' Ko</span></div>';
        }
        list.innerHTML = html;
        submitBtn.disabled = (files.length === 0 || files.length > max);
    }

    function escapeHtml(s){ var d = document.createElement('div'); d.textContent = s; return d.innerHTML; }

    /* Soumission AJAX + polling de progression */
    form.addEventListener('submit', function(e){
        e.preventDefault();
        var total = input.files.length;
        if (total === 0) return;
        submitBtn.disabled = true; submitBtn.innerHTML = 'Envoi…';
        document.getElementById('drop-zone').style.display = 'none';
        list.style.display = 'none';

        var fd = new FormData(form);
        fetch('/ged/batch', { method:'POST', body:fd, headers:{'X-Requested-With':'XMLHttpRequest'} })
          .then(function(){
            document.getElementById('batch-progress').style.display = 'block';
            startPolling(total);
          })
          .catch(function(){ alert('Erreur lors de l\'envoi'); submitBtn.disabled = false; submitBtn.innerHTML = '&#128640; Lancer le classement'; });
    });

    function startPolling(total) {
        var bar = document.getElementById('batch-progress-bar');
        var txt = document.getElementById('batch-progress-txt');
        var doneMsg = document.getElementById('batch-progress-done');
        pollTimer = setInterval(function(){
            fetch('/ged/batch/status', { headers:{'X-Requested-With':'XMLHttpRequest'} })
              .then(function(r){ return r.json(); })
              .then(function(d){
                if (!d.success) return;
                var done = d.done + d.failed;
                var pct = total > 0 ? Math.round(done / total * 100) : 0;
                if (pct > 100) pct = 100;
                bar.style.width = pct + '%';
                txt.textContent = done + ' / ' + total + ' traité(s)';
                if (d.remaining === 0) {
                    clearInterval(pollTimer);
                    bar.style.width = '100%';
                    doneMsg.style.display = 'block';
                    submitBtn.style.display = 'none';
                }
              })
              .catch(function(){});
        }, 2500);
    }
})();
/* ============ EXTRACTION D'ÉCRITURES ============ */
var _extractData = null;

function gedExtract(id, name, btn) {
    var modal = document.getElementById('m-extract');
    modal.classList.add('show');
    document.getElementById('extract-loading').style.display = 'block';
    document.getElementById('extract-result').style.display = 'none';
    document.getElementById('extract-error').style.display = 'none';
    document.getElementById('extract-create-btn').style.display = 'none';
    document.getElementById('extract-doc-id').value = id;
    _extractData = null;

    var fd = new FormData();
    fd.append('id', id);
    fd.append('_token', '<?= Csrf::token() ?>');
    fetch('/ged/extract', { method:'POST', body:fd, headers:{'X-Requested-With':'XMLHttpRequest'} })
      .then(function(r){ return r.json(); })
      .then(function(d){
        document.getElementById('extract-loading').style.display = 'none';
        if (!d.success) {
            var err = document.getElementById('extract-error');
            err.textContent = d.error || 'Extraction impossible.';
            err.style.display = 'block';
            return;
        }
        _extractData = d;
        renderExtract(d);
      })
      .catch(function(){
        document.getElementById('extract-loading').style.display = 'none';
        var err = document.getElementById('extract-error');
        err.textContent = 'Erreur réseau pendant l\'extraction.';
        err.style.display = 'block';
      });
}

function renderExtract(d) {
    var entries = d.entries || [];
    var tbody = document.getElementById('extract-tbody');
    tbody.innerHTML = '';
    var totalTTC = 0;
    if (entries.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;color:#999;padding:20px;">Aucune écriture détectée dans ce document.</td></tr>';
    } else {
        entries.forEach(function(e){
            var ttc = parseFloat(e.montant_ttc || 0);
            totalTTC += isNaN(ttc) ? 0 : ttc;
            var tr = document.createElement('tr');
            tr.innerHTML =
                '<td>' + esc(e.date_piece || '-') + '</td>' +
                '<td>' + esc(e.reference || '-') + '</td>' +
                '<td>' + esc(e.tiers || '-') + '</td>' +
                '<td style="text-align:right">' + fmt(e.montant_ht) + '</td>' +
                '<td style="text-align:right">' + fmt(e.montant_tva) + '</td>' +
                '<td style="text-align:right;font-weight:600">' + fmt(e.montant_ttc) + '</td>';
            tbody.appendChild(tr);
        });
    }
    var conf = d.confidence || 0;
    document.getElementById('extract-meta').innerHTML =
        '<b>' + entries.length + '</b> écriture(s) · confiance <b>' + conf + '%</b> · total TTC <b>' + fmt(totalTTC) + ' DH</b>';
    document.getElementById('extract-notes').textContent = d.notes || '';
    document.getElementById('extract-result').style.display = 'block';
    if (entries.length > 0) {
        var btn = document.getElementById('extract-create-btn');
        btn.style.display = 'inline-flex';
        _extractData._totalTTC = totalTTC;
    }
}

function gedCreatePiece() {
    if (!_extractData) return;
    var btn = document.getElementById('extract-create-btn');
    btn.disabled = true; btn.innerHTML = 'Création…';
    var entries = _extractData.entries || [];
    var first = entries[0] || {};
    var fd = new FormData();
    fd.append('document_id', document.getElementById('extract-doc-id').value);
    fd.append('label', (first.tiers || 'Pièce') + (first.reference ? ' - ' + first.reference : ''));
    fd.append('type', _extractData.doc_type || '');
    fd.append('date', first.date_piece || '');
    fd.append('amount', _extractData._totalTTC || 0);
    fd.append('_token', '<?= Csrf::token() ?>');
    fetch('/ged/create-piece', { method:'POST', body:fd, headers:{'X-Requested-With':'XMLHttpRequest'} })
      .then(function(r){ return r.json(); })
      .then(function(d){
        if (d.success) {
            btn.outerHTML = '<span style="color:#1f9d6b;font-weight:600;">&#10003; ' + esc(d.message || 'Pièce créée') + '</span>';
        } else { alert(d.error || 'Erreur'); btn.disabled = false; btn.innerHTML = '&#10003; Créer la pièce comptable'; }
      })
      .catch(function(){ alert('Erreur réseau'); btn.disabled = false; btn.innerHTML = '&#10003; Créer la pièce comptable'; });
}

function esc(s){ var d = document.createElement('div'); d.textContent = (s===null||s===undefined)?'':s; return d.innerHTML; }
function fmt(v){ var n = parseFloat(v); if (isNaN(n)) return '-'; return n.toLocaleString('fr-FR', {minimumFractionDigits:2, maximumFractionDigits:2}); }

/* ============ RAPPROCHEMENT BANCAIRE ============ */
function gedReconcile(id, btn) {
    var modal = document.getElementById('m-reconcile');
    modal.classList.add('show');
    document.getElementById('rec-loading').style.display = 'block';
    document.getElementById('rec-result').style.display = 'none';
    document.getElementById('rec-error').style.display = 'none';

    var fd = new FormData();
    fd.append('id', id);
    fd.append('_token', '<?= Csrf::token() ?>');
    fetch('/ged/reconcile', { method:'POST', body:fd, headers:{'X-Requested-With':'XMLHttpRequest'} })
      .then(function(r){ return r.json(); })
      .then(function(d){
        document.getElementById('rec-loading').style.display = 'none';
        if (!d.success) {
            var err = document.getElementById('rec-error');
            err.textContent = d.error || 'Rapprochement impossible.';
            err.style.display = 'block';
            return;
        }
        renderReconcile(d);
      })
      .catch(function(){
        document.getElementById('rec-loading').style.display = 'none';
        var err = document.getElementById('rec-error');
        err.textContent = 'Erreur réseau.';
        err.style.display = 'block';
      });
}

function renderReconcile(d) {
    var ops = d.operations || [];
    var box = document.getElementById('rec-operations');
    document.getElementById('rec-meta').innerHTML = '<b>' + ops.length + '</b> encaissement(s) détecté(s) dans le relevé.';
    box.innerHTML = '';
    if (ops.length === 0) {
        box.innerHTML = '<div style="text-align:center;color:#999;padding:20px;">Aucun encaissement (crédit) trouvé dans ce relevé.</div>';
    }
    ops.forEach(function(op, idx){
        var card = document.createElement('div');
        card.style.cssText = 'border:1px solid var(--border,#dde6e6);border-radius:12px;padding:14px;margin-bottom:12px;';
        var html = '<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">'
                 + '<div><b>' + fmt(op.amount) + ' DH</b>'
                 + (op.tiers ? ' &middot; ' + esc(op.tiers) : '')
                 + (op.date ? ' <span style="color:var(--muted);font-size:.8rem">' + esc(op.date) + '</span>' : '')
                 + '</div></div>';
        var matches = op.matches || [];
        if (matches.length === 0) {
            html += '<div style="font-size:.8rem;color:#999;">Aucune facture correspondante trouvée.</div>';
        } else {
            html += '<div style="font-size:.78rem;color:var(--muted);margin-bottom:6px;">Factures candidates :</div>';
            matches.forEach(function(m){
                var scoreColor = m.score >= 70 ? '#1f9d6b' : (m.score >= 40 ? '#c98a1e' : '#7e9094');
                html += '<div style="display:flex;justify-content:space-between;align-items:center;padding:8px 10px;border:1px solid var(--cream-2,#eaf0f0);border-radius:8px;margin-bottom:6px;">'
                      + '<div style="font-size:.82rem;">'
                      + '<b>' + esc(m.ref) + '</b>' + (m.client_name ? ' &middot; ' + esc(m.client_name) : '')
                      + '<br><span style="color:var(--muted);font-size:.74rem;">Reste dû : ' + fmt(m.remaining) + ' DH &middot; '
                      + esc((m.reasons||[]).join(', ')) + '</span></div>'
                      + '<div style="text-align:right;">'
                      + '<span style="font-size:.72rem;font-weight:700;color:' + scoreColor + '">' + m.score + '%</span><br>'
                      + '<button class="btn btn-sm btn-success" style="margin-top:4px;font-size:.72rem;padding:4px 9px;" '
                      + 'onclick="gedReconcileConfirm(' + m.invoice_id + ',' + op.amount + ',\'' + esc(op.date||'') + '\',\'' + esc(op.reference||'') + '\',this)">'
                      + '&#10003; Rapprocher</button>'
                      + '</div></div>';
            });
        }
        card.innerHTML = html;
        box.appendChild(card);
    });
    document.getElementById('rec-result').style.display = 'block';
}

function gedReconcileConfirm(invoiceId, amount, date, reference, btn) {
    btn.disabled = true; btn.innerHTML = '…';
    var fd = new FormData();
    fd.append('invoice_id', invoiceId);
    fd.append('amount', amount);
    fd.append('date', date);
    fd.append('reference', reference);
    fd.append('method', 'virement');
    fd.append('_token', '<?= Csrf::token() ?>');
    fetch('/ged/reconcile/confirm', { method:'POST', body:fd, headers:{'X-Requested-With':'XMLHttpRequest'} })
      .then(function(r){ return r.json(); })
      .then(function(d){
        if (d.success) {
            btn.outerHTML = '<span style="color:#1f9d6b;font-size:.72rem;font-weight:600;">&#10003; ' + esc(d.new_status === 'payee' ? 'Payée' : 'Partiel') + '</span>';
        } else { alert(d.error || 'Erreur'); btn.disabled = false; btn.innerHTML = '&#10003; Rapprocher'; }
      })
      .catch(function(){ alert('Erreur réseau'); btn.disabled = false; btn.innerHTML = '&#10003; Rapprocher'; });
}

/* ============ POINTAGE AUTO DES DEMANDES DE PIÈCES ============ */
function gedMatchRequests(btn) {
    btn.disabled = true;
    var orig = btn.innerHTML;
    btn.innerHTML = '&#128279; Pointage…';
    var fd = new FormData();
    fd.append('_token', '<?= Csrf::token() ?>');
    fetch('/ged/match-requests', { method:'POST', body:fd, headers:{'X-Requested-With':'XMLHttpRequest'} })
      .then(function(r){ return r.json(); })
      .then(function(d){
        alert(d.success ? (d.message || 'Pointage terminé.') : (d.error || 'Erreur lors du pointage.'));
        btn.disabled = false; btn.innerHTML = orig;
      })
      .catch(function(){ alert('Erreur réseau'); btn.disabled = false; btn.innerHTML = orig; });
}
</script>
