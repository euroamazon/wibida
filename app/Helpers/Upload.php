<?php
/**
 * CabExpert Platform v4 - Upload Helper
 *
 * Range les fichiers dans des dossiers par slug de cabinet :
 *   /uploads/<slug-cabinet>/<sous-dossier>/<année>/<fichier>
 * Ex : /uploads/aco-consulting/ged/2026/xyz123_1729000000.pdf
 */

class Upload
{
    private static array $allowedExtensions = ['pdf','doc','docx','xls','xlsx','csv','jpg','jpeg','png','gif','zip','rar','txt','ppt','pptx'];
    private static int $maxSize = 10485760; // 10MB

    /**
     * Retourne le slug du cabinet courant (pour nommer le dossier).
     * Fallback sur l'ID si aucun slug trouvé (compatibilité).
     */
    private static function cabinetFolderName(): string
    {
        $cabinet = Tenant::cabinet();
        if ($cabinet && !empty($cabinet['slug'])) {
            // Sanitizer : uniquement alphanumériques + tiret (anti-path-traversal)
            return preg_replace('/[^a-z0-9\-]/', '', strtolower($cabinet['slug']));
        }

        // Fallback : utiliser l'ID (pour ne pas casser si le cabinet n'est pas détecté)
        $cabinetId = currentCabinetId() ?? 0;
        return (string)$cabinetId;
    }

    public static function handle(array $file, string $subDir = ''): ?array
    {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return null;
        }

        // Validate size
        if ($file['size'] > self::$maxSize) {
            throw new \RuntimeException('Fichier trop volumineux (max 10 MB)');
        }

        // Validate extension
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, self::$allowedExtensions)) {
            throw new \RuntimeException('Type de fichier non autorisé: ' . $ext);
        }

        // Validate MIME type
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        // Build path avec SLUG du cabinet
        $folderName = self::cabinetFolderName();
        $year = date('Y');
        $dir = UPLOAD_PATH . '/' . $folderName;
        if ($subDir) {
            // Sanitizer sous-dossier aussi (sécurité anti-path-traversal)
            $subDir = preg_replace('/[^a-zA-Z0-9_\-\/]/', '', $subDir);
            $dir .= '/' . $subDir;
        }
        $dir .= '/' . $year;

        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        // Generate safe filename
        $safeName = bin2hex(random_bytes(8)) . '_' . time() . '.' . $ext;
        $fullPath = $dir . '/' . $safeName;
        $relativePath = str_replace(UPLOAD_PATH . '/', '', $fullPath);

        if (!move_uploaded_file($file['tmp_name'], $fullPath)) {
            throw new \RuntimeException('Erreur lors du téléchargement');
        }

        return [
            'name' => $safeName,
            'original_name' => $file['name'],
            'file_path' => $relativePath,
            'file_size' => $file['size'],
            'mime_type' => $mimeType,
            'extension' => $ext,
        ];
    }

    public static function delete(string $relativePath): bool
    {
        $fullPath = UPLOAD_PATH . '/' . $relativePath;
        if (file_exists($fullPath)) {
            return unlink($fullPath);
        }
        return false;
    }

    /**
     * Retourne le chemin absolu du dossier d'un cabinet (par slug).
     * Utile pour lister/migrer.
     */
    public static function cabinetFolder(?string $slug = null): string
    {
        if ($slug === null) {
            $slug = self::cabinetFolderName();
        } else {
            $slug = preg_replace('/[^a-z0-9\-]/', '', strtolower($slug));
        }
        return UPLOAD_PATH . '/' . $slug;
    }
}
