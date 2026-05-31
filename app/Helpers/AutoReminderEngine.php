<?php
/**
 * CabExpert — Moteur d'auto-relance des factures impayées.
 *
 * Détecte les factures candidates à relance, prépare les emails,
 * et envoie (mode auto) ou met en attente (mode semi).
 *
 * Usage typique (via cron quotidien) :
 *   $engine = new AutoReminderEngine();
 *   $report = $engine->runForCabinet($cabinetId, 'auto'); // n'envoie que les règles auto_send=1
 *   $report = $engine->runForCabinet($cabinetId, 'semi'); // prépare seulement, pas d'envoi
 *   $report = $engine->runForCabinet($cabinetId, 'all');  // mix selon config
 *
 * Usage UI (action manuelle cabinet) :
 *   $candidates = AutoReminderEngine::findCandidateInvoices($cabinetId);
 *   AutoReminderEngine::sendReminderForInvoice($invoiceId, $level, $userId);
 */
class AutoReminderEngine
{
    /** Cooldown : ne pas relancer la même facture plus d'une fois en X jours */
    const COOLDOWN_DAYS = 7;

    /**
     * Trouve les factures candidates à relance pour un cabinet.
     *
     * @param int    $cabinetId
     * @param string $modeFilter  'auto', 'semi', ou 'all'
     * @return array  Liste de candidats : [{invoice, client, rule, level, days_overdue}, ...]
     */
    public static function findCandidateInvoices(int $cabinetId, string $modeFilter = 'all'): array
    {
        if ($cabinetId <= 0) return [];
        $db = Database::getInstance();

        // Récupère les règles actives du cabinet
        $whereMode = '';
        if ($modeFilter === 'auto') $whereMode = " AND auto_send = 1";
        elseif ($modeFilter === 'semi') $whereMode = " AND auto_send = 0";

        $stmt = $db->prepare("
            SELECT * FROM auto_reminder_rules
            WHERE cabinet_id = ? AND is_enabled = 1 $whereMode
            ORDER BY level DESC
        ");
        $stmt->execute([$cabinetId]);
        $rules = $stmt->fetchAll();

        if (empty($rules)) return [];

        // Récupère les factures impayées avec retard
        // Lot 3 : smart skip intégré dans le SQL pour exclure :
        //   - Clients avec relances_disabled = 1 (VIP)
        //   - Factures en litige (dispute_status = 'pending')
        //   - Factures avec paiement reçu dans les 7 derniers jours (le client paie)
        $stmt = $db->prepare("
            SELECT i.*,
                   c.name AS client_name, c.email AS client_email,
                   DATEDIFF(CURDATE(), i.date_echeance) AS days_overdue,
                   (i.total_ttc - i.amount_paid) AS amount_due,
                   (SELECT MAX(p.date) FROM payments p
                    WHERE p.invoice_id = i.id) AS last_payment_date
            FROM invoices i
            JOIN clients c ON c.id = i.client_id
            WHERE i.cabinet_id = ?
              AND i.type = 'facture'
              AND i.status IN ('envoyee', 'impayee', 'partielle')
              AND i.deleted_at IS NULL
              AND i.date_echeance IS NOT NULL
              AND i.date_echeance < CURDATE()
              AND (i.total_ttc - i.amount_paid) > 0
              AND c.email IS NOT NULL
              AND c.email != ''
              AND c.deleted_at IS NULL
              AND COALESCE(c.relances_disabled, 0) = 0
              AND COALESCE(i.dispute_status, 'none') != 'pending'
              AND NOT EXISTS (
                  SELECT 1 FROM payments p
                  WHERE p.invoice_id = i.id
                    AND p.date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
              )
            ORDER BY i.date_echeance ASC
        ");
        $stmt->execute([$cabinetId]);
        $invoices = $stmt->fetchAll();

        if (empty($invoices)) return [];

        // Pour chaque facture, déterminer le niveau de relance applicable
        $candidates = [];
        foreach ($invoices as $inv) {
            $daysOverdue = (int)$inv['days_overdue'];
            $matchedRule = null;

            // Lot 3 : smart skip — si le dernier email envoyé pour cette facture a échoué (failed),
            // on ne relance plus (l'email est probablement cassé)
            if (self::lastEmailFailed((int)$inv['id'])) {
                continue;
            }

            // Cherche la règle de plus haut niveau dont le seuil est atteint
            foreach ($rules as $rule) {
                if ($daysOverdue >= (int)$rule['days_after_due']) {
                    // Vérifier si on n'a pas déjà envoyé ce niveau récemment
                    if (!self::wasRecentlySent((int)$inv['id'], (int)$rule['level'])) {
                        $matchedRule = $rule;
                        break; // règles triées DESC, on prend la première (=plus haut niveau atteint)
                    }
                }
            }

            if ($matchedRule) {
                $candidates[] = [
                    'invoice'      => $inv,
                    'rule'         => $matchedRule,
                    'level'        => (int)$matchedRule['level'],
                    'days_overdue' => $daysOverdue,
                    'amount_due'   => (float)$inv['amount_due'],
                ];
            }
        }

        return $candidates;
    }

    /**
     * Vérifie si le dernier email d'auto-relance pour cette facture a échoué.
     * Si oui, on évite de spammer un email cassé.
     */
    private static function lastEmailFailed(int $invoiceId): bool
    {
        $db = Database::getInstance();
        try {
            $stmt = $db->prepare("
                SELECT el.status
                FROM email_logs el
                WHERE el.invoice_id = ?
                  AND el.template_type LIKE 'auto_reminder_%'
                ORDER BY el.id DESC
                LIMIT 1
            ");
            $stmt->execute([$invoiceId]);
            $status = $stmt->fetchColumn();
            return $status === 'failed';
        } catch (Throwable $e) {
            return false; // table absente : on continue
        }
    }

    /**
     * Vérifie si une facture a déjà reçu une relance pour ce niveau récemment (cooldown).
     */
    private static function wasRecentlySent(int $invoiceId, int $level): bool
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT COUNT(*)
            FROM reminders
            WHERE invoice_id = ?
              AND auto_generated = 1
              AND level = ?
              AND date_sent >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
        ");
        $stmt->execute([$invoiceId, $level, self::COOLDOWN_DAYS]);
        return (int)$stmt->fetchColumn() > 0;
    }

    /**
     * Vérifie qu'aucune relance de niveau supérieur n'a déjà été envoyée pour cette facture.
     * Évite de redescendre les niveaux (si N3 envoyé, ne pas envoyer N1 ou N2).
     */
    private static function hasHigherLevelBeenSent(int $invoiceId, int $currentLevel): bool
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT COUNT(*)
            FROM reminders
            WHERE invoice_id = ?
              AND auto_generated = 1
              AND level > ?
        ");
        $stmt->execute([$invoiceId, $currentLevel]);
        return (int)$stmt->fetchColumn() > 0;
    }

    /**
     * Prépare le contenu de l'email à envoyer (sans envoyer).
     * Remplace les variables du template.
     *
     * @return array  ['subject' => ..., 'body_html' => ..., 'to' => ..., 'cc' => ...]
     */
    public static function prepareReminder(array $candidate): array
    {
        $invoice = $candidate['invoice'];
        $rule = $candidate['rule'];
        $cabinetId = (int)$invoice['cabinet_id'];

        // Cabinet info pour signature
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT name, email, phone, address FROM cabinets WHERE id = ?");
        $stmt->execute([$cabinetId]);
        $cabinet = $stmt->fetch() ?: [];

        $signature = self::buildSignature($cabinet);

        // Variables disponibles dans le template
        $vars = [
            '{{client.name}}'           => (string)($invoice['client_name'] ?? ''),
            '{{invoice.ref}}'           => (string)($invoice['ref'] ?? ''),
            '{{invoice.total_ttc}}'     => self::formatMoney((float)$invoice['total_ttc'], (string)($invoice['currency'] ?? 'MAD')),
            '{{invoice.amount_due}}'    => self::formatMoney((float)$invoice['amount_due'], (string)($invoice['currency'] ?? 'MAD')),
            '{{invoice.amount_paid}}'   => self::formatMoney((float)$invoice['amount_paid'], (string)($invoice['currency'] ?? 'MAD')),
            '{{invoice.date_emission}}' => self::formatDate((string)($invoice['date_emission'] ?? '')),
            '{{invoice.date_echeance}}' => self::formatDate((string)($invoice['date_echeance'] ?? '')),
            '{{invoice.days_overdue}}'  => (string)($candidate['days_overdue'] ?? 0),
            '{{cabinet.name}}'          => (string)($cabinet['name'] ?? ''),
            '{{cabinet.signature}}'     => $signature,
        ];

        $subject = strtr((string)$rule['subject'], $vars);
        $bodyHtml = strtr((string)$rule['template_html'], $vars);

        // Wrap dans une mise en page propre
        $bodyHtml = self::wrapHtmlEmail($bodyHtml, $cabinet);

        return [
            'subject'   => $subject,
            'body_html' => $bodyHtml,
            'to'        => (string)$invoice['client_email'],
            'cc'        => '',
            'cabinet_id'=> $cabinetId,
            'invoice_id'=> (int)$invoice['id'],
        ];
    }

    /**
     * Envoie une relance pour une facture donnée.
     *
     * @param int      $invoiceId
     * @param int      $level     1, 2, 3 ou 4
     * @param int|null $userId    Qui déclenche (null = cron)
     * @return array  ['success' => bool, 'reminder_id' => ?int, 'error' => ?string]
     */
    public static function sendReminderForInvoice(int $invoiceId, int $level, ?int $userId = null): array
    {
        $db = Database::getInstance();

        // Charger facture + client + règle
        $stmt = $db->prepare("
            SELECT i.*,
                   c.name AS client_name, c.email AS client_email,
                   DATEDIFF(CURDATE(), i.date_echeance) AS days_overdue,
                   (i.total_ttc - i.amount_paid) AS amount_due
            FROM invoices i
            JOIN clients c ON c.id = i.client_id
            WHERE i.id = ? AND i.deleted_at IS NULL AND c.deleted_at IS NULL
            LIMIT 1
        ");
        $stmt->execute([$invoiceId]);
        $invoice = $stmt->fetch();

        if (!$invoice) {
            return ['success' => false, 'error' => 'Facture introuvable'];
        }
        if (empty($invoice['client_email'])) {
            return ['success' => false, 'error' => 'Email client manquant'];
        }
        if (!filter_var($invoice['client_email'], FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'error' => 'Email client invalide'];
        }

        // Charger la règle correspondante
        $stmt = $db->prepare("
            SELECT * FROM auto_reminder_rules
            WHERE cabinet_id = ? AND level = ? AND is_enabled = 1
            LIMIT 1
        ");
        $stmt->execute([(int)$invoice['cabinet_id'], $level]);
        $rule = $stmt->fetch();

        if (!$rule) {
            return ['success' => false, 'error' => 'Règle de relance niveau ' . $level . ' non configurée'];
        }

        // Préparation contenu
        $candidate = [
            'invoice'      => $invoice,
            'rule'         => $rule,
            'level'        => $level,
            'days_overdue' => (int)$invoice['days_overdue'],
            'amount_due'   => (float)$invoice['amount_due'],
        ];
        $email = self::prepareReminder($candidate);

        // Envoi via EmailService (qui gère SMTP, logs, tracking)
        $result = EmailService::send([
            'cabinet_id'    => (int)$invoice['cabinet_id'],
            'to'            => $email['to'],
            'subject'       => $email['subject'],
            'body_html'     => $email['body_html'],
            'invoice_id'    => $invoiceId,
            'template_type' => 'auto_reminder_l' . $level,
            'sent_by'       => $userId,
            'tracking'      => true,
        ]);

        if (empty($result['success'])) {
            return ['success' => false, 'error' => $result['error'] ?? 'Erreur SMTP inconnue'];
        }

        // Trace dans table reminders
        $db->prepare("
            INSERT INTO reminders (cabinet_id, invoice_id, type, date_sent, message, status, email_log_id, auto_generated, level, created_at)
            VALUES (?, ?, 'email', CURDATE(), ?, 'envoyee', ?, 1, ?, NOW())
        ")->execute([
            (int)$invoice['cabinet_id'],
            $invoiceId,
            mb_substr($email['subject'], 0, 500),
            $result['log_id'] ?? null,
            $level,
        ]);
        $reminderId = (int)$db->lastInsertId();

        return [
            'success'     => true,
            'reminder_id' => $reminderId,
            'log_id'      => $result['log_id'] ?? null,
        ];
    }

    /**
     * Lance le moteur pour un cabinet (utilisé par cron).
     *
     * @param int    $cabinetId
     * @param string $mode  'auto' (envoie auto_send=1), 'semi' (prépare seulement), 'all'
     * @return array  Rapport d'exécution
     */
    public function runForCabinet(int $cabinetId, string $mode = 'auto'): array
    {
        $report = [
            'cabinet_id' => $cabinetId,
            'mode'       => $mode,
            'candidates' => 0,
            'sent'       => 0,
            'errors'     => 0,
            'skipped'    => 0,
            'details'    => [],
        ];

        $candidates = self::findCandidateInvoices($cabinetId, $mode === 'all' ? 'all' : 'auto');
        $report['candidates'] = count($candidates);

        if (empty($candidates)) {
            return $report;
        }

        foreach ($candidates as $cand) {
            $invoiceId = (int)$cand['invoice']['id'];
            $level = (int)$cand['level'];
            $autoSend = (int)$cand['rule']['auto_send'] === 1;

            // Mode 'semi' : prépare seulement, pas d'envoi
            if ($mode === 'semi' || ($mode === 'all' && !$autoSend)) {
                $report['skipped']++;
                $report['details'][] = [
                    'invoice_id' => $invoiceId,
                    'invoice_ref'=> $cand['invoice']['ref'],
                    'level'      => $level,
                    'action'     => 'queued_semi_auto',
                ];
                continue;
            }

            // Mode 'auto' (ou 'all' avec auto_send=1) : envoi
            $result = self::sendReminderForInvoice($invoiceId, $level, null);
            if (!empty($result['success'])) {
                $report['sent']++;
                $report['details'][] = [
                    'invoice_id' => $invoiceId,
                    'invoice_ref'=> $cand['invoice']['ref'],
                    'level'      => $level,
                    'action'     => 'sent',
                    'reminder_id'=> $result['reminder_id'] ?? null,
                ];
            } else {
                $report['errors']++;
                $report['details'][] = [
                    'invoice_id' => $invoiceId,
                    'invoice_ref'=> $cand['invoice']['ref'],
                    'level'      => $level,
                    'action'     => 'error',
                    'error'      => $result['error'] ?? 'inconnu',
                ];
            }
        }

        return $report;
    }

    /**
     * Stats : combien de relances candidates en attente pour un cabinet (badge sidebar).
     */
    public static function countPendingForCabinet(int $cabinetId): int
    {
        $candidates = self::findCandidateInvoices($cabinetId, 'semi');
        return count($candidates);
    }

    /**
     * Lot 3 — Statistiques détaillées des relances envoyées par un cabinet.
     *
     * @param int $cabinetId
     * @param int $days       Période en jours (default 90)
     * @return array
     */
    public static function getStats(int $cabinetId, int $days = 90): array
    {
        // Garde-fou global : si une requête plante (colonne manquante, etc.),
        // on retourne des stats vides plutôt que de crasher la page.
        try {
            return self::computeStats($cabinetId, $days);
        } catch (Throwable $e) {
            error_log('[CabExpert] AutoReminderEngine::getStats failed: ' . $e->getMessage());
            return [
                'period_days'      => $days,
                'by_level'         => ['1' => 0, '2' => 0, '3' => 0, '4' => 0, 'total' => 0],
                'email_total'      => 0,
                'email_opened'     => 0,
                'email_clicked'    => 0,
                'email_failed'     => 0,
                'open_rate'        => 0,
                'click_rate'       => 0,
                'fail_rate'        => 0,
                'nb_relancees'     => 0,
                'nb_converties'    => 0,
                'conversion_rate'  => 0,
                'top_clients'      => [],
                'monthly'          => [],
                'error'            => $e->getMessage(),
            ];
        }
    }

    /**
     * Implémentation interne du calcul (encapsulée pour le try/catch global de getStats).
     */
    private static function computeStats(int $cabinetId, int $days): array
    {
        $db = Database::getInstance();
        $since = date('Y-m-d', strtotime("-$days days"));

        // 1. Total envoyé par niveau
        $stmt = $db->prepare("
            SELECT COALESCE(level, 0) AS level, COUNT(*) AS nb
            FROM reminders
            WHERE cabinet_id = ? AND auto_generated = 1
              AND date_sent >= ?
            GROUP BY level
            ORDER BY level
        ");
        $stmt->execute([$cabinetId, $since]);
        $byLevel = ['1' => 0, '2' => 0, '3' => 0, '4' => 0, 'total' => 0];
        foreach ($stmt->fetchAll() as $r) {
            $lvl = (int)$r['level'];
            if ($lvl >= 1 && $lvl <= 4) {
                $byLevel[(string)$lvl] = (int)$r['nb'];
                $byLevel['total'] += (int)$r['nb'];
            }
        }

        // 2. Taux d'ouverture / clic via email_logs
        $stmt = $db->prepare("
            SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN el.status = 'sent' OR el.status = 'opened' OR el.status = 'clicked' THEN 1 ELSE 0 END) AS sent,
                SUM(CASE WHEN el.opened_at IS NOT NULL THEN 1 ELSE 0 END) AS opened,
                SUM(CASE WHEN el.clicked_at IS NOT NULL THEN 1 ELSE 0 END) AS clicked,
                SUM(CASE WHEN el.status = 'failed' THEN 1 ELSE 0 END) AS failed
            FROM email_logs el
            WHERE el.cabinet_id = ?
              AND el.template_type LIKE 'auto_reminder_%'
              AND el.created_at >= ?
        ");
        $stmt->execute([$cabinetId, $since . ' 00:00:00']);
        $emailStats = $stmt->fetch() ?: ['total' => 0, 'sent' => 0, 'opened' => 0, 'clicked' => 0, 'failed' => 0];
        $totalEmails = (int)$emailStats['total'];

        $openRate = $totalEmails > 0 ? round(($emailStats['opened'] / $totalEmails) * 100, 1) : 0;
        $clickRate = $totalEmails > 0 ? round(($emailStats['clicked'] / $totalEmails) * 100, 1) : 0;
        $failRate = $totalEmails > 0 ? round(($emailStats['failed'] / $totalEmails) * 100, 1) : 0;

        // 3. Taux de conversion : factures payées dans les 14 jours suivant la relance
        // Utilise la table payments (pas de colonne paid_date sur invoices)
        try {
            $stmt = $db->prepare("
                SELECT COUNT(DISTINCT r.invoice_id) AS nb_relancees,
                       SUM(
                           CASE WHEN i.status = 'payee'
                                AND EXISTS (
                                    SELECT 1 FROM payments p
                                    WHERE p.invoice_id = i.id
                                      AND p.date BETWEEN r.date_sent AND DATE_ADD(r.date_sent, INTERVAL 14 DAY)
                                )
                                THEN 1 ELSE 0 END
                       ) AS nb_converties
                FROM reminders r
                JOIN invoices i ON i.id = r.invoice_id
                WHERE r.cabinet_id = ? AND r.auto_generated = 1
                  AND r.date_sent >= ?
            ");
            $stmt->execute([$cabinetId, $since]);
            $convRow = $stmt->fetch() ?: ['nb_relancees' => 0, 'nb_converties' => 0];
        } catch (Throwable $e) {
            $convRow = ['nb_relancees' => 0, 'nb_converties' => 0];
        }
        $nbRelancees = (int)($convRow['nb_relancees'] ?? 0);
        $nbConverties = (int)($convRow['nb_converties'] ?? 0);
        $conversionRate = $nbRelancees > 0 ? round(($nbConverties / $nbRelancees) * 100, 1) : 0;

        // 4. Top 10 clients avec le plus de relances reçues
        $stmt = $db->prepare("
            SELECT c.id, c.name, COUNT(r.id) AS nb_relances,
                   SUM(CASE WHEN r.level = 4 THEN 1 ELSE 0 END) AS nb_lvl4
            FROM reminders r
            JOIN invoices i ON i.id = r.invoice_id
            JOIN clients c ON c.id = i.client_id
            WHERE r.cabinet_id = ? AND r.auto_generated = 1
              AND r.date_sent >= ?
            GROUP BY c.id
            ORDER BY nb_relances DESC
            LIMIT 10
        ");
        $stmt->execute([$cabinetId, $since]);
        $topClients = $stmt->fetchAll();

        // 5. Évolution mensuelle (6 derniers mois)
        $monthly = [];
        for ($i = 5; $i >= 0; $i--) {
            $monthStart = date('Y-m-01', strtotime("-$i months"));
            $monthEnd = date('Y-m-t', strtotime("-$i months"));
            $stmt = $db->prepare("
                SELECT COUNT(*) AS nb
                FROM reminders
                WHERE cabinet_id = ? AND auto_generated = 1
                  AND date_sent BETWEEN ? AND ?
            ");
            $stmt->execute([$cabinetId, $monthStart, $monthEnd]);
            $monthly[] = [
                'label' => self::moisFr((int)date('n', strtotime($monthStart))),
                'short' => mb_substr(self::moisFr((int)date('n', strtotime($monthStart))), 0, 3),
                'count' => (int)$stmt->fetchColumn(),
            ];
        }

        return [
            'period_days'      => $days,
            'by_level'         => $byLevel,
            'email_total'      => $totalEmails,
            'email_opened'     => (int)$emailStats['opened'],
            'email_clicked'    => (int)$emailStats['clicked'],
            'email_failed'     => (int)$emailStats['failed'],
            'open_rate'        => $openRate,
            'click_rate'       => $clickRate,
            'fail_rate'        => $failRate,
            'nb_relancees'     => $nbRelancees,
            'nb_converties'    => $nbConverties,
            'conversion_rate'  => $conversionRate,
            'top_clients'      => $topClients,
            'monthly'          => $monthly,
        ];
    }

    private static function moisFr(int $m): string
    {
        $mois = ['', 'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];
        return $mois[$m] ?? '';
    }

    // ============================================================
    // HELPERS PRIVÉS
    // ============================================================

    private static function buildSignature(array $cabinet): string
    {
        $parts = [];
        if (!empty($cabinet['name'])) $parts[] = '<strong>' . htmlspecialchars((string)$cabinet['name'], ENT_QUOTES, 'UTF-8') . '</strong>';
        if (!empty($cabinet['address'])) $parts[] = htmlspecialchars((string)$cabinet['address'], ENT_QUOTES, 'UTF-8');
        if (!empty($cabinet['phone'])) $parts[] = '📞 ' . htmlspecialchars((string)$cabinet['phone'], ENT_QUOTES, 'UTF-8');
        if (!empty($cabinet['email'])) $parts[] = '✉️ ' . htmlspecialchars((string)$cabinet['email'], ENT_QUOTES, 'UTF-8');
        return implode('<br>', $parts);
    }

    private static function wrapHtmlEmail(string $bodyHtml, array $cabinet): string
    {
        $cabinetName = htmlspecialchars((string)($cabinet['name'] ?? 'CabExpert'), ENT_QUOTES, 'UTF-8');
        return '<!DOCTYPE html>
<html><head><meta charset="UTF-8"></head>
<body style="font-family: Arial, sans-serif; color: #1f2937; line-height: 1.5; max-width: 600px; margin: 0 auto; padding: 20px;">
<div style="border-top: 4px solid #1a2d4a; padding: 20px 0;">
' . $bodyHtml . '
</div>
<hr style="border: 0; border-top: 1px solid #e5e7eb; margin: 24px 0;">
<p style="font-size: 12px; color: #94a3b8; text-align: center;">Email envoyé automatiquement par ' . $cabinetName . '</p>
</body></html>';
    }

    private static function formatMoney(float $amount, string $currency = 'MAD'): string
    {
        return number_format($amount, 2, ',', ' ') . ' ' . $currency;
    }

    private static function formatDate(string $date): string
    {
        if (empty($date)) return '';
        $ts = strtotime($date);
        if (!$ts) return $date;
        return date('d/m/Y', $ts);
    }
}
