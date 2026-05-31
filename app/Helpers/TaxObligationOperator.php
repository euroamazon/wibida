<?php
/**
 * CabExpert — Helper opérationnel obligations fiscales (Lot 3).
 *
 * Gère les changements de statut, bulk actions, filtres avancés
 * pour les vues calendrier et liste à faire/fait.
 */

class TaxObligationOperator
{
    /**
     * Récupère les instances avec filtres.
     * Filtres possibles : status[], assigned_to, client_id, category, code,
     * date_from, date_to, year, month, search (sur nom client ou obligation)
     */
    public static function listInstances(int $cabinetId, array $filters = [], int $limit = 200, int $offset = 0): array
    {
        $db = Database::getInstance();
        $where = ["i.cabinet_id = ?"];
        $params = [$cabinetId];

        if (!empty($filters['status']) && is_array($filters['status'])) {
            $placeholders = implode(',', array_fill(0, count($filters['status']), '?'));
            $where[] = "i.status IN ($placeholders)";
            $params = array_merge($params, $filters['status']);
        }
        if (!empty($filters['assigned_to'])) {
            $where[] = "i.assigned_to = ?";
            $params[] = (int)$filters['assigned_to'];
        }
        if (!empty($filters['client_id'])) {
            $where[] = "i.client_id = ?";
            $params[] = (int)$filters['client_id'];
        }
        if (!empty($filters['category'])) {
            $where[] = "c.category = ?";
            $params[] = (string)$filters['category'];
        }
        if (!empty($filters['code'])) {
            $where[] = "c.code = ?";
            $params[] = (string)$filters['code'];
        }
        if (!empty($filters['date_from'])) {
            $where[] = "i.due_date >= ?";
            $params[] = (string)$filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[] = "i.due_date <= ?";
            $params[] = (string)$filters['date_to'];
        }
        if (!empty($filters['year'])) {
            $where[] = "i.period_year = ?";
            $params[] = (int)$filters['year'];
        }
        if (!empty($filters['month'])) {
            $where[] = "i.period_month = ?";
            $params[] = (int)$filters['month'];
        }
        if (!empty($filters['search'])) {
            $where[] = "(cl.name LIKE ? OR c.name LIKE ? OR c.code LIKE ?)";
            $term = '%' . $filters['search'] . '%';
            $params[] = $term; $params[] = $term; $params[] = $term;
        }

        try {
            $sql = "
                SELECT i.*,
                       c.code AS obligation_code, c.name AS obligation_name,
                       c.category, c.icon, c.color,
                       cl.name AS client_name, cl.id AS client_id,
                       u.first_name, u.last_name,
                       DATEDIFF(i.due_date, CURDATE()) AS days_until_due
                  FROM tax_obligation_instances i
                  INNER JOIN tax_obligations_catalog c ON c.id = i.obligation_id
                  INNER JOIN clients cl ON cl.id = i.client_id
                  LEFT JOIN users u ON u.id = i.assigned_to
                 WHERE " . implode(' AND ', $where) . "
                 ORDER BY i.due_date ASC, cl.name ASC
                 LIMIT $limit OFFSET $offset
            ";
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll() ?: [];
        } catch (\Throwable $e) { return []; }
    }

    /**
     * Compteurs pour les filtres.
     */
    public static function countByStatus(int $cabinetId, array $filters = []): array
    {
        $db = Database::getInstance();
        $statuses = array_keys(TaxObligationService::STATUSES);
        $counts = array_fill_keys($statuses, 0);

        $where = ["i.cabinet_id = ?"];
        $params = [$cabinetId];
        if (!empty($filters['assigned_to'])) {
            $where[] = "i.assigned_to = ?";
            $params[] = (int)$filters['assigned_to'];
        }
        if (!empty($filters['client_id'])) {
            $where[] = "i.client_id = ?";
            $params[] = (int)$filters['client_id'];
        }
        if (!empty($filters['year'])) {
            $where[] = "i.period_year = ?";
            $params[] = (int)$filters['year'];
        }

        try {
            $sql = "SELECT i.status, COUNT(*) AS n
                      FROM tax_obligation_instances i
                     WHERE " . implode(' AND ', $where) . "
                     GROUP BY i.status";
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            foreach ($stmt->fetchAll() as $r) {
                $counts[(string)$r['status']] = (int)$r['n'];
            }
        } catch (\Throwable $e) {}

        return $counts;
    }

