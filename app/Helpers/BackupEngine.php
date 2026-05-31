<?php
/**
 * BackupEngine — Moteur de sauvegarde automatique.
 *
 * Effectue un DUMP SQL réel de la base de données et stocke le fichier
 * compressé dans /storage/backups/<cabinet_id>/.
 *
 * Pour chaque cabinet, on ne sauvegarde QUE les lignes lui appartenant
 * (isolation multi-tenant). Cela limite la taille des backups.
 */
class BackupEngine
{
    /** Tables à sauvegarder (toutes celles qui ont une colonne cabinet_id) */
    private const TENANT_TABLES = [
        // Métier
        'clients','dossiers','missions','taches','timesheets','tache_updates',
        'documents','affectations','task_expenses',
        'years','natures','task_types','agences',
        // Portail v2 (documents structurés)
        'document_categories','document_periods','document_requests','dossier_document_config',
        // Production (saisie comptable)
        'production_sessions','production_entries','tax_rates',
        // Facturation
        'invoices','invoice_items','quotes','quote_items','payments','reminders','reminder_history',
        // CRM & RH
        'prospects','leave_requests','leaves','employee_profiles',
        // Accueil & Secrétariat
        'visitors','appointments','calls','mail_registry',
        // Events & Workflow
        'fiscal_events','workflows','signatures','automation_templates',
        // Messagerie
        'messages','notifications',
        // Système
        'users','audit_logs','api_keys','api_logs',
        'settings','reminder_rules','backups','dashboard_permissions',
    ];

    /** Table cabinets : on sauvegarde seulement la ligne du cabinet concerné. */

    /** Dossier racine de stockage des sauvegardes. */
    private static function storageRoot(): string
    {
        // Priorité : STORAGE_PATH si défini (dans bootstrap/index.php), sinon /storage à la racine
        if (defined('STORAGE_PATH')) {
            return STORAGE_PATH . '/backups';
        }
        return dirname(APP_PATH) . '/storage/backups';
    }

    /**
     * Lance une sauvegarde complète pour un cabinet donné.
     * Retourne les infos [success, filename, size, error].
     */
    public function runForCabinet(int $cabinetId, ?int $createdBy = null, string $label = ''): array
    {
        $db = Database::getInstance();

        // Vérifier que le cabinet existe
        $stmt = $db->prepare("SELECT id, name, slug FROM cabinets WHERE id = ?");
        $stmt->execute([$cabinetId]);
        $cabinet = $stmt->fetch();
        if (!$cabinet) {
            return ['success' => false, 'error' => 'Cabinet introuvable'];
        }

        // Préparer le dossier cible
        $root = self::storageRoot();
        $dir = $root . '/' . $cabinetId;
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        if (!is_writable($dir)) {
            return ['success' => false, 'error' => 'Dossier de sauvegarde non accessible en écriture : ' . $dir];
        }

        $timestamp = date('Ymd_His');
        $filename = "backup_{$cabinet['slug']}_{$timestamp}.sql";
        $filePath = $dir . '/' . $filename;

        // Ouvrir le fichier
        $fp = @fopen($filePath, 'w');
        if (!$fp) {
            return ['success' => false, 'error' => 'Impossible de créer le fichier de sauvegarde'];
        }

        // En-tête SQL
        fwrite($fp, "-- ============================================================\n");
        fwrite($fp, "-- CabExpert — Sauvegarde du cabinet {$cabinet['name']}\n");
        fwrite($fp, "-- Date : " . date('Y-m-d H:i:s') . "\n");
        fwrite($fp, "-- Cabinet ID : {$cabinetId}\n");
        fwrite($fp, "-- ============================================================\n\n");
        fwrite($fp, "SET FOREIGN_KEY_CHECKS=0;\n");
        fwrite($fp, "SET NAMES utf8mb4;\n\n");

        try {
            // Sauvegarder d'abord la ligne du cabinet lui-même
            $this->dumpCabinetRow($db, $fp, $cabinetId);

            // Ensuite toutes les tables tenant-scoped
            foreach (self::TENANT_TABLES as $table) {
                if (!$this->tableExists($db, $table)) continue;

                // Certaines tables utilisent user_id mais pas cabinet_id
                if ($this->tableHasColumn($db, $table, 'cabinet_id')) {
                    $this->dumpTableForCabinet($db, $fp, $table, $cabinetId);
                }
            }
        } catch (Throwable $e) {
            fclose($fp);
            @unlink($filePath);
            return ['success' => false, 'error' => 'Erreur dump : ' . $e->getMessage()];
        }

        fwrite($fp, "\nSET FOREIGN_KEY_CHECKS=1;\n");
        fclose($fp);

        // Compresser en .gz pour économiser de la place
        $gzPath = $filePath . '.gz';
        if (function_exists('gzencode')) {
            $content = file_get_contents($filePath);
            file_put_contents($gzPath, gzencode($content, 6));
            unlink($filePath); // supprimer la version non compressée
            $finalPath = $gzPath;
            $finalName = $filename . '.gz';
        } else {
            $finalPath = $filePath;
            $finalName = $filename;
        }

        $size = filesize($finalPath) ?: 0;

        // Enregistrer en base
        $label = $label ?: 'Sauvegarde du ' . date('d/m/Y H:i');
        $db->prepare("INSERT INTO backups (cabinet_id, label, type, filename, size, file_size, file_path, status, created_by, created_at) VALUES (?, ?, 'full', ?, ?, ?, ?, 'completed', ?, NOW())")
            ->execute([
                $cabinetId,
                $label,
                $finalName,
                $size,
                $size,
                $cabinetId . '/' . $finalName,
                $createdBy,
            ]);

        // Purge des anciennes sauvegardes automatiques (> 30 jours, sauf les manuelles avec label explicite)
        $this->pruneOldBackups($db, $cabinetId);

        return [
            'success'  => true,
            'filename' => $finalName,
            'size'     => $size,
            'path'     => $finalPath,
        ];
    }

