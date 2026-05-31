<?php

class ApiController
{
    private function cabinetId(): int
    {
        $id = $_SESSION['api_cabinet_id'] ?? null;
        if (!$id) {
            jsonResponse(['error' => 'Non authentifié'], 401);
        }
        return (int)$id;
    }

    public function getDossiers(): void
    {
        $db = Database::getInstance();
        $cabinetId = $this->cabinetId();

        $stmt = $db->prepare("SELECT d.id, d.ref, d.label, d.status, d.sector, c.name as client_name, d.created_at FROM dossiers d LEFT JOIN clients c ON d.client_id = c.id WHERE d.cabinet_id = ? AND d.deleted_at IS NULL ORDER BY d.created_at DESC");
        $stmt->execute([$cabinetId]);

        jsonResponse(['data' => $stmt->fetchAll()]);
    }

    public function getMissions(): void
    {
        $db = Database::getInstance();
        $cabinetId = $this->cabinetId();

        $stmt = $db->prepare("SELECT m.id, m.ref, m.label, m.status, m.due_date, d.label as dossier_label, n.name as nature FROM missions m LEFT JOIN dossiers d ON m.dossier_id = d.id LEFT JOIN natures n ON m.nature_id = n.id WHERE m.cabinet_id = ? AND m.deleted_at IS NULL ORDER BY m.created_at DESC");
        $stmt->execute([$cabinetId]);

        jsonResponse(['data' => $stmt->fetchAll()]);
    }

    public function getTaches(): void
    {
        $db = Database::getInstance();
        $cabinetId = $this->cabinetId();

        $stmt = $db->prepare("SELECT t.id, t.label, t.status, t.priority, t.due_date, m.label as mission_label, u.first_name, u.last_name FROM taches t LEFT JOIN missions m ON t.mission_id = m.id LEFT JOIN users u ON t.assigned_to = u.id WHERE t.cabinet_id = ? AND t.deleted_at IS NULL ORDER BY t.due_date");
        $stmt->execute([$cabinetId]);

        jsonResponse(['data' => $stmt->fetchAll()]);
    }

    public function getFactures(): void
    {
        $db = Database::getInstance();
        $cabinetId = $this->cabinetId();

        $stmt = $db->prepare("SELECT i.id, i.ref, i.subtotal_ht, i.tva_amount, i.total_ttc, i.status, i.date_emission, i.date_echeance, c.name as client_name FROM invoices i LEFT JOIN clients c ON i.client_id = c.id WHERE i.cabinet_id = ? AND i.deleted_at IS NULL ORDER BY i.date_emission DESC");
        $stmt->execute([$cabinetId]);

        jsonResponse(['data' => $stmt->fetchAll()]);
    }

    public function getDocuments(): void
    {
        $db = Database::getInstance();
        $cabinetId = $this->cabinetId();

        $stmt = $db->prepare("SELECT doc.id, doc.name, doc.category, doc.created_at, d.label as dossier_label FROM documents doc LEFT JOIN dossiers d ON doc.dossier_id = d.id WHERE doc.cabinet_id = ? AND doc.deleted_at IS NULL ORDER BY doc.created_at DESC");
        $stmt->execute([$cabinetId]);

        jsonResponse(['data' => $stmt->fetchAll()]);
    }

    public function getTimesheet(): void
    {
        $db = Database::getInstance();
        $cabinetId = $this->cabinetId();

        $stmt = $db->prepare("SELECT ts.id, ts.date, ts.hours, ts.description, u.first_name, u.last_name, t.label as tache_label FROM timesheets ts LEFT JOIN users u ON ts.user_id = u.id LEFT JOIN taches t ON ts.tache_id = t.id WHERE ts.cabinet_id = ? ORDER BY ts.date DESC");
        $stmt->execute([$cabinetId]);

        jsonResponse(['data' => $stmt->fetchAll()]);
    }

    public function getNotifications(): void
    {
        $db = Database::getInstance();
        $cabinetId = $this->cabinetId();

        $stmt = $db->prepare("SELECT id, title, message, type, is_read, created_at FROM notifications WHERE cabinet_id = ? ORDER BY created_at DESC LIMIT 50");
        $stmt->execute([$cabinetId]);

        jsonResponse(['data' => $stmt->fetchAll()]);
    }

    public function createDossier(): void
    {
        $db = Database::getInstance();
        $cabinetId = $this->cabinetId();

        $data = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $label = trim($data['label'] ?? '');
        $clientId = (int)($data['client_id'] ?? 0);

        if (empty($label) || !$clientId) {
            jsonResponse(['error' => 'label et client_id obligatoires'], 422);
        }

        $stmt = $db->prepare("SELECT COUNT(*) FROM dossiers WHERE cabinet_id = ?");
        $stmt->execute([$cabinetId]);
        $count = $stmt->fetchColumn() + 1;
        $ref = 'DOS-' . str_pad($count, 4, '0', STR_PAD_LEFT);

        $yearId = null;
        $ay = activeYear();
        if ($ay) $yearId = $ay['id'];

        $db->prepare("INSERT INTO dossiers (cabinet_id, year_id, client_id, ref, label, sector, status) VALUES (?, ?, ?, ?, ?, ?, 'actif')")
            ->execute([$cabinetId, $yearId, $clientId, $ref, $label, $data['sector'] ?? '']);

        $id = $db->lastInsertId();
        Audit::log('api_dossier_created', 'dossier', $id, null, null, $cabinetId);

        jsonResponse(['data' => ['id' => $id, 'ref' => $ref, 'label' => $label]], 201);
    }

    public function createMission(): void
    {
        $db = Database::getInstance();
        $cabinetId = $this->cabinetId();

        $data = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $label = trim($data['label'] ?? '');
        $dossierId = (int)($data['dossier_id'] ?? 0);

        if (empty($label) || !$dossierId) {
            jsonResponse(['error' => 'label et dossier_id obligatoires'], 422);
        }

        $stmt = $db->prepare("SELECT COUNT(*) FROM missions WHERE cabinet_id = ?");
        $stmt->execute([$cabinetId]);
        $count = $stmt->fetchColumn() + 1;
        $ref = 'MIS-' . str_pad($count, 4, '0', STR_PAD_LEFT);

        $db->prepare("INSERT INTO missions (cabinet_id, dossier_id, ref, label, nature_id, status) VALUES (?, ?, ?, ?, ?, 'non_demarre')")
            ->execute([$cabinetId, $dossierId, $ref, $label, $data['nature_id'] ?? null]);

        $id = $db->lastInsertId();
        Audit::log('api_mission_created', 'mission', $id, null, null, $cabinetId);

        jsonResponse(['data' => ['id' => $id, 'ref' => $ref, 'label' => $label]], 201);
    }

    public function createTache(): void
    {
        $db = Database::getInstance();
        $cabinetId = $this->cabinetId();

        $data = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $label = trim($data['label'] ?? '');
        $missionId = (int)($data['mission_id'] ?? 0);

        if (empty($label) || !$missionId) {
            jsonResponse(['error' => 'label et mission_id obligatoires'], 422);
        }

        $db->prepare("INSERT INTO taches (cabinet_id, mission_id, label, assigned_to, priority, due_date, status) VALUES (?, ?, ?, ?, ?, ?, 'a_faire')")
            ->execute([$cabinetId, $missionId, $label, $data['assigned_to'] ?? null, $data['priority'] ?? 'normal', $data['due_date'] ?? null]);

        $id = $db->lastInsertId();
        Audit::log('api_tache_created', 'tache', $id, null, null, $cabinetId);

        jsonResponse(['data' => ['id' => $id, 'label' => $label]], 201);
    }
}
