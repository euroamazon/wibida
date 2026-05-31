<?php

class AccueilController
{
    public function index(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $today = date('Y-m-d');

        // Today's visitors
        $stmt = $db->prepare("SELECT * FROM visitors WHERE cabinet_id = ? AND DATE(check_in) = ? ORDER BY check_in DESC");
        $stmt->execute([$cabinetId, $today]);
        $visitors = $stmt->fetchAll();

        // Today's appointments
        $stmt = $db->prepare("SELECT a.*, u.first_name, u.last_name FROM appointments a LEFT JOIN users u ON a.user_id = u.id WHERE a.cabinet_id = ? AND a.date = ? ORDER BY a.time_start ASC");
        $stmt->execute([$cabinetId, $today]);
        $appointments = $stmt->fetchAll();

        // Today's calls
        $stmt = $db->prepare("SELECT c.*, u.first_name, u.last_name FROM calls c LEFT JOIN users u ON c.for_user_id = u.id WHERE c.cabinet_id = ? AND DATE(c.call_date) = ? ORDER BY c.call_date DESC");
        $stmt->execute([$cabinetId, $today]);
        $calls = $stmt->fetchAll();

        // Recent mail
        $stmt = $db->prepare("SELECT * FROM mail_registry WHERE cabinet_id = ? ORDER BY created_at DESC LIMIT 20");
        $stmt->execute([$cabinetId]);
        $mails = $stmt->fetchAll();

        // Stats
        $stmt = $db->prepare("SELECT COUNT(*) FROM visitors WHERE cabinet_id = ? AND DATE(check_in) = ?");
        $stmt->execute([$cabinetId, $today]);
        $visitorCount = $stmt->fetchColumn();

        $stmt = $db->prepare("SELECT COUNT(*) FROM appointments WHERE cabinet_id = ? AND date = ?");
        $stmt->execute([$cabinetId, $today]);
        $appointmentCount = $stmt->fetchColumn();

        $stmt = $db->prepare("SELECT COUNT(*) FROM calls WHERE cabinet_id = ? AND DATE(call_date) = ?");
        $stmt->execute([$cabinetId, $today]);
        $callCount = $stmt->fetchColumn();

        $stmt = $db->prepare("SELECT COUNT(*) FROM mail_registry WHERE cabinet_id = ? AND DATE(created_at) = ?");
        $stmt->execute([$cabinetId, $today]);
        $mailCount = $stmt->fetchColumn();

        // Users for appointment form
        $stmt = $db->prepare("SELECT id, first_name, last_name FROM users WHERE cabinet_id = ? AND status = 'active' AND deleted_at IS NULL ORDER BY first_name");
        $stmt->execute([$cabinetId]);
        $users = $stmt->fetchAll();

        $pageTitle = 'Accueil - Réception';
        ob_start();
        include APP_PATH . '/Views/accueil/index.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    public function storeVisitor(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        $name = trim(input('name', ''));
        $company = trim(input('company', ''));
        $phone = trim(input('phone', ''));
        $purpose = trim(input('purpose', ''));
        $hostUserId = inputInt('host_user_id') ?: null;
        $checkIn = trim(input('check_in', '')) ?: date('Y-m-d H:i:s');

        if (empty($name)) {
            flash('error', 'Le nom du visiteur est obligatoire.');
            redirect('/accueil');
        }

        $db->prepare("INSERT INTO visitors (cabinet_id, name, company, phone, purpose, host_user_id, check_in) VALUES (?, ?, ?, ?, ?, ?, ?)")
            ->execute([$cabinetId, $name, $company, $phone, $purpose, $hostUserId, $checkIn]);

        Audit::log('visitor_registered', 'visitor', $db->lastInsertId());
        flash('success', 'Visiteur enregistré.');
        redirect('/accueil');
    }

    public function storeAppointment(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        $title = trim(input('title', ''));
        $date = trim(input('date', ''));
        $timeStart = trim(input('time_start', ''));
        $timeEnd = trim(input('time_end', ''));
        $userId = inputInt('user_id') ?: null;
        $clientId = inputInt('client_id') ?: null;
        $notes = trim(input('notes', ''));

        if (empty($title) || empty($date)) {
            flash('error', 'Titre et date obligatoires.');
            redirect('/accueil');
        }

        $db->prepare("INSERT INTO appointments (cabinet_id, title, date, time_start, time_end, user_id, client_id, notes, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'planifie')")
            ->execute([$cabinetId, $title, $date, $timeStart ?: null, $timeEnd ?: null, $userId, $clientId, $notes]);

        Audit::log('appointment_created', 'appointment', $db->lastInsertId());
        flash('success', 'Rendez-vous créé.');
        redirect('/accueil');
    }

    public function storeCall(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        $callerName = trim(input('caller_name', ''));
        $callerPhone = trim(input('caller_phone', ''));
        $direction = input('direction', 'entrant');
        $forUserId = inputInt('for_user_id') ?: null;
        $subject = trim(input('subject', ''));
        $notes = trim(input('notes', ''));
        $callDate = trim(input('call_date', '')) ?: date('Y-m-d H:i:s');

        if (empty($callerName)) {
            flash('error', 'Le nom de l\'appelant est obligatoire.');
            redirect('/accueil');
        }

        $db->prepare("INSERT INTO calls (cabinet_id, caller_name, caller_phone, direction, for_user_id, subject, notes, call_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?)")
            ->execute([$cabinetId, $callerName, $callerPhone, $direction, $forUserId, $subject, $notes, $callDate]);

        Audit::log('call_logged', 'call', $db->lastInsertId());
        flash('success', 'Appel enregistré.');
        redirect('/accueil');
    }

    public function storeMail(): void
    {
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        $direction = input('direction', 'entrant');
        $sender = trim(input('sender', ''));
        $recipient = trim(input('recipient', ''));
        $subject = trim(input('subject', ''));
        $reference = trim(input('reference', ''));
        $notes = trim(input('notes', ''));
        $date = trim(input('date', '')) ?: date('Y-m-d');
        $type = input('type', 'lettre');

        if (empty($subject)) {
            flash('error', 'L\'objet du courrier est obligatoire.');
            redirect('/accueil');
        }

        $db->prepare("INSERT INTO mail_registry (cabinet_id, direction, sender, recipient, subject, reference, notes, date, type) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)")
            ->execute([$cabinetId, $direction, $sender, $recipient, $subject, $reference, $notes, $date, $type]);

        Audit::log('mail_registered', 'mail_registry', $db->lastInsertId());
        flash('success', 'Courrier enregistré.');
        redirect('/accueil');
    }
}
