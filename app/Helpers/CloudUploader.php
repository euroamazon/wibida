<?php
/**
 * CloudUploader — Upload de fichiers vers un service cloud externe via WebDAV.
 *
 * Compatible avec :
 *   - Infomaniak kDrive (recommandé)
 *   - Nextcloud / ownCloud
 *   - Tout serveur supportant WebDAV (Apache mod_dav, etc.)
 *
 * Configuration dans PlatformSettings :
 *   - cloud_enabled       : '1' pour activer
 *   - cloud_provider      : 'kdrive' / 'webdav' / 'custom'
 *   - cloud_webdav_url    : URL racine WebDAV (ex: https://abc.connect.kdrive.infomaniak.com/)
 *   - cloud_username      : Email utilisateur Infomaniak
 *   - cloud_password      : Mot de passe d'application (généré dans Manager)
 *   - cloud_remote_folder : Dossier distant (ex: /Backups-CabExpert)
 *   - cloud_auto_upload   : '1' pour upload auto à chaque backup
 *   - cloud_keep_local    : '1' pour garder fichier local après upload, '0' pour supprimer
 *
 * Usage :
 *   $result = CloudUploader::upload('/path/to/file.tar.gz', 'remote_filename.tar.gz');
 *   $result = CloudUploader::test();
 *   $result = CloudUploader::delete('remote_filename.tar.gz');
 */
class CloudUploader
{
    /**
     * Vérifie si la config cloud est complète et active.
     */
    public static function isConfigured(): bool
    {
        if (!class_exists('PlatformSettings')) return false;
        if (!PlatformSettings::getBool('cloud_enabled')) return false;
        if (empty(PlatformSettings::get('cloud_webdav_url'))) return false;
        if (empty(PlatformSettings::get('cloud_username'))) return false;
        if (empty(PlatformSettings::get('cloud_password'))) return false;
        return true;
    }

    /**
     * Upload auto activé ?
     */
    public static function isAutoUploadEnabled(): bool
    {
        return self::isConfigured() && PlatformSettings::getBool('cloud_auto_upload', true);
    }

    /**
     * Test de la connexion WebDAV.
     */
    public static function test(): array
    {
        if (!self::isConfigured()) {
            return ['success' => false, 'error' => 'Configuration cloud incomplète'];
        }

        // Tenter avec le username configuré
        $result = self::doTest();

        // Si 401 OU 405 (problèmes d'identification ou d'URL) ET le username contient un @,
        // tenter avec la partie avant le @ (Nextcloud accepte parfois username, parfois email)
        $provider = (string)PlatformSettings::get('cloud_provider', 'nextcloud');
        $errorCode = $result['http_code'] ?? 0;
        $shouldRetry = !$result['success'] && in_array($errorCode, [401, 405], true);

        if ($shouldRetry && in_array($provider, ['nextcloud', 'owncloud'], true)) {
            $username = (string)PlatformSettings::get('cloud_username');
            $alternatives = [];

            if (strpos($username, '@') !== false) {
                // Email → essayer username court
                $alternatives[] = substr($username, 0, strpos($username, '@'));
            }

            // Essayer aussi en minuscules et avec/sans majuscule initiale
            $alternatives[] = strtolower($username);
            if (strpos($username, '@') === false) {
                $alternatives[] = ucfirst($username);
                $alternatives[] = strtoupper($username);
            }

            // Dédupliquer et exclure le username actuel
            $alternatives = array_filter(array_unique($alternatives), fn($a) => $a !== $username && !empty($a));

            foreach ($alternatives as $alt) {
                $result2 = self::doTest($alt);
                if ($result2['success']) {
                    // Succès → sauvegarder le bon username
                    PlatformSettings::set('cloud_username', $alt, 'string', 'cloud');
                    $result2['message'] = ($result2['message'] ?? 'Connexion OK') . " — ✨ Auto-correction : identifiant changé en \"$alt\".";
                    return $result2;
                }
            }
        }

        return $result;
    }

    /**
     * Effectue un test avec le username actuel (ou un override).
     */
    private static function doTest(?string $usernameOverride = null): array
    {
        $url = self::buildUrl(self::getRemoteFolder() . '/', $usernameOverride);
        $username = $usernameOverride ?? (string)PlatformSettings::get('cloud_username');
        $auth = $username . ':' . PlatformSettings::get('cloud_password');

        try {
            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL => $url,
                CURLOPT_CUSTOMREQUEST => 'PROPFIND',
                CURLOPT_HTTPHEADER => ['Depth: 0'],
                CURLOPT_USERPWD => $auth,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_CONNECTTIMEOUT => 15,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_HEADER => false,
            ]);
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $effectiveUrl = curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
            $error = curl_error($ch);
            curl_close($ch);

