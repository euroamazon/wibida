<?php
/**
 * Onglet Quotas & Usage — Lot 3.
 *
 * Variables : $cabinet, $stats, $activeTab, $usage, $quotas, $rawOverrides,
 *             $quotaCatalog, $monthlyTrend
 */
$cabId = (int)$cabinet['id'];

// Mapping quota_key -> usage_key
$usageMap = [
    'max_users'          => 'users',
    'max_storage_mb'     => 'storage_mb',
    'max_clients'        => 'clients',
    'max_invoices_month' => 'invoices_month',
    'max_emails_month'   => 'emails_month',
    'max_ai_extractions' => 'ai_extractions',
];

// Calcul des taux pour chaque quota
$rows = [];
foreach ($quotaCatalog as $key => $meta) {
    $u = (int)($usage[$usageMap[$key] ?? ''] ?? 0);
    $q = (int)($quotas[$key] ?? 0);
    $pct = $q > 0 ? min(150, $u * 100 / $q) : 0;
    $color = $pct >= 100 ? '#e0564a' : ($pct >= 80 ? '#e0a82e' : ($pct >= 50 ? '#e0a82e' : '#1f9d6b'));
    $hasOverride = isset($rawOverrides[$key]);

    $rows[] = [
        'key'         => $key,
        'meta'        => $meta,
        'usage'       => $u,
        'quota'       => $q,
        'pct'         => $pct,
        'color'       => $color,
        'has_override'=> $hasOverride,
    ];
}

// Données pour le graphique mensuel (12 derniers mois)
$chartLabels = [];
$chartUsers  = [];
$chartStorage= [];
$chartClients= [];
foreach ($monthlyTrend as $r) {
    $d = strtotime($r['snapshot_date']);
    $chartLabels[] = date('M Y', $d);
    $chartUsers[]   = (int)$r['users_count'];
    $chartStorage[]= (int)$r['storage_mb'];
    $chartClients[]= (int)$r['clients_count'];
}
?>

<?php include __DIR__ . '/_header.php'; ?>

