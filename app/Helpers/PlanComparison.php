<?php
/**
 * CabExpert — Helper de comparaison et statistiques avancées des plans.
 * Utilisé par les onglets Comparateur, Statistiques et Historique.
 */

class PlanComparison
{
    /**
     * Construit la matrice de comparaison.
     *
     * Retourne :
     *  [
     *    'plans'  => array de plans hydratés,
     *    'rows'   => array de lignes pour le tableau, chacune contenant :
     *                ['type' => 'header'|'price'|'quota'|'module'|'submodule',
     *                 'label' => '...', 'icon' => '...', 'category' => '...',
     *                 'values' => [planId => valeur affichable + booléen "active"]
     *                ]
     *  ]
     */
    public static function buildMatrix(array $plans, array $catalog, array $quotas): array
    {
        $rows = [];

        // Section TARIFICATION
        $rows[] = ['type' => 'section', 'label' => '💰 Tarification'];
        $rows[] = self::priceRow($plans, 'price_monthly', 'Prix mensuel', '/mois');
        $rows[] = self::priceRow($plans, 'price_yearly',  'Prix annuel',  '/an');
        $rows[] = self::trialRow($plans);
        $rows[] = self::yearlySavingsRow($plans);

        // Section QUOTAS
        $rows[] = ['type' => 'section', 'label' => '📊 Quotas & limites'];
        foreach ($quotas as $qkey => $qmeta) {
            $values = [];
            foreach ($plans as $p) {
                $val = (int)($p[$qkey] ?? 0);
                $values[(int)$p['id']] = [
                    'display' => $val >= 99999 ? '∞' : number_format($val, 0, ',', ' ') . ' ' . trim((string)$qmeta['unit']),
                    'raw'     => $val,
                    'active'  => $val > 0,
                ];
            }
            $rows[] = [
                'type'   => 'quota',
                'label'  => $qmeta['label'],
                'icon'   => $qmeta['icon'],
                'values' => $values,
            ];
        }

        // Section MODULES (par catégorie)
        foreach ($catalog as $catName => $catModules) {
            $rows[] = ['type' => 'section', 'label' => '📦 ' . $catName];
            foreach ($catModules as $mSlug => $mod) {
                $values = [];
                foreach ($plans as $p) {
                    $on = !empty($p['features_array'][$mSlug]);
                    $values[(int)$p['id']] = [
                        'display' => $on ? '✓' : '✕',
                        'raw'     => $on ? 1 : 0,
                        'active'  => $on,
                    ];
                }
                $rows[] = [
                    'type'    => 'module',
                    'label'   => $mod['label'] ?? $mSlug,
                    'icon'    => $mod['icon'] ?? '⚙️',
                    'desc'    => $mod['description'] ?? '',
                    'mod_key' => $mSlug,
                    'values'  => $values,
                ];

                // Sous-modules
                if (!empty($mod['submodules'])) {
                    foreach ($mod['submodules'] as $subKey => $sub) {
                        $subValues = [];
                        foreach ($plans as $p) {
                            $on = !empty($p['sub_features_array'][$subKey]);
                            $subValues[(int)$p['id']] = [
                                'display' => $on ? '✓' : '✕',
                                'raw'     => $on ? 1 : 0,
                                'active'  => $on,
                            ];
                        }
                        $rows[] = [
                            'type'    => 'submodule',
                            'label'   => $sub['label'] ?? $subKey,
                            'mod_key' => $mSlug,
                            'sub_key' => $subKey,
                            'values'  => $subValues,
                        ];
                    }
                }
            }
        }

        return ['plans' => $plans, 'rows' => $rows];
    }

    /**
     * Détecte si une ligne contient des différences entre les plans (utile pour mode diff).
     */
    public static function hasDiff(array $row): bool
    {
        if (empty($row['values'])) return false;
        $first = null;
        foreach ($row['values'] as $v) {
            if ($first === null) {
                $first = $v['raw'];
                continue;
            }
            if ((string)$first !== (string)$v['raw']) return true;
        }
        return false;
    }