            // PROPFIND retourne 207 (Multi-Status) si OK, 404 si dossier n'existe pas
            if ($httpCode === 207) {
                return [
                    'success' => true,
                    'message' => 'Connexion OK, dossier accessible (identifiant : ' . $username . ')',
                    'http_code' => $httpCode,
                    'tested_url' => $url,
                ];
            }
            if ($httpCode === 404) {
                // Tenter de créer le dossier
                $created = self::createFolder(self::getRemoteFolder(), $usernameOverride);
                if ($created['success']) {
                    return [
                        'success' => true,
                        'message' => 'Connexion OK, dossier créé : ' . self::getRemoteFolder(),
                        'http_code' => $httpCode,
                        'tested_url' => $url,
                    ];
                }
                return [
                    'success' => false,
                    'error' => 'Dossier introuvable et impossible à créer : ' . ($created['error'] ?? 'inconnu'),
                    'http_code' => $httpCode,
                    'tested_url' => $url,
                ];
            }
            if ($httpCode === 401) {
                return [
                    'success' => false,
                    'error' => '🔐 Authentification refusée pour "' . $username . '". Vérifiez : (1) identifiant correct (essayez username sans @), (2) mot de passe d\'application (PAS votre mdp principal), (3) URL serveur sans /index.php/...',
                    'http_code' => $httpCode,
                    'tested_url' => $url,
                ];
            }
            if ($httpCode === 405) {
                // Method Not Allowed = URL pointe vers un endpoint qui ne gère pas WebDAV
                return [
                    'success' => false,
                    'error' => '⚠️ HTTP 405 Method Not Allowed — L\'URL testée (' . $url . ') n\'accepte pas WebDAV. Causes possibles : (1) username incorrect (vérifier la casse exacte ! "admin" ≠ "Admin"), (2) Nextcloud installé dans un sous-dossier (vérifier l\'URL serveur), (3) pas un Nextcloud/ownCloud à cette adresse.',
                    'http_code' => $httpCode,
                    'tested_url' => $url,
                ];
            }
            if ($httpCode === 0) {
                return [
                    'success' => false,
                    'error' => 'Erreur réseau : ' . ($error ?: 'aucune réponse') . ' (URL : ' . $url . ')',
                    'http_code' => 0,
                    'tested_url' => $url,
                ];
            }

