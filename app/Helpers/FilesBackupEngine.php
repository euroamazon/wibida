<?php
/**
 * FilesBackupEngine — Backup complet BDD + fichiers physiques.
 *
 * Crée un archive .tar.gz contenant :
 *   - database.sql           (dump SQL global ou par cabinet)
 *   - uploads/<cabinet_slug>/ (fichiers physiques)
 *
 * Utilise PharData (PHP natif) pour créer le .tar.gz.
 *
 * Modes :
 *   - runFullPlatform()      : tout (BDD globale + tous les uploads)
 *   - runForCabinet($id)     : 1 cabinet (BDD filtrée + ses uploads)
 *
 * Stockage : /storage/backups/_full/
 */
class FilesBackupEngine
{
    /**
     * Dossier des backups complets.
     */
    private static function storageRoot(): string
    {
        if (defined('STORAGE_PATH')) {
            return STORAGE_PATH . '/backups/_full';
        }
        return dirname(APP_PATH) . '/storage/backups/_full';
    }

    /**
     * Dossier source des uploads (où sont les fichiers physiques).
     */
    private static function uploadsRoot(): string
    {
        if (defined('UPLOAD_PATH')) {
            return UPLOAD_PATH;
        }
        if (defined('PUBLIC_PATH')) {
            return PUBLIC_PATH . '/uploads';
        }
        return dirname(APP_PATH) . '/public/uploads';
    }