    private static function priceRow(array $plans, string $field, string $label, string $unit): array
    {
        $values = [];
        foreach ($plans as $p) {
            $values[(int)$p['id']] = [
                'display' => formatMoney((float)$p[$field]) . ' ' . $unit,
                'raw'     => (float)$p[$field],
                'active'  => (float)$p[$field] > 0,
            ];
        }
        return ['type' => 'price', 'label' => $label, 'icon' => '💰', 'values' => $values];
    }

    private static function trialRow(array $plans): array
    {
        $values = [];
        foreach ($plans as $p) {
            $d = (int)($p['trial_days'] ?? 0);
            $values[(int)$p['id']] = [
                'display' => $d > 0 ? $d . ' jours' : '—',
                'raw'     => $d,
                'active'  => $d > 0,
            ];
        }
        return ['type' => 'trial', 'label' => 'Essai gratuit', 'icon' => '🎁', 'values' => $values];
    }

    private static function yearlySavingsRow(array $plans): array
    {
        $values = [];
        foreach ($plans as $p) {
            $pct = (float)($p['yearly_savings_pct'] ?? 0);
            $values[(int)$p['id']] = [
                'display' => $pct > 0 ? '−' . number_format($pct, 1, ',', ' ') . '%' : '—',
                'raw'     => $pct,
                'active'  => $pct > 0,
            ];
        }
        return ['type' => 'savings', 'label' => 'Économie annuelle', 'icon' => '💸', 'values' => $values];
    }

    // =========================================================================
    //  STATISTIQUES AVANCÉES
    // =========================================================================

    /**
     * Évolution mensuelle des souscriptions par plan, sur N mois.
     * Retourne un tableau pour graphique stacked.
     */
    public static function monthlyTrend(int $months = 12): array
    {
        $db = Database::getInstance();
        $plans = PlanService::all(true);

        // Initialiser les buckets [yyyy-mm => [planId => 0]]
        $buckets = [];
        $monthLabels = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $ts = strtotime("-{$i} months");
            $ym = date('Y-m', $ts);
            $monthLabels[$ym] = self::frenchMonthShort((int)date('n', $ts));
            $buckets[$ym] = [];
            foreach ($plans as $p) $buckets[$ym][(int)$p['id']] = 0;
        }

        try {
            $stmt = $db->prepare("
                SELECT c.plan AS slug,
                       DATE_FORMAT(c.created_at, '%Y-%m') AS ym,
                       COUNT(*) AS nb
                FROM cabinets c
                WHERE c.deleted_at IS NULL
                  AND c.created_at >= DATE_SUB(CURDATE(), INTERVAL ? MONTH)
                GROUP BY c.plan, ym
            ");
            $stmt->bindValue(1, $months, PDO::PARAM_INT);
            $stmt->execute();
            $rows = $stmt->fetchAll() ?: [];
        } catch (\Throwable $e) {
            $rows = [];
        }

        // Indexer plan slug → id
        $slugToId = [];
        foreach ($plans as $p) $slugToId[$p['slug']] = (int)$p['id'];

        foreach ($rows as $r) {
            $ym = (string)$r['ym'];
            $pid = $slugToId[$r['slug']] ?? null;
            if ($pid === null || !isset($buckets[$ym])) continue;
            $buckets[$ym][$pid] = (int)$r['nb'];
        }

        return [
            'plans'        => $plans,
            'months'       => $monthLabels,
            'data'         => $buckets,
        ];
    }

