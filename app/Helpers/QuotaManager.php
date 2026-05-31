<?php
/**
 * QuotaManager — Calcul de l'usage des cabinets vs leur plan d'abonnement.
 *
 * Usage :
 *   $usage = QuotaManager::forCabinet($cabinetId);
 *   $all   = QuotaManager::forAllCabinets();
 */
class QuotaManager
{
    /**
     * Retourne l'usage détaillé pour un cabinet.
     */
    public static function forCabinet(int $cabinetId): array
    {
        $db = Database::getInstance();

        // Charger cabinet + plan actif
        $stmt = $db->prepare("
            SELECT c.id, c.name, c.slug, c.status,
                   s.plan_id, s.status AS sub_status, s.starts_at, s.ends_at,
                   p.name AS plan_name, p.slug AS plan_slug,
                   p.max_users, p.max_storage_mb
            FROM cabinets c
            LEFT JOIN subscriptions s ON s.cabinet_id = c.id AND s.status = 'active'
            LEFT JOIN subscription_plans p ON p.id = s.plan_id
            WHERE c.id = ?
            ORDER BY s.starts_at DESC
            LIMIT 1
        ");
        $stmt->execute([$cabinetId]);
        $cab = $stmt->fetch();

        if (!$cab) return self::emptyUsage();

        // Si pas d'abonnement actif, utiliser plan Essai ou unlimited
        $maxUsers = (int)($cab['max_users'] ?? 0);
        $maxStorageMb = (int)($cab['max_storage_mb'] ?? 0);

        // Compter users
        $nbUsers = (int)$db->query("SELECT COUNT(*) FROM users WHERE cabinet_id = $cabinetId AND deleted_at IS NULL AND status = 'active'")->fetchColumn();

        // Compter clients
        $nbClients = (int)$db->query("SELECT COUNT(*) FROM clients WHERE cabinet_id = $cabinetId AND deleted_at IS NULL AND status = 'active'")->fetchColumn();

        // Compter dossiers
        $nbDossiers = (int)$db->query("SELECT COUNT(*) FROM dossiers WHERE cabinet_id = $cabinetId AND deleted_at IS NULL")->fetchColumn();

        // Compter documents & calcul stockage
        $storageStmt = $db->query("SELECT COUNT(*) AS nb, COALESCE(SUM(file_size), 0) AS total_size FROM documents WHERE cabinet_id = $cabinetId AND deleted_at IS NULL");
        $storageRow = $storageStmt->fetch();
        $nbDocuments = (int)$storageRow['nb'];
        $storageBytes = (int)$storageRow['total_size'];
        $storageMb = round($storageBytes / (1024 * 1024), 2);

        // Périodes actives (indicateur d'activité)
        $nbPeriods = (int)$db->query("SELECT COUNT(*) FROM document_periods WHERE cabinet_id = $cabinetId AND status IN ('open','collecting','complete')")->fetchColumn();

        // Calcul pourcentages (null si pas de limite)
        $usersPercent = $maxUsers > 0 ? round(($nbUsers / $maxUsers) * 100) : null;
        $storagePercent = $maxStorageMb > 0 ? round(($storageMb / $maxStorageMb) * 100) : null;

        // Status global (ok / warn / critical / exceeded)
        $warnThreshold = PlatformSettings::getInt('quota_warning_threshold', 80);
        $critThreshold = PlatformSettings::getInt('quota_critical_threshold', 100);

        $overallStatus = 'ok';
        $percents = array_filter([$usersPercent, $storagePercent], fn($p) => $p !== null);
        $maxPercent = !empty($percents) ? max($percents) : 0;

        if ($maxPercent >= $critThreshold) $overallStatus = 'exceeded';
        elseif ($maxPercent >= $warnThreshold) $overallStatus = 'warning';

        return [
            'cabinet_id'    => $cabinetId,
            'cabinet_name'  => $cab['name'],
            'cabinet_slug'  => $cab['slug'],
            'cabinet_status'=> $cab['status'],
            'plan_name'     => $cab['plan_name'] ?? 'Aucun plan',
            'plan_slug'     => $cab['plan_slug'] ?? null,
            'sub_status'    => $cab['sub_status'] ?? 'none',
            'sub_ends_at'   => $cab['ends_at'] ?? null,

            'users'  => ['current' => $nbUsers,     'max' => $maxUsers,     'percent' => $usersPercent],
            'storage'=> ['current_mb' => $storageMb, 'max_mb' => $maxStorageMb, 'percent' => $storagePercent, 'bytes' => $storageBytes],
            'clients'  => ['current' => $nbClients],
            'dossiers' => ['current' => $nbDossiers],
            'documents'=> ['current' => $nbDocuments],
            'periods'  => ['current' => $nbPeriods],

            'overall_status' => $overallStatus,
            'max_percent'    => $maxPercent,
        ];
    }

    /**
     * Usage pour TOUS les cabinets.
     *
     * @param int|null $limit  Nombre max de cabinets à charger (null = tous)
     * @param int $offset      Décalage pour pagination
     * @param string $search   Filtre par nom (LIKE)
     */
    public static function forAllCabinets(?int $limit = null, int $offset = 0, string $search = ''): array
    {
        $db = Database::getInstance();

        $sql = "SELECT id FROM cabinets WHERE deleted_at IS NULL";
        $params = [];

        if ($search !== '') {
            $sql .= " AND name LIKE ?";
            $params[] = '%' . $search . '%';
        }

        $sql .= " ORDER BY name ASC";

        if ($limit !== null && $limit > 0) {
            $sql .= " LIMIT " . (int)$limit . " OFFSET " . (int)$offset;
        }

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $cabinetIds = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));

