<?php
/**
 * SmokeTestRunner — Lance la batterie de smoke tests.
 *
 * Pour chaque route configurée dans RouteCatalog, fait une requête HTTP
 * authentifiée et vérifie que la réponse est valide.
 *
 * Détection :
 *   - HTTP 500 / 502 / 503 → ❌ FATAL
 *   - HTTP 404 → ❌ ROUTE NOT FOUND
 *   - HTTP 4xx → ⚠️ CLIENT ERROR (peut être normal selon le test)
 *   - Body contient "Fatal error", "Parse error", "Call to undefined" → ❌ FATAL leak
 *   - Body contient "Notice:", "Warning:", "Deprecated" → ⚠️ WARNING leak
 *   - Body < 500 bytes → ⚠️ EMPTY (suspect)
 *   - JSON expected mais reçu HTML → ⚠️ JSON_BROKEN
 */
class SmokeTestRunner
{
    private string $baseUrl;
    private string $sessionCookie = '';                  // Cookie par défaut (profile cabinet)
    private array  $profileCookies = [];                  // Map profile => cookie ['client' => 'sess=xxx']
    private array  $skippedProfiles = [];                 // Profiles non authentifiés (pour skip)
    private array $results = [];
    private array $stats = ['total' => 0, 'pass' => 0, 'fail' => 0, 'warn' => 0, 'skip' => 0];

    /**
     * @param string $baseUrl URL de base (ex: https://cabinet-test-aco.app.wibida.com)
     */
    public function __construct(string $baseUrl)
    {
        $this->baseUrl = rtrim($baseUrl, '/');
    }

    /**
     * Authentification : récupère un cookie de session valide pour un user donné.
     *
     * Mode 1 : email + password → vrai login HTTP
     * Mode 2 : sessionId direct → utilise une session existante
     */
    public function authenticate(string $email, string $password): bool
    {
        // Récupère le formulaire de login pour avoir un CSRF token + cookie initial
        $loginPage = $this->httpGet('/login', false);

        // Extrait le CSRF token
        if (!preg_match('/name="_token"\s+value="([^"]+)"/', $loginPage['body'], $m)) {
            return false;
        }
        $csrf = $m[1];

        // POST login
        $response = $this->httpPost('/login', [
            'email'    => $email,
            'password' => $password,
            '_token'   => $csrf,
        ]);

        // Authentification réussie si on a un cookie de session valide
        // OU si on a une redirection vers le dashboard
        if (in_array($response['code'], [302, 303], true)) {
            return true;
        }
        return false;
    }

    /**
     * Authentifie via une session existante (cookie passé directement).
     */
    public function setSessionCookie(string $cookieValue): void
    {
        $this->sessionCookie = $cookieValue;
    }

    /**
     * Authentifie un profile secondaire (ex: 'client', 'platform').
     * Le cookie résultant est stocké séparément et utilisé uniquement
     * pour les routes du catalog ayant 'profile' => '<profileName>'.
     *
     * @return bool true si authentification réussie
     */
    public function authenticateAs(string $profileName, string $email, string $password): bool
    {
        // On utilise un sous-runner temporaire pour ne pas écraser le cookie principal
        // → simplement on sauvegarde / restaure $this->sessionCookie autour de l'auth
        $previousCookie = $this->sessionCookie;
        $this->sessionCookie = '';  // reset pour forcer la capture du nouveau cookie

        $loginPage = $this->httpGet('/login', false);
        if (!preg_match('/name="_token"\s+value="([^"]+)"/', $loginPage['body'], $m)) {
            $this->sessionCookie = $previousCookie;
            $this->skippedProfiles[$profileName] = 'CSRF token introuvable';
            return false;
        }
        $csrf = $m[1];

        $response = $this->httpPost('/login', [
            'email'    => $email,
            'password' => $password,
            '_token'   => $csrf,
        ]);

        $success = in_array($response['code'], [302, 303], true);

        if ($success) {
            // Le cookie a été capturé dans $this->sessionCookie par httpGet/httpPost
            $this->profileCookies[$profileName] = $this->sessionCookie;
        } else {
            $this->skippedProfiles[$profileName] = 'Login échoué (HTTP ' . $response['code'] . ')';
        }

        // Restaurer le cookie principal
        $this->sessionCookie = $previousCookie;
        return $success;
    }

    /**
     * Marque un profile comme non authentifié (pour skip ses routes).
     */
    public function markProfileSkipped(string $profileName, string $reason): void
    {
        $this->skippedProfiles[$profileName] = $reason;
    }