    /**
     * Taux de conversion essai → payant par plan.
     * Retourne pour chaque plan le nb de cabinets passés du statut 'trial' à 'active'.
     */
    public static function conversionRates(): array
    {
        $db = Database::getInstance();
        $rates = [];

        try {
            // Plans avec leur cabinets totaux et actifs
            $stmt = $db->query("
                SELECT
                    sp.id, sp.slug, sp.name,
                    COUNT(DISTINCT c.id) AS total,
                    COUNT(DISTINCT CASE WHEN c.status = 'active' THEN c.id END) AS active_count,
                    COUNT(DISTINCT CASE WHEN c.status = 'trial'  THEN c.id END) AS trial_count,
                    COUNT(DISTINCT CASE WHEN c.status IN ('expired','suspended') THEN c.id END) AS lost_count
                FROM subscription_plans sp
                LEFT JOIN cabinets c ON c.plan = sp.slug AND c.deleted_at IS NULL
                GROUP BY sp.id, sp.slug, sp.name
                ORDER BY sp.display_order ASC
            ");
            foreach ($stmt->fetchAll() as $r) {
                $total = (int)$r['total'];
                $active = (int)$r['active_count'];
                $trial = (int)$r['trial_count'];
                $lost = (int)$r['lost_count'];

                $rates[] = [
                    'id'            => (int)$r['id'],
                    'slug'          => (string)$r['slug'],
                    'name'          => (string)$r['name'],
                    'total'         => $total,
                    'active'        => $active,
                    'trial'         => $trial,
                    'lost'          => $lost,
                    'conversion_pct'=> $total > 0 ? round($active * 100 / $total, 1) : 0,
                    'churn_pct'     => $total > 0 ? round($lost * 100 / $total, 1) : 0,
                ];
            }
        } catch (\Throwable $e) {}

        return $rates;
    }

    /**
     * MRR par plan + part en %.
     */
    public static function mrrByPlan(): array
    {
        $plans = PlanService::all(true);
        $totalMrr = 0.0;
        foreach ($plans as $p) $totalMrr += (float)$p['mrr'];

        $out = [];
        foreach ($plans as $p) {
            $out[] = [
                'id'        => (int)$p['id'],
                'name'      => (string)$p['name'],
                'slug'      => (string)$p['slug'],
                'color'     => (string)$p['color'],
                'mrr'       => (float)$p['mrr'],
                'arr'       => (float)$p['arr'],
                'cabinets'  => (int)$p['cabinets_count'],
                'active'    => (int)$p['active_count'],
                'pct'       => $totalMrr > 0 ? round((float)$p['mrr'] * 100 / $totalMrr, 1) : 0,
            ];
        }
        // Tri par MRR descendant
        usort($out, fn($a, $b) => $b['mrr'] <=> $a['mrr']);
        return ['total' => $totalMrr, 'plans' => $out];
    }

    /**
     * Top des changements de plan (upgrades/downgrades).
     */
    public static function planMovements(int $days = 30, int $limit = 20): array
    {
        $db = Database::getInstance();
        try {
            $stmt = $db->prepare("
                SELECT sh.*, c.name AS cabinet_name, c.slug AS cabinet_slug,
                       u.email AS triggered_by_email,
                       CONCAT(COALESCE(u.first_name,''),' ',COALESCE(u.last_name,'')) AS triggered_by_name
                FROM subscription_history sh
                INNER JOIN cabinets c ON c.id = sh.cabinet_id
                LEFT JOIN users u ON u.id = sh.triggered_by
                WHERE sh.event_type = 'plan_changed'
                  AND sh.created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
                  AND c.deleted_at IS NULL
                ORDER BY sh.created_at DESC
                LIMIT ?
            ");
            $stmt->bindValue(1, $days, PDO::PARAM_INT);
            $stmt->bindValue(2, $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll() ?: [];
        } catch (\Throwable $e) { return []; }
    }

    private static function frenchMonthShort(int $m): string
    {
        $mois = ['', 'Jan','Fév','Mar','Avr','Mai','Juin','Juil','Août','Sep','Oct','Nov','Déc'];
        return $mois[$m] ?? '';
    }
}