<style>
.qt-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(360px, 1fr));
    gap: 14px;
    margin-bottom: 18px;
}
.qt-card {
    background: #fff;
    border-radius: 10px;
    padding: 16px 18px;
    box-shadow: 0 2px 6px rgba(0,0,0,.06);
    position: relative;
}
.qt-card.over {
    border: 2px solid #f0a59d;
    background: #fce9e7;
}
.qt-card.warn {
    border: 2px solid #f2c14e;
    background: #fdf3dd;
}
.qt-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 10px;
}
.qt-head .label {
    display: flex;
    gap: 6px;
    align-items: center;
    font-weight: 700;
    color: #155059;
    font-size: .98rem;
}
.qt-badge-override {
    background: #e6f1f9;
    color: #155059;
    padding: 2px 8px;
    border-radius:14px;
    font-size: .65rem;
    font-weight: 700;
}
.qt-numbers {
    font-size: 1.6rem;
    font-weight: 700;
    color: #0b2b2f;
    line-height: 1;
    margin-bottom: 6px;
}
.qt-numbers .sep {
    color: #b6c4c4;
    font-weight: 300;
    margin: 0 4px;
}
.qt-numbers .quota {
    color: #9aa9ab;
    font-size: 1.1rem;
    font-weight: 500;
}
.qt-pct {
    font-size: .85rem;
    font-weight: 600;
}
.qt-bar {
    height: 10px;
    background: #eaf0f0;
    border-radius: 6px;
    overflow: hidden;
    margin: 8px 0 10px;
    position: relative;
}
.qt-bar-fill {
    height: 100%;
    border-radius: 6px;
    transition: width .35s cubic-bezier(.4,0,.2,1);
    position: relative;
}
.qt-bar-fill.has-overflow::after {
    content: '⚠';
    position: absolute;
    right: 6px;
    top: 50%;
    transform: translateY(-50%);
    color: #fff;
    font-size: .7rem;
    font-weight: 900;
}
.qt-edit {
    display: flex;
    gap: 6px;
    align-items: center;
    border-top: 1px solid #eaf0f0;
    padding-top: 10px;
    margin-top: 4px;
}
.qt-edit label {
    font-size: .76rem;
    color: #7e9094;
    font-weight: 600;
}
.qt-edit input {
    flex: 1;
    padding: 6px 10px;
    border: 1px solid #b6c4c4;
    border-radius: 6px;
    font-size: .85rem;
    font-family: monospace;
}
.qt-edit input:focus { outline:0;border-color:#155059;box-shadow:0 0 0 3px rgba(21,80,89,.1); }
.qt-edit .btn-save {
    padding: 6px 12px;
    background: #1f9d6b;
    color: #fff;
    border: 0;
    border-radius: 6px;
    font-size: .78rem;
    font-weight: 700;
    cursor: pointer;
}
.qt-edit .btn-save:hover { background: #1f9d6b; }
.qt-edit .btn-reset {
    padding: 6px 8px;
    background: #fff;
    color: #7e9094;
    border: 1px solid #b6c4c4;
    border-radius: 6px;
    font-size: .78rem;
    cursor: pointer;
}
.qt-edit .btn-reset:hover { background: #eaf0f0; color: #155059; }
.qt-edit .btn-reset.hidden { visibility: hidden; }

.qt-trend-card {
    background: #fff;
    border-radius: 10px;
    padding: 18px 22px;
    box-shadow: 0 2px 6px rgba(0,0,0,.06);
    margin-bottom: 14px;
}
.qt-trend-card h3 {
    margin: 0 0 14px;
    color: #155059;
    font-size: 1.05rem;
    font-weight: 700;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.qt-trend-empty {
    text-align: center;
    padding: 40px 20px;
    color: #9aa9ab;
    font-size: .9rem;
}
.qt-toolbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 14px;
}
.qt-toolbar .info {
    background: #e6f1f9;
    border: 1px solid #e6f1f9;
    color: #155059;
    padding: 9px 14px;
    border-radius:10px;
    font-size: .85rem;
    flex: 1;
    min-width: 280px;
}
.qt-toast {
    position: fixed;
    top: 20px;
    right: 20px;
    z-index: 200;
    background: #1f9d6b;
    color: #fff;
    padding: 10px 16px;
    border-radius:10px;
    font-size: .88rem;
    font-weight: 600;
    box-shadow: 0 6px 18px rgba(0,0,0,.18);
    transform: translateX(120%);
    transition: transform .25s cubic-bezier(.4,0,.2,1);
}
.qt-toast.show { transform: translateX(0); }
.qt-toast.error { background: #e0564a; }

/* Mini bar chart en CSS pur */
.mini-chart {
    display: grid;
    grid-template-columns: repeat(12, 1fr);
    gap: 4px;
    height: 110px;
    align-items: end;
    margin: 12px 0 6px;
}
.mini-bar-wrap {
    position: relative;
    height: 100%;
    display: flex;
    flex-direction: column;
    justify-content: flex-end;
}
.mini-bar {
    background: linear-gradient(to top, #155059 0%, #22808f 100%);
    border-radius:6px 3px 0 0;
    min-height: 2px;
    transition: opacity .15s;
}
.mini-bar:hover { opacity: .8; }
.mini-bar.users   { background: linear-gradient(to top, #155059 0%, #22808f 100%); }
.mini-bar.storage { background: linear-gradient(to top, #1f9d6b 0%, #5cc99a 100%); }
.mini-bar.clients { background: linear-gradient(to top, #e0a82e 0%, #f2c14e 100%); }
.mini-label {
    text-align: center;
    font-size: .65rem;
    color: #9aa9ab;
    margin-top: 4px;
}
.mini-value {
    position: absolute;
    top: -16px;
    left: 50%;
    transform: translateX(-50%);
    background: #155059;
    color: #fff;
    padding: 1px 5px;
    border-radius:6px;
    font-size: .68rem;
    font-weight: 700;
    opacity: 0;
    transition: opacity .15s;
    pointer-events: none;
    white-space: nowrap;
}
.mini-bar-wrap:hover .mini-value { opacity: 1; }
.chart-tabs {
    display: inline-flex;
    border: 1px solid #b6c4c4;
    border-radius:10px;
    overflow: hidden;
}
.chart-tabs button {
    padding: 5px 11px;
    background: #fff;
    color: #7e9094;
    border: 0;
    font-size: .76rem;
    cursor: pointer;
    border-right: 1px solid #b6c4c4;
}
.chart-tabs button:last-child { border-right: 0; }
.chart-tabs button.active { background: #155059; color: #fff; }
.chart-tabs button:hover:not(.active) { background: #eaf0f0; }
</style>

<div style="max-width:1400px;" id="quotas-page" data-cabinet-id="<?= $cabId ?>">

<!-- Toolbar avec info + actions -->
<div class="qt-toolbar">
    <div class="info">
        💡 Plan : <strong><?= e(ucfirst((string)($cabinet['plan'] ?? 'starter'))) ?></strong> ·
        Les quotas par défaut viennent du plan. Vous pouvez les surcharger individuellement pour ce cabinet.
        <?php if (!empty($rawOverrides)): ?>
            · <strong style="color:#c98a1e;"><?= count($rawOverrides) ?> override(s) actif(s)</strong>
        <?php endif; ?>
    </div>
    <?php if (!empty($rawOverrides)): ?>
    <form method="POST" action="/platform/cabinets/quotas/reset-all" onsubmit="return confirm('Réinitialiser TOUS les overrides de quotas ?');" style="margin:0;">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
        <input type="hidden" name="cabinet_id" value="<?= $cabId ?>">
        <button type="submit" style="padding:8px 14px;background:#fff;color:#e0564a;border:1px solid #f0a59d;border-radius:10px;font-size:.82rem;font-weight:600;cursor:pointer;">
            🔄 Reset tous (<?= count($rawOverrides) ?>)
        </button>
    </form>
    <?php endif; ?>
    <form method="POST" action="/platform/cabinets/quotas/snapshot" style="margin:0;">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
        <input type="hidden" name="cabinet_id" value="<?= $cabId ?>">
        <button type="submit" style="padding:8px 14px;background:#fff;color:#155059;border:1px solid #b6c4c4;border-radius:10px;font-size:.82rem;font-weight:600;cursor:pointer;" title="Force la prise d'un snapshot pour les graphiques">
            📸 Snapshot maintenant
        </button>
    </form>
</div>

<!-- Cartes quotas -->
<div class="qt-grid">
<?php foreach ($rows as $r):
    $cardClass = '';
    if ($r['pct'] >= 100) $cardClass = 'over';
    elseif ($r['pct'] >= 80) $cardClass = 'warn';
    $isStorage = $r['key'] === 'max_storage_mb';
?>
<div class="qt-card <?= e($cardClass) ?>" data-quota-key="<?= e($r['key']) ?>">
    <div class="qt-head">
        <div class="label">
            <?= e($r['meta']['icon']) ?> <?= e($r['meta']['label']) ?>
        </div>
        <?php if ($r['has_override']): ?>
            <span class="qt-badge-override">+ Override</span>
        <?php endif; ?>
    </div>

    <div class="qt-numbers">
        <span class="usage"><?= number_format($r['usage'], 0, ',', ' ') ?></span>
        <span class="sep">/</span>
        <span class="quota"><?= number_format($r['quota'], 0, ',', ' ') ?></span>
        <span style="font-size:.85rem;color:#9aa9ab;font-weight:500;margin-left:6px;"><?= e($r['meta']['unit']) ?></span>
    </div>

    <div class="qt-bar">
        <div class="qt-bar-fill <?= $r['pct'] >= 100 ? 'has-overflow' : '' ?>"
             style="width: <?= min(100, $r['pct']) ?>%; background:<?= e($r['color']) ?>;">
        </div>
    </div>

    <div class="qt-pct" style="color:<?= e($r['color']) ?>;">
        <?= number_format($r['pct'], 1, ',', ' ') ?> %
        <?php if ($r['pct'] >= 100): ?>
            — <strong>Quota dépassé</strong>
        <?php elseif ($r['pct'] >= 80): ?>
            — Approche du quota
        <?php endif; ?>
    </div>

    <!-- Edition de l'override -->
    <div class="qt-edit">
        <label>Override :</label>
        <input type="number" min="0" step="<?= $isStorage ? '100' : '1' ?>"
               class="qt-input"
               data-key="<?= e($r['key']) ?>"
               value="<?= $r['has_override'] ? (int)$rawOverrides[$r['key']] : '' ?>"
               placeholder="Plan : <?= (int)$r['quota'] ?>">
        <button type="button" class="btn-save" data-save-key="<?= e($r['key']) ?>">Save</button>
        <button type="button" class="btn-reset <?= $r['has_override'] ? '' : 'hidden' ?>"
                data-reset-key="<?= e($r['key']) ?>" title="Retour au plan">↺</button>
    </div>
</div>
<?php endforeach; ?>
</div>

<!-- Graphique tendance mensuelle -->
<div class="qt-trend-card">
    <h3>
        📈 Tendance 12 mois
        <div class="chart-tabs" id="chart-tabs">
            <button data-metric="users" class="active">👤 Users</button>
            <button data-metric="storage">💾 Storage</button>
            <button data-metric="clients">🏢 Clients</button>
        </div>
    </h3>

    <?php if (empty($monthlyTrend)): ?>
    <div class="qt-trend-empty">
        <div style="font-size:2.5rem;opacity:.5;margin-bottom:8px;">📊</div>
        <p style="margin:0 0 6px;">Aucune donnée historique disponible.</p>
        <p style="margin:0;font-size:.82rem;">
            Le cron <code>/cron/usage-snapshots</code> doit être configuré pour générer les snapshots quotidiens.<br>
            Cliquez sur <strong>📸 Snapshot maintenant</strong> ci-dessus pour créer le premier point de données.
        </p>
    </div>
    <?php else: ?>
    <div class="mini-chart" id="mini-chart">
        <!-- rempli en JS -->
    </div>
    <div style="display:flex;justify-content:space-between;font-size:.72rem;color:#9aa9ab;margin-top:6px;padding:0 4px;">
        <span><?= count($monthlyTrend) ?> point(s) de données</span>
        <span id="chart-summary"></span>
    </div>
    <?php endif; ?>
</div>

</div>

<div class="qt-toast" id="qt-toast"></div>

<script>
(function(){
'use strict';
const CAB_ID = <?= $cabId ?>;
const TOKEN  = '<?= e(Csrf::token()) ?>';

// Données du graphique passées depuis PHP
const CHART_DATA = {
    labels:   <?= json_encode($chartLabels, JSON_UNESCAPED_UNICODE) ?>,
    users:    <?= json_encode($chartUsers) ?>,
    storage:  <?= json_encode($chartStorage) ?>,
    clients:  <?= json_encode($chartClients) ?>,
};

const $  = (sel, root) => (root || document).querySelector(sel);
const $$ = (sel, root) => Array.from((root || document).querySelectorAll(sel));

function showToast(msg, type) {
    const el = $('#qt-toast');
    el.textContent = msg;
    el.classList.toggle('error', type === 'error');
    el.classList.add('show');
    clearTimeout(el._t);
    el._t = setTimeout(() => el.classList.remove('show'), 2200);
}

// ====== Sauvegarde override quota ======
async function saveQuota(key, value) {
    const fd = new FormData();
    fd.append('_token', TOKEN);
    fd.append('cabinet_id', CAB_ID);
    fd.append('key', key);
    fd.append('value', value === null ? '' : value);
    const r = await fetch('/platform/cabinets/quotas/save', {
        method: 'POST', body: fd, headers: { 'Accept':'application/json' },
    });
    return r.json();
}

function refreshCard(key, usage, quotas) {
    const card = $('.qt-card[data-quota-key="' + key + '"]');
    if (!card) return;

    const usageMap = {
        max_users:'users', max_storage_mb:'storage_mb', max_clients:'clients',
        max_invoices_month:'invoices_month', max_emails_month:'emails_month', max_ai_extractions:'ai_extractions',
    };
    const u = parseInt(usage[usageMap[key]] || 0, 10);
    const q = parseInt(quotas[key] || 0, 10);
    const pct = q > 0 ? Math.min(150, u * 100 / q) : 0;
    const color = pct >= 100 ? '#e0564a' : (pct >= 80 ? '#e0a82e' : (pct >= 50 ? '#e0a82e' : '#1f9d6b'));

    card.querySelector('.usage').textContent = u.toLocaleString('fr-FR');
    card.querySelector('.quota').textContent = q.toLocaleString('fr-FR');
    const fill = card.querySelector('.qt-bar-fill');
    fill.style.width = Math.min(100, pct) + '%';
    fill.style.background = color;
    fill.classList.toggle('has-overflow', pct >= 100);

    const pctEl = card.querySelector('.qt-pct');
    pctEl.style.color = color;
    let pctTxt = pct.toFixed(1).replace('.', ',') + ' %';
    if (pct >= 100) pctTxt += ' — <strong>Quota dépassé</strong>';
    else if (pct >= 80) pctTxt += ' — Approche du quota';
    pctEl.innerHTML = pctTxt;

    card.classList.remove('over', 'warn');
    if (pct >= 100) card.classList.add('over');
    else if (pct >= 80) card.classList.add('warn');
}

$$('.btn-save[data-save-key]').forEach(btn => {
    btn.addEventListener('click', async () => {
        const key = btn.dataset.saveKey;
        const input = $('.qt-input[data-key="' + key + '"]');
        const raw = input.value.trim();
        const value = raw === '' ? null : Math.max(0, parseInt(raw, 10) || 0);
        btn.disabled = true;
        try {
            const res = await saveQuota(key, value);
            if (!res.ok) {
                showToast(res.error || 'Erreur', 'error');
            } else {
                showToast(value === null ? '↺ Quota réinitialisé au plan' : '✓ Quota mis à jour');
                refreshCard(key, res.usage, res.quotas);
                // Toggle badge override + reset btn
                const card = $('.qt-card[data-quota-key="' + key + '"]');
                const existingBadge = card.querySelector('.qt-badge-override');
                const resetBtn = card.querySelector('.btn-reset[data-reset-key="' + key + '"]');
                if (value === null) {
                    if (existingBadge) existingBadge.remove();
                    if (resetBtn) resetBtn.classList.add('hidden');
                    input.value = '';
                } else {
                    if (!existingBadge) {
                        const span = document.createElement('span');
                        span.className = 'qt-badge-override';
                        span.textContent = '+ Override';
                        card.querySelector('.qt-head').appendChild(span);
                    }
                    if (resetBtn) resetBtn.classList.remove('hidden');
                    input.value = value;
                }
            }
        } catch (e) {
            showToast('Erreur réseau', 'error');
        } finally {
            btn.disabled = false;
        }
    });
});

$$('.btn-reset[data-reset-key]').forEach(btn => {
    btn.addEventListener('click', async () => {
        const key = btn.dataset.resetKey;
        if (!confirm('Retour à la valeur du plan pour ce quota ?')) return;
        btn.disabled = true;
        try {
            const res = await saveQuota(key, null);
            if (res.ok) {
                showToast('↺ Quota réinitialisé');
                refreshCard(key, res.usage, res.quotas);
                const card = $('.qt-card[data-quota-key="' + key + '"]');
                card.querySelector('.qt-badge-override')?.remove();
                btn.classList.add('hidden');
                $('.qt-input[data-key="' + key + '"]').value = '';
            } else {
                showToast(res.error || 'Erreur', 'error');
            }
        } catch (e) {
            showToast('Erreur réseau', 'error');
        } finally {
            btn.disabled = false;
        }
    });
});

// Save sur Enter dans l'input
$$('.qt-input').forEach(inp => {
    inp.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            $('.btn-save[data-save-key="' + inp.dataset.key + '"]')?.click();
        }
    });
});

// ====== Mini graphique tendance ======
function renderChart(metric) {
    const wrap = $('#mini-chart');
    if (!wrap || !CHART_DATA.labels.length) return;
    const data = CHART_DATA[metric] || [];
    const labels = CHART_DATA.labels;
    const max = Math.max(1, ...data);

    const units = { users:'users', storage:'Mo', clients:'clients' };
    const unit = units[metric] || '';

    wrap.innerHTML = '';
    labels.forEach((lbl, i) => {
        const v = data[i] || 0;
        const h = max > 0 ? (v / max * 100) : 0;
        const wrapEl = document.createElement('div');
        wrapEl.className = 'mini-bar-wrap';
        wrapEl.innerHTML = `
            <div class="mini-value">${v.toLocaleString('fr-FR')} ${unit}</div>
            <div class="mini-bar ${metric}" style="height:${h}%;" title="${lbl} : ${v} ${unit}"></div>
            <div class="mini-label">${lbl.split(' ')[0]}</div>
        `;
        wrap.appendChild(wrapEl);
    });

    // Résumé
    const first = data[0] || 0;
    const last = data[data.length - 1] || 0;
    const diff = last - first;
    const arrow = diff > 0 ? '↗' : (diff < 0 ? '↘' : '→');
    const diffColor = diff > 0 ? '#1f9d6b' : (diff < 0 ? '#e0564a' : '#9aa9ab');
    $('#chart-summary').innerHTML = `<span style="color:${diffColor};font-weight:600;">${arrow} ${diff > 0 ? '+' : ''}${diff} ${unit} sur la période</span>`;
}

$$('#chart-tabs button').forEach(b => {
    b.addEventListener('click', () => {
        $$('#chart-tabs button').forEach(x => x.classList.remove('active'));
        b.classList.add('active');
        renderChart(b.dataset.metric);
    });
});

if (CHART_DATA.labels.length > 0) renderChart('users');
})();
</script>
