<?php
/**
 * CabExpert Platform v4 - Pagination Helper v2
 *
 * Améliorations v2 :
 *   - Lit le défaut depuis PlatformSettings::getInt('default_per_page', 25) (groupe 'pagination')
 *   - Override par utilisateur via ?per_page=X (whitelist : 10/25/50/100)
 *   - Mémorisation du choix utilisateur en session ($_SESSION['per_page'])
 *   - Affiche un dropdown "Lignes par page" intégré dans render()
 *
 * Ordre de priorité pour déterminer le perPage :
 *   1. Param URL ?per_page=X (si dans la whitelist)
 *   2. Valeur en session (mémorisation choix précédent de l'utilisateur)
 *   3. Argument $perPage du constructeur (si fourni explicitement, ex: legacy code)
 *   4. Setting global 'default_per_page' (réglable par super admin)
 *   5. Fallback hardcodé 25
 *
 * Usage côté contrôleur :
 *   $pagination = new Pagination($totalCount);                  // Auto : utilise le setting global
 *   $pagination = new Pagination($totalCount, 50);              // Force 50 (legacy)
 *   $sql .= " LIMIT {$pagination->perPage} OFFSET {$pagination->offset()}";
 *
 * Usage côté vue :
 *   <?= $pagination->render('/dossiers') ?>
 */

class Pagination
{
    /** Valeurs autorisées pour le dropdown utilisateur (whitelist sécurité) */
    public const ALLOWED_PER_PAGE = [10, 25, 50, 100];

    /** Valeur par défaut si aucune source ne la fournit (fallback ultime) */
    public const FALLBACK_PER_PAGE = 25;

    public int $total;
    public int $perPage;
    public int $currentPage;
    public int $totalPages;

    /** Indique si le perPage vient d'un override (URL ou session) → utile pour l'affichage du dropdown */
    public int $defaultPerPage;

    public function __construct(int $total, ?int $perPage = null, ?int $currentPage = null)
    {
        $this->total = $total;
        $this->perPage = self::resolvePerPage($perPage);
        $this->defaultPerPage = self::resolveDefault();

        $this->currentPage = $currentPage ?? max(1,
            function_exists('inputInt') ? inputInt('page', 1) : (int)($_GET['page'] ?? 1)
        );
        $this->totalPages = max(1, (int)ceil($total / $this->perPage));
        if ($this->currentPage > $this->totalPages) {
            $this->currentPage = $this->totalPages;
        }
    }

    /**
     * Résolution du perPage selon la cascade de priorités.
     */
    private static function resolvePerPage(?int $explicit): int
    {
        // 1. Override URL ?per_page=X (si dans la whitelist)
        $urlValue = (int)($_GET['per_page'] ?? 0);
        if (in_array($urlValue, self::ALLOWED_PER_PAGE, true)) {
            // Mémoriser en session pour les prochaines requêtes
            if (session_status() === PHP_SESSION_ACTIVE) {
                $_SESSION['per_page'] = $urlValue;
            }
            return $urlValue;
        }

        // 2. Valeur mémorisée en session
        if (session_status() === PHP_SESSION_ACTIVE
            && isset($_SESSION['per_page'])
            && in_array((int)$_SESSION['per_page'], self::ALLOWED_PER_PAGE, true)) {
            return (int)$_SESSION['per_page'];
        }

        // 3. Argument explicite du constructeur (legacy)
        if ($explicit !== null && $explicit > 0) {
            return $explicit;
        }

        // 4. Setting global super admin
        return self::resolveDefault();
    }

    /**
     * Résout uniquement la valeur "défaut globale" sans tenir compte des overrides utilisateur.
     */
    private static function resolveDefault(): int
    {
        if (class_exists('PlatformSettings')) {
            try {
                $value = PlatformSettings::getInt('default_per_page', self::FALLBACK_PER_PAGE);
                // Sécurité : on borne entre 5 et 200 même si l'admin a configuré une valeur folle
                return max(5, min(200, $value));
            } catch (Throwable $e) {
                return self::FALLBACK_PER_PAGE;
            }
        }
        return self::FALLBACK_PER_PAGE;
    }

    public function offset(): int
    {
        return ($this->currentPage - 1) * $this->perPage;
    }

