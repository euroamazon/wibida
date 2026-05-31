<!-- Workflow de validation -->
<div class="bc">
    <a href="/mes-taches">&#127968;</a><span class="sep">/</span><span class="cur">Workflow validation</span>
</div>

<?php
$steps = [
    'collaborateur' => 'Collaborateur',
    'senior'        => 'S&eacute;nior',
    'expert'        => 'Expert',
    'envoi_client'  => 'Envoi client',
    'archivage'     => 'Archivage',
];
$stepKeys = array_keys($steps);
$currentStep = $step ?? 'senior';
$currentIdx = array_search($currentStep, $stepKeys);
if ($currentIdx === false) $currentIdx = 1;
?>

<div class="wf-steps">
    <?php foreach ($steps as $key => $label):
        $idx = array_search($key, $stepKeys);
        if ($idx < $currentIdx) {
            $cls = 'wf-step done';
            $prefix = '&#10003; ';
        } elseif ($idx === $currentIdx) {
            $cls = 'wf-step active';
            $prefix = '&rarr; ';
        } else {
            $cls = 'wf-step';
            $prefix = '';
        }
    ?>
    <a href="/workflow?step=<?= $key ?>" class="<?= $cls ?>" style="text-decoration:none;"><?= $prefix . $label ?></a>
    <?php endforeach; ?>
</div>

<div class="card-flush">
    <div class="ch">
        <span class="ctitle">Documents en validation</span>
        <span class="badge bg-info"><?= count($workflows ?? []) ?></span>
    </div>
    <?php if (empty($workflows)): ?>
    <div class="empty-state"><div class="icon">&#128196;</div><p>Aucun document en attente de validation</p></div>
    <?php else: ?>
    <table>
        <thead>
            <tr>
                <th>Document</th>
                <th>Dossier</th>
                <th>Soumis par</th>
                <th>Date</th>
                <th>&Eacute;tape</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($workflows as $w): ?>
        <tr>
            <td><strong><?= e($w['title'] ?? '-') ?></strong></td>
            <td><?= e($w['dossier_name'] ?? ($w['entity_type'] ?? '-')) ?></td>
            <td><?= e(($w['init_first'] ?? '') . ' ' . ($w['init_last'] ?? '')) ?></td>
            <td><?= formatDate($w['created_at'] ?? null) ?></td>
            <td><?= e($steps[$w['current_step_key'] ?? ''] ?? ('&Eacute;tape ' . ($w['current_step'] ?? 1))) ?></td>
            <td class="table-actions">
                <?php if (($w['status'] ?? '') === 'en_cours' && ($w['approved_by'] ?? 0) == Auth::id()): ?>
                <form method="POST" action="/workflow/approve" style="display:inline;">
                    <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                    <input type="hidden" name="id" value="<?= $w['id'] ?>">
                    <button class="btn btn-success btn-sm">Approuver</button>
                </form>
                <form method="POST" action="/workflow/reject" style="display:inline;">
                    <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                    <input type="hidden" name="id" value="<?= $w['id'] ?>">
                    <button class="btn btn-danger btn-sm">Rejeter</button>
                </form>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?= isset($pagination) ? $pagination->render('/workflow') : '' ?>
    <?php endif; ?>
</div>
