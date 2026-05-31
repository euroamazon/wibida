<?php
/**
 * CabExpert — Helper Workflow Obligations Fiscales (Lot 1).
 *
 * Centralise la logique métier autour des obligations fiscales marocaines :
 *  - Catalogue d'obligations (TVA, IS, IR, CNSS, AMO, taxes locales...)
 *  - Affectation par client (régime fiscal)
 *  - Génération automatique des échéances (Lot 2)
 *  - Calcul des dates butoirs avec décalage jours fériés
 *  - Statistiques et alertes
 */

class TaxObligationService
{
    public const CATEGORIES = [
        'TVA'      => ['icon' => '🧾', 'color' => '#16a34a', 'label' => 'TVA'],
        'IS'       => ['icon' => '🏢', 'color' => '#1e3a8a', 'label' => 'Impôt sur les Sociétés'],
        'IR'       => ['icon' => '👥', 'color' => '#a855f7', 'label' => 'Impôt sur le Revenu'],
        'CNSS'     => ['icon' => '🏥', 'color' => '#0ea5e9', 'label' => 'CNSS'],
        'AMO'      => ['icon' => '⚕️', 'color' => '#06b6d4', 'label' => 'AMO / CIMR / Mutuelles'],
        'TAXE_PRO' => ['icon' => '🏛️', 'color' => '#d97706', 'label' => 'Taxes locales'],
        'DRPP'     => ['icon' => '📊', 'color' => '#64748b', 'label' => 'Déclarations diverses'],
    ];

    public const STATUSES = [
        'pending'        => ['label' => 'À faire',     'color' => '#64748b', 'bg' => '#f1f5f9', 'icon' => '⏳'],
        'in_progress'    => ['label' => 'En cours',    'color' => '#1e3a8a', 'bg' => '#dbeafe', 'icon' => '🔄'],
        'done'           => ['label' => 'Fait',        'color' => '#065f46', 'bg' => '#d1fae5', 'icon' => '✅'],
        'late'           => ['label' => 'En retard',   'color' => '#991b1b', 'bg' => '#fee2e2', 'icon' => '🚨'],
        'postponed'      => ['label' => 'Reporté',     'color' => '#92400e', 'bg' => '#fef3c7', 'icon' => '⏰'],
        'not_concerned'  => ['label' => 'Non concerné','color' => '#94a3b8', 'bg' => '#f8fafc', 'icon' => '⊘'],
    ];

    public const FREQUENCIES = [
        'monthly'     => 'Mensuelle',
        'quarterly'   => 'Trimestrielle',
        'semestrial'  => 'Semestrielle',
        'annual'      => 'Annuelle',
        'oneoff'      => 'Ponctuelle',
    ];

    // =========================================================================
    //  CATALOGUE
    // =========================================================================

    /**
     * Retourne toutes les obligations du catalogue.
     */
    public static function catalog(bool $activeOnly = true): array
    {
        $db = Database::getInstance();
        $sql = "SELECT * FROM tax_obligations_catalog";
        if ($activeOnly) $sql .= " WHERE is_active = 1";
        $sql .= " ORDER BY category, display_order, code";
        try {
            return $db->query($sql)->fetchAll() ?: [];
        } catch (\Throwable $e) { return []; }
    }

    /**
     * Catalogue groupé par catégorie.
     */
    public static function catalogByCategory(bool $activeOnly = true): array
    {
        $grouped = [];
        foreach (self::catalog($activeOnly) as $o) {
            $grouped[$o['category']][] = $o;
        }
        return $grouped;
    }

    /**
     * Une obligation par ID.
     */
    public static function find(int $id): ?array
    {
        $db = Database::getInstance();
        try {
            $stmt = $db->prepare("SELECT * FROM tax_obligations_catalog WHERE id = ?");
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            return $row ?: null;
        } catch (\Throwable $e) { return null; }
    }

    /**
     * Une obligation par code.
     */
    public static function findByCode(string $code): ?array
    {
        $db = Database::getInstance();
        try {
            $stmt = $db->prepare("SELECT * FROM tax_obligations_catalog WHERE code = ?");
            $stmt->execute([$code]);
            $row = $stmt->fetch();
            return $row ?: null;
        } catch (\Throwable $e) { return null; }
    }

    // =========================================================================
    //  AFFECTATION PAR CLIENT
    // =========================================================================

