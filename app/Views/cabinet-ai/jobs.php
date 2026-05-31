<?php
/**
 * Vue : historique des jobs IA du cabinet.
 * Variables : $jobs, $countPending
 */
$flash = getFlash();

$statusConfig = [
    'pending'    => ['icon' => '⏳', 'label' => 'En attente',  'color' => '#e0a82e', 'bg' => '#fdf3dd'],
    'processing' => ['icon' => '⚡', 'label' => 'En cours',    'color' => '#22808f', 'bg' => '#d6eef2'],
    'done'       => ['icon' => '✅', 'label' => 'Terminé',     'color' => '#1f9d6b', 'bg' => '#e6f6ef'],
    'failed'     => ['icon' => '❌', 'label' => 'Échoué',      'color' => '#e0564a', 'bg' => '#fce9e7'],
    'cancelled'  => ['icon' => '🚫', 'label' => 'Annulé',      'color' => '#9aa9ab', 'bg' => '#eaf0f0'],
];

$sectionLabels = [
    'achats' => '🧾 Facture fournisseur',
    'ventes' => '💰 Facture vente',
    'banque' => '🏦 Relevé bancaire',
    'caisse' => '💵 Caisse',
    'paie'   => '👤 Paie',
];
?>

<div style="padding:24px;max-width:1300px;margin:0 auto;">

    <!-- Header -->
    <div style="margin-bottom:18px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
        <div>
            <a href="/cabinet/ai" style="color:var(--text-light);text-decoration:none;font-size:.85rem;">← Assistant IA</a>
            <h1 style="font-size:1.6rem;color:var(--navy);margin:8px 0 4px 0;">📜 Historique extractions IA</h1>
            <p style="color:#7e9094;margin:0;font-size:.92rem;">
                Toutes vos extractions, en cours et passées.
            </p>
        </div>
        <a href="/cabinet/ai" style="background:linear-gradient(135deg,#155059,#155059);color:#fff;padding:9px 18px;border-radius:6px;text-decoration:none;font-size:.85rem;font-weight:600;">
            🤖 Nouvelle extraction
        </a>
    </div>

    <?php if ($flash): ?>
    <div style="margin-bottom:16px;padding:12px 16px;border-radius:10px;background:<?= $flash['type']==='success'?'#e6f6ef':'#fce9e7' ?>;color:<?= $flash['type']==='success'?'#1f9d6b':'#b8392f' ?>;font-size:.88rem;">
        <?= e($flash['message']) ?>
    </div>
    <?php endif; ?>

    <!-- Bandeau pending -->
    <?php if ($countPending > 0): ?>
    <div style="background:linear-gradient(135deg,#22808f 0%,#22808f 100%);color:#fff;border-radius:10px;padding:14px 18px;margin-bottom:18px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
        <div>
            <div style="font-weight:700;font-size:.95rem;">⏳ <?= (int)$countPending ?> extraction<?= $countPending > 1 ? 's' : '' ?> en cours</div>
            <div style="font-size:.78rem;opacity:.9;margin-top:2px;">Le cron traite la queue toutes les 5 minutes. Cette page se rafraîchit automatiquement.</div>
        </div>
        <button type="button" onclick="window.location.reload()" style="background:rgba(255,255,255,.2);color:#fff;border:0;padding:7px 14px;border-radius:6px;font-size:.82rem;cursor:pointer;font-weight:600;">
            🔄 Rafraîchir
        </button>
    </div>
    <?php endif; ?>

    <!-- Tableau jobs -->
    <div style="background:#fff;border-radius:10px;box-shadow:0 2px 6px rgba(0,0,0,.06);overflow:hidden;">

        <?php if (empty($jobs)): ?>
        <div style="text-align:center;padding:60px 30px;color:#9aa9ab;">
            <div style="font-size:3rem;margin-bottom:10px;">🤖</div>
            <div style="font-size:1rem;color:var(--navy);font-weight:600;margin-bottom:6px;">Aucune extraction effectuée</div>
            <p style="margin:0;font-size:.86rem;">Lancez votre première extraction depuis l'<a href="/cabinet/ai" style="color:#155059;font-weight:600;">Assistant IA</a>.</p>
        </div>
        <?php else: ?>
        <div style="overflow-x:auto;">
            <table style="width:100%;border-collapse:collapse;font-size:.85rem;">
                <thead style="background:#f4f7f7;border-bottom:2px solid #dde6e6;">
                    <tr>
                        <th style="padding:10px 12px;text-align:left;font-weight:700;color:#5a6b6e;">#</th>
                        <th style="padding:10px 12px;text-align:left;font-weight:700;color:#5a6b6e;">Date</th>
                        <th style="padding:10px 12px;text-align:left;font-weight:700;color:#5a6b6e;">Type</th>
                        <th style="padding:10px 12px;text-align:left;font-weight:700;color:#5a6b6e;">Fichier</th>
                        <th style="padding:10px 12px;text-align:left;font-weight:700;color:#5a6b6e;">Utilisateur</th>
                        <th style="padding:10px 12px;text-align:center;font-weight:700;color:#5a6b6e;">Statut</th>
                        <th style="padding:10px 12px;text-align:center;font-weight:700;color:#5a6b6e;">Lignes</th>
                        <th style="padding:10px 12px;text-align:center;font-weight:700;color:#5a6b6e;">Confiance</th>
                        <th style="padding:10px 12px;text-align:right;font-weight:700;color:#5a6b6e;">Coût</th>
                        <th style="padding:10px 12px;text-align:center;font-weight:700;color:#5a6b6e;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($jobs as $j):
                        $statusKey = (string)$j['status'];
                        $cfg = $statusConfig[$statusKey] ?? $statusConfig['pending'];
                        $isPending = in_array($statusKey, ['pending','processing']);
                        $sectionLabel = $sectionLabels[$j['section']] ?? $j['section'];
                    ?>
                    <tr style="border-bottom:1px solid #eaf0f0;<?= $isPending ? 'background:#fdf3dd;' : '' ?>">
                        <td style="padding:9px 12px;color:#9aa9ab;font-weight:700;">#<?= (int)$j['id'] ?></td>
                        <td style="padding:9px 12px;color:#7e9094;white-space:nowrap;font-size:.8rem;">
                            <?= e(date('d/m H:i', strtotime($j['created_at']))) ?>
                        </td>
                        <td style="padding:9px 12px;color:#155059;font-size:.82rem;font-weight:600;">
                            <?= e($sectionLabel) ?>
                        </td>
                        <td style="padding:9px 12px;color:#155059;font-size:.82rem;max-width:280px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="<?= e($j['file_name']) ?>">
                            <?= e($j['file_name']) ?>
                        </td>
                        <td style="padding:9px 12px;color:#7e9094;font-size:.82rem;">
                            <?= e(trim($j['user_name'] ?? '') ?: '—') ?>
                        </td>
                        <td style="padding:9px 12px;text-align:center;">
                            <span style="background:<?= e($cfg['bg']) ?>;color:<?= e($cfg['color']) ?>;padding:4px 10px;border-radius:10px;font-size:.74rem;font-weight:700;">
                                <?= $cfg['icon'] ?> <?= e($cfg['label']) ?>
                            </span>
                        </td>
                        <td style="padding:9px 12px;text-align:center;color:<?= ($j['entries_count'] ?? 0) > 0 ? '#1f9d6b' : '#9aa9ab' ?>;font-weight:700;">
                            <?= $j['entries_count'] !== null ? (int)$j['entries_count'] : '—' ?>
                        </td>
                        <td style="padding:9px 12px;text-align:center;font-weight:700;<?= isset($j['confidence']) && $j['confidence'] !== null ? 'color:'.($j['confidence'] >= 85 ? '#1f9d6b' : ($j['confidence'] >= 60 ? '#e0a82e' : '#e0564a')).';' : 'color:#9aa9ab;' ?>">
                            <?= $j['confidence'] !== null ? (int)$j['confidence'] . '%' : '—' ?>
                        </td>
                        <td style="padding:9px 12px;text-align:right;color:#e0a82e;font-size:.8rem;">
                            <?= isset($j['cost_eur']) && $j['cost_eur'] !== null ? number_format((float)$j['cost_eur'], 4, ',', ' ') . '€' : '—' ?>
                        </td>
                        <td style="padding:9px 12px;text-align:center;">
                            <?php if ($statusKey === 'done'): ?>
                            <button type="button" onclick="viewJobResult(<?= (int)$j['id'] ?>)"
                                style="background:#155059;color:#fff;padding:4px 10px;border:0;border-radius:6px;font-size:.74rem;cursor:pointer;font-weight:600;">
                                👁 Voir
                            </button>
                            <?php elseif ($statusKey === 'pending'): ?>
                            <button type="button" onclick="cancelJob(<?= (int)$j['id'] ?>, this)"
                                style="background:#fce9e7;color:#b8392f;padding:4px 10px;border:0;border-radius:6px;font-size:.74rem;cursor:pointer;font-weight:600;">
                                ❌ Annuler
                            </button>
                            <?php elseif ($statusKey === 'failed' && !empty($j['error_message'])): ?>
                            <button type="button" onclick="alert('Erreur :\n\n' + decodeURIComponent('<?= rawurlencode($j['error_message']) ?>'))"
                                style="background:#fdf3dd;color:#c98a1e;padding:4px 10px;border:0;border-radius:6px;font-size:.74rem;cursor:pointer;font-weight:600;">
                                💬 Erreur
                            </button>
                            <?php else: ?>
                            <span style="color:#b6c4c4;font-size:.74rem;">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

