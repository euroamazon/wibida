<?php
// Formater label période
$voletIcons = ['tva' => '💰', 'bilan' => '📊', 'social' => '👥', 'autre' => '📁'];
$icon = $voletIcons[$session['volet']] ?? '📁';
if ($session['frequency'] === 'monthly' && $session['month']) {
    $moisNoms = ['','Janvier','Février','Mars','Avril','Mai','Juin','Juillet','Août','Septembre','Octobre','Novembre','Décembre'];
    $periodLabel = ($moisNoms[(int)$session['month']] ?? '') . ' ' . $session['year'];
} elseif ($session['frequency'] === 'quarterly' && $session['quarter']) {
    $periodLabel = 'T' . (int)$session['quarter'] . ' ' . $session['year'];
} else {
    $periodLabel = $session['year'];
}

$statusBadges = [
    'not_started' => ['label'=>'À démarrer',   'color'=>'#9aa9ab'],
    'in_progress' => ['label'=>'En saisie',    'color'=>'#2d7fb8'],
    'paused'      => ['label'=>'En pause',     'color'=>'#e0a82e'],
    'review'      => ['label'=>'En revue',     'color'=>'#8e4fb8'],
    'validated'   => ['label'=>'Validée',      'color'=>'#1f9d6b'],
    'closed'      => ['label'=>'Clôturée',     'color'=>'#7e9094'],
];
$sb = $statusBadges[$session['status']] ?? $statusBadges['not_started'];
?>

