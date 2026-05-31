<?php

class SauvegardeController
{
    public function index(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        // Récupérer TOUTES les sauvegardes pour calculer le total + paginer
        $stmt = $db->prepare("SELECT b.*, u.first_name, u.last_name FROM backups b LEFT JOIN users u ON b.created_by = u.id WHERE b.cabinet_id = ? ORDER BY b.created_at DESC");
        $stmt->execute([$cabinetId]);
        $allBackups = $stmt->fetchAll();
        $totalBackups = count($allBackups);

        // Pagination
        $pagination = new Pagination($totalBackups);
        $backups = array_slice($allBackups, $pagination->offset(), $pagination->perPage);

        // Total cumulé sur TOUTES les sauvegardes (pas que la page)
        $totalSize = 0;
        foreach ($allBackups as $b) { $totalSize += (int)($b['size'] ?? 0); }

        // Paramètres de planification (clé => valeur)
        $stmt = $db->prepare("SELECT setting_key, setting_value FROM settings WHERE cabinet_id = ? AND `group` = 'backup'");
        $stmt->execute([$cabinetId]);
        $settings = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }

        $pageTitle = 'Sauvegardes';
        ob_start();
        include APP_PATH . '/Views/sauvegardes/index.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * Créer une sauvegarde manuelle (bouton "Créer une sauvegarde maintenant").
     * Utilise BackupEngine pour faire un vrai dump SQL.
     */
    public function create(): void
    {
        $cabinetId = currentCabinetId();
        $label = trim(input('label', '')) ?: 'Sauvegarde manuelle du ' . date('d/m/Y H:i');

        $engine = new BackupEngine();
        $result = $engine->runForCabinet($cabinetId, Auth::id(), $label);

        if ($result['success']) {
            $sizeStr = $this->formatSize($result['size']);
            flash('success', "✅ Sauvegarde créée : {$result['filename']} ({$sizeStr})");
            Audit::log('backup_created', 'backup', null, null, ['filename' => $result['filename']]);
        } else {
            flash('error', '❌ Erreur lors de la sauvegarde : ' . ($result['error'] ?? 'Inconnue'));
        }

        redirect('/sauvegardes');
    }

    public function download(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $id = inputInt('id');

        if (!Tenant::owns('backups', $id)) {
            flash('error', 'Accès refusé.');
            redirect('/sauvegardes');
        }

        $stmt = $db->prepare("SELECT * FROM backups WHERE id = ? AND cabinet_id = ?");
        $stmt->execute([$id, $cabinetId]);
        $backup = $stmt->fetch();

        if (!$backup) {
            flash('error', 'Sauvegarde introuvable.');
            redirect('/sauvegardes');
        }

        // Trouver le fichier physique (priorité : file_path > filename dans /<cabinet_id>/)
        $storageRoot = defined('STORAGE_PATH') ? STORAGE_PATH . '/backups' : dirname(APP_PATH) . '/storage/backups';

        if (!empty($backup['file_path']) && file_exists($storageRoot . '/' . $backup['file_path'])) {
            $filePath = $storageRoot . '/' . $backup['file_path'];
        } elseif (file_exists($storageRoot . '/' . $cabinetId . '/' . $backup['filename'])) {
            $filePath = $storageRoot . '/' . $cabinetId . '/' . $backup['filename'];
        } elseif (file_exists($storageRoot . '/' . $backup['filename'])) {
            $filePath = $storageRoot . '/' . $backup['filename'];
        } else {
            flash('error', 'Fichier de sauvegarde introuvable sur le serveur.');
            redirect('/sauvegardes');
        }

        $isGz = str_ends_with($backup['filename'], '.gz');
        header('Content-Type: ' . ($isGz ? 'application/gzip' : 'application/sql'));
        header('Content-Disposition: attachment; filename="' . $backup['filename'] . '"');
        header('Content-Length: ' . filesize($filePath));
        readfile($filePath);

        Audit::log('backup_downloaded', 'backup', $id);
        exit;
    }

