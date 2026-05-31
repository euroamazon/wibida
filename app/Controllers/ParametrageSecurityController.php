<?php
/**
 * CabExpert — ParametrageSecurityController
 *
 * Gère la page sécurité du cabinet (politique 2FA + liste users).
 * Réservé aux cabinet_admin (et super-admin via shadow).
 */
class ParametrageSecurityController
{
    /**
     * Affiche la page sécurité.
     */
    public function index(): void
    {
        Auth::requireLogin();
        $user = Auth::user();

        // Cabinet_admin uniquement (ou super-admin)
        if (($user['role_name'] ?? '') !== 'cabinet_admin' && empty($user['is_super_admin'])) {
            flash('error', 'Accès réservé aux administrateurs du cabinet.');
            redirect('/dashboard');
        }

        $cabinetId = currentCabinetId();
        if (!$cabinetId) {
            flash('error', 'Aucun cabinet actif.');
            redirect('/dashboard');
        }

        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT id, name FROM cabinets WHERE id = ?");
        $stmt->execute([$cabinetId]);
        $cabinet = $stmt->fetch();

        $policy = TwoFactorPolicy::getPolicy($cabinetId);
        $users  = TwoFactorPolicy::listUsersWithStatus($cabinetId);

        $pageTitle  = 'Sécurité — Politique 2FA';
        $currentUri = '/parametrage/security';
        ob_start();
        include APP_PATH . '/Views/parametrage/security.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * Met à jour la politique 2FA du cabinet.
     */
    public function savePolicy(): void
    {
        Auth::requireLogin();
        if (class_exists('Csrf')) Csrf::validate();

        $user = Auth::user();
        if (($user['role_name'] ?? '') !== 'cabinet_admin' && empty($user['is_super_admin'])) {
            flash('error', 'Accès réservé.');
            redirect('/dashboard');
        }

        $cabinetId = currentCabinetId();
        $policy = input('policy', 'optional');

        if (!TwoFactorPolicy::setPolicy((int)$cabinetId, $policy)) {
            flash('error', 'Politique invalide.');
            redirect('/parametrage/security');
        }

        $labels = [
            'optional'    => 'Optionnelle',
            'admins_only' => 'Admins uniquement',
            'all_users'   => 'Tous les utilisateurs',
        ];
        $label = $labels[$policy] ?? $policy;
        flash('success', "✅ Politique 2FA mise à jour : {$label}");
        redirect('/parametrage/security');
    }
}
