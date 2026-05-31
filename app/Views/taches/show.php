<!-- Tache detail -->
<div class="flex-between mb-20">
    <div>
        <span class="badge bg-navy-badge"><?= e($tache['ref']) ?></span>
        <?= statusBadge($tache['status']) ?>
        <span class="badge bg-<?= ($tache['priority'] ?? '') === 'urgente' ? 'danger' : (($tache['priority'] ?? '') === 'haute' ? 'warn' : 'info') ?>"><?= e(ucfirst($tache['priority'] ?? 'normale')) ?></span>
    </div>
    <div class="btn-group">
        <a href="/missions/show?id=<?= $tache['mission_id'] ?>" class="btn btn-sm btn-out">&larr; Mission <?= e($tache['mission_ref'] ?? '') ?></a>
        <a href="/taches" class="btn btn-sm btn-out">&larr; Toutes les t&acirc;ches</a>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <h3>Informations</h3>
        <div style="margin-top:10px;">
            <div class="flex-between" style="padding:6px 0;border-bottom:1px solid var(--border);"><span class="text-muted">Mission</span><strong><a href="/missions/show?id=<?= $tache['mission_id'] ?>"><?= e($tache['mission_label'] ?? '-') ?></a></strong></div>
            <div class="flex-between" style="padding:6px 0;border-bottom:1px solid var(--border);"><span class="text-muted">Dossier</span><strong><?= e($tache['dossier_label'] ?? '-') ?></strong></div>
            <div class="flex-between" style="padding:6px 0;border-bottom:1px solid var(--border);"><span class="text-muted">Assign&eacute; &agrave;</span><strong><?= e(($tache['assigned_first'] ?? '') . ' ' . ($tache['assigned_last'] ?? '-')) ?></strong></div>
            <div class="flex-between" style="padding:6px 0;border-bottom:1px solid var(--border);"><span class="text-muted">&Eacute;ch&eacute;ance</span><strong><?= formatDate($tache['due_date'] ?? null) ?></strong></div>
            <div class="flex-between" style="padding:6px 0;border-bottom:1px solid var(--border);"><span class="text-muted">Heures estim&eacute;es</span><strong><?= $tache['estimated_hours'] ?? '-' ?>h</strong></div>
            <div class="flex-between" style="padding:6px 0;border-bottom:1px solid var(--border);"><span class="text-muted">Cr&eacute;&eacute; le</span><strong><?= formatDate($tache['created_at']) ?></strong></div>
        </div>
        <?php if (!empty($tache['description'])): ?>
        <div style="margin-top:10px;padding:10px;background:var(--cream);border-radius:var(--r);font-size:.85rem;">
            <?= nl2br(e($tache['description'])) ?>
        </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <h3>Progression &amp; Statut</h3>
        <div style="margin-top:15px;text-align:center;">
            <div style="font-size:2rem;font-weight:700;color:var(--navy);"><?= $tache['progress'] ?? 0 ?>%</div>
            <?= progressBar($tache['progress'] ?? 0) ?>
        </div>
        <?php if (userCan('taches', 'edit')): ?>
        <form method="POST" action="/taches/update-status" style="margin-top:15px;">
            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
            <input type="hidden" name="id" value="<?= $tache['id'] ?>">
            <div class="form-row">
                <div class="fg">
                    <label>Statut</label>
                    <select name="status">
                        <option value="a_faire" <?= ($tache['status'] ?? '') === 'a_faire' ? 'selected' : '' ?>>A faire</option>
                        <option value="en_cours" <?= ($tache['status'] ?? '') === 'en_cours' ? 'selected' : '' ?>>En cours</option>
                        <option value="en_revue" <?= ($tache['status'] ?? '') === 'en_revue' ? 'selected' : '' ?>>En revue</option>
                        <option value="termine" <?= ($tache['status'] ?? '') === 'termine' ? 'selected' : '' ?>>Termin&eacute;</option>
                        <option value="bloque" <?= ($tache['status'] ?? '') === 'bloque' ? 'selected' : '' ?>>Bloqu&eacute;</option>
                    </select>
                </div>
                <div class="fg">
                    <label>Progression</label>
                    <input type="number" name="progress" min="0" max="100" value="<?= $tache['progress'] ?? 0 ?>">
                </div>
            </div>
            <div class="fg"><label>Commentaire</label><textarea name="comment" rows="2" placeholder="Note sur la mise &agrave; jour..."></textarea></div>
            <button type="submit" class="btn btn-sm btn-gold" style="margin-top:5px;">Mettre &agrave; jour</button>
        </form>
        <?php endif; ?>
    </div>
