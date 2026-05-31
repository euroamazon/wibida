<?php
/**
 * CabExpert — Moteur de génération des factures récurrentes (Vague 4).
 *
 * - Calcul de la prochaine date d'exécution selon fréquence + intervalle
 * - Génération d'une facture à partir d'un modèle récurrent
 * - Mise à jour des compteurs et de last_generated_*
 */
class RecurringEngine
{
    /**
     * Calcule la prochaine date d'exécution.
     *
     * @param string      $frequency      weekly|monthly|quarterly|semestrial|yearly
     * @param int         $intervalValue  N (tous les N)
     * @param string|null $lastDate       Dernière date d'exécution (ou date de départ)
     * @param int|null    $dayOfMonth     Jour fixe (1-31, 0 = dernier jour, null = même jour)
     * @return string  Date au format Y-m-d
     */
    public static function nextRunDate(string $frequency, int $intervalValue, ?string $lastDate, ?int $dayOfMonth = null): string
    {
        $intervalValue = max(1, $intervalValue);
        $base = $lastDate ? new DateTime($lastDate) : new DateTime('today');

        switch ($frequency) {
            case 'weekly':
                $base->modify("+{$intervalValue} week");
                break;
            case 'monthly':
                $base->modify("+{$intervalValue} month");
                break;
            case 'quarterly':
                $months = $intervalValue * 3;
                $base->modify("+{$months} month");
                break;
            case 'semestrial':
                $months = $intervalValue * 6;
                $base->modify("+{$months} month");
                break;
            case 'yearly':
                $base->modify("+{$intervalValue} year");
                break;
            default:
                throw new InvalidArgumentException("Fréquence invalide : $frequency");
        }

        // Ajuster au jour du mois fixe si demandé
        if ($dayOfMonth !== null && $frequency !== 'weekly') {
            $year = (int)$base->format('Y');
            $month = (int)$base->format('n');

            if ($dayOfMonth === 0) {
                // Dernier jour du mois
                $lastDay = (int)date('t', mktime(0, 0, 0, $month, 1, $year));
                $base->setDate($year, $month, $lastDay);
            } else {
                // Jour fixe (en clampant au dernier jour du mois si besoin)
                $lastDay = (int)date('t', mktime(0, 0, 0, $month, 1, $year));
                $day = min($dayOfMonth, $lastDay);
                $base->setDate($year, $month, $day);
            }
        }

        return $base->format('Y-m-d');
    }