</div>

<!-- Modal résultat -->
<div id="resultModal" style="display:none;position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(15,23,42,.8);z-index:1000;justify-content:center;align-items:center;padding:20px;">
    <div style="background:#fff;border-radius:14px;max-width:1100px;width:100%;max-height:90vh;overflow-y:auto;box-shadow:0 20px 60px rgba(0,0,0,.4);">
        <div style="padding:18px 22px;border-bottom:1px solid #dde6e6;display:flex;justify-content:space-between;align-items:center;">
            <h2 id="modalTitle" style="margin:0;font-size:1.15rem;color:var(--navy);">📋 Résultat extraction</h2>
            <button type="button" onclick="closeModal()" style="background:#eaf0f0;border:0;width:32px;height:32px;border-radius:6px;font-size:1.2rem;cursor:pointer;">×</button>
        </div>
        <div id="modalContent" style="padding:18px 22px;"></div>
    </div>
</div>

<script>
async function viewJobResult(jobId) {
    const r = await fetch('/cabinet/ai/job-status?job_id=' + jobId, { credentials: 'same-origin' });
    const data = await r.json();
    if (!data.success || !data.job || !data.job.result) {
        alert('❌ Résultat indisponible');
        return;
    }

    const job = data.job;
    const result = job.result;
    const entries = result.entries || [];

    let html = `
        <div style="background:#f4f7f7;padding:12px 16px;border-radius:10px;margin-bottom:14px;font-size:.85rem;">
            <strong>📄 Fichier :</strong> ${escapeHtml(job.file_name)}<br>
            <strong>Section :</strong> ${escapeHtml(job.section)}<br>
            <strong>Confiance :</strong> ${job.confidence}%<br>
            <strong>Lignes extraites :</strong> ${entries.length}<br>
            <strong>Coût :</strong> ${(job.cost_eur || 0).toFixed(4).replace('.',',')}€
        </div>
    `;

    if (entries.length === 0) {
        html += '<div style="text-align:center;padding:30px;color:#9aa9ab;">⚠️ Aucune donnée extraite</div>';
    } else {
        html += '<div style="max-height:500px;overflow:auto;border:1px solid #dde6e6;border-radius:10px;">';
        html += '<table style="width:100%;border-collapse:collapse;font-size:.78rem;">';
        html += '<thead style="background:#f4f7f7;position:sticky;top:0;"><tr>';
        ['Date','Tiers','ICE','Réf','Description','HT','TVA','TTC','Mode'].forEach(h => {
            html += '<th style="padding:6px 8px;text-align:left;border-bottom:2px solid #dde6e6;">' + h + '</th>';
        });
        html += '</tr></thead><tbody>';
        entries.forEach(e => {
            html += '<tr style="border-bottom:1px solid #eaf0f0;">';
            html += '<td style="padding:5px 8px;">' + escapeHtml(e.date_piece || '—') + '</td>';
            html += '<td style="padding:5px 8px;">' + escapeHtml(e.tiers || '—') + '</td>';
            html += '<td style="padding:5px 8px;font-family:monospace;">' + escapeHtml(e.tiers_ice || '—') + '</td>';
            html += '<td style="padding:5px 8px;">' + escapeHtml(e.reference || '—') + '</td>';
            html += '<td style="padding:5px 8px;max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="' + escapeHtml(e.description || '') + '">' + escapeHtml(e.description || '—') + '</td>';
            html += '<td style="padding:5px 8px;text-align:right;">' + formatMoney(e.montant_ht) + '</td>';
            html += '<td style="padding:5px 8px;text-align:right;">' + formatMoney(e.montant_tva) + '</td>';
            html += '<td style="padding:5px 8px;text-align:right;font-weight:600;">' + formatMoney(e.montant_ttc) + '</td>';
            html += '<td style="padding:5px 8px;">' + escapeHtml(e.mode_paiement || '—') + '</td>';
            html += '</tr>';
        });
        html += '</tbody></table></div>';
        html += '<div style="margin-top:14px;text-align:right;"><button onclick="copyJsonToClipboard(' + jobId + ')" style="padding:8px 16px;background:#155059;color:#fff;border:0;border-radius:6px;cursor:pointer;font-size:.85rem;font-weight:600;">📋 Copier (JSON)</button></div>';
    }

    document.getElementById('modalContent').innerHTML = html;
    document.getElementById('modalTitle').textContent = '📋 Job #' + jobId + ' — ' + job.file_name;
    document.getElementById('resultModal').style.display = 'flex';

    // Stocker pour copy
    window._currentJobResult = result;
}

