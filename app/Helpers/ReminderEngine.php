<?php
/**
 * ReminderEngine — Moteur de rappels automatiques.
 *
 * Détecte les événements qui méritent un rappel (factures à échéance,
 * tâches en retard, événements fiscaux imminents, etc.) et crée
 * des notifications pour les bons utilisateurs, sans doublon.
 *
 * Utilisé par /cron/rappels_runner.php (à lancer toutes les heures via cron).
 */
class ReminderEngine
{
    /**
     * Catalogue des règles disponibles.
     * Cette info est utilisée par l'UI ET par le runner.
     */
    public static function catalog(): array
    {
        return [
            // ---- FACTURES ----
            'invoice_due_soon' => [
                'category'  => 'Factures',
                'icon'      => '📅',
                'label'     => 'Facture proche de son échéance',
                'desc'      => "Prévient les responsables quand une facture approche de son échéance (par défaut : 7 jours avant).",
                'params'    => [
                    'days_before' => ['label' => 'Nombre de jours avant échéance', 'default' => 7, 'min' => 1, 'max' => 60],
                ],
                'target'    => 'Administrateurs du cabinet',
            ],
            'invoice_overdue_1d' => [
                'category'  => 'Factures',
                'icon'      => '⚠️',
                'label'     => 'Facture échue (J+1)',
                'desc'      => "Alerte le lendemain de la date d'échéance si la facture n'est pas payée.",
                'params'    => [
                    'days_after' => ['label' => 'Nombre de jours après échéance', 'default' => 1, 'min' => 1, 'max' => 7],
                ],
                'target'    => 'Administrateurs du cabinet',
            ],
            'invoice_overdue_15d' => [
                'category'  => 'Factures',
                'icon'      => '🔔',
                'label'     => 'Relance importante (J+15)',
                'desc'      => "Relance après 15 jours de retard de paiement.",
                'params'    => [
                    'days_after' => ['label' => 'Nombre de jours après échéance', 'default' => 15, 'min' => 7, 'max' => 30],
                ],
                'target'    => 'Administrateurs du cabinet',
            ],
            'invoice_overdue_30d' => [
                'category'  => 'Factures',
                'icon'      => '🚨',
                'label'     => 'Relance critique (J+30)',
                'desc'      => "Rappel critique après 30 jours : penser à la mise en recouvrement.",
                'params'    => [
                    'days_after' => ['label' => 'Nombre de jours après échéance', 'default' => 30, 'min' => 15, 'max' => 90],
                ],
                'target'    => 'Administrateurs du cabinet',
            ],

            // ---- TÂCHES ----
            'task_overdue' => [
                'category'  => 'Tâches',
                'icon'      => '⏰',
                'label'     => 'Tâche en retard',
                'desc'      => "Alerte le collaborateur assigné dès qu'une tâche dépasse son échéance.",
                'params'    => [],
                'target'    => 'Collaborateur assigné',
            ],
            'task_due_today' => [
                'category'  => 'Tâches',
                'icon'      => '📋',
                'label'     => 'Tâches à faire aujourd\'hui',
                'desc'      => "Notification du matin avec la liste des tâches dont l'échéance est aujourd'hui.",
                'params'    => [],
                'target'    => 'Collaborateur assigné',
            ],

            // ---- ÉVÉNEMENTS FISCAUX ----
            'fiscal_event_j1' => [
                'category'  => 'Calendrier fiscal',
                'icon'      => '📆',
                'label'     => 'Événement fiscal demain',
                'desc'      => "Alerte la veille d'un événement fiscal (déclaration TVA, IS, etc.).",
                'params'    => [],
                'target'    => 'Administrateurs + Experts-comptables',
            ],

            // ---- PIÈCES COMPTABLES ----
            'piece_new' => [
                'category'  => 'Pièces comptables',
                'icon'      => '📄',
                'label'     => 'Nouvelle pièce reçue',
                'desc'      => "Notifie le responsable du dossier quand un client dépose une nouvelle pièce comptable (statut 'reçu').",
                'params'    => [],
                'target'    => 'Responsable du dossier',
            ],

            // ---- PLATEFORME (règles SYSTÈME, non affichées aux cabinets) ----
            'trial_expiring' => [
                'category'  => 'Plateforme',
                'icon'      => '🕐',
                'label'     => 'Abonnement expire bientôt',
                'desc'      => "Prévient l'administrateur quand la période d'essai ou l'abonnement du cabinet expire bientôt.",
                'system'    => true,  // ⚠️ Règle système : cachée de l'UI cabinet, toujours active
                'params'    => [
                    'days_before' => ['label' => 'Jours avant expiration', 'default' => 7, 'min' => 1, 'max' => 30],
                ],
                'target'    => 'Administrateurs du cabinet',
            ],
        ];
    }

