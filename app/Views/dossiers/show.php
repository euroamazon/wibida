<!-- Dossier detail -->
<div class="flex-between mb-20">
    <div>
        <span class="badge bg-navy-badge"><?= e($dossier['ref']) ?></span>
        <?= statusBadge($dossier['status']) ?>
    </div>
    <a href="/dossiers" class="btn btn-sm btn-out">← Retour aux dossiers</a>
</div>

<div class="grid-2">
    <div class="card">
        <h3>Informations</h3>
        <div style="margin-top:10px;">
            <div class="flex-between" style="padding:6px 0;border-bottom:1px solid var(--border);"><span class="text-muted">Client</span><strong><?= e($dossier['client_name']) ?></strong></div>
            <div class="flex-between" style="padding:6px 0;border-bottom:1px solid var(--border);"><span class="text-muted">Responsable</span><strong><?= e(($dossier['resp_first'] ?? '') . ' ' . ($dossier['resp_last'] ?? '-')) ?></strong></div>
            <div class="flex-between" style="padding:6px 0;border-bottom:1px solid var(--border);"><span class="text-muted">Secteur</span><strong><?= e($dossier['sector'] ?? '-') ?></strong></div>
            <div class="flex-between" style="padding:6px 0;border-bottom:1px solid var(--border);"><span class="text-muted">Créé le</span><strong><?= formatDate($dossier['created_at']) ?></strong></div>
        </div>
        <?php if ($dossier['notes']): ?>
        <div style="margin-top:10px;padding:10px;background:var(--cream);border-radius:var(--r);font-size:.85rem;">
            <?= nl2br(e($dossier['notes'])) ?>
        </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-header">
            <h3>Documents</h3>
            <a href="/ged?dossier_id=<?= $dossier['id'] ?>" class="btn btn-sm btn-out">Voir tout</a>
        </div>
        <?php if (empty($documents)): ?>
        <div class="empty-state"><p>Aucun document</p></div>
        <?php else: ?>
        <?php foreach ($documents as $doc): ?>
        <div class="flex-between" style="padding:6px 0;border-bottom:1px solid var(--border);">
            <div>
                <span class="fw-600"><?= e($doc['original_name']) ?></span>
                <span class="text-muted fs-sm"><?= formatDate($doc['created_at']) ?></span>
            </div>
            <a href="/ged/download?id=<?= $doc['id'] ?>" class="btn btn-sm btn-out">📥</a>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Missions du dossier -->
<div class="card" id="section-missions">
    <div class="card-header">
        <h3>Missions (<?= (int)($totalMissions ?? count($missions)) ?>)</h3>
        <?php if (userCan('missions', 'create')): ?>
        <a href="/missions?dossier_id=<?= $dossier['id'] ?>" class="btn btn-sm btn-gold">+ Nouvelle mission</a>
        <?php endif; ?>
    </div>
    <?php if (empty($missions)): ?>
    <div class="empty-state"><p>Aucune mission</p></div>
    <?php else: ?>
    <table>
        <thead><tr><th>Réf.</th><th>Mission</th><th>Nature</th><th>Responsable</th><th>Statut</th><th>Progression</th><th>Échéance</th></tr></thead>
        <tbody>
        <?php foreach ($missions as $m): ?>
        <tr>
            <td><?= e($m['ref'] ?? '-') ?></td>
            <td><a href="/missions/show?id=<?= $m['id'] ?>"><?= e($m['label']) ?></a></td>
            <td><?= e($m['nature_name'] ?? '-') ?></td>
            <td><?= e(($m['resp_first'] ?? '') . ' ' . ($m['resp_last'] ?? '')) ?></td>
            <td><?= statusBadge($m['status']) ?></td>
            <td style="width:100px;"><?= progressBar($m['progress']) ?></td>
            <td><?= formatDate($m['due_date']) ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php if (!empty($paginationMissions)): ?>
        <div style="padding:0 16px;">
            <?= $paginationMissions->render('/dossiers/show?id=' . (int)$dossier['id']) ?>
        </div>
    <?php endif; ?>
    <?php endif; ?>
</div>
