<?php
/**
 * CabExpert — Cron des relances automatiques (Vague 3).
 *
 * Endpoint : /cron/relances?key=XXX
 *
 * À configurer dans Infomaniak : exécution quotidienne à l'heure souhaitée.
 *
 * Logique pour chaque cabinet ayant `auto_enabled=1` :
 *   - Charge les factures impayées avec date_echeance dépassée
 *   - Pour chacune, calcule le nombre de jours depuis l'échéance
 *   - Si jours == reminder_1_days et reminder_count == 0 → envoi reminder_1
 *   - Si jours == reminder_2_days et reminder_count == 1 → envoi reminder_2
 *   - Si jours == reminder_3_days et reminder_count == 2 → envoi reminder_3
 *   - Au-delà du max_reminders → ne rien faire
 *   - Si pas d'email client → log skip
 */
class RelancesController
{
    /**
     * Endpoint cron pour relances automatiques.
     * URL : /cron/relances?key=XXX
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

        echo "Runner relances automatiques — " . date('Y-m-d H:i:s') . "\n";
        echo "==========================================\n\n";

        $db = Database::getInstance();

        // Récupérer tous les cabinets avec relances auto activées
        $stmt = $db->prepare("SELECT s.cabinet_id, c.name as cabinet_name
            FROM settings s
            JOIN cabinets c ON c.id = s.cabinet_id
            WHERE s.`group` = 'relances'
              AND s.setting_key = 'auto_enabled'
              AND s.setting_value = '1'
              AND c.deleted_at IS NULL");
        $stmt->execute();
        $cabinets = $stmt->fetchAll();

        if (empty($cabinets)) {
            echo "Aucun cabinet n'a activé les relances automatiques.\n";
            exit;
        }

        $totalSent = 0;
        $totalFailed = 0;
        $totalSkipped = 0;

        foreach ($cabinets as $cab) {
            echo "\n--- Cabinet : {$cab['cabinet_name']} (#{$cab['cabinet_id']}) ---\n";
            $r = $this->processForCabinet((int)$cab['cabinet_id']);
            echo "  → {$r['sent']} envoi(s), {$r['failed']} échec(s), {$r['skipped']} ignoré(s)\n";
            $totalSent += $r['sent'];
            $totalFailed += $r['failed'];
            $totalSkipped += $r['skipped'];
        }

        echo "\n==========================================\n";
        echo "TOTAL : {$totalSent} relance(s) envoyée(s), {$totalFailed} échec(s), {$totalSkipped} ignorée(s)\n";

        exit;
    }

    /**
     * Traitement pour un cabinet.
     */
    private function processForCabinet(int $cabinetId): array
    {
        $db = Database::getInstance();

        // Charger les settings du cabinet
        $settings = $this->loadSettings($cabinetId);

        $r1Days = (int)($settings['reminder_1_days'] ?? 5);
        $r2Days = (int)($settings['reminder_2_days'] ?? 15);
        $r3Days = (int)($settings['reminder_3_days'] ?? 30);
        $maxReminders = (int)($settings['max_reminders'] ?? 3);
        $ccAdmin = trim($settings['cc_admin'] ?? '');

        // Récupérer factures candidates :
        //   - status IN ('envoyee','impayee','partielle')
        //   - type = 'facture' (pas avoirs)
        //   - date_echeance dépassée
        //   - reminder_count < max_reminders
        //   - email client présent
        $stmt = $db->prepare("SELECT i.*, c.email AS client_email, c.name AS client_name,
            DATEDIFF(CURDATE(), i.date_echeance) AS days_overdue
            FROM invoices i
            LEFT JOIN clients c ON i.client_id = c.id
            WHERE i.cabinet_id = ?
              AND i.deleted_at IS NULL
              AND i.type = 'facture'
              AND i.status IN ('envoyee', 'impayee', 'partielle')
              AND i.date_echeance < CURDATE()
              AND i.reminder_count < ?");
        $stmt->execute([$cabinetId, $maxReminders]);
        $invoices = $stmt->fetchAll();

        $sent = 0;
        $failed = 0;
        $skipped = 0;

        foreach ($invoices as $invoice) {
            $daysOverdue = (int)$invoice['days_overdue'];
            $reminderCount = (int)$invoice['reminder_count'];

            // Détermination du template à envoyer
            $templateType = null;
            if ($daysOverdue >= $r1Days && $reminderCount == 0) {
                $templateType = 'reminder_1';
            } elseif ($daysOverdue >= $r2Days && $reminderCount == 1) {
                $templateType = 'reminder_2';
            } elseif ($daysOverdue >= $r3Days && $reminderCount == 2) {
                $templateType = 'reminder_3';
            }

            if (!$templateType) {
                continue; // Pas le moment, ou max atteint
            }

            // Vérifier qu'on n'a pas déjà envoyé ce template aujourd'hui (anti-doublon)
            $stmtCheck = Database::getInstance()->prepare("SELECT 1 FROM email_logs
                WHERE invoice_id = ? AND template_type = ?
                  AND DATE(created_at) = CURDATE()
                LIMIT 1");
            $stmtCheck->execute([$invoice['id'], $templateType]);
            if ($stmtCheck->fetch()) {
                echo "  [SKIP] Facture {$invoice['ref']} : déjà envoyé aujourd'hui\n";
                $skipped++;
                continue;
            }

            // Vérifier email client
            $clientEmail = trim($invoice['client_email'] ?? '');
            if (!$clientEmail || !filter_var($clientEmail, FILTER_VALIDATE_EMAIL)) {
                echo "  [SKIP] Facture {$invoice['ref']} : pas d'email client\n";
                $skipped++;
                continue;
            }

            // Charger template
            $template = EmailTemplate::load($cabinetId, $templateType);
            if (!$template) {
                echo "  [SKIP] Facture {$invoice['ref']} : template '$templateType' introuvable\n";
                $skipped++;
                continue;
            }

            // PDF link + tracking
            $pdfLink = $this->buildPdfLink((int)$invoice['id']);
            $context = EmailTemplate::buildContext($cabinetId, $invoice, 'invoice', $pdfLink);
            $subject = EmailTemplate::render($template['subject'], $context);
            $body = EmailTemplate::render($template['body'], $context);

            // Préparation PDF
            $attachmentPath = $this->preparePdfAttachment((int)$invoice['id'], $cabinetId);
            $attachmentName = 'facture_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $invoice['ref']) . '.pdf';

            // Envoi
            $result = EmailService::send([
                'cabinet_id'      => $cabinetId,
                'to'              => $clientEmail,
                'cc'              => $ccAdmin ?: null,
                'subject'         => $subject,
                'body_html'       => $body,
                'invoice_id'      => (int)$invoice['id'],
                'template_type'   => $templateType,
                'sent_by'         => null, // null = cron auto
                'tracking'        => true,
                'attachment'      => $attachmentPath,
                'attachment_name' => $attachmentName,
            ]);

            if ($result['success']) {
                // Créer entrée reminders avec auto_generated=1
                $msg = match($templateType) {
                    'reminder_1' => "Relance auto J+{$daysOverdue} (rappel courtois)",
                    'reminder_2' => "Relance auto J+{$daysOverdue} (relance ferme)",
                    'reminder_3' => "Relance auto J+{$daysOverdue} (mise en demeure)",
                    default      => "Relance auto",
                };

                Database::getInstance()->prepare("INSERT INTO reminders
                    (cabinet_id, invoice_id, type, message, date_sent, status, email_log_id, auto_generated)
                    VALUES (?, ?, 'email', ?, CURDATE(), 'envoyee', ?, 1)")
                    ->execute([$cabinetId, $invoice['id'], $msg, $result['log_id']]);

                echo "  [OK] {$invoice['ref']} → $clientEmail ($templateType, J+{$daysOverdue})\n";
                $sent++;
            } else {
                echo "  [FAIL] {$invoice['ref']} → $clientEmail : " . ($result['error'] ?? 'erreur') . "\n";
                $failed++;
            }
        }

        return ['sent' => $sent, 'failed' => $failed, 'skipped' => $skipped];
    }

    private function loadSettings(int $cabinetId): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT setting_key, setting_value FROM settings
            WHERE cabinet_id = ? AND `group` = 'relances'");
        $stmt->execute([$cabinetId]);
        $rows = $stmt->fetchAll();
        $result = [];
        foreach ($rows as $r) {
            $result[$r['setting_key']] = $r['setting_value'];
        }
        return $result;
    }

    private function buildPdfLink(int $invoiceId): string
    {
        $appConfig = require CONFIG_PATH . '/app.php';
        $baseUrl = $appConfig['url'] ?? 'https://app.wibida.com';
        return rtrim($baseUrl, '/') . "/facturation/factures/pdf?id=$invoiceId&mode=inline";
    }

    private function preparePdfAttachment(int $invoiceId, int $cabinetId): ?string
    {
        if (!class_exists('PDFGenerator')) return null;
        if (!defined('STORAGE_PATH')) return null;

        $db = Database::getInstance();

        $stmt = $db->prepare("SELECT * FROM invoices WHERE id = ? AND cabinet_id = ?");
        $stmt->execute([$invoiceId, $cabinetId]);
        $invoice = $stmt->fetch();
        if (!$invoice) return null;

        $stmt = $db->prepare("SELECT * FROM invoice_items WHERE invoice_id = ? ORDER BY sort_order, id");
        $stmt->execute([$invoiceId]);
        $items = $stmt->fetchAll();

        $stmt = $db->prepare("SELECT * FROM cabinets WHERE id = ?");
        $stmt->execute([$cabinetId]);
        $cabinet = $stmt->fetch() ?: [];

        $stmt = $db->prepare("SELECT * FROM clients WHERE id = ? AND cabinet_id = ?");
        $stmt->execute([$invoice['client_id'], $cabinetId]);
        $client = $stmt->fetch() ?: [];

        $stmt = $db->prepare("SELECT setting_key, setting_value FROM settings WHERE cabinet_id = ? AND `group` = 'facturation'");
        $stmt->execute([$cabinetId]);
        $settings = [];
        foreach ($stmt->fetchAll() as $r) {
            $settings[$r['setting_key']] = $r['setting_value'];
        }

        $cacheDir = STORAGE_PATH . '/pdf/invoices/' . $cabinetId;
        if (!is_dir($cacheDir)) {
            @mkdir($cacheDir, 0755, true);
        }
        $cachePath = $cacheDir . '/invoice_' . $invoiceId . '.pdf';

        try {
            PDFGenerator::invoice($invoice, $items, $cabinet, $client, $settings, PDFGenerator::MODE_FILE, $cachePath);
            return $cachePath;
        } catch (Throwable $e) {
            error_log('Cron PDF gen failed: ' . $e->getMessage());
            return null;
        }
    }
}