    /**
     * Lance TOUTES les règles activées pour un cabinet donné.
     * Retourne un tableau [code => nb_envoyés].
     */
    public function runForCabinet(int $cabinetId): array
    {
        $db = Database::getInstance();
        $results = [];

        $stmt = $db->prepare("SELECT * FROM reminder_rules WHERE cabinet_id = ? AND is_enabled = 1");
        $stmt->execute([$cabinetId]);
        $rules = $stmt->fetchAll();

        foreach ($rules as $rule) {
            $method = 'run_' . $rule['code'];
            if (!method_exists($this, $method)) {
                continue; // règle inconnue, ignorer
            }
            $config = $rule['config'] ? (json_decode($rule['config'], true) ?: []) : [];
            try {
                $count = $this->$method($cabinetId, $config);
            } catch (Throwable $e) {
                error_log("[ReminderEngine] Erreur règle {$rule['code']} cabinet {$cabinetId} : " . $e->getMessage());
                $count = 0;
            }
            $results[$rule['code']] = $count;

            // Mise à jour stats
            $db->prepare("UPDATE reminder_rules SET last_run_at = NOW(), last_count = ? WHERE id = ?")
                ->execute([$count, $rule['id']]);
        }

        return $results;
    }

    /**
     * Lance pour tous les cabinets actifs.
     */
    public function runForAll(): array
    {
        $db = Database::getInstance();
        $cabinets = $db->query("SELECT id, name FROM cabinets WHERE status IN ('active','trial') AND deleted_at IS NULL")->fetchAll();

        $summary = [];
        foreach ($cabinets as $cab) {
            $summary[$cab['name']] = $this->runForCabinet((int)$cab['id']);
        }
        return $summary;
    }

    // ========================================================================
    // RÈGLES INDIVIDUELLES
    // Chaque méthode run_* retourne le nombre de notifications créées.
    // ========================================================================

    private function run_invoice_due_soon(int $cabinetId, array $config): int
    {
        $days = (int)($config['days_before'] ?? 7);
        $db = Database::getInstance();

        $stmt = $db->prepare("
            SELECT i.id, i.ref, i.total_ttc, i.date_echeance, c.name AS client_name
            FROM invoices i
            LEFT JOIN clients c ON i.client_id = c.id
            WHERE i.cabinet_id = ?
              AND i.deleted_at IS NULL
              AND i.status IN ('envoyee','partielle')
              AND i.date_echeance = DATE_ADD(CURDATE(), INTERVAL ? DAY)
        ");
        $stmt->execute([$cabinetId, $days]);
        $invoices = $stmt->fetchAll();

        $admins = $this->getAdmins($cabinetId);
        $count = 0;

        foreach ($invoices as $inv) {
            $title   = "Facture à échéance dans {$days} jours";
            $message = "Facture {$inv['ref']} de " . ($inv['client_name'] ?? 'client inconnu')
                     . " (" . number_format((float)$inv['total_ttc'], 2, ',', ' ') . " DH)"
                     . " arrive à échéance le " . date('d/m/Y', strtotime($inv['date_echeance']));

            foreach ($admins as $userId) {
                if ($this->sendReminder($cabinetId, 'invoice_due_soon', 'invoice', (int)$inv['id'], $userId, 'info', $title, $message, '/facturation/factures')) {
                    $count++;
                }
            }
        }
        return $count;
    }

    private function run_invoice_overdue_1d(int $cabinetId, array $config): int
    {
        return $this->runInvoiceOverdue($cabinetId, (int)($config['days_after'] ?? 1), 'invoice_overdue_1d', 'Facture échue depuis hier', 'warning');
    }
    private function run_invoice_overdue_15d(int $cabinetId, array $config): int
    {
        return $this->runInvoiceOverdue($cabinetId, (int)($config['days_after'] ?? 15), 'invoice_overdue_15d', 'Relance importante : facture échue depuis 15 jours', 'warning');
    }
    private function run_invoice_overdue_30d(int $cabinetId, array $config): int
    {
        return $this->runInvoiceOverdue($cabinetId, (int)($config['days_after'] ?? 30), 'invoice_overdue_30d', 'Relance critique : facture échue depuis 30 jours', 'error');
    }

    private function runInvoiceOverdue(int $cabinetId, int $daysAfter, string $ruleCode, string $title, string $notifType): int
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT i.id, i.ref, i.total_ttc, i.date_echeance, c.name AS client_name
            FROM invoices i
            LEFT JOIN clients c ON i.client_id = c.id
            WHERE i.cabinet_id = ?
              AND i.deleted_at IS NULL
              AND i.status IN ('envoyee','partielle','impayee')
              AND i.date_echeance = DATE_SUB(CURDATE(), INTERVAL ? DAY)
        ");
        $stmt->execute([$cabinetId, $daysAfter]);
        $invoices = $stmt->fetchAll();

        $admins = $this->getAdmins($cabinetId);
        $count = 0;

        foreach ($invoices as $inv) {
            $message = "Facture {$inv['ref']} de " . ($inv['client_name'] ?? 'client inconnu')
                     . " (" . number_format((float)$inv['total_ttc'], 2, ',', ' ') . " DH)"
                     . " est impayée depuis {$daysAfter} jour(s). Penser à relancer le client.";
            foreach ($admins as $userId) {
                if ($this->sendReminder($cabinetId, $ruleCode, 'invoice', (int)$inv['id'], $userId, $notifType, $title, $message, '/facturation/factures')) {
                    $count++;
                }
            }
        }
        return $count;
    }

