<!-- Platform Activity Log -->
<div class="card">
    <div class="card-header">
        <h3>Journal d'activité plateforme</h3>
    </div>
    <?php if (empty($logs)): ?>
    <div class="empty-state"><div class="icon">📋</div><p>Aucune activité enregistrée</p></div>
    <?php else: ?>
    <table>
        <thead><tr><th>Date</th><th>Utilisateur</th><th>Action</th><th>Entité</th><th>Cabinet</th><th>IP</th></tr></thead>
        <tbody>
        <?php foreach ($logs as $log): ?>
        <tr>
            <td><?= formatDateTime($log['created_at']) ?></td>
            <td><?= e(($log['first_name'] ?? '') . ' ' . ($log['last_name'] ?? '')) ?></td>
            <td><span class="badge bg-info"><?= e($log['action']) ?></span></td>
            <td><?= $log['entity_type'] ? e($log['entity_type']) . ' #' . $log['entity_id'] : '-' ?></td>
            <td><?= e($log['cabinet_name'] ?? '-') ?></td>
            <td class="text-muted fs-sm"><?= e($log['ip_address'] ?? '') ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>