    /**
     * Exécute toute la batterie de tests.
     *
     * @param int $cabinetId ID du cabinet pour résoudre les {id} dynamiques
     * @return array Résultats avec stats
     */
    public function runAll(int $cabinetId, ?callable $onProgress = null): array
    {
        $this->results = [];
        $this->stats = ['total' => 0, 'pass' => 0, 'fail' => 0, 'warn' => 0, 'skip' => 0];

        $catalog = RouteCatalog::all();
        $totalRoutes = count($catalog);

        foreach ($catalog as $i => $route) {
            $result = $this->runOne($route, $cabinetId);
            $this->results[] = $result;
            $this->stats['total']++;
            $this->stats[$result['status']]++;

            if ($onProgress) {
                $onProgress($i + 1, $totalRoutes, $result);
            }
        }

        return [
            'stats'   => $this->stats,
            'results' => $this->results,
            'started_at' => date('Y-m-d H:i:s'),
            'duration_ms' => 0, // calculé côté appelant
        ];
    }

    /**
     * Exécute un test individuel.
     */
    public function runOne(array $route, int $cabinetId): array
    {
        $name = $route['name'];
        $path = $route['path'];
        $group = $route['group'] ?? 'Other';
        $expectJson = $route['expect_json'] ?? false;

        $result = [
            'name'       => $name,
            'path'       => $path,
            'group'      => $group,
            'status'     => 'pass',  // pass | fail | warn | skip
            'http_code'  => 0,
            'duration_ms'=> 0,
            'size_bytes' => 0,
            'message'    => 'OK',
            'details'    => [],
        ];

        // Sélection du cookie de session selon le profile de la route
        // Profile par défaut = 'cabinet' (cookie principal). Autres profiles
        // (ex: 'client', 'platform') utilisent des cookies séparés.
        $profile = $route['profile'] ?? 'cabinet';
        $useSessionCookie = $this->sessionCookie;
        if ($profile !== 'cabinet') {
            // Profile non authentifié = skip avec message clair
            if (isset($this->skippedProfiles[$profile])) {
                $result['status'] = 'skip';
                $result['message'] = 'Profile "' . $profile . '" non auth : ' . $this->skippedProfiles[$profile];
                return $result;
            }
            if (!isset($this->profileCookies[$profile])) {
                $result['status'] = 'skip';
                $result['message'] = 'Profile "' . $profile . '" non configuré (pas d\'identifiants fournis)';
                return $result;
            }
            $useSessionCookie = $this->profileCookies[$profile];
        }

        // Résolution de {id} dynamique
        if (str_contains($path, '{id}')) {
            if (!isset($route['resolve'])) {
                $result['status'] = 'skip';
                $result['message'] = 'Pas de résolveur pour {id}';
                return $result;
            }

            $id = RouteCatalog::resolveId($route['resolve'], $cabinetId);
            if ($id === null) {
                $result['status'] = 'skip';
                $result['message'] = 'Aucun enregistrement trouvé via ' . $route['resolve'];
                return $result;
            }

            $path = str_replace('{id}', (string)$id, $path);
            $result['path'] = $path;
        }

        // Requête HTTP avec le cookie du bon profile
        $start = microtime(true);
        try {
            $response = $this->httpGet($path, true, $useSessionCookie);
        } catch (Throwable $e) {
            $result['status'] = 'fail';
            $result['message'] = 'Exception: ' . $e->getMessage();
            return $result;
        }
        $duration = (int)((microtime(true) - $start) * 1000);

        $result['http_code']   = $response['code'];
        $result['duration_ms'] = $duration;
        $result['size_bytes']  = strlen($response['body'] ?? '');

        // Analyse de la réponse
        $body = $response['body'] ?? '';
        $location = $response['location'] ?? null;

        // 1) HTTP code analysis
        if ($response['code'] >= 500) {
            $result['status'] = 'fail';
            $result['message'] = 'HTTP ' . $response['code'] . ' (server error)';
            // Extraire message d'erreur du body
            if (preg_match('/Fatal error:\s*([^<\n]{0,200})/i', $body, $m)) {
                $result['details'][] = 'Fatal: ' . trim($m[1]);
            } elseif (preg_match('/<title>([^<]+)<\/title>/i', $body, $m)) {
                $result['details'][] = 'Title: ' . trim($m[1]);
            }
            return $result;
        }

        if ($response['code'] === 404) {
            $result['status'] = 'fail';
            $result['message'] = 'HTTP 404 (route introuvable)';
            return $result;
        }

        // 1.5) Redirections 3xx — distinguer login (= bug) vs métier (= OK)
        if ($response['code'] >= 300 && $response['code'] < 400) {
            if ($this->isLoginRedirect($location)) {
                // Redirection vers /login = on n'est pas authentifié → vrai bug
                $result['status'] = 'fail';
                $result['message'] = 'Redirigé vers ' . ($location ?? 'login');
                return $result;
            }
            // Redirection métier légitime (ex: /parametrage → /parametrage/users)
            // ou redirection d'autorisation (cabinet_admin sur /platform/* → home)
            $result['status'] = 'pass';
            $result['message'] = 'OK (redirection ' . $response['code'] . ' vers ' . ($location ?? '?') . ')';
            return $result;
        }

        if ($response['code'] >= 400) {
            // 401/403 sur les API REST = sécurité OK (token Bearer requis)
            $isApiRoute = preg_match('#^/(api/v1/|api-management)#', $path);
            if (in_array($response['code'], [401, 403], true) && $isApiRoute) {
                $result['status'] = 'pass';
                $result['message'] = 'OK (API protégée - HTTP ' . $response['code'] . ')';
                return $result;
            }
            // 401/403 avec page de login dans le body = auth perdue
            if (in_array($response['code'], [401, 403], true) && stripos($body, 'login') !== false) {
                $result['status'] = 'fail';
                $result['message'] = 'HTTP ' . $response['code'] . ' (auth perdue ?)';
                return $result;
            }
            $result['status'] = 'warn';
            $result['message'] = 'HTTP ' . $response['code'];
            return $result;
        }

        // 2) Détection d'erreurs PHP fuitées dans le body
        $fatalPatterns = [
            '/Fatal error:/i'                 => 'Fatal error visible',
            '/Parse error:/i'                 => 'Parse error visible',
            '/Call to undefined (method|function)/i' => 'Call to undefined',
            '/Class .+ not found/i'           => 'Class not found',
            '/Maximum execution time/i'       => 'Timeout PHP',
            '/Allowed memory size/i'          => 'Memory limit',
            '/Uncaught (Error|Exception|TypeError|ValueError)/i' => 'Uncaught throwable',
        ];
        foreach ($fatalPatterns as $pattern => $label) {
            if (preg_match($pattern, $body, $m)) {
                $result['status'] = 'fail';
                $result['message'] = $label;
                $result['details'][] = trim(substr($m[0], 0, 200));
                return $result;
            }
        }

        // 3) Warnings PHP (non bloquants)
        $warnPatterns = [
            '/<b>Warning<\/b>:/i'              => 'PHP Warning visible',
            '/<b>Notice<\/b>:/i'               => 'PHP Notice visible',
            '/<b>Deprecated<\/b>:/i'           => 'PHP Deprecated visible',
            '/Warning:\s+\w+/i'                => 'Warning text',
            '/Deprecated:\s+\w+/i'             => 'Deprecated text',
        ];
        foreach ($warnPatterns as $pattern => $label) {
            if (preg_match($pattern, $body, $m)) {
                $result['status'] = 'warn';
                $result['message'] = $label;
                $result['details'][] = trim(substr($m[0], 0, 200));
                // On continue à checker les autres choses, on ne return pas
                break;
            }
        }

        // 4) Pages vides (suspect)
        if (strlen($body) < 500) {
            // Sauf si on attend du JSON (peut être petit) OU si c'est du JSON valide
            if (!$expectJson && !$this->isValidJson($body)) {
                if ($result['status'] === 'pass') {
                    $result['status'] = 'warn';
                    $result['message'] = 'Réponse très courte (' . strlen($body) . ' octets)';
                }
            }
        }

        // 5) JSON attendu mais HTML reçu
        if ($expectJson) {
            $trimmed = ltrim($body);
            if ($trimmed !== '' && $trimmed[0] !== '{' && $trimmed[0] !== '[') {
                $result['status'] = 'fail';
                $result['message'] = 'JSON attendu, HTML reçu';
                $result['details'][] = substr($trimmed, 0, 100);
                return $result;
            }
        }

        // 6) Page de login alors qu'on est censé être connecté = auth perdue
        // Détection robuste : la VRAIE page de login a des marqueurs spécifiques
        // (button "Se connecter", form action="/login", "Mot de passe oublié", etc.)
        // Beaucoup de pages internes contiennent un input password (création user, SMTP, etc.)
        // donc on ne peut pas se baser uniquement sur la présence d'un input password.
        $isRealLoginPage = false;
        if (stripos($body, '<form') !== false && preg_match('/name="password"|<input.+password/i', $body)) {
            // Marqueurs forts d'une vraie page de login :
            // - action="/login" sur le form (login HTTP redirect)
            // - lien "Mot de passe oublié" / "forgot"
            // - title contenant "Connexion" / "Login"
            // - texte "Se connecter" comme bouton submit
            $hasLoginActionForm  = (bool)preg_match('/<form[^>]+action=["\'][^"\']*\/login["\']/i', $body);
            $hasForgotLink       = (bool)preg_match('/mot de passe oublié|forgot[\s-]?password/i', $body);
            $hasLoginTitle       = (bool)preg_match('/<title>[^<]*(connexion|login|se connecter)[^<]*<\/title>/i', $body);
            $hasOnlyOneInputPwd  = (substr_count(strtolower($body), 'type="password"') === 1)
                                && (stripos($body, 'name="email"') !== false || stripos($body, 'type="email"') !== false);

            // Vraie page de login = au moins 2 marqueurs forts
            $loginScore = (int)$hasLoginActionForm + (int)$hasForgotLink + (int)$hasLoginTitle + (int)$hasOnlyOneInputPwd;
            $isRealLoginPage = $loginScore >= 2;
        }

        if ($isRealLoginPage) {
            // Sauf si on est légitiment sur /login ou /password-reset
            if (!str_contains($path, '/login') && !str_contains($path, '/password')) {
                $result['status'] = 'fail';
                $result['message'] = 'Renvoyé sur la page de login (auth perdue)';
                return $result;
            }
        }

        // Slow request
        if ($duration > 3000 && $result['status'] === 'pass') {
            $result['status'] = 'warn';
            $result['message'] = 'OK mais lent (' . $duration . ' ms)';
        }

        return $result;
    }

