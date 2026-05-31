<?php
/**
 * ErrorLogger — Captures all runtime errors and logs them in error_logs table.
 *
 * Installation : appeler ErrorLogger::register() au tout début de bootstrap (avant
 * tout autre code applicatif). Voir public/index.php.
 *
 * Comportement :
 *   - set_error_handler : capture E_NOTICE, E_WARNING, E_DEPRECATED, E_USER_*, etc.
 *   - set_exception_handler : capture les exceptions non catch
 *   - register_shutdown_function : capture les fatal errors (E_ERROR, E_PARSE, E_CORE_ERROR)
 *
 * Settings (table settings, group='errors', cabinet_id=0) :
 *   - log_level : 'all' | 'critical' | 'off'
 *   - email_alerts_enabled : 1 | 0
 *   - email_alert_recipient : email (vide = super admin)
 *   - email_alert_throttle_minutes : 15 (anti-spam)
 *
 * Usage manuel :
 *   ErrorLogger::log('error', 'Something failed', ['key' => 'val']);
 *   ErrorLogger::critical('Database is down');
 */
class ErrorLogger
{
    private static bool $registered = false;
    private static bool $loggingNow = false; // évite récursion infinie
    private static array $cachedSettings = [];

    /**
     * Enregistre les handlers PHP. À appeler une fois dans le bootstrap.
     */
    public static function register(): void
    {
        if (self::$registered) return;
        self::$registered = true;

        // Niveau d'erreur reporté à PHP (on capture tout en interne)
        error_reporting(E_ALL);
        ini_set('display_errors', '0'); // pas de fuite vers le navigateur en prod

        set_error_handler([self::class, 'handleError']);
        set_exception_handler([self::class, 'handleException']);
        register_shutdown_function([self::class, 'handleShutdown']);
    }

    /**
     * Handler d'erreur PHP runtime (notices, warnings, deprecated, etc.).
     */
    public static function handleError($errno, $errstr, $errfile = '', $errline = 0): bool
    {
        // Si l'opérateur @ est utilisé, error_reporting() retourne 0
        if (!(error_reporting() & $errno)) {
            return false;
        }

        $levelMap = [
            E_ERROR             => 'error',
            E_WARNING           => 'warning',
            E_PARSE             => 'fatal',
            E_NOTICE            => 'notice',
            E_CORE_ERROR        => 'fatal',
            E_CORE_WARNING      => 'warning',
            E_COMPILE_ERROR     => 'fatal',
            E_COMPILE_WARNING   => 'warning',
            E_USER_ERROR        => 'error',
            E_USER_WARNING      => 'warning',
            E_USER_NOTICE       => 'notice',
            // E_STRICT (constante 2048) — déprécié en PHP 8.4 mais on garde le mapping
            // pour les anciennes versions de PHP en utilisant la valeur littérale.
            2048                => 'notice',
            E_RECOVERABLE_ERROR => 'error',
            E_DEPRECATED        => 'deprecated',
            E_USER_DEPRECATED   => 'deprecated',
        ];
        $level = $levelMap[$errno] ?? 'error';

        $errorTypeNames = [
            E_ERROR             => 'E_ERROR',
            E_WARNING           => 'E_WARNING',
            E_PARSE             => 'E_PARSE',
            E_NOTICE            => 'E_NOTICE',
            E_CORE_ERROR        => 'E_CORE_ERROR',
            E_CORE_WARNING      => 'E_CORE_WARNING',
            E_COMPILE_ERROR     => 'E_COMPILE_ERROR',
            E_COMPILE_WARNING   => 'E_COMPILE_WARNING',
            E_USER_ERROR        => 'E_USER_ERROR',
            E_USER_WARNING      => 'E_USER_WARNING',
            E_USER_NOTICE       => 'E_USER_NOTICE',
            2048                => 'E_STRICT',
            E_RECOVERABLE_ERROR => 'E_RECOVERABLE_ERROR',
            E_DEPRECATED        => 'E_DEPRECATED',
            E_USER_DEPRECATED   => 'E_USER_DEPRECATED',
        ];
        $errorType = $errorTypeNames[$errno] ?? 'UNKNOWN';

        self::log($level, $errstr, [
            'error_type' => $errorType,
            'file'       => $errfile,
            'line'       => $errline,
        ]);

        // false = laisse PHP suivre son flow normal (utile en dev), true = silence
        return false;
    }

