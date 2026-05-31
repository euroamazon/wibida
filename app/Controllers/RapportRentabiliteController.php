<?php
/**
 * CabExpert — Génération + historique + envoi des rapports PDF rentabilité.
 *
 * Routes :
 *   GET  /rapports-rentabilite         → page historique
 *   POST /rapports-rentabilite/generate → génère + sauve un nouveau rapport
 *   GET  /rapports-rentabilite/download → télécharge un rapport
 *   POST /rapports-rentabilite/send    → envoie par email
 *   POST /rapports-rentabilite/delete  → supprime un rapport
 */
class RapportRentabiliteController
{
    private function checkAccess(): array
    {
        $user = currentUser();
        if (!$user) redirect('/login');
        $roleName = $user['role_name'] ?? '';
        if (!in_array($roleName, ['cabinet_admin', 'expert', 'expert_comptable'], true)
            && empty($user['is_super_admin'])) {
            flash('error', '🔒 Réservé aux experts et administrateurs.');
            redirect('/dashboard');
        }
        $cabinetId = currentCabinetId();
        if (!$cabinetId) redirect('/login');
        return ['user' => $user, 'cabinet_id' => $cabinetId];
    }

    /**
     * GET /rapports-rentabilite
     */
    public function index(): void
    {
        $ctx = $this->checkAccess();
        $cabinetId = $ctx['cabinet_id'];

        $rapports = RapportRentabiliteGenerator::getReportsForCabinet($cabinetId, 50);

        // Liste des destinataires possibles (cabinet_admin + expert)
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT u.id, u.first_name, u.last_name, u.email, COALESCE(r.label, r.name) AS role_label
            FROM users u
            JOIN roles r ON r.id = u.role_id
            WHERE u.cabinet_id = ?
              AND r.name IN ('cabinet_admin', 'expert', 'expert_comptable')
              AND u.deleted_at IS NULL AND u.status = 'active'
            ORDER BY r.name, u.last_name, u.first_name
        ");
        $stmt->execute([$cabinetId]);
        $availableRecipients = $stmt->fetchAll();

        $pageTitle = '📑 Rapports de rentabilité';
        ob_start();
        include APP_PATH . '/Views/rapports/rentabilite.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * POST /rapports-rentabilite/generate
     * Génère un nouveau rapport pour la période choisie.
     */
    public function generate(): void
    {
        $ctx = $this->checkAccess();
        $cabinetId = $ctx['cabinet_id'];
        $userId = (int)$ctx['user']['id'];
        Csrf::validate();

        $period = input('period', 'last_month');
        [$dateFrom, $dateTo, $periodLabel] = $this->parsePeriod($period);

        if (!$dateFrom || !$dateTo) {
            flash('error', '❌ Période invalide.');
            redirect('/rapports-rentabilite');
        }

        $result = RapportRentabiliteGenerator::generateForCabinet($cabinetId, $dateFrom, $dateTo, $periodLabel, $userId);

        if (empty($result['success'])) {
            flash('error', '❌ Erreur génération : ' . ($result['error'] ?? 'inconnue'));
            redirect('/rapports-rentabilite');
        }

        Audit::log('rapport_rentabilite_generated', 'cabinet', $cabinetId, null, [
            'rapport_id'   => $result['rapport_id'],
            'period_label' => $periodLabel,
            'period_from'  => $dateFrom,
            'period_to'    => $dateTo,
            'file_size_kb' => $result['file_size_kb'],
        ]);

        flash('success', '✅ Rapport "' . $periodLabel . '" généré avec succès (' . $result['file_size_kb'] . ' KB).');

        // Si "auto-send" demandé, on enchaîne
        if (!empty($_POST['send_after']) && !empty($_POST['recipients'])) {
            $emails = $this->resolveRecipientEmails($_POST['recipients'], $cabinetId);
            if (!empty($emails)) {
                $sendResult = RapportRentabiliteGenerator::sendByEmail($result['rapport_id'], $emails, input('email_message') ?: null);
                if (!empty($sendResult['success'])) {
                    flash('success', "📧 Rapport envoyé à " . $sendResult['sent_count'] . " destinataire(s).");
                }
            }
        }

        redirect('/rapports-rentabilite#rapport-' . (int)$result['rapport_id']);
    }

    /**
     * GET /rapports-rentabilite/download?id=X
     */
    public function download(): void
    {
        $ctx = $this->checkAccess();
        $cabinetId = $ctx['cabinet_id'];
        $rapportId = inputInt('id', 0);

        $rapport = RapportRentabiliteGenerator::getReport($rapportId, $cabinetId);
        if (!$rapport) {
            flash('error', '❌ Rapport introuvable.');
            redirect('/rapports-rentabilite');
        }

        $fullPath = (defined('UPLOAD_PATH') ? UPLOAD_PATH : '') . '/' . $rapport['file_path'];
        if (!is_file($fullPath)) {
            flash('error', '❌ Fichier physique introuvable.');
            redirect('/rapports-rentabilite');
        }

        Audit::log('rapport_rentabilite_downloaded', 'rapport', $rapportId, null, [
            'period_label' => $rapport['period_label'],
        ]);

        $filename = 'rapport_rentabilite_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $rapport['period_label']) . '.pdf';

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($fullPath));
        readfile($fullPath);
        exit;
    }

