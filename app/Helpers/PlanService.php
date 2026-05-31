<?php
/**
 * CabExpert — Service de gestion des Plans (Lot 1 refonte).
 *
 * Centralise :
 *  - CRUD plans
 *  - Encodage/décodage features + sub_features (JSON)
 *  - Statistiques par plan (nb cabinets, MRR, ARR)
 *  - Historique (audit)
 *  - Validation cohérence
 */

class PlanService
{
    /** Quotas standardisés (alignés avec CabinetOverrideService) */
    public const QUOTAS = [
        'max_users'          => ['label' => 'Utilisateurs',           'icon' => '👥', 'unit' => '',       'group' => 'Capacité'],
        'max_storage_mb'     => ['label' => 'Stockage',                'icon' => '💾', 'unit' => 'Mo',     'group' => 'Capacité'],
        'max_clients'        => ['label' => 'Clients',                 'icon' => '🏢', 'unit' => '',       'group' => 'Capacité'],
        'max_invoices_month' => ['label' => 'Factures / mois',         'icon' => '🧾', 'unit' => '/mois',  'group' => 'Volume mensuel'],
        'max_emails_month'   => ['label' => 'Emails envoyés / mois',   'icon' => '✉️', 'unit' => '/mois',  'group' => 'Volume mensuel'],
        'max_ai_extractions' => ['label' => 'Extractions IA / mois',   'icon' => '🤖', 'unit' => '/mois',  'group' => 'Volume mensuel'],
    ];

    /** Couleurs disponibles pour un plan */
    public const COLORS = [
        'navy'   => ['label' => 'Marine',  'hex' => '#1e3a8a'],
        'gold'   => ['label' => 'Or',      'hex' => '#d4af37'],
        'green'  => ['label' => 'Vert',    'hex' => '#16a34a'],
        'purple' => ['label' => 'Violet',  'hex' => '#a855f7'],
        'blue'   => ['label' => 'Bleu',    'hex' => '#3b82f6'],
        'red'    => ['label' => 'Rouge',   'hex' => '#dc2626'],
        'gray'   => ['label' => 'Gris',    'hex' => '#64748b'],
        'teal'   => ['label' => 'Sarcelle','hex' => '#0d9488'],
    ];

    /** Badges autorisés (NULL ou clé ci-dessous) */
    public const BADGES = [
        'Populaire'    => '#16a34a',
        'Recommandé'   => '#1e3a8a',
        'Le + vendu'   => '#d4af37',
        'Nouveau'      => '#a855f7',
        'Économique'   => '#3b82f6',
    ];

    // =========================================================================
    //  CRUD
    // =========================================================================

    public static function all(bool $includeInactive = true): array
    {
        $db = Database::getInstance();
        $where = $includeInactive ? '' : 'WHERE is_active = 1';
        $rows = $db->query("SELECT * FROM subscription_plans $where ORDER BY display_order ASC, price_monthly ASC")->fetchAll();
        foreach ($rows as &$r) {
            $r = self::hydrate($r);
        }
        return $rows;
    }