    /**
     * Handler d'exception non catch.
     */
    public static function handleException(Throwable $e): void
    {
        self::log('exception', $e->getMessage(), [
            'error_type'  => get_class($e),
            'file'        => $e->getFile(),
            'line'        => $e->getLine(),
            'stack_trace' => $e->getTraceAsString(),
        ]);

        // Page d'erreur 500 propre
        if (!headers_sent()) {
            http_response_code(500);
        }
        if (php_sapi_name() !== 'cli') {
            self::renderErrorPage($e);
        } else {
            fwrite(STDERR, "Uncaught " . get_class($e) . ": " . $e->getMessage() . "\n");
        }
    }

    /**
     * Handler de fin de script : capture les FATAL errors (E_ERROR, E_PARSE, E_CORE_*).
     */
    public static function handleShutdown(): void
    {
        $error = error_get_last();
        if ($error === null) return;

        $fatalTypes = [E_ERROR, E_PARSE, E_CORE_ERROR, E_CORE_WARNING, E_COMPILE_ERROR, E_COMPILE_WARNING];
        if (!in_array($error['type'], $fatalTypes, true)) return;

        self::log('fatal', $error['message'], [
            'error_type' => 'FATAL',
            'file'       => $error['file'] ?? '',
            'line'       => $error['line'] ?? 0,
        ]);
    }

