<?php

/**
 * TaxRateController — Gestion des taux de TVA par cabinet.
 *
 * Accès : cabinet_admin uniquement (paramètres cabinet).
 *
 * Les taux sont soft-deletable (deleted_at) pour préserver l'historique
 * des pièces déjà saisies avec d'anciens taux.
 */
class TaxRateController
{
    private function checkAdminAccess(): void
    {
        if (empty(currentUser())) redirect('/login');
        $user = currentUser();
        if (($user['role_name'] ?? '') !== 'cabinet_admin' && empty($user['is_super_admin'])) {
            flash('error', 'Accès réservé aux administrateurs du cabinet.');
            redirect('/');
        }
    }

    /**
     * Liste + gestion des taux.
     */
    public function index(): void
    {
        $this->checkAdminAccess();
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        $stmt = $db->prepare("
            SELECT tr.*,
                   (SELECT COUNT(*) FROM production_entries pe
                    WHERE pe.tax_rate_id = tr.id AND pe.deleted_at IS NULL) AS usage_count
            FROM tax_rates tr
            WHERE tr.cabinet_id = ? AND tr.deleted_at IS NULL
            ORDER BY tr.sort_order ASC, tr.rate ASC
        ");
        $stmt->execute([$cabinetId]);
        $rates = $stmt->fetchAll();

        $pageTitle = 'Taux de TVA';
        ob_start();
        include APP_PATH . '/Views/parametres/taux-tva.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * Créer un nouveau taux.
     */
    public function store(): void
    {
        $this->checkAdminAccess();
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        $rate = (float)input('rate', 0);
        $label = trim(input('label', ''));
        $description = trim(input('description', ''));
        $isDefault = (int)input('is_default', 0);

        if ($rate < 0 || $rate > 100) {
            flash('error', 'Taux invalide (doit être entre 0 et 100).');
            redirect('/parametres/taux-tva');
        }
        if (empty($label)) {
            flash('error', 'Le libellé est obligatoire.');
            redirect('/parametres/taux-tva');
        }

        // Si is_default, retirer le défaut des autres
        if ($isDefault === 1) {
            $db->prepare("UPDATE tax_rates SET is_default = 0 WHERE cabinet_id = ? AND deleted_at IS NULL")
               ->execute([$cabinetId]);
        }

        // Calculer sort_order = max + 1
        $maxStmt = $db->prepare("SELECT COALESCE(MAX(sort_order), 0) FROM tax_rates WHERE cabinet_id = ?");
        $maxStmt->execute([$cabinetId]);
        $nextOrder = (int)$maxStmt->fetchColumn() + 1;

        $db->prepare("
            INSERT INTO tax_rates (cabinet_id, rate, label, description, is_default, is_active, sort_order, created_at)
            VALUES (?, ?, ?, ?, ?, 1, ?, NOW())
        ")->execute([$cabinetId, $rate, $label, $description, $isDefault, $nextOrder]);

        Audit::log('tax_rate_created', 'tax_rate', (int)$db->lastInsertId(), null, ['rate' => $rate, 'label' => $label]);
        flash('success', '✅ Taux ajouté.');
        redirect('/parametres/taux-tva');
    }

    /**
     * Mettre à jour un taux.
     */
    public function update(): void
    {
        $this->checkAdminAccess();
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $id = inputInt('id');

        if (!$id) redirect('/parametres/taux-tva');

        // Vérif ownership
        $check = $db->prepare("SELECT id FROM tax_rates WHERE id = ? AND cabinet_id = ? AND deleted_at IS NULL");
        $check->execute([$id, $cabinetId]);
        if (!$check->fetch()) {
            flash('error', 'Taux introuvable.');
            redirect('/parametres/taux-tva');
        }

        $rate = (float)input('rate', 0);
        $label = trim(input('label', ''));
        $description = trim(input('description', ''));
        $isDefault = (int)input('is_default', 0);
        $isActive = (int)input('is_active', 1);

        if ($rate < 0 || $rate > 100 || empty($label)) {
            flash('error', 'Données invalides.');
            redirect('/parametres/taux-tva');
        }

        if ($isDefault === 1) {
            $db->prepare("UPDATE tax_rates SET is_default = 0 WHERE cabinet_id = ? AND id != ? AND deleted_at IS NULL")
               ->execute([$cabinetId, $id]);
        }

        $db->prepare("
            UPDATE tax_rates
            SET rate = ?, label = ?, description = ?, is_default = ?, is_active = ?, updated_at = NOW()
            WHERE id = ? AND cabinet_id = ?
        ")->execute([$rate, $label, $description, $isDefault, $isActive, $id, $cabinetId]);

        Audit::log('tax_rate_updated', 'tax_rate', $id);
        flash('success', '✅ Taux mis à jour.');
        redirect('/parametres/taux-tva');
    }

    /**
     * Supprimer (soft-delete) un taux.
     */
    public function delete(): void
    {
        $this->checkAdminAccess();
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $id = inputInt('id');

        if (!$id) redirect('/parametres/taux-tva');

        // Vérifier utilisation
        $usageStmt = $db->prepare("SELECT COUNT(*) FROM production_entries WHERE tax_rate_id = ? AND deleted_at IS NULL");
        $usageStmt->execute([$id]);
        $usage = (int)$usageStmt->fetchColumn();

        if ($usage > 0) {
            // Désactiver seulement (préserver historique)
            $db->prepare("UPDATE tax_rates SET is_active = 0, updated_at = NOW() WHERE id = ? AND cabinet_id = ?")
               ->execute([$id, $cabinetId]);
            flash('info', "⚠️ Le taux a été désactivé (utilisé dans {$usage} saisie(s)). Il reste visible pour l'historique.");
        } else {
            // Soft-delete
            $db->prepare("UPDATE tax_rates SET deleted_at = NOW() WHERE id = ? AND cabinet_id = ?")
               ->execute([$id, $cabinetId]);
            flash('success', '✅ Taux supprimé.');
        }

        Audit::log('tax_rate_deleted', 'tax_rate', $id);
        redirect('/parametres/taux-tva');
    }

    /**
     * Helper public : récupérer les taux actifs d'un cabinet (utilisé par Production).
     */
    public static function getActiveRates(int $cabinetId): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT id, rate, label, is_default
            FROM tax_rates
            WHERE cabinet_id = ? AND is_active = 1 AND deleted_at IS NULL
            ORDER BY sort_order ASC, rate ASC
        ");
        $stmt->execute([$cabinetId]);
        return $stmt->fetchAll();
    }
}