    /**
     * Requête HTTP GET avec session.
     */
    private function httpGet(string $path, bool $useSession = true, ?string $explicitCookie = null): array
    {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $this->baseUrl . $path);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);  // détecter les redirects vers /login
        curl_setopt($ch, CURLOPT_HEADER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 8);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 4);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_USERAGENT, 'CabExpert-SmokeTest/1.0');

        // Cookie à utiliser : explicite > sessionCookie principal > rien
        $cookieToUse = $explicitCookie !== null ? $explicitCookie : ($useSession ? $this->sessionCookie : '');
        if ($useSession && $cookieToUse) {
            curl_setopt($ch, CURLOPT_COOKIE, $cookieToUse);
        }

        $response = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            throw new RuntimeException('cURL error: ' . $error);
        }

        $headers = substr($response, 0, $headerSize);
        $body = substr($response, $headerSize);

        // Capture nouveaux cookies si pas encore set
        if (!$this->sessionCookie && preg_match_all('/Set-Cookie:\s*([^;]+)/i', $headers, $matches)) {
            $cookies = [];
            foreach ($matches[1] as $cookie) {
                $cookies[] = trim($cookie);
            }
            $this->sessionCookie = implode('; ', $cookies);
        }

        // Extraire l'URL de redirection pour les 3xx
        $location = null;
        if ($code >= 300 && $code < 400) {
            if (preg_match('/Location:\s*([^\r\n]+)/i', $headers, $m)) {
                $location = trim($m[1]);
            }
        }

        return [
            'code' => $code,
            'body' => $body,
            'headers' => $headers,
            'location' => $location,
        ];
    }

    /**
     * Détermine si une URL de redirection pointe vers une page de login.
     */
    private function isLoginRedirect(?string $location): bool
    {
        if (!$location) return false;
        // Normaliser : prendre juste le chemin
        $path = parse_url($location, PHP_URL_PATH) ?? $location;
        return preg_match('#^/(?:platform/)?(?:login|password)#', $path) === 1;
    }

    /**
     * Vérifie si un body contient un JSON valide (même court).
     */
    private function isValidJson(string $body): bool
    {
        $trimmed = trim($body);
        if ($trimmed === '') return false;
        if ($trimmed[0] !== '{' && $trimmed[0] !== '[' && $trimmed[0] !== '"' && !is_numeric($trimmed[0])) {
            return false;
        }
        json_decode($trimmed);
        return json_last_error() === JSON_ERROR_NONE;
    }

    /**
     * Requête HTTP POST (utilisée pour login).
     */
    private function httpPost(string $path, array $data): array
    {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $this->baseUrl . $path);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
        curl_setopt($ch, CURLOPT_HEADER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 4);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_USERAGENT, 'CabExpert-SmokeTest/1.0');

        if ($this->sessionCookie) {
            curl_setopt($ch, CURLOPT_COOKIE, $this->sessionCookie);
        }

        $response = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        curl_close($ch);

        $headers = substr($response, 0, $headerSize);
        $body = substr($response, $headerSize);

        // Capture cookies de session
        if (preg_match_all('/Set-Cookie:\s*([^;]+)/i', $headers, $matches)) {
            $cookies = [];
            foreach ($matches[1] as $cookie) {
                $cookies[] = trim($cookie);
            }
            $this->sessionCookie = implode('; ', $cookies);
        }

        return [
            'code' => $code,
            'body' => $body,
            'headers' => $headers,
        ];
    }
}
