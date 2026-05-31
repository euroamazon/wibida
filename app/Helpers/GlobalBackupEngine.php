<?php
/**
 * GlobalBackupEngine — Sauvegarde COMPLÈTE de toute l'application.
 *
 * Diffère de BackupEngine (qui sauvegarde par cabinet) :
 *   - Ne filtre par AUCUN critère (toutes les lignes de toutes les tables)
 *   - Inclut les tables système : roles, permissions, cabinets, subscription_plans, ...
 *   - Génère un seul fichier .sql.gz contenant tout
 *
 * Usage :
 *   $engine = new GlobalBackupEngine();
 *   $result = $engine->run(?int $userId, string $label);
 *   // ['success' => bool, 'filename' => '...', 'size' => N, 'path' => '/backups/_global/...']
 */
class GlobalBackupEngine
{
    /**
     * Tables à exclure (par exemple : tables temporaires, logs très volumineux).
     * Vide par défaut — on sauvegarde TOUT.
     */
    private const EXCLUDED_TABLES = [
        // Aucune exclusion par défaut — modifier ici si nécessaire
    ];

    /**
     * Dossier de stockage des backups globaux.
     */
    private static function storageRoot(): string
    {
        if (defined('STORAGE_PATH')) {
            return STORAGE_PATH . '/backups/_global';
        }
        return dirname(APP_PATH) . '/storage/backups/_global';
    }

    /**
     * Lance la sauvegarde globale.
     *
     * @param int|null $userId  ID de l'utilisateur qui déclenche
     * @param string $label     Libellé optionnel
     * @return array            ['success', 'filename', 'size', 'path', 'tables_count', 'rows_count', 'error']
     */
    public function run(?int $userId = null, string $label = ''): array
    {
        $startTime = microtime(true);

        try {
            $db = Database::getInstance();

            // Préparer le dossier
            $dir = self::storageRoot();
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            if (!is_writable($dir)) {
                return ['success' => false, 'error' => 'Dossier non accessible en écriture : ' . $dir];
            }

            $timestamp = date('Ymd_His');
            $filename = "global_backup_{$timestamp}.sql";
            $filePath = $dir . '/' . $filename;

            // Ouvrir le fichier
            $fp = @fopen($filePath, 'w');
            if (!$fp) {
                return ['success' => false, 'error' => 'Impossible de créer le fichier'];
            }

            // En-tête
            $appName = class_exists('PlatformSettings') ? PlatformSettings::appName() : 'CabExpert';
            fwrite($fp, "-- ============================================================\n");
            fwrite($fp, "-- {$appName} — Sauvegarde GLOBALE complète\n");
            fwrite($fp, "-- Date : " . date('Y-m-d H:i:s') . "\n");
            fwrite($fp, "-- Toutes les tables, tous les cabinets, toutes les données\n");
            fwrite($fp, "-- ============================================================\n\n");
            fwrite($fp, "SET FOREIGN_KEY_CHECKS=0;\n");
            fwrite($fp, "SET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n");
            fwrite($fp, "SET NAMES utf8mb4;\n");
            fwrite($fp, "SET time_zone='+00:00';\n\n");

            // Lister toutes les tables
            $stmt = $db->query("SHOW TABLES");
            $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);

            if (empty($tables)) {
                fclose($fp);
                @unlink($filePath);
                return ['success' => false, 'error' => 'Aucune table trouvée dans la base'];
            }

            $tablesCount = 0;
            $rowsCount = 0;

            foreach ($tables as $table) {
                if (in_array($table, self::EXCLUDED_TABLES, true)) continue;

                fwrite($fp, "-- ----------------------------------------------------------\n");
                fwrite($fp, "-- Table : {$table}\n");
                fwrite($fp, "-- ----------------------------------------------------------\n\n");

                // Schéma
                fwrite($fp, "DROP TABLE IF EXISTS `{$table}`;\n");
                $createStmt = $db->query("SHOW CREATE TABLE `{$table}`")->fetch();
                if ($createStmt && isset($createStmt['Create Table'])) {
                    fwrite($fp, $createStmt['Create Table'] . ";\n\n");
                }

                // Données
                $countResult = $db->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
                $rowsInTable = (int)$countResult;

                if ($rowsInTable > 0) {
                    fwrite($fp, "-- {$rowsInTable} ligne(s)\n");

                    // Pour les grosses tables, on traite par batches de 500
                    $batchSize = 500;
                    $offset = 0;

                    while ($offset < $rowsInTable) {
                        $rows = $db->query("SELECT * FROM `{$table}` LIMIT {$batchSize} OFFSET {$offset}")->fetchAll(PDO::FETCH_ASSOC);
                        if (empty($rows)) break;

                        foreach ($rows as $row) {
                            fwrite($fp, $this->buildInsert($table, $row, $db) . ";\n");
                        }
                        $offset += $batchSize;
                    }
                    fwrite($fp, "\n");
                    $rowsCount += $rowsInTable;
                }

                $tablesCount++;
            }

            // Footer
            fwrite($fp, "\nSET FOREIGN_KEY_CHECKS=1;\n\n");
            fwrite($fp, "-- ============================================================\n");
            fwrite($fp, "-- FIN du backup global\n");
            fwrite($fp, "-- Tables : {$tablesCount}\n");
            fwrite($fp, "-- Lignes totales : {$rowsCount}\n");
            fwrite($fp, "-- Durée : " . round(microtime(true) - $startTime, 1) . "s\n");
            fwrite($fp, "-- ============================================================\n");
            fclose($fp);

            // Compresser en .gz
            $finalPath = $filePath;
            $finalName = $filename;
            if (function_exists('gzencode')) {
                $gzPath = $filePath . '.gz';
                $content = file_get_contents($filePath);
                file_put_contents($gzPath, gzencode($content, 9)); // compression maximum
                unlink($filePath);
                $finalPath = $gzPath;
                $finalName = $filename . '.gz';
            }

            $size = filesize($finalPath) ?: 0;
            $duration = round(microtime(true) - $startTime, 1);

            // Enregistrer dans la table backups (cabinet_id = NULL pour global)
            try {
                $label = $label ?: 'Sauvegarde globale du ' . date('d/m/Y H:i');
                $db->prepare("
                    INSERT INTO backups (cabinet_id, label, type, filename, size, file_size, file_path, status, created_by, notes, created_at)
                    VALUES (NULL, ?, 'full', ?, ?, ?, ?, 'completed', ?, ?, NOW())
                ")->execute([
                    $label,
                    $finalName,
                    $size,
                    $size,
                    '_global/' . $finalName,
                    $userId,
                    "Backup GLOBAL : {$tablesCount} tables, {$rowsCount} lignes, {$duration}s",
                ]);
            } catch (Throwable $e) {
                // Si l'INSERT échoue, on n'invalide pas le backup (le fichier existe)
                error_log('[GlobalBackupEngine] INSERT failed : ' . $e->getMessage());
            }