<div style="padding:20px;max-width:1600px;margin:0 auto;">

    <a href="/production" style="color:var(--text-light);text-decoration:none;font-size:.85rem;">← Retour au kanban</a>

    <!-- Flash -->
    <?php $_flash = getFlash(); ?>
    <?php if ($_flash && $_flash['type'] === 'success'): ?>
    <div style="background:#e6f6ef;border-left:4px solid var(--success);border-radius:6px;padding:12px 16px;margin:15px 0;font-size:.9rem;color:#15663f;"><?= e($_flash['message']) ?></div>
    <?php elseif ($_flash && $_flash['type'] === 'error'): ?>
    <div style="background:#fce9e7;border-left:4px solid var(--danger);border-radius:6px;padding:12px 16px;margin:15px 0;font-size:.9rem;color:#e0564a;"><?= e($_flash['message']) ?></div>
    <?php endif; ?>

    <!-- Header session -->
    <div style="background:#fff;border-radius:10px;padding:18px 25px;margin:15px 0 20px 0;box-shadow:0 2px 6px rgba(0,0,0,.06);">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:15px;">
            <div>
                <h1 style="font-size:1.4rem;color:var(--navy);margin:0 0 6px 0;">
                    <?= $icon ?> <?= e(ucfirst($session['volet'])) ?> <?= e($periodLabel) ?> — <?= e($session['client_name']) ?>
                </h1>
                <div style="display:flex;align-items:center;gap:10px;font-size:.82rem;color:var(--text-light);flex-wrap:wrap;">
                    <span style="background:<?= $sb['color'] ?>15;color:<?= $sb['color'] ?>;padding:3px 10px;border-radius:14px;font-weight:600;font-size:.75rem;">
                        ● <?= $sb['label'] ?>
                    </span>
                    <span>📁 <?= e($session['dossier_ref']) ?></span>
                    <?php if ($session['assigned_first']): ?>
                    <span>👤 <?= e($session['assigned_first'] . ' ' . $session['assigned_last']) ?></span>
                    <?php endif; ?>
                    <?php if ($session['client_ice']): ?>
                    <span>🆔 ICE <?= e($session['client_ice']) ?></span>
                    <?php endif; ?>
                    <span style="margin-left:auto;">
                        📊 Progression : <strong id="progress-badge"><?= (int)$session['progress'] ?>%</strong>
                    </span>
                </div>
            </div>

            <!-- Actions statut -->
            <?php if (!$isReadOnly): ?>
            <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                <!-- Menu exports -->
                <details style="position:relative;">
                    <summary style="padding:7px 12px;background:#fff;color:var(--navy);border:1px solid #ddd;border-radius:6px;cursor:pointer;font-size:.78rem;font-weight:500;list-style:none;">
                        📥 Exporter ▼
                    </summary>
                    <div style="position:absolute;top:calc(100% + 4px);right:0;background:#fff;border:1px solid #dde6e6;border-radius:10px;box-shadow:0 4px 12px rgba(0,0,0,.1);min-width:220px;z-index:10;padding:6px;">
                        <a href="/production/export/xlsx?session_id=<?= (int)$session['id'] ?>" style="display:block;padding:10px 14px;color:var(--navy);text-decoration:none;font-size:.85rem;border-radius:6px;" onmouseover="this.style.background='#eaf0f0'" onmouseout="this.style.background='transparent'">
                            📊 <strong>Excel (XLSX)</strong><br>
                            <small style="color:var(--text-light);">Multi-onglets : Ventes, Achats, Résumé</small>
                        </a>
                        <a href="/production/export/csv?session_id=<?= (int)$session['id'] ?>&section=ventes" style="display:block;padding:10px 14px;color:var(--navy);text-decoration:none;font-size:.85rem;border-radius:6px;" onmouseover="this.style.background='#eaf0f0'" onmouseout="this.style.background='transparent'">
                            📄 <strong>CSV Ventes</strong>
                            <small style="color:var(--text-light);display:block;">Pour import Sage/Ciel</small>
                        </a>
                        <a href="/production/export/csv?session_id=<?= (int)$session['id'] ?>&section=achats" style="display:block;padding:10px 14px;color:var(--navy);text-decoration:none;font-size:.85rem;border-radius:6px;" onmouseover="this.style.background='#eaf0f0'" onmouseout="this.style.background='transparent'">
                            📄 <strong>CSV Achats</strong>
                            <small style="color:var(--text-light);display:block;">Pour import Sage/Ciel</small>
                        </a>
                        <a href="/production/export/pdf?session_id=<?= (int)$session['id'] ?>" target="_blank" style="display:block;padding:10px 14px;color:var(--navy);text-decoration:none;font-size:.85rem;border-radius:6px;" onmouseover="this.style.background='#eaf0f0'" onmouseout="this.style.background='transparent'">
                            📋 <strong>PDF récapitulatif</strong>
                            <small style="color:var(--text-light);display:block;">Imprimable pour archivage</small>
                        </a>
                    </div>
                </details>

                <?php if ($session['status'] === 'in_progress'): ?>
                <form method="POST" action="/production/status" style="margin:0;">
                    <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                    <input type="hidden" name="session_id" value="<?= (int)$session['id'] ?>">
                    <input type="hidden" name="status" value="paused">
                    <button type="submit" style="padding:7px 12px;background:#fff;color:#e0a82e;border:1px solid #e0a82e;border-radius:6px;cursor:pointer;font-size:.78rem;font-weight:500;">⏸ Pause</button>
                </form>
                <?php endif; ?>

                <form method="POST" action="/production/status" style="margin:0;" data-confirm="Passer en revue ?">
                    <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                    <input type="hidden" name="session_id" value="<?= (int)$session['id'] ?>">
                    <input type="hidden" name="status" value="review">
                    <button type="submit" style="padding:7px 12px;background:#fff;color:#8e4fb8;border:1px solid #8e4fb8;border-radius:6px;cursor:pointer;font-size:.78rem;font-weight:500;">👁 En revue</button>
                </form>

                <form method="POST" action="/production/status" style="margin:0;" data-confirm="Valider cette session ? Elle sera verrouillée.">
                    <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                    <input type="hidden" name="session_id" value="<?= (int)$session['id'] ?>">
                    <input type="hidden" name="status" value="validated">
                    <button type="submit" style="padding:7px 12px;background:#1f9d6b;color:#fff;border:0;border-radius:6px;cursor:pointer;font-size:.78rem;font-weight:600;">✅ Valider</button>
                </form>
            </div>
            <?php else: ?>
            <div style="display:flex;gap:8px;align-items:center;">
                <!-- Exports aussi disponibles en lecture seule -->
                <details style="position:relative;">
                    <summary style="padding:7px 12px;background:var(--navy);color:#fff;border:0;border-radius:6px;cursor:pointer;font-size:.78rem;font-weight:500;list-style:none;">
                        📥 Exporter ▼
                    </summary>
                    <div style="position:absolute;top:calc(100% + 4px);right:0;background:#fff;border:1px solid #dde6e6;border-radius:10px;box-shadow:0 4px 12px rgba(0,0,0,.1);min-width:220px;z-index:10;padding:6px;">
                        <a href="/production/export/xlsx?session_id=<?= (int)$session['id'] ?>" style="display:block;padding:10px 14px;color:var(--navy);text-decoration:none;font-size:.85rem;">📊 Excel (XLSX)</a>
                        <a href="/production/export/csv?session_id=<?= (int)$session['id'] ?>&section=ventes" style="display:block;padding:10px 14px;color:var(--navy);text-decoration:none;font-size:.85rem;">📄 CSV Ventes</a>
                        <a href="/production/export/csv?session_id=<?= (int)$session['id'] ?>&section=achats" style="display:block;padding:10px 14px;color:var(--navy);text-decoration:none;font-size:.85rem;">📄 CSV Achats</a>
                        <a href="/production/export/pdf?session_id=<?= (int)$session['id'] ?>" target="_blank" style="display:block;padding:10px 14px;color:var(--navy);text-decoration:none;font-size:.85rem;">📋 PDF récapitulatif</a>
                    </div>
                </details>
                <div style="background:#eaf0f0;color:#666;padding:8px 14px;border-radius:6px;font-size:.8rem;">
                    🔒 Session verrouillée (lecture seule)
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Documents disponibles -->
    <?php if (!empty($docRequests)): ?>
    <details style="margin-bottom:15px;">
        <summary style="cursor:pointer;padding:10px 15px;background:#fff;border-radius:10px;box-shadow:0 2px 6px rgba(0,0,0,.06);font-size:.85rem;color:var(--navy);font-weight:500;">
            📎 Documents de référence (<?= count($docRequests) ?> attendus · <?= count(array_filter($docRequests, fn($d) => in_array($d['req_status'], ['received','validated']))) ?> reçus)
        </summary>
        <div style="background:#fff;border-radius:10px;padding:12px 15px;margin-top:5px;box-shadow:0 2px 6px rgba(0,0,0,.06);">
            <div style="display:flex;flex-wrap:wrap;gap:8px;">
                <?php foreach ($docRequests as $dr):
                    $isReceived = in_array($dr['req_status'], ['received','validated']);
                ?>
                <span style="background:<?= $isReceived ? '#e6f6ef' : '#fdf3dd' ?>;color:<?= $isReceived ? '#15663f' : '#c98a1e' ?>;padding:4px 10px;border-radius:14px;font-size:.72rem;">
                    <?= $isReceived ? '✅' : '⏳' ?> <?= e($dr['cat_icon'] ?? '') ?> <?= e($dr['cat_label']) ?>
                    <?php if ((int)($dr['file_count'] ?? 0) > 0): ?>
                        <span style="opacity:.7;">(<?= (int)$dr['file_count'] ?>)</span>
                    <?php endif; ?>
                </span>
                <?php endforeach; ?>
            </div>
        </div>
    </details>
    <?php endif; ?>

    <!-- Bandeau : saisies clients reçues pour cette période -->
    <?php if (!empty($clientSaisies)): ?>
    <?php
        // Afficher un bandeau par section qui a des saisies
        foreach ($clientSaisies as $secCode => $statuses):
            $nbPending = $statuses['submitted'] ?? 0;
            $nbValidated = $statuses['validated'] ?? 0;
            $nbRejected = $statuses['rejected'] ?? 0;
            if ($nbPending === 0 && $nbValidated === 0) continue;

            $secIcon = match($secCode) {
                'ventes' => '🧾', 'achats' => '🛒', 'banque' => '🏦',
                'caisse' => '💵', 'paie' => '👥', default => '📄'
            };
            $bgColor = $nbPending > 0 ? '#fdf3dd' : '#e6f6ef';
            $borderColor = $nbPending > 0 ? '#c98a1e' : '#1f9d6b';
            $url = '/saisies-clients/show?period_id=' . (int)$session['period_id']
                 . '&section=' . $secCode
                 . '&dossier_id=' . (int)$session['dossier_id'];
    ?>
    <div style="background:<?= $bgColor ?>;border-left:4px solid <?= $borderColor ?>;border-radius:10px;padding:12px 18px;margin-bottom:12px;display:flex;justify-content:space-between;align-items:center;gap:15px;flex-wrap:wrap;">
        <div>
            <strong><?= $secIcon ?> Saisie client — <?= ucfirst($secCode) ?></strong>
            <span style="margin-left:10px;font-size:.85rem;color:#555;">
                <?php if ($nbPending > 0): ?>
                    🟠 <strong><?= $nbPending ?></strong> ligne<?= $nbPending > 1 ? 's' : '' ?> en attente de validation
                <?php endif; ?>
                <?php if ($nbValidated > 0): ?>
                    <?= $nbPending > 0 ? '· ' : '' ?>✅ <?= $nbValidated ?> validée<?= $nbValidated > 1 ? 's' : '' ?>
                <?php endif; ?>
                <?php if ($nbRejected > 0): ?>
                    · ❌ <?= $nbRejected ?> refusée<?= $nbRejected > 1 ? 's' : '' ?>
                <?php endif; ?>
            </span>
        </div>
        <a href="<?= $url ?>" style="padding:8px 16px;background:<?= $borderColor ?>;color:#fff;text-decoration:none;border-radius:6px;font-weight:600;font-size:.82rem;">
            👁️ Ouvrir la saisie
        </a>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>

    <!-- Onglets sections -->
    <div style="background:#fff;border-radius:10px;overflow:hidden;box-shadow:0 2px 6px rgba(0,0,0,.06);">
        <div style="display:flex;border-bottom:1px solid #eaf0f0;background:#f4f7f7;">
            <button class="tab-btn active" data-tab="ventes" onclick="switchTab('ventes')" style="flex:0 0 auto;padding:12px 20px;background:transparent;border:0;border-bottom:3px solid var(--gold);color:var(--navy);font-weight:600;cursor:pointer;font-size:.9rem;">
                📤 Ventes <span id="count-ventes" style="background:#fdf3dd;color:#c98a1e;padding:1px 7px;border-radius:10px;font-size:.7rem;margin-left:4px;"><?= count($entriesBySection['ventes']) ?></span>
            </button>
            <button class="tab-btn" data-tab="achats" onclick="switchTab('achats')" style="flex:0 0 auto;padding:12px 20px;background:transparent;border:0;border-bottom:3px solid transparent;color:var(--text-light);cursor:pointer;font-size:.9rem;">
                📥 Achats <span id="count-achats" style="background:#e6f1f9;color:#2d7fb8;padding:1px 7px;border-radius:10px;font-size:.7rem;margin-left:4px;"><?= count($entriesBySection['achats']) ?></span>
            </button>
            <button class="tab-btn" data-tab="resume" onclick="switchTab('resume')" style="flex:0 0 auto;padding:12px 20px;background:transparent;border:0;border-bottom:3px solid transparent;color:var(--text-light);cursor:pointer;font-size:.9rem;">
                📊 Résumé
            </button>

            <!-- Indicateur autosave -->
            <div style="margin-left:auto;padding:12px 20px;font-size:.75rem;color:var(--text-light);">
                <span id="save-status">💾 Prêt</span>
            </div>
        </div>

        <!-- Onglet VENTES -->
        <div id="tab-ventes" class="tab-content" style="padding:15px;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                <h3 style="margin:0;color:var(--navy);font-size:1rem;">📤 Ventes (factures clients)</h3>
                <?php if (!$isReadOnly): ?>
                <div>
                    <button onclick="addRow('ventes')" style="padding:6px 14px;background:var(--navy);color:#fff;border:0;border-radius:6px;font-size:.82rem;cursor:pointer;font-weight:500;">
                        ➕ Ajouter ligne
                    </button>
                    <button onclick="saveSection('ventes', true)" style="padding:6px 14px;background:var(--gold);color:var(--navy);border:0;border-radius:6px;font-size:.82rem;cursor:pointer;font-weight:600;margin-left:5px;">
                        💾 Enregistrer
                    </button>
                </div>
                <?php endif; ?>
            </div>

            <div style="overflow-x:auto;">
                <table id="table-ventes" style="width:100%;border-collapse:collapse;font-size:.82rem;">
                    <thead>
                        <tr style="background:#f4f7f7;">
                            <th style="padding:8px 4px;border:1px solid #dde6e6;width:36px;text-align:center;">#</th>
                            <th style="padding:8px 4px;border:1px solid #dde6e6;width:110px;">Date *</th>
                            <th style="padding:8px 4px;border:1px solid #dde6e6;">Client *</th>
                            <th style="padding:8px 4px;border:1px solid #dde6e6;width:120px;">ICE</th>
                            <th style="padding:8px 4px;border:1px solid #dde6e6;width:110px;">N° Facture</th>
                            <th style="padding:8px 4px;border:1px solid #dde6e6;width:130px;text-align:right;">HT (MAD)</th>
                            <th style="padding:8px 4px;border:1px solid #dde6e6;width:80px;">TVA %</th>
                            <th style="padding:8px 4px;border:1px solid #dde6e6;width:130px;text-align:right;background:#fdf3dd;">TVA (MAD)</th>
                            <th style="padding:8px 4px;border:1px solid #dde6e6;width:130px;text-align:right;background:#fdf3dd;">TTC (MAD)</th>
                            <th style="padding:8px 4px;border:1px solid #dde6e6;width:40px;"></th>
                        </tr>
                    </thead>
                    <tbody id="tbody-ventes">
                        <!-- Rempli par JavaScript -->
                    </tbody>
                    <tfoot>
                        <tr style="background:#fdf3dd;font-weight:700;">
                            <td colspan="5" style="padding:8px;border:1px solid #dde6e6;text-align:right;">TOTAL VENTES :</td>
                            <td id="total-ht-ventes" style="padding:8px;border:1px solid #dde6e6;text-align:right;">0.00</td>
                            <td style="padding:8px;border:1px solid #dde6e6;"></td>
                            <td id="total-tva-ventes" style="padding:8px;border:1px solid #dde6e6;text-align:right;">0.00</td>
                            <td id="total-ttc-ventes" style="padding:8px;border:1px solid #dde6e6;text-align:right;">0.00</td>
                            <td style="padding:8px;border:1px solid #dde6e6;"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- Onglet ACHATS -->
        <div id="tab-achats" class="tab-content" style="padding:15px;display:none;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                <h3 style="margin:0;color:var(--navy);font-size:1rem;">📥 Achats (factures fournisseurs)</h3>
                <?php if (!$isReadOnly): ?>
                <div>
                    <button onclick="addRow('achats')" style="padding:6px 14px;background:var(--navy);color:#fff;border:0;border-radius:6px;font-size:.82rem;cursor:pointer;font-weight:500;">
                        ➕ Ajouter ligne
                    </button>
                    <button onclick="saveSection('achats', true)" style="padding:6px 14px;background:var(--gold);color:var(--navy);border:0;border-radius:6px;font-size:.82rem;cursor:pointer;font-weight:600;margin-left:5px;">
                        💾 Enregistrer
                    </button>
                </div>
                <?php endif; ?>
            </div>

            <div style="overflow-x:auto;">
                <table id="table-achats" style="width:100%;border-collapse:collapse;font-size:.82rem;">
                    <thead>
                        <tr style="background:#f4f7f7;">
                            <th style="padding:8px 4px;border:1px solid #dde6e6;width:36px;text-align:center;">#</th>
                            <th style="padding:8px 4px;border:1px solid #dde6e6;width:110px;">Date *</th>
                            <th style="padding:8px 4px;border:1px solid #dde6e6;">Fournisseur *</th>
                            <th style="padding:8px 4px;border:1px solid #dde6e6;width:120px;">ICE</th>
                            <th style="padding:8px 4px;border:1px solid #dde6e6;width:110px;">N° Facture</th>
                            <th style="padding:8px 4px;border:1px solid #dde6e6;width:130px;text-align:right;">HT (MAD)</th>
                            <th style="padding:8px 4px;border:1px solid #dde6e6;width:80px;">TVA %</th>
                            <th style="padding:8px 4px;border:1px solid #dde6e6;width:130px;text-align:right;background:#fdf3dd;">TVA (MAD)</th>
                            <th style="padding:8px 4px;border:1px solid #dde6e6;width:130px;text-align:right;background:#fdf3dd;">TTC (MAD)</th>
                            <th style="padding:8px 4px;border:1px solid #dde6e6;width:40px;"></th>
                        </tr>
                    </thead>
                    <tbody id="tbody-achats">
                    </tbody>
                    <tfoot>
                        <tr style="background:#fdf3dd;font-weight:700;">
                            <td colspan="5" style="padding:8px;border:1px solid #dde6e6;text-align:right;">TOTAL ACHATS :</td>
                            <td id="total-ht-achats" style="padding:8px;border:1px solid #dde6e6;text-align:right;">0.00</td>
                            <td style="padding:8px;border:1px solid #dde6e6;"></td>
                            <td id="total-tva-achats" style="padding:8px;border:1px solid #dde6e6;text-align:right;">0.00</td>
                            <td id="total-ttc-achats" style="padding:8px;border:1px solid #dde6e6;text-align:right;">0.00</td>
                            <td style="padding:8px;border:1px solid #dde6e6;"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- Onglet RÉSUMÉ -->
        <div id="tab-resume" class="tab-content" style="padding:25px;display:none;">
            <h3 style="margin:0 0 20px 0;color:var(--navy);">📊 Résumé de la période</h3>
            <div id="summary-content" style="color:var(--text-light);font-style:italic;">
                Chargement...
            </div>
        </div>

    </div>