    /**
     * Génère le HTML de la barre de pagination + dropdown "Lignes par page".
     *
     * @param string $baseUrl  URL de base pour les liens (ex: '/dossiers')
     */
    public function render(string $baseUrl = ''): string
    {
        // Toujours afficher le dropdown "Lignes par page" même s'il n'y a qu'1 page,
        // car l'utilisateur peut vouloir réduire pour voir moins
        $hasMultiplePages = $this->totalPages > 1;

        // Plage de pages à afficher (max 7 numéros)
        $start = max(1, $this->currentPage - 3);
        $end = min($this->totalPages, $start + 6);
        if ($end - $start < 6) {
            $start = max(1, $end - 6);
        }

        $hasPrev = $this->currentPage > 1;
        $hasNext = $this->currentPage < $this->totalPages;

        $html = '<div class="pgn-wrap" style="display:flex;justify-content:space-between;align-items:center;margin-top:18px;padding:12px 0;border-top:1px solid #eee;flex-wrap:wrap;gap:10px;">';

        // Bloc gauche : compteur + dropdown
        $html .= '<div style="display:flex;gap:18px;align-items:center;flex-wrap:wrap;font-size:.82rem;color:#666;">';

        // Compteur
        if ($hasMultiplePages) {
            $html .= '<div>Page <strong>' . $this->currentPage . '</strong> sur <strong>' . $this->totalPages . '</strong>'
                  . ' · <strong>' . $this->total . '</strong> élément' . ($this->total > 1 ? 's' : '') . '</div>';
        } else {
            $html .= '<div><strong>' . $this->total . '</strong> élément' . ($this->total > 1 ? 's' : '') . '</div>';
        }

        // Dropdown "Lignes par page"
        $html .= $this->renderPerPageDropdown($baseUrl);

        $html .= '</div>';

        // Bloc droite : boutons pagination (uniquement si plusieurs pages)
        if ($hasMultiplePages) {
            $html .= '<div style="display:flex;gap:4px;align-items:center;flex-wrap:wrap;">';

            $btnStyle = 'background:#fff;border:1px solid #ddd;padding:6px 10px;border-radius:5px;text-decoration:none;color:#1a2d4a;font-size:.82rem;';
            $disabledStyle = 'background:#f5f5f5;border:1px solid #eee;padding:6px 10px;border-radius:5px;color:#aaa;font-size:.82rem;';

            if ($hasPrev) {
                $html .= '<a href="' . $this->url($baseUrl, 1) . '" style="' . $btnStyle . '" title="Première page">«</a>';
                $html .= '<a href="' . $this->url($baseUrl, $this->currentPage - 1) . '" style="' . $btnStyle . '">‹ Précédent</a>';
            } else {
                $html .= '<span style="' . $disabledStyle . '">«</span>';
                $html .= '<span style="' . $disabledStyle . '">‹ Précédent</span>';
            }

            if ($start > 1) {
                $html .= '<span style="padding:6px 4px;color:#aaa;">...</span>';
            }

            for ($i = $start; $i <= $end; $i++) {
                if ($i === $this->currentPage) {
                    $html .= '<span style="background:#1a2d4a;color:#fff;border:1px solid #1a2d4a;padding:6px 12px;border-radius:5px;font-size:.82rem;font-weight:700;">' . $i . '</span>';
                } else {
                    $html .= '<a href="' . $this->url($baseUrl, $i) . '" style="background:#fff;border:1px solid #ddd;padding:6px 12px;border-radius:5px;text-decoration:none;color:#1a2d4a;font-size:.82rem;">' . $i . '</a>';
                }
            }

            if ($end < $this->totalPages) {
                $html .= '<span style="padding:6px 4px;color:#aaa;">...</span>';
            }

            if ($hasNext) {
                $html .= '<a href="' . $this->url($baseUrl, $this->currentPage + 1) . '" style="' . $btnStyle . '">Suivant ›</a>';
                $html .= '<a href="' . $this->url($baseUrl, $this->totalPages) . '" style="' . $btnStyle . '" title="Dernière page">»</a>';
            } else {
                $html .= '<span style="' . $disabledStyle . '">Suivant ›</span>';
                $html .= '<span style="' . $disabledStyle . '">»</span>';
            }

            $html .= '</div>';
        }

        $html .= '</div>';

        return $html;
    }

    /**
     * Dropdown "Lignes par page" qui change ?per_page=X et garde le reste des params.
     */
    private function renderPerPageDropdown(string $baseUrl): string
    {
        $html = '<div style="display:flex;gap:6px;align-items:center;">';
        $html .= '<label style="font-size:.78rem;color:#888;">Lignes :</label>';
        $html .= '<select onchange="window.location.href=this.value;" '
              .  'style="padding:4px 8px;border:1px solid #ddd;border-radius:4px;font-size:.82rem;background:#fff;cursor:pointer;">';

        foreach (self::ALLOWED_PER_PAGE as $opt) {
            $url = $this->urlWithPerPage($baseUrl, $opt);
            $selected = ($opt === $this->perPage) ? ' selected' : '';
            $html .= '<option value="' . htmlspecialchars($url) . '"' . $selected . '>' . $opt . '</option>';
        }

        $html .= '</select>';
        $html .= '</div>';
        return $html;
    }

    /**
     * Construit l'URL d'une page en préservant les paramètres GET courants.
     */
    private function url(string $base, int $page): string
    {
        $params = $_GET;
        $params['page'] = $page;
        unset($params['route']);
        $qs = http_build_query($params);

        if (str_contains($base, '?')) {
            return $base . '&' . $qs;
        }
        return $base . ($qs ? '?' . $qs : '');
    }

    /**
     * URL pour changer le perPage (revient toujours à la page 1).
     */
    private function urlWithPerPage(string $base, int $perPage): string
    {
        $params = $_GET;
        $params['per_page'] = $perPage;
        $params['page'] = 1;
        unset($params['route']);
        $qs = http_build_query($params);

        if (str_contains($base, '?')) {
            return $base . '&' . $qs;
        }
        return $base . ($qs ? '?' . $qs : '');
    }
}
