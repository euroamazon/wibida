<?php

class SecretaireController
{
    public function index(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        // Recent dossiers
        $stmt = $db->prepare("SELECT d.*, c.name as client_name FROM dossiers d LEFT JOIN clients c ON d.client_id = c.id WHERE d.cabinet_id = ? AND d.deleted_at IS NULL ORDER BY d.created_at DESC LIMIT 10");
        $stmt->execute([$cabinetId]);
        $recentDossiers = $stmt->fetchAll();

        // Recent documents
        $stmt = $db->prepare("SELECT doc.*, d.label as dossier_label FROM documents doc LEFT JOIN dossiers d ON doc.dossier_id = d.id WHERE doc.cabinet_id = ? AND doc.deleted_at IS NULL ORDER BY doc.created_at DESC LIMIT 10");
        $stmt->execute([$cabinetId]);
        $pendingDocuments = $stmt->fetchAll();

        // Upcoming deadlines (tasks due within 7 days)
        $stmt = $db->prepare("SELECT t.*, m.label as mission_label, d.label as dossier_label FROM taches t JOIN missions m ON t.mission_id = m.id JOIN dossiers d ON m.dossier_id = d.id WHERE t.cabinet_id = ? AND t.due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY) AND t.status NOT IN ('termine') AND t.deleted_at IS NULL ORDER BY t.due_date ASC LIMIT 10");
        $stmt->execute([$cabinetId]);
        $upcomingDeadlines = $stmt->fetchAll();

        // Pieces to process
        $stmt = $db->prepare("SELECT p.*, d.label as dossier_label FROM pieces_comptables p LEFT JOIN dossiers d ON p.dossier_id = d.id WHERE p.cabinet_id = ? AND p.status = 'recu' ORDER BY p.created_at DESC LIMIT 10");
        $stmt->execute([$cabinetId]);
        $piecesToProcess = $stmt->fetchAll();

        // Stats
        $pendingDocCount = count($pendingDocuments);

        $stmt = $db->prepare("SELECT COUNT(*) FROM pieces_comptables WHERE cabinet_id = ? AND status = 'recu'");
        $stmt->execute([$cabinetId]);
        $piecesCount = $stmt->fetchColumn();

        $stmt = $db->prepare("SELECT COUNT(*) FROM taches WHERE cabinet_id = ? AND due_date < CURDATE() AND status NOT IN ('termine') AND deleted_at IS NULL");
        $stmt->execute([$cabinetId]);
        $overdueCount = $stmt->fetchColumn();

        $pageTitle = 'Tableau de bord secrétaire';
        ob_start();
        include APP_PATH . '/Views/secretaire/index.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }
}