function closeModal() {
    document.getElementById('resultModal').style.display = 'none';
}

async function cancelJob(jobId, btn) {
    if (!confirm('Annuler cette extraction ?')) return;
    btn.disabled = true;
    btn.textContent = '⏳';

    const fd = new FormData();
    fd.append('_token', '<?= Csrf::token() ?>');
    fd.append('job_id', jobId);

    const r = await fetch('/cabinet/ai/job-cancel', { method: 'POST', body: fd, credentials: 'same-origin' });
    const data = await r.json();
    if (data.success) {
        window.location.reload();
    } else {
        alert('❌ ' + (data.error || 'Annulation impossible'));
        btn.disabled = false;
        btn.textContent = '❌ Annuler';
    }
}

function copyJsonToClipboard(jobId) {
    if (!window._currentJobResult) return;
    navigator.clipboard.writeText(JSON.stringify(window._currentJobResult.entries || [], null, 2))
        .then(() => alert('✅ Données copiées'))
        .catch(() => alert('❌ Erreur copie'));
}

function escapeHtml(s) {
    if (s === null || s === undefined) return '';
    return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

function formatMoney(v) {
    if (v === null || v === undefined || v === '') return '—';
    const n = parseFloat(v);
    if (isNaN(n)) return escapeHtml(String(v));
    return n.toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

// Auto-refresh si jobs pending
<?php if ($countPending > 0): ?>
setTimeout(() => window.location.reload(), 30000); // 30s
<?php endif; ?>

// Fermer modal au clic extérieur
document.getElementById('resultModal').addEventListener('click', (e) => {
    if (e.target.id === 'resultModal') closeModal();
});
</script>