    /**
     * Génère une facture à partir d'un modèle récurrent.
     * Utilise les helpers existants (InvoiceCalculator, InvoiceNumbering).
     *
     * @param int $recurringId
     * @return array  ['success' => bool, 'invoice_id' => int|null, 'error' => string|null]
     */
    public static function generateInvoice(int $recurringId): array
    {
        $db = Database::getInstance();

        // Charger le modèle
        $stmt = $db->prepare("SELECT * FROM recurring_invoices WHERE id = ?");
        $stmt->execute([$recurringId]);
        $rec = $stmt->fetch();

        if (!$rec) {
            return ['success' => false, 'invoice_id' => null, 'error' => 'Modèle introuvable'];
        }

        if (!$rec['is_active']) {
            return ['success' => false, 'invoice_id' => null, 'error' => 'Modèle désactivé'];
        }

        // Vérifier date de fin
        if ($rec['end_date'] && strtotime($rec['end_date']) < strtotime('today')) {
            // Désactiver automatiquement
            $db->prepare("UPDATE recurring_invoices SET is_active = 0 WHERE id = ?")->execute([$recurringId]);
            return ['success' => false, 'invoice_id' => null, 'error' => 'Date de fin atteinte, modèle désactivé'];
        }

        // Charger les lignes
        $stmt = $db->prepare("SELECT * FROM recurring_invoice_items WHERE recurring_invoice_id = ? ORDER BY sort_order, id");
        $stmt->execute([$recurringId]);
        $items = $stmt->fetchAll();

        if (empty($items)) {
            return ['success' => false, 'invoice_id' => null, 'error' => 'Aucune ligne dans le modèle'];
        }

        $cabinetId = (int)$rec['cabinet_id'];
        $today = date('Y-m-d');
        $dateEcheance = date('Y-m-d', strtotime($today . ' + ' . (int)$rec['payment_terms_days'] . ' days'));

        // Numérotation
        $year = (int)date('Y');
        $ref = InvoiceNumbering::next($cabinetId, 'invoice', $year);

        // Préparer les options pour InvoiceCalculator
        $options = [
            'discount_type'   => $rec['discount_type'] ?: null,
            'discount_value'  => (float)($rec['discount_value'] ?: 0),
            'ras_enabled'     => !empty($rec['ras_enabled']),
            'ras_rate'        => (float)($rec['ras_rate'] ?: 0),
            'stamp_enabled'   => false, // Récurrentes par virement par défaut
        ];

        // Convertir items en format compatible avec le calculator
        $calcItems = array_map(fn($i) => [
            'description'      => $i['description'],
            'quantity'         => (float)$i['quantity'],
            'unit'             => $i['unit'],
            'unit_price'       => (float)$i['unit_price'],
            'discount_percent' => (float)$i['discount_percent'],
            'tva_rate'         => (float)$i['tva_rate'],
        ], $items);

        $calc = InvoiceCalculator::compute($calcItems, $options);

        // Statut initial selon auto_lock
        $status = !empty($rec['auto_lock']) ? 'envoyee' : 'brouillon';
        $lockedAt = $status === 'envoyee' ? date('Y-m-d H:i:s') : null;
        $lockedBy = $status === 'envoyee' ? ((int)($rec['created_by'] ?? 0) ?: null) : null;

        $db->beginTransaction();
        try {
            $db->prepare("INSERT INTO invoices (
                cabinet_id, client_id, dossier_id, recurring_invoice_id, ref, type,
                status, locked_at, locked_by, date_emission, date_echeance, object_text,
                subtotal_ht, discount_type, discount_value, discount_amount, subtotal_ht_after_discount,
                tva_rate, tva_amount, ras_enabled, ras_rate, ras_amount, stamp_amount,
                total_ttc, total_net, amount_paid, currency, notes, created_at
            ) VALUES (?, ?, ?, ?, ?, 'facture',
                ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?, ?,
                ?, ?, 0, ?, ?, NOW())")
                ->execute([
                    $cabinetId, $rec['client_id'], $rec['dossier_id'], $recurringId, $ref,
                    $status, $lockedAt, $lockedBy, $today, $dateEcheance, $rec['object_text'],
                    $calc['subtotal_ht'], $rec['discount_type'], $rec['discount_value'], $calc['discount_amount'], $calc['subtotal_ht_after_discount'],
                    $calc['tva_rate'], $calc['tva_amount'], $calc['ras_enabled'], $calc['ras_rate'], $calc['ras_amount'], $calc['stamp_amount'],
                    $calc['total_ttc'], $calc['total_net'], $rec['currency'] ?? 'MAD', $rec['notes'],
                ]);

            $invoiceId = (int)$db->lastInsertId();

            // Insérer les lignes
            $sortOrder = 0;
            foreach ($calc['items'] as $item) {
                $db->prepare("INSERT INTO invoice_items
                    (invoice_id, description, quantity, unit, unit_price, discount_percent, total, total_ht_after_discount, tva_rate, tva_amount, total_ttc, sort_order)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
                    ->execute([
                        $invoiceId,
                        $item['description'],
                        $item['quantity'],
                        $item['unit'] ?? 'unité',
                        $item['unit_price'],
                        $item['discount_percent'] ?? 0,
                        $item['total'],
                        $item['total_ht_after_discount'],
                        $item['tva_rate'],
                        $item['tva_amount'],
                        $item['total_ttc'],
                        $sortOrder++,
                    ]);
            }

            // Calculer la prochaine date d'exécution
            $nextDate = self::nextRunDate(
                $rec['frequency'],
                (int)$rec['interval_value'],
                $today,
                $rec['day_of_month'] !== null ? (int)$rec['day_of_month'] : null
            );

            // Mise à jour du modèle
            $db->prepare("UPDATE recurring_invoices SET
                last_generated_at = NOW(),
                last_generated_invoice_id = ?,
                total_generated = total_generated + 1,
                next_run_date = ?
                WHERE id = ?")
                ->execute([$invoiceId, $nextDate, $recurringId]);

            // Si auto_send_email activé : envoyer email (Vague 3)
            if (!empty($rec['auto_send_email']) && class_exists('EmailService') && class_exists('EmailTemplate')) {
                $this_emailedOk = self::sendEmailForRecurringInvoice($invoiceId, $cabinetId);
            }

            $db->commit();

            return ['success' => true, 'invoice_id' => $invoiceId, 'error' => null];

        } catch (Throwable $e) {
            $db->rollBack();
            error_log('RecurringEngine::generateInvoice failed: ' . $e->getMessage());
            return ['success' => false, 'invoice_id' => null, 'error' => $e->getMessage()];
        }
    }

    /**
     * Envoie l'email après génération d'une facture récurrente (si auto_send_email).
     */
    private static function sendEmailForRecurringInvoice(int $invoiceId, int $cabinetId): bool
    {
        try {
            $db = Database::getInstance();

            $stmt = $db->prepare("SELECT i.*, c.email AS client_email
                FROM invoices i
                LEFT JOIN clients c ON i.client_id = c.id
                WHERE i.id = ?");
            $stmt->execute([$invoiceId]);
            $invoice = $stmt->fetch();

            if (!$invoice || empty($invoice['client_email'])) {
                return false;
            }

            // Charger template invoice_send
            $template = EmailTemplate::load($cabinetId, 'invoice_send');
            if (!$template) return false;

            $appConfig = require CONFIG_PATH . '/app.php';
            $baseUrl = $appConfig['url'] ?? 'https://app.wibida.com';
            $pdfLink = $baseUrl . "/facturation/factures/pdf?id=$invoiceId&mode=inline";

            $context = EmailTemplate::buildContext($cabinetId, $invoice, 'invoice', $pdfLink);
            $subject = EmailTemplate::render($template['subject'], $context);
            $body = EmailTemplate::render($template['body'], $context);

            // Préparer PDF en attachement (si mPDF dispo)
            $attachmentPath = null;
            if (class_exists('PDFGenerator') && defined('STORAGE_PATH')) {
                $stmt2 = $db->prepare("SELECT * FROM invoice_items WHERE invoice_id = ? ORDER BY sort_order, id");
                $stmt2->execute([$invoiceId]);
                $items = $stmt2->fetchAll();

                $stmt3 = $db->prepare("SELECT * FROM cabinets WHERE id = ?");
                $stmt3->execute([$cabinetId]);
                $cabinet = $stmt3->fetch() ?: [];

                $stmt4 = $db->prepare("SELECT * FROM clients WHERE id = ?");
                $stmt4->execute([$invoice['client_id']]);
                $client = $stmt4->fetch() ?: [];

                $stmt5 = $db->prepare("SELECT setting_key, setting_value FROM settings WHERE cabinet_id = ? AND `group` = 'facturation'");
                $stmt5->execute([$cabinetId]);
                $settings = [];
                foreach ($stmt5->fetchAll() as $r) {
                    $settings[$r['setting_key']] = $r['setting_value'];
                }

                $cacheDir = STORAGE_PATH . '/pdf/invoices/' . $cabinetId;
                if (!is_dir($cacheDir)) @mkdir($cacheDir, 0755, true);
                $cachePath = $cacheDir . '/invoice_' . $invoiceId . '.pdf';
                PDFGenerator::invoice($invoice, $items, $cabinet, $client, $settings, PDFGenerator::MODE_FILE, $cachePath);
                $attachmentPath = $cachePath;
            }

            $attachmentName = 'facture_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $invoice['ref']) . '.pdf';

            $result = EmailService::send([
                'cabinet_id'      => $cabinetId,
                'to'              => $invoice['client_email'],
                'subject'         => $subject,
                'body_html'       => $body,
                'invoice_id'      => $invoiceId,
                'template_type'   => 'invoice_send',
                'sent_by'         => null, // null = cron auto
                'tracking'        => true,
                'attachment'      => $attachmentPath,
                'attachment_name' => $attachmentName,
            ]);

            return $result['success'];
        } catch (Throwable $e) {
            error_log('RecurringEngine email failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Liste les modèles dont la prochaine génération est échue (next_run_date <= today).
     */
    public static function getDueModels(): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT r.*, c.name as cabinet_name, cl.name as client_name
            FROM recurring_invoices r
            JOIN cabinets c ON c.id = r.cabinet_id
            LEFT JOIN clients cl ON cl.id = r.client_id
            WHERE r.is_active = 1
              AND r.next_run_date <= CURDATE()
              AND (r.end_date IS NULL OR r.end_date >= CURDATE())
              AND c.deleted_at IS NULL
            ORDER BY r.cabinet_id, r.next_run_date");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Libellé humain de la fréquence.
     */
    public static function frequencyLabel(string $frequency, int $interval = 1): string
    {
        $base = match($frequency) {
            'weekly'     => 'semaine',
            'monthly'    => 'mois',
            'quarterly'  => 'trimestre',
            'semestrial' => 'semestre',
            'yearly'     => 'an',
            default      => $frequency,
        };

        if ($interval === 1) {
            return match($frequency) {
                'weekly'     => 'Hebdomadaire',
                'monthly'    => 'Mensuel',
                'quarterly'  => 'Trimestriel',
                'semestrial' => 'Semestriel',
                'yearly'     => 'Annuel',
                default      => ucfirst($frequency),
            };
        }

        return "Tous les $interval $base" . ($interval > 1 && $base !== 'mois' ? 's' : '');
    }
}
