<?php
/**
 * RestoreEngine — Restauration sécurisée des backups.
 *
 * Modes :
 *   - restoreGlobal()   : restauration de TOUTE la base depuis un backup global
 *   - restoreCabinet()  : restauration d'UN cabinet depuis son propre backup
 *
 * Sécurité :
 *   - Backup automatique AVANT toute restauration (rollback)
 *   - Mode maintenance activé pendant l'opération
 *   - Préservation des hash de mots de passe (les hash sont restaurés tels quels)
 *   - Audit log détaillé
 *   - Vérifications post-restauration
 *
 * NE TOUCHE JAMAIS aux mots de passe : les hash bcrypt sont restaurés
 * exactement comme ils étaient dans le backup. Les utilisateurs gardent
 * leurs mots de passe d'avant la restauration.
 */
class RestoreEngine
{
    /**
     * Restauration GLOBALE (toute la base).
     *
     * @param int $backupId  ID du backup global à restaurer
     * @param int $userId    Super-admin qui déclenche
     * @return array         ['success', 'pre_backup_id', 'tables_restored', 'rows_restored', 'duration', 'error']
     */
    public function restoreGlobal(int $backupId, int $userId): array
    {
        $startTime = microtime(true);
        $log = [];
        $log[] = "[" . date('H:i:s') . "] Début restauration globale";

        try {
            $db = Database::getInstance();

            // 1. Charger le backup
            $stmt = $db->prepare("SELECT * FROM backups WHERE id = ? AND cabinet_id IS NULL");
            $stmt->execute([$backupId]);
            $backup = $stmt->fetch();

            if (!$backup) {
                return ['success' => false, 'error' => 'Backup global introuvable', 'log' => $log];
            }

            $filePath = $this->resolveBackupPath($backup['file_path']);
            if (!file_exists($filePath)) {
                return ['success' => false, 'error' => 'Fichier introuvable : ' . $backup['file_path'], 'log' => $log];
            }
            $log[] = "[" . date('H:i:s') . "] Backup source : {$backup['filename']}";

            // 2. SÉCURITÉ : créer un backup AVANT
            $log[] = "[" . date('H:i:s') . "] Création backup de sécurité...";
            $preBackup = (new GlobalBackupEngine())->run($userId, '🔐 Pré-restauration ' . date('d/m/Y H:i'));
            if (empty($preBackup['success'])) {
                return ['success' => false, 'error' => 'Backup de sécurité échoué : ' . ($preBackup['error'] ?? 'inconnu'), 'log' => $log];
            }
            $log[] = "[" . date('H:i:s') . "] Backup de sécurité OK : {$preBackup['filename']} ({$preBackup['size']} octets)";

            // Récupérer l'ID du backup de sécurité
            $preBackupId = (int)$db->query("SELECT id FROM backups WHERE cabinet_id IS NULL ORDER BY id DESC LIMIT 1")->fetchColumn();

            // 3. Activer mode maintenance
            $maintenanceWasOn = PlatformSettings::getBool('maintenance_mode');
            if (!$maintenanceWasOn) {
                PlatformSettings::set('maintenance_mode', '1', 'bool', 'maintenance');
                PlatformSettings::set('maintenance_message', 'Restauration en cours. Revenez dans quelques minutes.', 'string', 'maintenance');
                $log[] = "[" . date('H:i:s') . "] Mode maintenance activé";
            }

            try {
                // 4. Décompresser le SQL
                $log[] = "[" . date('H:i:s') . "] Décompression du fichier...";
                $sql = $this->readSqlFile($filePath);
                if ($sql === false) {
                    throw new Exception('Décompression échouée');
                }

                // 5. Exécuter le SQL
                $log[] = "[" . date('H:i:s') . "] Exécution SQL...";
                $stats = $this->executeSql($db, $sql);
                $log[] = "[" . date('H:i:s') . "] {$stats['statements']} requêtes exécutées, {$stats['errors']} erreurs";

                // 6. Vérifications post-restauration
                $verify = $this->verifyAfterRestore($db);
                $log[] = "[" . date('H:i:s') . "] Post-vérification : {$verify['cabinets']} cabinets, {$verify['users']} users";

                $duration = round(microtime(true) - $startTime, 1);

                // 7. Audit log
                Audit::log('platform_global_restore', 'backups', $backupId, null, [
                    'pre_backup_id' => $preBackupId,
                    'duration' => $duration,
                    'statements' => $stats['statements'],
                    'errors' => $stats['errors'],
                ]);

                return [
                    'success' => true,
                    'pre_backup_id' => $preBackupId,
                    'pre_backup_filename' => $preBackup['filename'],
                    'tables_restored' => $stats['tables'],
                    'statements' => $stats['statements'],
                    'errors_count' => $stats['errors'],
                    'duration' => $duration,
                    'verify' => $verify,
                    'log' => $log,
                ];

            } finally {
                // 8. Désactiver maintenance si on l'a activée
                if (!$maintenanceWasOn) {
                    PlatformSettings::set('maintenance_mode', '0', 'bool', 'maintenance');
                    $log[] = "[" . date('H:i:s') . "] Mode maintenance désactivé";
                }
            }

        } catch (Throwable $e) {
            $log[] = "[" . date('H:i:s') . "] ERREUR : " . $e->getMessage();
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'log' => $log,
                'pre_backup_id' => $preBackupId ?? null,
            ];
        }
    }

    /**
     * Restauration d'UN cabinet uniquement.
     *
     * @param int $backupId      ID du backup cabinet à restaurer
     * @param int $userId        Super-admin qui déclenche
     * @return array
     */
    public function restoreCabinet(int $backupId, int $userId): array
    {
        $startTime = microtime(true);
        $log = [];
        $log[] = "[" . date('H:i:s') . "] Début restauration cabinet";

        try {
            $db = Database::getInstance();

            // 1. Charger le backup
            $stmt = $db->prepare("
                SELECT b.*, c.name AS cabinet_name, c.slug AS cabinet_slug
                FROM backups b
                LEFT JOIN cabinets c ON c.id = b.cabinet_id
                WHERE b.id = ? AND b.cabinet_id IS NOT NULL
            ");
            $stmt->execute([$backupId]);
            $backup = $stmt->fetch();

            if (!$backup) {
                return ['success' => false, 'error' => 'Backup cabinet introuvable', 'log' => $log];
            }

            $cabinetId = (int)$backup['cabinet_id'];
            $cabinetName = $backup['cabinet_name'] ?? 'Cabinet #' . $cabinetId;

            $filePath = $this->resolveBackupPath($backup['file_path']);
            if (!file_exists($filePath)) {
                return ['success' => false, 'error' => 'Fichier introuvable : ' . $backup['file_path'], 'log' => $log];
            }
            $log[] = "[" . date('H:i:s') . "] Backup source : {$backup['filename']} (cabinet : {$cabinetName})";

            // 2. SÉCURITÉ : créer un backup du cabinet AVANT
            $log[] = "[" . date('H:i:s') . "] Création backup de sécurité du cabinet...";
            $preBackup = (new BackupEngine())->runForCabinet($cabinetId, $userId, '🔐 Pré-restauration ' . date('d/m/Y H:i'));
            if (empty($preBackup['success'])) {
                return ['success' => false, 'error' => 'Backup de sécurité échoué : ' . ($preBackup['error'] ?? 'inconnu'), 'log' => $log];
            }
            $log[] = "[" . date('H:i:s') . "] Backup de sécurité OK : {$preBackup['filename']}";

            $preBackupId = (int)$db->query("SELECT id FROM backups WHERE cabinet_id = $cabinetId ORDER BY id DESC LIMIT 1")->fetchColumn();

            // 3. Activer maintenance pour ce cabinet (idéalement seulement le sous-domaine, mais on active globalement)
            $maintenanceWasOn = PlatformSettings::getBool('maintenance_mode');
            if (!$maintenanceWasOn) {
                PlatformSettings::set('maintenance_mode', '1', 'bool', 'maintenance');
                PlatformSettings::set('maintenance_message', "Restauration en cours pour {$cabinetName}. Revenez dans quelques minutes.", 'string', 'maintenance');
                $log[] = "[" . date('H:i:s') . "] Mode maintenance activé";
            }

            try {
                // 4. Lire le SQL
                $log[] = "[" . date('H:i:s') . "] Décompression du fichier...";
                $sql = $this->readSqlFile($filePath);
                if ($sql === false) {
                    throw new Exception('Décompression échouée');
                }

                // 5. SUPPRIMER les données actuelles du cabinet (toutes les tables tenant)
                $log[] = "[" . date('H:i:s') . "] Suppression des données actuelles du cabinet...";
                $deletedRows = $this->deleteCabinetData($db, $cabinetId);
                $log[] = "[" . date('H:i:s') . "] {$deletedRows} lignes supprimées avant restauration";

                // 6. Exécuter le SQL (qui contient uniquement les données de ce cabinet)
                $log[] = "[" . date('H:i:s') . "] Restauration des données du backup...";
                $stats = $this->executeSql($db, $sql);
                $log[] = "[" . date('H:i:s') . "] {$stats['statements']} requêtes exécutées, {$stats['errors']} erreurs";

                // 7. Vérifications post-restauration
                $verifyStmt = $db->prepare("
                    SELECT
                        (SELECT COUNT(*) FROM users WHERE cabinet_id = ?) AS users,
                        (SELECT COUNT(*) FROM clients WHERE cabinet_id = ?) AS clients,
                        (SELECT COUNT(*) FROM dossiers WHERE cabinet_id = ?) AS dossiers,
                        (SELECT COUNT(*) FROM documents WHERE cabinet_id = ?) AS documents
                ");
                $verifyStmt->execute([$cabinetId, $cabinetId, $cabinetId, $cabinetId]);
                $verify = $verifyStmt->fetch();
                $log[] = "[" . date('H:i:s') . "] Post-vérification : {$verify['users']} users, {$verify['clients']} clients, {$verify['dossiers']} dossiers, {$verify['documents']} docs";

                $duration = round(microtime(true) - $startTime, 1);

                // 8. Audit log
                Audit::log('cabinet_restore', 'backups', $backupId, null, [
                    'cabinet_id' => $cabinetId,
                    'cabinet_name' => $cabinetName,
                    'pre_backup_id' => $preBackupId,
                    'duration' => $duration,
                    'statements' => $stats['statements'],
                    'errors' => $stats['errors'],
                    'deleted_rows' => $deletedRows,
                ]);

                return [
                    'success' => true,
                    'cabinet_id' => $cabinetId,
                    'cabinet_name' => $cabinetName,
                    'pre_backup_id' => $preBackupId,
                    'pre_backup_filename' => $preBackup['filename'],
                    'deleted_rows' => $deletedRows,
                    'statements' => $stats['statements'],
                    'errors_count' => $stats['errors'],
                    'duration' => $duration,
                    'verify' => $verify,
                    'log' => $log,
                ];

            } finally {
                // 9. Désactiver maintenance
                if (!$maintenanceWasOn) {
                    PlatformSettings::set('maintenance_mode', '0', 'bool', 'maintenance');
                    $log[] = "[" . date('H:i:s') . "] Mode maintenance désactivé";
                }
            }

        } catch (Throwable $e) {
            $log[] = "[" . date('H:i:s') . "] ERREUR : " . $e->getMessage();
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'log' => $log,
                'pre_backup_id' => $preBackupId ?? null,
            ];
        }
    }

    /**
     * Supprime toutes les lignes des tables tenant pour un cabinet donné.
     * Préparation à une restauration : la base sera "vide" pour ce cabinet
     * avant que les INSERT du backup ne s'exécutent.
     */
    private function deleteCabinetData(PDO $db, int $cabinetId): int
    {
        // Tables à nettoyer (mêmes que dans BackupEngine::TENANT_TABLES, ordre inversé pour FK)
        $tables = [
            // D'abord les enfants pour respecter les FK
            'tache_updates', 'taches', 'time_entries', 'timesheets',
            'invoice_items', 'invoices', 'quote_items', 'quotes', 'payments',
            'pieces_comptables', 'documents', 'document_versions',
            'expenses', 'task_expenses',
            'affectations', 'missions',
            'production_entries', 'production_sessions',
            'leaves', 'leave_requests', 'employee_profiles',
            'visitors', 'appointments', 'calls', 'phone_calls', 'mail_registry',
            'fiscal_events', 'workflows', 'signatures',
            'reminder_history', 'reminder_rules', 'reminders',
            'notifications', 'audit_logs', 'api_keys', 'api_logs', 'email_logs',
            'demande_pieces', 'document_periods', 'document_requests',
            'pieces', 'prospects',
            'clients', 'dossiers',
            'years', 'natures', 'task_types', 'agences',
            'settings',
            'backups',
            // En dernier les tables principales
            'users', // ⚠️ Gardé pour préserver les sessions actuelles si admin présent
        ];

        $totalDeleted = 0;
        $db->exec("SET FOREIGN_KEY_CHECKS=0");

        foreach ($tables as $table) {
            try {
                // Vérifier que la table existe et a une colonne cabinet_id
                $checkStmt = $db->prepare("
                    SELECT COUNT(*) FROM information_schema.COLUMNS
                    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = 'cabinet_id'
                ");
                $checkStmt->execute([$table]);
                if ((int)$checkStmt->fetchColumn() === 0) continue;

                $stmt = $db->prepare("DELETE FROM `{$table}` WHERE cabinet_id = ?");
                $stmt->execute([$cabinetId]);
                $totalDeleted += $stmt->rowCount();
            } catch (Throwable $e) {
                // Continuer même si une table échoue (peut être absente)
                error_log("[RestoreEngine] DELETE {$table} : " . $e->getMessage());
            }
        }

        $db->exec("SET FOREIGN_KEY_CHECKS=1");
        return $totalDeleted;
    }

    /**
     * Lit un fichier SQL ou .sql.gz et retourne le contenu décompressé.
     */
    private function readSqlFile(string $filePath): string|false
    {
        if (!file_exists($filePath)) return false;

        if (str_ends_with($filePath, '.gz')) {
            if (!function_exists('gzdecode')) return false;
            $raw = file_get_contents($filePath);
            if ($raw === false) return false;
            return gzdecode($raw);
        }
        return file_get_contents($filePath);
    }

    /**
     * Exécute un script SQL multi-instructions.
     * Retourne ['statements', 'errors', 'tables'].
     */
    private function executeSql(PDO $db, string $sql): array
    {
        $stats = ['statements' => 0, 'errors' => 0, 'tables' => 0];

        // Désactiver les FK pendant l'opération
        $db->exec("SET FOREIGN_KEY_CHECKS=0");
        $db->exec("SET SQL_MODE='NO_AUTO_VALUE_ON_ZERO'");

        // Découper le SQL en instructions individuelles
        // Approche : détecter les ; en fin de ligne (en ignorant ceux dans les chaînes)
        $statements = $this->splitSqlStatements($sql);

        foreach ($statements as $statement) {
            $statement = trim($statement);
            if (empty($statement)) continue;
            // Ignorer les commentaires SQL standalone
            if (str_starts_with($statement, '--')) continue;
            if (str_starts_with($statement, '/*')) continue;

            try {
                $db->exec($statement);
                $stats['statements']++;
                if (preg_match('/^CREATE\s+TABLE/i', $statement)) {
                    $stats['tables']++;
                }
            } catch (Throwable $e) {
                $stats['errors']++;
                error_log("[RestoreEngine] SQL error: " . $e->getMessage() . " | Statement: " . substr($statement, 0, 200));
            }
        }

        $db->exec("SET FOREIGN_KEY_CHECKS=1");
        return $stats;
    }

    /**
     * Découpe un script SQL en instructions individuelles.
     * Naïf mais efficace pour notre format de backup.
     */
    private function splitSqlStatements(string $sql): array
    {
        $statements = [];
        $current = '';
        $inString = false;
        $stringChar = null;

        $lines = explode("\n", $sql);
        foreach ($lines as $line) {
            // Ignorer commentaires
            if (preg_match('/^\s*--/', $line) || preg_match('/^\s*\/\*/', $line)) continue;

            $current .= $line . "\n";

            // Détecter fin d'instruction (; en fin de ligne hors string)
            $trimmed = rtrim($line);
            if (str_ends_with($trimmed, ';')) {
                // Vérifier qu'on n'est pas dans une chaîne (heuristique simple)
                if (!$this->isLineInsideString($current)) {
                    $statements[] = $current;
                    $current = '';
                }
            }
        }
        if (!empty(trim($current))) {
            $statements[] = $current;
        }
        return $statements;
    }

    /**
     * Heuristique pour détecter si une ligne se termine dans une chaîne ouverte.
     * Compte les apostrophes non échappées.
     */
    private function isLineInsideString(string $sql): bool
    {
        // Compter les apostrophes non échappées
        $count = 0;
        $len = strlen($sql);
        for ($i = 0; $i < $len; $i++) {
            if ($sql[$i] === "'" && ($i === 0 || $sql[$i - 1] !== '\\')) {
                $count++;
            }
        }
        return ($count % 2) !== 0;
    }

    /**
     * Vérifications post-restauration : compte les tables principales.
     */
    private function verifyAfterRestore(PDO $db): array
    {
        $verify = ['cabinets' => 0, 'users' => 0, 'clients' => 0, 'dossiers' => 0];
        try {
            $verify['cabinets'] = (int)$db->query("SELECT COUNT(*) FROM cabinets")->fetchColumn();
            $verify['users']    = (int)$db->query("SELECT COUNT(*) FROM users")->fetchColumn();
            $verify['clients']  = (int)$db->query("SELECT COUNT(*) FROM clients")->fetchColumn();
            $verify['dossiers'] = (int)$db->query("SELECT COUNT(*) FROM dossiers")->fetchColumn();
        } catch (Throwable $e) {
            // Silent
        }
        return $verify;
    }

    /**
     * Résout le chemin absolu d'un backup à partir du file_path en BDD.
     */
    private function resolveBackupPath(string $relativePath): string
    {
        $base = defined('STORAGE_PATH') ? STORAGE_PATH . '/backups' : dirname(APP_PATH) . '/storage/backups';
        return $base . '/' . ltrim($relativePath, '/');
    }

    // ========================================================================
    // RESTAURATION D'UN BACKUP COMPLET (BDD + FICHIERS) — type 'files'
    // ========================================================================

    /**
     * Restauration depuis un backup complet (.tar.gz contenant database.sql + uploads/).
     *
     * @param int $backupId  Backup de type 'files'
     * @param int $userId    Super-admin
     * @param bool $isGlobal true = restauration plateforme entière, false = cabinet
     */
    public function restoreFullBackup(int $backupId, int $userId, bool $isGlobal): array
    {
        $startTime = microtime(true);
        $log = [];
        $log[] = "[" . date('H:i:s') . "] Début restauration complète (BDD + fichiers)";

        try {
            $db = Database::getInstance();

            $stmt = $db->prepare("SELECT * FROM backups WHERE id = ? AND type = 'files'");
            $stmt->execute([$backupId]);
            $backup = $stmt->fetch();
            if (!$backup) {
                return ['success' => false, 'error' => 'Backup complet introuvable', 'log' => $log];
            }

            $tarGzPath = $this->resolveBackupPath($backup['file_path']);
            if (!file_exists($tarGzPath)) {
                return ['success' => false, 'error' => 'Archive introuvable : ' . $backup['file_path'], 'log' => $log];
            }
            $log[] = "[" . date('H:i:s') . "] Archive : {$backup['filename']}";

            // 1. Backup de sécurité avant
            $log[] = "[" . date('H:i:s') . "] Création backup de sécurité (BDD + fichiers)...";
            $preBackup = $isGlobal
                ? (new FilesBackupEngine())->runFullPlatform($userId, '🔐 Pré-restauration complète ' . date('d/m/Y H:i'))
                : (new FilesBackupEngine())->runForCabinet((int)$backup['cabinet_id'], $userId, '🔐 Pré-restauration cabinet ' . date('d/m/Y H:i'));

            if (empty($preBackup['success'])) {
                return ['success' => false, 'error' => 'Backup de sécurité échoué : ' . ($preBackup['error'] ?? 'inconnu'), 'log' => $log];
            }
            $log[] = "[" . date('H:i:s') . "] Backup de sécurité OK : {$preBackup['filename']}";

            $preBackupId = (int)$db->query("SELECT id FROM backups WHERE type='files' ORDER BY id DESC LIMIT 1")->fetchColumn();

            // 2. Maintenance
            $maintenanceWasOn = PlatformSettings::getBool('maintenance_mode');
            if (!$maintenanceWasOn) {
                PlatformSettings::set('maintenance_mode', '1', 'bool', 'maintenance');
                PlatformSettings::set('maintenance_message', 'Restauration complète en cours.', 'string', 'maintenance');
                $log[] = "[" . date('H:i:s') . "] Mode maintenance activé";
            }

            try {
                // 3. Décompresser le .tar.gz dans un dossier temporaire
                $extractDir = $this->resolveBackupPath('_full/temp_restore_' . time());
                if (!@mkdir($extractDir, 0755, true)) {
                    throw new Exception('Impossible de créer dossier temporaire : ' . $extractDir);
                }
                $log[] = "[" . date('H:i:s') . "] Décompression dans : $extractDir";

                try {
                    // PharData : décompresse .gz puis extrait .tar
                    $tarPath = $extractDir . '/archive.tar';
                    copy($tarGzPath, $tarPath . '.gz');
                    $phar = new PharData($tarPath . '.gz');
                    $phar->decompress(); // crée .tar
                    @unlink($tarPath . '.gz');

                    $tar = new PharData($tarPath);
                    $tar->extractTo($extractDir, null, true);
                    @unlink($tarPath);

                    $log[] = "[" . date('H:i:s') . "] Archive extraite";
                } catch (Throwable $e) {
                    throw new Exception('Erreur extraction : ' . $e->getMessage());
                }

                // 4. Restaurer la BDD
                $sqlFile = $extractDir . '/database.sql';
                $sqlGzFile = $extractDir . '/database.sql.gz';
                $sql = null;
                if (file_exists($sqlFile)) {
                    $sql = file_get_contents($sqlFile);
                } elseif (file_exists($sqlGzFile)) {
                    $sql = gzdecode(file_get_contents($sqlGzFile));
                }
                if (empty($sql)) {
                    throw new Exception('Fichier SQL absent ou illisible dans l\'archive');
                }

                if (!$isGlobal) {
                    // Restauration cabinet : supprimer ses données d'abord
                    $cabinetId = (int)$backup['cabinet_id'];
                    $deleted = $this->deleteCabinetData($db, $cabinetId);
                    $log[] = "[" . date('H:i:s') . "] {$deleted} lignes supprimées du cabinet $cabinetId";
                }

                $log[] = "[" . date('H:i:s') . "] Exécution SQL...";
                $stats = $this->executeSql($db, $sql);
                $log[] = "[" . date('H:i:s') . "] {$stats['statements']} requêtes exécutées, {$stats['errors']} erreurs";

                // 5. Restaurer les fichiers (uploads)
                $extractedUploads = $extractDir . '/uploads';
                $uploadsRoot = defined('UPLOAD_PATH') ? UPLOAD_PATH : (defined('PUBLIC_PATH') ? PUBLIC_PATH . '/uploads' : null);
                $filesRestored = 0;

                if (is_dir($extractedUploads) && $uploadsRoot) {
                    if ($isGlobal) {
                        // Restauration globale : remplacer tout le dossier uploads/
                        $log[] = "[" . date('H:i:s') . "] Restauration de tous les uploads...";
                        $filesRestored = $this->copyDirectory($extractedUploads, $uploadsRoot);
                    } else {
                        // Cabinet : copier uniquement son sous-dossier
                        $cabinetSlug = $this->getCabinetSlug($db, (int)$backup['cabinet_id']);
                        $sourceDir = $extractedUploads . '/' . $cabinetSlug;
                        $targetDir = $uploadsRoot . '/' . $cabinetSlug;

                        if (is_dir($sourceDir)) {
                            // Supprimer l'ancien dossier du cabinet
                            $this->deleteDirectory($targetDir);
                            $filesRestored = $this->copyDirectory($sourceDir, $targetDir);
                            $log[] = "[" . date('H:i:s') . "] {$filesRestored} fichiers du cabinet '{$cabinetSlug}' restaurés";
                        }
                    }
                }

                // 6. Nettoyage du dossier temporaire
                $this->deleteDirectory($extractDir);
                $log[] = "[" . date('H:i:s') . "] Dossier temporaire nettoyé";

                $duration = round(microtime(true) - $startTime, 1);

                Audit::log($isGlobal ? 'platform_full_restore' : 'cabinet_full_restore', 'backups', $backupId, null, [
                    'pre_backup_id' => $preBackupId,
                    'duration' => $duration,
                    'files_restored' => $filesRestored,
                    'sql_statements' => $stats['statements'],
                ]);

                return [
                    'success' => true,
                    'pre_backup_id' => $preBackupId,
                    'pre_backup_filename' => $preBackup['filename'],
                    'sql_statements' => $stats['statements'],
                    'sql_errors' => $stats['errors'],
                    'files_restored' => $filesRestored,
                    'duration' => $duration,
                    'log' => $log,
                ];

            } finally {
                if (!$maintenanceWasOn) {
                    PlatformSettings::set('maintenance_mode', '0', 'bool', 'maintenance');
                    $log[] = "[" . date('H:i:s') . "] Mode maintenance désactivé";
                }
                // Nettoyer si reste du temporaire
                if (isset($extractDir) && is_dir($extractDir)) {
                    $this->deleteDirectory($extractDir);
                }
            }

        } catch (Throwable $e) {
            $log[] = "[" . date('H:i:s') . "] ERREUR : " . $e->getMessage();
            return ['success' => false, 'error' => $e->getMessage(), 'log' => $log, 'pre_backup_id' => $preBackupId ?? null];
        }
    }

    private function getCabinetSlug(PDO $db, int $cabinetId): string
    {
        $slug = $db->prepare("SELECT slug FROM cabinets WHERE id = ?");
        $slug->execute([$cabinetId]);
        $value = (string)$slug->fetchColumn();
        return preg_replace('/[^a-z0-9\-]/', '', strtolower($value));
    }

    /**
     * Copie récursive d'un dossier vers un autre.
     */
    private function copyDirectory(string $source, string $target): int
    {
        if (!is_dir($source)) return 0;
        if (!is_dir($target)) @mkdir($target, 0755, true);

        $count = 0;
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($source, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $item) {
            $relPath = substr($item->getPathname(), strlen($source) + 1);
            $destPath = $target . DIRECTORY_SEPARATOR . $relPath;
            if ($item->isDir()) {
                if (!is_dir($destPath)) @mkdir($destPath, 0755, true);
            } else {
                if (@copy($item->getPathname(), $destPath)) {
                    $count++;
                }
            }
        }
        return $count;
    }

    /**
     * Suppression récursive d'un dossier.
     */
    private function deleteDirectory(string $dir): void
    {
        if (!is_dir($dir)) return;
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($iterator as $item) {
            if ($item->isDir()) @rmdir($item->getPathname());
            else @unlink($item->getPathname());
        }
        @rmdir($dir);
    }
}
