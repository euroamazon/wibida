<?php
/**
 * CabExpert — Service d'agrégation d'activité par cabinet (Lot 5/6).
 *
 * Lit dans audit_logs, error_logs, email_logs, users et fournit une vue
 * unifiée pour l'onglet Activité + l'onglet Santé.
 */

class CabinetActivity
{
    /**
     * Derniers utilisateurs connectés (ordre antichronologique).
     */
    public static function recentLogins(int $cabinetId, int $limit = 20): array
    {
        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("
                SELECT id, email, first_name, last_name, last_login_at
                FROM users
                WHERE cabinet_id = ? AND deleted_at IS NULL AND last_login_at IS NOT NULL
                ORDER BY last_login_at DESC
                LIMIT ?
            ");
            $stmt->bindValue(1, $cabinetId, PDO::PARAM_INT);
            $stmt->bindValue(2, $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll() ?: [];
        } catch (\Throwable $e) { return []; }
    }

    /**
     * Activité récente : dernières actions audit_logs du cabinet.
     */
    public static function recentActions(int $cabinetId, int $limit = 50): array
    {
        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("
                SELECT al.*, u.email AS user_email,
                       CONCAT(COALESCE(u.first_name,''),' ',COALESCE(u.last_name,'')) AS user_name
                FROM audit_logs al
                LEFT JOIN users u ON u.id = al.user_id
                WHERE al.cabinet_id = ?
                ORDER BY al.created_at DESC
                LIMIT ?
            ");
            $stmt->bindValue(1, $cabinetId, PDO::PARAM_INT);
            $stmt->bindValue(2, $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll() ?: [];
        } catch (\Throwable $e) { return []; }
    }

    /**
     * Erreurs PHP récentes du cabinet.
     */
    public static function recentErrors(int $cabinetId, int $limit = 20): array
    {
        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("
                SELECT id, level, error_type, message, file, line, url, created_at
                FROM error_logs
                WHERE cabinet_id = ?
                ORDER BY created_at DESC
                LIMIT ?
            ");
            $stmt->bindValue(1, $cabinetId, PDO::PARAM_INT);
            $stmt->bindValue(2, $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll() ?: [];
        } catch (\Throwable $e) { return []; }
    }

    /**
     * Statistiques erreurs sur les 7 derniers jours.
     */
    public static function errorStats7d(int $cabinetId): array
    {
        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("
                SELECT
                    COUNT(*) AS total,
                    SUM(CASE WHEN level = 'fatal' THEN 1 ELSE 0 END) AS fatal,
                    SUM(CASE WHEN level = 'error' THEN 1 ELSE 0 END) AS errors,
                    SUM(CASE WHEN level = 'warning' THEN 1 ELSE 0 END) AS warnings,
                    SUM(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR) THEN 1 ELSE 0 END) AS last_24h
                FROM error_logs
                WHERE cabinet_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
            ");
            $stmt->execute([$cabinetId]);
            $row = $stmt->fetch();
            return $row ?: ['total' => 0, 'fatal' => 0, 'errors' => 0, 'warnings' => 0, 'last_24h' => 0];
        } catch (\Throwable $e) {
            return ['total' => 0, 'fatal' => 0, 'errors' => 0, 'warnings' => 0, 'last_24h' => 0];
        }
    }

    /**
     * Statistiques emails du cabinet (tous statuts) sur 30 jours.
     */
    public static function emailStats30d(int $cabinetId): array
    {
        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("
                SELECT
                    COUNT(*) AS total,
                    SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) AS sent,
                    SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) AS failed,
                    SUM(CASE WHEN status = 'queued' THEN 1 ELSE 0 END) AS queued
                FROM email_logs
                WHERE cabinet_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            ");
            $stmt->execute([$cabinetId]);
            $row = $stmt->fetch();
            return $row ?: ['total' => 0, 'sent' => 0, 'failed' => 0, 'queued' => 0];
        } catch (\Throwable $e) {
            return ['total' => 0, 'sent' => 0, 'failed' => 0, 'queued' => 0];
        }
    }

