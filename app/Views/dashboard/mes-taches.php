<!-- Mes tâches à faire -->
<div class="bc">
    <a href="/">🏠</a><span class="sep">/</span><span class="cur">Mes tâches à faire</span>
</div>

<!-- Hero Panel -->
<div class="taf-hero">
    <div class="taf-hero-title">Mes tâches à faire</div>
    <div class="taf-hero-date"><?php
        // Format date longue en français (compatible PHP 8+, strftime est déprécié)
        $jours = ['Dimanche','Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi'];
        $mois  = ['Janvier','Février','Mars','Avril','Mai','Juin','Juillet','Août','Septembre','Octobre','Novembre','Décembre'];
        $now = new DateTime();
        echo $jours[(int)$now->format('w')] . ' ' . $now->format('d') . ' ' . $mois[(int)$now->format('n') - 1] . ' ' . $now->format('Y');
    ?></div>
    <div class="taf-cols">
        <!-- En retard -->
        <div class="taf-col">
            <div class="taf-col-title">🔴 En retard (<?= count($lateTasks) ?>)</div>
            <?php if (empty($lateTasks)): ?>
                <div class="taf-empty">Aucune tâche en retard</div>
            <?php else: ?>
                <?php foreach ($lateTasks as $t): ?>
                <a href="/taches/show?id=<?= $t['id'] ?>" class="taf-item retard">
                    <div class="taf-item-name"><?= e($t['label']) ?></div>
                    <div class="taf-item-meta"><?= e($t['dossier_label']) ?> › <?= e($t['mission_label']) ?></div>
                    <div class="taf-item-dl r">⏰ <?= formatDate($t['due_date']) ?></div>
                </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Aujourd'hui -->
        <div class="taf-col">
            <div class="taf-col-title">🟡 Aujourd'hui (<?= count($todayTasks) ?>)</div>
            <?php if (empty($todayTasks)): ?>
                <div class="taf-empty">Aucune tâche aujourd'hui</div>
            <?php else: ?>
                <?php foreach ($todayTasks as $t): ?>
                <a href="/taches/show?id=<?= $t['id'] ?>" class="taf-item today">
                    <div class="taf-item-name"><?= e($t['label']) ?></div>
                    <div class="taf-item-meta"><?= e($t['dossier_label']) ?> › <?= e($t['mission_label']) ?></div>
                    <div class="taf-item-dl w">📋 <?= e($t['status']) ?> · <?= $t['progress'] ?>%</div>
                </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Échéance proche -->
        <div class="taf-col">
            <div class="taf-col-title">🟠 Échéance proche (<?= count($upcomingTasks) ?>)</div>
            <?php if (empty($upcomingTasks)): ?>
                <div class="taf-empty">Aucune tâche à venir</div>
            <?php else: ?>
                <?php foreach ($upcomingTasks as $t): ?>
                <a href="/taches/show?id=<?= $t['id'] ?>" class="taf-item proche">
                    <div class="taf-item-name"><?= e($t['label']) ?></div>
                    <div class="taf-item-meta"><?= e($t['dossier_label']) ?> › <?= e($t['mission_label']) ?></div>
                    <div class="taf-item-dl w">📅 <?= formatDate($t['due_date']) ?></div>
                </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Deux colonnes : Missions actives + Activité récente -->
<div class="two-col">
    <!-- Missions actives -->
    <div class="card-flush" id="section-missions">
        <div class="ch">
            <span class="ctitle">Mes missions actives</span>
            <a href="/suivi" class="btn btn-sm btn-out">Suivi →</a>
        </div>
        <?php if (empty($activeMissions)): ?>
            <div class="cb"><div class="taf-empty" style="color:var(--muted);">Aucune mission active</div></div>
        <?php else: ?>
        <table>
            <thead>
                <tr><th>Dossier</th><th>Mission</th><th>Avancement</th><th>Statut</th></tr>
            </thead>
            <tbody>
                <?php foreach ($activeMissions as $m): ?>
                <tr>
                    <td><?= e($m['dossier_label']) ?></td>
                    <td><a href="/missions/show?id=<?= $m['id'] ?>"><?= e($m['label']) ?></a></td>
                    <td style="width:120px;"><?= progressBar($m['progress']) ?></td>
                    <td><?= statusBadge($m['status']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
        <?php if (!empty($paginationMissions)): ?>
            <div style="padding:0 16px;">
                <?= $paginationMissions->render('/mes-taches') ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Activité récente -->
    <div class="card-flush" id="section-activity">
        <div class="ch">
            <span class="ctitle">Activité récente</span>
        </div>
        <div class="cb">
            <?php if (empty($recentActivity)): ?>
                <div class="taf-empty" style="color:var(--muted);">Aucune activité récente</div>
            <?php else: ?>
                <?php foreach ($recentActivity as $a): ?>
                <div class="activity-item">
                    <div class="activity-icon" style="background:<?= activityIconBg($a['action']) ?>;">
                        <?= activityIcon($a['action']) ?>
                    </div>
                    <div class="activity-text">
                        <div class="name"><?= e(($a['first_name'] ?? '') . ' ' . ($a['last_name'] ?? '')) ?></div>
                        <div class="desc"><?= e($a['action']) ?> — <?= e($a['entity_type'] ?? '') ?></div>
                    </div>
                    <div class="activity-time"><?= timeAgo($a['created_at']) ?></div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
            <?php if (!empty($paginationActivity)): ?>
                <?= $paginationActivity->render('/mes-taches') ?>
            <?php endif; ?>
        </div>
    </div>
</div>
