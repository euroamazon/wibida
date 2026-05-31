<!-- Suivi des travaux -->
<div class="bc">
    <a href="/mes-taches">🏠</a><span class="sep">/</span><span class="cur">Suivi des travaux</span>
</div>

<?php
// Determine current step from URL parameters
$currentStep = 1;
if (!empty($_GET['tache_id']) && !empty($selectedTache)) {
    $currentStep = 4;
} elseif (!empty($_GET['mission_id']) && !empty($selectedMission)) {
    $currentStep = 3;
} elseif (!empty($_GET['dossier_id']) && !empty($selectedDossier)) {
    $currentStep = 2;
}
?>

<!-- Workflow steps -->
<div class="workflow-steps">
    <div class="ws <?= $currentStep === 1 ? 'active' : ($currentStep > 1 ? 'done' : '') ?>">
        <?php if ($currentStep > 1): ?>
            <a href="/suivi"><span class="num">1</span>Dossier</a>
        <?php else: ?>
            <span class="num">1</span>Dossier
        <?php endif; ?>
    </div>
    <div class="ws <?= $currentStep === 2 ? 'active' : ($currentStep > 2 ? 'done' : '') ?>">
        <?php if ($currentStep > 2 && !empty($selectedDossier)): ?>
            <a href="/suivi?dossier_id=<?= $selectedDossier['id'] ?>"><span class="num">2</span>Mission</a>
        <?php else: ?>
            <span class="num">2</span>Mission
        <?php endif; ?>
    </div>
    <div class="ws <?= $currentStep === 3 ? 'active' : ($currentStep > 3 ? 'done' : '') ?>">
        <?php if ($currentStep > 3 && !empty($selectedMission)): ?>
            <a href="/suivi?mission_id=<?= $selectedMission['id'] ?>"><span class="num">3</span>Tâche</a>
        <?php else: ?>
            <span class="num">3</span>Tâche
        <?php endif; ?>
    </div>
    <div class="ws <?= $currentStep === 4 ? 'active' : '' ?>">
        <span class="num">4</span>Mise à jour
    </div>
</div>

<?php if ($currentStep === 1): ?>
<!-- ─── Step 1: Dossier selection ─── -->
<div class="card-flush">
    <div class="ch">
        <span class="ctitle">Sélectionner un dossier</span>
        <input type="text" data-filter-table="tbl-suivi-dossiers" placeholder="Rechercher un dossier..." class="search-input">
    </div>
    <?php if (empty($dossiers)): ?>
        <div class="cb"><p class="text-muted">Aucun dossier disponible.</p></div>
    <?php else: ?>
    <table id="tbl-suivi-dossiers">
        <thead>
            <tr>
                <th>Réf.</th>
                <th>Client</th>
                <th>Secteur</th>
                <th>Responsable</th>
                <th>Missions</th>
                <th>Statut</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($dossiers as $d): ?>
            <tr>
                <td><strong><?= e($d['ref']) ?></strong></td>
                <td><?= e($d['client_name'] ?? '-') ?></td>
                <td><?= e($d['secteur'] ?? '-') ?></td>
                <td><?= e($d['responsable'] ?? '-') ?></td>
                <td><span class="badge bg-info"><?= $d['mission_count'] ?? 0 ?></span></td>
                <td><?= statusBadge($d['status']) ?></td>
                <td><a href="/suivi?dossier_id=<?= $d['id'] ?>" class="btn btn-sm btn-navy">Sélectionner</a></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<?php elseif ($currentStep === 2): ?>
<!-- ─── Step 2: Mission selection ─── -->
<div class="card-flush">
    <div class="ch">
        <span class="ctitle">Missions du dossier : <?= e($selectedDossier['ref'] ?? $selectedDossier['label'] ?? '') ?> — <?= e($selectedDossier['client_name'] ?? '') ?></span>
        <a href="/suivi" class="btn btn-sm btn-out">← Retour aux dossiers</a>
    </div>
    <?php if (empty($missions)): ?>
        <div class="cb"><p class="text-muted">Aucune mission pour ce dossier.</p></div>
    <?php else: ?>
    <table>
        <thead>
            <tr>
                <th>Réf.</th>
                <th>Mission</th>
                <th>Nature</th>
                <th>Statut</th>
                <th>Progression</th>
                <th>Tâches</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($missions as $m): ?>
            <tr>
                <td><?= e($m['ref'] ?? '-') ?></td>
                <td><?= e($m['label']) ?></td>
                <td><?= e($m['nature_name'] ?? '-') ?></td>
                <td><?= statusBadge($m['status']) ?></td>
                <td style="width:120px;"><?= progressBar($m['progress']) ?></td>
                <td><span class="badge bg-info"><?= $m['task_count'] ?? 0 ?></span></td>
                <td><a href="/suivi?mission_id=<?= $m['id'] ?>" class="btn btn-sm btn-navy">Sélectionner</a></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<?php elseif ($currentStep === 3): ?>