    public static function find(int $id): ?array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM subscription_plans WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ? self::hydrate($row) : null;
    }

    public static function findBySlug(string $slug): ?array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM subscription_plans WHERE slug = ?");
        $stmt->execute([$slug]);
        $row = $stmt->fetch();
        return $row ? self::hydrate($row) : null;
    }

    /**
     * Hydrate un plan : décode JSON, ajoute compteurs, formate.
     */
    public static function hydrate(array $row): array
    {
        $row['features_array']  = self::decodeFeatures($row['features'] ?? null);
        $row['sub_features_array'] = self::decodeFeatures($row['sub_features'] ?? null);
        $row['cabinets_count']  = self::cabinetsCount((string)$row['slug']);
        $row['active_count']    = self::cabinetsCount((string)$row['slug'], 'active');
        $row['mrr']             = (float)$row['price_monthly'] * (int)$row['active_count'];
        $row['arr']             = $row['mrr'] * 12;
        $row['yearly_savings']  = (float)$row['price_monthly'] * 12 - (float)$row['price_yearly'];
        $row['yearly_savings_pct'] = ((float)$row['price_monthly'] * 12) > 0
            ? round($row['yearly_savings'] * 100 / ((float)$row['price_monthly'] * 12), 1)
            : 0;
        return $row;
    }

    public static function cabinetsCount(string $slug, ?string $status = null): int
    {
        $db = Database::getInstance();
        if ($status !== null) {
            $stmt = $db->prepare("SELECT COUNT(*) FROM cabinets WHERE plan = ? AND status = ? AND deleted_at IS NULL");
            $stmt->execute([$slug, $status]);
        } else {
            $stmt = $db->prepare("SELECT COUNT(*) FROM cabinets WHERE plan = ? AND deleted_at IS NULL");
            $stmt->execute([$slug]);
        }
        return (int)$stmt->fetchColumn();
    }

    /**
     * Crée un nouveau plan. Retourne l'ID créé ou null.
     */
    public static function create(array $data, ?int $triggeredBy = null): ?int
    {
        $db = Database::getInstance();

        $slug = self::sanitizeSlug((string)($data['slug'] ?? $data['name'] ?? 'plan'));
        if (self::findBySlug($slug)) {
            return null;
        }

        $stmt = $db->prepare("
            INSERT INTO subscription_plans
                (name, slug, description, price_monthly, price_yearly,
                 max_users, max_storage_mb, max_clients, max_invoices_month,
                 max_emails_month, max_ai_extractions, trial_days,
                 features, sub_features, badge, color, display_order, is_public, is_active,
                 created_at, updated_at)
            VALUES (?,?,?,?,?, ?,?,?,?, ?,?,?, ?,?,?,?,?,?,?, NOW(), NOW())
        ");
        $stmt->execute([
            (string)($data['name'] ?? 'Nouveau plan'),
            $slug,
            (string)($data['description'] ?? ''),
            (float)($data['price_monthly'] ?? 0),
            (float)($data['price_yearly'] ?? 0),
            (int)($data['max_users'] ?? 5),
            (int)($data['max_storage_mb'] ?? 1000),
            (int)($data['max_clients'] ?? 100),
            (int)($data['max_invoices_month'] ?? 200),
            (int)($data['max_emails_month'] ?? 1000),
            (int)($data['max_ai_extractions'] ?? 50),
            (int)($data['trial_days'] ?? 0),
            json_encode($data['features'] ?? new stdClass(), JSON_UNESCAPED_UNICODE),
            json_encode($data['sub_features'] ?? new stdClass(), JSON_UNESCAPED_UNICODE),
            !empty($data['badge']) ? (string)$data['badge'] : null,
            (string)($data['color'] ?? 'navy'),
            (int)($data['display_order'] ?? 99),
            !empty($data['is_public']) ? 1 : 0,
            !empty($data['is_active']) ? 1 : 0,
        ]);
        $id = (int)$db->lastInsertId();
        self::audit($id, 'created', null, null, $slug, $triggeredBy, 'Plan créé');
        return $id;
    }

    public static function update(int $id, array $data, ?int $triggeredBy = null): bool
    {
        $db = Database::getInstance();
        $current = self::find($id);
        if (!$current) return false;

        // Slug non modifiable après création (référencé dans cabinets.plan)
        $stmt = $db->prepare("
            UPDATE subscription_plans SET
                name = ?, description = ?,
                price_monthly = ?, price_yearly = ?,
                max_users = ?, max_storage_mb = ?, max_clients = ?,
                max_invoices_month = ?, max_emails_month = ?, max_ai_extractions = ?,
                trial_days = ?,
                features = ?, sub_features = ?,
                badge = ?, color = ?, display_order = ?, is_public = ?, is_active = ?,
                updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([
            (string)($data['name'] ?? $current['name']),
            (string)($data['description'] ?? $current['description'] ?? ''),
            (float)($data['price_monthly']  ?? $current['price_monthly']),
            (float)($data['price_yearly']   ?? $current['price_yearly']),
            (int)($data['max_users']        ?? $current['max_users']),
            (int)($data['max_storage_mb']   ?? $current['max_storage_mb']),
            (int)($data['max_clients']      ?? $current['max_clients']),
            (int)($data['max_invoices_month'] ?? $current['max_invoices_month']),
            (int)($data['max_emails_month']   ?? $current['max_emails_month']),
            (int)($data['max_ai_extractions'] ?? $current['max_ai_extractions']),
            (int)($data['trial_days']       ?? $current['trial_days']),
            json_encode($data['features']     ?? $current['features_array'],     JSON_UNESCAPED_UNICODE),
            json_encode($data['sub_features'] ?? $current['sub_features_array'], JSON_UNESCAPED_UNICODE),
            !empty($data['badge'])    ? (string)$data['badge']    : null,
            (string)($data['color']   ?? $current['color']),
            (int)($data['display_order'] ?? $current['display_order']),
            !empty($data['is_public']) ? 1 : 0,
            !empty($data['is_active']) ? 1 : 0,
            $id,
        ]);

        // Détection des changements significatifs pour audit
        $changes = [];
        foreach (['name','price_monthly','price_yearly','max_users','is_active','badge'] as $field) {
            $old = $current[$field] ?? '';
            $new = $data[$field] ?? $old;
            if ((string)$old !== (string)$new) {
                $changes[] = ['field' => $field, 'old' => $old, 'new' => $new];
            }
        }
        foreach ($changes as $c) {
            self::audit($id, 'updated', $c['field'], (string)$c['old'], (string)$c['new'], $triggeredBy);
        }
        if (empty($changes)) {
            self::audit($id, 'updated', null, null, null, $triggeredBy, 'Mise à jour mineure');
        }
        return true;
    }

    /**
     * Soft delete : si des cabinets sont rattachés, on désactive seulement.
     * Sinon suppression réelle.
     */
    public static function delete(int $id, ?int $triggeredBy = null): array
    {
        $plan = self::find($id);
        if (!$plan) return ['deleted' => false, 'message' => 'Plan introuvable'];

        $count = self::cabinetsCount((string)$plan['slug']);
        $db = Database::getInstance();

        if ($count > 0) {
            $db->prepare("UPDATE subscription_plans SET is_active = 0, is_public = 0, updated_at = NOW() WHERE id = ?")->execute([$id]);
            self::audit($id, 'deactivated', null, null, null, $triggeredBy, "Plan désactivé ($count cabinet(s) rattaché(s))");
            return ['deleted' => false, 'deactivated' => true, 'cabinets_count' => $count];
        }

        $db->prepare("DELETE FROM subscription_plans WHERE id = ?")->execute([$id]);
        self::audit($id, 'deleted', null, $plan['slug'], null, $triggeredBy);
        return ['deleted' => true];
    }

    public static function toggleActive(int $id, ?int $triggeredBy = null): bool
    {
        $plan = self::find($id);
        if (!$plan) return false;
        $newState = $plan['is_active'] ? 0 : 1;
        $db = Database::getInstance();
        $db->prepare("UPDATE subscription_plans SET is_active = ?, updated_at = NOW() WHERE id = ?")
           ->execute([$newState, $id]);
        self::audit($id, $newState ? 'activated' : 'deactivated', null, null, null, $triggeredBy);
        return true;
    }

    /**
     * Duplique un plan. Le slug est suffixé par "-copie".
     */
    public static function duplicate(int $id, ?int $triggeredBy = null): ?int
    {
        $src = self::find($id);
        if (!$src) return null;

        $newSlug = $src['slug'] . '-copie';
        $i = 2;
        while (self::findBySlug($newSlug)) {
            $newSlug = $src['slug'] . '-copie-' . $i;
            $i++;
        }

        $newId = self::create([
            'name'                => $src['name'] . ' (copie)',
            'slug'                => $newSlug,
            'description'         => $src['description'] ?? '',
            'price_monthly'       => $src['price_monthly'],
            'price_yearly'        => $src['price_yearly'],
            'max_users'           => $src['max_users'],
            'max_storage_mb'      => $src['max_storage_mb'],
            'max_clients'         => $src['max_clients'],
            'max_invoices_month'  => $src['max_invoices_month'],
            'max_emails_month'    => $src['max_emails_month'],
            'max_ai_extractions'  => $src['max_ai_extractions'],
            'trial_days'          => $src['trial_days'],
            'features'            => $src['features_array'],
            'sub_features'        => $src['sub_features_array'],
            'badge'               => null, // on ne reconduit pas le badge
            'color'               => $src['color'],
            'display_order'       => 99,
            'is_public'           => 0,    // copie privée par défaut
            'is_active'           => 0,    // copie inactive par défaut
        ], $triggeredBy);

        if ($newId) {
            self::audit($newId, 'duplicated', null, $src['slug'], $newSlug, $triggeredBy, 'Dupliqué depuis ' . $src['name']);
        }
        return $newId;
    }

    public static function reorder(array $orderedIds, ?int $triggeredBy = null): void
    {
        $db = Database::getInstance();
        foreach ($orderedIds as $i => $id) {
            $db->prepare("UPDATE subscription_plans SET display_order = ? WHERE id = ?")
               ->execute([$i + 1, (int)$id]);
        }
        self::audit(0, 'reordered', null, null, json_encode($orderedIds), $triggeredBy);
    }

    // =========================================================================
    //  STATISTIQUES
    // =========================================================================

    /**
     * Stats globales : MRR / ARR / nb plans / nb cabinets.
     */
    public static function globalStats(): array
    {
        $plans = self::all(true);
        $mrr = 0.0; $totalCabinets = 0; $activePlans = 0;
        foreach ($plans as $p) {
            $mrr += (float)$p['mrr'];
            $totalCabinets += (int)$p['cabinets_count'];
            if (!empty($p['is_active'])) $activePlans++;
        }
        return [
            'plans_count'   => count($plans),
            'plans_active'  => $activePlans,
            'mrr_total'     => $mrr,
            'arr_total'     => $mrr * 12,
            'cabinets_total'=> $totalCabinets,
        ];
    }

    /**
     * Renvoie pour chaque plan : cabinets par statut.
     */
    public static function statusBreakdown(): array
    {
        $db = Database::getInstance();
        $stmt = $db->query("
            SELECT plan AS slug, status, COUNT(*) AS nb
            FROM cabinets WHERE deleted_at IS NULL
            GROUP BY plan, status
        ");
        $out = [];
        foreach ($stmt->fetchAll() as $r) {
            $out[(string)$r['slug']][(string)$r['status']] = (int)$r['nb'];
        }
        return $out;
    }

    /**
     * Liste des cabinets pour un plan donné.
     */
    public static function cabinetsForPlan(string $slug, int $limit = 100): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT id, name, email, status, created_at,
                   trial_ends_at, subscription_ends_at
            FROM cabinets
            WHERE plan = ? AND deleted_at IS NULL
            ORDER BY name ASC
            LIMIT ?
        ");
        $stmt->bindValue(1, $slug);
        $stmt->bindValue(2, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Évolution mensuelle des souscriptions par plan (12 mois).
     */
    public static function subscriptionsTrendByPlan(int $months = 12): array
    {
        $db = Database::getInstance();
        try {
            $stmt = $db->query("
                SELECT plan AS slug,
                       DATE_FORMAT(created_at, '%Y-%m') AS ym,
                       COUNT(*) AS nb
                FROM cabinets
                WHERE deleted_at IS NULL
                  AND created_at >= DATE_SUB(CURDATE(), INTERVAL $months MONTH)
                GROUP BY plan, ym
                ORDER BY ym ASC
            ");
            return $stmt->fetchAll() ?: [];
        } catch (\Throwable $e) { return []; }
    }

    /**
     * Tendance souscriptions complète : pour chaque mois et chaque plan,
     * retourne le nombre cumulé. Format : ['ym' => 'YYYY-MM', 'plans' => ['slug' => count]]
     */
    public static function subscriptionsTrendMatrix(int $months = 12): array
    {
        $rows = self::subscriptionsTrendByPlan($months);
        $byMonth = [];
        foreach ($rows as $r) {
            $byMonth[$r['ym']][$r['slug']] = (int)$r['nb'];
        }
        $points = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $ts = strtotime("-{$i} months");
            $ym = date('Y-m', $ts);
            $points[] = [
                'ym'          => $ym,
                'month_label' => self::frenchMonthShort((int)date('n', $ts)),
                'plans'       => $byMonth[$ym] ?? [],
                'total'       => array_sum($byMonth[$ym] ?? []),
            ];
        }
        return $points;
    }

    /**
     * Ratio conversion essai → actif par plan.
     * Ratio = nb cabinets actifs / (nb actifs + nb trials + nb expired)
     */
    public static function conversionRates(): array
    {
        $breakdown = self::statusBreakdown();
        $rates = [];
        foreach ($breakdown as $slug => $statuses) {
            $active  = (int)($statuses['active']  ?? 0);
            $trial   = (int)($statuses['trial']   ?? 0);
            $expired = (int)($statuses['expired'] ?? 0);
            $total = $active + $trial + $expired;
            $rates[$slug] = [
                'active'  => $active,
                'trial'   => $trial,
                'expired' => $expired,
                'total'   => $total,
                'rate'    => $total > 0 ? round($active * 100 / $total, 1) : 0,
            ];
        }
        return $rates;
    }

    /**
     * MRR & ARR par plan, triés par MRR DESC.
     */
    public static function mrrByPlan(): array
    {
        $plans = self::all(true);
        usort($plans, fn($a, $b) => $b['mrr'] <=> $a['mrr']);
        return array_map(fn($p) => [
            'id'        => (int)$p['id'],
            'name'      => $p['name'],
            'slug'      => $p['slug'],
            'color'     => $p['color'],
            'price_m'   => (float)$p['price_monthly'],
            'cabinets'  => (int)$p['active_count'],
            'mrr'       => (float)$p['mrr'],
            'arr'       => (float)$p['arr'],
        ], $plans);
    }

    /**
     * Renvoie le mois français court (Jan, Fév, Mar...).
     */
    public static function frenchMonthShort(int $m): string
    {
        $mois = ['', 'Jan','Fév','Mar','Avr','Mai','Juin','Juil','Août','Sep','Oct','Nov','Déc'];
        return $mois[$m] ?? '';
    }

    // =========================================================================
    //  AUDIT
    // =========================================================================

    public static function audit(int $planId, string $event, ?string $field = null, ?string $oldValue = null, ?string $newValue = null, ?int $triggeredBy = null, ?string $notes = null): void
    {
        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("
                INSERT INTO subscription_plans_audit
                    (plan_id, event_type, field_changed, old_value, new_value, triggered_by, notes, created_at)
                VALUES (?,?,?,?,?,?,?,NOW())
            ");
            $stmt->execute([$planId, $event, $field, $oldValue, $newValue, $triggeredBy, $notes]);
        } catch (\Throwable $e) {
            // table peut ne pas exister encore - ignorer silencieusement
        }
    }

    public static function recentAudit(int $limit = 50, ?int $planId = null): array
    {
        $db = Database::getInstance();
        try {
            if ($planId) {
                $stmt = $db->prepare("
                    SELECT a.*, sp.name AS plan_name, sp.slug AS plan_slug,
                           u.email AS user_email,
                           CONCAT(COALESCE(u.first_name,''),' ',COALESCE(u.last_name,'')) AS user_name
                    FROM subscription_plans_audit a
                    LEFT JOIN subscription_plans sp ON sp.id = a.plan_id
                    LEFT JOIN users u ON u.id = a.triggered_by
                    WHERE a.plan_id = ?
                    ORDER BY a.created_at DESC LIMIT ?
                ");
                $stmt->bindValue(1, $planId, PDO::PARAM_INT);
                $stmt->bindValue(2, $limit, PDO::PARAM_INT);
            } else {
                $stmt = $db->prepare("
                    SELECT a.*, sp.name AS plan_name, sp.slug AS plan_slug,
                           u.email AS user_email,
                           CONCAT(COALESCE(u.first_name,''),' ',COALESCE(u.last_name,'')) AS user_name
                    FROM subscription_plans_audit a
                    LEFT JOIN subscription_plans sp ON sp.id = a.plan_id
                    LEFT JOIN users u ON u.id = a.triggered_by
                    ORDER BY a.created_at DESC LIMIT ?
                ");
                $stmt->bindValue(1, $limit, PDO::PARAM_INT);
            }
            $stmt->execute();
            return $stmt->fetchAll() ?: [];
        } catch (\Throwable $e) { return []; }
    }

    // =========================================================================
    //  HELPERS PRIVÉS
    // =========================================================================

    public static function decodeFeatures($json): array
    {
        if (is_array($json)) return $json;
        if (is_string($json) && $json !== '') {
            $d = json_decode($json, true);
            return is_array($d) ? $d : [];
        }
        return [];
    }

    public static function sanitizeSlug(string $s): string
    {
        $s = mb_strtolower(trim($s));
        $s = preg_replace('/[^a-z0-9\-]+/i', '-', $s);
        $s = preg_replace('/-+/', '-', $s);
        return trim($s, '-') ?: 'plan';
    }

    /**
     * Renvoie le catalogue des modules organisé par catégorie.
     * Si CabinetModuleCatalog existe, l'utilise. Sinon fallback sur l'ancien.
     */
    public static function moduleCatalog(): array
    {
        if (class_exists('CabinetModuleCatalog')) {
            $catalog = CabinetModuleCatalog::all();
            $byCategory = [];
            foreach ($catalog as $key => $m) {
                $cat = $m['category'] ?? 'Autres';
                $byCategory[$cat][$key] = $m;
            }
            // Tri catégories
            $order = ['Production', 'Commercial', 'Pilotage', 'Interne', 'Technique', 'Autres'];
            uksort($byCategory, function($a, $b) use ($order) {
                $ia = array_search($a, $order); if ($ia === false) $ia = 99;
                $ib = array_search($b, $order); if ($ib === false) $ib = 99;
                return $ia <=> $ib;
            });
            return $byCategory;
        }
        // Fallback : 17 features dans une seule catégorie
        $legacy = [
            'dossiers'       => 'Dossiers clients',
            'missions'       => 'Missions',
            'taches'         => 'Tâches',
            'timesheet'      => 'Timesheet',
            'facturation'    => 'Facturation',
            'ged'            => 'GED',
            'calendrier'     => 'Calendrier fiscal',
            'crm'            => 'CRM',
            'rh'             => 'RH & Congés',
            'portail'        => 'Portail client',
            'signatures'     => 'Signatures',
            'workflow'       => 'Workflow',
            'rentabilite'    => 'Rentabilité',
            'automatisation' => 'Automatisation',
            'api'            => 'API REST',
            'exports'        => 'Exports',
            'sauvegardes'    => 'Sauvegardes',
        ];
        $items = [];
        foreach ($legacy as $k => $l) {
            $items[$k] = [
                'label' => $l,
                'icon'  => '⚙️',
                'category' => 'Modules',
                'submodules' => [],
            ];
        }
        return ['Modules' => $items];
    }
}