    /**
     * Liste des obligations affectées à un client.
     */
    public static function clientObligations(int $clientId, bool $activeOnly = true): array
    {
        $db = Database::getInstance();
        try {
            $sql = "SELECT cto.*,
                           c.code AS obligation_code, c.name AS obligation_name,
                           c.category, c.frequency, c.icon, c.color,
                           c.due_day, c.due_offset_months, c.default_lead_days,
                           u.first_name, u.last_name
                    FROM client_tax_obligations cto
                    INNER JOIN tax_obligations_catalog c ON c.id = cto.obligation_id
                    LEFT JOIN users u ON u.id = cto.assigned_to
                    WHERE cto.client_id = ?";
            if ($activeOnly) $sql .= " AND cto.is_active = 1";
            $sql .= " ORDER BY c.category, c.display_order";

            $stmt = $db->prepare($sql);
            $stmt->execute([$clientId]);
            return $stmt->fetchAll() ?: [];
        } catch (\Throwable $e) { return []; }
    }

    /**
     * Affecte une obligation à un client.
     */
    public static function assign(int $cabinetId, int $clientId, int $obligationId, array $opts = []): ?int
    {
        $db = Database::getInstance();
        try {
            $stmt = $db->prepare("
                INSERT INTO client_tax_obligations
                    (cabinet_id, client_id, obligation_id, is_active, start_date, end_date, assigned_to, lead_days, notes, created_by)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    is_active = VALUES(is_active),
                    start_date = VALUES(start_date),
                    end_date = VALUES(end_date),
                    assigned_to = VALUES(assigned_to),
                    lead_days = VALUES(lead_days),
                    notes = VALUES(notes),
                    updated_at = NOW()
            ");
            $stmt->execute([
                $cabinetId,
                $clientId,
                $obligationId,
                (int)($opts['is_active'] ?? 1),
                $opts['start_date'] ?? null,
                $opts['end_date'] ?? null,
                !empty($opts['assigned_to']) ? (int)$opts['assigned_to'] : null,
                !empty($opts['lead_days']) ? (int)$opts['lead_days'] : null,
                $opts['notes'] ?? null,
                $opts['created_by'] ?? null,
            ]);
            return (int)$db->lastInsertId() ?: null;
        } catch (\Throwable $e) {
            error_log('TaxObligation assign error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Retire une obligation d'un client (désactivation soft).
     */
    public static function unassign(int $cabinetId, int $clientId, int $obligationId): bool
    {
        $db = Database::getInstance();
        try {
            $stmt = $db->prepare("
                UPDATE client_tax_obligations
                   SET is_active = 0, end_date = CURDATE(), updated_at = NOW()
                 WHERE cabinet_id = ? AND client_id = ? AND obligation_id = ?
            ");
            $stmt->execute([$cabinetId, $clientId, $obligationId]);
            return true;
        } catch (\Throwable $e) { return false; }
    }

    // =========================================================================
    //  CALCULS DE DATE BUTOIR
    // =========================================================================

    /**
     * Calcule la date d'échéance pour une obligation et une période données.
     *
     * @param array $obligation Ligne du catalogue
     * @param int   $year       Année de référence
     * @param int|null $month   Mois de référence (1-12) pour les obligations mensuelles/trimestrielles
     * @param int|null $quarter Trimestre (1-4) pour les obligations trimestrielles
     * @return string|null      Date butoir au format Y-m-d, null si non calculable
     */
    public static function computeDueDate(array $obligation, int $year, ?int $month = null, ?int $quarter = null): ?string
    {
        $offsetMonths = (int)($obligation['due_offset_months'] ?? 1);
        $dueDay = $obligation['due_day'] !== null ? (int)$obligation['due_day'] : null;
        $frequency = (string)$obligation['frequency'];

        if ($frequency === 'monthly') {
            if ($month === null) return null;
            // Période = mois donné, échéance = mois + offset, le jour due_day
            $ts = mktime(0, 0, 0, $month + $offsetMonths, 1, $year);
            $targetMonth = (int)date('n', $ts);
            $targetYear = (int)date('Y', $ts);
            $day = $dueDay > 0 ? $dueDay : (int)date('t', $ts); // due_day=0 → fin de mois
            $day = min($day, (int)date('t', mktime(0, 0, 0, $targetMonth, 1, $targetYear)));
            $date = sprintf('%04d-%02d-%02d', $targetYear, $targetMonth, $day);
        }
        elseif ($frequency === 'quarterly') {
            if ($quarter === null && $month !== null) $quarter = (int)ceil($month / 3);
            if ($quarter === null) return null;
            // Fin du trimestre + offset, jour due_day
            $endMonthOfQuarter = $quarter * 3;
            $ts = mktime(0, 0, 0, $endMonthOfQuarter + $offsetMonths, 1, $year);
            $targetMonth = (int)date('n', $ts);
            $targetYear = (int)date('Y', $ts);
            $day = $dueDay > 0 ? $dueDay : (int)date('t', $ts);
            $day = min($day, (int)date('t', mktime(0, 0, 0, $targetMonth, 1, $targetYear)));
            $date = sprintf('%04d-%02d-%02d', $targetYear, $targetMonth, $day);
        }
        elseif ($frequency === 'annual') {
            // Pour les obligations annuelles, on a 4 patterns possibles selon le code :
            // - IS_AC1/AC2/AC3/AC4 = dates fixes (31/03, 30/06, 30/09, 31/12)
            // - IS_LIQ = 3 mois après clôture (31/03 N+1)
            // - DSAS, DRPP = 28/02 N+1
            // - TAXE_PRO, TSC, TAXE_HAB, IR_PRO = dates fixes
            $code = (string)$obligation['code'];
            $fixedDates = [
                'IS_AC1'    => "{$year}-03-31",
                'IS_AC2'    => "{$year}-06-30",
                'IS_AC3'    => "{$year}-09-30",
                'IS_AC4'    => "{$year}-12-31",
                'IS_LIQ'    => sprintf('%04d-03-31', $year + 1), // 3 mois après clôture 31/12 N
                'IR_PRO_AC1'=> "{$year}-03-31",
                'IR_PRO_AC2'=> "{$year}-06-30",
                'IR_PRO_AC3'=> "{$year}-09-30",
                'IR_PRO_AC4'=> "{$year}-12-31",
                'IR_DSAS'   => sprintf('%04d-02-28', $year + 1),
                'IR_REV'    => sprintf('%04d-04-30', $year + 1),
                'TAXE_PRO'  => "{$year}-03-31",
                'TSC'       => "{$year}-06-30",
                'TAXE_HAB'  => "{$year}-06-30",
                'DRPP'      => sprintf('%04d-02-28', $year + 1),
                'DEC_HONOR' => sprintf('%04d-02-28', $year + 1),
            ];
            $date = $fixedDates[$code] ?? null;
        }
        else {
            return null;
        }

        return $date;
    }

    /**
     * Si la date tombe un week-end ou jour férié, décale au jour ouvré suivant.
     */
    public static function shiftIfHoliday(string $date): string
    {
        $db = Database::getInstance();
        try {
            $stmt = $db->query("SELECT holiday_date FROM morocco_public_holidays");
            $holidays = array_flip(array_column($stmt->fetchAll(), 'holiday_date'));
        } catch (\Throwable $e) { $holidays = []; }

        $maxIterations = 7;
        $current = $date;
        for ($i = 0; $i < $maxIterations; $i++) {
            $dow = (int)date('N', strtotime($current)); // 1 = lundi, 7 = dimanche
            $isWeekend = ($dow === 6 || $dow === 7);
            $isHoliday = isset($holidays[$current]);
            if (!$isWeekend && !$isHoliday) {
                return $current;
            }
            $current = date('Y-m-d', strtotime($current . ' +1 day'));
        }
        return $current;
    }

    // =========================================================================
    //  STATISTIQUES (pour dashboard alertes - lot 1)
    // =========================================================================

    /**
     * Compteurs globaux pour le cabinet.
     */
    public static function cabinetStats(?int $cabinetId): array
    {
        $stats = [
            'total_clients_with_obligations' => 0,
            'total_obligations_assigned'     => 0,
            'pending_count'                  => 0,
            'in_progress_count'              => 0,
            'done_count'                     => 0,
            'late_count'                     => 0,
            'due_7d_count'                   => 0,
            'due_30d_count'                  => 0,
        ];
        if (!$cabinetId || $cabinetId <= 0) return $stats;
        $db = Database::getInstance();
        try {
            // Clients avec au moins 1 obligation active
            $stmt = $db->prepare("SELECT COUNT(DISTINCT client_id) FROM client_tax_obligations WHERE cabinet_id = ? AND is_active = 1");
            $stmt->execute([$cabinetId]);
            $stats['total_clients_with_obligations'] = (int)$stmt->fetchColumn();

            // Total obligations actives
            $stmt = $db->prepare("SELECT COUNT(*) FROM client_tax_obligations WHERE cabinet_id = ? AND is_active = 1");
            $stmt->execute([$cabinetId]);
            $stats['total_obligations_assigned'] = (int)$stmt->fetchColumn();

            // Statuts des instances (échéances)
            $stmt = $db->prepare("
                SELECT status, COUNT(*) AS n
                  FROM tax_obligation_instances
                 WHERE cabinet_id = ?
                 GROUP BY status
            ");
            $stmt->execute([$cabinetId]);
            foreach ($stmt->fetchAll() as $r) {
                $key = (string)$r['status'] . '_count';
                if (isset($stats[$key])) $stats[$key] = (int)$r['n'];
            }

            // Échéances dans 7 / 30 prochains jours (statut pending ou in_progress)
            $stmt = $db->prepare("
                SELECT
                    SUM(CASE WHEN due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY) THEN 1 ELSE 0 END) AS d7,
                    SUM(CASE WHEN due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) AS d30
                FROM tax_obligation_instances
                WHERE cabinet_id = ? AND status IN ('pending','in_progress')
            ");
            $stmt->execute([$cabinetId]);
            $row = $stmt->fetch();
            if ($row) {
                $stats['due_7d_count']  = (int)($row['d7']  ?? 0);
                $stats['due_30d_count'] = (int)($row['d30'] ?? 0);
            }
        } catch (\Throwable $e) {}

        return $stats;
    }

    /**
     * Liste des échéances proches (alertes dashboard).
     */
    public static function upcomingInstances(?int $cabinetId, int $daysAhead = 30, int $limit = 50): array
    {
        if (!$cabinetId || $cabinetId <= 0) return [];
        $db = Database::getInstance();
        try {
            $stmt = $db->prepare("
                SELECT i.*,
                       c.code AS obligation_code, c.name AS obligation_name,
                       c.category, c.icon, c.color,
                       cl.name AS client_name,
                       u.first_name, u.last_name,
                       DATEDIFF(i.due_date, CURDATE()) AS days_until_due
                  FROM tax_obligation_instances i
                  INNER JOIN tax_obligations_catalog c ON c.id = i.obligation_id
                  INNER JOIN clients cl ON cl.id = i.client_id
                  LEFT JOIN users u ON u.id = i.assigned_to
                 WHERE i.cabinet_id = ?
                   AND i.status IN ('pending','in_progress')
                   AND i.due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL ? DAY)
                 ORDER BY i.due_date ASC
                 LIMIT ?
            ");
            $stmt->bindValue(1, $cabinetId, PDO::PARAM_INT);
            $stmt->bindValue(2, $daysAhead, PDO::PARAM_INT);
            $stmt->bindValue(3, $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll() ?: [];
        } catch (\Throwable $e) { return []; }
    }

    /**
     * Liste des échéances en retard (statut late ou pending avec date passée).
     */
    public static function lateInstances(?int $cabinetId, int $limit = 50): array
    {
        if (!$cabinetId || $cabinetId <= 0) return [];
        $db = Database::getInstance();
        try {
            $stmt = $db->prepare("
                SELECT i.*,
                       c.code AS obligation_code, c.name AS obligation_name,
                       c.category, c.icon, c.color,
                       cl.name AS client_name,
                       u.first_name, u.last_name,
                       DATEDIFF(CURDATE(), i.due_date) AS days_late
                  FROM tax_obligation_instances i
                  INNER JOIN tax_obligations_catalog c ON c.id = i.obligation_id
                  INNER JOIN clients cl ON cl.id = i.client_id
                  LEFT JOIN users u ON u.id = i.assigned_to
                 WHERE i.cabinet_id = ?
                   AND (i.status = 'late' OR (i.status IN ('pending','in_progress') AND i.due_date < CURDATE()))
                 ORDER BY i.due_date ASC
                 LIMIT ?
            ");
            $stmt->bindValue(1, $cabinetId, PDO::PARAM_INT);
            $stmt->bindValue(2, $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll() ?: [];
        } catch (\Throwable $e) { return []; }
    }

    /**
     * Audit dédié.
     */
    public static function audit(int $cabinetId, ?int $instanceId, string $event, ?string $oldStatus = null, ?string $newStatus = null, ?string $notes = null, ?int $triggeredBy = null): void
    {
        $db = Database::getInstance();
        try {
            $stmt = $db->prepare("
                INSERT INTO tax_obligations_audit
                    (cabinet_id, instance_id, event_type, old_status, new_status, notes, triggered_by)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$cabinetId, $instanceId, $event, $oldStatus, $newStatus, $notes, $triggeredBy]);
        } catch (\Throwable $e) {}
    }
}