    /**
     * Méthode principale d'enregistrement. Peut être appelée manuellement.
     *
     * @param string $level  'notice'|'warning'|'deprecated'|'error'|'fatal'|'exception'|'critical'
     * @param string $message Le message d'erreur
     * @param array  $context Métadonnées : error_type, file, line, stack_trace, custom keys
     */
    public static function log(string $level, string $message, array $context = []): void
    {
        // Anti-récursion (si on échoue dans le logger lui-même)
        if (self::$loggingNow) return;
        self::$loggingNow = true;

        try {
            // Vérifier le niveau de log configuré
            $configLevel = self::getSetting('log_level', 'all');
            if ($configLevel === 'off') {
                self::$loggingNow = false;
                return;
            }

            $criticalLevels = ['error', 'fatal', 'exception', 'critical'];
            if ($configLevel === 'critical' && !in_array($level, $criticalLevels, true)) {
                self::$loggingNow = false;
                return;
            }

            // BDD non disponible (très tôt dans le bootstrap) : log fichier en fallback
            if (!class_exists('Database')) {
                self::fileFallback($level, $message, $context);
                self::$loggingNow = false;
                return;
            }

            try {
                $db = Database::getInstance();
            } catch (Throwable $e) {
                self::fileFallback($level, $message, $context);
                self::$loggingNow = false;
                return;
            }

            // Récupérer le contexte runtime
            $url      = ($_SERVER['REQUEST_URI'] ?? null);
            $method   = ($_SERVER['REQUEST_METHOD'] ?? null);
            $ip       = self::getClientIp();
            $ua       = $_SERVER['HTTP_USER_AGENT'] ?? null;
            $referrer = $_SERVER['HTTP_REFERER'] ?? null;

            // user_id et cabinet_id (uniquement si Auth dispo)
            $userId = null; $cabinetId = null;
            if (class_exists('Auth') && Auth::check()) {
                try {
                    $userId    = function_exists('Auth::id') ? Auth::id() : null;
                    $cabinetId = function_exists('currentCabinetId') ? currentCabinetId() : null;
                } catch (Throwable $e) {}
            }

            // Stack trace si pas fourni
            if (!isset($context['stack_trace'])) {
                $trace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS);
                $context['stack_trace'] = self::formatTrace($trace);
            }

            // Contexte JSON (clés non standards)
            $standardKeys = ['error_type', 'file', 'line', 'stack_trace'];
            $extraContext = array_diff_key($context, array_flip($standardKeys));
            $contextJson  = !empty($extraContext) ? json_encode($extraContext, JSON_UNESCAPED_UNICODE) : null;

            // Insertion
            $stmt = $db->prepare("INSERT INTO error_logs
                (level, error_type, message, file, line, url, method, user_id, cabinet_id, ip, user_agent, referrer, stack_trace, context, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
            $stmt->execute([
                $level,
                $context['error_type'] ?? null,
                self::truncate($message, 5000),
                self::truncate($context['file'] ?? '', 500),
                (int)($context['line'] ?? 0) ?: null,
                self::truncate($url, 500),
                $method,
                $userId,
                $cabinetId,
                $ip,
                self::truncate($ua, 500),
                self::truncate($referrer, 500),
                self::truncate($context['stack_trace'] ?? '', 65000),
                $contextJson,
            ]);

            $logId = (int)$db->lastInsertId();

            // Alerte email si critique
            $alertLevels = ['error', 'fatal', 'exception', 'critical'];
            if (in_array($level, $alertLevels, true)) {
                self::sendAlertIfNeeded($logId, $level, $message, $context);
            }

        } catch (Throwable $e) {
            // Le logger lui-même a échoué → fallback fichier
            self::fileFallback($level, $message, $context);
            error_log('ErrorLogger internal failure: ' . $e->getMessage());
        }

        self::$loggingNow = false;
    }

    /**
     * Raccourcis sémantiques.
     */
    public static function notice(string $msg, array $ctx = []): void    { self::log('notice', $msg, $ctx); }
    public static function warning(string $msg, array $ctx = []): void   { self::log('warning', $msg, $ctx); }
    public static function error(string $msg, array $ctx = []): void     { self::log('error', $msg, $ctx); }
    public static function critical(string $msg, array $ctx = []): void  { self::log('critical', $msg, $ctx); }

    /**
     * Envoi d'alerte email avec throttling (anti-spam).
     */
    private static function sendAlertIfNeeded(int $logId, string $level, string $message, array $context): void
    {
        if (!self::getSetting('email_alerts_enabled', '1')) return;

        $throttleMin = (int)self::getSetting('email_alert_throttle_minutes', 15);

        // Vérifier qu'on n'a pas envoyé un email récemment pour le même message
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT COUNT(*) FROM error_logs
            WHERE message = ? AND email_sent = 1
              AND created_at > DATE_SUB(NOW(), INTERVAL ? MINUTE)");
        $stmt->execute([self::truncate($message, 5000), $throttleMin]);
        if ((int)$stmt->fetchColumn() > 0) {
            return; // Déjà alerté récemment, on skip
        }

        // Récupérer le destinataire
        $recipient = self::getSetting('email_alert_recipient', '');
        if (empty($recipient)) {
            // Récupérer le premier super admin
            try {
                $stmt = $db->query("SELECT email FROM users WHERE is_super_admin = 1 AND deleted_at IS NULL ORDER BY id LIMIT 1");
                $recipient = $stmt->fetchColumn() ?: '';
            } catch (Throwable $e) {}
        }

        if (empty($recipient)) return;

        // Construction de l'email
        $subject = '[CabExpert] ' . strtoupper($level) . ' — ' . substr($message, 0, 80);

        $body = "<h2 style='color:#c0392b;'>Erreur " . htmlspecialchars(strtoupper($level)) . " détectée</h2>";
        $body .= "<p><strong>Message :</strong> " . htmlspecialchars($message) . "</p>";
        if (!empty($context['error_type'])) {
            $body .= "<p><strong>Type :</strong> " . htmlspecialchars($context['error_type']) . "</p>";
        }
        if (!empty($context['file'])) {
            $body .= "<p><strong>Fichier :</strong> " . htmlspecialchars($context['file']) . " ligne " . (int)($context['line'] ?? 0) . "</p>";
        }
        if (!empty($_SERVER['REQUEST_URI'])) {
            $body .= "<p><strong>URL :</strong> " . htmlspecialchars($_SERVER['REQUEST_METHOD'] ?? '') . " " . htmlspecialchars($_SERVER['REQUEST_URI']) . "</p>";
        }
        $body .= "<p><strong>Date :</strong> " . date('d/m/Y H:i:s') . "</p>";
        if (!empty($context['stack_trace'])) {
            $body .= "<h3>Stack trace</h3><pre style='background:#f4f4f4;padding:10px;border-radius:4px;font-size:11px;overflow-x:auto;'>"
                  . htmlspecialchars(substr($context['stack_trace'], 0, 5000)) . "</pre>";
        }
        $body .= "<hr><p style='font-size:.85rem;color:#666;'>Voir détails dans <a href='https://app.wibida.com/platform/errors?id=$logId'>l'admin CabExpert</a></p>";

        // Envoi via EmailService si dispo, sinon mail()
        try {
            if (class_exists('EmailService')) {
                EmailService::send([
                    'cabinet_id'    => 0,
                    'to'            => $recipient,
                    'subject'       => $subject,
                    'body_html'     => $body,
                    'template_type' => 'error_alert',
                    'tracking'      => false,
                ]);
            } elseif (class_exists('Mailer')) {
                Mailer::send($recipient, $subject, $body);
            }

            // Marquer comme envoyé
            $stmt = $db->prepare("UPDATE error_logs SET email_sent = 1 WHERE id = ?");
            $stmt->execute([$logId]);
        } catch (Throwable $e) {
            // Pas d'email possible, juste skipper silencieusement
            error_log('ErrorLogger email failure: ' . $e->getMessage());
        }
    }

    /**
     * Fallback fichier si BDD non dispo (ou logger lui-même cassé).
     */
    private static function fileFallback(string $level, string $message, array $context): void
    {
        $logFile = (defined('STORAGE_PATH') ? STORAGE_PATH : __DIR__ . '/../../storage')
                 . '/logs/php_errors.log';

        @mkdir(dirname($logFile), 0775, true);

        $line = sprintf(
            "[%s] %s: %s in %s:%d\n",
            date('Y-m-d H:i:s'),
            strtoupper($level),
            $message,
            $context['file'] ?? '?',
            $context['line'] ?? 0
        );
        @file_put_contents($logFile, $line, FILE_APPEND | LOCK_EX);
    }

    /**
     * Récupère un setting avec cache statique.
     */
    private static function getSetting(string $key, $default = null)
    {
        if (isset(self::$cachedSettings[$key])) {
            return self::$cachedSettings[$key];
        }
        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("SELECT setting_value FROM settings WHERE cabinet_id = 0 AND `group` = 'errors' AND setting_key = ?");
            $stmt->execute([$key]);
            $value = $stmt->fetchColumn();
            self::$cachedSettings[$key] = ($value !== false) ? $value : $default;
        } catch (Throwable $e) {
            self::$cachedSettings[$key] = $default;
        }
        return self::$cachedSettings[$key];
    }