</div>

<script>
// ============================================================================
// Configuration
// ============================================================================
const SESSION_ID = <?= (int)$session['id'] ?>;
const IS_READONLY = <?= $isReadOnly ? 'true' : 'false' ?>;
const TAX_RATES = <?= json_encode(array_map(fn($r) => [
    'id'         => (int)$r['id'],
    'rate'       => (float)$r['rate'],
    'label'      => $r['label'],
    'is_default' => (int)$r['is_default'],
], $taxRates), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

const DEFAULT_RATE = (TAX_RATES.find(r => r.is_default === 1) || {rate: 20}).rate;

// Nettoyer les entries avant passage en JS (supprimer valeurs nulles, formater dates)
<?php
    $cleanEntries = function($entries) {
        return array_map(function($e) {
            return [
                'id'         => (int)($e['id'] ?? 0),
                'date_piece' => !empty($e['date_piece']) && $e['date_piece'] !== '0000-00-00' ? $e['date_piece'] : '',
                'reference'  => (string)($e['reference'] ?? ''),
                'tiers'      => (string)($e['tiers'] ?? ''),
                'tiers_ice'  => (string)($e['tiers_ice'] ?? ''),
                'montant_ht' => (float)($e['montant_ht'] ?? 0),
                'taux_tva'   => (float)($e['taux_tva'] ?? 20),
            ];
        }, $entries);
    };
?>
const initialEntries = {
    ventes: <?= json_encode($cleanEntries($entriesBySection['ventes']), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
    achats: <?= json_encode($cleanEntries($entriesBySection['achats']), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
};

let currentTab = 'ventes';
let autosaveTimer = null;
let dirtySections = new Set();  // sections modifiées

// ============================================================================
// Init au chargement
// ============================================================================
function initProduction() {
    try {
        console.log('[Production] Init starting...');
        console.log('[Production] SESSION_ID =', SESSION_ID);
        console.log('[Production] TAX_RATES =', TAX_RATES);
        console.log('[Production] initialEntries =', initialEntries);

        // Remplir les 2 tableaux avec les données initiales
        if (Array.isArray(initialEntries.ventes)) {
            initialEntries.ventes.forEach(e => addRow('ventes', e));
        }
        if (Array.isArray(initialEntries.achats)) {
            initialEntries.achats.forEach(e => addRow('achats', e));
        }

        // Si vide, ajouter 3 lignes vides (seulement si pas readonly)
        if ((!initialEntries.ventes || initialEntries.ventes.length === 0) && !IS_READONLY) {
            for (let i = 0; i < 3; i++) addRow('ventes');
        }
        if ((!initialEntries.achats || initialEntries.achats.length === 0) && !IS_READONLY) {
            for (let i = 0; i < 3; i++) addRow('achats');
        }

        recalcTotals('ventes');
        recalcTotals('achats');
        updateRowNumbers('ventes');
        updateRowNumbers('achats');

        // Force l'onglet Ventes comme actif (garantit l'affichage même si un CSS le masque)
        switchTab('ventes');

        // Ctrl+S pour sauvegarder
        document.addEventListener('keydown', (e) => {
            if ((e.ctrlKey || e.metaKey) && e.key === 's') {
                e.preventDefault();
                saveSection(currentTab, true);
            }
        });

        // Autosave toutes les 30s si des sections sont modifiées
        setInterval(() => {
            if (dirtySections.size > 0 && !IS_READONLY) {
                dirtySections.forEach(sec => saveSection(sec, false));
            }
        }, 30000);

        console.log('[Production] Init done successfully');
    } catch (err) {
        console.error('[Production] Init error:', err);
        // Afficher l'erreur dans la page pour débogage
        const errorBox = document.createElement('div');
        errorBox.style.cssText = 'background:#fce9e7;border:2px solid #e0564a;padding:15px;margin:15px 0;border-radius:10px;color:#e0564a;';
        errorBox.innerHTML = '<strong>⚠️ Erreur d\'initialisation :</strong><br><code>' + err.message + '</code><br><small>Ouvrez la console (F12) pour plus de détails.</small>';
        const container = document.querySelector('#tab-ventes');
        if (container) container.insertBefore(errorBox, container.firstChild);
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initProduction);
} else {
    initProduction();
}

// ============================================================================
// Gestion onglets
// ============================================================================
function switchTab(tab) {
    currentTab = tab;
    document.querySelectorAll('.tab-content').forEach(el => el.style.display = 'none');
    const target = document.getElementById('tab-' + tab);
    if (target) target.style.display = 'block';  // Force block pour override CSS éventuel

    document.querySelectorAll('.tab-btn').forEach(el => {
        el.style.borderBottom = '3px solid transparent';
        el.style.color = 'var(--text-light)';
        el.style.fontWeight = '400';
    });
    const activeBtn = document.querySelector(`.tab-btn[data-tab="${tab}"]`);
    if (activeBtn) {
        activeBtn.style.borderBottom = '3px solid var(--gold)';
        activeBtn.style.color = 'var(--navy)';
        activeBtn.style.fontWeight = '600';
    }

    if (tab === 'resume') loadSummary();
}

// ============================================================================
// Ajouter une ligne au tableau
// ============================================================================
function addRow(section, data) {
    const tbody = document.getElementById('tbody-' + section);
    if (!tbody) {
        console.error('[Production] tbody introuvable: tbody-' + section);
        return null;
    }
    const tr = document.createElement('tr');
    tr.className = 'entry-row';
    tr.dataset.section = section;

    const d = data || {};
    const datePiece = d.date_piece || '';
    const tiers     = d.tiers || '';
    const ice       = d.tiers_ice || '';
    const ref       = d.reference || '';
    const ht        = parseFloat(d.montant_ht || 0) || 0;
    const taux      = parseFloat(d.taux_tva) || DEFAULT_RATE;

    const disabled = IS_READONLY ? 'disabled' : '';

    const taxOptions = TAX_RATES.map(r =>
        `<option value="${r.rate}" ${r.rate === taux ? 'selected' : ''}>${r.rate}%</option>`
    ).join('');

    tr.innerHTML = `
        <td style="padding:2px;border:1px solid #dde6e6;text-align:center;background:#f4f7f7;" class="row-num">-</td>
        <td style="padding:0;border:1px solid #dde6e6;">
            <input type="date" class="cell-date" value="${datePiece}" ${disabled} style="width:100%;border:0;padding:6px;background:transparent;font-size:.82rem;">
        </td>
        <td style="padding:0;border:1px solid #dde6e6;">
            <input type="text" class="cell-tiers" value="${escapeHtml(tiers)}" ${disabled} placeholder="Nom du tiers" style="width:100%;border:0;padding:6px;background:transparent;font-size:.82rem;">
        </td>
        <td style="padding:0;border:1px solid #dde6e6;">
            <input type="text" class="cell-ice" value="${escapeHtml(ice)}" ${disabled} placeholder="15 chiffres" maxlength="15" style="width:100%;border:0;padding:6px;background:transparent;font-size:.82rem;font-family:monospace;">
        </td>
        <td style="padding:0;border:1px solid #dde6e6;">
            <input type="text" class="cell-ref" value="${escapeHtml(ref)}" ${disabled} placeholder="F-001" style="width:100%;border:0;padding:6px;background:transparent;font-size:.82rem;">
        </td>
        <td style="padding:0;border:1px solid #dde6e6;">
            <input type="number" class="cell-ht" value="${ht}" step="0.01" min="0" ${disabled} style="width:100%;border:0;padding:6px;background:transparent;font-size:.82rem;text-align:right;">
        </td>
        <td style="padding:0;border:1px solid #dde6e6;">
            <select class="cell-taux" ${disabled} style="width:100%;border:0;padding:6px;background:transparent;font-size:.82rem;">
                ${taxOptions}
            </select>
        </td>
        <td class="cell-tva" style="padding:6px;border:1px solid #dde6e6;text-align:right;background:#f4f7f7;">0.00</td>
        <td class="cell-ttc" style="padding:6px;border:1px solid #dde6e6;text-align:right;background:#f4f7f7;font-weight:600;">0.00</td>
        <td style="padding:2px;border:1px solid #dde6e6;text-align:center;">
            ${!IS_READONLY ? '<button onclick="deleteRow(this)" title="Supprimer" style="background:none;border:0;cursor:pointer;color:#e0564a;font-size:1rem;padding:4px;">🗑</button>' : ''}
        </td>
    `;

    tbody.appendChild(tr);

    // Listeners pour recalcul auto
    if (!IS_READONLY) {
        tr.querySelectorAll('input, select').forEach(input => {
            input.addEventListener('input', () => {
                recalcRow(tr);
                recalcTotals(section);
                markDirty(section);
            });
            input.addEventListener('change', () => {
                recalcRow(tr);
                recalcTotals(section);
                markDirty(section);
            });
        });
    }

    recalcRow(tr);
    updateRowNumbers(section);
    updateCountBadge(section);
    return tr;
}

// ============================================================================
// Recalcul d'une ligne
// ============================================================================
function recalcRow(tr) {
    const ht = parseFloat(tr.querySelector('.cell-ht').value) || 0;
    const taux = parseFloat(tr.querySelector('.cell-taux').value) || 0;
    const tva = Math.round(ht * taux) / 100;
    const ttc = Math.round((ht + tva) * 100) / 100;

    tr.querySelector('.cell-tva').textContent = tva.toFixed(2);
    tr.querySelector('.cell-ttc').textContent = ttc.toFixed(2);
}

// ============================================================================
// Recalcul totaux d'une section
// ============================================================================
function recalcTotals(section) {
    let totalHt = 0, totalTva = 0, totalTtc = 0;
    document.querySelectorAll(`#tbody-${section} tr.entry-row`).forEach(tr => {
        const ht = parseFloat(tr.querySelector('.cell-ht').value) || 0;
        const tva = parseFloat(tr.querySelector('.cell-tva').textContent) || 0;
        const ttc = parseFloat(tr.querySelector('.cell-ttc').textContent) || 0;
        totalHt += ht;
        totalTva += tva;
        totalTtc += ttc;
    });
    document.getElementById(`total-ht-${section}`).textContent  = totalHt.toFixed(2);
    document.getElementById(`total-tva-${section}`).textContent = totalTva.toFixed(2);
    document.getElementById(`total-ttc-${section}`).textContent = totalTtc.toFixed(2);
}

// ============================================================================
// Gestion lignes
// ============================================================================
function deleteRow(btn) {
    const tr = btn.closest('tr');
    const section = tr.dataset.section;
    tr.remove();
    recalcTotals(section);
    updateRowNumbers(section);
    updateCountBadge(section);
    markDirty(section);
}

function updateRowNumbers(section) {
    let i = 1;
    document.querySelectorAll(`#tbody-${section} tr.entry-row`).forEach(tr => {
        tr.querySelector('.row-num').textContent = i++;
    });
}

function updateCountBadge(section) {
    const count = document.querySelectorAll(`#tbody-${section} tr.entry-row`).length;
    const badge = document.getElementById(`count-${section}`);
    if (badge) badge.textContent = count;
}

function markDirty(section) {
    dirtySections.add(section);
    updateSaveStatus('✏️ Modifications non enregistrées...');
}

// ============================================================================
// Sauvegarde AJAX
// ============================================================================
async function saveSection(section, showMessage) {
    if (IS_READONLY) return;

    updateSaveStatus('💾 Enregistrement...');

    // Collecter toutes les entries de la section
    const entries = [];
    document.querySelectorAll(`#tbody-${section} tr.entry-row`).forEach(tr => {
        entries.push({
            date_piece:  tr.querySelector('.cell-date').value || null,
            tiers:       tr.querySelector('.cell-tiers').value.trim(),
            tiers_ice:   tr.querySelector('.cell-ice').value.trim(),
            reference:   tr.querySelector('.cell-ref').value.trim(),
            montant_ht:  parseFloat(tr.querySelector('.cell-ht').value) || 0,
            taux_tva:    parseFloat(tr.querySelector('.cell-taux').value) || 20,
        });
    });

    try {
        const res = await fetch('/production/api/save', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                session_id: SESSION_ID,
                section: section,
                entries: entries
            })
        });
        const data = await res.json();

        if (data.success) {
            dirtySections.delete(section);
            const time = new Date().toLocaleTimeString('fr-FR');
            updateSaveStatus(`✅ Enregistré (${data.saved} lignes) · ${time}`);
            // Mettre à jour la progression
            if (data.progress !== undefined) {
                const pb = document.getElementById('progress-badge');
                if (pb) pb.textContent = data.progress + '%';
            }
        } else {
            updateSaveStatus('❌ Erreur : ' + (data.error || 'inconnue'));
            if (showMessage) alert('Erreur : ' + (data.error || 'inconnue'));
        }
    } catch (err) {
        updateSaveStatus('❌ Erreur réseau');
        console.error(err);
    }
}

