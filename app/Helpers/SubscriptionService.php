<?php
/**
 * CabExpert — Service de gestion d'abonnement (Lot 4 cabinet admin).
 *
 * Centralise :
 *  - Le changement de plan d'un cabinet
 *  - La prolongation / suspension / réactivation / résiliation
 *  - L'historique d'abonnement (table subscription_history)
 *  - Les calculs MRR / ARR
 *
 * Toutes les actions enregistrent un événement dans subscription_history
 * pour permettre la timeline visuelle dans l'onglet Abonnement.
 */

class SubscriptionService
{
    /**
     * Récupère un plan par son ID.
     */
    public static function getPlan(int $planId): ?array
    {
        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("SELECT * FROM subscription_plans WHERE id = ? LIMIT 1");
            $stmt->execute([$planId]);
            $row = $stmt->fetch();
            return $row ?: null;
        } catch (\Throwable $e) { return null; }
    }

    /**
     * Récupère un plan par son slug.
     */
    public static function getPlanBySlug(string $slug): ?array
    {
        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("SELECT * FROM subscription_plans WHERE slug = ? LIMIT 1");
            $stmt->execute([$slug]);
            $row = $stmt->fetch();
            return $row ?: null;
        } catch (\Throwable $e) { return null; }
    }

    /**
     * Tous les plans actifs (pour les sélecteurs).
     */
    public static function activePlans(): array
    {
        try {
            $db = Database::getInstance();
            return $db->query("SELECT * FROM subscription_plans WHERE is_active = 1 ORDER BY price_monthly ASC")->fetchAll() ?: [];
        } catch (\Throwable $e) { return []; }
    }

    /**
     * Change le plan d'un cabinet.
     *
     * @param int    $cabinetId
     * @param string $newPlanSlug
     * @param int|null $newEndDate  timestamp ou null (prend +1 an par défaut)
     * @param int|null $triggeredBy super_admin user_id
     * @param string|null $notes
     */
    public static function changePlan(
        int $cabinetId,
        string $newPlanSlug,
        ?int $newEndDateTs = null,
        ?int $triggeredBy = null,
        ?string $notes = null
    ): array {
        $cabinet = self::loadCabinet($cabinetId);
        if (!$cabinet) {
            return ['ok' => false, 'error' => 'Cabinet introuvable.'];
        }
        $plan = self::getPlanBySlug($newPlanSlug);
        if (!$plan) {
            return ['ok' => false, 'error' => 'Plan introuvable.'];
        }

        $previousPlan = (string)($cabinet['plan'] ?? '');
        $previousEnd  = $cabinet['subscription_ends_at'] ?? null;

        // cabinets.plan est ENUM('starter','pro','enterprise')
        // Si le slug ne match pas l'enum, on stocke 'starter' en fallback (mais le calcul effectif
        // utilise quand même les overrides + features du plan via CabinetPlan)
        $enumValue = in_array($newPlanSlug, ['starter','pro','enterprise'], true) ? $newPlanSlug : 'starter';

        if ($newEndDateTs === null) {
            $newEndDateTs = strtotime('+1 year');
        }
        $newEnd = date('Y-m-d', $newEndDateTs);

        try {
            $db = Database::getInstance();
            $db->prepare("
                UPDATE cabinets
                SET plan = ?,
                    max_users = ?,
                    max_storage_mb = ?,
                    status = 'active',
                    subscription_ends_at = ?,
                    trial_ends_at = NULL,
                    updated_at = NOW()
                WHERE id = ?
            ")->execute([
                $enumValue,
                (int)($plan['max_users'] ?? 5),
                (int)($plan['max_storage_mb'] ?? 1000),
                $newEnd,
                $cabinetId,
            ]);

            // Log dans subscription_history
            self::logEvent($cabinetId, 'plan_changed', [
                'previous_plan'   => $previousPlan,
                'new_plan'        => $newPlanSlug,
                'previous_status' => (string)($cabinet['status'] ?? ''),
                'new_status'      => 'active',
                'previous_end_date' => $previousEnd,
                'new_end_date'    => $newEnd,
                'amount'          => (float)($plan['price_monthly'] ?? 0),
                'notes'           => $notes,
                'triggered_by'    => $triggeredBy,
            ]);

            // Insert subscriptions (table existante du projet)
            $db->prepare("INSERT INTO subscriptions (cabinet_id, plan_id, status, starts_at, ends_at, amount, payment_method, created_at, updated_at) VALUES (?, ?, 'active', CURDATE(), ?, ?, 'manual', NOW(), NOW())")
                ->execute([$cabinetId, (int)$plan['id'], $newEnd, (float)($plan['price_monthly'] ?? 0)]);

            // Invalider cache CabinetPlan
            if (class_exists('CabinetPlan')) CabinetPlan::clearCache();

            return ['ok' => true, 'enum_used' => $enumValue, 'new_end_date' => $newEnd];
        } catch (\Throwable $e) {
            error_log('[SubscriptionService] changePlan failed: ' . $e->getMessage());
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Prolonge la période d'essai (ou l'abonnement actif) de N jours.
     */
    public static function extendBy(int $cabinetId, int $days, ?int $triggeredBy = null, ?string $notes = null): array
    {
        if ($days <= 0 || $days > 365) {
            return ['ok' => false, 'error' => 'Durée invalide (1 à 365 jours).'];
        }
        $cabinet = self::loadCabinet($cabinetId);
        if (!$cabinet) return ['ok' => false, 'error' => 'Cabinet introuvable.'];

        $status = (string)($cabinet['status'] ?? '');
        $isTrial = $status === 'trial';

        try {
            $db = Database::getInstance();
            $eventType = $isTrial ? 'trial_extended' : 'renewed';

            if ($isTrial) {
                $previousEnd = $cabinet['trial_ends_at'] ?? null;
                $base = $previousEnd ? max(strtotime($previousEnd), strtotime('today')) : strtotime('today');
                $newEnd = date('Y-m-d', strtotime("+{$days} days", $base));
                $db->prepare("UPDATE cabinets SET trial_ends_at = ?, status = 'trial', updated_at = NOW() WHERE id = ?")
                    ->execute([$newEnd, $cabinetId]);
                self::logEvent($cabinetId, 'trial_extended', [
                    'previous_status'   => $status,
                    'new_status'        => 'trial',
                    'previous_end_date' => $previousEnd,
                    'new_end_date'      => $newEnd,
                    'notes'             => $notes ?: "+ $days jours de trial",
                    'triggered_by'      => $triggeredBy,
                ]);
            } else {
                $previousEnd = $cabinet['subscription_ends_at'] ?? null;
                $base = $previousEnd ? max(strtotime($previousEnd), strtotime('today')) : strtotime('today');
                $newEnd = date('Y-m-d', strtotime("+{$days} days", $base));
                $db->prepare("UPDATE cabinets SET subscription_ends_at = ?, status = 'active', updated_at = NOW() WHERE id = ?")
                    ->execute([$newEnd, $cabinetId]);
                self::logEvent($cabinetId, 'renewed', [
                    'previous_status'   => $status,
                    'new_status'        => 'active',
                    'previous_end_date' => $previousEnd,
                    'new_end_date'      => $newEnd,
                    'notes'             => $notes ?: "+ $days jours",
                    'triggered_by'      => $triggeredBy,
                ]);
            }

            if (class_exists('CabinetPlan')) CabinetPlan::clearCache();
            return ['ok' => true, 'event' => $eventType, 'new_end_date' => $newEnd];
        } catch (\Throwable $e) {
            error_log('[SubscriptionService] extendBy failed: ' . $e->getMessage());
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Suspendre un cabinet (bloque l'accès jusqu'à réactivation manuelle).
     */
    public static function suspend(int $cabinetId, ?int $triggeredBy = null, ?string $reason = null): array
    {
        $cabinet = self::loadCabinet($cabinetId);
        if (!$cabinet) return ['ok' => false, 'error' => 'Cabinet introuvable.'];

        try {
            $db = Database::getInstance();
            $db->prepare("UPDATE cabinets SET status = 'suspended', updated_at = NOW() WHERE id = ?")
                ->execute([$cabinetId]);

            self::logEvent($cabinetId, 'suspended', [
                'previous_status' => (string)($cabinet['status'] ?? ''),
                'new_status'      => 'suspended',
                'notes'           => $reason,
                'triggered_by'    => $triggeredBy,
            ]);

            if (class_exists('CabinetPlan')) CabinetPlan::clearCache();
            return ['ok' => true];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Réactiver un cabinet suspendu.
     */
    public static function reactivate(int $cabinetId, ?int $triggeredBy = null, ?string $notes = null): array
    {
        $cabinet = self::loadCabinet($cabinetId);
        if (!$cabinet) return ['ok' => false, 'error' => 'Cabinet introuvable.'];

        // Si la date de fin est dépassée, on prolonge de 30 jours par défaut
        $end = $cabinet['subscription_ends_at'] ?? null;
        $needsExtend = !$end || strtotime($end) < strtotime('today');

        try {
            $db = Database::getInstance();
            if ($needsExtend) {
                $newEnd = date('Y-m-d', strtotime('+30 days'));
                $db->prepare("UPDATE cabinets SET status = 'active', subscription_ends_at = ?, updated_at = NOW() WHERE id = ?")
                    ->execute([$newEnd, $cabinetId]);
            } else {
                $db->prepare("UPDATE cabinets SET status = 'active', updated_at = NOW() WHERE id = ?")
                    ->execute([$cabinetId]);
                $newEnd = $end;
            }

            self::logEvent($cabinetId, 'reactivated', [
                'previous_status'   => (string)($cabinet['status'] ?? ''),
                'new_status'        => 'active',
                'previous_end_date' => $end,
                'new_end_date'      => $newEnd,
                'notes'             => $notes,
                'triggered_by'      => $triggeredBy,
            ]);

            if (class_exists('CabinetPlan')) CabinetPlan::clearCache();
            return ['ok' => true, 'new_end_date' => $newEnd];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Résilier un cabinet (passe en cancelled mais ne supprime pas).
     */
    public static function cancel(int $cabinetId, ?int $triggeredBy = null, ?string $reason = null): array
    {
        $cabinet = self::loadCabinet($cabinetId);
        if (!$cabinet) return ['ok' => false, 'error' => 'Cabinet introuvable.'];

        try {
            $db = Database::getInstance();
            // status reste 'expired' (l'enum n'a pas 'cancelled' en standard)
            $db->prepare("UPDATE cabinets SET status = 'expired', subscription_ends_at = CURDATE(), updated_at = NOW() WHERE id = ?")
                ->execute([$cabinetId]);

            self::logEvent($cabinetId, 'cancelled', [
                'previous_status'   => (string)($cabinet['status'] ?? ''),
                'new_status'        => 'expired',
                'previous_end_date' => $cabinet['subscription_ends_at'] ?? null,
                'new_end_date'      => date('Y-m-d'),
                'notes'             => $reason,
                'triggered_by'      => $triggeredBy,
            ]);

            if (class_exists('CabinetPlan')) CabinetPlan::clearCache();
            return ['ok' => true];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Marquer "facturé manuellement" (juste un événement de log + notes).
     */
    public static function markBilled(int $cabinetId, float $amount, ?int $triggeredBy = null, ?string $notes = null): array
    {
        $cabinet = self::loadCabinet($cabinetId);
        if (!$cabinet) return ['ok' => false, 'error' => 'Cabinet introuvable.'];

        try {
            self::logEvent($cabinetId, 'manual_billing', [
                'previous_status' => (string)($cabinet['status'] ?? ''),
                'new_status'      => (string)($cabinet['status'] ?? ''),
                'amount'          => $amount,
                'notes'           => $notes,
                'triggered_by'    => $triggeredBy,
            ]);
            return ['ok' => true];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    // =========================================================================
    //  TIMELINE
    // =========================================================================

    public static function timeline(int $cabinetId, int $limit = 50): array
    {
        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("
                SELECT sh.*,
                       u.email AS triggered_by_email,
                       CONCAT(COALESCE(u.first_name,''),' ',COALESCE(u.last_name,'')) AS triggered_by_name
                FROM subscription_history sh
                LEFT JOIN users u ON u.id = sh.triggered_by
                WHERE sh.cabinet_id = ?
                ORDER BY sh.created_at DESC
                LIMIT ?
            ");
            $stmt->bindValue(1, $cabinetId, PDO::PARAM_INT);
            $stmt->bindValue(2, $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll() ?: [];
        } catch (\Throwable $e) {
            error_log('[SubscriptionService] timeline failed: ' . $e->getMessage());
            return [];
        }
    }

    // =========================================================================
    //  MRR / ARR
    // =========================================================================

    /**
     * MRR/ARR pour un cabinet : prix mensuel du plan actuel.
     */
    public static function cabinetMRR(int $cabinetId): float
    {
        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("
                SELECT sp.price_monthly
                FROM cabinets c
                LEFT JOIN subscription_plans sp ON sp.slug = c.plan
                WHERE c.id = ? AND c.deleted_at IS NULL AND c.status = 'active'
                LIMIT 1
            ");
            $stmt->execute([$cabinetId]);
            $val = $stmt->fetchColumn();
            return $val ? (float)$val : 0.0;
        } catch (\Throwable $e) { return 0.0; }
    }

    /**
     * MRR global : somme des prix mensuels des cabinets actifs.
     */
    public static function globalMRR(): array
    {
        try {
            $db = Database::getInstance();
            $stmt = $db->query("
                SELECT
                    c.status,
                    COUNT(*) AS nb,
                    COALESCE(SUM(sp.price_monthly), 0) AS mrr
                FROM cabinets c
                LEFT JOIN subscription_plans sp ON sp.slug = c.plan
                WHERE c.deleted_at IS NULL
                GROUP BY c.status
            ");
            $byStatus = [];
            $totalMRR = 0.0;
            foreach ($stmt->fetchAll() as $r) {
                $byStatus[$r['status']] = ['nb' => (int)$r['nb'], 'mrr' => (float)$r['mrr']];
                if ($r['status'] === 'active') $totalMRR += (float)$r['mrr'];
            }
            return [
                'mrr'       => $totalMRR,
                'arr'       => $totalMRR * 12,
                'by_status' => $byStatus,
            ];
        } catch (\Throwable $e) {
            return ['mrr' => 0, 'arr' => 0, 'by_status' => []];
        }
    }

    // =========================================================================
    //  Helpers privés
    // =========================================================================

    private static function loadCabinet(int $id): ?array
    {
        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("SELECT * FROM cabinets WHERE id = ? AND deleted_at IS NULL LIMIT 1");
            $stmt->execute([$id]);
            return $stmt->fetch() ?: null;
        } catch (\Throwable $e) { return null; }
    }

    private static function logEvent(int $cabinetId, string $eventType, array $data): void
    {
        try {
            $db = Database::getInstance();
            $db->prepare("
                INSERT INTO subscription_history
                  (cabinet_id, event_type, previous_plan, new_plan, previous_status, new_status,
                   previous_end_date, new_end_date, amount, currency, notes, triggered_by)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'MAD', ?, ?)
            ")->execute([
                $cabinetId,
                $eventType,
                $data['previous_plan']    ?? null,
                $data['new_plan']         ?? null,
                $data['previous_status']  ?? null,
                $data['new_status']       ?? null,
                $data['previous_end_date']?? null,
                $data['new_end_date']     ?? null,
                isset($data['amount']) ? (float)$data['amount'] : null,
                $data['notes']            ?? null,
                $data['triggered_by']     ?? null,
            ]);
        } catch (\Throwable $e) {
            error_log('[SubscriptionService] logEvent failed: ' . $e->getMessage());
        }
    }
}