    /**
     * POST /rapports-rentabilite/send
     */
    public function send(): void
    {
        $ctx = $this->checkAccess();
        $cabinetId = $ctx['cabinet_id'];
        Csrf::validate();

        $rapportId = inputInt('rapport_id', 0);
        $rapport = RapportRentabiliteGenerator::getReport($rapportId, $cabinetId);
        if (!$rapport) {
            flash('error', '❌ Rapport introuvable.');
            redirect('/rapports-rentabilite');
        }

        $recipients = $_POST['recipients'] ?? [];
        $customMessage = input('email_message');

        $emails = $this->resolveRecipientEmails($recipients, $cabinetId);
        if (empty($emails)) {
            flash('error', '❌ Aucun destinataire valide.');
            redirect('/rapports-rentabilite');
        }

        $result = RapportRentabiliteGenerator::sendByEmail($rapportId, $emails, $customMessage);

        Audit::log('rapport_rentabilite_sent', 'rapport', $rapportId, null, [
            'recipients_count' => $result['sent_count'] ?? 0,
            'failed'           => $result['failed'] ?? [],
        ]);

        if (!empty($result['success'])) {
            $msg = "📧 Rapport envoyé à " . $result['sent_count'] . " destinataire(s).";
            if (!empty($result['failed'])) {
                $msg .= " ⚠️ Échecs : " . implode(', ', $result['failed']);
            }
            flash('success', $msg);
        } else {
            flash('error', '❌ Échec de l\'envoi : ' . ($result['error'] ?? 'inconnue'));
        }

        redirect('/rapports-rentabilite');
    }

    /**
     * POST /rapports-rentabilite/delete
     */
    public function delete(): void
    {
        $ctx = $this->checkAccess();
        $cabinetId = $ctx['cabinet_id'];
        Csrf::validate();

        $rapportId = inputInt('rapport_id', 0);
        $ok = RapportRentabiliteGenerator::deleteReport($rapportId, $cabinetId);

        if ($ok) {
            Audit::log('rapport_rentabilite_deleted', 'rapport', $rapportId);
            flash('success', '🗑 Rapport supprimé.');
        } else {
            flash('error', '❌ Erreur suppression.');
        }

        redirect('/rapports-rentabilite');
    }

    // ========================================================================
    // HELPERS
    // ========================================================================