            return [
                'success' => false,
                'error' => "HTTP $httpCode (réponse inattendue) sur " . $url . " : " . substr((string)$response, 0, 200),
                'http_code' => $httpCode,
                'tested_url' => $url,
            ];
        } catch (Throwable $e) {
            return ['success' => false, 'error' => 'Exception : ' . $e->getMessage()];
        }
    }

    /**
     * Upload un fichier local vers le cloud.
     *
     * @param string $localPath   Chemin absolu local
     * @param string $remoteName  Nom de fichier distant (sans dossier — le dossier vient du setting)
     * @return array              ['success', 'remote_path', 'duration', 'size', 'error']
     */
    public static function upload(string $localPath, string $remoteName): array
    {
        if (!self::isConfigured()) {
            return ['success' => false, 'error' => 'Cloud non configuré'];
        }
        if (!file_exists($localPath)) {
            return ['success' => false, 'error' => 'Fichier local introuvable : ' . $localPath];
        }

        $startTime = microtime(true);
        $size = filesize($localPath);
        $remoteFolder = self::getRemoteFolder();
        $remotePath = $remoteFolder . '/' . ltrim($remoteName, '/');

        // S'assurer que le dossier distant existe (création si besoin)
        $folderResult = self::ensureFolder($remoteFolder);
        if (!$folderResult['success']) {
            return ['success' => false, 'error' => 'Impossible de préparer le dossier distant : ' . $folderResult['error']];
        }

        $url = self::buildUrl($remotePath);
        $auth = self::getAuth();

        try {
            $fp = @fopen($localPath, 'rb');
            if (!$fp) {
                return ['success' => false, 'error' => 'Impossible d\'ouvrir le fichier local'];
            }

            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL => $url,
                CURLOPT_CUSTOMREQUEST => 'PUT',
                CURLOPT_PUT => true,
                CURLOPT_INFILE => $fp,
                CURLOPT_INFILESIZE => $size,
                CURLOPT_USERPWD => $auth,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_CONNECTTIMEOUT => 30,
                CURLOPT_TIMEOUT => 1800, // 30 min max
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_HEADER => false,
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/octet-stream',
                ],
            ]);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $error = curl_error($ch);
            curl_close($ch);
            fclose($fp);

            $duration = round(microtime(true) - $startTime, 1);

            // Codes succès WebDAV : 201 Created, 204 No Content, 200 OK
            if (in_array($httpCode, [200, 201, 204], true)) {
                // Si configuré, supprimer le fichier local après upload
                if (class_exists('PlatformSettings') && !PlatformSettings::getBool('cloud_keep_local', true)) {
                    @unlink($localPath);
                }

                return [
                    'success' => true,
                    'remote_path' => $remotePath,
                    'duration' => $duration,
                    'size' => $size,
                    'http_code' => $httpCode,
                ];
            }

            return [
                'success' => false,
                'error' => "HTTP $httpCode" . ($error ? " - $error" : '') . ($response ? ' : ' . substr((string)$response, 0, 200) : ''),
                'duration' => $duration,
                'http_code' => $httpCode,
            ];
        } catch (Throwable $e) {
            if (isset($fp) && is_resource($fp)) fclose($fp);
            return ['success' => false, 'error' => 'Exception : ' . $e->getMessage()];
        }
    }

    /**
     * Supprime un fichier sur le cloud.
     */
    public static function delete(string $remotePath): array
    {
        if (!self::isConfigured()) {
            return ['success' => false, 'error' => 'Cloud non configuré'];
        }

        $url = self::buildUrl($remotePath);
        $auth = self::getAuth();

        try {
            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL => $url,
                CURLOPT_CUSTOMREQUEST => 'DELETE',
                CURLOPT_USERPWD => $auth,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 15,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_SSL_VERIFYPEER => true,
            ]);
            curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            // 204 No Content (OK), 404 Not Found (déjà absent — OK aussi)
            if (in_array($httpCode, [200, 204, 404], true)) {
                return ['success' => true, 'http_code' => $httpCode];
            }
            return ['success' => false, 'error' => "HTTP $httpCode", 'http_code' => $httpCode];
        } catch (Throwable $e) {
            return ['success' => false, 'error' => 'Exception : ' . $e->getMessage()];
        }
    }

    /**
     * Crée un dossier sur le cloud (récursif simple).
     */
    public static function createFolder(string $remoteFolder, ?string $usernameOverride = null): array
    {
        if (!self::isConfigured()) {
            return ['success' => false, 'error' => 'Cloud non configuré'];
        }

        // Découper le chemin en segments pour création récursive
        $segments = array_filter(explode('/', trim($remoteFolder, '/')));
        $current = '';

        foreach ($segments as $segment) {
            $current .= '/' . $segment;
            $result = self::mkcol($current, $usernameOverride);
            if (!$result['success']) {
                return $result;
            }
        }
        return ['success' => true];
    }

    /**
     * S'assure qu'un dossier existe (le crée si nécessaire).
     */
    public static function ensureFolder(string $remoteFolder): array
    {
        // Test si le dossier existe (PROPFIND)
        $url = self::buildUrl($remoteFolder . '/');
        $auth = self::getAuth();

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_CUSTOMREQUEST => 'PROPFIND',
            CURLOPT_HTTPHEADER => ['Depth: 0'],
            CURLOPT_USERPWD => $auth,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode === 207) {
            return ['success' => true]; // Existe
        }
        // Créer si pas trouvé
        return self::createFolder($remoteFolder);
    }

    /**
     * MKCOL = créer un dossier WebDAV (équivalent mkdir).
     */
    private static function mkcol(string $path, ?string $usernameOverride = null): array
    {
        $url = self::buildUrl($path, $usernameOverride);
        $username = $usernameOverride ?? (string)PlatformSettings::get('cloud_username');
        $auth = $username . ':' . PlatformSettings::get('cloud_password');

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_CUSTOMREQUEST => 'MKCOL',
            CURLOPT_USERPWD => $auth,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        // 201 Created, 405 Method Not Allowed (déjà existe — OK)
        if (in_array($httpCode, [200, 201, 405], true)) {
            return ['success' => true];
        }
        return ['success' => false, 'error' => "MKCOL HTTP $httpCode pour : $path"];
    }

    /**
     * Liste les fichiers du dossier distant (pour vérification).
     */
    public static function listRemoteFiles(): array
    {
        if (!self::isConfigured()) {
            return ['success' => false, 'error' => 'Cloud non configuré', 'files' => []];
        }

        $url = self::buildUrl(self::getRemoteFolder() . '/');
        $auth = self::getAuth();

        try {
            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL => $url,
                CURLOPT_CUSTOMREQUEST => 'PROPFIND',
                CURLOPT_HTTPHEADER => ['Depth: 1'],
                CURLOPT_USERPWD => $auth,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 15,
                CURLOPT_TIMEOUT => 60,
                CURLOPT_SSL_VERIFYPEER => true,
            ]);
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($httpCode !== 207) {
                return ['success' => false, 'error' => "HTTP $httpCode", 'files' => []];
            }

            // Parser XML WebDAV
            $files = [];
            $xml = @simplexml_load_string((string)$response);
            if ($xml !== false) {
                $xml->registerXPathNamespace('d', 'DAV:');
                foreach ($xml->xpath('//d:response') as $resp) {
                    $href = (string)($resp->xpath('d:href')[0] ?? '');
                    if (empty($href)) continue;
                    $name = basename(rawurldecode($href));
                    if (empty($name) || $name === basename(self::getRemoteFolder())) continue;
                    $sizeNode = $resp->xpath('.//d:getcontentlength');
                    $size = !empty($sizeNode) ? (int)(string)$sizeNode[0] : 0;
                    $files[] = ['name' => $name, 'size' => $size, 'href' => $href];
                }
            }
            return ['success' => true, 'files' => $files];
        } catch (Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage(), 'files' => []];
        }
    }

    // ========================================================================
    // Helpers privés
    // ========================================================================

    private static function buildUrl(string $path, ?string $usernameOverride = null): string
    {
        $base = rtrim((string)PlatformSettings::get('cloud_webdav_url'), '/');
        $provider = (string)PlatformSettings::get('cloud_provider', 'nextcloud');
        $username = $usernameOverride ?? (string)PlatformSettings::get('cloud_username');

        // === Nextcloud / ownCloud : ajouter automatiquement /remote.php/dav/files/<USER> ===
        // Si l'URL ne contient pas déjà /remote.php/, on l'ajoute
        if (in_array($provider, ['nextcloud', 'owncloud'], true)) {
            if (strpos($base, '/remote.php/') === false) {
                $base = $base . '/remote.php/dav/files/' . rawurlencode($username);
            }
        }
        // === kDrive Infomaniak : URL directe, pas de préfixe ===
        // === WebDAV générique : URL telle quelle ===

        // Encoder chaque segment du path (mais pas les /)
        $segments = explode('/', trim($path, '/'));
        $encoded = array_map('rawurlencode', $segments);
        return $base . '/' . implode('/', $encoded);
    }

    private static function getAuth(): string
    {
        return PlatformSettings::get('cloud_username') . ':' . PlatformSettings::get('cloud_password');
    }

    private static function getRemoteFolder(): string
    {
        $folder = (string)PlatformSettings::get('cloud_remote_folder', '/Backups-CabExpert');
        // Normaliser : commence par /
        if (substr($folder, 0, 1) !== '/') $folder = '/' . $folder;
        return rtrim($folder, '/');
    }

    /**
     * Marque un backup comme uploadé sur le cloud (table backups).
     */
    public static function markUploaded(int $backupId, string $remotePath): void
    {
        try {
            $db = Database::getInstance();
            $db->prepare("UPDATE backups SET cloud_uploaded_at = NOW(), cloud_remote_path = ?, cloud_error = NULL WHERE id = ?")
               ->execute([$remotePath, $backupId]);
        } catch (Throwable $e) {
            error_log('[CloudUploader] markUploaded : ' . $e->getMessage());
        }
    }

    /**
     * Marque un backup comme erreur d'upload.
     */
    public static function markError(int $backupId, string $error): void
    {
        try {
            $db = Database::getInstance();
            $db->prepare("UPDATE backups SET cloud_error = ? WHERE id = ?")
               ->execute([substr($error, 0, 1000), $backupId]);
        } catch (Throwable $e) {
            error_log('[CloudUploader] markError : ' . $e->getMessage());
        }
    }
}