    /**
     * IP client (gère les proxys).
     */
    private static function getClientIp(): ?string
    {
        $candidates = [
            'HTTP_CF_CONNECTING_IP',
            'HTTP_X_FORWARDED_FOR',
            'HTTP_X_REAL_IP',
            'REMOTE_ADDR',
        ];
        foreach ($candidates as $key) {
            if (!empty($_SERVER[$key])) {
                $ip = trim(explode(',', $_SERVER[$key])[0]);
                if (filter_var($ip, FILTER_VALIDATE_IP)) {
                    return $ip;
                }
            }
        }
        return null;
    }

    /**
     * Formatte un trace en string lisible (sans les args qui peuvent être lourds).
     */
    private static function formatTrace(array $trace): string
    {
        $lines = [];
        foreach ($trace as $i => $frame) {
            $class    = $frame['class']    ?? '';
            $function = $frame['function'] ?? '?';
            $file     = $frame['file']     ?? '?';
            $line     = $frame['line']     ?? 0;
            $type     = $frame['type']     ?? '';
            $lines[]  = sprintf("#%d %s:%d %s%s%s()", $i, $file, $line, $class, $type, $function);
        }
        return implode("\n", $lines);
    }

    private static function truncate(?string $s, int $max): ?string
    {
        if ($s === null) return null;
        return strlen($s) > $max ? substr($s, 0, $max - 3) . '...' : $s;
    }

