<?php
/**
 * CabExpert — ProfileController
 *
 * Gère la page profil utilisateur (4 onglets : Infos, Sécurité, Préférences, Activité).
 *
 * Routes :
 *   GET  /profile                  → page profil (onglet par défaut: infos)
 *   GET  /profile?tab=security     → onglet sécurité
 *   GET  /profile?tab=preferences  → onglet préférences
 *   GET  /profile?tab=activity     → onglet activité
 *   POST /profile/save             → enregistrer les infos
 *   POST /profile/password         → changer le mot de passe
 *   POST /profile/avatar           → uploader un avatar
 *   POST /profile/avatar-delete    → supprimer l'avatar
 *   POST /profile/preferences      → enregistrer les préférences
 */
class ProfileController
{
    /**
     * Affiche la page profil avec onglets.
     */
    public function show(): void
    {
        Auth::requireLogin();
        $user = Auth::user();
        $tab  = input('tab', 'info');
        if (!in_array($tab, ['info', 'security', 'preferences', 'activity'], true)) {
            $tab = 'info';
        }

        $db = Database::getInstance();

        // Recharger l'utilisateur depuis la BDD pour avoir les données fraîches
        $stmt = $db->prepare("
            SELECT u.*, r.label AS role_label, r.name AS role_name, c.name AS cabinet_name
              FROM users u
              JOIN roles r ON r.id = u.role_id
              LEFT JOIN cabinets c ON c.id = u.cabinet_id
             WHERE u.id = ?
        ");
        $stmt->execute([$user['id']]);
        $userData = $stmt->fetch();

        // Stats personnelles (pour l'onglet activité)
        $stats = $this->computePersonalStats((int)$user['id'], (int)($user['cabinet_id'] ?? 0));

        // Préférences décodées depuis user.settings (JSON)
        $preferences = [];
        if (!empty($userData['settings'])) {
            $decoded = json_decode($userData['settings'], true);
            if (is_array($decoded)) {
                $preferences = $decoded;
            }
        }
        // Valeurs par défaut
        $preferences = array_merge([
            'language'        => 'fr',
            'timezone'        => 'Africa/Casablanca',
            'date_format'     => 'd/m/Y',
            'notify_email'    => true,
            'notify_assignment' => true,
            'notify_invoice'  => true,
            'notify_fiscal'   => true,
            'theme'           => 'light',
        ], $preferences);

        $pageTitle = 'Mon profil';
        $currentUri = '/profile';
        ob_start();
        include APP_PATH . '/Views/profile/index.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * Enregistre les infos perso (nom, prénom, téléphone).
     */
    public function save(): void
    {
        Auth::requireLogin();
        if (class_exists('Csrf')) Csrf::validate();

        $user = Auth::user();
        $firstName = trim(input('first_name', ''));
        $lastName  = trim(input('last_name', ''));
        $phone     = trim(input('phone', ''));

        // Validation simple
        if ($firstName === '' || $lastName === '') {
            flash('error', 'Le prénom et le nom sont obligatoires.');
            redirect('/profile');
        }
        if (mb_strlen($firstName) > 100 || mb_strlen($lastName) > 100) {
            flash('error', 'Prénom ou nom trop long (max 100 caractères).');
            redirect('/profile');
        }
        if ($phone !== '' && mb_strlen($phone) > 50) {
            flash('error', 'Numéro de téléphone trop long.');
            redirect('/profile');
        }

        $db = Database::getInstance();
        $stmt = $db->prepare("
            UPDATE users
               SET first_name = ?, last_name = ?, phone = ?, updated_at = NOW()
             WHERE id = ?
        ");
        $stmt->execute([$firstName, $lastName, $phone ?: null, $user['id']]);

        // Refresh la session avec les nouvelles données
        if (method_exists('Auth', 'refresh')) {
            Auth::refresh();
        } else {
            // Fallback : recharger via attempt n'est pas possible sans password,
            // on met à jour directement la session
            $_SESSION['user']['first_name'] = $firstName;
            $_SESSION['user']['last_name']  = $lastName;
            $_SESSION['user']['phone']      = $phone ?: null;
        }

        flash('success', 'Vos informations ont été mises à jour.');
        redirect('/profile?tab=info');
    }

    /**
     * Change le mot de passe.
     */
    public function password(): void
    {
        Auth::requireLogin();
        if (class_exists('Csrf')) Csrf::validate();

        $user = Auth::user();
        $oldPassword = input('old_password', '');
        $newPassword = input('new_password', '');
        $confirm     = input('confirm_password', '');

        if ($oldPassword === '' || $newPassword === '' || $confirm === '') {
            flash('error', 'Tous les champs mot de passe sont obligatoires.');
            redirect('/profile?tab=security');
        }
        if ($newPassword !== $confirm) {
            flash('error', 'Le nouveau mot de passe et la confirmation ne correspondent pas.');
            redirect('/profile?tab=security');
        }
        if (mb_strlen($newPassword) < 8) {
            flash('error', 'Le nouveau mot de passe doit faire au moins 8 caractères.');
            redirect('/profile?tab=security');
        }
        if ($newPassword === $oldPassword) {
            flash('error', 'Le nouveau mot de passe doit être différent de l\'ancien.');
            redirect('/profile?tab=security');
        }

        // Vérifier l'ancien mot de passe
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$user['id']]);
        $hash = $stmt->fetchColumn();

        if (!$hash || !password_verify($oldPassword, $hash)) {
            flash('error', 'Ancien mot de passe incorrect.');
            redirect('/profile?tab=security');
        }

        // Mettre à jour
        $newHash = password_hash($newPassword, PASSWORD_BCRYPT);
        $stmt = $db->prepare("UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$newHash, $user['id']]);

        flash('success', 'Mot de passe modifié avec succès.');
        redirect('/profile?tab=security');
    }

    /**
     * Upload de l'avatar.
     */
    public function avatar(): void
    {
        Auth::requireLogin();
        if (class_exists('Csrf')) Csrf::validate();

        $user = Auth::user();

        if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
            flash('error', 'Aucun fichier reçu ou erreur d\'upload.');
            redirect('/profile?tab=info');
        }

        $file = $_FILES['avatar'];

        // Validations
        if ($file['size'] > 2 * 1024 * 1024) {
            flash('error', 'Image trop lourde (max 2 Mo).');
            redirect('/profile?tab=info');
        }

        $allowedMime = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        $mime = function_exists('mime_content_type') ? mime_content_type($file['tmp_name']) : null;
        if ($mime && !in_array($mime, $allowedMime, true)) {
            flash('error', 'Format non supporté. Utilisez JPG, PNG, WEBP ou GIF.');
            redirect('/profile?tab=info');
        }

        // Détecter l'extension
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
            flash('error', 'Extension non supportée.');
            redirect('/profile?tab=info');
        }

        // Créer le dossier si nécessaire
        $publicPath = defined('PUBLIC_PATH') ? PUBLIC_PATH : (dirname(__DIR__, 2) . '/public');
        $uploadDir  = $publicPath . '/uploads/avatars';
        if (!is_dir($uploadDir)) {
            if (!@mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
                error_log('[ProfileController] Impossible de créer le dossier avatars : ' . $uploadDir . ' (vérifier les permissions serveur)');
            }
        }

        // Nom de fichier unique : avatar_{userId}_{timestamp}.{ext}
        $filename = 'avatar_' . $user['id'] . '_' . time() . '.' . $ext;
        $target   = $uploadDir . '/' . $filename;

        if (!move_uploaded_file($file['tmp_name'], $target)) {
            flash('error', 'Échec de l\'enregistrement de l\'image.');
            redirect('/profile?tab=info');
        }

        // Supprimer l'ancien avatar si existant
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT avatar FROM users WHERE id = ?");
        $stmt->execute([$user['id']]);
        $oldAvatar = $stmt->fetchColumn();
        if ($oldAvatar) {
            $oldPath = $publicPath . '/' . ltrim($oldAvatar, '/');
            if (is_file($oldPath)) {
                @unlink($oldPath);
            }
        }

        // Mettre à jour la BDD
        $publicUrl = '/uploads/avatars/' . $filename;
        $stmt = $db->prepare("UPDATE users SET avatar = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$publicUrl, $user['id']]);

        // Refresh session
        $_SESSION['user']['avatar'] = $publicUrl;

        flash('success', 'Photo de profil mise à jour.');
        redirect('/profile?tab=info');
    }

    /**
     * Supprime l'avatar.
     */
    public function avatarDelete(): void
    {
        Auth::requireLogin();
        if (class_exists('Csrf')) Csrf::validate();

        $user = Auth::user();
        $db   = Database::getInstance();

        $stmt = $db->prepare("SELECT avatar FROM users WHERE id = ?");
        $stmt->execute([$user['id']]);
        $oldAvatar = $stmt->fetchColumn();

        if ($oldAvatar) {
            $publicPath = defined('PUBLIC_PATH') ? PUBLIC_PATH : (dirname(__DIR__, 2) . '/public');
            $oldPath = $publicPath . '/' . ltrim($oldAvatar, '/');
            if (is_file($oldPath)) {
                @unlink($oldPath);
            }
        }

        $stmt = $db->prepare("UPDATE users SET avatar = NULL, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$user['id']]);

        $_SESSION['user']['avatar'] = null;

        flash('success', 'Photo de profil supprimée.');
        redirect('/profile?tab=info');
    }

    /**
     * Enregistre les préférences (langue, timezone, notifs, thème).
     */
    public function preferences(): void
    {
        Auth::requireLogin();
        if (class_exists('Csrf')) Csrf::validate();

        $user = Auth::user();
        $db   = Database::getInstance();

        // Lire les settings actuels
        $stmt = $db->prepare("SELECT settings FROM users WHERE id = ?");
        $stmt->execute([$user['id']]);
        $current = $stmt->fetchColumn();
        $settings = [];
        if ($current) {
            $decoded = json_decode($current, true);
            if (is_array($decoded)) $settings = $decoded;
        }

        // Mise à jour
        $language = input('language', 'fr');
        if (!in_array($language, ['fr', 'en', 'ar'], true)) $language = 'fr';
        $settings['language'] = $language;

        $timezone = input('timezone', 'Africa/Casablanca');
        $allowedTz = ['Africa/Casablanca', 'Europe/Paris', 'Europe/London', 'America/New_York', 'UTC'];
        if (!in_array($timezone, $allowedTz, true)) $timezone = 'Africa/Casablanca';
        $settings['timezone'] = $timezone;

        $dateFormat = input('date_format', 'd/m/Y');
        if (!in_array($dateFormat, ['d/m/Y', 'Y-m-d', 'm/d/Y', 'd-M-Y'], true)) $dateFormat = 'd/m/Y';
        $settings['date_format'] = $dateFormat;

        $settings['notify_email']      = !empty(input('notify_email', '0')) ? true : false;
        $settings['notify_assignment'] = !empty(input('notify_assignment', '0')) ? true : false;
        $settings['notify_invoice']    = !empty(input('notify_invoice', '0')) ? true : false;
        $settings['notify_fiscal']     = !empty(input('notify_fiscal', '0')) ? true : false;

        $theme = input('theme', 'light');
        if (!in_array($theme, ['light', 'dark', 'auto'], true)) $theme = 'light';
        $settings['theme'] = $theme;

        // Save
        $stmt = $db->prepare("UPDATE users SET settings = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([json_encode($settings, JSON_UNESCAPED_UNICODE), $user['id']]);

        flash('success', 'Préférences enregistrées.');
        redirect('/profile?tab=preferences');
    }

    /**
     * Calcule les statistiques personnelles pour l'onglet "Mon activité".
     */
    private function computePersonalStats(int $userId, int $cabinetId): array
    {
        $db = Database::getInstance();
        $stats = [
            'tasks_total'      => 0,
            'tasks_done'       => 0,
            'tasks_in_progress'=> 0,
            'missions_active'  => 0,
            'hours_this_month' => 0.0,
            'hours_total'      => 0.0,
            'last_login_at'    => null,
            'created_at'       => null,
            'invoices_created' => 0,
        ];

        try {
            // Tâches assignées
            $stmt = $db->prepare("
                SELECT
                    COUNT(*) AS total,
                    SUM(CASE WHEN status = 'termine'  THEN 1 ELSE 0 END) AS done,
                    SUM(CASE WHEN status = 'en_cours' THEN 1 ELSE 0 END) AS in_progress
                  FROM taches
                 WHERE assigned_to = ? AND cabinet_id = ? AND deleted_at IS NULL
            ");
            $stmt->execute([$userId, $cabinetId]);
            $row = $stmt->fetch();
            if ($row) {
                $stats['tasks_total']       = (int)$row['total'];
                $stats['tasks_done']        = (int)$row['done'];
                $stats['tasks_in_progress'] = (int)$row['in_progress'];
            }

            // Missions où il est responsable
            $stmt = $db->prepare("
                SELECT COUNT(*) FROM missions
                 WHERE responsable_id = ? AND cabinet_id = ?
                   AND status IN ('en_cours', 'en_revue') AND deleted_at IS NULL
            ");
            $stmt->execute([$userId, $cabinetId]);
            $stats['missions_active'] = (int)$stmt->fetchColumn();

            // Heures du mois
            $stmt = $db->prepare("
                SELECT COALESCE(SUM(hours), 0) FROM timesheets
                 WHERE user_id = ? AND cabinet_id = ?
                   AND date >= DATE_FORMAT(CURDATE(), '%Y-%m-01')
                   AND deleted_at IS NULL
            ");
            $stmt->execute([$userId, $cabinetId]);
            $stats['hours_this_month'] = (float)$stmt->fetchColumn();

            // Heures totales
            $stmt = $db->prepare("
                SELECT COALESCE(SUM(hours), 0) FROM timesheets
                 WHERE user_id = ? AND cabinet_id = ? AND deleted_at IS NULL
            ");
            $stmt->execute([$userId, $cabinetId]);
            $stats['hours_total'] = (float)$stmt->fetchColumn();

            // Last login + creation
            $stmt = $db->prepare("SELECT last_login_at, created_at FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $u = $stmt->fetch();
            if ($u) {
                $stats['last_login_at'] = $u['last_login_at'];
                $stats['created_at']    = $u['created_at'];
            }
        } catch (Exception $e) {
            // Si une table n'existe pas, on continue sans crash
        }

        return $stats;
    }
}