        $results = [];
        foreach ($cabinetIds as $cid) {
            $results[] = self::forCabinet($cid);
        }
        return $results;
    }

    /**
     * Compte le nombre total de cabinets (pour pagination).
     */
    public static function countAllCabinets(string $search = ''): int
    {
        $db = Database::getInstance();
        $sql = "SELECT COUNT(*) FROM cabinets WHERE deleted_at IS NULL";
        $params = [];
        if ($search !== '') {
            $sql .= " AND name LIKE ?";
            $params[] = '%' . $search . '%';
        }
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    /**
     * Totaux agrégés plateforme.
     */
    public static function platformTotals(): array
    {
        $all = self::forAllCabinets();
        $totalUsers = 0;
        $totalClients = 0;
        $totalStorage = 0;
        $totalDossiers = 0;
        $totalDocuments = 0;
        $warningCount = 0;
        $exceededCount = 0;

        foreach ($all as $u) {
            $totalUsers    += $u['users']['current'];
            $totalClients  += $u['clients']['current'];
            $totalStorage  += $u['storage']['current_mb'];
            $totalDossiers += $u['dossiers']['current'];
            $totalDocuments+= $u['documents']['current'];
            if ($u['overall_status'] === 'warning') $warningCount++;
            if ($u['overall_status'] === 'exceeded') $exceededCount++;
        }

        return [
            'nb_cabinets'    => count($all),
            'total_users'    => $totalUsers,
            'total_clients'  => $totalClients,
            'total_storage_mb' => round($totalStorage, 2),
            'total_dossiers' => $totalDossiers,
            'total_documents'=> $totalDocuments,
            'warning_count'  => $warningCount,
            'exceeded_count' => $exceededCount,
        ];
    }

    private static function emptyUsage(): array
    {
        return [
            'cabinet_id' => 0,
            'cabinet_name' => 'Inconnu',
            'plan_name' => 'Aucun',
            'users'  => ['current' => 0, 'max' => 0, 'percent' => null],
            'storage'=> ['current_mb' => 0, 'max_mb' => 0, 'percent' => null, 'bytes' => 0],
            'clients'  => ['current' => 0],
            'dossiers' => ['current' => 0],
            'documents'=> ['current' => 0],
            'periods'  => ['current' => 0],
            'overall_status' => 'ok',
            'max_percent' => 0,
        ];
    }
}
