<div style="padding:25px;max-width:1400px;margin:0 auto;">

    <!-- Header -->
    <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:25px;flex-wrap:wrap;gap:15px;">
        <div>
            <h1 style="font-size:1.6rem;color:var(--navy);margin:0 0 6px 0;">📨 Demandes de pièces</h1>
            <p style="color:var(--text-light);margin:0;font-size:.9rem;">
                Suivi des documents attendus et reçus des clients via le portail.
            </p>
        </div>
    </div>

    <!-- Flash -->
    <?php $_flash = getFlash(); ?>
    <?php if ($_flash && $_flash['type'] === 'success'): ?>
    <div style="background:#e6f6ef;border-left:4px solid var(--success);border-radius:6px;padding:12px 16px;margin-bottom:20px;font-size:.9rem;color:#15663f;"><?= e($_flash['message']) ?></div>
    <?php elseif ($_flash && $_flash['type'] === 'error'): ?>
    <div style="background:#fce9e7;border-left:4px solid var(--danger);border-radius:6px;padding:12px 16px;margin-bottom:20px;font-size:.9rem;color:#e0564a;"><?= e($_flash['message']) ?></div>
    <?php endif; ?>

    <!-- Stats -->
    <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(160px, 1fr));gap:12px;margin-bottom:20px;">
        <div style="background:#fff;border-radius:10px;padding:15px;box-shadow:0 2px 6px rgba(0,0,0,.06);border-left:4px solid #e0a82e;">
            <div style="font-size:1.6rem;font-weight:700;color:var(--navy);"><?= $stats['pending'] ?></div>
            <div style="font-size:.8rem;color:var(--text-light);">⏳ En attente</div>
        </div>
        <div style="background:#fff;border-radius:10px;padding:15px;box-shadow:0 2px 6px rgba(0,0,0,.06);border-left:4px solid #2d7fb8;">
            <div style="font-size:1.6rem;font-weight:700;color:var(--navy);"><?= $stats['received'] ?></div>
            <div style="font-size:.8rem;color:var(--text-light);">📥 Reçues</div>
        </div>
        <div style="background:#fff;border-radius:10px;padding:15px;box-shadow:0 2px 6px rgba(0,0,0,.06);border-left:4px solid #1f9d6b;">
            <div style="font-size:1.6rem;font-weight:700;color:var(--navy);"><?= $stats['validated'] ?></div>
            <div style="font-size:.8rem;color:var(--text-light);">✅ Validées</div>
        </div>
        <div style="background:#fff;border-radius:10px;padding:15px;box-shadow:0 2px 6px rgba(0,0,0,.06);border-left:4px solid #e0564a;">
            <div style="font-size:1.6rem;font-weight:700;color:var(--navy);"><?= $stats['rejected'] ?></div>
            <div style="font-size:.8rem;color:var(--text-light);">❌ Rejetées</div>
        </div>
        <div style="background:#fff;border-radius:10px;padding:15px;box-shadow:0 2px 6px rgba(0,0,0,.06);border-left:4px solid #9aa9ab;">
            <div style="font-size:1.6rem;font-weight:700;color:var(--navy);"><?= $stats['skipped'] ?></div>
            <div style="font-size:.8rem;color:var(--text-light);">⏭ Non requises</div>
        </div>
    </div>

    <!-- Filtres -->
    <div style="background:#fff;border-radius:10px;padding:15px;margin-bottom:15px;box-shadow:0 2px 6px rgba(0,0,0,.06);">
        <form method="GET" action="/demande-pieces" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
            <label style="font-size:.85rem;color:var(--navy);font-weight:500;">Filtrer :</label>

            <select name="status" style="padding:7px 10px;border:1px solid #ddd;border-radius:6px;font-size:.85rem;">
                <option value="">Tous les statuts</option>
                <option value="pending"   <?= $statusFilter === 'pending' ? 'selected' : '' ?>>⏳ En attente</option>
                <option value="received"  <?= $statusFilter === 'received' ? 'selected' : '' ?>>📥 Reçues</option>
                <option value="validated" <?= $statusFilter === 'validated' ? 'selected' : '' ?>>✅ Validées</option>
                <option value="rejected"  <?= $statusFilter === 'rejected' ? 'selected' : '' ?>>❌ Rejetées</option>
                <option value="skipped"   <?= $statusFilter === 'skipped' ? 'selected' : '' ?>>⏭ Non requises</option>
            </select>

            <select name="dossier_id" style="padding:7px 10px;border:1px solid #ddd;border-radius:6px;font-size:.85rem;min-width:200px;">
                <option value="">Tous les dossiers</option>
                <?php foreach ($dossiers as $d): ?>
                <option value="<?= (int)$d['id'] ?>" <?= ($dossierFilter ?? 0) == $d['id'] ? 'selected' : '' ?>>
                    <?= e($d['ref']) ?> — <?= e($d['label']) ?>
                </option>
                <?php endforeach; ?>
            </select>

            <button type="submit" style="padding:7px 14px;background:var(--navy);color:#fff;border:0;border-radius:6px;font-size:.82rem;cursor:pointer;">
                Filtrer
            </button>
            <?php if (!empty($statusFilter) || !empty($dossierFilter)): ?>
            <a href="/demande-pieces" style="padding:7px 10px;color:var(--text-light);text-decoration:none;font-size:.82rem;">↺ Effacer</a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Table -->
    <div style="background:#fff;border-radius:10px;overflow:hidden;box-shadow:0 2px 6px rgba(0,0,0,.06);">

        <?php if (empty($requests)): ?>
        <div style="padding:50px 20px;text-align:center;color:var(--text-light);">
            <div style="font-size:3rem;margin-bottom:10px;">📭</div>
            <h3 style="color:var(--navy);margin-bottom:10px;">Aucune demande</h3>
            <p style="font-size:.9rem;">Les demandes de pièces sont créées automatiquement lors de la configuration des dossiers clients (TVA, Bilan, etc.).</p>
        </div>
        <?php else: ?>
        <table style="width:100%;border-collapse:collapse;">
            <thead>
                <tr style="background:#f4f7f7;border-bottom:2px solid #dde6e6;">
                    <th style="padding:12px;text-align:left;font-size:.8rem;color:var(--navy);font-weight:600;">Document attendu</th>
                    <th style="padding:12px;text-align:left;font-size:.8rem;color:var(--navy);font-weight:600;">Dossier / Client</th>
                    <th style="padding:12px;text-align:left;font-size:.8rem;color:var(--navy);font-weight:600;">Période</th>
                    <th style="padding:12px;text-align:center;font-size:.8rem;color:var(--navy);font-weight:600;">Statut</th>
                    <th style="padding:12px;text-align:center;font-size:.8rem;color:var(--navy);font-weight:600;">Fichiers</th>
                    <th style="padding:12px;text-align:left;font-size:.8rem;color:var(--navy);font-weight:600;">Demandé le</th>
                    <th style="padding:12px;text-align:center;font-size:.8rem;color:var(--navy);font-weight:600;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($requests as $r): ?>
                <tr style="border-bottom:1px solid #eaf0f0;">
                    <td style="padding:10px 12px;">
                        <div style="font-weight:600;color:var(--navy);font-size:.9rem;">
                            <?= e($r['cat_icon'] ?? '📄') ?> <?= e($r['cat_label'] ?? 'Document') ?>
                        </div>
                        <div style="font-size:.72rem;color:var(--text-light);"><?= e($r['cat_code'] ?? '') ?></div>
                    </td>
                    <td style="padding:10px 12px;">
                        <?php if ($r['dossier_id']): ?>
                        <a href="/dossiers/show?id=<?= (int)$r['dossier_id'] ?>" style="color:var(--navy);text-decoration:none;font-weight:500;font-size:.85rem;">
                            <?= e($r['dossier_ref']) ?>
                        </a>
                        <div style="font-size:.75rem;color:var(--text-light);"><?= e($r['client_name'] ?? '-') ?></div>
                        <?php else: ?>
                        <span style="color:var(--text-light);font-size:.85rem;">-</span>
                        <?php endif; ?>
                    </td>
                    <td style="padding:10px 12px;font-size:.82rem;color:var(--navy);">
                        <?php
                        // Formatter la période en français à partir des champs
                        $periodDisplay = '-';
                        if (!empty($r['period_volet'])) {
                            $voletIcons = ['tva' => '💰', 'bilan' => '📊', 'social' => '👥', 'autre' => '📁'];
                            $icon = $voletIcons[$r['period_volet']] ?? '📁';
                            $label = ucfirst($r['period_volet']);

                            if ($r['period_frequency'] === 'monthly' && $r['period_month']) {
                                $moisNoms = ['','Jan','Fév','Mar','Avr','Mai','Juin','Juil','Aoû','Sep','Oct','Nov','Déc'];
                                $periodDisplay = $icon . ' ' . $label . ' ' . ($moisNoms[(int)$r['period_month']] ?? '') . ' ' . $r['period_year'];
                            } elseif ($r['period_frequency'] === 'quarterly' && $r['period_quarter']) {
                                $periodDisplay = $icon . ' ' . $label . ' T' . (int)$r['period_quarter'] . ' ' . $r['period_year'];
                            } elseif ($r['period_frequency'] === 'annual') {
                                $periodDisplay = $icon . ' ' . $label . ' ' . $r['period_year'];
                            } else {
                                $periodDisplay = $icon . ' ' . $label . ' ' . ($r['period_year'] ?? '');
                            }
                        }
                        echo e($periodDisplay);
                        ?>
                    </td>
                    <td style="padding:10px 12px;text-align:center;">
                        <?php
                        $statusMap = [
                            'pending'   => ['⏳', 'En attente', '#fdf3dd', '#c98a1e'],
                            'received'  => ['📥', 'Reçue',     '#e6f1f9', '#2d7fb8'],
                            'validated' => ['✅', 'Validée',   '#e6f6ef', '#15663f'],
                            'rejected'  => ['❌', 'Rejetée',   '#fce9e7', '#e0564a'],
                            'skipped'   => ['⏭',  'Non requise', '#eaf0f0', '#666'],
                        ];
                        $s = $statusMap[$r['status']] ?? ['?', $r['status'], '#eee', '#333'];
                        ?>
                        <span style="background:<?= $s[2] ?>;color:<?= $s[3] ?>;padding:3px 10px;border-radius:14px;font-size:.72rem;font-weight:600;">
                            <?= $s[0] ?> <?= $s[1] ?>
                        </span>
                    </td>
                    <td style="padding:10px 12px;text-align:center;font-size:.85rem;color:var(--navy);">
                        <?php if ((int)($r['file_count'] ?? 0) > 0): ?>
                            📎 <?= (int)$r['file_count'] ?>
                        <?php else: ?>
                            <span style="color:var(--text-light);">—</span>
                        <?php endif; ?>
                    </td>
                    <td style="padding:10px 12px;font-size:.78rem;color:var(--text-light);">
                        <?= formatDateTime($r['requested_at']) ?>
                    </td>
                    <td style="padding:10px 12px;text-align:center;white-space:nowrap;">
                        <?php if ($r['status'] === 'received'): ?>
                        <form method="POST" action="/demande-pieces/validate" style="display:inline;">
                            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                            <button type="submit" title="Valider" style="padding:4px 8px;background:#1f9d6b;color:#fff;border:0;border-radius:6px;font-size:.72rem;cursor:pointer;">✅</button>
                        </form>
                        <?php endif; ?>

                        <?php if (in_array($r['status'], ['pending', 'received'])): ?>
                        <form method="POST" action="/demande-pieces/skip" style="display:inline;" data-confirm="Marquer comme non requise ?">
                            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                            <button type="submit" title="Non requise" style="padding:4px 8px;background:#9aa9ab;color:#fff;border:0;border-radius:6px;font-size:.72rem;cursor:pointer;">⏭</button>
                        </form>
                        <?php endif; ?>

                        <?php if ($r['status'] === 'received'): ?>
                        <button onclick="showRejectForm(<?= (int)$r['id'] ?>)" title="Rejeter" style="padding:4px 8px;background:#e0564a;color:#fff;border:0;border-radius:6px;font-size:.72rem;cursor:pointer;">❌</button>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php if ($r['status'] === 'rejected' && !empty($r['rejected_reason'])): ?>
                <tr style="background:#fce9e7;">
                    <td colspan="7" style="padding:8px 20px;font-size:.78rem;color:#e0564a;">
                        <strong>Motif du rejet :</strong> <?= e($r['rejected_reason']) ?>
                    </td>
                </tr>
                <?php endif; ?>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>

        <?= $pagination->render('/demande-pieces') ?>
    </div>