function updateSaveStatus(msg) {
    const el = document.getElementById('save-status');
    if (el) el.textContent = msg;
}

// ============================================================================
// Résumé
// ============================================================================
async function loadSummary() {
    const container = document.getElementById('summary-content');
    container.innerHTML = 'Chargement...';
    try {
        // Sauvegarder d'abord si dirty
        if (dirtySections.size > 0) {
            for (const sec of dirtySections) {
                await saveSection(sec, false);
            }
        }
        const res = await fetch('/production/api/summary?session_id=' + SESSION_ID);
        const data = await res.json();
        if (data.success) {
            renderSummary(data);
        } else {
            container.innerHTML = '<p style="color:#e0564a;">Erreur : ' + (data.error || '') + '</p>';
        }
    } catch (err) {
        container.innerHTML = '<p style="color:#e0564a;">Erreur réseau</p>';
    }
}

function renderSummary(data) {
    const container = document.getElementById('summary-content');
    const fmt = (n) => parseFloat(n || 0).toLocaleString('fr-FR', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' MAD';

    let bySectionRows = '';
    data.by_section.forEach(s => {
        const labels = {ventes: '📤 Ventes', achats: '📥 Achats', banque: '💳 Banque', caisse: '💵 Caisse'};
        bySectionRows += `
            <tr>
                <td style="padding:10px;border-bottom:1px solid #eaf0f0;">${labels[s.section] || s.section}</td>
                <td style="padding:10px;border-bottom:1px solid #eaf0f0;text-align:center;">${s.line_count}</td>
                <td style="padding:10px;border-bottom:1px solid #eaf0f0;text-align:right;">${fmt(s.total_ht)}</td>
                <td style="padding:10px;border-bottom:1px solid #eaf0f0;text-align:right;color:#c98a1e;">${fmt(s.total_tva)}</td>
                <td style="padding:10px;border-bottom:1px solid #eaf0f0;text-align:right;font-weight:600;">${fmt(s.total_ttc)}</td>
            </tr>
        `;
    });

    let byRateRows = '';
    data.by_rate.forEach(r => {
        const secLabels = {ventes: '📤 Ventes', achats: '📥 Achats'};
        byRateRows += `
            <tr>
                <td style="padding:8px;border-bottom:1px solid #eaf0f0;">${secLabels[r.section] || r.section}</td>
                <td style="padding:8px;border-bottom:1px solid #eaf0f0;text-align:center;"><strong>${parseFloat(r.taux_tva).toFixed(parseFloat(r.taux_tva) == Math.floor(r.taux_tva) ? 0 : 2)}%</strong></td>
                <td style="padding:8px;border-bottom:1px solid #eaf0f0;text-align:center;">${r.line_count}</td>
                <td style="padding:8px;border-bottom:1px solid #eaf0f0;text-align:right;">${fmt(r.total_ht)}</td>
                <td style="padding:8px;border-bottom:1px solid #eaf0f0;text-align:right;">${fmt(r.total_tva)}</td>
            </tr>
        `;
    });

    const tvaPayer = parseFloat(data.tva_a_payer || 0);
    const tvaColor = tvaPayer > 0 ? '#e0564a' : (tvaPayer < 0 ? '#1f9d6b' : '#666');
    const tvaLabel = tvaPayer > 0 ? 'TVA à décaisser' : (tvaPayer < 0 ? 'Crédit de TVA' : 'Équilibré');

    container.innerHTML = `
        <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(200px, 1fr));gap:12px;margin-bottom:25px;">
            <div style="background:#e6f1f9;border-radius:10px;padding:15px;">
                <div style="font-size:.8rem;color:#2d7fb8;">TVA collectée (ventes)</div>
                <div style="font-size:1.4rem;font-weight:700;color:#2d7fb8;margin-top:5px;">${fmt(data.tva_ventes)}</div>
            </div>
            <div style="background:#fdf3dd;border-radius:10px;padding:15px;">
                <div style="font-size:.8rem;color:#c98a1e;">TVA déductible (achats)</div>
                <div style="font-size:1.4rem;font-weight:700;color:#c98a1e;margin-top:5px;">${fmt(data.tva_achats)}</div>
            </div>
            <div style="background:${tvaColor}15;border-radius:10px;padding:15px;border:2px solid ${tvaColor}30;">
                <div style="font-size:.8rem;color:${tvaColor};">${tvaLabel}</div>
                <div style="font-size:1.4rem;font-weight:700;color:${tvaColor};margin-top:5px;">${fmt(Math.abs(tvaPayer))}</div>
            </div>
        </div>

        <h4 style="color:var(--navy);margin:20px 0 10px 0;">Totaux par section</h4>
        <table style="width:100%;border-collapse:collapse;background:#fff;border-radius:10px;overflow:hidden;box-shadow:0 1px 3px rgba(0,0,0,.05);">
            <thead>
                <tr style="background:#f4f7f7;">
                    <th style="padding:10px;text-align:left;font-size:.82rem;color:var(--navy);">Section</th>
                    <th style="padding:10px;text-align:center;font-size:.82rem;color:var(--navy);">Lignes</th>
                    <th style="padding:10px;text-align:right;font-size:.82rem;color:var(--navy);">Total HT</th>
                    <th style="padding:10px;text-align:right;font-size:.82rem;color:var(--navy);">Total TVA</th>
                    <th style="padding:10px;text-align:right;font-size:.82rem;color:var(--navy);">Total TTC</th>
                </tr>
            </thead>
            <tbody>${bySectionRows}</tbody>
        </table>

        ${byRateRows ? `
        <h4 style="color:var(--navy);margin:25px 0 10px 0;">Ventilation par taux TVA</h4>
        <table style="width:100%;border-collapse:collapse;background:#fff;border-radius:10px;overflow:hidden;box-shadow:0 1px 3px rgba(0,0,0,.05);">
            <thead>
                <tr style="background:#f4f7f7;">
                    <th style="padding:8px;text-align:left;font-size:.8rem;color:var(--navy);">Section</th>
                    <th style="padding:8px;text-align:center;font-size:.8rem;color:var(--navy);">Taux</th>
                    <th style="padding:8px;text-align:center;font-size:.8rem;color:var(--navy);">Lignes</th>
                    <th style="padding:8px;text-align:right;font-size:.8rem;color:var(--navy);">Base HT</th>
                    <th style="padding:8px;text-align:right;font-size:.8rem;color:var(--navy);">TVA</th>
                </tr>
            </thead>
            <tbody>${byRateRows}</tbody>
        </table>
        ` : ''}
    `;
}

function escapeHtml(s) {
    if (!s) return '';
    return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
</script>
