<?php
/**
 * Vue : queue des auto-relances en attente.
 * Variables : $autoCandidates, $semiCandidates, $recentSent, $cabinetId
 */
$flash = getFlash();

$levelLabels = [
    1 => ['icon' => '🟢', 'label' => 'J+7 Rappel',     'color' => '#1f9d6b'],
    2 => ['icon' => '🟡', 'label' => 'J+15 Relance',   'color' => '#e0a82e'],
    3 => ['icon' => '🟠', 'label' => 'J+30 Demeure',   'color' => '#c98a1e'],
    4 => ['icon' => '🔴', 'label' => 'J+45 Final',     'color' => '#e0564a'],
];

$totalAuto = count($autoCandidates);
$totalSemi = count($semiCandidates);
?>

<div style="padding:24px;max-width:1300px;margin:0 auto;">

    <!-- Breadcrumb + titre -->
    <div style="margin-bottom:18px;">
        <a href="/facturation" style="color:var(--text-light);text-decoration:none;font-size:.85rem;">← Facturation</a>
        <h1 style="font-size:1.6rem;color:var(--navy);margin:8px 0 4px 0;">
            📤 Queue auto-relances
        </h1>
        <p style="color:#7e9094;margin:0;font-size:.92rem;">
            Factures candidates à relance détectées par le système.
        </p>
    </div>

    <?php if ($flash): ?>
    <div style="margin-bottom:16px;padding:12px 16px;border-radius:10px;background:<?= $flash['type']==='success'?'#e6f6ef':($flash['type']==='error'?'#fce9e7':($flash['type']==='warning'?'#fdf3dd':'#e6f1f9')) ?>;color:<?= $flash['type']==='success'?'#1f9d6b':($flash['type']==='error'?'#b8392f':($flash['type']==='warning'?'#c98a1e':'#155059')) ?>;font-size:.88rem;">
        <?= e($flash['message']) ?>
    </div>
    <?php endif; ?>

    <!-- Stats -->
    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-bottom:22px;">
        <div style="background:#fff;border-radius:10px;padding:14px 18px;box-shadow:0 2px 6px rgba(0,0,0,.06);border-left:4px solid #c98a1e;">
            <div style="font-size:.74rem;color:#666;text-transform:uppercase;letter-spacing:1px;font-weight:600;">✋ Semi-auto à valider</div>
            <div style="font-size:1.6rem;font-weight:800;color:var(--navy);margin-top:4px;"><?= $totalSemi ?></div>
        </div>
        <div style="background:#fff;border-radius:10px;padding:14px 18px;box-shadow:0 2px 6px rgba(0,0,0,.06);border-left:4px solid #7a5bd6;">
            <div style="font-size:.74rem;color:#666;text-transform:uppercase;letter-spacing:1px;font-weight:600;">🤖 Auto (envoi prochain cron)</div>
            <div style="font-size:1.6rem;font-weight:800;color:var(--navy);margin-top:4px;"><?= $totalAuto ?></div>
        </div>
        <div style="background:#fff;border-radius:10px;padding:14px 18px;box-shadow:0 2px 6px rgba(0,0,0,.06);border-left:4px solid #22808f;">
            <div style="font-size:.74rem;color:#666;text-transform:uppercase;letter-spacing:1px;font-weight:600;">📤 Envoyées (30j)</div>
            <div style="font-size:1.6rem;font-weight:800;color:var(--navy);margin-top:4px;"><?= count($recentSent) ?></div>
        </div>
    </div>

    <!-- Lien vers config -->
    <div style="text-align:right;margin-bottom:14px;display:flex;justify-content:flex-end;gap:14px;">
        <a href="/facturation/auto-relances-stats" style="color:#22808f;text-decoration:none;font-size:.85rem;font-weight:600;">📊 Statistiques →</a>
        <a href="/parametrage/auto-relances" style="color:#155059;text-decoration:none;font-size:.85rem;font-weight:600;">⚙️ Configurer les règles →</a>
    </div>

    <!-- ============================================================ -->
    <!-- SECTION 1 : Candidates SEMI-AUTO à valider manuellement -->
    <!-- ============================================================ -->
    <div style="background:#fff;border-radius:10px;box-shadow:0 2px 6px rgba(0,0,0,.06);margin-bottom:22px;overflow:hidden;">
        <div style="padding:14px 20px;background:linear-gradient(135deg,#c98a1e 0%,#c98a1e 100%);color:#fff;">
            <h2 style="margin:0;font-size:1.05rem;font-weight:700;">
                ✋ Semi-auto — À valider manuellement
                <small style="opacity:.85;font-weight:400;">(<?= $totalSemi ?> facture<?= $totalSemi > 1 ? 's' : '' ?>)</small>
            </h2>
        </div>

        <?php if ($totalSemi === 0): ?>
        <div style="padding:32px 20px;text-align:center;color:#9aa9ab;">
            <div style="font-size:2.5rem;margin-bottom:8px;">✓</div>
            <p style="margin:0;font-size:.9rem;">Aucune relance en attente de validation.</p>
        </div>
        <?php else: ?>
        <form method="POST" action="/facturation/auto-relances-queue/send-all">
            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
            <div style="overflow-x:auto;">
                <table style="width:100%;border-collapse:collapse;font-size:.86rem;">
                    <thead style="background:#fdf3dd;border-bottom:2px solid #fdf3dd;">
                        <tr>
                            <th style="padding:10px 12px;text-align:left;font-weight:700;color:#c98a1e;width:30px;">
                                <input type="checkbox" id="selectAllSemi" onclick="toggleAllSemi(this)" style="cursor:pointer;">
                            </th>
                            <th style="padding:10px 12px;text-align:left;font-weight:700;color:#c98a1e;">Facture</th>
                            <th style="padding:10px 12px;text-align:left;font-weight:700;color:#c98a1e;">Client</th>
                            <th style="padding:10px 12px;text-align:right;font-weight:700;color:#c98a1e;">Montant dû</th>
                            <th style="padding:10px 12px;text-align:center;font-weight:700;color:#c98a1e;">Retard</th>
                            <th style="padding:10px 12px;text-align:center;font-weight:700;color:#c98a1e;">Niveau</th>
                            <th style="padding:10px 12px;text-align:center;font-weight:700;color:#c98a1e;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($semiCandidates as $idx => $cand):
                            $inv = $cand['invoice'];
                            $level = (int)$cand['level'];
                            $cfg = $levelLabels[$level] ?? null;
                            $amount = (float)$cand['amount_due'];
                            $currency = $inv['currency'] ?: 'MAD';
                        ?>
                        <tr style="border-bottom:1px solid #eaf0f0;" class="semi-row">
                            <td style="padding:10px 12px;">
                                <input type="checkbox" name="invoice_ids[]" value="<?= (int)$inv['id'] ?>"
                                       class="semi-checkbox" style="cursor:pointer;">
                                <input type="hidden" name="levels[]" value="<?= $level ?>">
                            </td>
                            <td style="padding:10px 12px;">
                                <a href="/facturation/show?id=<?= (int)$inv['id'] ?>" style="color:var(--navy);text-decoration:none;font-weight:600;">
                                    <?= e($inv['ref']) ?>
                                </a>
                                <div style="font-size:.74rem;color:#9aa9ab;">Échue le <?= e(date('d/m/Y', strtotime($inv['date_echeance']))) ?></div>
                            </td>
                            <td style="padding:10px 12px;">
                                <?= e($inv['client_name']) ?>
                                <div style="font-size:.74rem;color:#9aa9ab;"><?= e($inv['client_email']) ?></div>
                            </td>
                            <td style="padding:10px 12px;text-align:right;font-weight:700;color:#e0564a;">
                                <?= number_format($amount, 2, ',', ' ') ?> <?= e($currency) ?>
                            </td>
                            <td style="padding:10px 12px;text-align:center;">
                                <span style="background:#fce9e7;color:#b8392f;padding:3px 10px;border-radius:10px;font-size:.74rem;font-weight:700;">
                                    <?= (int)$cand['days_overdue'] ?>j
                                </span>
                            </td>
                            <td style="padding:10px 12px;text-align:center;">
                                <span style="background:<?= e($cfg['color']) ?>15;color:<?= e($cfg['color']) ?>;padding:3px 10px;border-radius:10px;font-size:.74rem;font-weight:700;">
                                    <?= $cfg['icon'] ?> <?= e($cfg['label']) ?>
                                </span>
                            </td>
                            <td style="padding:10px 12px;text-align:center;">
                                <button type="button" onclick="sendOne(<?= (int)$inv['id'] ?>, <?= $level ?>, this)"
                                        style="background:#1f9d6b;color:#fff;padding:5px 14px;border:0;border-radius:6px;font-size:.78rem;cursor:pointer;font-weight:600;">
                                    📧 Envoyer
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Actions de masse -->
            <div style="padding:14px 20px;background:#f4f7f7;border-top:1px solid #dde6e6;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
                <div style="font-size:.82rem;color:#7e9094;">
                    <span id="selectedCount">0</span> facture(s) sélectionnée(s)
                </div>
                <div style="display:flex;gap:8px;">
                    <button type="submit" id="sendBatchBtn" disabled
                            style="background:#1f9d6b;color:#fff;padding:8px 18px;border:0;border-radius:6px;font-size:.85rem;cursor:pointer;font-weight:600;opacity:.5;">
                        ✅ Envoyer la sélection
                    </button>
                </div>
            </div>
        </form>
        <?php endif; ?>
    </div>

    <!-- ============================================================ -->
    <!-- SECTION 2 : Candidates AUTO (envoi prochain cron) -->
    <!-- ============================================================ -->
    <?php if ($totalAuto > 0): ?>
    <div style="background:#fff;border-radius:10px;box-shadow:0 2px 6px rgba(0,0,0,.06);margin-bottom:22px;overflow:hidden;">
        <div style="padding:14px 20px;background:linear-gradient(135deg,#7a5bd6 0%,#7a5bd6 100%);color:#fff;">
            <h2 style="margin:0;font-size:1.05rem;font-weight:700;">
                🤖 Auto — Envoi au prochain cron (8h du matin)
                <small style="opacity:.85;font-weight:400;">(<?= $totalAuto ?> facture<?= $totalAuto > 1 ? 's' : '' ?>)</small>
            </h2>
        </div>

        <div style="overflow-x:auto;">
            <table style="width:100%;border-collapse:collapse;font-size:.86rem;">
                <thead style="background:#f5f0fb;border-bottom:2px solid #cdb8ee;">
                    <tr>
                        <th style="padding:10px 12px;text-align:left;font-weight:700;color:#5a3a8c;">Facture</th>
                        <th style="padding:10px 12px;text-align:left;font-weight:700;color:#5a3a8c;">Client</th>
                        <th style="padding:10px 12px;text-align:right;font-weight:700;color:#5a3a8c;">Montant dû</th>
                        <th style="padding:10px 12px;text-align:center;font-weight:700;color:#5a3a8c;">Retard</th>
                        <th style="padding:10px 12px;text-align:center;font-weight:700;color:#5a3a8c;">Niveau</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($autoCandidates as $cand):
                        $inv = $cand['invoice'];
                        $level = (int)$cand['level'];
                        $cfg = $levelLabels[$level] ?? null;
                        $amount = (float)$cand['amount_due'];
                        $currency = $inv['currency'] ?: 'MAD';
                    ?>
                    <tr style="border-bottom:1px solid #eaf0f0;">
                        <td style="padding:10px 12px;">
                            <a href="/facturation/show?id=<?= (int)$inv['id'] ?>" style="color:var(--navy);text-decoration:none;font-weight:600;">
                                <?= e($inv['ref']) ?>
                            </a>
                            <div style="font-size:.74rem;color:#9aa9ab;">Échue le <?= e(date('d/m/Y', strtotime($inv['date_echeance']))) ?></div>
                        </td>
                        <td style="padding:10px 12px;">
                            <?= e($inv['client_name']) ?>
                            <div style="font-size:.74rem;color:#9aa9ab;"><?= e($inv['client_email']) ?></div>
                        </td>
                        <td style="padding:10px 12px;text-align:right;font-weight:700;color:#e0564a;">
                            <?= number_format($amount, 2, ',', ' ') ?> <?= e($currency) ?>
                        </td>
                        <td style="padding:10px 12px;text-align:center;">
                            <span style="background:#fce9e7;color:#b8392f;padding:3px 10px;border-radius:10px;font-size:.74rem;font-weight:700;">
                                <?= (int)$cand['days_overdue'] ?>j
                            </span>
                        </td>
                        <td style="padding:10px 12px;text-align:center;">
                            <span style="background:<?= e($cfg['color']) ?>15;color:<?= e($cfg['color']) ?>;padding:3px 10px;border-radius:10px;font-size:.74rem;font-weight:700;">
                                <?= $cfg['icon'] ?> <?= e($cfg['label']) ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <!-- ============================================================ -->
    <!-- SECTION 3 : Historique récent (30j) -->
    <!-- ============================================================ -->
    <?php if (!empty($recentSent)): ?>
    <div style="background:#fff;border-radius:10px;box-shadow:0 2px 6px rgba(0,0,0,.06);margin-bottom:22px;overflow:hidden;">
        <div style="padding:14px 20px;background:linear-gradient(135deg,#22808f 0%,#22808f 100%);color:#fff;">
            <h2 style="margin:0;font-size:1.05rem;font-weight:700;">
                📤 Historique récent — 30 derniers jours
                <small style="opacity:.85;font-weight:400;">(<?= count($recentSent) ?> envoi<?= count($recentSent) > 1 ? 's' : '' ?>)</small>
            </h2>
        </div>

        <div style="overflow-x:auto;">
            <table style="width:100%;border-collapse:collapse;font-size:.86rem;">
                <thead style="background:#e6f1f9;border-bottom:2px solid #cfe6f5;">
                    <tr>
                        <th style="padding:10px 12px;text-align:left;font-weight:700;color:#0b2b2f;">Date</th>
                        <th style="padding:10px 12px;text-align:left;font-weight:700;color:#0b2b2f;">Facture</th>
                        <th style="padding:10px 12px;text-align:left;font-weight:700;color:#0b2b2f;">Client</th>
                        <th style="padding:10px 12px;text-align:center;font-weight:700;color:#0b2b2f;">Niveau</th>
                        <th style="padding:10px 12px;text-align:center;font-weight:700;color:#0b2b2f;">Statut email</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentSent as $r):
                        $level = (int)($r['level'] ?? 0);
                        $cfg = $levelLabels[$level] ?? null;
                        $emailStatus = $r['email_status'] ?? 'sent';
                        $statusBadges = [
                            'sent'    => ['#e6f6ef', '#1f9d6b', '✓ envoyé'],
                            'opened'  => ['#e6f1f9', '#155059', '👁 ouvert'],
                            'clicked' => ['#e4e0f7', '#155059', '👆 cliqué'],
                            'failed'  => ['#fce9e7', '#b8392f', '⚠ échec'],
                            'queued'  => ['#fdf3dd', '#c98a1e', '⏳ queue'],
                        ];
                        [$bg, $col, $lbl] = $statusBadges[$emailStatus] ?? ['#eaf0f0', '#7e9094', $emailStatus];
                    ?>
                    <tr style="border-bottom:1px solid #eaf0f0;">
                        <td style="padding:10px 12px;color:#7e9094;font-size:.82rem;">
                            <?= e(date('d/m/Y', strtotime($r['date_sent']))) ?>
                        </td>
                        <td style="padding:10px 12px;">
                            <?php if (!empty($r['invoice_ref'])): ?>
                            <a href="/facturation/show?id=<?= (int)$r['invoice_id'] ?>" style="color:var(--navy);text-decoration:none;font-weight:600;">
                                <?= e($r['invoice_ref']) ?>
                            </a>
                            <?php else: ?>
                            <span style="color:#9aa9ab;">Facture #<?= (int)$r['invoice_id'] ?></span>
                            <?php endif; ?>
                        </td>
                        <td style="padding:10px 12px;">
                            <?= e($r['client_name'] ?? '—') ?>
                        </td>
                        <td style="padding:10px 12px;text-align:center;">
                            <?php if ($cfg): ?>
                            <span style="background:<?= e($cfg['color']) ?>15;color:<?= e($cfg['color']) ?>;padding:3px 10px;border-radius:10px;font-size:.74rem;font-weight:700;">
                                <?= $cfg['icon'] ?> <?= e($cfg['label']) ?>
                            </span>
                            <?php else: ?>
                            <span style="color:#9aa9ab;font-size:.74rem;">—</span>
                            <?php endif; ?>
                        </td>
                        <td style="padding:10px 12px;text-align:center;">
                            <span style="background:<?= $bg ?>;color:<?= $col ?>;padding:3px 10px;border-radius:10px;font-size:.74rem;font-weight:700;">
                                <?= e($lbl) ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