    /**
     * Résout une période pré-définie en (dateFrom, dateTo, label).
     */
    private function parsePeriod(string $period): array
    {
        $today = date('Y-m-d');
        $monthsFr = ['', 'Janvier','Février','Mars','Avril','Mai','Juin','Juillet','Août','Septembre','Octobre','Novembre','Décembre'];

        switch ($period) {
            case 'last_month':
                $dateFrom = date('Y-m-01', strtotime('first day of last month'));
                $dateTo   = date('Y-m-t', strtotime('last day of last month'));
                $label = $monthsFr[(int)date('n', strtotime($dateFrom))] . ' ' . date('Y', strtotime($dateFrom));
                return [$dateFrom, $dateTo, $label];

            case 'current_month':
                $dateFrom = date('Y-m-01');
                $dateTo   = $today;
                $label = $monthsFr[(int)date('n')] . ' ' . date('Y') . ' (en cours)';
                return [$dateFrom, $dateTo, $label];

            case 'last_quarter':
                $currentQ = ceil((int)date('n') / 3);
                $lastQ = $currentQ - 1;
                $year = (int)date('Y');
                if ($lastQ < 1) { $lastQ = 4; $year--; }
                $startMonth = ($lastQ - 1) * 3 + 1;
                $dateFrom = sprintf('%04d-%02d-01', $year, $startMonth);
                $dateTo = date('Y-m-t', strtotime(sprintf('%04d-%02d-01', $year, $startMonth + 2)));
                $label = "T$lastQ $year";
                return [$dateFrom, $dateTo, $label];

            case 'current_quarter':
                $currentQ = ceil((int)date('n') / 3);
                $year = (int)date('Y');
                $startMonth = ($currentQ - 1) * 3 + 1;
                $dateFrom = sprintf('%04d-%02d-01', $year, $startMonth);
                $dateTo = $today;
                $label = "T$currentQ $year (en cours)";
                return [$dateFrom, $dateTo, $label];

            case 'ytd':
                $year = (int)date('Y');
                $dateFrom = sprintf('%04d-01-01', $year);
                $dateTo = $today;
                $label = "Année $year (à ce jour)";
                return [$dateFrom, $dateTo, $label];

            case 'last_year':
                $year = (int)date('Y') - 1;
                $dateFrom = "$year-01-01";
                $dateTo = "$year-12-31";
                $label = "Année $year";
                return [$dateFrom, $dateTo, $label];

            case 'last_12_months':
                $dateFrom = date('Y-m-d', strtotime('-12 months'));
                $dateTo = $today;
                $label = '12 derniers mois';
                return [$dateFrom, $dateTo, $label];

            case 'custom':
                $dateFrom = input('date_from', '');
                $dateTo = input('date_to', '');
                if (empty($dateFrom) || empty($dateTo) || strtotime($dateFrom) === false || strtotime($dateTo) === false) {
                    return [null, null, ''];
                }
                $label = 'Du ' . date('d/m/Y', strtotime($dateFrom)) . ' au ' . date('d/m/Y', strtotime($dateTo));
                return [$dateFrom, $dateTo, $label];

            default:
                // Default = last month
                return $this->parsePeriod('last_month');
        }
    }

    /**
     * Résout les recipient IDs ou emails libres → liste d'emails valides.
     */
    private function resolveRecipientEmails($recipients, int $cabinetId): array
    {
        if (!is_array($recipients)) $recipients = [$recipients];
        $emails = [];

        $db = Database::getInstance();

        foreach ($recipients as $r) {
            $r = trim((string)$r);
            if (empty($r)) continue;

            // Si c'est un email direct
            if (filter_var($r, FILTER_VALIDATE_EMAIL)) {
                $emails[] = $r;
                continue;
            }

            // Sinon, c'est un user_id : récupérer son email
            if (ctype_digit($r)) {
                $userId = (int)$r;
                try {
                    $stmt = $db->prepare("SELECT email FROM users WHERE id = ? AND cabinet_id = ? AND deleted_at IS NULL");
                    $stmt->execute([$userId, $cabinetId]);
                    $email = $stmt->fetchColumn();
                    if ($email && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        $emails[] = $email;
                    }
                } catch (Throwable $e) {
                    // ignore
                }
            }
        }

        return array_unique($emails);
    }
}
