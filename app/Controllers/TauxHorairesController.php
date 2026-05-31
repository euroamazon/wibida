<?php
/**
 * CabExpert — Gestion des taux horaires des collaborateurs.
 *
 * Routes :
 *   GET  /parametrage/taux-horaires      → tableau collaborateurs + saisie
 *   POST /parametrage/taux-horaires/save → sauvegarde bulk
 */
class TauxHorairesController
{
    private function checkAdminAccess(): void
    {
        $user = currentUser();
        if (!$user) redirect('/login');
        if (($user['role_name'] ?? '') !== 'cabinet_admin' && empty($user['is_super_admin'])) {
            flash('error', '🔒 Cette page est réservée aux administrateurs du cabinet.');
            redirect('/dashboard');
        }
    }

    /**
     * GET /parametrage/taux-horaires
     */
    public function index(): void
    {
        $this->checkAdminAccess();
        $cabinetId = currentCabinetId();
        if (!$cabinetId) redirect('/login');

        $db = Database::getInstance();

        // Charger les collaborateurs du cabinet (sauf super admin)
        $stmt = $db->prepare("
            SELECT u.id, u.first_name, u.last_name, u.email, u.status, u.taux_horaire_cout,
                   COALESCE(r.label, r.name) AS role_label, r.name AS role_name
            FROM users u
            LEFT JOIN roles r ON r.id = u.role_id
            WHERE u.cabinet_id = ?
              AND u.deleted_at IS NULL
              AND COALESCE(u.is_super_admin, 0) = 0
            ORDER BY r.name, u.last_name, u.first_name
        ");
        $stmt->execute([$cabinetId]);
        $users = $stmt->fetchAll();

        // Stats : combien de taux non définis
        $nbWithoutRate = 0;
        $nbDefined = 0;
        $totalRate = 0;
        foreach ($users as $u) {
            $rate = (float)$u['taux_horaire_cout'];
            if ($rate <= 0) {
                $nbWithoutRate++;
            } else {
                $nbDefined++;
                $totalRate += $rate;
            }
        }
        $avgRate = $nbDefined > 0 ? round($totalRate / $nbDefined, 2) : 0;

        $pageTitle = '💰 Taux horaires des collaborateurs';
        ob_start();
        include APP_PATH . '/Views/parametrage/taux-horaires.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * POST /parametrage/taux-horaires/save
     */
    public function save(): void
    {
        $this->checkAdminAccess();
        Csrf::validate();

        $cabinetId = currentCabinetId();
        if (!$cabinetId) redirect('/login');

        $rates = $_POST['rates'] ?? [];
        if (!is_array($rates)) {
            flash('error', 'Données invalides.');
            redirect('/parametrage/taux-horaires');
        }

        $db = Database::getInstance();
        $updated = 0;
        $errors = 0;

        foreach ($rates as $userId => $rate) {
            $userId = (int)$userId;
            $rate = (float)str_replace([',', ' '], ['.', ''], (string)$rate);

            if ($userId <= 0) continue;
            if ($rate < 0 || $rate > 9999) {
                $errors++;
                continue;
            }

            try {
                // Vérifier que l'user appartient bien au cabinet (sécurité tenant)
                $stmt = $db->prepare("
                    UPDATE users
                    SET taux_horaire_cout = ?
                    WHERE id = ? AND cabinet_id = ? AND deleted_at IS NULL
                ");
                $stmt->execute([$rate, $userId, $cabinetId]);
                if ($stmt->rowCount() > 0) $updated++;
            } catch (Throwable $e) {
                $errors++;
            }
        }

        Audit::log('taux_horaires_updated', 'cabinet', $cabinetId, null, [
            'nb_updated' => $updated,
            'nb_errors'  => $errors,
        ]);

        if ($updated > 0 && $errors === 0) {
            flash('success', "✅ $updated taux horaire" . ($updated > 1 ? 's' : '') . " mis à jour.");
        } elseif ($updated > 0) {
            flash('warning', "⚠️ $updated mis à jour, $errors erreur(s).");
        } else {
            flash('error', "❌ Aucune mise à jour effectuée.");
        }

        redirect('/parametrage/taux-horaires');
    }
}
