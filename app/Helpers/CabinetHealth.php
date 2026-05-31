<?php
/**
 * CabExpert — Calcul des KPIs de santé du cabinet.
 *
 * 4 KPIs critiques + 2 secondaires.
 *
 * Usage :
 *   $cashflow = CabinetHealth::getCashflow();
 *   $outstanding = CabinetHealth::getOutstandingInvoices();
 *   $overdue = CabinetHealth::getOverduePeriods();
 *   $pending = CabinetHealth::getPendingSaisies();
 *   $workload = CabinetHealth::getTeamWorkload();
 *   $topClients = CabinetHealth::getTopClients();
 */
class CabinetHealth
{
    /** Durée du cache en secondes (5 minutes) */
    const CACHE_TTL = 300;

    /**
     * Récupère TOUS les KPIs en une seule appel, avec cache 5 minutes.
     *
     * Utilisation :
     *   $kpis = CabinetHealth::getAllKpis();              // utilise le cache si valide
     *   $kpis = CabinetHealth::getAllKpis(true);          // force le recalcul
     *
     * @param bool $forceRefresh  Si true, ignore le cache et recalcule
     * @return array  ['cashflow', 'outstanding', 'overdue', 'pending', 'health',
     *                 'team_workload', 'top_clients', 'cashflow_trend',
     *                 'computed_at', 'cached', 'age_seconds']
     */
    public static function getAllKpis(bool $forceRefresh = false): array
    {
        $cabinetId = currentCabinetId();
        $userId = Auth::id() ?: 0;
        $cacheKey = "cabinet_health_{$cabinetId}_{$userId}";

        // Si on a un cache valide et qu'on ne force pas → on retourne le cache
        if (!$forceRefresh) {
            $cached = self::readCache($cacheKey);
            if ($cached !== null) {
                $cached['cached'] = true;
                $cached['age_seconds'] = time() - ($cached['computed_at_ts'] ?? time());
                return $cached;
            }
        }

        // Calcul des KPIs (séquentiel mais rapide — toutes les requêtes sont indexées)
        $startTime = microtime(true);

        $data = [
            'cashflow'        => self::getCashflow(),
            'outstanding'     => self::getOutstandingInvoices(),
            'overdue'         => self::getOverduePeriods(),
            'pending'         => self::getPendingSaisies(),
            'health'          => self::getHealthScore(),
            'team_workload'   => self::getTeamWorkload(),
            'top_clients'     => self::getTopClients(5),
            'cashflow_trend'  => self::getMonthlyTrend('encaisse', 6),
            'computed_at'     => date('Y-m-d H:i:s'),
            'computed_at_ts'  => time(),
            'compute_time_ms' => (int)round((microtime(true) - $startTime) * 1000),
            'cached'          => false,
            'age_seconds'     => 0,
        ];

        // Stockage en cache
        self::writeCache($cacheKey, $data);

        return $data;
    }

    /**
     * Vide le cache pour forcer un recalcul à la prochaine demande.
     */
    public static function clearCache(): void
    {
        $cabinetId = currentCabinetId();
        $userId = Auth::id() ?: 0;
        $cacheKey = "cabinet_health_{$cabinetId}_{$userId}";
        self::deleteCache($cacheKey);
    }

    // ============================================================
    // CACHE — implémentation via session PHP (simple et tenant-safe)
    // ============================================================

    private static function readCache(string $key): ?array
    {
        if (session_status() !== PHP_SESSION_ACTIVE) return null;
        $entry = $_SESSION['cabhealth_cache'][$key] ?? null;
        if (!is_array($entry)) return null;

        $expiry = (int)($entry['_expiry'] ?? 0);
        if ($expiry < time()) {
            // Expiré → on supprime et on retourne null
            unset($_SESSION['cabhealth_cache'][$key]);
            return null;
        }
        unset($entry['_expiry']);
        return $entry;
    }

