<?php
/**
 * Vue : rapports rentabilité - historique + génération.
 * Variables : $rapports, $availableRecipients
 */
$flash = getFlash();
?>

<div style="padding:24px;max-width:1300px;margin:0 auto;">

    <!-- Header -->
    <div style="margin-bottom:18px;">
        <h1 style="font-size:1.7rem;color:var(--navy);margin:0 0 4px 0;">📑 Rapports de rentabilité</h1>
        <p style="color:#7e9094;margin:0;font-size:.92rem;">
            Générez et consultez les rapports PDF complets (synthèse, classement clients, performance équipe, recommandations).
        </p>
    </div>

    <?php if ($flash): ?>
    <div style="margin-bottom:16px;padding:12px 16px;border-radius:10px;background:<?= $flash['type']==='success'?'#e6f6ef':($flash['type']==='warning'?'#fdf3dd':'#fce9e7') ?>;color:<?= $flash['type']==='success'?'#1f9d6b':($flash['type']==='warning'?'#c98a1e':'#b8392f') ?>;font-size:.88rem;">
        <?= e($flash['message']) ?>
    </div>
    <?php endif; ?>

    <!-- Génération de rapport -->
    <div style="background:#fff;border-radius:10px;box-shadow:0 2px 6px rgba(0,0,0,.06);margin-bottom:18px;overflow:hidden;">
        <div style="padding:14px 22px;background:linear-gradient(135deg,#155059,#155059);color:#fff;">
            <h3 style="margin:0;font-size:1.05rem;font-weight:700;">➕ Générer un nouveau rapport</h3>
            <p style="margin:4px 0 0;font-size:.82rem;opacity:.85;">Choisissez la période et générez instantanément un PDF complet 6 pages.</p>
        </div>

        <form method="POST" action="/rapports-rentabilite/generate" id="generateForm" style="padding:18px 22px;">
            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:14px;">
                <!-- Période -->
                <div>
                    <label style="display:block;font-weight:600;color:var(--navy);font-size:.88rem;margin-bottom:6px;">📅 Période</label>
                    <select name="period" id="periodSelect" onchange="toggleCustomDates()" style="width:100%;padding:9px 12px;border:1px solid #b6c4c4;border-radius:6px;font-size:.9rem;background:#fff;">
                        <option value="last_month">Mois précédent</option>
                        <option value="current_month">Mois en cours</option>
                        <option value="last_quarter">Trimestre précédent</option>
                        <option value="current_quarter">Trimestre en cours</option>
                        <option value="ytd">Année en cours (YTD)</option>
                        <option value="last_year">Année précédente</option>
                        <option value="last_12_months">12 derniers mois</option>
                        <option value="custom">Personnalisée…</option>
                    </select>
                </div>

                <div id="customDates" style="display:none;">
                    <label style="display:block;font-weight:600;color:var(--navy);font-size:.88rem;margin-bottom:6px;">Plage personnalisée</label>
                    <div style="display:flex;gap:8px;">
                        <input type="date" name="date_from" placeholder="Du" style="flex:1;padding:9px 12px;border:1px solid #b6c4c4;border-radius:6px;font-size:.9rem;">
                        <input type="date" name="date_to" placeholder="Au" value="<?= date('Y-m-d') ?>" style="flex:1;padding:9px 12px;border:1px solid #b6c4c4;border-radius:6px;font-size:.9rem;">
                    </div>
                </div>
            </div>

            <!-- Option : envoyer après génération -->
            <details style="margin-bottom:14px;background:#f4f7f7;border-radius:6px;padding:0;border:1px solid #dde6e6;">
                <summary style="padding:10px 14px;cursor:pointer;font-weight:600;color:var(--navy);font-size:.88rem;">
                    📧 Envoyer aussi par email après génération (optionnel)
                </summary>
                <div style="padding:12px 14px 14px;border-top:1px solid #dde6e6;">
                    <input type="hidden" name="send_after_unset" value="">
                    <label style="display:flex;align-items:center;gap:8px;margin-bottom:10px;cursor:pointer;">
                        <input type="checkbox" name="send_after" value="1">
                        <span style="font-size:.86rem;">Envoyer aux destinataires sélectionnés ci-dessous</span>
                    </label>

                    <div style="margin-bottom:10px;">
                        <label style="display:block;font-size:.82rem;color:#7e9094;font-weight:600;margin-bottom:6px;">👥 Destinataires</label>
                        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:6px;">
                            <?php foreach ($availableRecipients as $u): ?>
                            <label style="display:flex;align-items:center;gap:8px;padding:7px 10px;background:#fff;border:1px solid #dde6e6;border-radius:6px;cursor:pointer;">
                                <input type="checkbox" name="recipients[]" value="<?= (int)$u['id'] ?>" style="width:14px;height:14px;cursor:pointer;">
                                <div style="flex:1;min-width:0;">
                                    <div style="font-size:.82rem;color:var(--navy);font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                        <?= e(trim(($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? ''))) ?>
                                    </div>
                                    <div style="font-size:.7rem;color:#9aa9ab;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                        <?= e($u['email']) ?>
                                    </div>
                                </div>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div>
                        <label style="display:block;font-size:.82rem;color:#7e9094;font-weight:600;margin-bottom:6px;">💬 Message (optionnel)</label>
                        <textarea name="email_message" rows="2" placeholder="Mot personnalisé à inclure dans l'email…" style="width:100%;padding:8px 10px;border:1px solid #b6c4c4;border-radius:6px;font-size:.85rem;font-family:inherit;resize:vertical;"></textarea>
                    </div>
                </div>
            </details>

            <div style="display:flex;justify-content:flex-end;gap:10px;">
                <button type="submit" id="generateBtn" style="padding:11px 24px;background:linear-gradient(135deg,#1f9d6b,#1f9d6b);color:#fff;border:0;border-radius:6px;font-size:.9rem;font-weight:600;cursor:pointer;">
                    📥 Générer le rapport PDF
                </button>
            </div>
        </form>
    </div>

    <!-- Historique -->
    <div style="background:#fff;border-radius:10px;box-shadow:0 2px 6px rgba(0,0,0,.06);overflow:hidden;">
        <div style="padding:14px 22px;background:#f4f7f7;border-bottom:2px solid #dde6e6;">
            <h3 style="margin:0;color:var(--navy);font-size:1.05rem;font-weight:700;">
                📜 Historique des rapports — <?= count($rapports) ?> rapport<?= count($rapports) > 1 ? 's' : '' ?>
            </h3>
        </div>

        <?php if (empty($rapports)): ?>
        <div style="text-align:center;padding:50px 30px;color:#9aa9ab;">
            <div style="font-size:3rem;margin-bottom:14px;">📑</div>
            <h3 style="margin:0 0 8px;color:var(--navy);">Aucun rapport généré</h3>
            <p style="margin:0;font-size:.9rem;">Utilisez le formulaire ci-dessus pour générer votre premier rapport.</p>
        </div>
        <?php else: ?>
        <div style="overflow-x:auto;">
            <table style="width:100%;border-collapse:collapse;font-size:.86rem;">
                <thead style="background:#f4f7f7;border-bottom:1px solid #dde6e6;">
                    <tr>
                        <th style="padding:10px 12px;text-align:left;font-weight:700;color:#5a6b6e;">Période</th>
                        <th style="padding:10px 12px;text-align:left;font-weight:700;color:#5a6b6e;">Date génération</th>
                        <th style="padding:10px 12px;text-align:left;font-weight:700;color:#5a6b6e;">Généré par</th>
                        <th style="padding:10px 12px;text-align:right;font-weight:700;color:#5a6b6e;">Revenus</th>
                        <th style="padding:10px 12px;text-align:right;font-weight:700;color:#5a6b6e;">Marge</th>
                        <th style="padding:10px 12px;text-align:center;font-weight:700;color:#5a6b6e;">Marge %</th>
                        <th style="padding:10px 12px;text-align:center;font-weight:700;color:#5a6b6e;">Envois</th>
                        <th style="padding:10px 12px;text-align:center;font-weight:700;color:#5a6b6e;">Taille</th>
                        <th style="padding:10px 12px;text-align:center;font-weight:700;color:#5a6b6e;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rapports as $r):
                        $marginPct = (float)$r['margin_pct'];
                        $marginColor = $marginPct >= 30 ? '#1f9d6b' : ($marginPct >= 10 ? '#e0a82e' : ($marginPct >= 0 ? '#c98a1e' : '#e0564a'));
                    ?>
                    <tr id="rapport-<?= (int)$r['id'] ?>" style="border-bottom:1px solid #eaf0f0;">
                        <td style="padding:9px 12px;color:var(--navy);font-weight:600;">
                            <?= e($r['period_label']) ?>
                            <div style="font-size:.72rem;color:#9aa9ab;margin-top:2px;font-weight:400;">
                                <?= e(date('d/m/Y', strtotime($r['period_from']))) ?> → <?= e(date('d/m/Y', strtotime($r['period_to']))) ?>
                            </div>
                        </td>
                        <td style="padding:9px 12px;color:#7e9094;font-size:.8rem;">
                            <?= e(date('d/m/Y H:i', strtotime($r['generated_at']))) ?>
                        </td>
                        <td style="padding:9px 12px;color:#7e9094;font-size:.82rem;">
                            <?= e(trim($r['user_name'] ?? '') ?: '—') ?>
                        </td>
                        <td style="padding:9px 12px;text-align:right;color:#22808f;font-weight:600;">
                            <?= number_format((float)$r['total_revenue'], 0, ',', ' ') ?>
                        </td>
                        <td style="padding:9px 12px;text-align:right;color:<?= $marginColor ?>;font-weight:700;">
                            <?= number_format((float)$r['total_margin'], 0, ',', ' ') ?>
                        </td>
                        <td style="padding:9px 12px;text-align:center;">
                            <span style="background:<?= $marginColor ?>15;color:<?= $marginColor ?>;padding:3px 8px;border-radius:10px;font-size:.74rem;font-weight:700;">
                                <?= number_format($marginPct, 1, ',', ' ') ?>%
                            </span>
                        </td>
                        <td style="padding:9px 12px;text-align:center;color:#7e9094;">
                            <?php if ((int)$r['sent_count'] > 0): ?>
                            <span title="<?= e($r['sent_to'] ?? '') ?>" style="background:#e6f6ef;color:#1f9d6b;padding:2px 8px;border-radius:10px;font-size:.74rem;font-weight:600;">
                                📧 <?= (int)$r['sent_count'] ?>
                            </span>
                            <?php else: ?>
                            <span style="color:#b6c4c4;font-size:.74rem;">—</span>
                            <?php endif; ?>
                        </td>
                        <td style="padding:9px 12px;text-align:center;color:#9aa9ab;font-size:.78rem;">
                            <?= (int)$r['file_size_kb'] ?> KB
                        </td>
                        <td style="padding:9px 12px;text-align:center;white-space:nowrap;">
                            <a href="/rapports-rentabilite/download?id=<?= (int)$r['id'] ?>"
                               style="background:#155059;color:#fff;padding:5px 10px;border:0;border-radius:6px;font-size:.74rem;text-decoration:none;font-weight:600;display:inline-block;margin-right:4px;">
                                📥 Télécharger
                            </a>
                            <button type="button" onclick="openSendModal(<?= (int)$r['id'] ?>, '<?= e(addslashes($r['period_label'])) ?>')"
                                style="background:#22808f;color:#fff;padding:5px 10px;border:0;border-radius:6px;font-size:.74rem;cursor:pointer;font-weight:600;margin-right:4px;">
                                📧 Envoyer
                            </button>
                            <button type="button" onclick="confirmDelete(<?= (int)$r['id'] ?>)"
                                style="background:#fce9e7;color:#b8392f;padding:5px 8px;border:0;border-radius:6px;font-size:.74rem;cursor:pointer;font-weight:600;">
                                🗑
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

