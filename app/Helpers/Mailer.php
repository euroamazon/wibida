<?php
/**
 * Mailer — Envoi d'emails via SMTP configuré dans PlatformSettings.
 *
 * Utilise PHP natif avec socket pour éviter les dépendances (pas de PHPMailer).
 * Supporte SSL (465) et STARTTLS (587).
 *
 * Usage :
 *   $ok = Mailer::send('to@example.com', 'Sujet', 'Message HTML');
 *   $result = Mailer::test('to@example.com'); // envoi test
 */
class Mailer
{
    /**
     * Envoie un email. Retourne true si succès, false sinon.
     *
     * @param string|array $to  Email destinataire (ou tableau d'emails)
     * @param string $subject
     * @param string $htmlBody  Corps HTML (auto-convertit en texte brut)
     * @param array  $options   Optionnel : ['from' => '...', 'from_name' => '...', 'reply_to' => '...', 'cc' => [], 'bcc' => []]
     * @return array ['success' => bool, 'error' => string|null]
     */
    public static function send($to, string $subject, string $htmlBody, array $options = []): array
    {
        if (!PlatformSettings::smtpConfigured()) {
            return ['success' => false, 'error' => 'SMTP non configuré.'];
        }

        $host = PlatformSettings::get('smtp_host');
        $port = PlatformSettings::getInt('smtp_port', 465);
        $enc  = PlatformSettings::get('smtp_encryption', 'ssl');
        $user = PlatformSettings::get('smtp_username');
        $pass = PlatformSettings::get('smtp_password');
        $from = $options['from'] ?? PlatformSettings::get('smtp_from_email', $user);
        $fromName = $options['from_name'] ?? PlatformSettings::get('smtp_from_name', PlatformSettings::appName());

        $toList = is_array($to) ? $to : [$to];

        // Validation adresses
        foreach ($toList as $addr) {
            if (!filter_var($addr, FILTER_VALIDATE_EMAIL)) {
                return ['success' => false, 'error' => 'Adresse email invalide : ' . $addr];
            }
        }

        try {
            // Ouvrir connexion socket
            $socketHost = ($enc === 'ssl') ? 'ssl://' . $host : $host;
            $timeout = 30;
            $errno = 0; $errstr = '';

            $socket = @stream_socket_client(
                $socketHost . ':' . $port,
                $errno, $errstr, $timeout,
                STREAM_CLIENT_CONNECT
            );

            if (!$socket) {
                return ['success' => false, 'error' => "Connexion SMTP échouée : $errstr ($errno)"];
            }

            stream_set_timeout($socket, $timeout);

            $response = self::readResponse($socket);
            if (substr($response, 0, 3) !== '220') {
                fclose($socket);
                return ['success' => false, 'error' => 'Serveur SMTP indisponible : ' . trim($response)];
            }

            // EHLO
            $domain = $_SERVER['SERVER_NAME'] ?? 'localhost';
            self::sendCommand($socket, "EHLO $domain");
            $ehloResponse = self::readResponse($socket);
            if (substr($ehloResponse, 0, 3) !== '250') {
                fclose($socket);
                return ['success' => false, 'error' => 'EHLO refusé : ' . trim($ehloResponse)];
            }

            // STARTTLS si demandé
            if ($enc === 'tls') {
                self::sendCommand($socket, 'STARTTLS');
                $tlsResponse = self::readResponse($socket);
                if (substr($tlsResponse, 0, 3) !== '220') {
                    fclose($socket);
                    return ['success' => false, 'error' => 'STARTTLS refusé : ' . trim($tlsResponse)];
                }
                if (!@stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    fclose($socket);
                    return ['success' => false, 'error' => 'Négociation TLS échouée.'];
                }
                // Re-EHLO après TLS
                self::sendCommand($socket, "EHLO $domain");
                self::readResponse($socket);
            }

            // AUTH LOGIN
            self::sendCommand($socket, 'AUTH LOGIN');
            $authResponse = self::readResponse($socket);
            if (substr($authResponse, 0, 3) !== '334') {
                fclose($socket);
                return ['success' => false, 'error' => 'AUTH refusé : ' . trim($authResponse)];
            }
            self::sendCommand($socket, base64_encode($user));
            $userResponse = self::readResponse($socket);
            if (substr($userResponse, 0, 3) !== '334') {
                fclose($socket);
                return ['success' => false, 'error' => 'Utilisateur refusé : ' . trim($userResponse)];
            }
            self::sendCommand($socket, base64_encode($pass));
            $passResponse = self::readResponse($socket);
            if (substr($passResponse, 0, 3) !== '235') {
                fclose($socket);
                return ['success' => false, 'error' => 'Authentification échouée : ' . trim($passResponse) . '. Vérifier user/password.'];
            }

            // MAIL FROM
            self::sendCommand($socket, "MAIL FROM:<$from>");
            $mfResponse = self::readResponse($socket);
            if (substr($mfResponse, 0, 3) !== '250') {
                fclose($socket);
                return ['success' => false, 'error' => 'MAIL FROM refusé : ' . trim($mfResponse)];
            }

            // RCPT TO (pour chaque destinataire)
            foreach ($toList as $recipient) {
                self::sendCommand($socket, "RCPT TO:<$recipient>");
                $rcptResponse = self::readResponse($socket);
                if (substr($rcptResponse, 0, 3) !== '250' && substr($rcptResponse, 0, 3) !== '251') {
                    fclose($socket);
                    return ['success' => false, 'error' => "Destinataire refusé ($recipient) : " . trim($rcptResponse)];
                }
            }

            // DATA
            self::sendCommand($socket, 'DATA');
            $dataResponse = self::readResponse($socket);
            if (substr($dataResponse, 0, 3) !== '354') {
                fclose($socket);
                return ['success' => false, 'error' => 'DATA refusé : ' . trim($dataResponse)];
            }

            // Construire l'email
            $headers = self::buildHeaders($from, $fromName, $toList, $subject, $options);
            $body = self::buildBody($htmlBody);

            fputs($socket, $headers . "\r\n" . $body . "\r\n.\r\n");
            $endResponse = self::readResponse($socket);
            if (substr($endResponse, 0, 3) !== '250') {
                fclose($socket);
                return ['success' => false, 'error' => 'Message refusé : ' . trim($endResponse)];
            }

            // QUIT
            self::sendCommand($socket, 'QUIT');
            fclose($socket);

            return ['success' => true, 'error' => null];

        } catch (Throwable $e) {
            return ['success' => false, 'error' => 'Exception SMTP : ' . $e->getMessage()];
        }
    }