</div>

<!-- Timeline des mises a jour -->
<div class="card">
    <div class="card-header">
        <h3>Historique des mises &agrave; jour (<?= count($updates) ?>)</h3>
    </div>
    <?php if (empty($updates)): ?>
    <div class="empty-state"><p>Aucune mise &agrave; jour</p></div>
    <?php else: ?>
    <div style="padding:10px;">
        <?php foreach ($updates as $upd): ?>
        <div style="display:flex;gap:15px;padding:12px 0;border-bottom:1px solid var(--border);">
            <div style="min-width:40px;height:40px;border-radius:50%;background:var(--navy);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:600;font-size:.8rem;">
                <?= strtoupper(substr($upd['first_name'] ?? '?', 0, 1) . substr($upd['last_name'] ?? '', 0, 1)) ?>
            </div>
            <div style="flex:1;">
                <div class="flex-between">
                    <strong><?= e(($upd['first_name'] ?? '') . ' ' . ($upd['last_name'] ?? '')) ?></strong>
                    <span class="text-muted fs-sm"><?= formatDateTime($upd['created_at']) ?></span>
                </div>
                <div style="margin-top:4px;">
                    <?= statusBadge($upd['status'] ?? '') ?>
                    <span class="text-muted fs-sm" style="margin-left:8px;">Progression: <?= $upd['progress'] ?? 0 ?>%</span>
                </div>
                <?php if (!empty($upd['comment'])): ?>
                <div style="margin-top:6px;padding:8px;background:var(--cream);border-radius:var(--r);font-size:.85rem;">
                    <?= nl2br(e($upd['comment'])) ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<!-- Depenses -->
<div class="card">
    <div class="card-header">
        <h3>D&eacute;penses (<?= count($expenses) ?>) - Total: <?= formatMoney($totalExpenses) ?></h3>
        <?php if (userCan('taches', 'edit')): ?>
        <button class="btn btn-sm btn-gold" data-modal="m-expense">+ Ajouter</button>
        <?php endif; ?>
    </div>
    <?php if (empty($expenses)): ?>
    <div class="empty-state"><p>Aucune d&eacute;pense</p></div>
    <?php else: ?>
    <table>
        <thead><tr><th>Date</th><th>Libell&eacute;</th><th>Montant</th><th>Par</th><th>Notes</th></tr></thead>
        <tbody>
        <?php foreach ($expenses as $exp): ?>
        <tr>
            <td><?= formatDate($exp['date'] ?? null) ?></td>
            <td><?= e($exp['label']) ?></td>
            <td><strong><?= formatMoney($exp['amount']) ?></strong></td>
            <td><?= e(($exp['first_name'] ?? '') . ' ' . ($exp['last_name'] ?? '')) ?></td>
            <td><?= e($exp['notes'] ?? '-') ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<!-- Modal Depense -->
<div class="moverlay" id="m-expense">
<div class="modal">
    <div class="mh"><h3>Ajouter une d&eacute;pense</h3><button class="close" data-close-modal>&times;</button></div>
    <form method="POST" action="/taches/add-expense">
    <div class="mb">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
        <input type="hidden" name="tache_id" value="<?= $tache['id'] ?>">
        <div class="fg"><label>Libell&eacute; *</label><input type="text" name="label" required></div>
        <div class="form-row">
            <div class="fg"><label>Montant (MAD) *</label><input type="number" name="amount" step="0.01" min="0.01" required></div>
            <div class="fg"><label>Date</label><input type="date" name="date" value="<?= date('Y-m-d') ?>"></div>
        </div>
        <div class="fg"><label>Notes</label><textarea name="notes" rows="2"></textarea></div>
    </div>
    <div class="mf">
        <button type="button" class="btn btn-out" data-close-modal>Annuler</button>
        <button type="submit" class="btn btn-gold">Ajouter</button>
    </div>
    </form>
</div>
</div>