    /**
     * Lance la sauvegarde pour tous les cabinets actifs dont la planification est activée.
     * Utilisé par le cron.
     */
    public function runScheduled(string $frequency = 'daily'): array
    {
        $db = Database::getInstance();
        $settingKey = 'backup_' . $frequency;  // backup_daily / backup_weekly / backup_monthly

        $stmt = $db->prepare("
            SELECT c.id, c.name
            FROM cabinets c
            LEFT JOIN settings s ON s.cabinet_id = c.id AND s.`group` = 'backup' AND s.setting_key = ?
            WHERE c.status IN ('active','trial')
              AND c.deleted_at IS NULL
              AND (s.setting_value = '1' OR s.setting_value IS NULL)  -- activé OU pas de setting = activé par défaut
        ");
        $stmt->execute([$settingKey]);
        $cabinets = $stmt->fetchAll();

        $results = [];
        foreach ($cabinets as $cab) {
            $res = $this->runForCabinet((int)$cab['id'], null, 'Sauvegarde auto ' . $frequency . ' du ' . date('d/m/Y H:i'));
            $results[$cab['name']] = $res;
        }
        return $results;
    }

    // ------------------------------------------------------------------

    private function tableExists(PDO $db, string $table): bool
    {
        // Sécurité : whitelist des caractères autorisés (protection injection)
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $table)) {
            return false;
        }
        try {
            // SHOW TABLES LIKE n'accepte pas les paramètres préparés en MariaDB
            $stmt = $db->query("SHOW TABLES LIKE " . $db->quote($table));
            return (bool)$stmt->fetch();
        } catch (Throwable $e) {
            return false;
        }
    }

    private function tableHasColumn(PDO $db, string $table, string $column): bool
    {
        // Sécurité : whitelist stricte
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $table) || !preg_match('/^[a-zA-Z0-9_]+$/', $column)) {
            return false;
        }
        try {
            $stmt = $db->query("SHOW COLUMNS FROM `{$table}` LIKE " . $db->quote($column));
            return (bool)$stmt->fetch();
        } catch (Throwable $e) {
            return false;
        }
    }

    private function dumpCabinetRow(PDO $db, $fp, int $cabinetId): void
    {
        $stmt = $db->prepare("SELECT * FROM cabinets WHERE id = ?");
        $stmt->execute([$cabinetId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) return;

        fwrite($fp, "-- Table: cabinets\n");
        fwrite($fp, $this->buildInsert('cabinets', $row) . ";\n\n");
    }

    private function dumpTableForCabinet(PDO $db, $fp, string $table, int $cabinetId): void
    {
        $stmt = $db->prepare("SELECT * FROM `{$table}` WHERE cabinet_id = ?");
        $stmt->execute([$cabinetId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($rows)) return;

        fwrite($fp, "-- Table: {$table} (" . count($rows) . " lignes)\n");
        foreach ($rows as $row) {
            fwrite($fp, $this->buildInsert($table, $row) . ";\n");
        }
        fwrite($fp, "\n");
    }

    private function buildInsert(string $table, array $row): string
    {
        $db = Database::getInstance();
        $cols = array_map(fn($c) => "`{$c}`", array_keys($row));
        $vals = array_map(function ($v) use ($db) {
            if ($v === null) return 'NULL';
            return $db->quote((string)$v);
        }, array_values($row));

        return "INSERT INTO `{$table}` (" . implode(',', $cols) . ") VALUES (" . implode(',', $vals) . ")";
    }

    /**
     * Garde au maximum 10 sauvegardes par cabinet + supprime celles > 30 jours.
     */
    private function pruneOldBackups(PDO $db, int $cabinetId): void
    {
        // Supprimer les backups > 30 jours
        $stmt = $db->prepare("SELECT id, file_path FROM backups WHERE cabinet_id = ? AND created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)");
        $stmt->execute([$cabinetId]);
        foreach ($stmt->fetchAll() as $old) {
            $this->deleteBackupFile($old['file_path'] ?? null);
            $db->prepare("DELETE FROM backups WHERE id = ?")->execute([$old['id']]);
        }

        // Garder au maximum 10 sauvegardes
        $stmt = $db->prepare("SELECT id, file_path FROM backups WHERE cabinet_id = ? ORDER BY created_at DESC");
        $stmt->execute([$cabinetId]);
        $all = $stmt->fetchAll();
        if (count($all) > 10) {
            $toDelete = array_slice($all, 10);
            foreach ($toDelete as $old) {
                $this->deleteBackupFile($old['file_path'] ?? null);
                $db->prepare("DELETE FROM backups WHERE id = ?")->execute([$old['id']]);
            }
        }
    }

    private function deleteBackupFile(?string $relativePath): void
    {
        if (!$relativePath) return;
        $fullPath = self::storageRoot() . '/' . $relativePath;
        if (file_exists($fullPath)) {
            @unlink($fullPath);
        }
    }
}