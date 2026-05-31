<!-- Tableau de bord secretaire -->
<div class="grid-3 mb-20">
    <div class="card stat-card"><div class="stat-value"><?= $pendingDocCount ?></div><div class="stat-label">Documents en attente</div></div>
    <div class="card stat-card"><div class="stat-value"><?= $piecesCount ?></div><div class="stat-label">Pi&egrave;ces &agrave; traiter</div></div>
    <div class="card stat-card"><div class="stat-value"><?= $overdueCount ?></div><div class="stat-label">T&acirc;ches en retard</div></div>
</div>

<div class="grid-2">
    <!-- Dossiers recents -->
    <div class="card">
        <div class="card-header"><h3>Dossiers r&eacute;cents</h3></div>
        <?php if (empty($recentDossiers)): ?>
        <div class="empty-state"><p>Aucun dossier</p></div>
        <?php else: ?>
        <table>
            <thead><tr><th>R&eacute;f.</th><th>Dossier</th><th>Client</th><th>Statut</th></tr></thead>
            <tbody>
            <?php foreach ($recentDossiers as $d): ?>
            <tr>
                <td><strong><?= e($d['ref']) ?></strong></td>
                <td><a href="/dossiers/show?id=<?= $d['id'] ?>"><?= e($d['label']) ?></a></td>
                <td><?= e($d['client_name'] ?? '-') ?></td>
                <td><?= statusBadge($d['status']) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>

    <!-- Documents en attente -->
    <div class="card">
        <div class="card-header"><h3>Documents en attente</h3></div>
        <?php if (empty($pendingDocuments)): ?>
        <div class="empty-state"><p>Aucun document en attente</p></div>
        <?php else: ?>
        <table>
            <thead><tr><th>Document</th><th>Dossier</th><th>Date</th></tr></thead>
            <tbody>
            <?php foreach ($pendingDocuments as $doc): ?>
            <tr>
                <td><strong><?= e($doc['name'] ?? $doc['filename'] ?? '-') ?></strong></td>
                <td><?= e($doc['dossier_label'] ?? '-') ?></td>
                <td><?= formatDate($doc['created_at'] ?? null) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>

    <!-- Echeances proches -->
    <div class="card">
        <div class="card-header"><h3>&Eacute;ch&eacute;ances proches (7 jours)</h3></div>
        <?php if (empty($upcomingDeadlines)): ?>
        <div class="empty-state"><p>Aucune &eacute;ch&eacute;ance</p></div>
        <?php else: ?>
        <table>
            <thead><tr><th>T&acirc;che</th><th>Mission</th><th>Dossier</th><th>&Eacute;ch&eacute;ance</th><th>Statut</th></tr></thead>
            <tbody>
            <?php foreach ($upcomingDeadlines as $t): ?>
            <tr>
                <td><a href="/taches/show?id=<?= $t['id'] ?>"><?= e($t['label'] ?? $t['ref'] ?? '-') ?></a></td>
                <td><?= e($t['mission_label'] ?? '-') ?></td>
                <td><?= e($t['dossier_label'] ?? '-') ?></td>
                <td><strong><?= formatDate($t['due_date'] ?? null) ?></strong></td>
                <td><?= statusBadge($t['status']) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>

    <!-- Pieces a traiter -->
    <div class="card">
        <div class="card-header"><h3>Pi&egrave;ces &agrave; traiter</h3></div>
        <?php if (empty($piecesToProcess)): ?>
        <div class="empty-state"><p>Aucune pi&egrave;ce</p></div>
        <?php else: ?>
        <table>
            <thead><tr><th>R&eacute;f.</th><th>Libell&eacute;</th><th>Dossier</th><th>Date</th></tr></thead>
            <tbody>
            <?php foreach ($piecesToProcess as $p): ?>
            <tr>
                <td><strong><?= e($p['ref']) ?></strong></td>
                <td><?= e($p['label']) ?></td>
                <td><?= e($p['dossier_label'] ?? '-') ?></td>
                <td><?= formatDate($p['created_at'] ?? null) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>
