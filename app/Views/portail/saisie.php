<!-- Portail : saisie comptable avec IA -->

<style>
    /* === LAYOUT ADAPTATIF === */
    .saisie-container {
        display: grid;
        gap: 15px;
        height: calc(100vh - 180px);
        min-height: 600px;
        transition: grid-template-columns .3s ease;
    }
    .saisie-container.layout-split { grid-template-columns: 340px 1fr; }     /* Défaut */
    .saisie-container.layout-wide  { grid-template-columns: 220px 1fr; }     /* Docs petit */
    .saisie-container.layout-table { grid-template-columns: 1fr; }          /* Tableau plein écran (une seule col) */
    .saisie-container.layout-table > .panel:first-child { display: none !important; }

    .saisie-container .panel { background: #fff; border-radius: 10px; box-shadow: 0 2px 6px rgba(0,0,0,.05); display: flex; flex-direction: column; overflow: hidden; min-width: 0; }
    .saisie-container .panel-header { padding: 12px 16px; background: linear-gradient(to right, var(--navy), #155059); color: #fff !important; font-weight: 600; font-size: .95rem; flex-shrink: 0; display: flex; justify-content: space-between; align-items: center; gap: 10px; }
    .saisie-container .panel-header * { color: #fff !important; }
    .saisie-container .panel-body { flex: 1; overflow: auto; padding: 12px; }

    /* Onglets sections */
    .section-tabs { display: flex; gap: 6px; background: #fff; padding: 10px; border-radius: 10px; margin-bottom: 12px; box-shadow: 0 2px 6px rgba(0,0,0,.05); }
    .section-tabs a { padding: 8px 16px; border-radius: 6px; text-decoration: none; font-size: .88rem; font-weight: 500; color: var(--text-light); transition: all .15s; }
    .section-tabs a:hover { background: #eaf0f0; }
    .section-tabs a.active { background: var(--navy); color: #fff; }

    /* Documents list */
    .doc-item { display: flex; align-items: center; gap: 8px; padding: 8px 10px; border-radius: 6px; cursor: pointer; transition: background .1s; border: 1px solid transparent; margin-bottom: 6px; }
    .doc-item:hover { background: #eaf0f0; }
    .doc-item.active { background: #e6f1f9; border-color: #2d7fb8; }
    .doc-item-icon { font-size: 1.3rem; flex-shrink: 0; }
    .doc-item-info { flex: 1; min-width: 0; }
    .doc-item-name { font-size: .8rem; color: var(--navy); font-weight: 500; word-break: break-word; line-height: 1.2; }
    .doc-item-meta { font-size: .7rem; color: var(--text-light); margin-top: 2px; }

    /* Table saisie */
    .entries-table { width: 100%; border-collapse: collapse; font-size: .82rem; }
    .entries-table thead th { background: #eaf0f0; padding: 8px 6px; text-align: left; font-weight: 600; color: var(--navy); border-bottom: 2px solid #ddd; white-space: nowrap; position: sticky; top: 0; z-index: 2; font-size: .75rem; text-transform: uppercase; letter-spacing: .3px; }
    .entries-table tbody td { padding: 4px 3px; border-bottom: 1px solid #eee; vertical-align: middle; }
    .entries-table tbody tr:hover { background: #f4f7f7; }
    .entries-table input, .entries-table select {
        width: 100%;
        border: 1px solid #dde6e6;
        padding: 6px 8px;
        font-size: .85rem;
        border-radius:6px;
        background: #fff;
        box-sizing: border-box;
    }
    .entries-table input:hover, .entries-table select:hover { border-color: #bbb; }
    .entries-table input:focus, .entries-table select:focus { border-color: var(--gold); box-shadow: 0 0 0 2px rgba(212,175,55,.2); outline: none; }
    .entries-table input.number { text-align: right; font-family: monospace; font-weight: 500; }
    .entries-table .col-check { width: 30px; text-align: center; }
    .entries-table .col-lineno { width: 40px; color: var(--text-light); font-size: .75rem; text-align: center; }
    .entries-table .col-date { min-width: 130px; width: 135px; }
    .entries-table .col-ref { min-width: 110px; width: 120px; }
    .entries-table .col-tiers { min-width: 140px; }
    .entries-table .col-ice { min-width: 130px; width: 140px; }
    .entries-table .col-desc { min-width: 180px; }
    .entries-table .col-amount { min-width: 100px; width: 110px; }
    .entries-table .col-taux { width: 80px; }
    .entries-table .col-actions { width: 60px; text-align: center; }

    /* En mode plein écran, encore plus d'espace pour les textes */
    .saisie-container.layout-table .entries-table .col-tiers { min-width: 220px; }
    .saisie-container.layout-table .entries-table .col-desc { min-width: 300px; }

    .conf-badge { display: inline-block; padding: 1px 6px; border-radius:10px; font-size: .65rem; font-weight: 600; }
    .conf-high { background: #e6f6ef; color: #1f9d6b; }
    .conf-medium { background: #fdf3dd; color: #c98a1e; }
    .conf-low { background: #fce9e7; color: #e0564a; }

    .source-badge { display: inline-block; padding: 1px 5px; border-radius:10px; font-size: .6rem; font-weight: 500; }
    .source-ai { background: #ece1f9; color: #7a5bd6; }
    .source-manual { background: #eaf0f0; color: #666; }
    .source-ai_corrected { background: #e6f6ef; color: #1f9d6b; }

    .totals-bar { background: #f4f7f7; border-top: 2px solid #ddd; padding: 10px 16px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; font-size: .88rem; }
    .totals-bar strong { color: var(--navy); }

    #pdfFrame { width: 100%; height: 100%; border: 0; background: #16282b; }
    #pdfEmpty { height: 100%; display: flex; align-items: center; justify-content: center; color: var(--text-light); font-size: .88rem; text-align: center; padding: 30px; }

    .saisie-actions { display: flex; gap: 8px; align-items: center; }
    .btn-extract { padding: 4px 10px; background: #7a5bd6; color: #fff; border: 0; border-radius:6px; font-size: .72rem; font-weight: 600; cursor: pointer; white-space: nowrap; }
    .btn-extract:hover { background: #7a5bd6; }
    .btn-extract:disabled { background: #ccc; cursor: wait; }
    .btn-extract-all { padding: 8px 14px; background: #7a5bd6; color: #fff; border: 0; border-radius: 6px; font-size: .82rem; font-weight: 600; cursor: pointer; width: 100%; margin-top: 8px; }
    .btn-extract-all:hover { background: #7a5bd6; }

    .status-pill { padding: 3px 10px; border-radius:14px; font-size: .72rem; font-weight: 600; }
    .status-draft { background: #fdf3dd; color: #c98a1e; }
    .status-submitted { background: #e6f1f9; color: #2d7fb8; }
    .status-validated { background: #e6f6ef; color: #1f9d6b; }
    .status-rejected { background: #fce9e7; color: #e0564a; }

    #saveStatus { font-size: .78rem; color: var(--text-light); }
    #saveStatus.saving { color: #c98a1e; }
    #saveStatus.saved { color: #1f9d6b; }
    #saveStatus.error { color: #e0564a; }

    @media (max-width: 1024px) {
        .saisie-container { grid-template-columns: 1fr; height: auto; }
        .saisie-container .panel:first-child { max-height: 300px; }
    }
</style>

<!-- Header -->
<div style="margin-bottom: 15px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
    <div>
        <h1 style="margin: 0 0 4px 0; font-size: 1.3rem;">📝 Saisie <?= ucfirst($section) ?> — <?= e($period['label'] ?? '') ?></h1>
        <div style="font-size: .82rem; color: var(--text-light);">
            Dossier : <?= e($period['dossier_label']) ?>
            <?php if (isset($status)): ?>
                · <span class="status-pill status-<?= $status === 'empty' ? 'draft' : $status ?>">
                    <?php switch($status) {
                        case 'empty': echo '⚪ Vide'; break;
                        case 'draft': echo '📝 Brouillon'; break;
                        case 'submitted': echo '📩 Envoyé au cabinet'; break;
                        case 'validated': echo '✅ Validé'; break;
                        case 'rejected': echo '❌ Refusé'; break;
                        case 'partial': echo '🟡 Partiel'; break;
                    } ?>
                </span>
            <?php endif; ?>
        </div>
    </div>
    <div class="saisie-actions">
        <span id="saveStatus"></span>
        <?php if ($status === 'draft' || $status === 'empty' || $status === 'rejected'): ?>
        <form method="POST" action="/portail/saisie/submit" style="margin:0;"
              onsubmit="return confirm('⚠️ Envoyer cette saisie au cabinet ?\n\nUne fois envoyée, vous ne pourrez plus la modifier (sauf si le cabinet vous la retourne).');">
            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
            <input type="hidden" name="period_id" value="<?= (int)$periodId ?>">
            <input type="hidden" name="section" value="<?= e($section) ?>">
            <button type="submit" style="padding: 8px 18px; background: var(--gold); color: var(--navy); border: 0; border-radius: 6px; font-weight: 700; cursor: pointer;">
                🚀 Envoyer au cabinet
            </button>
        </form>
        <?php endif; ?>
    </div>
</div>

<!-- Onglets sections -->
<div class="section-tabs">
    <?php
    $tabs = [
        'ventes' => ['🧾', 'Ventes'],
        'achats' => ['🛒', 'Achats'],
        'banque' => ['🏦', 'Banque'],
        'caisse' => ['💵', 'Caisse'],
        'paie'   => ['👥', 'Paie'],
    ];
    foreach ($tabs as $code => [$icon, $label]):
        $active = $section === $code;
    ?>
        <a href="/portail/saisie?period_id=<?= (int)$periodId ?>&section=<?= $code ?>" class="<?= $active ? 'active' : '' ?>">
            <?= $icon ?> <?= $label ?>
        </a>
    <?php endforeach; ?>
</div>

<!-- Container principal -->
<div class="saisie-container layout-split" id="saisieContainer">

    <!-- COLONNE GAUCHE : PDFs -->
    <div class="panel">
        <div class="panel-header">
            📚 Mes documents <span style="background:rgba(255,255,255,.2);padding:2px 8px;border-radius:10px;font-size:.72rem;"><?= count($documents) ?></span>
        </div>
        <div class="panel-body" id="docsList">
            <?php if (empty($documents)): ?>
                <div style="color: var(--text-light); font-size: .82rem; padding: 20px; text-align: center;">
                    Aucun document uploadé.<br>
                    <a href="/portail/depot?period_id=<?= (int)$periodId ?>" style="color: var(--gold); font-weight: 600;">→ Déposer des documents</a>
                </div>
            <?php else: ?>
                <!-- Toolbar : Tout/Rien + compteur sélection -->
                <div style="display:flex;justify-content:space-between;align-items:center;padding:8px 4px;margin-bottom:8px;border-bottom:1px solid #eee;font-size:.78rem;">
                    <label style="display:flex;align-items:center;gap:6px;cursor:pointer;color:var(--navy);font-weight:500;">
                        <input type="checkbox" id="selectAllDocs" style="width:15px;height:15px;cursor:pointer;">
                        Tout sélectionner
                    </label>
                    <span id="selectionCount" style="color:var(--text-light);font-size:.72rem;">0 sélectionné</span>
                </div>

                <?php foreach ($documents as $doc):
                    $iconMap = ['pdf' => '📕', 'jpg' => '🖼️', 'jpeg' => '🖼️', 'png' => '🖼️'];
                    $icon = $iconMap[strtolower($doc['extension'] ?? '')] ?? '📎';
                ?>
                <div class="doc-item" data-doc-id="<?= (int)$doc['id'] ?>" data-ext="<?= e(strtolower($doc['extension'] ?? '')) ?>">
                    <input type="checkbox" class="doc-checkbox" data-doc-id="<?= (int)$doc['id'] ?>"
                           style="width:16px;height:16px;cursor:pointer;flex-shrink:0;margin-right:4px;"
                           onclick="event.stopPropagation();">
                    <span class="doc-item-icon"><?= $icon ?></span>
                    <div class="doc-item-info">
                        <div class="doc-item-name"><?= e($doc['original_name']) ?></div>
                        <div class="doc-item-meta">
                            <?= e($doc['cat_label'] ?? 'Autre') ?> ·
                            <?php
                            $_sz = (int)($doc['file_size'] ?? 0);
                            if ($_sz < 1024) echo $_sz . ' o';
                            elseif ($_sz < 1024*1024) echo number_format($_sz/1024, 1) . ' Ko';
                            else echo number_format($_sz/(1024*1024), 2) . ' Mo';
                            ?>
                        </div>
                    </div>
                    <span class="doc-status" data-doc-id="<?= (int)$doc['id'] ?>" style="font-size:.9rem;flex-shrink:0;" title=""></span>
                </div>
                <?php endforeach; ?>

                <?php if ($aiEnabled): ?>
                <button type="button" class="btn-extract-all" id="btnExtractSelected" onclick="extractSelectedDocs()" disabled>
                    🤖 Extraire <span id="btnSelectedCount">0</span> document(s) sélectionné(s)
                </button>
                <div style="font-size: .72rem; color: var(--text-light); margin-top: 6px; text-align: center;">
                    Cochez les documents à analyser par l'IA.<br>
                    ~3-8 sec par document · ~0.002€/document
                </div>
                <?php else: ?>
                <div style="font-size: .75rem; color: var(--text-light); margin-top: 10px; padding: 8px; background: #eaf0f0; border-radius: 6px; text-align: center;">
                    🤖 Extraction IA non activée. Contactez votre cabinet.
                </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- COLONNE DROITE : Saisie -->
    <div class="panel">
        <div class="panel-header">
            <div style="display:flex;align-items:center;gap:10px;">
                📊 Saisie <?= ucfirst($section) ?>
                <span style="font-size:.78rem;font-weight:400;opacity:.9;">
                    <?= (int)$totals['count'] ?> ligne<?= $totals['count'] > 1 ? 's' : '' ?>
                </span>
            </div>
            <div class="layout-switcher" title="Changer la largeur" style="display:flex;gap:4px;background:rgba(255,255,255,.15);padding:3px;border-radius:6px;">
                <button type="button" data-layout="layout-split" class="active" onclick="setClientLayout('layout-split')" title="Vue partagée (défaut)" style="background:var(--gold);color:var(--navy) !important;border:0;padding:4px 10px;border-radius:6px;cursor:pointer;font-size:.75rem;font-weight:700;">◨</button>
                <button type="button" data-layout="layout-wide" onclick="setClientLayout('layout-wide')" title="Docs petits / tableau large" style="background:transparent;color:#fff !important;border:0;padding:4px 10px;border-radius:6px;cursor:pointer;font-size:.75rem;">⬜</button>
                <button type="button" data-layout="layout-table" onclick="setClientLayout('layout-table')" title="Tableau plein écran" style="background:transparent;color:#fff !important;border:0;padding:4px 10px;border-radius:6px;cursor:pointer;font-size:.75rem;">🔲</button>
            </div>
        </div>

        <!-- Preview PDF flottant (initialement caché) -->
        <div id="pdfPreviewArea" style="display: none; height: 40vh; min-height: 280px; background: #16282b; border-bottom: 2px solid #ddd; position: relative;">
            <iframe id="pdfFrame" src=""></iframe>
            <button type="button" onclick="closePdfPreview()" style="position: absolute; top: 8px; right: 8px; padding: 4px 10px; background: rgba(0,0,0,.7); color: #fff; border: 0; border-radius:6px; cursor: pointer; font-size: .75rem;">✖️ Fermer aperçu</button>
        </div>

        <div class="panel-body" style="padding: 0; overflow: auto;">
            <table class="entries-table" id="entriesTable">
                <thead>
                    <tr>
                        <th class="col-lineno">#</th>
                        <th class="col-date">Date</th>
                        <th class="col-ref">Référence</th>
                        <th class="col-tiers"><?= $section === 'ventes' ? 'Client' : ($section === 'achats' ? 'Fournisseur' : 'Tiers') ?></th>
                        <th class="col-ice">ICE</th>
                        <th class="col-desc">Libellé</th>
                        <th class="col-amount">HT (MAD)</th>
                        <th class="col-taux">TVA %</th>
                        <th class="col-amount">TVA</th>
                        <th class="col-amount">TTC</th>
                        <?php if ($section === 'banque' || $section === 'caisse'): ?>
                        <th class="col-ref">Paiement</th>
                        <?php endif; ?>
                        <th class="col-actions">Source</th>
                        <th class="col-actions"></th>
                    </tr>
                </thead>
                <tbody id="entriesBody">
                    <!-- Les lignes sont générées dynamiquement en JS via EXISTING_ENTRIES -->
                </tbody>
            </table>

            <!-- Ajouter ligne manuelle -->
            <div style="padding: 10px 16px; border-top: 1px solid #eee;">
                <button type="button" onclick="addEmptyRow()" style="padding: 6px 14px; background: #fff; color: var(--navy); border: 1px dashed var(--navy); border-radius: 6px; font-size: .82rem; cursor: pointer;">
                    + Ajouter une ligne manuellement
                </button>
            </div>
        </div>

        <!-- Totaux -->
        <div class="totals-bar">
            <div><strong>Total HT :</strong> <span id="totalHt"><?= number_format($totals['ht'], 2, ',', ' ') ?></span> MAD</div>
            <div><strong>Total TVA :</strong> <span id="totalTva"><?= number_format($totals['tva'], 2, ',', ' ') ?></span> MAD</div>
            <div><strong>Total TTC :</strong> <span id="totalTtc"><?= number_format($totals['ttc'], 2, ',', ' ') ?></span> MAD</div>
        </div>
    </div>

</div>

<!-- Template d'une ligne (généré en JS) -->
<template id="rowTemplate">
    <tr data-entry-id="0" data-source="manual" data-ai-confidence="">
        <td class="col-lineno">1</td>
        <td><input type="date" name="date_piece"></td>
        <td><input type="text" name="reference" placeholder="F-001"></td>
        <td><input type="text" name="tiers" placeholder="Nom"></td>
        <td><input type="text" name="tiers_ice" placeholder="15 chiffres"></td>
        <td><input type="text" name="description" placeholder="Libellé"></td>
        <td><input type="number" step="0.01" name="montant_ht" class="number" placeholder="0.00"></td>
        <td><select name="taux_tva">
            <option value="0">0%</option>
            <option value="7">7%</option>
            <option value="10">10%</option>
            <option value="14">14%</option>
            <option value="20" selected>20%</option>
        </select></td>
        <td><input type="number" step="0.01" name="montant_tva" class="number" placeholder="0.00"></td>
        <td><input type="number" step="0.01" name="montant_ttc" class="number" placeholder="0.00"></td>
        <?php if ($section === 'banque' || $section === 'caisse'): ?>
        <td><select name="mode_paiement">
            <option value="">-</option>
            <option value="espèces">Espèces</option>
            <option value="chèque">Chèque</option>
            <option value="virement">Virement</option>
            <option value="carte">Carte</option>
            <option value="prélèvement">Prélèvement</option>
        </select></td>
        <?php endif; ?>
        <td class="col-actions"><span class="source-badge source-manual">Manuel</span></td>
        <td class="col-actions"><button type="button" onclick="removeRow(this)" style="background: transparent; border: 0; cursor: pointer; color: #e0564a; font-size: 1rem;" title="Supprimer">🗑️</button></td>
    </tr>
</template>


<script>
const PERIOD_ID = <?= (int)$periodId ?>;
const SECTION = <?= json_encode($section) ?>;
const CSRF_TOKEN = <?= json_encode(Csrf::token()) ?>;
const IS_READONLY = <?= in_array($status, ['submitted', 'validated']) ? 'true' : 'false' ?>;
const SECTION_HAS_PAIEMENT = <?= ($section === 'banque' || $section === 'caisse') ? 'true' : 'false' ?>;
const EXISTING_ENTRIES = <?= json_encode($entries, JSON_HEX_TAG | JSON_HEX_AMP) ?>;

let saveTimer = null;
let isDirty = false;

// ===== GESTION LAYOUT =====
function setClientLayout(mode) {
    const container = document.getElementById('saisieContainer');
    if (!container) return;
    container.classList.remove('layout-split', 'layout-wide', 'layout-table');
    container.classList.add(mode);

    // Activer le bouton et rétablir les styles inline
    document.querySelectorAll('.layout-switcher button').forEach(b => {
        const isActive = b.dataset.layout === mode;
        b.classList.toggle('active', isActive);
        if (isActive) {
            b.style.background = 'var(--gold)';
            b.style.color = 'var(--navy)';
            b.style.fontWeight = '700';
        } else {
            b.style.background = 'transparent';
            b.style.color = '#fff';
            b.style.fontWeight = '400';
        }
    });

    try { localStorage.setItem('saisie_client_layout', mode); } catch(e) {}
}

document.addEventListener('DOMContentLoaded', () => {
    // Restaurer layout précédent
    try {
        const saved = localStorage.getItem('saisie_client_layout');
        if (saved && ['layout-split','layout-wide','layout-table'].includes(saved)) {
            setClientLayout(saved);
        }
    } catch(e) {}
});

document.addEventListener('DOMContentLoaded', () => {
    // Initialiser les lignes existantes
    renderExistingEntries();

    // Attacher clic aux documents
    document.querySelectorAll('.doc-item').forEach(item => {
        item.addEventListener('click', () => {
            const docId = item.dataset.docId;
            const ext = item.dataset.ext;
            showPdfPreview(docId, ext);
            document.querySelectorAll('.doc-item').forEach(i => i.classList.remove('active'));
            item.classList.add('active');
        });
    });

    // Attacher listeners de saisie pour auto-save
    document.getElementById('entriesTable').addEventListener('input', (e) => {
        if (IS_READONLY) return;
        markDirty();
        // Si modification d'une ligne issue de l'IA → marquer "ai_corrected"
        const row = e.target.closest('tr');
        if (row && row.dataset.source === 'ai') {
            row.dataset.source = 'ai_corrected';
            const badge = row.querySelector('.source-badge');
            if (badge) { badge.className = 'source-badge source-ai_corrected'; badge.textContent = 'IA+✎'; }
        }
        // Recalculer TVA/TTC si changement HT ou taux
        if (e.target.name === 'montant_ht' || e.target.name === 'taux_tva') {
            recalcRow(row);
        }
        recalcTotals();
    });

    // Auto-save toutes les 30s
    setInterval(() => {
        if (isDirty && !IS_READONLY) saveAll(true);
    }, 30000);

    // Ctrl+S pour save manuel
    document.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key === 's') {
            e.preventDefault();
            if (!IS_READONLY) saveAll(false);
        }
    });

    if (IS_READONLY) {
        document.querySelectorAll('input, select').forEach(el => el.disabled = true);
    }
});

function renderExistingEntries() {
    const body = document.getElementById('entriesBody');
    body.innerHTML = '';
    EXISTING_ENTRIES.forEach((e, idx) => addRowFromData(e, idx + 1));
    recalcTotals();
}

function addEmptyRow() {
    addRowFromData({}, document.querySelectorAll('#entriesBody tr').length + 1);
    markDirty();
}

function addRowFromData(data, lineNo) {
    const tpl = document.getElementById('rowTemplate').content.cloneNode(true);
    const row = tpl.querySelector('tr');
    row.dataset.entryId = data.id || 0;
    row.dataset.source = data.source || 'manual';
    row.dataset.aiConfidence = data.ai_confidence || '';
    if (data.document_id) row.dataset.documentId = data.document_id;

    row.querySelector('.col-lineno').textContent = lineNo;
    setVal(row, 'date_piece', data.date_piece || '');
    setVal(row, 'reference', data.reference || '');
    setVal(row, 'tiers', data.tiers || '');
    setVal(row, 'tiers_ice', data.tiers_ice || '');
    setVal(row, 'description', data.description || '');
    setVal(row, 'montant_ht', data.montant_ht !== undefined && data.montant_ht !== null ? formatInputNum(data.montant_ht) : '');
    setVal(row, 'taux_tva', data.taux_tva !== undefined && data.taux_tva !== null ? data.taux_tva : 20);
    setVal(row, 'montant_tva', data.montant_tva !== undefined && data.montant_tva !== null ? formatInputNum(data.montant_tva) : '');
    setVal(row, 'montant_ttc', data.montant_ttc !== undefined && data.montant_ttc !== null ? formatInputNum(data.montant_ttc) : '');
    if (SECTION_HAS_PAIEMENT) setVal(row, 'mode_paiement', data.mode_paiement || '');

    // Badge source
    const badge = row.querySelector('.source-badge');
    if (badge) {
        const src = data.source || 'manual';
        badge.className = 'source-badge source-' + src;
        badge.textContent = src === 'ai' ? '🤖 IA' : (src === 'ai_corrected' ? 'IA+✎' : 'Manuel');

        // Si IA, ajouter badge de confiance
        if (src === 'ai' && data.ai_confidence) {
            const conf = Math.round(data.ai_confidence);
            const cls = conf >= 90 ? 'conf-high' : (conf >= 70 ? 'conf-medium' : 'conf-low');
            badge.innerHTML += ' <span class="conf-badge ' + cls + '">' + conf + '%</span>';
        }
    }

    document.getElementById('entriesBody').appendChild(row);
}

function setVal(row, name, value) {
    const el = row.querySelector('[name="' + name + '"]');
    if (el) el.value = value;
}

function removeRow(btn) {
    if (IS_READONLY) return;
    const row = btn.closest('tr');
    const entryId = parseInt(row.dataset.entryId || 0);
    if (entryId > 0) {
        if (!confirm('Supprimer cette ligne ?')) return;
        fetch('/portail/saisie/delete', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'id=' + entryId + '&_token=' + encodeURIComponent(CSRF_TOKEN),
        }).then(r => r.json()).then(d => {
            if (d.success) {
                row.remove();
                recalcTotals();
                renumberRows();
            } else {
                alert('Erreur : ' + (d.error || 'Suppression impossible.'));
            }
        });
    } else {
        row.remove();
        recalcTotals();
        renumberRows();
    }
}

function renumberRows() {
    document.querySelectorAll('#entriesBody tr').forEach((row, idx) => {
        row.querySelector('.col-lineno').textContent = idx + 1;
    });
}

function recalcRow(row) {
    const ht = parseFloat(row.querySelector('[name="montant_ht"]').value) || 0;
    const taux = parseFloat(row.querySelector('[name="taux_tva"]').value) || 0;
    const tva = ht * taux / 100;
    const ttc = ht + tva;
    row.querySelector('[name="montant_tva"]').value = tva.toFixed(2);
    row.querySelector('[name="montant_ttc"]').value = ttc.toFixed(2);
}

function recalcTotals() {
    let ht = 0, tva = 0, ttc = 0;
    document.querySelectorAll('#entriesBody tr').forEach(row => {
        ht  += parseFloat(row.querySelector('[name="montant_ht"]').value) || 0;
        tva += parseFloat(row.querySelector('[name="montant_tva"]').value) || 0;
        ttc += parseFloat(row.querySelector('[name="montant_ttc"]').value) || 0;
    });
    document.getElementById('totalHt').textContent = formatNum(ht);
    document.getElementById('totalTva').textContent = formatNum(tva);
    document.getElementById('totalTtc').textContent = formatNum(ttc);
}

function formatNum(n) {
    // Pour l'affichage texte (totaux en bas) : "1 234,56"
    return (parseFloat(n) || 0).toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
}

function formatInputNum(n) {
    // Pour <input type="number"> : "1234.56" (point décimal, pas d'espaces)
    const num = parseFloat(n);
    if (isNaN(num) || num === 0) return '';
    return num.toFixed(2);
}

function markDirty() {
    isDirty = true;
    const s = document.getElementById('saveStatus');
    s.textContent = '📝 Modifications non sauvegardées';
    s.className = '';
    clearTimeout(saveTimer);
    saveTimer = setTimeout(() => saveAll(true), 5000); // Auto-save 5s après dernière frappe
}

function saveAll(silent) {
    if (IS_READONLY) return;
    const entries = [];
    document.querySelectorAll('#entriesBody tr').forEach((row, idx) => {
        const e = {
            id: parseInt(row.dataset.entryId || 0),
            line_no: idx + 1,
            source: row.dataset.source || 'manual',
            ai_confidence: row.dataset.aiConfidence || null,
            document_id: row.dataset.documentId || null,
        };
        row.querySelectorAll('[name]').forEach(el => { e[el.name] = el.value; });
        entries.push(e);
    });

    const s = document.getElementById('saveStatus');
    s.textContent = '💾 Sauvegarde...';
    s.className = 'saving';

    const body = new URLSearchParams();
    body.append('_token', CSRF_TOKEN);
    body.append('period_id', PERIOD_ID);
    body.append('section', SECTION);
    body.append('entries', JSON.stringify(entries));

    fetch('/portail/saisie/save', {
        method: 'POST',
        credentials: 'same-origin',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: body.toString(),
    }).then(r => r.json()).then(d => {
        if (d.success) {
            isDirty = false;
            s.textContent = '✅ Sauvegardé à ' + (d.saved_at || '');
            s.className = 'saved';
            setTimeout(() => { if (!isDirty) s.textContent = ''; }, 3000);
        } else {
            s.textContent = '❌ ' + (d.error || 'Erreur');
            s.className = 'error';
            if (!silent) alert('Erreur : ' + (d.error || 'Sauvegarde impossible'));
        }
    }).catch(err => {
        s.textContent = '❌ Erreur réseau';
        s.className = 'error';
    });
}

// ---- EXTRACTION IA AVEC SÉLECTION ----

// Gestion des cases à cocher
document.addEventListener('DOMContentLoaded', () => {
    // Checkbox "tout sélectionner"
    const selectAll = document.getElementById('selectAllDocs');
    if (selectAll) {
        selectAll.addEventListener('change', (e) => {
            document.querySelectorAll('.doc-checkbox').forEach(cb => {
                cb.checked = e.target.checked;
            });
            updateSelectionCount();
        });
    }

    // Chaque checkbox individuelle
    document.querySelectorAll('.doc-checkbox').forEach(cb => {
        cb.addEventListener('change', updateSelectionCount);
    });
});

function updateSelectionCount() {
    const checked = document.querySelectorAll('.doc-checkbox:checked');
    const count = checked.length;
    const countEl = document.getElementById('selectionCount');
    const btnCount = document.getElementById('btnSelectedCount');
    const btn = document.getElementById('btnExtractSelected');

    if (countEl) countEl.textContent = count + ' sélectionné' + (count > 1 ? 's' : '');
    if (btnCount) btnCount.textContent = count;
    if (btn) {
        btn.disabled = (count === 0);
        btn.style.opacity = count === 0 ? '0.5' : '1';
        btn.style.cursor = count === 0 ? 'not-allowed' : 'pointer';
    }

    // Synchronisation "tout sélectionner"
    const selectAll = document.getElementById('selectAllDocs');
    const total = document.querySelectorAll('.doc-checkbox').length;
    if (selectAll && total > 0) {
        selectAll.checked = (count === total);
        selectAll.indeterminate = (count > 0 && count < total);
    }
}

function extractSelectedDocs() {
    const checked = document.querySelectorAll('.doc-checkbox:checked');
    if (checked.length === 0) return;

    if (!confirm('🤖 Lancer l\'extraction IA sur ' + checked.length + ' document(s) sélectionné(s) ?\n\n' +
                 'Chaque document sera analysé (~5s/doc).\n' +
                 'Les lignes extraites seront ajoutées au tableau.\n\n' +
                 'Coût estimé : ' + (checked.length * 0.002).toFixed(3) + ' €')) return;

    const docIds = Array.from(checked).map(cb => cb.dataset.docId);
    let completed = 0;
    const total = docIds.length;
    const statusEl = document.getElementById('saveStatus');
    statusEl.textContent = '🤖 Extraction 0/' + total + '...';
    statusEl.className = 'saving';

    // Désactiver le bouton pendant extraction
    const btn = document.getElementById('btnExtractSelected');
    if (btn) { btn.disabled = true; btn.style.cursor = 'wait'; }

    const processNext = (idx) => {
        if (idx >= docIds.length) {
            statusEl.textContent = '✅ Extraction terminée : ' + completed + '/' + total + ' document(s) traité(s).';
            statusEl.className = 'saved';
            // Décocher les docs traités
            document.querySelectorAll('.doc-checkbox:checked').forEach(cb => cb.checked = false);
            updateSelectionCount();
            // Auto-save après extraction
            saveAll(true);
            return;
        }
        const docId = docIds[idx];
        // Marquer en cours
        setDocStatus(docId, '⏳', 'Extraction en cours...');
        extractDoc(docId, false).then(result => {
            if (result && result.success) {
                setDocStatus(docId, '✅', 'Extrait : ' + result.count + ' ligne(s)');
            } else {
                setDocStatus(docId, '❌', result && result.error ? result.error : 'Échec');
            }
        }).finally(() => {
            completed++;
            statusEl.textContent = '🤖 Extraction ' + completed + '/' + total + '...';
            processNext(idx + 1);
        });
    };
    processNext(0);
}

function setDocStatus(docId, emoji, tooltip) {
    const el = document.querySelector('.doc-status[data-doc-id="' + docId + '"]');
    if (el) {
        el.textContent = emoji;
        el.title = tooltip || '';
    }
}

function extractDoc(docId, showAlert) {
    const body = new URLSearchParams();
    body.append('_token', CSRF_TOKEN);
    body.append('document_id', docId);
    body.append('section', SECTION);
    body.append('period_id', PERIOD_ID);

    return fetch('/portail/saisie/extract', {
        method: 'POST',
        credentials: 'same-origin',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: body.toString(),
    }).then(r => r.json()).then(d => {
        if (d.success) {
            // Ajouter les entries au tableau
            d.entries.forEach((entry, idx) => {
                const entryData = Object.assign({}, entry, {
                    source: 'ai',
                    ai_confidence: d.confidence,
                    document_id: docId,
                });
                addRowFromData(entryData, document.querySelectorAll('#entriesBody tr').length + 1);
            });
            recalcTotals();
            markDirty();
            if (showAlert) alert('✅ ' + d.entries.length + ' ligne(s) extraite(s) avec une confiance de ' + d.confidence + '%.');
            return { success: true, count: d.entries.length };
        } else {
            if (showAlert) alert('❌ ' + (d.error || 'Erreur extraction'));
            return { success: false, error: d.error };
        }
    }).catch(err => {
        if (showAlert) alert('❌ Erreur : ' + err.message);
        return { success: false, error: err.message };
    });
}

// ---- PREVIEW PDF ----
function showPdfPreview(docId, ext) {
    const area = document.getElementById('pdfPreviewArea');
    const frame = document.getElementById('pdfFrame');
    frame.src = '/portail/document/view?id=' + docId;
    area.style.display = 'block';
}

function closePdfPreview() {
    document.getElementById('pdfPreviewArea').style.display = 'none';
    document.getElementById('pdfFrame').src = '';
    document.querySelectorAll('.doc-item').forEach(i => i.classList.remove('active'));
}

// Warn avant quitter si modifs non sauvées
window.addEventListener('beforeunload', (e) => {
    if (isDirty && !IS_READONLY) {
        e.preventDefault();
        e.returnValue = 'Vous avez des modifications non sauvegardées.';
    }
});
</script>

<?php // Fin de la vue saisie ?>
