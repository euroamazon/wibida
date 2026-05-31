<!-- Saisies clients : détail pour vérification -->
<style>
    /* === LAYOUT ADAPTATIF === */
    .verif-container {
        display: grid;
        gap: 15px;
        margin-top: 15px;
        transition: grid-template-columns .3s ease;
    }
    /* Modes de layout */
    .verif-container.layout-split { grid-template-columns: 1fr 1fr; }       /* 50/50 (défaut) */
    .verif-container.layout-wide  { grid-template-columns: 1fr 2fr; }       /* PDF petit / tableau large */
    .verif-container.layout-table { grid-template-columns: 1fr; }           /* Tableau plein écran (une seule col) */

    /* En mode table, masquer le panel PDF (il reste visible en DOM mais non affiché) */
    .verif-container.layout-table > .verif-panel:first-child { display: none !important; }

    .verif-panel { background: #fff; border-radius: 10px; box-shadow: 0 2px 6px rgba(0,0,0,.05); display: flex; flex-direction: column; overflow: hidden; min-width: 0; }
    .verif-header { padding: 12px 16px; background: linear-gradient(to right, var(--navy), #155059); color: #fff !important; font-weight: 600; flex-shrink: 0; display: flex; justify-content: space-between; align-items: center; gap: 10px; }
    .verif-header * { color: #fff !important; }
    .verif-body { flex: 1; overflow: auto; max-height: 75vh; }

    /* === BOUTONS DE MODE === */
    .layout-switcher { display: flex; gap: 4px; background: rgba(255,255,255,.15); padding: 3px; border-radius: 6px; }
    .layout-switcher button { background: transparent; color: #fff !important; border: 0; padding: 4px 10px; border-radius:6px; cursor: pointer; font-size: .75rem; transition: background .15s; }
    .layout-switcher button:hover { background: rgba(255,255,255,.15); }
    .layout-switcher button.active { background: var(--gold); color: var(--navy) !important; font-weight: 700; }

    /* === TABLEAU === */
    .entries-table { width: 100%; border-collapse: collapse; font-size: .82rem; table-layout: auto; }
    .entries-table thead th {
        background: #eaf0f0; padding: 10px 8px; text-align: left; font-weight: 600;
        color: var(--navy); border-bottom: 2px solid #ddd; white-space: nowrap;
        position: sticky; top: 0; z-index: 2;
        font-size: .72rem; text-transform: uppercase; letter-spacing: .3px;
    }
    .entries-table tbody td { padding: 6px 6px; border-bottom: 1px solid #eee; vertical-align: middle; }
    .entries-table tbody tr:hover { background: #f4f7f7; }
    .entries-table tbody tr.validated { background: #e6f6ef; }
    .entries-table tbody tr.rejected { background: #fdf3dd; opacity: .7; }

    /* Champs éditables : bordure subtile permanente pour bien voir qu'ils sont modifiables */
    .entries-table input,
    .entries-table select {
        width: 100%;
        border: 1px solid #dde6e6;
        padding: 6px 8px;
        font-size: .85rem;
        border-radius:6px;
        background: #fff;
        box-sizing: border-box;
    }
    .entries-table input:hover,
    .entries-table select:hover {
        border-color: #bbb;
    }
    .entries-table input:focus,
    .entries-table select:focus {
        border-color: var(--gold);
        box-shadow: 0 0 0 2px rgba(212,175,55,.2);
        outline: none;
    }
    .entries-table input.number {
        text-align: right;
        font-family: monospace;
        font-weight: 500;
    }
    .entries-table input[readonly],
    .entries-table select[disabled] {
        color: #555;
        cursor: default;
        background: #f4f7f7;
        border-color: #eee;
    }

    /* Largeurs colonnes (mode split par défaut) */
    .entries-table .col-num { width: 40px; text-align: center; color: var(--text-light); font-size: .75rem; }
    .entries-table .col-date { min-width: 130px; width: 135px; }
    .entries-table .col-ref { min-width: 110px; width: 120px; }
    .entries-table .col-tiers { min-width: 140px; }
    .entries-table .col-ice { min-width: 130px; width: 140px; }
    .entries-table .col-desc { min-width: 180px; }
    .entries-table .col-amount { min-width: 100px; width: 110px; }
    .entries-table .col-taux { width: 80px; }
    .entries-table .col-source { width: 85px; text-align: center; }
    .entries-table .col-actions { width: 40px; text-align: center; }

    /* En mode "table plein écran", on élargit encore les colonnes texte */
    .verif-container.layout-table .entries-table .col-tiers { min-width: 220px; }
    .verif-container.layout-table .entries-table .col-desc { min-width: 300px; }

    .source-badge { display: inline-block; padding: 2px 6px; border-radius:10px; font-size: .68rem; font-weight: 500; white-space: nowrap; }
    .source-ai { background: #ece1f9; color: #7a5bd6; }
    .source-manual { background: #eaf0f0; color: #666; }
    .source-ai_corrected { background: #e6f6ef; color: #1f9d6b; }

    .pdf-frame { width: 100%; height: 100%; min-height: 500px; border: 0; background: #16282b; }

    .totals-bar { background: #f4f7f7; border-top: 2px solid #ddd; padding: 12px 18px; display: flex; justify-content: space-between; font-size: .92rem; gap: 10px; flex-wrap: wrap; font-weight: 500; }
    .totals-bar strong { color: var(--navy); }

    .status-pill { padding: 4px 12px; border-radius:14px; font-size: .75rem; font-weight: 600; }

    .action-bar { background: #fff; padding: 14px 18px; border-radius: 10px; margin-bottom: 15px; display: flex; justify-content: space-between; align-items: center; gap: 15px; flex-wrap: wrap; box-shadow: 0 2px 6px rgba(0,0,0,.05); }
    .btn-v { padding: 10px 18px; border: 0; border-radius: 6px; font-weight: 600; cursor: pointer; font-size: .88rem; text-decoration: none; display: inline-block; }
    .btn-validate { background: #1f9d6b; color: #fff; }
    .btn-reject { background: #e0564a; color: #fff; }
    .btn-merge { background: var(--gold); color: var(--navy); }
    .btn-back { background: #eaf0f0; color: var(--navy); border: 1px solid #ddd; }

    /* Badge modification */
    .row-modified td:first-child::before { content: "✎"; color: var(--gold); font-weight: bold; margin-right: 4px; }

    #rejectModal { display: none; position: fixed; top:0; left:0; right:0; bottom:0; background: rgba(0,0,0,.6); z-index: 9999; align-items: center; justify-content: center; }

    @media (max-width: 1024px) {
        .verif-container.layout-split, .verif-container.layout-wide { grid-template-columns: 1fr; }
        .verif-body { max-height: 400px; }
    }
</style>

<!-- Breadcrumb -->
<div class="bc">
    <a href="/dashboard">🏠</a><span class="sep">/</span>
    <a href="/saisies-clients">📥 Saisies clients</a><span class="sep">/</span>
    <span class="cur"><?= e($period['client_name']) ?> — <?= e($period['label']) ?> — <?= ucfirst($section) ?></span>
</div>

<!-- Flash -->
<?php $_flash = getFlash(); ?>
<?php if ($_flash && $_flash['type'] === 'success'): ?>
<div style="background:#e6f6ef;border-left:4px solid var(--success);border-radius:6px;padding:12px 16px;margin-bottom:20px;font-size:.9rem;color:#15663f;"><?= e($_flash['message']) ?></div>
<?php elseif ($_flash && $_flash['type'] === 'error'): ?>
<div style="background:#fce9e7;border-left:4px solid var(--danger);border-radius:6px;padding:12px 16px;margin-bottom:20px;font-size:.9rem;color:#e0564a;"><?= e($_flash['message']) ?></div>
<?php endif; ?>

<!-- En-tête + actions -->
<?php
$statusColor = match($globalStatus) {
    'submitted' => '#c98a1e', 'validated' => '#1f9d6b', 'rejected' => '#e0564a', default => '#666',
};
$statusBg = match($globalStatus) {
    'submitted' => '#fdf3dd', 'validated' => '#e6f6ef', 'rejected' => '#fce9e7', default => '#eaf0f0',
};
$statusLabel = match($globalStatus) {
    'submitted' => '🟠 En attente de validation',
    'validated' => '✅ Validée',
    'rejected'  => '❌ Refusée',
    'mixed'     => '🟡 Statuts mixtes',
    default     => ucfirst($globalStatus),
};
$sectionIcon = match($section) {
    'ventes' => '🧾', 'achats' => '🛒', 'banque' => '🏦',
    'caisse' => '💵', 'paie' => '👥', default => '📄',
};
?>
<div class="action-bar">
    <div>
        <h1 style="margin:0 0 5px 0;font-size:1.25rem;">
            <?= $sectionIcon ?> Vérification — <?= ucfirst($section) ?>
        </h1>
        <div style="color:var(--text-light);font-size:.85rem;display:flex;gap:15px;flex-wrap:wrap;align-items:center;">
            <span>👤 <strong><?= e($period['client_name']) ?></strong></span>
            <span>📁 <?= e($period['dossier_ref']) ?> — <?= e($period['dossier_label']) ?></span>
            <span>📅 <?= e($period['label']) ?></span>
            <span class="status-pill" style="background:<?= $statusBg ?>;color:<?= $statusColor ?>;"><?= $statusLabel ?></span>
        </div>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a href="/saisies-clients" class="btn-v btn-back">↩️ Retour</a>
        <?php if ($globalStatus === 'submitted'): ?>
        <form method="POST" action="/saisies-clients/validate" style="margin:0;display:inline;" onsubmit="return confirm('✅ Valider toute la saisie ?\n\nAprès validation, le client ne pourra plus modifier.\nVous pourrez ensuite fusionner dans Production.');">
            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
            <input type="hidden" name="period_id" value="<?= (int)$periodId ?>">
            <input type="hidden" name="section" value="<?= e($section) ?>">
            <input type="hidden" name="dossier_id" value="<?= (int)$dossierId ?>">
            <button type="submit" class="btn-v btn-validate">✅ Tout valider</button>
        </form>
        <button type="button" onclick="openRejectModal()" class="btn-v btn-reject">❌ Refuser</button>
        <?php endif; ?>
        <?php if ($globalStatus === 'validated'): ?>
        <form method="POST" action="/saisies-clients/merge" style="margin:0;display:inline;"
              onsubmit="return confirm('🔀 Fusionner ces lignes dans la saisie cabinet (Production) ?\n\nLes lignes seront copiées dans production_entries.');">
            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
            <input type="hidden" name="period_id" value="<?= (int)$periodId ?>">
            <input type="hidden" name="section" value="<?= e($section) ?>">
            <input type="hidden" name="dossier_id" value="<?= (int)$dossierId ?>">
            <button type="submit" class="btn-v btn-merge">🔀 Fusionner dans Production</button>
        </form>
        <?php endif; ?>
    </div>
</div>

<!-- Container principal -->
<div class="verif-container layout-split" id="verifContainer">

    <!-- COLONNE GAUCHE : PDF source -->
    <div class="verif-panel">
        <div class="verif-header">
            📕 Document source
            <span style="font-size:.72rem;font-weight:400;"><?= count($documents) ?> PDF</span>
        </div>
        <div class="verif-body" style="padding: 0;">
            <?php if (empty($documents)): ?>
                <div style="padding:30px;text-align:center;color:var(--text-light);">
                    Aucun PDF source lié à cette saisie.
                </div>
            <?php else: ?>
                <!-- Sélecteur de PDF si plusieurs -->
                <?php if (count($documents) > 1): ?>
                <div style="padding:8px 12px;background:#eaf0f0;border-bottom:1px solid #ddd;display:flex;gap:8px;flex-wrap:wrap;">
                    <?php foreach ($documents as $i => $d): ?>
                        <button type="button" onclick="showDoc(<?= (int)$d['id'] ?>)" class="pdf-tab<?= $i === 0 ? ' active' : '' ?>"
                                style="padding:4px 10px;background:<?= $i === 0 ? 'var(--navy)' : '#fff' ?>;color:<?= $i === 0 ? '#fff' : 'var(--navy)' ?>;border:1px solid #ddd;border-radius:6px;cursor:pointer;font-size:.75rem;">
                            📕 <?= e(mb_substr($d['original_name'], 0, 20)) ?><?= mb_strlen($d['original_name']) > 20 ? '...' : '' ?>
                        </button>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <!-- Iframe de preview (PortailController::documentView fonctionne aussi côté cabinet via GED) -->
                <iframe id="pdfFrame" class="pdf-frame" src="/ged/preview?id=<?= (int)$documents[0]['id'] ?>"></iframe>
            <?php endif; ?>
        </div>
    </div>

    <!-- COLONNE DROITE : Tableau saisies -->
    <div class="verif-panel">
        <div class="verif-header">
            <div style="display:flex;align-items:center;gap:10px;">
                📊 Lignes à vérifier
                <span id="saveStatus" style="font-size:.75rem;font-weight:400;opacity:.9;"></span>
            </div>
            <div class="layout-switcher" title="Changer la largeur">
                <button type="button" data-layout="layout-split" class="active" onclick="setLayout('layout-split')" title="Vue partagée 50/50">◨</button>
                <button type="button" data-layout="layout-wide" onclick="setLayout('layout-wide')" title="Tableau large (PDF petit)">⬜</button>
                <button type="button" data-layout="layout-table" onclick="setLayout('layout-table')" title="Tableau plein écran">🔲</button>
            </div>
        </div>
        <div class="verif-body" style="padding: 0;">
            <table class="entries-table">
                <thead>
                    <tr>
                        <th class="col-num">#</th>
                        <th class="col-date">Date</th>
                        <th class="col-ref">Réf</th>
                        <th class="col-tiers"><?= $section === 'ventes' ? 'Client' : ($section === 'achats' ? 'Fournisseur' : 'Tiers') ?></th>
                        <th class="col-ice">ICE</th>
                        <th class="col-desc">Libellé</th>
                        <th class="col-amount">HT</th>
                        <th class="col-taux">TVA%</th>
                        <th class="col-amount">TVA</th>
                        <th class="col-amount">TTC</th>
                        <?php if ($section === 'banque' || $section === 'caisse'): ?>
                        <th class="col-taux">Pmt</th>
                        <?php endif; ?>
                        <th class="col-source">Source</th>
                        <?php if ($globalStatus === 'submitted'): ?>
                        <th class="col-actions"></th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($entries as $e):
                        $rowClass = '';
                        if ($e['status'] === 'validated') $rowClass = 'validated';
                        if ($e['status'] === 'rejected') $rowClass = 'rejected';
                        $readonly = $e['status'] === 'validated';
                    ?>
                    <tr class="<?= $rowClass ?>" data-entry-id="<?= (int)$e['id'] ?>">
                        <td class="col-num"><?= (int)$e['line_no'] ?></td>
                        <td class="col-date"><input type="date" name="date_piece" value="<?= e($e['date_piece'] ?? '') ?>" <?= $readonly ? 'readonly' : '' ?>></td>
                        <td class="col-ref"><input type="text" name="reference" value="<?= e($e['reference'] ?? '') ?>" <?= $readonly ? 'readonly' : '' ?>></td>
                        <td class="col-tiers"><input type="text" name="tiers" value="<?= e($e['tiers'] ?? '') ?>" <?= $readonly ? 'readonly' : '' ?>></td>
                        <td class="col-ice"><input type="text" name="tiers_ice" value="<?= e($e['tiers_ice'] ?? '') ?>" <?= $readonly ? 'readonly' : '' ?>></td>
                        <td class="col-desc"><input type="text" name="description" value="<?= e($e['description'] ?? '') ?>" <?= $readonly ? 'readonly' : '' ?>></td>
                        <td class="col-amount"><input type="number" step="0.01" name="montant_ht" value="<?= number_format((float)$e['montant_ht'], 2, '.', '') ?>" class="number" <?= $readonly ? 'readonly' : '' ?>></td>
                        <td class="col-taux">
                            <select name="taux_tva" <?= $readonly ? 'disabled' : '' ?>>
                                <?php foreach ([0, 7, 10, 14, 20] as $rate): ?>
                                <option value="<?= $rate ?>" <?= (float)$e['taux_tva'] == $rate ? 'selected' : '' ?>><?= $rate ?>%</option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td class="col-amount"><input type="number" step="0.01" name="montant_tva" value="<?= number_format((float)$e['montant_tva'], 2, '.', '') ?>" class="number" <?= $readonly ? 'readonly' : '' ?>></td>
                        <td class="col-amount"><input type="number" step="0.01" name="montant_ttc" value="<?= number_format((float)$e['montant_ttc'], 2, '.', '') ?>" class="number" <?= $readonly ? 'readonly' : '' ?>></td>
                        <?php if ($section === 'banque' || $section === 'caisse'): ?>
                        <td class="col-taux">
                            <select name="mode_paiement" <?= $readonly ? 'disabled' : '' ?>>
                                <option value="">-</option>
                                <?php foreach (['espèces','chèque','virement','carte','prélèvement'] as $m): ?>
                                <option value="<?= $m ?>" <?= ($e['mode_paiement'] ?? '') === $m ? 'selected' : '' ?>><?= ucfirst($m) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <?php endif; ?>
                        <td class="col-source">
                            <?php
                            $src = $e['source'] ?? 'manual';
                            $srcLabel = match($src) {
                                'ai' => '🤖 IA',
                                'ai_corrected' => '🤖✎',
                                default => 'Manuel'
                            };
                            ?>
                            <span class="source-badge source-<?= e($src) ?>">
                                <?= $srcLabel ?>
                                <?php if ($src === 'ai' && $e['ai_confidence']): ?>
                                    <?= (int)$e['ai_confidence'] ?>%
                                <?php endif; ?>
                            </span>
                        </td>
                        <?php if ($globalStatus === 'submitted'): ?>
                        <td class="col-actions">
                            <button type="button" onclick="deleteLine(<?= (int)$e['id'] ?>)" title="Supprimer" style="background:transparent;border:0;cursor:pointer;color:#e0564a;font-size:.95rem;">🗑️</button>
                        </td>
                        <?php endif; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <!-- Totaux -->
        <div class="totals-bar">
            <div><strong>Total HT :</strong> <?= number_format((float)$totals['ht'], 2, ',', ' ') ?> MAD</div>
            <div><strong>Total TVA :</strong> <?= number_format((float)$totals['tva'], 2, ',', ' ') ?></div>
            <div><strong>Total TTC :</strong> <?= number_format((float)$totals['ttc'], 2, ',', ' ') ?> MAD</div>
        </div>
    </div>
</div>

<!-- Production cabinet existante (info) -->
<?php if (!empty($productionEntries)): ?>
<div style="background:#fdf3dd;border-left:4px solid #c98a1e;border-radius:10px;padding:14px 18px;margin-top:15px;">
    <strong>⚠️ Production cabinet existante pour cette période/section :</strong>
    <?= count($productionEntries) ?> ligne<?= count($productionEntries) > 1 ? 's' : '' ?> déjà saisie<?= count($productionEntries) > 1 ? 's' : '' ?> par le cabinet.
    En fusionnant la saisie client, elle s'ajoutera aux lignes existantes.
</div>
<?php endif; ?>

<!-- Modal Refus -->
<div id="rejectModal">
    <div style="background:#fff;border-radius:14px;max-width:500px;width:90%;box-shadow:0 10px 30px rgba(0,0,0,.3);">
        <div style="background:#e0564a;color:#fff;padding:16px 20px;border-radius:14px 12px 0 0;">
            <h3 style="margin:0;color:#fff !important;">❌ Refuser la saisie</h3>
        </div>
        <form method="POST" action="/saisies-clients/reject">
            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
            <input type="hidden" name="period_id" value="<?= (int)$periodId ?>">
            <input type="hidden" name="section" value="<?= e($section) ?>">
            <input type="hidden" name="dossier_id" value="<?= (int)$dossierId ?>">
            <div style="padding:20px;">
                <p style="margin:0 0 12px 0;color:var(--text-light);font-size:.88rem;">
                    Le client recevra une notification avec votre motif de refus et pourra corriger sa saisie.
                </p>
                <label style="display:block;font-weight:600;color:var(--navy);margin-bottom:6px;">Motif du refus <span style="color:#e0564a;">*</span></label>
                <textarea name="reason" required rows="4" placeholder="Ex: Montants TTC incorrects sur lignes 2 et 5, merci de vérifier les originaux..." style="width:100%;padding:10px;border:1px solid #ddd;border-radius:6px;font-size:.88rem;resize:vertical;"></textarea>
            </div>
            <div style="padding:14px 20px;background:#f4f7f7;border-top:1px solid #eee;display:flex;justify-content:flex-end;gap:10px;">
                <button type="button" onclick="closeRejectModal()" style="padding:8px 16px;background:#fff;color:#666;border:1px solid #ddd;border-radius:6px;cursor:pointer;">Annuler</button>
                <button type="submit" class="btn-v btn-reject">❌ Refuser avec motif</button>
            </div>
        </form>
    </div>
</div>

<script>
const CSRF_TOKEN = <?= json_encode(Csrf::token()) ?>;
const CAN_EDIT = <?= $globalStatus === 'submitted' ? 'true' : 'false' ?>;

// ===== GESTION LAYOUT =====
function setLayout(mode) {
    const container = document.getElementById('verifContainer');
    if (!container) return;
    container.classList.remove('layout-split', 'layout-wide', 'layout-table');
    container.classList.add(mode);

    // Activer le bouton correspondant
    document.querySelectorAll('.layout-switcher button').forEach(b => {
        b.classList.toggle('active', b.dataset.layout === mode);
    });

    // Persister le choix
    try { localStorage.setItem('saisie_cabinet_layout', mode); } catch(e) {}
}

// Restaurer le layout au chargement
document.addEventListener('DOMContentLoaded', () => {
    try {
        const saved = localStorage.getItem('saisie_cabinet_layout');
        if (saved && ['layout-split','layout-wide','layout-table'].includes(saved)) {
            setLayout(saved);
        }
    } catch(e) {}
});

// Gestion PDF
function showDoc(docId) {
    const frame = document.getElementById('pdfFrame');
    if (frame) frame.src = '/ged/preview?id=' + docId;
    document.querySelectorAll('.pdf-tab').forEach(b => {
        b.style.background = '#fff';
        b.style.color = 'var(--navy)';
    });
    event.target.style.background = 'var(--navy)';
    event.target.style.color = '#fff';
}

// Modal refus
function openRejectModal() { document.getElementById('rejectModal').style.display = 'flex'; }
function closeRejectModal() { document.getElementById('rejectModal').style.display = 'none'; }

// Auto-save des modifications inline
let saveTimers = {};
document.addEventListener('DOMContentLoaded', () => {
    if (!CAN_EDIT) return;

    document.querySelectorAll('.entries-table tbody tr').forEach(row => {
        row.addEventListener('input', (e) => {
            const entryId = row.dataset.entryId;
            if (!entryId) return;

            // Marque visuellement la ligne comme modifiée
            row.classList.add('row-modified');

            // Recalculer si modification HT ou TVA%
            if (e.target.name === 'montant_ht' || e.target.name === 'taux_tva') {
                const ht = parseFloat(row.querySelector('[name="montant_ht"]').value) || 0;
                const taux = parseFloat(row.querySelector('[name="taux_tva"]').value) || 0;
                const tva = ht * taux / 100;
                const ttc = ht + tva;
                row.querySelector('[name="montant_tva"]').value = tva.toFixed(2);
                row.querySelector('[name="montant_ttc"]').value = ttc.toFixed(2);
                recalcTotals();
            }

            // Debounce save
            clearTimeout(saveTimers[entryId]);
            saveTimers[entryId] = setTimeout(() => saveLine(row), 1500);
        });
    });
});

function recalcTotals() {
    let ht = 0, tva = 0, ttc = 0;
    document.querySelectorAll('.entries-table tbody tr').forEach(row => {
        if (row.classList.contains('rejected')) return;
        ht  += parseFloat(row.querySelector('[name="montant_ht"]')?.value) || 0;
        tva += parseFloat(row.querySelector('[name="montant_tva"]')?.value) || 0;
        ttc += parseFloat(row.querySelector('[name="montant_ttc"]')?.value) || 0;
    });
    const fmt = n => n.toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
    const totHtEl  = document.querySelector('.totals-bar div:nth-child(1)');
    const totTvaEl = document.querySelector('.totals-bar div:nth-child(2)');
    const totTtcEl = document.querySelector('.totals-bar div:nth-child(3)');
    if (totHtEl)  totHtEl.innerHTML  = '<strong>Total HT :</strong> '  + fmt(ht)  + ' MAD';
    if (totTvaEl) totTvaEl.innerHTML = '<strong>Total TVA :</strong> ' + fmt(tva);
    if (totTtcEl) totTtcEl.innerHTML = '<strong>Total TTC :</strong> ' + fmt(ttc) + ' MAD';
}

function saveLine(row) {
    const entryId = row.dataset.entryId;
    const body = new URLSearchParams();
    body.append('_token', CSRF_TOKEN);
    body.append('id', entryId);
    row.querySelectorAll('[name]').forEach(el => {
        body.append(el.name, el.value);
    });

    const s = document.getElementById('saveStatus');
    s.textContent = '💾 Sauvegarde...';

    fetch('/saisies-clients/update-line', {
        method: 'POST',
        credentials: 'same-origin',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: body.toString(),
    }).then(r => r.json()).then(d => {
        if (d.success) {
            s.textContent = '✅ Modifié';
            setTimeout(() => s.textContent = '', 2000);
        } else {
            s.textContent = '❌ ' + (d.error || 'Erreur');
        }
    });
}

function deleteLine(id) {
    if (!confirm('Supprimer cette ligne ?')) return;
    const body = new URLSearchParams();
    body.append('_token', CSRF_TOKEN);
    body.append('id', id);

    fetch('/saisies-clients/delete-line', {
        method: 'POST',
        credentials: 'same-origin',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: body.toString(),
    }).then(r => r.json()).then(d => {
        if (d.success) {
            location.reload();
        } else {
            alert('Erreur : ' + (d.error || 'Suppression impossible'));
        }
    });
}
</script>