    private static function writeCache(string $key, array $data): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) return;
        if (!isset($_SESSION['cabhealth_cache']) || !is_array($_SESSION['cabhealth_cache'])) {
            $_SESSION['cabhealth_cache'] = [];
        }
        $data['_expiry'] = time() + self::CACHE_TTL;
        $_SESSION['cabhealth_cache'][$key] = $data;

        // Garde-fou : max 5 entrées (pour éviter d'enfler la session)
        if (count($_SESSION['cabhealth_cache']) > 5) {
            // Supprime la plus ancienne
            uasort($_SESSION['cabhealth_cache'], function ($a, $b) {
                return ($a['_expiry'] ?? 0) <=> ($b['_expiry'] ?? 0);
            });
            $_SESSION['cabhealth_cache'] = array_slice($_SESSION['cabhealth_cache'], -5, 5, true);
        }
    }

    private static function deleteCache(string $key): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) return;
        unset($_SESSION['cabhealth_cache'][$key]);
    }

    /**
     * KPI 1 — Trésorerie : CA encaissé + facturé du mois courant + variation vs M-1
     *
     * @return array  ['encaisse_mtd', 'facture_mtd', 'encaisse_prev', 'variation_pct', 'currency']
     */
    public static function getCashflow(): array
    {
        $cabinetId = currentCabinetId();
        if (!$cabinetId) return self::emptyCashflow();
        $db = Database::getInstance();

        $monthStart = date('Y-m-01');
        $monthEnd = date('Y-m-t');
        $prevStart = date('Y-m-01', strtotime('-1 month'));
        $prevEnd = date('Y-m-t', strtotime('-1 month'));

        // Encaissé = SUM(payments.amount) du mois courant
        $stmt = $db->prepare("
            SELECT COALESCE(SUM(p.amount), 0) AS total
            FROM payments p
            WHERE p.cabinet_id = ? AND p.date BETWEEN ? AND ?
        ");
        $stmt->execute([$cabinetId, $monthStart, $monthEnd]);
        $encaisseMtd = (float)$stmt->fetchColumn();

        // Encaissé M-1
        $stmt->execute([$cabinetId, $prevStart, $prevEnd]);
        $encaissePrev = (float)$stmt->fetchColumn();

        // Facturé = SUM(invoices.total_ttc) où type=facture du mois (factures émises non annulées)
        $stmt = $db->prepare("
            SELECT COALESCE(SUM(total_ttc), 0) AS total
            FROM invoices
            WHERE cabinet_id = ? AND type = 'facture' AND status != 'annulee'
              AND deleted_at IS NULL
              AND date_emission BETWEEN ? AND ?
        ");
        $stmt->execute([$cabinetId, $monthStart, $monthEnd]);
        $factureMtd = (float)$stmt->fetchColumn();

        // Variation
        $variationPct = 0;
        if ($encaissePrev > 0) {
            $variationPct = round((($encaisseMtd - $encaissePrev) / $encaissePrev) * 100, 1);
        } elseif ($encaisseMtd > 0) {
            $variationPct = 100; // de 0 à X = +100% (convention)
        }

        return [
            'encaisse_mtd'   => $encaisseMtd,
            'facture_mtd'    => $factureMtd,
            'encaisse_prev'  => $encaissePrev,
            'variation_pct'  => $variationPct,
            'currency'       => 'MAD',
            'month_label'    => self::moisFr((int)date('n')) . ' ' . date('Y'),
            'prev_label'     => self::moisFr((int)date('n', strtotime('-1 month'))) . ' ' . date('Y', strtotime('-1 month')),
        ];
    }

    /**
     * KPI 2 — Encours impayés : montant total + nombre + DSO (jours retard moyen)
     *
     * @return array  ['total_amount', 'count', 'dso_days', 'breakdown' => [...]]
     */
    public static function getOutstandingInvoices(): array
    {
        $cabinetId = currentCabinetId();
        if (!$cabinetId) return self::emptyOutstanding();
        $db = Database::getInstance();

        $today = date('Y-m-d');

        // Factures impayées (envoyée + impayée + partielle)
        $stmt = $db->prepare("
            SELECT
                COUNT(*) AS nb,
                COALESCE(SUM(total_ttc - amount_paid), 0) AS amount_due,
                COALESCE(AVG(GREATEST(DATEDIFF(?, date_echeance), 0)), 0) AS avg_overdue_days
            FROM invoices
            WHERE cabinet_id = ? AND type = 'facture'
              AND status IN ('envoyee', 'impayee', 'partielle')
              AND deleted_at IS NULL
              AND date_echeance IS NOT NULL
        ");
        $stmt->execute([$today, $cabinetId]);
        $row = $stmt->fetch();

        $count = (int)($row['nb'] ?? 0);
        $totalAmount = (float)($row['amount_due'] ?? 0);
        $dso = round((float)($row['avg_overdue_days'] ?? 0));

        // Breakdown par tranches de retard
        $stmt = $db->prepare("
            SELECT
                CASE
                    WHEN DATEDIFF(?, date_echeance) <= 0  THEN 'not_due'
                    WHEN DATEDIFF(?, date_echeance) <= 30 THEN '0_30'
                    WHEN DATEDIFF(?, date_echeance) <= 60 THEN '31_60'
                    WHEN DATEDIFF(?, date_echeance) <= 90 THEN '61_90'
                    ELSE '90_plus'
                END AS bucket,
                COUNT(*) AS nb,
                COALESCE(SUM(total_ttc - amount_paid), 0) AS amount
            FROM invoices
            WHERE cabinet_id = ? AND type = 'facture'
              AND status IN ('envoyee', 'impayee', 'partielle')
              AND deleted_at IS NULL
              AND date_echeance IS NOT NULL
            GROUP BY bucket
        ");
        $stmt->execute([$today, $today, $today, $today, $cabinetId]);
        $breakdownRows = $stmt->fetchAll();

        $breakdown = [
            'not_due' => ['label' => 'Non échues', 'nb' => 0, 'amount' => 0, 'color' => '#16a34a'],
            '0_30'    => ['label' => '0-30 jours',  'nb' => 0, 'amount' => 0, 'color' => '#eab308'],
            '31_60'   => ['label' => '31-60 jours', 'nb' => 0, 'amount' => 0, 'color' => '#f97316'],
            '61_90'   => ['label' => '61-90 jours', 'nb' => 0, 'amount' => 0, 'color' => '#dc2626'],
            '90_plus' => ['label' => '> 90 jours',  'nb' => 0, 'amount' => 0, 'color' => '#7f1d1d'],
        ];
        foreach ($breakdownRows as $r) {
            $key = $r['bucket'];
            if (isset($breakdown[$key])) {
                $breakdown[$key]['nb'] = (int)$r['nb'];
                $breakdown[$key]['amount'] = (float)$r['amount'];
            }
        }

        return [
            'count'        => $count,
            'total_amount' => $totalAmount,
            'dso_days'     => $dso,
            'breakdown'    => $breakdown,
            'currency'     => 'MAD',
        ];
    }

    /**
     * KPI 3 — Périodes en retard / qui approchent
     * IMPORTANT au Maroc : déclaration TVA en retard = pénalité CGI Article 188
     *
     * @return array  ['overdue_count', 'soon_count', 'overdue_top5', 'soon_top5']
     */
    public static function getOverduePeriods(): array
    {
        $cabinetId = currentCabinetId();
        if (!$cabinetId) return ['overdue_count' => 0, 'soon_count' => 0, 'overdue_top5' => [], 'soon_top5' => []];
        $db = Database::getInstance();

        $today = date('Y-m-d');
        $sevenDays = date('Y-m-d', strtotime('+7 days'));

        // Périodes EN RETARD : deadline passée, pas validée/clôturée
        $stmt = $db->prepare("
            SELECT p.id, p.volet, p.year, p.month, p.quarter, p.frequency, p.deadline, p.status,
                   d.ref AS dossier_ref, d.label AS dossier_label,
                   c.name AS client_name,
                   DATEDIFF(?, p.deadline) AS days_late
            FROM document_periods p
            JOIN dossiers d ON d.id = p.dossier_id
            LEFT JOIN clients c ON c.id = d.client_id
            WHERE p.cabinet_id = ? AND p.deleted_at IS NULL
              AND p.deadline IS NOT NULL
              AND p.deadline < ?
              AND p.status NOT IN ('validated', 'closed')
            ORDER BY p.deadline ASC
        ");
        $stmt->execute([$today, $cabinetId, $today]);
        $overdueRows = $stmt->fetchAll();

        // Périodes qui APPROCHENT : deadline dans les 7 jours
        $stmt = $db->prepare("
            SELECT p.id, p.volet, p.year, p.month, p.quarter, p.frequency, p.deadline, p.status,
                   d.ref AS dossier_ref, d.label AS dossier_label,
                   c.name AS client_name,
                   DATEDIFF(p.deadline, ?) AS days_remaining
            FROM document_periods p
            JOIN dossiers d ON d.id = p.dossier_id
            LEFT JOIN clients c ON c.id = d.client_id
            WHERE p.cabinet_id = ? AND p.deleted_at IS NULL
              AND p.deadline IS NOT NULL
              AND p.deadline >= ? AND p.deadline <= ?
              AND p.status NOT IN ('validated', 'closed')
            ORDER BY p.deadline ASC
        ");
        $stmt->execute([$today, $cabinetId, $today, $sevenDays]);
        $soonRows = $stmt->fetchAll();

        return [
            'overdue_count' => count($overdueRows),
            'soon_count'    => count($soonRows),
            'overdue_top5'  => array_map([self::class, 'formatPeriodRow'], array_slice($overdueRows, 0, 5)),
            'soon_top5'     => array_map([self::class, 'formatPeriodRow'], array_slice($soonRows, 0, 5)),
        ];
    }

    /**
     * KPI 4 — Saisies clients en attente de validation
     */
    public static function getPendingSaisies(): array
    {
        $cabinetId = currentCabinetId();
        if (!$cabinetId) return ['count' => 0, 'oldest_days' => 0, 'top_dossiers' => []];
        $db = Database::getInstance();

        // Vérifier si la table client_entries existe (sinon retour vide pour ne pas crasher)
        try {
            $stmt = $db->prepare("
                SELECT COUNT(DISTINCT CONCAT(ce.dossier_id, '-', ce.period_id)) AS nb,
                       COALESCE(MAX(DATEDIFF(NOW(), ce.created_at)), 0) AS oldest_days
                FROM client_entries ce
                WHERE ce.cabinet_id = ? AND ce.status = 'submitted'
                  AND ce.deleted_at IS NULL
            ");
            $stmt->execute([$cabinetId]);
            $row = $stmt->fetch() ?: ['nb' => 0, 'oldest_days' => 0];

            // Top 5 dossiers avec le plus de saisies en attente
            $stmt = $db->prepare("
                SELECT d.ref, d.label, c.name AS client_name,
                       COUNT(ce.id) AS nb_lignes,
                       MAX(DATEDIFF(NOW(), ce.created_at)) AS oldest_days
                FROM client_entries ce
                JOIN dossiers d ON d.id = ce.dossier_id
                LEFT JOIN clients c ON c.id = d.client_id
                WHERE ce.cabinet_id = ? AND ce.status = 'submitted'
                  AND ce.deleted_at IS NULL
                GROUP BY ce.dossier_id
                ORDER BY oldest_days DESC, nb_lignes DESC
                LIMIT 5
            ");
            $stmt->execute([$cabinetId]);
            $topDossiers = $stmt->fetchAll();

            return [
                'count'        => (int)($row['nb'] ?? 0),
                'oldest_days'  => (int)($row['oldest_days'] ?? 0),
                'top_dossiers' => $topDossiers,
            ];
        } catch (Throwable $e) {
            // Table absente ou colonne manquante : retour vide
            return ['count' => 0, 'oldest_days' => 0, 'top_dossiers' => []];
        }
    }

    /**
     * KPI 5 (secondaire) — Charge de l'équipe
     * Utilise production_sessions ouvertes par collaborateur pour estimer la charge
     */
    public static function getTeamWorkload(): array
    {
        $cabinetId = currentCabinetId();
        if (!$cabinetId) return ['members' => [], 'overloaded_count' => 0];
        $db = Database::getInstance();

        // Sessions production en cours par collaborateur + tâches en cours
        try {
            $stmt = $db->prepare("
                SELECT u.id, u.first_name, u.last_name,
                       COUNT(DISTINCT ps.id) AS open_sessions,
                       COUNT(DISTINCT t.id) AS open_taches
                FROM users u
                LEFT JOIN production_sessions ps ON ps.assigned_to = u.id
                       AND ps.cabinet_id = ?
                       AND ps.status IN ('in_progress', 'paused', 'review')
                       AND ps.deleted_at IS NULL
                LEFT JOIN taches t ON t.assigned_to = u.id
                       AND t.cabinet_id = ?
                       AND t.status IN ('en_cours', 'a_faire', 'en_revue')
                       AND t.deleted_at IS NULL
                WHERE u.cabinet_id = ? AND u.status = 'active' AND u.deleted_at IS NULL
                GROUP BY u.id
                ORDER BY (COUNT(DISTINCT ps.id) + COUNT(DISTINCT t.id)) DESC
                LIMIT 10
            ");
            $stmt->execute([$cabinetId, $cabinetId, $cabinetId]);
            $rows = $stmt->fetchAll();

            $members = [];
            $overloadedCount = 0;
            foreach ($rows as $r) {
                $totalLoad = (int)$r['open_sessions'] + (int)$r['open_taches'];
                if ($totalLoad === 0) continue; // skip ceux sans charge
                $level = self::workloadLevel($totalLoad);
                if ($level === 'high') $overloadedCount++;
                $members[] = [
                    'user_id'       => (int)$r['id'],
                    'name'          => trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? '')),
                    'open_sessions' => (int)$r['open_sessions'],
                    'open_taches'   => (int)$r['open_taches'],
                    'total_load'    => $totalLoad,
                    'level'         => $level,
                ];
            }

            return ['members' => $members, 'overloaded_count' => $overloadedCount];
        } catch (Throwable $e) {
            return ['members' => [], 'overloaded_count' => 0];
        }
    }

    /**
     * KPI 6 (secondaire) — Top 5 clients en CA (sur 12 derniers mois)
     */
    public static function getTopClients(int $limit = 5): array
    {
        $cabinetId = currentCabinetId();
        if (!$cabinetId) return [];
        $db = Database::getInstance();

        $since = date('Y-m-d', strtotime('-12 months'));

        $stmt = $db->prepare("
            SELECT c.id, c.name, c.ref,
                   COALESCE(SUM(i.total_ttc), 0) AS ca_12m,
                   COUNT(i.id) AS nb_factures
            FROM clients c
            LEFT JOIN invoices i ON i.client_id = c.id
                AND i.cabinet_id = c.cabinet_id
                AND i.type = 'facture'
                AND i.status != 'annulee'
                AND i.deleted_at IS NULL
                AND i.date_emission >= ?
            WHERE c.cabinet_id = ? AND c.deleted_at IS NULL
            GROUP BY c.id
            HAVING ca_12m > 0
            ORDER BY ca_12m DESC
            LIMIT ?
        ");
        $stmt->execute([$since, $cabinetId, $limit]);
        return $stmt->fetchAll();
    }

    /**
     * Tendance mensuelle des 6 derniers mois pour sparkline.
     * Utile pour visualiser l'évolution des encours impayés.
     *
     * @return array  [['label' => 'Nov', 'amount' => 12345.0, 'count' => 3], ...]
     */
    public static function getMonthlyTrend(string $type = 'encaisse', int $months = 6): array
    {
        $cabinetId = currentCabinetId();
        if (!$cabinetId) return [];
        $db = Database::getInstance();

        $result = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $monthStart = date('Y-m-01', strtotime("-$i months"));
            $monthEnd = date('Y-m-t', strtotime("-$i months"));
            $monthLabel = self::moisFr((int)date('n', strtotime("-$i months"))); // ex: "Mars"
            $monthShort = mb_substr($monthLabel, 0, 3);

            if ($type === 'encaisse') {
                // Encaissé du mois
                $stmt = $db->prepare("
                    SELECT COALESCE(SUM(amount), 0) AS amount, COUNT(*) AS nb
                    FROM payments WHERE cabinet_id = ? AND date BETWEEN ? AND ?
                ");
                $stmt->execute([$cabinetId, $monthStart, $monthEnd]);
            } elseif ($type === 'facture') {
                // Facturé du mois
                $stmt = $db->prepare("
                    SELECT COALESCE(SUM(total_ttc), 0) AS amount, COUNT(*) AS nb
                    FROM invoices WHERE cabinet_id = ? AND type = 'facture'
                      AND status != 'annulee' AND deleted_at IS NULL
                      AND date_emission BETWEEN ? AND ?
                ");
                $stmt->execute([$cabinetId, $monthStart, $monthEnd]);
            } else {
                // type 'outstanding' : encours à fin de mois (factures émises avant fin mois - paiements avant fin mois)
                $stmt = $db->prepare("
                    SELECT
                        COALESCE(SUM(i.total_ttc), 0)
                        - COALESCE((SELECT SUM(p.amount) FROM payments p
                                    JOIN invoices ii ON ii.id = p.invoice_id
                                    WHERE p.cabinet_id = ? AND ii.cabinet_id = ?
                                      AND p.date <= ? AND ii.deleted_at IS NULL), 0)
                        AS amount,
                        COUNT(*) AS nb
                    FROM invoices i
                    WHERE i.cabinet_id = ? AND i.type = 'facture' AND i.status != 'annulee'
                      AND i.deleted_at IS NULL AND i.date_emission <= ?
                ");
                $stmt->execute([$cabinetId, $cabinetId, $monthEnd, $cabinetId, $monthEnd]);
            }
            $row = $stmt->fetch() ?: ['amount' => 0, 'nb' => 0];

            $result[] = [
                'label'  => $monthShort,
                'full'   => $monthLabel . ' ' . date('Y', strtotime($monthStart)),
                'amount' => max(0, (float)$row['amount']),
                'count'  => (int)$row['nb'],
            ];
        }
        return $result;
    }

    /**
     * Score global de santé : 0 (mauvaise) à 100 (excellente)
     * Calcul rapide pour affichage en gros sur dashboard
     */
    public static function getHealthScore(): array
    {
        $score = 100;
        $alerts = [];

        $cashflow = self::getCashflow();
        $outstanding = self::getOutstandingInvoices();
        $overdue = self::getOverduePeriods();
        $pending = self::getPendingSaisies();

        // Pénalités
        if ($cashflow['variation_pct'] < -20) {
            $score -= 15;
            $alerts[] = 'Trésorerie en chute (-' . abs($cashflow['variation_pct']) . '% vs mois dernier)';
        }
        if ($outstanding['dso_days'] > 30) {
            $score -= 10;
            $alerts[] = 'DSO élevé (' . $outstanding['dso_days'] . ' jours de retard moyen)';
        }
        if ($overdue['overdue_count'] > 0) {
            $score -= min(30, $overdue['overdue_count'] * 3);
            $alerts[] = $overdue['overdue_count'] . ' période(s) en retard !';
        }
        if ($overdue['soon_count'] > 5) {
            $score -= 5;
            $alerts[] = $overdue['soon_count'] . ' échéances dans 7 jours';
        }
        if ($pending['count'] > 10) {
            $score -= 5;
            $alerts[] = $pending['count'] . ' saisies en attente de validation';
        }

        $score = max(0, $score);

        // Niveau qualitatif
        if ($score >= 85)      { $level = 'excellent'; $color = '#16a34a'; $label = '🟢 Excellente'; }
        elseif ($score >= 70)  { $level = 'good';      $color = '#84cc16'; $label = '🟢 Bonne'; }
        elseif ($score >= 55)  { $level = 'medium';    $color = '#eab308'; $label = '🟡 À surveiller'; }
        elseif ($score >= 35)  { $level = 'risky';     $color = '#f97316'; $label = '🟠 Risquée'; }
        else                   { $level = 'critical';  $color = '#dc2626'; $label = '🔴 Critique'; }

        return [
            'score'  => $score,
            'level'  => $level,
            'color'  => $color,
            'label'  => $label,
            'alerts' => $alerts,
        ];
    }

    // ============================================================
    // HELPERS PRIVÉS
    // ============================================================

    private static function emptyCashflow(): array
    {
        return ['encaisse_mtd' => 0, 'facture_mtd' => 0, 'encaisse_prev' => 0, 'variation_pct' => 0, 'currency' => 'MAD', 'month_label' => '', 'prev_label' => ''];
    }

    private static function emptyOutstanding(): array
    {
        return [
            'count' => 0, 'total_amount' => 0, 'dso_days' => 0,
            'breakdown' => [], 'currency' => 'MAD',
        ];
    }

    private static function formatPeriodRow(array $r): array
    {
        $voletLabels = ['tva' => '💰 TVA', 'bilan' => '📊 Bilan', 'social' => '👥 Social', 'autre' => '📁 Mission'];
        $voletLabel = $voletLabels[$r['volet']] ?? ucfirst((string)$r['volet']);
        $year = (int)($r['year'] ?? 0);
        $month = (int)($r['month'] ?? 0);
        $quarter = (int)($r['quarter'] ?? 0);
        $freq = (string)($r['frequency'] ?? '');

        if ($freq === 'monthly' && $month > 0) {
            $label = $voletLabel . ' ' . self::moisFr($month) . ' ' . $year;
        } elseif ($freq === 'quarterly' && $quarter > 0) {
            $label = $voletLabel . ' T' . $quarter . ' ' . $year;
        } else {
            $label = $voletLabel . ' ' . $year;
        }

        return [
            'id'             => (int)$r['id'],
            'label'          => $label,
            'dossier_ref'    => (string)($r['dossier_ref'] ?? ''),
            'dossier_label'  => (string)($r['dossier_label'] ?? ''),
            'client_name'    => (string)($r['client_name'] ?? ''),
            'deadline'       => (string)($r['deadline'] ?? ''),
            'days_late'      => (int)($r['days_late'] ?? 0),
            'days_remaining' => (int)($r['days_remaining'] ?? 0),
        ];
    }

    private static function workloadLevel(int $total): string
    {
        if ($total >= 15) return 'high';
        if ($total >= 8)  return 'medium';
        return 'low';
    }

    private static function moisFr(int $m): string
    {
        $mois = ['', 'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];
        return $mois[$m] ?? '';
    }
}