    private function run_task_overdue(int $cabinetId, array $config): int
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT t.id, t.label, t.assigned_to, t.due_date, m.label AS mission_label, d.label AS dossier_label
            FROM taches t
            LEFT JOIN missions m ON t.mission_id = m.id
            LEFT JOIN dossiers d ON m.dossier_id = d.id
            WHERE t.cabinet_id = ?
              AND t.deleted_at IS NULL
              AND t.status NOT IN ('termine')
              AND t.due_date IS NOT NULL
              AND t.due_date < CURDATE()
              AND t.assigned_to IS NOT NULL
        ");
        $stmt->execute([$cabinetId]);
        $tasks = $stmt->fetchAll();

        $count = 0;
        foreach ($tasks as $t) {
            $daysLate = (int)((strtotime(date('Y-m-d')) - strtotime($t['due_date'])) / 86400);
            $title = "Tâche en retard de {$daysLate} jour(s)";
            $message = "La tâche « {$t['label']} » (mission : {$t['mission_label']}, dossier : {$t['dossier_label']}) était due le " . date('d/m/Y', strtotime($t['due_date']));
            if ($this->sendReminder($cabinetId, 'task_overdue', 'tache', (int)$t['id'], (int)$t['assigned_to'], 'warning', $title, $message, '/mes-taches')) {
                $count++;
            }
        }
        return $count;
    }

    private function run_task_due_today(int $cabinetId, array $config): int
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT t.id, t.label, t.assigned_to, m.label AS mission_label
            FROM taches t
            LEFT JOIN missions m ON t.mission_id = m.id
            WHERE t.cabinet_id = ?
              AND t.deleted_at IS NULL
              AND t.status NOT IN ('termine')
              AND t.due_date = CURDATE()
              AND t.assigned_to IS NOT NULL
        ");
        $stmt->execute([$cabinetId]);
        $tasks = $stmt->fetchAll();

        $count = 0;
        foreach ($tasks as $t) {
            $title = 'Tâche à faire aujourd\'hui';
            $message = "« {$t['label']} »" . ($t['mission_label'] ? " — mission : {$t['mission_label']}" : '');
            if ($this->sendReminder($cabinetId, 'task_due_today', 'tache', (int)$t['id'], (int)$t['assigned_to'], 'info', $title, $message, '/mes-taches')) {
                $count++;
            }
        }
        return $count;
    }

    private function run_fiscal_event_j1(int $cabinetId, array $config): int
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT id, title, date
            FROM fiscal_events
            WHERE cabinet_id = ?
              AND date = DATE_ADD(CURDATE(), INTERVAL 1 DAY)
        ");
        $stmt->execute([$cabinetId]);
        $events = $stmt->fetchAll();

        $targets = $this->getAdminsAndExperts($cabinetId);
        $count = 0;
        foreach ($events as $ev) {
            $title = '📆 Événement fiscal demain';
            $message = $ev['title'] . ' — échéance le ' . date('d/m/Y', strtotime($ev['date']));
            foreach ($targets as $userId) {
                if ($this->sendReminder($cabinetId, 'fiscal_event_j1', 'fiscal_event', (int)$ev['id'], $userId, 'warning', $title, $message, '/calendrier')) {
                    $count++;
                }
            }
        }
        return $count;
    }

    private function run_piece_new(int $cabinetId, array $config): int
    {
        $db = Database::getInstance();
        // Pièces reçues dans les dernières 24h, non encore traitées
        $stmt = $db->prepare("
            SELECT p.id, p.label, p.dossier_id, d.label AS dossier_label, d.responsable_id
            FROM pieces_comptables p
            LEFT JOIN dossiers d ON p.dossier_id = d.id
            WHERE p.cabinet_id = ?
              AND p.status = 'recu'
              AND p.created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
              AND d.responsable_id IS NOT NULL
        ");
        $stmt->execute([$cabinetId]);
        $pieces = $stmt->fetchAll();

        $count = 0;
        foreach ($pieces as $p) {
            $title = '📄 Nouvelle pièce reçue';
            $message = "Pièce « {$p['label']} » reçue pour le dossier {$p['dossier_label']}. À traiter.";
            if ($this->sendReminder($cabinetId, 'piece_new', 'piece', (int)$p['id'], (int)$p['responsable_id'], 'info', $title, $message, '/pieces')) {
                $count++;
            }
        }
        return $count;
    }

    private function run_trial_expiring(int $cabinetId, array $config): int
    {
        $days = (int)($config['days_before'] ?? 7);
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT id, name, trial_ends_at
            FROM cabinets
            WHERE id = ?
              AND status = 'trial'
              AND trial_ends_at = DATE_ADD(CURDATE(), INTERVAL ? DAY)
        ");
        $stmt->execute([$cabinetId, $days]);
        $cabinet = $stmt->fetch();
        if (!$cabinet) return 0;

        $admins = $this->getAdmins($cabinetId);
        $count = 0;
        $title = "🕐 Votre période d'essai expire dans {$days} jours";
        $message = "La période d'essai du cabinet « {$cabinet['name']} » se termine le " . date('d/m/Y', strtotime($cabinet['trial_ends_at']))
                 . ". Contactez l'administrateur pour renouveler votre abonnement.";
        foreach ($admins as $userId) {
            if ($this->sendReminder($cabinetId, 'trial_expiring', 'cabinet', (int)$cabinet['id'], $userId, 'warning', $title, $message, '/parametrage/settings')) {
                $count++;
            }
        }
        return $count;
    }

    // ========================================================================
    // HELPERS INTERNES
    // ========================================================================

    /** Créer une notification + historiser pour éviter les doublons. */
    private function sendReminder(int $cabinetId, string $ruleCode, string $entityType, int $entityId, int $userId, string $notifType, string $title, string $message, string $link): bool
    {
        $db = Database::getInstance();

        // Vérifier si déjà envoyé
        $check = $db->prepare("SELECT id FROM reminder_history WHERE cabinet_id = ? AND rule_code = ? AND entity_type = ? AND entity_id = ? AND user_id = ?");
        $check->execute([$cabinetId, $ruleCode, $entityType, $entityId, $userId]);
        if ($check->fetch()) {
            return false; // déjà envoyé, skip
        }

        // Créer la notification
        $db->prepare("INSERT INTO notifications (cabinet_id, user_id, type, title, message, link) VALUES (?, ?, ?, ?, ?, ?)")
            ->execute([$cabinetId, $userId, $notifType, $title, $message, $link]);

        // Historiser
        $db->prepare("INSERT INTO reminder_history (cabinet_id, rule_code, entity_type, entity_id, user_id, sent_at) VALUES (?, ?, ?, ?, ?, NOW())")
            ->execute([$cabinetId, $ruleCode, $entityType, $entityId, $userId]);

        return true;
    }

    /** Retourne les IDs des admins d'un cabinet. */
    private function getAdmins(int $cabinetId): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT u.id
            FROM users u
            JOIN roles r ON u.role_id = r.id
            WHERE u.cabinet_id = ?
              AND u.status = 'active'
              AND u.deleted_at IS NULL
              AND r.name IN ('admin_cabinet','administrateur')
        ");
        $stmt->execute([$cabinetId]);
        $ids = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));

        // Fallback : si aucun admin, prendre tous les users actifs (mieux que rien)
        if (empty($ids)) {
            $stmt = $db->prepare("SELECT id FROM users WHERE cabinet_id = ? AND status = 'active' AND deleted_at IS NULL LIMIT 1");
            $stmt->execute([$cabinetId]);
            $ids = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
        }
        return $ids;
    }

    /** Admins + experts-comptables. */
    private function getAdminsAndExperts(int $cabinetId): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT u.id
            FROM users u
            JOIN roles r ON u.role_id = r.id
            WHERE u.cabinet_id = ?
              AND u.status = 'active'
              AND u.deleted_at IS NULL
              AND r.name IN ('admin_cabinet','administrateur','expert_comptable','expert')
        ");
        $stmt->execute([$cabinetId]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }
}