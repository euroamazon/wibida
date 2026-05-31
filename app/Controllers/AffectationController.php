<?php

class AffectationController
{
    public function index(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $filterUser = inputInt('user_id');
        $filterStatus = input('status', '');  // a_faire, en_cours, ou ''

        // Statuts autorisés (sécurité)
        $allowedStatuses = ['a_faire', 'en_cours'];
        $statusFilterSql = "t.status IN ('a_faire','en_cours')";
        if ($filterStatus !== '' && in_array($filterStatus, $allowedStatuses, true)) {
            $statusFilterSql = "t.status = " . $db->quote($filterStatus);
        }

        // Load users with their assignments
        $stmt = $db->prepare("SELECT u.id, u.first_name, u.last_name, u.email, u.role_id,
                r.label as role_label,
                (SELECT COUNT(*) FROM taches t WHERE t.assigned_to = u.id AND t.status IN ('a_faire','en_cours') AND t.deleted_at IS NULL) as active_tasks,
                (SELECT COUNT(*) FROM missions m WHERE m.responsable_id = u.id AND m.status IN ('non_demarre','en_cours') AND m.deleted_at IS NULL) as active_missions
                FROM users u
                LEFT JOIN roles r ON u.role_id = r.id
                WHERE u.cabinet_id = ? AND u.status = 'active' AND u.deleted_at IS NULL
                ORDER BY u.first_name");
        $stmt->execute([$cabinetId]);
        $users = $stmt->fetchAll();

        // Missions available for assignment (limite à 100 pour la perf)
        $stmt = $db->prepare("SELECT m.id, m.ref, m.label, m.status, m.progress, m.due_date,
                d.label as dossier_label,
                u.first_name as resp_first, u.last_name as resp_last
                FROM missions m
                LEFT JOIN dossiers d ON m.dossier_id = d.id
                LEFT JOIN users u ON m.responsable_id = u.id
                WHERE m.cabinet_id = ? AND m.status IN ('non_demarre','en_cours') AND m.deleted_at IS NULL
                ORDER BY m.due_date ASC
                LIMIT 100");
        $stmt->execute([$cabinetId]);
        $missions = $stmt->fetchAll();

        // Tasks with assignment details — paginées
        $tacheWhereSql = "t.cabinet_id = ? AND t.deleted_at IS NULL AND " . $statusFilterSql;
        $tacheParams = [$cabinetId];

        if ($filterUser) {
            $tacheWhereSql .= " AND t.assigned_to = ?";
            $tacheParams[] = $filterUser;
        }

        // Compter pour la pagination
        $tacheCountStmt = $db->prepare("SELECT COUNT(*) FROM taches t WHERE $tacheWhereSql");
        $tacheCountStmt->execute($tacheParams);
        $totalTaches = (int)$tacheCountStmt->fetchColumn();

        $pagination = new Pagination($totalTaches);

        $tacheSql = "SELECT t.id, t.ref, t.label, t.status, t.progress, t.priority, t.due_date,
                t.mission_id, t.assigned_to,
                m.label as mission_label, m.ref as mission_ref,
                d.label as dossier_label,
                u.first_name as assigned_first, u.last_name as assigned_last
                FROM taches t
                LEFT JOIN missions m ON t.mission_id = m.id
                LEFT JOIN dossiers d ON m.dossier_id = d.id
                LEFT JOIN users u ON t.assigned_to = u.id
                WHERE $tacheWhereSql
                ORDER BY t.due_date ASC, t.priority DESC
                LIMIT {$pagination->perPage} OFFSET {$pagination->offset()}";

        $stmt = $db->prepare($tacheSql);
        $stmt->execute($tacheParams);
        $taches = $stmt->fetchAll();

        // Unassigned tasks (limite 50 pour la perf)
        $stmt = $db->prepare("SELECT t.id, t.ref, t.label, t.status, t.priority, t.due_date,
                m.label as mission_label
                FROM taches t
                LEFT JOIN missions m ON t.mission_id = m.id
                WHERE t.cabinet_id = ? AND t.assigned_to IS NULL AND t.status IN ('a_faire','en_cours') AND t.deleted_at IS NULL
                ORDER BY t.priority DESC, t.due_date ASC
                LIMIT 50");
        $stmt->execute([$cabinetId]);
        $unassignedTaches = $stmt->fetchAll();

        $pageTitle = 'Affectation';
        ob_start();
        include APP_PATH . '/Views/automatisation/affectation/index.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    public function store(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        $tacheId = inputInt('tache_id');
        $userId = inputInt('user_id');

        if (!$tacheId || !$userId) {
            flash('error', 'Tache et utilisateur obligatoires.');
            redirect('/affectation');
        }

        if (!Tenant::owns('taches', $tacheId)) {
            flash('error', 'Acces refuse.'); redirect('/affectation');
        }

        // Assign user to task
        $db->prepare("UPDATE taches SET assigned_to = ? WHERE id = ? AND cabinet_id = ?")
            ->execute([$userId, $tacheId, $cabinetId]);

        Audit::log('affectation_created', 'tache', $tacheId);
        flash('success', 'Affectation effectuee.');
        redirect('/affectation');
    }

    public function delete(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $tacheId = inputInt('tache_id');

        if (!Tenant::owns('taches', $tacheId)) {
            flash('error', 'Acces refuse.'); redirect('/affectation');
        }

        // Remove assignment
        $db->prepare("UPDATE taches SET assigned_to = NULL WHERE id = ? AND cabinet_id = ?")
            ->execute([$tacheId, $cabinetId]);

        Audit::log('affectation_deleted', 'tache', $tacheId);
        flash('success', 'Affectation supprimee.');
        redirect('/affectation');
    }
}
