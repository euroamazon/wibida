<?php
/**
 * CabExpert — Service d'envoi email avec PHPMailer (Vague 3).
 *
 * Wrapper unifié au-dessus de PHPMailer :
 *   - Configuration SMTP depuis settings cabinet
 *   - Support HTML + plaintext (multipart)
 *   - Pièces jointes (PDF facture/devis)
 *   - Tracking pixel + lien
 *   - Logging dans email_logs
 *   - Fallback vers PHP mail() si PHPMailer indisponible
 */
class EmailService
{
    /**
     * Envoie un email avec optionnellement une pièce jointe et tracking.
     *
     * @param array $params {
     *     @type int    $cabinet_id    Cabinet émetteur
     *     @type string $to            Email destinataire
     *     @type string $subject       Sujet
     *     @type string $body_html     Corps HTML
     *     @type string $body_text     Corps texte (auto-généré depuis HTML si vide)
     *     @type string $cc            Email en copie (optionnel)
     *     @type string $attachment    Chemin fichier à attacher (optionnel)
     *     @type string $attachment_name  Nom de la pièce jointe affiché
     *     @type int    $invoice_id    Pour le log (optionnel)
     *     @type int    $quote_id      Pour le log (optionnel)
     *     @type string $template_type Pour le log
     *     @type int    $sent_by       user_id (NULL si cron)
     *     @type bool   $tracking      Active le tracking pixel/clic (default true)
     * }
     * @return array ['success' => bool, 'log_id' => int, 'error' => string|null]
     */
    public static function send(array $params): array
    {
        $cabinetId = (int)$params['cabinet_id'];
        $to = trim($params['to'] ?? '');
        $subject = trim($params['subject'] ?? '');
        $bodyHtml = $params['body_html'] ?? '';
        $bodyText = $params['body_text'] ?? '';
        $cc = trim($params['cc'] ?? '');
        $attachment = $params['attachment'] ?? null;
        $attachmentName = $params['attachment_name'] ?? null;
        $invoiceId = $params['invoice_id'] ?? null;
        $quoteId = $params['quote_id'] ?? null;
        $templateType = $params['template_type'] ?? null;
        $sentBy = $params['sent_by'] ?? null;
        $tracking = $params['tracking'] ?? true;

        // Validation basique
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'log_id' => null, 'error' => 'Email destinataire invalide'];
        }
        if ($subject === '') {
            return ['success' => false, 'log_id' => null, 'error' => 'Sujet vide'];
        }

        // Génération token tracking
        $trackingToken = $tracking ? self::generateToken() : null;

        // Body text auto-généré depuis HTML si vide
        if ($bodyText === '') {
            $bodyText = self::htmlToText($bodyHtml);
        }

        // Tracking : injecter pixel et transformer liens si activé
        if ($tracking && $trackingToken) {
            $bodyHtml = self::injectTracking($bodyHtml, $trackingToken);
        }

        // 1) Pré-log dans email_logs (status=queued)
        $logId = self::createLog([
            'cabinet_id'      => $cabinetId,
            'invoice_id'      => $invoiceId,
            'quote_id'        => $quoteId,
            'template_type'   => $templateType,
            'to_email'        => $to,
            'cc_email'        => $cc ?: null,
            'subject'         => $subject,
            'body_preview'    => mb_substr(strip_tags($bodyHtml), 0, 500),
            'sent_by'         => $sentBy,
            'tracking_token'  => $trackingToken,
            'attachment_path' => $attachment,
        ]);

        // 2) Envoi
        try {
            $smtpConfig = self::getSmtpConfig($cabinetId);

            // Vérification config
            if ($smtpConfig['source'] === 'none') {
                throw new RuntimeException(
                    'Aucune configuration SMTP disponible. ' .
                    'Configurez un SMTP dans Paramètres → Email SMTP, ' .
                    'ou demandez au super administrateur d\'activer le SMTP global.'
                );
            }

            // Quota : si on utilise le SMTP global, on vérifie qu'on n'a pas dépassé
            // (sauf pour les tests SMTP qui sont exclus du compteur)
            if ($smtpConfig['source'] === 'global' && $templateType !== 'test_smtp') {
                $quota = self::checkGlobalSmtpQuota($cabinetId);
                if (!$quota['within_quota']) {
                    throw new RuntimeException(sprintf(
                        'Quota d\'envoi quotidien atteint sur le SMTP partagé (%d/%d emails aujourd\'hui). ' .
                        'Pour augmenter ce quota, configurez votre propre SMTP dans Paramètres → Email SMTP.',
                        $quota['used'], $quota['limit']
                    ));
                }
            }

            if (!class_exists('\\PHPMailer\\PHPMailer\\PHPMailer')) {
                throw new RuntimeException(
                    'PHPMailer n\'est pas chargé. Vérifiez que /vendor/phpmailer/ est bien uploadé ' .
                    'et que /vendor/autoload.php inclut le namespace PHPMailer.'
                );
            }

            self::sendViaPhpMailer($to, $cc, $subject, $bodyHtml, $bodyText, $attachment, $attachmentName, $smtpConfig);

            self::updateLogSent($logId);

            // Mettre à jour invoice/quote.last_email_sent_at
            if ($invoiceId) {
                self::touchInvoiceEmailSent($invoiceId, $templateType);
            }
            if ($quoteId) {
                self::touchQuoteEmailSent($quoteId);
            }

            return ['success' => true, 'log_id' => $logId, 'error' => null];

        } catch (Throwable $e) {
            self::updateLogFailed($logId, $e->getMessage());
            error_log('EmailService::send error: ' . $e->getMessage());
            return ['success' => false, 'log_id' => $logId, 'error' => $e->getMessage()];
        }
    }

    /**
     * Test l'envoi SMTP (mail de test à l'admin).
     */
    public static function testSmtp(int $cabinetId, string $toEmail): array
    {
        return self::send([
            'cabinet_id'    => $cabinetId,
            'to'            => $toEmail,
            'subject'       => 'Test SMTP CabExpert',
            'body_html'     => '<p>Ceci est un email de test envoyé depuis CabExpert.</p><p>Si vous recevez ce message, votre configuration SMTP fonctionne correctement.</p>',
            'template_type' => 'test_smtp',
            'tracking'      => false,
        ]);
    }

    // =========================================================================
    // INTERNES — PHPMailer
    // =========================================================================

    private static function sendViaPhpMailer(
        string $to, string $cc, string $subject,
        string $bodyHtml, string $bodyText,
        ?string $attachment, ?string $attachmentName,
        array $smtpConfig
    ): void {
        // Vérification : SMTP doit être configuré (mail() n'est généralement pas dispo en mutualisé)
        if (empty($smtpConfig['host'])) {
            throw new RuntimeException(
                'Configuration SMTP manquante. ' .
                'Allez dans Paramètres → Email SMTP pour configurer un serveur SMTP ' .
                '(ex: mail.infomaniak.com, port 465, SSL).'
            );
        }

        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);

        // SMTP
        $mail->isSMTP();
        $mail->Host       = $smtpConfig['host'];
        $mail->Port       = (int)$smtpConfig['port'];
        $mail->SMTPAuth   = !empty($smtpConfig['user']);
        if ($mail->SMTPAuth) {
            $mail->Username = $smtpConfig['user'];
            $mail->Password = $smtpConfig['password'];
        }

        // Encryption : priorité à la valeur explicite, sinon auto-détection par port
        $encryption = $smtpConfig['encryption'] ?? '';
        if ($encryption === 'ssl') {
            $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
        } elseif ($encryption === 'tls') {
            $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        } elseif ((int)$smtpConfig['port'] === 465) {
            $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
        } elseif ((int)$smtpConfig['port'] === 587) {
            $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        }

        $mail->SMTPOptions = [
            'ssl' => [
                'verify_peer'       => false,
                'verify_peer_name'  => false,
                'allow_self_signed' => true,
            ],
        ];

        $mail->Timeout = 15;

        // Encoding UTF-8
        $mail->CharSet = 'UTF-8';
        $mail->Encoding = 'base64';

        // Expéditeur
        $fromEmail = $smtpConfig['from'] ?? $smtpConfig['user'] ?? 'no-reply@cabexpert.com';
        $fromName = $smtpConfig['from_name'] ?? 'CabExpert';
        $mail->setFrom($fromEmail, $fromName);

        // Destinataires
        $mail->addAddress($to);
        if ($cc) {
            $mail->addCC($cc);
        }

        // Reply-To
        if (!empty($smtpConfig['reply_to'])) {
            $mail->addReplyTo($smtpConfig['reply_to']);
        }

        // Contenu
        $mail->Subject = $subject;
        $mail->isHTML(true);
        $mail->Body = $bodyHtml;
        $mail->AltBody = $bodyText;

        // Pièce jointe
        if ($attachment && file_exists($attachment)) {
            $name = $attachmentName ?: basename($attachment);
            $mail->addAttachment($attachment, $name);
        }

        $mail->send();
    }

    /**
     * Fallback : utilisation de PHP mail() natif (limité, pas de SSL/auth).
     * Utile uniquement en dev ou si PHPMailer indisponible.
     */
    private static function sendViaMailFunction(
        string $to, string $cc, string $subject,
        string $bodyHtml, string $bodyText,
        ?string $attachment, ?string $attachmentName,
        array $smtpConfig
    ): void {
        // Limitation : pas de support pièce jointe sans MIME complet manuel.
        // On envoie juste le HTML + plaintext en multipart.

        $boundary = md5(uniqid('', true));
        $eol = "\r\n";

        $headers  = "From: " . ($smtpConfig['from'] ?? 'no-reply@cabexpert.com') . $eol;
        if ($cc) {
            $headers .= "Cc: $cc" . $eol;
        }
        $headers .= "MIME-Version: 1.0" . $eol;
        $headers .= "Content-Type: multipart/alternative; boundary=\"$boundary\"" . $eol;

        $message = "--$boundary" . $eol;
        $message .= "Content-Type: text/plain; charset=UTF-8" . $eol;
        $message .= "Content-Transfer-Encoding: base64" . $eol . $eol;
        $message .= chunk_split(base64_encode($bodyText)) . $eol;

        $message .= "--$boundary" . $eol;
        $message .= "Content-Type: text/html; charset=UTF-8" . $eol;
        $message .= "Content-Transfer-Encoding: base64" . $eol . $eol;
        $message .= chunk_split(base64_encode($bodyHtml)) . $eol;

        $message .= "--$boundary--" . $eol;

        if (!@mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $message, $headers)) {
            throw new RuntimeException('mail() function failed');
        }
    }

    // =========================================================================
    // INTERNES — Configuration SMTP depuis settings cabinet
    // =========================================================================

    private static function getSmtpConfig(int $cabinetId): array
    {
        $db = Database::getInstance();
        $config = [
            'host'           => '',
            'port'           => 587,
            'encryption'     => '',  // 'ssl' | 'tls' | '' (auto-detect par port)
            'user'           => '',
            'password'       => '',
            'from'           => '',
            'from_name'      => 'CabExpert',
            'reply_to'       => '',
            'source'         => 'none',   // 'cabinet' | 'global' | 'none'
        ];

        // ÉTAPE 1 : tenter SMTP cabinet (settings cabinet_id = X)
        $stmt = $db->prepare("SELECT setting_key, setting_value FROM settings
            WHERE cabinet_id = ? AND setting_key IN
            ('smtp_host','smtp_port','smtp_user','smtp_password','smtp_from')");
        $stmt->execute([$cabinetId]);
        $cabinetSmtp = [];
        foreach ($stmt->fetchAll() as $row) {
            $key = str_replace('smtp_', '', $row['setting_key']);
            $cabinetSmtp[$key] = $row['setting_value'];
        }

        // Données du cabinet (pour Reply-To et From par défaut)
        $stmt = $db->prepare("SELECT name, email FROM cabinets WHERE id = ?");
        $stmt->execute([$cabinetId]);
        $cabinet = $stmt->fetch() ?: [];
        $cabinetEmail = $cabinet['email'] ?? '';
        $cabinetName = $cabinet['name'] ?? 'CabExpert';

        if (!empty($cabinetSmtp['host'])) {
            // Cabinet a son propre SMTP → on l'utilise
            $config['host']       = $cabinetSmtp['host'];
            $config['port']       = (int)($cabinetSmtp['port'] ?? 587);
            $config['user']       = $cabinetSmtp['user'] ?? '';
            $config['password']   = $cabinetSmtp['password'] ?? '';
            $config['from']       = !empty($cabinetSmtp['from']) ? $cabinetSmtp['from'] : $cabinetEmail;
            $config['from_name']  = $cabinetName;
            $config['reply_to']   = $cabinetEmail;
            $config['source']     = 'cabinet';
            return $config;
        }

        // ÉTAPE 2 : fallback SMTP global (cabinet_id = 0)
        if (class_exists('PlatformSettings') && PlatformSettings::smtpConfigured()) {
            $config['host']       = PlatformSettings::get('smtp_host');
            $config['port']       = PlatformSettings::getInt('smtp_port', 465);
            $config['encryption'] = PlatformSettings::get('smtp_encryption', '');
            $config['user']       = PlatformSettings::get('smtp_username');
            $config['password']   = PlatformSettings::get('smtp_password');
            // From : email global, mais nom = nom du cabinet (cohérence)
            $config['from']       = PlatformSettings::get('smtp_from_email', $config['user']);
            $config['from_name']  = $cabinetName;
            // Reply-To : email du cabinet pour que les réponses aillent au bon endroit
            $config['reply_to']   = $cabinetEmail;
            $config['source']     = 'global';
            return $config;
        }

        // Aucune config : retourner config vide (source = 'none')
        return $config;
    }

    /**
     * Vérifie le quota d'emails envoyés sur le SMTP global pour un cabinet.
     *
     * @param int $cabinetId
     * @return array ['within_quota' => bool, 'used' => int, 'limit' => int]
     */
    private static function checkGlobalSmtpQuota(int $cabinetId): array
    {
        $limit = class_exists('PlatformSettings')
            ? PlatformSettings::getInt('smtp_global_quota_per_day', 100)
            : 100;

        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT COUNT(*) FROM email_logs
            WHERE cabinet_id = ?
              AND DATE(created_at) = CURDATE()
              AND status IN ('sent', 'opened', 'clicked')
              AND (template_type IS NULL OR template_type != 'test_smtp')");
        $stmt->execute([$cabinetId]);
        $used = (int)$stmt->fetchColumn();

        return [
            'within_quota' => $used < $limit,
            'used'         => $used,
            'limit'        => $limit,
        ];
    }

    // =========================================================================
    // INTERNES — Logging email_logs
    // =========================================================================

    private static function createLog(array $data): int
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("INSERT INTO email_logs
            (cabinet_id, invoice_id, quote_id, template_type, to_email, cc_email, subject,
             body_preview, status, sent_by, tracking_token, attachment_path)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'queued', ?, ?, ?)");
        $stmt->execute([
            $data['cabinet_id'],
            $data['invoice_id'] ?? null,
            $data['quote_id'] ?? null,
            $data['template_type'] ?? null,
            $data['to_email'],
            $data['cc_email'] ?? null,
            $data['subject'],
            $data['body_preview'] ?? null,
            $data['sent_by'] ?? null,
            $data['tracking_token'] ?? null,
            $data['attachment_path'] ?? null,
        ]);
        return (int)$db->lastInsertId();
    }

    private static function updateLogSent(int $logId): void
    {
        $db = Database::getInstance();
        $db->prepare("UPDATE email_logs SET status = 'sent', sent_at = NOW() WHERE id = ?")
            ->execute([$logId]);
    }

    private static function updateLogFailed(int $logId, string $error): void
    {
        $db = Database::getInstance();
        $db->prepare("UPDATE email_logs SET status = 'failed', error_message = ? WHERE id = ?")
            ->execute([mb_substr($error, 0, 1000), $logId]);
    }

    private static function touchInvoiceEmailSent(int $invoiceId, ?string $templateType): void
    {
        $db = Database::getInstance();

        // Si c'est une relance, incrémenter le compteur
        if ($templateType && str_starts_with($templateType, 'reminder_')) {
            $db->prepare("UPDATE invoices SET last_email_sent_at = NOW(), reminder_count = reminder_count + 1 WHERE id = ?")
                ->execute([$invoiceId]);
        } else {
            $db->prepare("UPDATE invoices SET last_email_sent_at = NOW() WHERE id = ?")
                ->execute([$invoiceId]);
        }
    }

    private static function touchQuoteEmailSent(int $quoteId): void
    {
        $db = Database::getInstance();
        $db->prepare("UPDATE quotes SET last_email_sent_at = NOW() WHERE id = ?")
            ->execute([$quoteId]);
    }

    // =========================================================================
    // INTERNES — Tracking
    // =========================================================================

    /**
     * Génère un token unique de tracking.
     */
    private static function generateToken(): string
    {
        return bin2hex(random_bytes(24)); // 48 chars hexa
    }

    /**
     * Injecte le pixel de tracking et transforme les liens.
     */
    private static function injectTracking(string $html, string $token): string
    {
        $baseUrl = self::getBaseUrl();

        // 1) Pixel de tracking (1x1 transparent) à la fin du body
        $pixel = '<img src="' . $baseUrl . '/track/open?t=' . $token . '" width="1" height="1" alt="" style="display:none;border:0;width:1px;height:1px;">';

        // 2) Transformer tous les liens href="..." en passant par /track/click
        // sauf mailto: et tel:
        $html = preg_replace_callback(
            '/href="(https?:\/\/[^"]+)"/i',
            function ($m) use ($baseUrl, $token) {
                $url = $m[1];
                $tracked = $baseUrl . '/track/click?t=' . $token . '&u=' . urlencode($url);
                return 'href="' . $tracked . '"';
            },
            $html
        );

        // 3) Insérer le pixel avant </body> ou à la fin
        if (stripos($html, '</body>') !== false) {
            $html = preg_replace('/<\/body>/i', $pixel . '</body>', $html, 1);
        } else {
            $html .= $pixel;
        }

        return $html;
    }

    /**
     * Marque un email comme ouvert (appel depuis tracking pixel).
     */
    public static function markOpened(string $token): bool
    {
        if (strlen($token) !== 48 || !ctype_xdigit($token)) {
            return false;
        }

        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT id FROM email_logs WHERE tracking_token = ? LIMIT 1");
        $stmt->execute([$token]);
        $logId = $stmt->fetchColumn();

        if (!$logId) return false;

        $db->prepare("UPDATE email_logs SET
            status = CASE WHEN status = 'sent' THEN 'opened' ELSE status END,
            opened_at = COALESCE(opened_at, NOW()),
            open_count = open_count + 1
            WHERE id = ?")->execute([$logId]);

        return true;
    }

    /**
     * Marque un email comme cliqué.
     */
    public static function markClicked(string $token): bool
    {
        if (strlen($token) !== 48 || !ctype_xdigit($token)) {
            return false;
        }

        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT id FROM email_logs WHERE tracking_token = ? LIMIT 1");
        $stmt->execute([$token]);
        $logId = $stmt->fetchColumn();

        if (!$logId) return false;

        $db->prepare("UPDATE email_logs SET
            status = CASE WHEN status IN ('sent','opened') THEN 'clicked' ELSE status END,
            clicked_at = COALESCE(clicked_at, NOW()),
            click_count = click_count + 1,
            opened_at = COALESCE(opened_at, NOW()),
            open_count = CASE WHEN open_count = 0 THEN 1 ELSE open_count END
            WHERE id = ?")->execute([$logId]);

        return true;
    }

    /**
     * URL de base de l'application.
     */
    private static function getBaseUrl(): string
    {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'app.wibida.com';
        return $scheme . '://' . $host;
    }

    /**
     * HTML → texte plaintext (basique mais suffisant pour AltBody).
     */
    private static function htmlToText(string $html): string
    {
        // Convertir <br> en newline
        $text = preg_replace('/<br\s*\/?>/i', "\n", $html);
        // Convertir <p> en double newline
        $text = preg_replace('/<\/p>/i', "\n\n", $text);
        $text = preg_replace('/<p[^>]*>/i', '', $text);
        // Liens : extraire href et texte
        $text = preg_replace('/<a[^>]+href="([^"]*)"[^>]*>(.*?)<\/a>/is', '$2 ($1)', $text);
        // Strip remaining tags
        $text = strip_tags($text);
        // Decode entities
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        // Cleanup
        $text = preg_replace('/[ \t]+/', ' ', $text);
        $text = preg_replace('/\n{3,}/', "\n\n", $text);
        return trim($text);
    }
}