    /**
     * Test SMTP : envoi d'un email de test simple.
     */
    public static function test(string $toAddress): array
    {
        $appName = PlatformSettings::appName();
        $subject = "Test SMTP — $appName";
        $html = '<div style="font-family:Arial,sans-serif;padding:20px;">
            <h2 style="color:#1a2d4a;">✅ Test SMTP réussi</h2>
            <p>Bonjour,</p>
            <p>Ceci est un message de test envoyé depuis <strong>' . htmlspecialchars($appName) . '</strong>.</p>
            <p>Si vous recevez cet email, votre configuration SMTP fonctionne correctement.</p>
            <hr style="border:0;border-top:1px solid #eee;margin:20px 0;">
            <p style="color:#666;font-size:.85em;">Envoyé le ' . date('d/m/Y à H:i:s') . '</p>
        </div>';
        return self::send($toAddress, $subject, $html);
    }

    // ========================================================================
    // Helpers privés
    // ========================================================================

    private static function sendCommand($socket, string $command): void
    {
        fputs($socket, $command . "\r\n");
    }

    private static function readResponse($socket): string
    {
        $response = '';
        while (($line = fgets($socket, 512)) !== false) {
            $response .= $line;
            // Code 3 chiffres + espace = fin
            if (preg_match('/^\d{3} /', $line)) break;
        }
        return $response;
    }

    private static function buildHeaders(string $from, string $fromName, array $to, string $subject, array $options): string
    {
        $boundary = 'cabexpert-' . md5(uniqid((string)mt_rand(), true));
        $headers = [];
        $headers[] = 'From: ' . self::encodeHeader($fromName) . ' <' . $from . '>';
        $headers[] = 'To: ' . implode(', ', $to);
        if (!empty($options['cc']))  $headers[] = 'Cc: '  . implode(', ', (array)$options['cc']);
        if (!empty($options['bcc'])) $headers[] = 'Bcc: ' . implode(', ', (array)$options['bcc']);
        if (!empty($options['reply_to'])) $headers[] = 'Reply-To: ' . $options['reply_to'];
        $headers[] = 'Subject: ' . self::encodeHeader($subject);
        $headers[] = 'Date: ' . date('r');
        $headers[] = 'Message-ID: <' . md5(uniqid((string)mt_rand(), true)) . '@' . ($_SERVER['SERVER_NAME'] ?? 'localhost') . '>';
        $headers[] = 'MIME-Version: 1.0';
        $headers[] = 'Content-Type: multipart/alternative; boundary="' . $boundary . '"';
        $headers[] = 'X-Mailer: ' . PlatformSettings::appName();
        // Stocker le boundary pour buildBody (via propriété statique temporaire)
        self::$lastBoundary = $boundary;
        return implode("\r\n", $headers);
    }

    private static string $lastBoundary = '';

    private static function buildBody(string $htmlBody): string
    {
        $boundary = self::$lastBoundary;
        $plainBody = trim(strip_tags(preg_replace('/<br\s*\/?>/', "\n", $htmlBody)));

        $body  = "\r\n--$boundary\r\n";
        $body .= "Content-Type: text/plain; charset=UTF-8\r\n";
        $body .= "Content-Transfer-Encoding: quoted-printable\r\n\r\n";
        $body .= quoted_printable_encode($plainBody) . "\r\n";
        $body .= "--$boundary\r\n";
        $body .= "Content-Type: text/html; charset=UTF-8\r\n";
        $body .= "Content-Transfer-Encoding: quoted-printable\r\n\r\n";
        $body .= quoted_printable_encode($htmlBody) . "\r\n";
        $body .= "--$boundary--\r\n";
        return $body;
    }

    private static function encodeHeader(string $value): string
    {
        if (preg_match('/[\x80-\xff]/', $value)) {
            return '=?UTF-8?B?' . base64_encode($value) . '?=';
        }
        return $value;
    }
}