    /**
     * Backup complet de la plateforme (BDD globale + tous les uploads).
     */
    public function runFullPlatform(?int $userId = null, string $label = ''): array
    {
        $startTime = microtime(true);

        try {
            // Préparer dossier
            $dir = self::storageRoot();
            if (!is_dir($dir)) @mkdir($dir, 0755, true);
            if (!is_writable($dir)) {
                return ['success' => false, 'error' => 'Dossier non accessible : ' . $dir];
            }

            $timestamp = date('Ymd_His');
            $tarFilename = "full_backup_{$timestamp}.tar";
            $tarPath = $dir . '/' . $tarFilename;

            // 1. Générer le dump SQL global (en mémoire, dans un fichier temporaire)
            $tempSql = $dir . '/temp_database_' . $timestamp . '.sql';
            $sqlResult = $this->dumpDatabaseToFile($tempSql, null);
            if (!$sqlResult['success']) {
                return ['success' => false, 'error' => 'Dump SQL échoué : ' . $sqlResult['error']];
            }

            // 2. Créer le .tar
            try {
                $tar = new PharData($tarPath);

                // Ajouter le SQL
                $tar->addFile($tempSql, 'database.sql');

                // Ajouter tous les uploads
                $uploadsRoot = self::uploadsRoot();
                $filesAdded = 0;
                $totalSize = 0;
                if (is_dir($uploadsRoot)) {
                    $stats = $this->addDirectoryToTar($tar, $uploadsRoot, 'uploads');
                    $filesAdded = $stats['files'];
                    $totalSize = $stats['size'];
                }

                // 3. Compresser en .tar.gz
                $tar->compress(Phar::GZ);
                $finalPath = $tarPath . '.gz';
                $finalName = $tarFilename . '.gz';

                // Supprimer le .tar non compressé et le SQL temp
                @unlink($tarPath);
                @unlink($tempSql);

                $size = filesize($finalPath) ?: 0;
                $duration = round(microtime(true) - $startTime, 1);

                // 4. Enregistrer en BDD (dans backups, cabinet_id NULL pour global, type 'files')
                $db = Database::getInstance();
                $label = $label ?: 'Backup complet (BDD + fichiers) du ' . date('d/m/Y H:i');
                $db->prepare("
                    INSERT INTO backups (cabinet_id, label, type, filename, size, file_size, file_path, status, created_by, notes, created_at)
                    VALUES (NULL, ?, 'files', ?, ?, ?, ?, 'completed', ?, ?, NOW())
                ")->execute([
                    $label,
                    $finalName,
                    $size,
                    $size,
                    '_full/' . $finalName,
                    $userId,
                    "Backup complet : $filesAdded fichiers, " . self::formatBytes($totalSize) . " uploads, durée {$duration}s",
                ]);

                $backupId = (int)$db->lastInsertId();
                $this->pruneOld();

                // === AUTO-UPLOAD CLOUD ===
                $cloudInfo = $this->autoUploadToCloud($backupId, $finalPath, $finalName);

                return [
                    'success' => true,
                    'filename' => $finalName,
                    'size' => $size,
                    'path' => $finalPath,
                    'files_count' => $filesAdded,
                    'uploads_size' => $totalSize,
                    'duration' => $duration,
                    'sql_size' => $sqlResult['size'] ?? 0,
                    'cloud' => $cloudInfo,
                ];

            } catch (Throwable $e) {
                @unlink($tarPath);
                @unlink($tarPath . '.gz');
                @unlink($tempSql);
                return ['success' => false, 'error' => 'Erreur création archive : ' . $e->getMessage()];
            }

        } catch (Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Backup complet d'UN cabinet (BDD du cabinet + ses uploads uniquement).
     */
    public function runForCabinet(int $cabinetId, ?int $userId = null, string $label = ''): array
    {
        $startTime = microtime(true);

        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("SELECT id, name, slug FROM cabinets WHERE id = ?");
            $stmt->execute([$cabinetId]);
            $cabinet = $stmt->fetch();
            if (!$cabinet) {
                return ['success' => false, 'error' => 'Cabinet introuvable'];
            }

            $dir = self::storageRoot() . '/' . $cabinetId;
            if (!is_dir($dir)) @mkdir($dir, 0755, true);

            $timestamp = date('Ymd_His');
            $tarFilename = "full_backup_{$cabinet['slug']}_{$timestamp}.tar";
            $tarPath = $dir . '/' . $tarFilename;

            // 1. Dump SQL pour ce cabinet uniquement (utilise BackupEngine existant)
            $sqlEngine = new BackupEngine();
            $sqlResult = $sqlEngine->runForCabinet($cabinetId, $userId, "DB pour archive complete");
            if (empty($sqlResult['success'])) {
                return ['success' => false, 'error' => 'Dump SQL cabinet échoué : ' . ($sqlResult['error'] ?? 'inconnu')];
            }

            $sqlSourcePath = (defined('STORAGE_PATH') ? STORAGE_PATH . '/backups' : dirname(APP_PATH) . '/storage/backups')
                           . '/' . $cabinetId . '/' . $sqlResult['filename'];

            // 2. Créer le .tar
            try {
                $tar = new PharData($tarPath);

                // SQL du cabinet
                if (file_exists($sqlSourcePath)) {
                    $tar->addFile($sqlSourcePath, 'database.sql.gz');
                }

                // Uploads du cabinet (uploads/<slug>)
                $cabinetSlug = preg_replace('/[^a-z0-9\-]/', '', strtolower($cabinet['slug']));
                $cabinetUploadsDir = self::uploadsRoot() . '/' . $cabinetSlug;
                $filesAdded = 0;
                $totalSize = 0;
                if (is_dir($cabinetUploadsDir)) {
                    $stats = $this->addDirectoryToTar($tar, $cabinetUploadsDir, 'uploads/' . $cabinetSlug);
                    $filesAdded = $stats['files'];
                    $totalSize = $stats['size'];
                }

                // 3. Compresser
                $tar->compress(Phar::GZ);
                $finalPath = $tarPath . '.gz';
                $finalName = $tarFilename . '.gz';

                @unlink($tarPath);

                $size = filesize($finalPath) ?: 0;
                $duration = round(microtime(true) - $startTime, 1);

                // 4. BDD
                $label = $label ?: "Backup complet (BDD+fichiers) {$cabinet['name']} " . date('d/m/Y H:i');
                $db->prepare("
                    INSERT INTO backups (cabinet_id, label, type, filename, size, file_size, file_path, status, created_by, notes, created_at)
                    VALUES (?, ?, 'files', ?, ?, ?, ?, 'completed', ?, ?, NOW())
                ")->execute([
                    $cabinetId, $label, $finalName, $size, $size,
                    '_full/' . $cabinetId . '/' . $finalName, $userId,
                    "Cabinet : {$cabinet['name']}, $filesAdded fichiers, " . self::formatBytes($totalSize) . ", {$duration}s",
                ]);

                $backupId = (int)$db->lastInsertId();
                $cloudInfo = $this->autoUploadToCloud($backupId, $finalPath, $finalName);

                return [
                    'success' => true,
                    'filename' => $finalName,
                    'size' => $size,
                    'path' => $finalPath,
                    'files_count' => $filesAdded,
                    'uploads_size' => $totalSize,
                    'duration' => $duration,
                    'cabinet_name' => $cabinet['name'],
                    'cloud' => $cloudInfo,
                ];

            } catch (Throwable $e) {
                @unlink($tarPath);
                @unlink($tarPath . '.gz');
                return ['success' => false, 'error' => 'Erreur création archive : ' . $e->getMessage()];
            }

        } catch (Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Dump complet de la base de données dans un fichier SQL.
     * Réutilise la logique de GlobalBackupEngine mais écrit directement.
     */
    private function dumpDatabaseToFile(string $outputFile, ?int $cabinetId = null): array
    {
        try {
            $db = Database::getInstance();
            $fp = @fopen($outputFile, 'w');
            if (!$fp) return ['success' => false, 'error' => 'Impossible de créer ' . $outputFile];

            $appName = class_exists('PlatformSettings') ? PlatformSettings::appName() : 'CabExpert';
            fwrite($fp, "-- {$appName} — Dump complet pour archive\n");
            fwrite($fp, "-- Date : " . date('Y-m-d H:i:s') . "\n");
            if ($cabinetId) fwrite($fp, "-- Cabinet ID : $cabinetId\n");
            fwrite($fp, "SET FOREIGN_KEY_CHECKS=0;\n");
            fwrite($fp, "SET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n");
            fwrite($fp, "SET NAMES utf8mb4;\n\n");

            $tables = $db->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($tables as $table) {
                fwrite($fp, "-- Table : {$table}\n");
                fwrite($fp, "DROP TABLE IF EXISTS `{$table}`;\n");
                $createStmt = $db->query("SHOW CREATE TABLE `{$table}`")->fetch();
                if ($createStmt && isset($createStmt['Create Table'])) {
                    fwrite($fp, $createStmt['Create Table'] . ";\n\n");
                }

                // Données par batch
                $batchSize = 500;
                $offset = 0;
                while (true) {
                    $rows = $db->query("SELECT * FROM `{$table}` LIMIT {$batchSize} OFFSET {$offset}")->fetchAll(PDO::FETCH_ASSOC);
                    if (empty($rows)) break;
                    foreach ($rows as $row) {
                        fwrite($fp, $this->buildInsert($table, $row, $db) . ";\n");
                    }
                    $offset += $batchSize;
                }
                fwrite($fp, "\n");
            }

            fwrite($fp, "SET FOREIGN_KEY_CHECKS=1;\n");
            fclose($fp);

            return ['success' => true, 'size' => filesize($outputFile)];
        } catch (Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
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
     * Ajoute récursivement un dossier au tar.
     */
    private function addDirectoryToTar(PharData $tar, string $sourceDir, string $tarPathInside): array
    {
        $files = 0;
        $size = 0;
        if (!is_dir($sourceDir)) return ['files' => 0, 'size' => 0];

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($sourceDir, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $item) {
            if ($item->isDir()) continue;
            $relativePath = substr($item->getPathname(), strlen($sourceDir) + 1);
            $relativePath = str_replace(DIRECTORY_SEPARATOR, '/', $relativePath);
            $entryPath = $tarPathInside . '/' . $relativePath;
            try {
                $tar->addFile($item->getPathname(), $entryPath);
                $files++;
                $size += $item->getSize();
            } catch (Throwable $e) {
                error_log("[FilesBackupEngine] Add file failed: {$item->getPathname()} : " . $e->getMessage());
            }
        }
        return ['files' => $files, 'size' => $size];
    }

    /**
     * Liste les backups complets (cabinet_id NULL pour global, sinon filtrer).
     */
    public static function listBackups(?int $cabinetId = null, int $limit = 20): array
    {
        try {
            $db = Database::getInstance();
            if ($cabinetId === null) {
                // Tous les backups complets
                $stmt = $db->prepare("
                    SELECT b.*, c.name AS cabinet_name FROM backups b
                    LEFT JOIN cabinets c ON c.id = b.cabinet_id
                    WHERE b.type = 'files'
                    ORDER BY b.created_at DESC LIMIT ?
                ");
                $stmt->bindValue(1, $limit, PDO::PARAM_INT);
            } elseif ($cabinetId === 0) {
                // Globaux uniquement
                $stmt = $db->prepare("
                    SELECT * FROM backups
                    WHERE type = 'files' AND cabinet_id IS NULL
                    ORDER BY created_at DESC LIMIT ?
                ");
                $stmt->bindValue(1, $limit, PDO::PARAM_INT);
            } else {
                $stmt = $db->prepare("
                    SELECT * FROM backups
                    WHERE type = 'files' AND cabinet_id = ?
                    ORDER BY created_at DESC LIMIT ?
                ");
                $stmt->bindValue(1, $cabinetId, PDO::PARAM_INT);
                $stmt->bindValue(2, $limit, PDO::PARAM_INT);
            }
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (Throwable $e) {
            return [];
        }
    }

    /**
     * Chemin absolu d'un backup.
     */
    public static function fullPath(string $relativePath): string
    {
        $base = defined('STORAGE_PATH') ? STORAGE_PATH . '/backups' : dirname(APP_PATH) . '/storage/backups';
        return $base . '/' . ltrim($relativePath, '/');
    }

    /**
     * Purge.
     */
    private function pruneOld(): void
    {
        $retention = class_exists('PlatformSettings') ? PlatformSettings::getInt('backup_retention_days', 30) : 30;
        $dir = self::storageRoot();
        if (!is_dir($dir)) return;
        $cutoff = time() - ($retention * 86400);

        // Globaux
        foreach (glob($dir . '/full_backup_*.tar.gz') as $file) {
            if (filemtime($file) < $cutoff) @unlink($file);
        }
        // Par cabinet (sous-dossiers numériques)
        foreach (glob($dir . '/*/full_backup_*.tar.gz') as $file) {
            if (filemtime($file) < $cutoff) @unlink($file);
        }

        try {
            $db = Database::getInstance();
            $db->prepare("DELETE FROM backups WHERE type = 'files' AND created_at < DATE_SUB(NOW(), INTERVAL ? DAY)")
               ->execute([$retention]);
        } catch (Throwable $e) {}
    }

    /**
     * Auto-upload vers cloud si configuré.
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

    private static function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) return $bytes . ' o';
        if ($bytes < 1024 * 1024) return round($bytes / 1024, 1) . ' Ko';
        if ($bytes < 1024 * 1024 * 1024) return round($bytes / (1024 * 1024), 2) . ' Mo';
        return round($bytes / (1024 * 1024 * 1024), 2) . ' Go';
    }
}
