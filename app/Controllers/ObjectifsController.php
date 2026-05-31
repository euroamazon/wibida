<?php
/**
 * CabExpert — Gestion des objectifs commerciaux par client.
 *
 * Routes :
 *   GET  /clients/objectifs       → page liste avec saisie inline
 *   POST /clients/objectifs/save  → bulk save objectifs
 */
class ObjectifsController
{
    private function checkAccess(): array
    {
        $user = currentUser();
        if (!$user) redirect('/login');
        $roleName = $user['role_name'] ?? '';
        if (!in_array($roleName, ['cabinet_admin', 'expert', 'expert_comptable'], true)
            && empty($user['is_super_admin'])) {
            flash('error', '🔒 Cette page est réservée aux experts et administrateurs.');
            redirect('/dashboard');
        }
        $cabinetId = currentCabinetId();
        if (!$cabinetId) redirect('/login');
        return ['user' => $user, 'cabinet_id' => $cabinetId];
    }

    /**
     * GET /clients/objectifs
     */
    public function index(): void
    {
        $ctx = $this->checkAccess();
        $cabinetId = $ctx['cabinet_id'];

        // Année sélectionnée (par défaut : courante)
        $year = inputInt('year', (int)date('Y'));
        if ($year < 2020 || $year > 2099) $year = (int)date('Y');

        $source = input('source', 'facturation');
        if (!in_array($source, ['facturation', 'paiements'], true)) {
            $source = 'facturation';
        }

        $objectives = ClientObjectives::getCabinetObjectives($cabinetId, $year, $source);
        $summary = ClientObjectives::getCabinetSummary($cabinetId, $year, $source);

        // Liste années disponibles : 5 ans en arrière + année courante + 1 an en avant
        $currentYear = (int)date('Y');
        $availableYears = range($currentYear - 4, $currentYear + 1);

        $pageTitle = '🎯 Objectifs commerciaux';
        ob_start();
        include APP_PATH . '/Views/clients/objectifs.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * POST /clients/objectifs/save
     */
    public function save(): void
    {
        $ctx = $this->checkAccess();
        $cabinetId = $ctx['cabinet_id'];
        Csrf::validate();

        $year = inputInt('year', (int)date('Y'));
        $targets = $_POST['targets'] ?? [];   // [client_id => revenue]
        $margins = $_POST['margins'] ?? [];   // [client_id => margin_pct]

        if (!is_array($targets)) {
            flash('error', 'Données invalides.');
            redirect('/clients/objectifs?year=' . $year);
        }

        $db = Database::getInstance();
        $updated = 0;
        $errors = 0;
        $deleted = 0;

        // Whitelist : récupérer tous les client_id valides pour ce cabinet
        $stmt = $db->prepare("SELECT id FROM clients WHERE cabinet_id = ? AND deleted_at IS NULL");
        $stmt->execute([$cabinetId]);
        $validClientIds = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));

        foreach ($targets as $clientId => $revenue) {
            $clientId = (int)$clientId;
            if (!in_array($clientId, $validClientIds, true)) continue;

            $revenue = (float)str_replace([',', ' '], ['.', ''], (string)$revenue);
            $marginPct = (float)str_replace([',', ' '], ['.', ''], (string)($margins[$clientId] ?? 25));

            // Si revenue = 0, on supprime l'objectif (au lieu de stocker 0)
            if ($revenue <= 0) {
                try {
                    $db->prepare("DELETE FROM client_objectives WHERE cabinet_id = ? AND client_id = ? AND year = ?")
                       ->execute([$cabinetId, $clientId, $year]);
                    $deleted++;
                } catch (Throwable $e) {
                    $errors++;
                }
                continue;
            }

            // Validations
            if ($revenue > 999999999 || $marginPct < -100 || $marginPct > 100) {
                $errors++;
                continue;
            }

            $ok = ClientObjectives::setObjective($clientId, $year, $revenue, $marginPct);
            if ($ok) $updated++;
            else $errors++;
        }

        Audit::log('client_objectives_bulk_save', 'cabinet', $cabinetId, null, [
            'year'    => $year,
            'updated' => $updated,
            'deleted' => $deleted,
            'errors'  => $errors,
        ]);

        if ($updated > 0 || $deleted > 0) {
            $msg = "✅ ";
            if ($updated > 0) $msg .= "$updated objectif" . ($updated > 1 ? 's' : '') . " sauvegardé" . ($updated > 1 ? 's' : '');
            if ($deleted > 0) {
                if ($updated > 0) $msg .= ", ";
                $msg .= "$deleted supprimé" . ($deleted > 1 ? 's' : '');
            }
            $msg .= ".";
            if ($errors > 0) $msg .= " ⚠️ $errors erreur(s).";
            flash($errors > 0 ? 'warning' : 'success', $msg);
        } else {
            flash('error', "❌ Aucune modification effectuée.");
        }

        redirect('/clients/objectifs?year=' . $year);
    }
}
