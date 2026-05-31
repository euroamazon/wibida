<?php
/**
 * CabExpert — NotificationTriggers
 *
 * Service qui scan les données et crée des notifications pour des événements clés.
 * Peut être appelé :
 *   - Manuellement via /cron/notification-triggers (super-admin)
 *   - Par un cron quotidien (recommandé)
 *
 * Ne génère pas de doublons (vérifie qu'une notif similaire n'a pas déjà été
 * créée dans les dernières 24h).
 */
class NotificationTriggers
{
    /**
     * Scanne tous les cabinets et crée les notifications nécessaires.
     */
    public static function runAll(): array
    {
        $db = Database::getInstance();
        $stats = ['created' => 0, 'skipped' => 0];

        // Pour chaque cabinet actif
        $cabinets = $db->query("SELECT id, name FROM cabinets WHERE deleted_at IS NULL")->fetchAll();

        foreach ($cabinets as $cabinet) {
            $cabinetId = (int)$cabinet['id'];
            $stats['created'] += self::scanInvoicesOverdue($cabinetId);
            $stats['created'] += self::scanFiscalDeadlines($cabinetId);
            $stats['created'] += self::scanRecentPayments($cabinetId);
        }

        return $stats;
    }

    /**
     * Notifs pour les factures en retard (> 7 jours).
     * Notifie l'admin du cabinet.
     */
    private static function scanInvoicesOverdue(int $cabinetId): int
    {
        $db = Database::getInstance();
        $created = 0;

        // Trouver les admins du cabinet
        $stmt = $db->prepare("
            SELECT u.id FROM users u
             WHERE u.cabinet_id = ? AND u.deleted_at IS NULL
               AND (u.role = 'cabinet_admin' OR u.role = 'admin')
        ");
        $stmt->execute([$cabinetId]);
        $admins = $stmt->fetchAll(PDO::FETCH_COLUMN);

        if (empty($admins)) return 0;

        // Factures en retard de plus de 7 jours
        $stmt = $db->prepare("
            SELECT i.id, i.ref, c.name AS client_name,
                   DATEDIFF(CURDATE(), i.date_echeance) AS days_overdue
              FROM invoices i
              LEFT JOIN clients c ON c.id = i.client_id
             WHERE i.cabinet_id = ?
               AND i.deleted_at IS NULL
               AND i.status IN ('envoyee', 'sent', 'overdue', 'impayee')
               AND i.date_echeance < CURDATE()
               AND DATEDIFF(CURDATE(), i.date_echeance) >= 7
               AND i.amount_paid < i.total_ttc
          ORDER BY i.date_echeance ASC
             LIMIT 20
        ");
        $stmt->execute([$cabinetId]);
        $overdues = $stmt->fetchAll();

        foreach ($overdues as $inv) {
            // Anti-doublon : pas créer si on a déjà notifié sur cette facture dans les 24h
            $checkStmt = $db->prepare("
                SELECT COUNT(*) FROM notifications
                 WHERE cabinet_id = ? AND link = ?
                   AND type = 'warning'
                   AND created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)
            ");
            $link = '/facturation/show?id=' . $inv['id'];
            $checkStmt->execute([$cabinetId, $link]);
            if ($checkStmt->fetchColumn() > 0) continue;

            // Créer pour chaque admin
            foreach ($admins as $userId) {
                Notification::create([
                    'user_id' => (int)$userId,
                    'cabinet_id' => $cabinetId,
                    'type' => 'warning',
                    'title' => '⚠️ Facture en retard',
                    'message' => "La facture {$inv['ref']} ({$inv['client_name']}) est en retard de {$inv['days_overdue']} jours.",
                    'link' => $link,
                ]);
                $created++;
            }
        }

        return $created;
    }

    /**
     * Notifs pour échéances fiscales J-7, J-3, J-1.
     */
    private static function scanFiscalDeadlines(int $cabinetId): int
    {
        $db = Database::getInstance();
        $created = 0;

        $stmt = $db->prepare("
            SELECT u.id FROM users u
             WHERE u.cabinet_id = ? AND u.deleted_at IS NULL
        ");
        $stmt->execute([$cabinetId]);
        $users = $stmt->fetchAll(PDO::FETCH_COLUMN);

        if (empty($users)) return 0;

        // Vérifier si la table existe (peut ne pas être créée)
        try {
            $stmt = $db->prepare("
                SELECT toi.id, toi.due_date,
                       toc.name AS obligation_name,
                       c.name AS client_name,
                       DATEDIFF(toi.due_date, CURDATE()) AS days_until
                  FROM tax_obligation_instances toi
                  LEFT JOIN tax_obligations_catalog toc ON toc.id = toi.obligation_id
                  LEFT JOIN clients c ON c.id = toi.client_id
                 WHERE toi.cabinet_id = ?
                   AND toi.status NOT IN ('done', 'cancelled')
                   AND DATEDIFF(toi.due_date, CURDATE()) IN (1, 3, 7)
              ORDER BY toi.due_date ASC
                 LIMIT 30
            ");
            $stmt->execute([$cabinetId]);
            $deadlines = $stmt->fetchAll();
        } catch (Exception $e) {
            return 0;
        }

        foreach ($deadlines as $d) {
            $days = (int)$d['days_until'];
            $linkSuffix = '/fiscal';

            // Anti-doublon : pas re-notifier la même obligation pour le même seuil
            $checkStmt = $db->prepare("
                SELECT COUNT(*) FROM notifications
                 WHERE cabinet_id = ? AND title LIKE ?
                   AND created_at > DATE_SUB(NOW(), INTERVAL 25 HOUR)
            ");
            $titlePart = "Échéance {$d['obligation_name']}%";
            $checkStmt->execute([$cabinetId, $titlePart]);
            if ($checkStmt->fetchColumn() > 0) continue;

            $emoji = $days === 1 ? '🚨' : ($days === 3 ? '⏰' : '📅');
            $type = $days === 1 ? 'danger' : ($days === 3 ? 'warning' : 'info');

            $title = "{$emoji} Échéance {$d['obligation_name']} dans {$days} j" . ($days > 1 ? 'ours' : 'our');
            $message = "L'obligation \"{$d['obligation_name']}\" pour " . ($d['client_name'] ?? 'le cabinet') . " est due le " . date('d/m/Y', strtotime($d['due_date'])) . ".";

            foreach ($users as $userId) {
                Notification::create([
                    'user_id' => (int)$userId,
                    'cabinet_id' => $cabinetId,
                    'type' => $type,
                    'title' => $title,
                    'message' => $message,
                    'link' => $linkSuffix,
                ]);
                $created++;
            }
        }

        return $created;
    }

    /**
     * Notifs pour paiements reçus dans les 24h.
     */
    private static function scanRecentPayments(int $cabinetId): int
    {
        $db = Database::getInstance();
        $created = 0;

        // Trouver les admins
        $stmt = $db->prepare("
            SELECT u.id FROM users u
             WHERE u.cabinet_id = ? AND u.deleted_at IS NULL
               AND (u.role = 'cabinet_admin' OR u.role = 'admin')
        ");
        $stmt->execute([$cabinetId]);
        $admins = $stmt->fetchAll(PDO::FETCH_COLUMN);

        if (empty($admins)) return 0;

        // Paiements de moins de 24h
        $stmt = $db->prepare("
            SELECT p.id, p.amount, p.method, p.created_at,
                   i.id AS invoice_id, i.ref AS invoice_ref,
                   c.name AS client_name
              FROM payments p
              JOIN invoices i ON i.id = p.invoice_id
              LEFT JOIN clients c ON c.id = i.client_id
             WHERE p.cabinet_id = ?
               AND p.created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)
          ORDER BY p.created_at DESC
             LIMIT 20
        ");
        $stmt->execute([$cabinetId]);
        $payments = $stmt->fetchAll();

        foreach ($payments as $p) {
            // Anti-doublon
            $checkStmt = $db->prepare("
                SELECT COUNT(*) FROM notifications
                 WHERE cabinet_id = ? AND link = ?
                   AND type = 'success'
                   AND title LIKE '%Paiement%'
                   AND created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)
            ");
            $link = '/facturation/show?id=' . $p['invoice_id'];
            $checkStmt->execute([$cabinetId, $link]);
            if ($checkStmt->fetchColumn() > 0) continue;

            $amount = number_format((float)$p['amount'], 2, ',', ' ');

            foreach ($admins as $userId) {
                Notification::create([
                    'user_id' => (int)$userId,
                    'cabinet_id' => $cabinetId,
                    'type' => 'success',
                    'title' => '💰 Paiement reçu',
                    'message' => "Paiement de {$amount} MAD enregistré pour la facture {$p['invoice_ref']} ({$p['client_name']}).",
                    'link' => $link,
                ]);
                $created++;
            }
        }

        return $created;
    }
}