    /**
     * Stats globales du cabinet pour l'onglet Santé.
     */
    public static function healthSummary(int $cabinetId): array
    {
        $db = Database::getInstance();
        $summary = [
            'users_active'      => 0,
            'users_total'       => 0,
            'clients_active'    => 0,
            'documents_count'   => 0,
            'invoices_total'    => 0,
            'invoices_unpaid'   => 0,
            'storage_mb'        => 0,
            'last_login_at'     => null,
            'last_audit_at'     => null,
            'first_user_at'     => null,
        ];

        try {
            $stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE cabinet_id = ? AND status = 'active' AND deleted_at IS NULL");
            $stmt->execute([$cabinetId]);
            $summary['users_active'] = (int)$stmt->fetchColumn();

            $stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE cabinet_id = ? AND deleted_at IS NULL");
            $stmt->execute([$cabinetId]);
            $summary['users_total'] = (int)$stmt->fetchColumn();
        } catch (\Throwable $e) {}

        try {
            $stmt = $db->prepare("SELECT COUNT(*) FROM clients WHERE cabinet_id = ? AND deleted_at IS NULL");
            $stmt->execute([$cabinetId]);
            $summary['clients_active'] = (int)$stmt->fetchColumn();
        } catch (\Throwable $e) {}

        try {
            $stmt = $db->prepare("SELECT COUNT(*), COALESCE(SUM(file_size),0)/1048576 FROM documents WHERE cabinet_id = ? AND deleted_at IS NULL");
            $stmt->execute([$cabinetId]);
            $row = $stmt->fetch(PDO::FETCH_NUM);
            $summary['documents_count'] = (int)($row[0] ?? 0);
            $summary['storage_mb']      = (int)round((float)($row[1] ?? 0));
        } catch (\Throwable $e) {}

        try {
            $stmt = $db->prepare("
                SELECT
                  COUNT(*) AS total,
                  SUM(CASE WHEN status IN ('sent','overdue','draft') THEN 1 ELSE 0 END) AS unpaid
                FROM invoices
                WHERE cabinet_id = ? AND type = 'facture' AND deleted_at IS NULL
            ");
            $stmt->execute([$cabinetId]);
            $row = $stmt->fetch();
            $summary['invoices_total']  = (int)($row['total'] ?? 0);
            $summary['invoices_unpaid'] = (int)($row['unpaid'] ?? 0);
        } catch (\Throwable $e) {}

        try {
            $stmt = $db->prepare("SELECT MAX(last_login_at) FROM users WHERE cabinet_id = ? AND deleted_at IS NULL");
            $stmt->execute([$cabinetId]);
            $summary['last_login_at'] = $stmt->fetchColumn() ?: null;
        } catch (\Throwable $e) {}

        try {
            $stmt = $db->prepare("SELECT MAX(created_at) FROM audit_logs WHERE cabinet_id = ?");
            $stmt->execute([$cabinetId]);
            $summary['last_audit_at'] = $stmt->fetchColumn() ?: null;
        } catch (\Throwable $e) {}

        try {
            $stmt = $db->prepare("SELECT MIN(created_at) FROM users WHERE cabinet_id = ? AND deleted_at IS NULL");
            $stmt->execute([$cabinetId]);
            $summary['first_user_at'] = $stmt->fetchColumn() ?: null;
        } catch (\Throwable $e) {}

        return $summary;
    }

    /**
     * Score de santé sur 100 — combine plusieurs signaux.
     */
    public static function healthScore(int $cabinetId): array
    {
        $checks = [];
        $score = 100;

        // Activité récente (login dans les 30j)
        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("SELECT MAX(last_login_at) FROM users WHERE cabinet_id = ?");
            $stmt->execute([$cabinetId]);
            $lastLogin = $stmt->fetchColumn();
            if (!$lastLogin) {
                $checks[] = ['label' => 'Aucun login enregistré', 'status' => 'warning', 'penalty' => 15];
                $score -= 15;
            } elseif (strtotime($lastLogin) < strtotime('-30 days')) {
                $checks[] = ['label' => 'Aucun login depuis 30 jours', 'status' => 'warning', 'penalty' => 10];
                $score -= 10;
            } else {
                $checks[] = ['label' => 'Activité utilisateurs récente', 'status' => 'ok', 'penalty' => 0];
            }
        } catch (\Throwable $e) {}

        // Erreurs PHP des 7 derniers jours
        $errs = self::errorStats7d($cabinetId);
        if ((int)$errs['fatal'] > 0) {
            $checks[] = ['label' => "{$errs['fatal']} erreur(s) fatale(s) sur 7j", 'status' => 'critical', 'penalty' => 25];
            $score -= 25;
        } elseif ((int)$errs['errors'] > 10) {
            $checks[] = ['label' => "{$errs['errors']} erreurs PHP sur 7j", 'status' => 'warning', 'penalty' => 10];
            $score -= 10;
        } elseif ((int)$errs['errors'] > 0) {
            $checks[] = ['label' => "{$errs['errors']} erreur(s) PHP sur 7j (acceptable)", 'status' => 'info', 'penalty' => 0];
        } else {
            $checks[] = ['label' => 'Aucune erreur PHP sur 7j', 'status' => 'ok', 'penalty' => 0];
        }

        // Emails échoués sur 30j
        $emails = self::emailStats30d($cabinetId);
        if ((int)$emails['failed'] > 5) {
            $checks[] = ['label' => "{$emails['failed']} emails échoués sur 30j", 'status' => 'warning', 'penalty' => 8];
            $score -= 8;
        } elseif ((int)$emails['failed'] > 0) {
            $checks[] = ['label' => "{$emails['failed']} email(s) échoué(s) sur 30j", 'status' => 'info', 'penalty' => 0];
        }

        // Quotas dépassés
        try {
            $usage  = CabinetOverrideService::currentUsage($cabinetId);
            $quotas = CabinetOverrideService::effectiveQuotas($cabinetId);
            $over = 0;
            $warn = 0;
            $map  = ['max_users'=>'users','max_storage_mb'=>'storage_mb','max_clients'=>'clients'];
            foreach ($map as $qk => $uk) {
                $q = (int)($quotas[$qk] ?? 0);
                $u = (int)($usage[$uk] ?? 0);
                if ($q <= 0) continue;
                $pct = $u * 100 / $q;
                if ($pct >= 100) $over++;
                elseif ($pct >= 80) $warn++;
            }
            if ($over > 0) {
                $checks[] = ['label' => "$over quota(s) dépassé(s)", 'status' => 'critical', 'penalty' => 15];
                $score -= 15;
            } elseif ($warn > 0) {
                $checks[] = ['label' => "$warn quota(s) > 80%", 'status' => 'warning', 'penalty' => 5];
                $score -= 5;
            } else {
                $checks[] = ['label' => 'Tous les quotas dans les limites', 'status' => 'ok', 'penalty' => 0];
            }
        } catch (\Throwable $e) {}

        $score = max(0, $score);
        $level = $score >= 85 ? 'excellent' : ($score >= 65 ? 'good' : ($score >= 40 ? 'warning' : 'critical'));

        return [
            'score'  => $score,
            'level'  => $level,
            'checks' => $checks,
        ];
    }

    /**
     * Map d'icônes pour les types d'audit.
     */
    public static function auditIcon(string $action): string
    {
        $map = [
            'login'                  => '🔓',
            'logout'                 => '🔒',
            'invoice_created'        => '💰',
            'invoice_sent'           => '📧',
            'invoice_paid'           => '✅',
            'client_created'         => '🏢',
            'client_updated'         => '✏️',
            'client_deleted'         => '🗑️',
            'user_created'           => '👤',
            'user_updated'           => '✏️',
            'user_deleted'           => '🗑️',
            'cabinet_profile_updated'=> '🏢',
            'email_template_updated' => '📧',
            'quota_override_set'     => '📊',
            'quotas_override_reset'  => '↺',
        ];
        if (isset($map[$action])) return $map[$action];
        if (str_contains($action, 'created'))   return '➕';
        if (str_contains($action, 'updated'))   return '✏️';
        if (str_contains($action, 'deleted'))   return '🗑️';
        if (str_contains($action, 'login'))     return '🔓';
        return '📌';
    }
}