    public function delete(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $id = inputInt('id');

        if ($id <= 0 || !Tenant::owns('backups', $id)) {
            flash('error', 'Accès refusé.');
            redirect('/sauvegardes');
        }

        $stmt = $db->prepare("SELECT * FROM backups WHERE id = ? AND cabinet_id = ?");
        $stmt->execute([$id, $cabinetId]);
        $backup = $stmt->fetch();

        if (!$backup) {
            flash('error', 'Sauvegarde introuvable.');
            redirect('/sauvegardes');
        }

        // Supprimer le fichier physique s'il existe
        $storageRoot = defined('STORAGE_PATH') ? STORAGE_PATH . '/backups' : dirname(APP_PATH) . '/storage/backups';

        $paths = [
            $storageRoot . '/' . ($backup['file_path'] ?? ''),
            $storageRoot . '/' . $cabinetId . '/' . $backup['filename'],
            $storageRoot . '/' . $backup['filename'],
        ];
        foreach ($paths as $path) {
            if ($path && file_exists($path)) {
                @unlink($path);
                break;
            }
        }

        // Supprimer la ligne en base
        $db->prepare("DELETE FROM backups WHERE id = ? AND cabinet_id = ?")->execute([$id, $cabinetId]);

        Audit::log('backup_deleted', 'backup', $id);
        flash('success', 'Sauvegarde supprimée.');
        redirect('/sauvegardes');
    }

    /**
     * Enregistrer les paramètres de planification.
     */
    public function settings(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        $settings = [
            'backup_daily'   => input('backup_daily')   ? '1' : '0',
            'backup_weekly'  => input('backup_weekly')  ? '1' : '0',
            'backup_monthly' => input('backup_monthly') ? '1' : '0',
        ];

        foreach ($settings as $key => $value) {
            $stmt = $db->prepare("SELECT id FROM settings WHERE cabinet_id = ? AND `group` = 'backup' AND setting_key = ?");
            $stmt->execute([$cabinetId, $key]);
            $existing = $stmt->fetch();

            if ($existing) {
                $db->prepare("UPDATE settings SET setting_value = ?, updated_at = NOW() WHERE id = ?")
                    ->execute([$value, $existing['id']]);
            } else {
                $db->prepare("INSERT INTO settings (cabinet_id, `group`, setting_key, setting_value, type, created_at, updated_at) VALUES (?, 'backup', ?, ?, 'string', NOW(), NOW())")
                    ->execute([$cabinetId, $key, $value]);
            }
        }

        Audit::log('backup_settings_updated', 'settings', null, null, $settings);
        flash('success', 'Paramètres de sauvegarde enregistrés.');
        redirect('/sauvegardes');
    }

    /**
     * Endpoint cron pour sauvegardes automatiques.
     * URL : /cron/sauvegardes?key=XXX&frequency=daily|weekly|monthly
     */
    public function cron(): void
    {
        header('Content-Type: text/plain; charset=utf-8');

        $appConfig = require CONFIG_PATH . '/app.php';
        $expectedKey = $appConfig['cron_key'] ?? '';
        $providedKey = input('key', '');

        if (empty($expectedKey) || !hash_equals($expectedKey, (string)$providedKey)) {
            http_response_code(403);
            echo "Accès refusé\n";
            exit;
        }

        $frequency = input('frequency', 'daily');
        if (!in_array($frequency, ['daily', 'weekly', 'monthly'])) {
            echo "Fréquence invalide. Valeurs : daily, weekly, monthly\n";
            exit;
        }

        echo "Runner sauvegardes ({$frequency}) — " . date('Y-m-d H:i:s') . "\n";
        echo "========================================\n\n";

        $engine = new BackupEngine();
        $results = $engine->runScheduled($frequency);

        $okCount = 0;
        $failCount = 0;
        foreach ($results as $cabinetName => $res) {
            if ($res['success']) {
                $sizeStr = $this->formatSize($res['size']);
                echo "[OK] {$cabinetName} : {$res['filename']} ({$sizeStr})\n";
                $okCount++;
            } else {
                echo "[XX] {$cabinetName} : {$res['error']}\n";
                $failCount++;
            }
        }

        echo "\nTotal : {$okCount} sauvegarde(s) créée(s), {$failCount} erreur(s)\n";
        exit;
    }

    private function formatSize(int $bytes): string
    {
        if ($bytes <= 0) return '0 o';
        $units = ['o', 'Ko', 'Mo', 'Go', 'To'];
        $i = floor(log($bytes, 1024));
        return round($bytes / pow(1024, $i), 1) . ' ' . $units[$i];
    }
}
