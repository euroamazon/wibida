<?php
/**
 * Paginator — Helper pour la pagination universelle.
 *
 * Usage simple :
 *   $pagination = Paginator::build($totalCount, 10);
 *   // $pagination contient : page, per_page, total_pages, offset, limit, has_prev, has_next, etc.
 *
 * Avec recherche :
 *   $search = trim(input('q', ''));
 *   $pagination = Paginator::build($totalCount, 10, $search);
 *
 * Pour la vue :
 *   include APP_PATH . '/Views/partials/_pagination.php';
 *
 * Pour la barre de recherche :
 *   include APP_PATH . '/Views/partials/_search_bar.php';
 */
class Paginator
{
    /**
     * Construit les données de pagination à partir du nombre total d'items.
     *
     * @param int $total           Nombre total d'items dans la base
     * @param int $perPage         Items par page (défaut 10)
     * @param string $search       Terme de recherche actuel
     * @param int|null $forcedPage Forcer une page (sinon prend depuis ?page=...)
     * @param array $extraParams   Paramètres GET supplémentaires à conserver dans les liens (ex: ['tab' => 'quotas'])
     * @return array
     */
    public static function build(int $total, int $perPage = 10, string $search = '', ?int $forcedPage = null, array $extraParams = []): array
    {
        $perPage = max(1, $perPage);
        $totalPages = max(1, (int)ceil($total / $perPage));

        // Page courante (depuis ?page=X ou forcée)
        $currentPage = $forcedPage !== null ? $forcedPage : (int)($_GET['page'] ?? 1);
        $currentPage = max(1, min($totalPages, $currentPage));

        $offset = ($currentPage - 1) * $perPage;

        // Calcul de la plage à afficher (max 7 pages)
        $startPage = max(1, $currentPage - 3);
        $endPage = min($totalPages, $startPage + 6);
        if ($endPage - $startPage < 6) {
            $startPage = max(1, $endPage - 6);
        }

        // Construire la base d'URL pour les liens (préserve tous les paramètres GET sauf 'page')
        $baseUrl = self::buildBaseUrl($extraParams, $search);

        return [
            // Données de calcul
            'page' => $currentPage,
            'per_page' => $perPage,
            'total' => $total,
            'total_pages' => $totalPages,
            'offset' => $offset,
            'limit' => $perPage,

            // États
            'has_prev' => $currentPage > 1,
            'has_next' => $currentPage < $totalPages,
            'prev_page' => max(1, $currentPage - 1),
            'next_page' => min($totalPages, $currentPage + 1),

            // Plage de pages à afficher
            'start_page' => $startPage,
            'end_page' => $endPage,

            // Search
            'search' => $search,

            // URL builder
            'base_url' => $baseUrl,

            // Items affichés sur cette page (calculé au moment du rendu)
            'displayed_count' => 0, // à mettre à jour côté vue avec count($items)

            // Meta
            'show' => $totalPages > 1, // si 1 seule page, on n'affiche pas la pagination
            'show_search' => true,
        ];
    }

    /**
     * Construit l'URL de base avec tous les paramètres préservés.
     */
    private static function buildBaseUrl(array $extraParams = [], string $search = ''): string
    {
        $params = [];

        // Conserver les paramètres GET existants (sauf page et q qu'on gère explicitement)
        foreach ($_GET as $key => $value) {
            if (in_array($key, ['page', 'q'], true)) continue;
            if (is_string($value) || is_numeric($value)) {
                $params[$key] = $value;
            }
        }

        // Ajouter les extraParams (override)
        foreach ($extraParams as $key => $value) {
            $params[$key] = $value;
        }

        // Recherche
        if ($search !== '') {
            $params['q'] = $search;
        }

        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        return $path . (empty($params) ? '?' : '?' . http_build_query($params) . '&');
        // Le résultat finit par "&" ou "?" pour qu'on puisse ajouter "page=X" facilement dans la vue
    }

    /**
     * Génère l'URL d'une page donnée.
     */
    public static function pageUrl(array $pagination, int $page): string
    {
        return $pagination['base_url'] . 'page=' . $page;
    }

    /**
     * Helper SQL : applique LIMIT et OFFSET à une requête.
     */
    public static function applySqlLimit(string $baseSql, array $pagination): string
    {
        return $baseSql . ' LIMIT ' . (int)$pagination['limit'] . ' OFFSET ' . (int)$pagination['offset'];
    }
}