    /**
     * Récupère les instances d'un mois donné pour la vue calendrier.
     */
    public static function instancesForMonth(int $cabinetId, int $year, int $month, array $filters = []): array
    {
        $filters['date_from'] = sprintf('%04d-%02d-01', $year, $month);
        $filters['date_to']   = date('Y-m-t', strtotime($filters['date_from']));
        return self::listInstances($cabinetId, $filters, 500);
    }

    /**
     * Change le statut d'une instance (avec audit).
     */
    public static function changeStatus(int $instanceId, string $newStatus, ?int $userId = null, ?array $extraData = null): bool
    {
        if (!array_key_exists($newStatus, TaxObligationService::STATUSES)) return false;

        $db = Database::getInstance();
        try {
            // Charger instance pour récupérer cabinet_id et old status
            $stmt = $db->prepare("SELECT cabinet_id, status FROM tax_obligation_instances WHERE id = ?");
            $stmt->execute([$instanceId]);
            $current = $stmt->fetch();
            if (!$current) return false;

            $cabinetId = (int)$current['cabinet_id'];
            $oldStatus = (string)$current['status'];

            // Préparer données spécifiques par statut
            $sets = ["status = ?"];
            $params = [$newStatus];

            if ($newStatus === 'done') {
                $sets[] = "done_at = NOW()";
                $sets[] = "done_by = ?";
                $params[] = $userId;
                if (!empty($extraData['amount_declared'])) {
                    $sets[] = "amount_declared = ?";
                    $params[] = (float)$extraData['amount_declared'];
                }
                if (!empty($extraData['amount_paid'])) {
                    $sets[] = "amount_paid = ?";
                    $params[] = (float)$extraData['amount_paid'];
                }
                if (!empty($extraData['reference'])) {
                    $sets[] = "reference = ?";
                    $params[] = (string)$extraData['reference'];
                }
            }
            if (!empty($extraData['notes'])) {
                $sets[] = "notes = ?";
                $params[] = (string)$extraData['notes'];
            }
            $params[] = $instanceId;

            $sql = "UPDATE tax_obligation_instances SET " . implode(', ', $sets) . " WHERE id = ?";
            $stmt = $db->prepare($sql);
            $stmt->execute($params);

            // Audit
            TaxObligationService::audit($cabinetId, $instanceId, 'status_changed', $oldStatus, $newStatus, $extraData['notes'] ?? null, $userId);

            return true;
        } catch (\Throwable $e) {
            error_log('changeStatus error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Bulk action : changer le statut de plusieurs instances.
     */
    public static function bulkChangeStatus(array $instanceIds, string $newStatus, ?int $userId = null): int
    {
        $count = 0;
        foreach ($instanceIds as $id) {
            if (self::changeStatus((int)$id, $newStatus, $userId)) $count++;
        }
        return $count;
    }

    /**
     * Bulk action : assigner un collaborateur à plusieurs instances.
     */
    public static function bulkAssign(array $instanceIds, int $assigneeId, int $cabinetId, ?int $userId = null): int
    {
        $db = Database::getInstance();
        $count = 0;
        foreach ($instanceIds as $id) {
            try {
                $stmt = $db->prepare("UPDATE tax_obligation_instances SET assigned_to = ? WHERE id = ? AND cabinet_id = ?");
                $stmt->execute([$assigneeId, (int)$id, $cabinetId]);
                if ($stmt->rowCount() > 0) {
                    $count++;
                    TaxObligationService::audit($cabinetId, (int)$id, 'assignment_changed', null, null, "Assigné à user #$assigneeId", $userId);
                }
            } catch (\Throwable $e) {}
        }
        return $count;
    }

    /**
     * Reporter une instance à une nouvelle date.
     */
    public static function postpone(int $instanceId, string $newDueDate, ?string $reason = null, ?int $userId = null): bool
    {
        $db = Database::getInstance();
        try {
            $stmt = $db->prepare("SELECT cabinet_id, due_date, status FROM tax_obligation_instances WHERE id = ?");
            $stmt->execute([$instanceId]);
            $cur = $stmt->fetch();
            if (!$cur) return false;

            $stmt = $db->prepare("
                UPDATE tax_obligation_instances
                   SET status = 'postponed',
                       due_date = ?,
                       notes = COALESCE(NOTES, ?)
                 WHERE id = ?
            ");
            $stmt->execute([$newDueDate, $reason, $instanceId]);

            TaxObligationService::audit(
                (int)$cur['cabinet_id'], $instanceId, 'postponed',
                (string)$cur['status'], 'postponed',
                "De {$cur['due_date']} à {$newDueDate}" . ($reason ? " — $reason" : ''),
                $userId
            );
            return true;
        } catch (\Throwable $e) { return false; }
    }
}