</div>

<script>
// Sélection multiple
function toggleAllSemi(masterCheckbox) {
    document.querySelectorAll('.semi-checkbox').forEach(cb => cb.checked = masterCheckbox.checked);
    updateSelectedCount();
}

function updateSelectedCount() {
    const count = document.querySelectorAll('.semi-checkbox:checked').length;
    document.getElementById('selectedCount').textContent = count;
    const btn = document.getElementById('sendBatchBtn');
    if (btn) {
        btn.disabled = count === 0;
        btn.style.opacity = count === 0 ? '.5' : '1';
    }
}

document.querySelectorAll('.semi-checkbox').forEach(cb => {
    cb.addEventListener('change', updateSelectedCount);
});

// Envoi unitaire AJAX
async function sendOne(invoiceId, level, btn) {
    if (!confirm('Envoyer cette relance par email maintenant ?')) return;

    const originalText = btn.textContent;
    btn.disabled = true;
    btn.textContent = '⏳ ...';

    try {
        const formData = new FormData();
        formData.append('_token', '<?= Csrf::token() ?>');
        formData.append('invoice_id', invoiceId);
        formData.append('level', level);

        const resp = await fetch('/facturation/auto-relances-queue/send', {
            method: 'POST',
            body: formData,
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' }
        });
        const data = await resp.json();

        if (data.ok) {
            btn.textContent = '✓ Envoyé';
            btn.style.background = '#1f9d6b';
            // Retirer la ligne après 1.5s
            setTimeout(() => {
                const row = btn.closest('tr');
                if (row) {
                    row.style.transition = 'opacity .3s';
                    row.style.opacity = '0';
                    setTimeout(() => row.remove(), 300);
                }
            }, 1500);
        } else {
            btn.textContent = '❌ ' + (data.error || 'Erreur');
            btn.style.background = '#e0564a';
            setTimeout(() => {
                btn.textContent = originalText;
                btn.style.background = '#1f9d6b';
                btn.disabled = false;
            }, 3000);
        }
    } catch (err) {
        btn.textContent = '❌ Erreur';
        btn.style.background = '#e0564a';
        setTimeout(() => {
            btn.textContent = originalText;
            btn.style.background = '#1f9d6b';
            btn.disabled = false;
        }, 3000);
    }
}
</script>

<style>
@media (max-width: 900px) {
    div[style*="grid-template-columns:repeat(3,1fr)"] {
        grid-template-columns: 1fr 1fr !important;
    }
}
@media (max-width: 600px) {
    div[style*="grid-template-columns:repeat(3,1fr)"] {
        grid-template-columns: 1fr !important;
    }
}
</style>
