<?php

class SuiviController
{
    public function index(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        $filterDossier = inputInt('dossier_id');
        $filterMission = inputInt('mission_id');
        $filterUser = inputInt('user_id');
        $filterStatus = input('status', '');

        // Step 1: Dossiers (max 100 dossiers actifs)
        $stmt = $db->prepare("SELECT d.id, d.ref, d.label, d.status, c.name as client_name,
                (SELECT COUNT(*) FROM missions m WHERE m.dossier_id = d.id AND m.deleted_at IS NULL) as mission_count
                FROM dossiers d
                LEFT JOIN clients c ON d.client_id = c.id
                WHERE d.cabinet_id = ? AND d.deleted_at IS NULL AND d.status = 'actif'
                ORDER BY d.label
                LIMIT 100");
        $stmt->execute([$cabinetId]);
        $dossiers = $stmt->fetchAll();

        // Step 2: Missions (max 100)
        $missionSql = "SELECT m.id, m.ref, m.label, m.status, m.progress, m.due_date,
                m.dossier_id, n.name as nature_name,
                u.first_name as resp_first, u.last_name as resp_last,
                (SELECT COUNT(*) FROM taches t WHERE t.mission_id = m.id AND t.deleted_at IS NULL) as tache_count
                FROM missions m
                LEFT JOIN natures n ON m.nature_id = n.id
                LEFT JOIN users u ON m.responsable_id = u.id
                WHERE m.cabinet_id = ? AND m.deleted_at IS NULL";
        $missionParams = [$cabinetId];

        if ($filterDossier) {
            $missionSql .= " AND m.dossier_id = ?";
            $missionParams[] = $filterDossier;
        }
        if ($filterStatus) {
            $missionSql .= " AND m.status = ?";
            $missionParams[] = $filterStatus;
        }
        $missionSql .= " ORDER BY m.due_date ASC, m.created_at DESC LIMIT 100";

        $stmt = $db->prepare($missionSql);
        $stmt->execute($missionParams);
        $missions = $stmt->fetchAll();

        // Step 3: Taches — paginées (volume potentiellement élevé)
        $tacheWhereSql = "t.cabinet_id = ? AND t.deleted_at IS NULL";
        $tacheParams = [$cabinetId];

        if ($filterMission) {
            $tacheWhereSql .= " AND t.mission_id = ?";
            $tacheParams[] = $filterMission;
        }
        if ($filterUser) {
            $tacheWhereSql .= " AND t.assigned_to = ?";
            $tacheParams[] = $filterUser;
        }

        $tacheCountStmt = $db->prepare("SELECT COUNT(*) FROM taches t WHERE $tacheWhereSql");
        $tacheCountStmt->execute($tacheParams);
        $totalTaches = (int)$tacheCountStmt->fetchColumn();

        $pagination = new Pagination($totalTaches);

        $tacheSql = "SELECT t.id, t.ref, t.label, t.status, t.progress, t.due_date, t.priority,
                t.mission_id, u.first_name as assigned_first, u.last_name as assigned_last
                FROM taches t
                LEFT JOIN users u ON t.assigned_to = u.id
                WHERE $tacheWhereSql
                ORDER BY t.due_date ASC, t.priority DESC
                LIMIT {$pagination->perPage} OFFSET {$pagination->offset()}";

        $stmt = $db->prepare($tacheSql);
        $stmt->execute($tacheParams);
        $taches = $stmt->fetchAll();

        // Step 4: Recent updates (limite déjà 30)
        $stmt = $db->prepare("SELECT tu.*, t.label as tache_label, t.ref as tache_ref,
                u.first_name, u.last_name
                FROM tache_updates tu
                LEFT JOIN taches t ON tu.tache_id = t.id
                LEFT JOIN users u ON tu.user_id = u.id
                WHERE tu.cabinet_id = ?
                ORDER BY tu.created_at DESC LIMIT 30");
        $stmt->execute([$cabinetId]);
        $recentUpdates = $stmt->fetchAll();

        // Users for filter
        $stmt = $db->prepare("SELECT id, first_name, last_name FROM users WHERE cabinet_id = ? AND status = 'active' AND deleted_at IS NULL ORDER BY first_name");
        $stmt->execute([$cabinetId]);
        $users = $stmt->fetchAll();

        $pageTitle = 'Suivi des travaux';
        ob_start();
        include APP_PATH . '/Views/workflow/suivi.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    public function update(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $tacheId = inputInt('tache_id');

        if (!Tenant::owns('taches', $tacheId)) {
            flash('error', 'Acces refuse.'); redirect('/suivi');
        }

        $status = input('status', '');
        $progress = inputInt('progress');
        $comment = trim(input('comment', ''));

        $db->prepare("UPDATE taches SET status = ?, progress = ? WHERE id = ? AND cabinet_id = ?")
            ->execute([$status, $progress, $tacheId, $cabinetId]);

        $db->prepare("INSERT INTO tache_updates (cabinet_id, tache_id, user_id, new_status, progress, comment)
            VALUES (?, ?, ?, ?, ?, ?)")
            ->execute([$cabinetId, $tacheId, Auth::id(), $status, $progress, $comment]);

        // Recalculate parent mission progress
        $stmt = $db->prepare("SELECT mission_id FROM taches WHERE id = ? AND cabinet_id = ?");
        $stmt->execute([$tacheId, $cabinetId]);
        $task = $stmt->fetch();

        if ($task && $task['mission_id']) {
            $stmt = $db->prepare("SELECT AVG(progress) as avg_progress FROM taches WHERE mission_id = ? AND cabinet_id = ? AND deleted_at IS NULL");
            $stmt->execute([$task['mission_id'], $cabinetId]);
            $avg = (int)$stmt->fetchColumn();
            $db->prepare("UPDATE missions SET progress = ? WHERE id = ? AND cabinet_id = ?")
                ->execute([$avg, $task['mission_id'], $cabinetId]);
        }

        Audit::log('suivi_task_updated', 'tache', $tacheId);
        flash('success', 'Progression mise a jour.');
        redirect('/suivi');
    }
}