</div>

<!-- Modal rejet -->
<div id="rejectModal" style="display:none;position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(0,0,0,.5);z-index:9999;align-items:center;justify-content:center;">
    <div style="background:#fff;border-radius:10px;padding:25px;max-width:500px;width:90%;">
        <h3 style="margin:0 0 15px 0;color:var(--navy);">❌ Rejeter la demande</h3>
        <form method="POST" action="/demande-pieces/reject" id="rejectForm">
            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
            <input type="hidden" name="id" id="rejectId" value="">
            <label style="display:block;font-size:.85rem;color:var(--navy);font-weight:500;margin-bottom:6px;">Motif du rejet * :</label>
            <textarea name="reason" required rows="4" placeholder="Ex: Document illisible, mauvaise période..." style="width:100%;padding:10px;border:1px solid #ddd;border-radius:6px;font-size:.88rem;resize:vertical;"></textarea>
            <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:15px;">
                <button type="button" onclick="hideRejectForm()" style="padding:8px 16px;background:#eaf0f0;color:#555;border:0;border-radius:6px;cursor:pointer;">Annuler</button>
                <button type="submit" style="padding:8px 16px;background:#e0564a;color:#fff;border:0;border-radius:6px;font-weight:600;cursor:pointer;">Rejeter</button>
            </div>
        </form>
    </div>
</div>

<script>
function showRejectForm(id) {
    document.getElementById('rejectId').value = id;
    document.getElementById('rejectModal').style.display = 'flex';
}
function hideRejectForm() {
    document.getElementById('rejectModal').style.display = 'none';
}
</script>
