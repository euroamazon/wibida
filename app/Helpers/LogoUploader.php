<?php
/**
 * CabExpert — Helper sécurisé pour l'upload de logos cabinets.
 *
 * Gère :
 *   - Validation MIME stricte (PNG, JPG, SVG)
 *   - Taille max (2 Mo)
 *   - Dimensions max (1500x1500 pour les bitmaps)
 *   - Filename safe (UUID + extension réelle)
 *   - Stockage dans /public/uploads/logos/
 *   - Suppression de l'ancien logo si remplacement
 *
 * Usage :
 *   $result = LogoUploader::handle($_FILES['logo'], $cabinetId);
 *   if ($result['ok']) {
 *       $relativePath = $result['filename']; // ex: "cabinet_4_a1b2c3.png"
 *       // Sauvegarder en BDD : UPDATE cabinets SET logo = ? WHERE id = ?
 *   } else {
 *       echo $result['error'];
 *   }
 */
class LogoUploader
{
    public const MAX_BYTES = 2 * 1024 * 1024; // 2 Mo
    public const MAX_DIM   = 1500;
    public const ALLOWED_MIME = ['image/png', 'image/jpeg', 'image/svg+xml'];
    public const ALLOWED_EXT  = ['png', 'jpg', 'jpeg', 'svg'];

    /**
     * Traite un upload de logo.
     *
     * @param array $file       Fichier issu de $_FILES['xxx']
     * @param int   $cabinetId  ID du cabinet (utilisé dans le filename)
     * @return array  ['ok' => bool, 'filename' => ?string, 'error' => ?string]
     */
    public static function handle(array $file, int $cabinetId): array
    {
        // 1. Vérif erreurs PHP
        if (!isset($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => self::phpUploadErrorMessage($file['error'] ?? UPLOAD_ERR_NO_FILE)];
        }

        // 2. Vérif taille
        if ($file['size'] > self::MAX_BYTES) {
            return ['ok' => false, 'error' => 'Fichier trop volumineux (max ' . round(self::MAX_BYTES / 1024 / 1024) . ' Mo).'];
        }
        if ($file['size'] === 0) {
            return ['ok' => false, 'error' => 'Le fichier est vide.'];
        }

        // 3. Vérif MIME (réel, pas l'extension utilisateur)
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $realMime = $finfo->file($file['tmp_name']);
        if (!in_array($realMime, self::ALLOWED_MIME, true)) {
            return ['ok' => false, 'error' => 'Format non autorisé. Formats acceptés : PNG, JPG, SVG.'];
        }

        // 4. Pour SVG : lecture du contenu et nettoyage minimal (anti XSS via SVG)
        if ($realMime === 'image/svg+xml') {
            $svgContent = file_get_contents($file['tmp_name']);
            if ($svgContent === false) {
                return ['ok' => false, 'error' => 'Impossible de lire le SVG.'];
            }
            // Refus si script ou onload ou foreignObject (attaques classiques)
            if (preg_match('/<script\b|on\w+\s*=|<foreignObject|javascript:/i', $svgContent)) {
                return ['ok' => false, 'error' => 'SVG refusé : contient du code potentiellement dangereux.'];
            }
        } else {
            // 5. Pour bitmap : vérif dimensions
            $info = @getimagesize($file['tmp_name']);
            if ($info === false) {
                return ['ok' => false, 'error' => 'Impossible de lire l\'image.'];
            }
            [$w, $h] = $info;
            if ($w > self::MAX_DIM || $h > self::MAX_DIM) {
                return ['ok' => false, 'error' => 'Image trop grande (max ' . self::MAX_DIM . 'x' . self::MAX_DIM . ' px). Actuelle : ' . $w . 'x' . $h . ' px.'];
            }
            if ($w < 50 || $h < 30) {
                return ['ok' => false, 'error' => 'Image trop petite (min 50x30 px).'];
            }
        }

        // 6. Détermination de l'extension finale (depuis le MIME réel, pas l'utilisateur)
        $extByMime = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/svg+xml' => 'svg'];
        $ext = $extByMime[$realMime];

        // 7. Génération nom de fichier safe (cabinet_X_uniqid.ext)
        $filename = 'cabinet_' . (int)$cabinetId . '_' . bin2hex(random_bytes(6)) . '.' . $ext;

        // 8. Création du dossier de destination
        $targetDir = ROOT_PATH . '/public/uploads/logos';
        if (!is_dir($targetDir)) {
            if (!@mkdir($targetDir, 0755, true)) {
                return ['ok' => false, 'error' => 'Impossible de créer le dossier de destination.'];
            }
        }

        // 9. Déplacement du fichier
        $targetPath = $targetDir . '/' . $filename;
        if (!@move_uploaded_file($file['tmp_name'], $targetPath)) {
            return ['ok' => false, 'error' => 'Échec du déplacement du fichier uploadé.'];
        }
        @chmod($targetPath, 0644);

        return ['ok' => true, 'filename' => $filename, 'error' => null];
    }

    /**
     * Supprime un logo existant.
     */
    public static function delete(?string $filename): bool
    {
        if (empty($filename)) return true;
        // Sécurité : on ne supprime QUE les fichiers à l'intérieur du dossier logos
        // (anti path traversal)
        $safe = basename($filename);
        $path = ROOT_PATH . '/public/uploads/logos/' . $safe;
        if (file_exists($path)) {
            return @unlink($path);
        }
        return true;
    }

    /**
     * Retourne l'URL publique d'un logo (pour balise <img>).
     */
    public static function url(?string $filename): ?string
    {
        if (empty($filename)) return null;
        // Si déjà une URL absolue, on la garde
        if (preg_match('/^https?:/', $filename)) return $filename;
        // Sinon on construit l'URL relative
        return '/uploads/logos/' . basename($filename);
    }

    /**
     * Retourne le chemin physique d'un logo (pour mPDF).
     */
    public static function physicalPath(?string $filename): ?string
    {
        if (empty($filename)) return null;
        if (preg_match('/^https?:/', $filename)) return null; // mPDF gère les URL
        $path = ROOT_PATH . '/public/uploads/logos/' . basename($filename);
        return file_exists($path) ? $path : null;
    }

    /** Conversion code erreur PHP → message lisible */
    private static function phpUploadErrorMessage(int $code): string
    {
        switch ($code) {
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                return 'Fichier trop volumineux.';
            case UPLOAD_ERR_PARTIAL:
                return 'Téléversement interrompu.';
            case UPLOAD_ERR_NO_FILE:
                return 'Aucun fichier sélectionné.';
            case UPLOAD_ERR_NO_TMP_DIR:
                return 'Configuration serveur incorrecte (dossier temporaire manquant).';
            case UPLOAD_ERR_CANT_WRITE:
                return 'Impossible d\'écrire sur le disque.';
            case UPLOAD_ERR_EXTENSION:
                return 'Téléversement bloqué par une extension PHP.';
        }
        return 'Erreur de téléversement (#' . $code . ').';
    }
}
