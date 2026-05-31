<?php
/**
 * RappelsController — Gestion des règles de rappels automatiques.
 * Remplace l'ancien AutomatisationController (stub inutilisable).
 */
class RappelsController
{
    public function index(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        // Charger ou créer les règles pour ce cabinet
        $this->ensureRulesExist($cabinetId);

        $stmt = $db->prepare("SELECT * FROM reminder_rules WHERE cabinet_id = ? ORDER BY code");
        $stmt->execute([$cabinetId]);
        $rules = $stmt->fetchAll();

        // Indexer par code pour accès rapide dans la vue
        $rulesByCode = [];
        foreach ($rules as $r) {
            $r['config_arr'] = $r['config'] ? (json_decode($r['config'], true) ?: []) : [];
            $rulesByCode[$r['code']] = $r;
        }

        $catalog = ReminderEngine::catalog();

        // ⚠️ FILTRAGE : retirer les règles système (réservées au super admin)
        // Les règles marquées 'system' => true ne doivent pas apparaître dans l'UI cabinet
        $catalog = array_filter($catalog, fn($meta) => empty($meta['system']));

        // Grouper par catégorie pour l'affichage
        $catalogByCategory = [];
        foreach ($catalog as $code => $meta) {
            $cat = $meta['category'];
            if (!isset($catalogByCategory[$cat])) $catalogByCategory[$cat] = [];
            $catalogByCategory[$cat][$code] = $meta;
        }

        // Stats : nombre d'envois sur 30 jours
        $stmtStats = $db->prepare("
            SELECT rule_code, COUNT(*) AS cnt
            FROM reminder_history
            WHERE cabinet_id = ? AND sent_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            GROUP BY rule_code
        ");
        $stmtStats->execute([$cabinetId]);
        $stats = [];
        foreach ($stmtStats->fetchAll() as $row) {
            $stats[$row['rule_code']] = (int)$row['cnt'];
        }

        $pageTitle = 'Rappels automatiques';
        ob_start();
        include APP_PATH . '/Views/rappels/index.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * Sauvegarde la config d'une règle (activation, params).
     */
    public function save(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        $code = trim((string)input('code', ''));
        $catalog = ReminderEngine::catalog();
        if (!isset($catalog[$code])) {
            flash('error', 'Règle inconnue.');
            redirect('/rappels');
        }

        // 🔒 SÉCURITÉ : empêcher la modification des règles système depuis l'UI cabinet
        if (!empty($catalog[$code]['system'])) {
            flash('error', 'Cette règle est gérée au niveau de la plateforme et ne peut pas être modifiée ici.');
            redirect('/rappels');
        }

        $isEnabled   = (int)!!input('is_enabled');
        $channelNotif = (int)!!input('channel_notif');

        // Collecter les paramètres autorisés dans le catalogue
        $meta = $catalog[$code];
        $config = [];
        foreach ($meta['params'] as $param => $pmeta) {
            $val = input($param, $pmeta['default']);
            if (is_numeric($val)) {
                $val = (int)$val;
                if (isset($pmeta['min'])) $val = max($pmeta['min'], $val);
                if (isset($pmeta['max'])) $val = min($pmeta['max'], $val);
            }
            $config[$param] = $val;
        }

        // Upsert
        $stmt = $db->prepare("SELECT id FROM reminder_rules WHERE cabinet_id = ? AND code = ?");
        $stmt->execute([$cabinetId, $code]);
        $existing = $stmt->fetch();

        if ($existing) {
            $db->prepare("UPDATE reminder_rules SET is_enabled = ?, channel_notif = ?, config = ? WHERE id = ?")
                ->execute([$isEnabled, $channelNotif, json_encode($config), $existing['id']]);
        } else {
            $db->prepare("INSERT INTO reminder_rules (cabinet_id, code, is_enabled, channel_notif, config) VALUES (?, ?, ?, ?, ?)")
                ->execute([$cabinetId, $code, $isEnabled, $channelNotif, json_encode($config)]);
        }

        Audit::log('reminder_rule_saved', 'reminder_rule', null, null, ['code' => $code, 'enabled' => $isEnabled]);
        flash('success', 'Règle « ' . $meta['label'] . ' » mise à jour.');
        redirect('/rappels');
    }

    /**
     * Lance manuellement le runner pour ce cabinet (bouton "Tester maintenant").
     */
    public function runNow(): void
    {
        $cabinetId = currentCabinetId();
        $engine = new ReminderEngine();
        $results = $engine->runForCabinet($cabinetId);

        $total = array_sum($results);
        if ($total > 0) {
            $summary = [];
            foreach ($results as $code => $count) {
                if ($count > 0) {
                    $meta = ReminderEngine::catalog()[$code] ?? ['label' => $code];
                    $summary[] = "{$count}× " . $meta['label'];
                }
            }
            flash('success', "✅ {$total} rappel(s) envoyé(s) : " . implode(' · ', $summary));
        } else {
            flash('success', 'Aucun nouveau rappel à envoyer (tout est à jour ou déjà notifié).');
        }

        Audit::log('reminders_run_manual', null, null, null, ['total' => $total]);
        redirect('/rappels');
    }

    /**
     * Garantit qu'une ligne reminder_rules existe pour chaque règle du catalogue.
     * Utile pour les cabinets créés avant l'installation de ce module.
     */
    private function ensureRulesExist(int $cabinetId): void
    {
        $db = Database::getInstance();
        $catalog = ReminderEngine::catalog();

        $stmt = $db->prepare("SELECT code FROM reminder_rules WHERE cabinet_id = ?");
        $stmt->execute([$cabinetId]);
        $existing = array_column($stmt->fetchAll(), 'code');

        $missing = array_diff(array_keys($catalog), $existing);
        foreach ($missing as $code) {
            $meta = $catalog[$code];
            $defaults = [];
            foreach ($meta['params'] as $param => $pmeta) {
                $defaults[$param] = $pmeta['default'];
            }
            $db->prepare("INSERT INTO reminder_rules (cabinet_id, code, is_enabled, channel_notif, config) VALUES (?, ?, 1, 1, ?)")
                ->execute([$cabinetId, $code, json_encode($defaults)]);
        }
    }

    /**
     * Redirection depuis les anciennes routes /automatisation.
     * Garde la rétrocompatibilité pour les utilisateurs ayant des favoris.
     */
    public function redirectFromOld(): void
    {
        redirect('/rappels');
    }

    /**
     * Endpoint appelé par le cron Infomaniak.
     * Authentifié uniquement par la clé (pas d'user connecté).
     *
     * URL : https://app.wibida.com/cron/rappels?key=XXXX
     */
    public function cron(): void
    {
        header('Content-Type: text/plain; charset=utf-8');

        $appConfig = require CONFIG_PATH . '/app.php';
        $expectedKey = $appConfig['cron_key'] ?? '';
        $providedKey = input('key', '');

        if (empty($expectedKey) || !hash_equals($expectedKey, (string)$providedKey)) {
            http_response_code(403);
            echo "Accès refusé\n";
            exit;
        }

        echo "Runner rappels — " . date('Y-m-d H:i:s') . "\n";
        echo "========================================\n\n";

        $engine = new ReminderEngine();
        $summary = $engine->runForAll();

        $totalSent = 0;
        foreach ($summary as $cabinetName => $rules) {
            $subtotal = array_sum($rules);
            $totalSent += $subtotal;
            echo "[" . ($subtotal > 0 ? 'OK' : '--') . "] {$cabinetName} : {$subtotal} rappel(s)\n";
        }

        echo "\nTotal : {$totalSent} rappel(s) envoyé(s)\n";
        exit;
    }
}