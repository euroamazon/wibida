<!-- Portail Client - Mes missions -->
<div class="flex-between mb-20">
    <div>
        <a href="/portail" class="btn btn-sm btn-out">&larr; Retour au tableau de bord</a>
    </div>
</div>

<div class="card">
    <?php if (empty($missions)): ?>
    <div class="empty-state"><div class="icon">&#128203;</div><p>Aucune mission trouvée</p></div>
    <?php else: ?>
    <table>
        <thead>
            <tr>
                <th>Mission</th>
                <th>Dossier</th>
                <th>Type</th>
                <th>Date début</th>
                <th>Date fin</th>
                <th>Statut</th>
                <th>Progression</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($missions as $m): ?>
        <tr>
            <td><strong><?= e($m['label']) ?></strong></td>
            <td><?= e($m['dossier_ref'] . ' - ' . $m['dossier_label']) ?></td>
            <td><?= e($m['nature_name'] ?? '-') ?></td>
            <td><?= formatDate($m['start_date'] ?? '') ?></td>
            <td>
                <?php if (!empty($m['due_date'])): ?>
                    <?php $isLate = in_array($m['status'], ['en_cours', 'non_demarre']) && strtotime($m['due_date']) < time(); ?>
                    <span style="<?= $isLate ? 'color:#e0564a;font-weight:bold' : '' ?>"><?= formatDate($m['due_date']) ?></span>
                <?php else: ?>
                    <span style="color:#999">-</span>
                <?php endif; ?>
            </td>
            <td><?= statusBadge($m['status']) ?></td>
            <td>
                <?php $progress = (int)($m['progress'] ?? 0); ?>
                <?= progressBar($progress) ?>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?= $pagination->render('/portail/missions') ?>
    <?php endif; ?>
</div>