<!-- ─── Step 3: Tâche selection ─── -->
<div class="card-flush">
    <div class="ch">
        <span class="ctitle">Tâches de la mission : <?= e($selectedMission['label'] ?? '') ?></span>
        <a href="/suivi?dossier_id=<?= $selectedMission['dossier_id'] ?? '' ?>" class="btn btn-sm btn-out">← Retour aux missions</a>
    </div>
    <?php if (empty($taches)): ?>
        <div class="cb"><p class="text-muted">Aucune tâche pour cette mission.</p></div>
    <?php else: ?>
    <table>
        <thead>
            <tr>
                <th>Tâche</th>
                <th>Assignée à</th>
                <th>Statut</th>
                <th>Progression</th>
                <th>Échéance</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($taches as $t): ?>
            <tr>
                <td><?= e($t['label']) ?></td>
                <td><?= e(trim(($t['assigned_first'] ?? '') . ' ' . ($t['assigned_last'] ?? ''))) ?: '-' ?></td>
                <td><?= statusBadge($t['status']) ?></td>
                <td style="width:120px;"><?= progressBar($t['progress']) ?></td>
                <td><?= formatDate($t['due_date']) ?></td>
                <td><a href="/suivi?tache_id=<?= $t['id'] ?>" class="btn btn-sm btn-gold">Sélectionner</a></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<?php elseif ($currentStep === 4): ?>
<!-- ─── Step 4: Mise à jour ─── -->
<div class="grid-2">
    <div class="card-flush">
        <div class="ch">
            <span class="ctitle">Mise à jour : <?= e($selectedTache['label'] ?? '') ?></span>
            <a href="/suivi?mission_id=<?= $selectedTache['mission_id'] ?? '' ?>" class="btn btn-sm btn-out">← Retour aux tâches</a>
        </div>
        <div class="cb">
            <div class="flex-between" style="padding:6px 0;border-bottom:1px solid var(--border);">
                <span class="text-muted">Statut actuel</span>
                <?= statusBadge($selectedTache['status']) ?>
            </div>
            <div class="flex-between" style="padding:6px 0;border-bottom:1px solid var(--border);">
                <span class="text-muted">Progression</span>
                <span style="width:100px;"><?= progressBar($selectedTache['progress']) ?></span>
            </div>
            <div class="flex-between" style="padding:6px 0;border-bottom:1px solid var(--border);">
                <span class="text-muted">Échéance</span>
                <strong><?= formatDate($selectedTache['due_date']) ?></strong>
            </div>

            <form method="POST" action="/suivi/update" style="margin-top:20px;">
                <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                <input type="hidden" name="tache_id" value="<?= $selectedTache['id'] ?>">
                <div class="form-row">
                    <div class="fg">
                        <label>Nouveau statut</label>
                        <select name="status">
                            <option value="a_faire" <?= ($selectedTache['status'] ?? '') === 'a_faire' ? 'selected' : '' ?>>À faire</option>
                            <option value="en_cours" <?= ($selectedTache['status'] ?? '') === 'en_cours' ? 'selected' : '' ?>>En cours</option>
                            <option value="en_revue" <?= ($selectedTache['status'] ?? '') === 'en_revue' ? 'selected' : '' ?>>En revue</option>
                            <option value="termine" <?= ($selectedTache['status'] ?? '') === 'termine' ? 'selected' : '' ?>>Terminé</option>
                            <option value="bloque" <?= ($selectedTache['status'] ?? '') === 'bloque' ? 'selected' : '' ?>>Bloqué</option>
                        </select>
                    </div>
                    <div class="fg">
                        <label>Progression (%)</label>
                        <input type="number" name="progress" min="0" max="100" value="<?= $selectedTache['progress'] ?? 0 ?>">
                    </div>
                </div>
                <div class="fg">
                    <label>Heures passées</label>
                    <input type="number" name="hours_spent" step="0.5" min="0">
                </div>
                <div class="fg">
                    <label>Commentaire</label>
                    <textarea name="comment" rows="3" placeholder="Décrivez l'avancement..."></textarea>
                </div>
                <button type="submit" class="btn btn-gold">Enregistrer la mise à jour</button>
            </form>
        </div>
    </div>

    <div class="card-flush">
        <div class="ch">
            <span class="ctitle">Historique des mises à jour</span>
        </div>
        <div class="cb">
            <?php if (empty($updates)): ?>
                <p class="text-muted">Aucune mise à jour enregistrée.</p>
            <?php else: ?>
            <div class="timeline">
                <?php foreach ($updates as $u): ?>
                <div class="timeline-item">
                    <div class="time"><?= formatDateTime($u['created_at']) ?> — <?= e(trim(($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? ''))) ?></div>
                    <div class="desc">
                        <?php if (!empty($u['old_status']) && !empty($u['new_status'])): ?>
                            <?= statusBadge($u['old_status']) ?> → <?= statusBadge($u['new_status']) ?>
                        <?php endif; ?>
                        <?php if (($u['progress'] ?? null) !== null): ?>
                            <span class="badge bg-info"><?= $u['progress'] ?>%</span>
                        <?php endif; ?>
                        <?php if (($u['hours_spent'] ?? 0) > 0): ?>
                            <span class="badge bg-warn"><?= $u['hours_spent'] ?>h</span>
                        <?php endif; ?>
                        <?php if (!empty($u['comment'])): ?>
                            <p style="margin-top:5px;font-size:.85rem;"><?= nl2br(e($u['comment'])) ?></p>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php endif; ?>