    /**
     * Page d'erreur 500 user-friendly (production).
     */
    private static function renderErrorPage(Throwable $e): void
    {
        // Afficher le détail si :
        //  - mode dev (APP_ENV = local)
        //  - OU utilisateur connecté super-admin
        $isDev = (defined('APP_ENV') && APP_ENV === 'local');
        $isSuperAdmin = false;
        try {
            if (class_exists('Auth') && Auth::check() && Auth::isSuperAdmin()) {
                $isSuperAdmin = true;
            }
        } catch (\Throwable $t) {}
        $showDetails = $isDev || $isSuperAdmin;

        echo '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8">';
        echo '<title>Erreur — CabExpert</title>';
        echo '<style>
            body{font-family:system-ui,sans-serif;max-width:' . ($showDetails ? '1100px' : '600px') . ';margin:40px auto;padding:30px;background:#f7f8fa;color:#333;}
            .card{background:white;padding:32px;border-radius:8px;box-shadow:0 2px 8px rgba(0,0,0,.08);}
            h1{color:#c0392b;font-size:1.4rem;margin:0 0 12px;}
            .small{color:#888;font-size:.85rem;margin-top:18px;}
            a{color:#0f1e36;}
            pre{background:#1e293b;color:#e2e8f0;padding:14px;border-radius:6px;font-size:.78rem;overflow-x:auto;line-height:1.5;}
            .err-type{background:#fee2e2;color:#991b1b;padding:3px 10px;border-radius:4px;font-weight:700;display:inline-block;}
            .err-msg{background:#fef3c7;padding:12px 14px;border-radius:6px;border-left:4px solid #f59e0b;margin:14px 0;font-family:monospace;font-size:.9rem;color:#78350f;}
            .err-loc{font-family:monospace;font-size:.82rem;color:#475569;background:#f1f5f9;padding:8px 12px;border-radius:4px;margin:10px 0;}
            .badge{background:#7c3aed;color:#fff;padding:3px 10px;border-radius:4px;font-size:.75rem;font-weight:700;margin-left:8px;}
        </style></head><body><div class="card">';
        echo '<h1>⚠️ Une erreur est survenue';
        if ($isSuperAdmin) echo '<span class="badge">🛡️ Détails Super-Admin</span>';
        echo '</h1>';
        echo '<p>Nous sommes désolés, une erreur inattendue s\'est produite. Nos équipes ont été notifiées et travaillent sur le problème.</p>';
        echo '<p><a href="/">← Retour à l\'accueil</a></p>';

        if ($showDetails) {
            echo '<hr><h3>🔍 Détails de l\'erreur ' . ($isDev ? '(mode dev)' : '(super-admin)') . '</h3>';
            echo '<p><span class="err-type">' . htmlspecialchars(get_class($e)) . '</span></p>';
            echo '<div class="err-msg">' . htmlspecialchars($e->getMessage()) . '</div>';
            echo '<div class="err-loc">📁 ' . htmlspecialchars($e->getFile()) . ' <strong>ligne ' . $e->getLine() . '</strong></div>';
            echo '<h4 style="margin-top:18px;">Stack trace</h4>';
            echo '<pre>' . htmlspecialchars($e->getTraceAsString()) . '</pre>';

            // Si c'est une erreur SQL, afficher éventuellement la requête
            if ($e instanceof \PDOException) {
                echo '<p style="color:#dc2626;font-weight:600;">💾 Erreur base de données détectée</p>';
            }
        }

        echo '<p class="small">Code d\'erreur : ' . date('YmdHis') . '</p>';
        echo '</div></body></html>';
    }
}