</div>

<!-- Modal Envoi -->
<div id="sendModal" style="display:none;position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(15,23,42,.7);z-index:1000;justify-content:center;align-items:center;padding:20px;">
    <div style="background:#fff;border-radius:10px;max-width:600px;width:100%;box-shadow:0 20px 60px rgba(0,0,0,.4);">
        <form method="POST" action="/rapports-rentabilite/send">
            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
            <input type="hidden" name="rapport_id" id="modalRapportId">

            <div style="padding:18px 22px;border-bottom:1px solid #dde6e6;">
                <h3 style="margin:0;font-size:1.1rem;color:var(--navy);">📧 Envoyer le rapport par email</h3>
                <div id="modalPeriodLabel" style="font-size:.82rem;color:#7e9094;margin-top:4px;"></div>
            </div>

            <div style="padding:18px 22px;">
                <label style="display:block;font-size:.86rem;color:#7e9094;font-weight:600;margin-bottom:8px;">👥 Destinataires</label>
                <div style="display:flex;flex-direction:column;gap:6px;max-height:240px;overflow-y:auto;margin-bottom:14px;">
                    <?php foreach ($availableRecipients as $u): ?>
                    <label style="display:flex;align-items:center;gap:8px;padding:8px 10px;background:#f4f7f7;border-radius:6px;cursor:pointer;">
                        <input type="checkbox" name="recipients[]" value="<?= (int)$u['id'] ?>" style="width:14px;height:14px;cursor:pointer;">
                        <div style="flex:1;">
                            <div style="font-size:.84rem;color:var(--navy);font-weight:600;">
                                <?= e(trim(($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? ''))) ?>
                            </div>
                            <div style="font-size:.74rem;color:#9aa9ab;">
                                <?= e($u['email']) ?> · <?= e($u['role_label']) ?>
                            </div>
                        </div>
                    </label>
                    <?php endforeach; ?>
                </div>

                <label style="display:block;font-size:.86rem;color:#7e9094;font-weight:600;margin-bottom:6px;">💬 Message (optionnel)</label>
                <textarea name="email_message" rows="3" placeholder="Mot personnalisé à inclure dans l'email…" style="width:100%;padding:10px 12px;border:1px solid #b6c4c4;border-radius:6px;font-size:.85rem;font-family:inherit;resize:vertical;"></textarea>
            </div>

            <div style="padding:14px 22px;border-top:1px solid #dde6e6;background:#f4f7f7;display:flex;justify-content:flex-end;gap:10px;">
                <button type="button" onclick="closeSendModal()" style="padding:8px 16px;background:#fff;color:#7e9094;border:1px solid #b6c4c4;border-radius:6px;font-size:.85rem;cursor:pointer;">
                    Annuler
                </button>
                <button type="submit" style="padding:8px 18px;background:#22808f;color:#fff;border:0;border-radius:6px;font-size:.85rem;cursor:pointer;font-weight:600;">
                    📧 Envoyer
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Form Delete (caché) -->
<form id="deleteForm" method="POST" action="/rapports-rentabilite/delete" style="display:none;">
    <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
    <input type="hidden" name="rapport_id" id="deleteRapportId">
</form>

<script>
function toggleCustomDates() {
    const period = document.getElementById('periodSelect').value;
    document.getElementById('customDates').style.display = period === 'custom' ? 'block' : 'none';
}

function openSendModal(rapportId, periodLabel) {
    document.getElementById('modalRapportId').value = rapportId;
    document.getElementById('modalPeriodLabel').textContent = periodLabel;
    document.getElementById('sendModal').style.display = 'flex';
}

function closeSendModal() {
    document.getElementById('sendModal').style.display = 'none';
}

function confirmDelete(rapportId) {
    if (!confirm('Supprimer définitivement ce rapport ?')) return;
    document.getElementById('deleteRapportId').value = rapportId;
    document.getElementById('deleteForm').submit();
}

document.getElementById('sendModal').addEventListener('click', (e) => {
    if (e.target.id === 'sendModal') closeSendModal();
});

// Loader sur génération
document.getElementById('generateForm').addEventListener('submit', () => {
    const btn = document.getElementById('generateBtn');
    btn.disabled = true;
    btn.innerHTML = '⏳ Génération en cours…';
});
</script>