            // Récupérer l'ID du backup pour le tracking cloud
            $backupId = (int)Database::getInstance()->lastInsertId();

            // Purge des anciens backups globaux selon la rétention
            $this->pruneOld();

            // === AUTO-UPLOAD CLOUD si activé ===
            $cloudInfo = $this->autoUploadToCloud($backupId, $finalPath, $finalName);

            return [
                'success' => true,
                'filename' => $finalName,
                'size' => $size,
                'path' => $finalPath,
                'relative_path' => '_global/' . $finalName,
                'tables_count' => $tablesCount,
                'rows_count' => $rowsCount,
                'duration' => $duration,
                'cloud' => $cloudInfo,
            ];

        } catch (Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Upload auto vers le cloud si configuré et activé.
     */
    private function autoUploadToCloud(int $backupId, string $localPath, string $filename): ?array
    {
        if (!class_exists('CloudUploader')) return null;
        if (!CloudUploader::isAutoUploadEnabled()) return null;

        try {
            $result = CloudUploader::upload($localPath, $filename);
            if ($result['success']) {
                CloudUploader::markUploaded($backupId, $result['remote_path']);
                return ['uploaded' => true, 'remote_path' => $result['remote_path'], 'duration' => $result['duration']];
            } else {
                CloudUploader::markError($backupId, $result['error'] ?? 'inconnu');
                return ['uploaded' => false, 'error' => $result['error'] ?? 'inconnu'];
            }
        } catch (Throwable $e) {
            CloudUploader::markError($backupId, $e->getMessage());
            return ['uploaded' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Construit un INSERT INTO sécurisé.
     */
    private function buildInsert(string $table, array $row, PDO $db): string
    {
        $cols = array_map(fn($c) => "`{$c}`", array_keys($row));
        $vals = array_map(function ($v) use ($db) {
            if ($v === null) return 'NULL';
            if (is_int($v) || is_float($v)) return (string)$v;
            return $db->quote((string)$v);
        }, array_values($row));

        return 'INSERT INTO `' . $table . '` (' . implode(', ', $cols) . ') VALUES (' . implode(', ', $vals) . ')';
    }

    /**
     * Purge les anciens backups globaux selon la rétention configurée.
     */
    private function pruneOld(): void
    {
        $retention = class_exists('PlatformSettings') ? PlatformSettings::getInt('backup_retention_days', 30) : 30;
        $dir = self::storageRoot();
        if (!is_dir($dir)) return;

        $now = time();
        $cutoff = $now - ($retention * 86400);

        foreach (glob($dir . '/global_backup_*.sql*') as $file) {
            if (filemtime($file) < $cutoff) {
                @unlink($file);
            }
        }

        // Purger aussi en BDD
        try {
            $db = Database::getInstance();
            $db->prepare("
                DELETE FROM backups
                WHERE cabinet_id IS NULL
                  AND created_at < DATE_SUB(NOW(), INTERVAL ? DAY)
            ")->execute([$retention]);
        } catch (Throwable $e) {
            // Silent
        }
    }

    /**
     * Liste les backups globaux disponibles (dernier en premier).
     */
    public static function listBackups(int $limit = 20): array
    {
        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("
                SELECT id, label, filename, size, file_size, file_path, created_at, created_by, notes
                FROM backups
                WHERE cabinet_id IS NULL
                ORDER BY created_at DESC
                LIMIT ?
            ");
            $stmt->bindValue(1, $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (Throwable $e) {
            return [];
        }
    }

    /**
     * Récupère le chemin absolu d'un backup global pour téléchargement.
     */
    public static function fullPath(string $relativePath): string
    {
        $base = defined('STORAGE_PATH') ? STORAGE_PATH . '/backups' : dirname(APP_PATH) . '/storage/backups';
        return $base . '/' . ltrim($relativePath, '/');
    }
}
