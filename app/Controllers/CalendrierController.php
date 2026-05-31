<?php
/**
 * CabExpert — CalendrierController (v3 enrichi)
 *
 * Vues multiples : mois (existante), semaine, jour, agenda
 * Fusion d'événements : fiscal_events + appointments + tax_obligation_instances
 * Export iCal : /calendrier/ical?token=xxx
 */
class CalendrierController
{
    public function index(): void
    {
        if (!Auth::check()) redirect('/login');

        $cabinetId = currentCabinetId();
        $viewMode = input('view', 'month');
        if (!in_array($viewMode, ['month', 'week', 'day', 'agenda'], true)) {
            $viewMode = 'month';
        }

        $filterType = input('type', '');
        $filterClient = inputInt('client_id') ?: null;
        $filterUser = inputInt('user_id') ?: null;

        if ($viewMode === 'month') {
            $this->renderMonth($cabinetId, $filterType, $filterClient, $filterUser);
            return;
        }
        if ($viewMode === 'week') {
            $this->renderWeek($cabinetId, $filterType, $filterClient, $filterUser);
            return;
        }
        if ($viewMode === 'day') {
            $this->renderDay($cabinetId, $filterType, $filterClient, $filterUser);
            return;
        }
        if ($viewMode === 'agenda') {
            $this->renderAgenda($cabinetId, $filterType, $filterClient, $filterUser);
            return;
        }
    }

    /**
     * Vue MOIS (logique existante préservée).
     */
    private function renderMonth(int $cabinetId, string $filterType, ?int $filterClient, ?int $filterUser): void
    {
        $db = Database::getInstance();

        $year = inputInt('year', (int)date('Y'));
        $month = inputInt('month', (int)date('n'));

        if ($month < 1) { $month = 12; $year--; }
        if ($month > 12) { $month = 1; $year++; }

        $firstDay = mktime(0, 0, 0, $month, 1, $year);
        $daysInMonth = (int)date('t', $firstDay);
        $startWeekday = (int)date('N', $firstDay);

        $monthNames = ['', 'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];
        $monthLabel = $monthNames[$month] . ' ' . $year;

        $prevMonth = $month - 1;
        $prevYear = $year;
        if ($prevMonth < 1) { $prevMonth = 12; $prevYear--; }

        $nextMonth = $month + 1;
        $nextYear = $year;
        if ($nextMonth > 12) { $nextMonth = 1; $nextYear++; }

        $dateStart = sprintf('%04d-%02d-01', $year, $month);
        $dateEnd = sprintf('%04d-%02d-%02d', $year, $month, $daysInMonth);

        $allEvents = $this->loadEvents($cabinetId, $dateStart, $dateEnd, $filterType, $filterClient, $filterUser);

        $totalEvents = count($allEvents);
        $pagination = new Pagination($totalEvents);
        $events = array_slice($allEvents, $pagination->offset(), $pagination->perPage);

        $eventsByDay = [];
        foreach ($allEvents as $ev) {
            $day = (int)date('j', strtotime($ev['date']));
            $eventsByDay[$day][] = $ev;
        }

        // Build calendar grid
        $today = date('Y-m-d');
        $calendarWeeks = [];
        $currentWeek = array_fill(0, 7, null);

        for ($i = 0; $i < $startWeekday - 1; $i++) {
            $currentWeek[$i] = null;
        }

        for ($dayNum = 1; $dayNum <= $daysInMonth; $dayNum++) {
            $pos = ($startWeekday - 1 + $dayNum - 1) % 7;
            if ($pos === 0 && $dayNum > 1) {
                $calendarWeeks[] = $currentWeek;
                $currentWeek = array_fill(0, 7, null);
            }
            $dateStr = sprintf('%04d-%02d-%02d', $year, $month, $dayNum);
            $currentWeek[$pos] = [
                'day' => $dayNum,
                'date' => $dateStr,
                'isToday' => ($dateStr === $today),
                'events' => $eventsByDay[$dayNum] ?? [],
            ];
        }
        $calendarWeeks[] = $currentWeek;

        $eventTypes = $this->eventTypes();

        $stmt = $db->prepare("SELECT id, ref, label FROM dossiers WHERE cabinet_id = ? AND deleted_at IS NULL ORDER BY label");
        $stmt->execute([$cabinetId]);
        $dossiers = $stmt->fetchAll();

        $stmt = $db->prepare("SELECT id, name FROM clients WHERE cabinet_id = ? AND deleted_at IS NULL ORDER BY name");
        $stmt->execute([$cabinetId]);
        $clientsList = $stmt->fetchAll();

        $stmt = $db->prepare("SELECT id, first_name, last_name FROM users WHERE cabinet_id = ? AND status = 'active' AND deleted_at IS NULL ORDER BY first_name");
        $stmt->execute([$cabinetId]);
        $usersList = $stmt->fetchAll();

        $viewMode = 'month';
        $pageTitle = 'Calendrier - ' . $monthLabel;
        ob_start();
        include APP_PATH . '/Views/calendrier/index.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * Vue SEMAINE.
     */
    private function renderWeek(int $cabinetId, string $filterType, ?int $filterClient, ?int $filterUser): void
    {
        $db = Database::getInstance();

        $weekDate = input('date', date('Y-m-d'));
        $ts = strtotime($weekDate);
        if (!$ts) $ts = time();

        // Calcul lundi de la semaine
        $dayOfWeek = (int)date('N', $ts);
        $monday = strtotime("-" . ($dayOfWeek - 1) . " days", $ts);
        $sunday = strtotime("+6 days", $monday);

        $dateStart = date('Y-m-d', $monday);
        $dateEnd = date('Y-m-d', $sunday);

        $prevWeek = date('Y-m-d', strtotime("-7 days", $monday));
        $nextWeek = date('Y-m-d', strtotime("+7 days", $monday));

        $weekLabel = 'Semaine du ' . date('d/m', $monday) . ' au ' . date('d/m/Y', $sunday);

        $allEvents = $this->loadEvents($cabinetId, $dateStart, $dateEnd, $filterType, $filterClient, $filterUser);

        // Organiser par jour
        $weekDays = [];
        for ($i = 0; $i < 7; $i++) {
            $dayTs = strtotime("+$i days", $monday);
            $dateStr = date('Y-m-d', $dayTs);
            $weekDays[] = [
                'date' => $dateStr,
                'day_num' => (int)date('j', $dayTs),
                'day_name' => ['Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi','Dimanche'][$i],
                'is_today' => $dateStr === date('Y-m-d'),
                'events' => array_filter($allEvents, fn($ev) => $ev['date'] === $dateStr),
            ];
        }

        $eventTypes = $this->eventTypes();

        $stmt = $db->prepare("SELECT id, ref, label FROM dossiers WHERE cabinet_id = ? AND deleted_at IS NULL ORDER BY label");
        $stmt->execute([$cabinetId]);
        $dossiers = $stmt->fetchAll();

        $stmt = $db->prepare("SELECT id, name FROM clients WHERE cabinet_id = ? AND deleted_at IS NULL ORDER BY name");
        $stmt->execute([$cabinetId]);
        $clientsList = $stmt->fetchAll();

        $stmt = $db->prepare("SELECT id, first_name, last_name FROM users WHERE cabinet_id = ? AND status = 'active' AND deleted_at IS NULL ORDER BY first_name");
        $stmt->execute([$cabinetId]);
        $usersList = $stmt->fetchAll();

        $viewMode = 'week';
        $pageTitle = 'Calendrier - ' . $weekLabel;
        ob_start();
        include APP_PATH . '/Views/calendrier/week.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * Vue JOUR.
     */
    private function renderDay(int $cabinetId, string $filterType, ?int $filterClient, ?int $filterUser): void
    {
        $db = Database::getInstance();

        $dayDate = input('date', date('Y-m-d'));
        $ts = strtotime($dayDate);
        if (!$ts) $ts = time();
        $dayDate = date('Y-m-d', $ts);

        $prevDay = date('Y-m-d', strtotime("-1 day", $ts));
        $nextDay = date('Y-m-d', strtotime("+1 day", $ts));

        $jourNoms = ['', 'Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi','Dimanche'];
        $dayLabel = $jourNoms[(int)date('N', $ts)] . ' ' . date('d/m/Y', $ts);

        $allEvents = $this->loadEvents($cabinetId, $dayDate, $dayDate, $filterType, $filterClient, $filterUser);

        $eventTypes = $this->eventTypes();

        $stmt = $db->prepare("SELECT id, ref, label FROM dossiers WHERE cabinet_id = ? AND deleted_at IS NULL ORDER BY label");
        $stmt->execute([$cabinetId]);
        $dossiers = $stmt->fetchAll();

        $stmt = $db->prepare("SELECT id, name FROM clients WHERE cabinet_id = ? AND deleted_at IS NULL ORDER BY name");
        $stmt->execute([$cabinetId]);
        $clientsList = $stmt->fetchAll();

        $stmt = $db->prepare("SELECT id, first_name, last_name FROM users WHERE cabinet_id = ? AND status = 'active' AND deleted_at IS NULL ORDER BY first_name");
        $stmt->execute([$cabinetId]);
        $usersList = $stmt->fetchAll();

        $viewMode = 'day';
        $pageTitle = 'Calendrier - ' . $dayLabel;
        ob_start();
        include APP_PATH . '/Views/calendrier/day.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * Vue AGENDA (liste sur 30j à venir).
     */
    private function renderAgenda(int $cabinetId, string $filterType, ?int $filterClient, ?int $filterUser): void
    {
        $db = Database::getInstance();

        $dateStart = date('Y-m-d');
        $dateEnd = date('Y-m-d', strtotime('+30 days'));

        $allEvents = $this->loadEvents($cabinetId, $dateStart, $dateEnd, $filterType, $filterClient, $filterUser);

        // Group by date
        $eventsByDate = [];
        foreach ($allEvents as $ev) {
            $eventsByDate[$ev['date']][] = $ev;
        }

        $eventTypes = $this->eventTypes();

        $stmt = $db->prepare("SELECT id, ref, label FROM dossiers WHERE cabinet_id = ? AND deleted_at IS NULL ORDER BY label");
        $stmt->execute([$cabinetId]);
        $dossiers = $stmt->fetchAll();

        $stmt = $db->prepare("SELECT id, name FROM clients WHERE cabinet_id = ? AND deleted_at IS NULL ORDER BY name");
        $stmt->execute([$cabinetId]);
        $clientsList = $stmt->fetchAll();

        $stmt = $db->prepare("SELECT id, first_name, last_name FROM users WHERE cabinet_id = ? AND status = 'active' AND deleted_at IS NULL ORDER BY first_name");
        $stmt->execute([$cabinetId]);
        $usersList = $stmt->fetchAll();

        $viewMode = 'agenda';
        $pageTitle = 'Calendrier - Agenda';
        ob_start();
        include APP_PATH . '/Views/calendrier/agenda.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * Charge tous les événements unifiés (fiscal_events + appointments + tax_obligation_instances).
     */
    private function loadEvents(int $cabinetId, string $dateStart, string $dateEnd, string $filterType = '', ?int $filterClient = null, ?int $filterUser = null): array
    {
        $db = Database::getInstance();
        $events = [];

        // === 1. Fiscal events ===
        if ($filterType === '' || $filterType === 'fiscal' || in_array($filterType, ['tva','is','ir','cnss','bilan','acompte','declaration','autre'], true)) {
            $sql = "SELECT fe.*, d.label AS dossier_label, c.name AS client_name
                      FROM fiscal_events fe
                      LEFT JOIN dossiers d ON d.id = fe.dossier_id
                      LEFT JOIN clients c ON c.id = fe.client_id
                     WHERE fe.cabinet_id = ?
                       AND (fe.deleted_at IS NULL)
                       AND fe.date >= ? AND fe.date <= ?";
            $params = [$cabinetId, $dateStart, $dateEnd];
            if ($filterType && $filterType !== 'fiscal') {
                $sql .= " AND fe.type = ?";
                $params[] = $filterType;
            }
            if ($filterClient) {
                $sql .= " AND fe.client_id = ?";
                $params[] = $filterClient;
            }
            $sql .= " ORDER BY fe.date, fe.title";
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            foreach ($stmt->fetchAll() as $row) {
                $events[] = [
                    'source' => 'fiscal_event',
                    'id' => (int)$row['id'],
                    'title' => $row['title'],
                    'date' => $row['date'],
                    'time_start' => null,
                    'time_end' => null,
                    'type' => $row['type'],
                    'color' => $row['color'] ?: $this->typeColor($row['type']),
                    'client_name' => $row['client_name'],
                    'dossier_label' => $row['dossier_label'],
                    'notes' => $row['notes'],
                    'status' => $row['status'],
                ];
            }
        }

        // === 2. Appointments ===
        if ($filterType === '' || $filterType === 'rdv' || $filterType === 'appointment') {
            $sql = "SELECT a.*, c.name AS client_name,
                           u.first_name, u.last_name
                      FROM appointments a
                      LEFT JOIN clients c ON c.id = a.client_id
                      LEFT JOIN users u ON u.id = a.user_id
                     WHERE a.cabinet_id = ?
                       AND a.deleted_at IS NULL
                       AND a.date >= ? AND a.date <= ?";
            $params = [$cabinetId, $dateStart, $dateEnd];
            if ($filterClient) {
                $sql .= " AND a.client_id = ?";
                $params[] = $filterClient;
            }
            if ($filterUser) {
                $sql .= " AND a.user_id = ?";
                $params[] = $filterUser;
            }
            $sql .= " ORDER BY a.date, a.time_start";
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            foreach ($stmt->fetchAll() as $row) {
                $events[] = [
                    'source' => 'appointment',
                    'id' => (int)$row['id'],
                    'title' => $row['title'],
                    'date' => $row['date'],
                    'time_start' => $row['time_start'],
                    'time_end' => $row['time_end'],
                    'type' => 'rdv',
                    'color' => '#10b981',
                    'client_name' => $row['client_name'],
                    'location' => $row['location'],
                    'user_name' => trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? '')),
                    'notes' => $row['notes'],
                    'status' => $row['status'],
                ];
            }
        }

        // === 3. Tax obligation instances ===
        if ($filterType === '' || $filterType === 'fiscal' || $filterType === 'obligation') {
            try {
                $sql = "SELECT toi.id, toi.due_date AS date, toi.status,
                               toc.name AS title, toc.code AS type,
                               c.name AS client_name
                          FROM tax_obligation_instances toi
                          LEFT JOIN tax_obligations_catalog toc ON toc.id = toi.obligation_id
                          LEFT JOIN clients c ON c.id = toi.client_id
                         WHERE toi.cabinet_id = ?
                           AND toi.due_date >= ? AND toi.due_date <= ?
                           AND toi.status NOT IN ('done', 'cancelled')";
                $params = [$cabinetId, $dateStart, $dateEnd];
                if ($filterClient) {
                    $sql .= " AND toi.client_id = ?";
                    $params[] = $filterClient;
                }
                $sql .= " ORDER BY toi.due_date";
                $stmt = $db->prepare($sql);
                $stmt->execute($params);
                foreach ($stmt->fetchAll() as $row) {
                    $events[] = [
                        'source' => 'tax_obligation',
                        'id' => (int)$row['id'],
                        'title' => '⚖️ ' . $row['title'],
                        'date' => $row['date'],
                        'time_start' => null,
                        'time_end' => null,
                        'type' => 'obligation',
                        'color' => '#ef4444',
                        'client_name' => $row['client_name'],
                        'status' => $row['status'],
                    ];
                }
            } catch (Exception $e) {
                // Table absente : on ignore
            }
        }

        // Sort all events by date
        usort($events, function($a, $b) {
            $cmp = strcmp($a['date'], $b['date']);
            if ($cmp !== 0) return $cmp;
            return strcmp($a['time_start'] ?? '00:00', $b['time_start'] ?? '00:00');
        });

        return $events;
    }

    private function typeColor(string $type): string
    {
        return match($type) {
            'tva'         => '#ef4444',
            'cnss'        => '#3b82f6',
            'is'          => '#f59e0b',
            'ir'          => '#10b981',
            'bilan'       => '#8b5cf6',
            'acompte'     => '#c9a84c',
            'declaration' => '#06b6d4',
            'rdv'         => '#10b981',
            'obligation'  => '#ef4444',
            default       => '#6b7280',
        };
    }

    private function eventTypes(): array
    {
        return [
            'tva' => 'TVA',
            'is' => 'IS',
            'ir' => 'IR',
            'cnss' => 'CNSS',
            'bilan' => 'Bilan',
            'acompte' => 'Acompte',
            'declaration' => 'Déclaration',
            'autre' => 'Autre',
        ];
    }

    /**
     * Création event (existant).
     */
    public function store(): void
    {
        if (!Auth::check()) redirect('/login');
        if (!userCan('calendrier', 'create')) {
            flash('error', 'Permission refusée.');
            redirect('/calendrier');
        }

        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        $title = trim(input('title', ''));
        $date = trim(input('date', ''));
        $type = trim(input('type', 'autre'));
        $dossierId = inputInt('dossier_id') ?: null;
        $clientId = inputInt('client_id') ?: null;
        $notes = trim(input('notes', ''));
        $recurrenceRule = trim(input('recurrence_rule', ''));

        if (empty($title) || empty($date)) {
            flash('error', 'Titre et date obligatoires.');
            redirect('/calendrier');
        }

        $db->prepare("INSERT INTO fiscal_events (cabinet_id, title, date, type, dossier_id, client_id, notes, recurrence_rule, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'a_venir')")
            ->execute([$cabinetId, $title, $date, $type, $dossierId, $clientId, $notes, $recurrenceRule ?: null]);

        Audit::log('fiscal_event_created', 'fiscal_event', (int)$db->lastInsertId());
        flash('success', 'Événement ajouté au calendrier.');

        $rYear = (int)date('Y', strtotime($date));
        $rMonth = (int)date('n', strtotime($date));
        redirect('/calendrier?year=' . $rYear . '&month=' . $rMonth);
    }

    public function update(): void
    {
        if (!Auth::check()) redirect('/login');
        if (!userCan('calendrier', 'edit')) {
            flash('error', 'Permission refusée.');
            redirect('/calendrier');
        }

        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $id = inputInt('id');

        if (!Tenant::owns('fiscal_events', $id)) {
            flash('error', 'Accès refusé.');
            redirect('/calendrier');
        }

        $title = trim(input('title', ''));
        $date = trim(input('date', ''));
        $type = trim(input('type', 'autre'));
        $dossierId = inputInt('dossier_id') ?: null;
        $clientId = inputInt('client_id') ?: null;
        $notes = trim(input('notes', ''));
        $recurrenceRule = trim(input('recurrence_rule', ''));
        $status = trim(input('status', 'a_venir'));

        $db->prepare("UPDATE fiscal_events SET title = ?, date = ?, type = ?, dossier_id = ?, client_id = ?, notes = ?, recurrence_rule = ?, status = ? WHERE id = ? AND cabinet_id = ?")
            ->execute([$title, $date, $type, $dossierId, $clientId, $notes, $recurrenceRule ?: null, $status, $id, $cabinetId]);

        Audit::log('fiscal_event_updated', 'fiscal_event', $id);
        flash('success', 'Événement mis à jour.');

        $rYear = (int)date('Y', strtotime($date));
        $rMonth = (int)date('n', strtotime($date));
        redirect('/calendrier?year=' . $rYear . '&month=' . $rMonth);
    }

    public function delete(): void
    {
        if (!Auth::check()) redirect('/login');
        if (!userCan('calendrier', 'delete')) {
            flash('error', 'Permission refusée.');
            redirect('/calendrier');
        }

        $db = Database::getInstance();
        $id = inputInt('id');
        $cabinetId = currentCabinetId();

        if (!Tenant::owns('fiscal_events', $id)) {
            flash('error', 'Accès refusé.');
            redirect('/calendrier');
        }

        $db->prepare("UPDATE fiscal_events SET deleted_at = NOW() WHERE id = ? AND cabinet_id = ?")->execute([$id, $cabinetId]);
        Audit::log('fiscal_event_deleted', 'fiscal_event', $id);
        flash('success', 'Événement supprimé.');
        redirect('/calendrier');
    }

    /**
     * Export iCal (.ics) pour Google Cal / Outlook / iCal Mac.
     * GET /calendrier/ical
     *
     * Pour synchronisation : utiliser l'URL avec token=XXX
     * (token = sha256(user_id + cabinet_id + 'cabexpert-ical'))
     */
    public function ical(): void
    {
        $cabinetId = null;
        $userId = null;

        // Auth par token (pour Google Cal qui ne supporte pas les sessions)
        $token = input('token', '');
        if ($token) {
            // Parse token : id|cabinet|hash
            $parts = explode('|', base64_decode($token));
            if (count($parts) === 3) {
                $tId = (int)$parts[0];
                $tCab = (int)$parts[1];
                $tHash = $parts[2];
                $expected = hash('sha256', $tId . '|' . $tCab . '|cabexpert-ical-secret');
                if (hash_equals($expected, $tHash)) {
                    $userId = $tId;
                    $cabinetId = $tCab;
                }
            }
        }

        // Sinon session
        if (!$cabinetId) {
            if (!Auth::check()) {
                http_response_code(401);
                die("Token invalide ou session expirée.");
            }
            $cabinetId = currentCabinetId();
            $userId = Auth::id();
        }

        if (!$cabinetId) {
            http_response_code(403);
            die("Cabinet introuvable.");
        }

        // Charger événements sur ±6 mois
        $dateStart = date('Y-m-d', strtotime('-3 months'));
        $dateEnd = date('Y-m-d', strtotime('+9 months'));

        $events = $this->loadEvents($cabinetId, $dateStart, $dateEnd, '', null, null);

        // Build .ics
        header('Content-Type: text/calendar; charset=utf-8');
        header('Content-Disposition: attachment; filename="cabexpert-calendar.ics"');

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//CabExpert//Calendar//FR',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'X-WR-CALNAME:CabExpert Calendar',
            'X-WR-TIMEZONE:Africa/Casablanca',
        ];

        foreach ($events as $ev) {
            $uid = $ev['source'] . '-' . $ev['id'] . '@cabexpert';
            $dt = str_replace('-', '', $ev['date']);

            if (!empty($ev['time_start'])) {
                $timeStart = str_replace(':', '', $ev['time_start']);
                $timeEnd = str_replace(':', '', $ev['time_end'] ?? $ev['time_start']);
                $dtstart = "DTSTART:{$dt}T{$timeStart}00";
                $dtend = "DTEND:{$dt}T{$timeEnd}00";
            } else {
                $dtstart = "DTSTART;VALUE=DATE:{$dt}";
                $dtend = "DTEND;VALUE=DATE:" . str_replace('-', '', date('Y-m-d', strtotime($ev['date'] . ' +1 day')));
            }

            $summary = $this->icalEscape($ev['title']);
            $description = '';
            if (!empty($ev['client_name'])) $description .= 'Client : ' . $ev['client_name'] . '\\n';
            if (!empty($ev['notes'])) $description .= $ev['notes'];

            $lines[] = 'BEGIN:VEVENT';
            $lines[] = 'UID:' . $uid;
            $lines[] = $dtstart;
            $lines[] = $dtend;
            $lines[] = 'SUMMARY:' . $summary;
            if ($description) $lines[] = 'DESCRIPTION:' . $this->icalEscape($description);
            if (!empty($ev['location'])) $lines[] = 'LOCATION:' . $this->icalEscape($ev['location']);
            $lines[] = 'STATUS:CONFIRMED';
            $lines[] = 'END:VEVENT';
        }

        $lines[] = 'END:VCALENDAR';

        echo implode("\r\n", $lines) . "\r\n";
        exit;
    }

    /**
     * Génère l'URL iCal avec token pour l'utilisateur courant.
     * GET /calendrier/ical-url (retourne JSON)
     */
    public function icalUrl(): void
    {
        if (!Auth::check()) {
            jsonResponse(['success' => false], 401);
        }
        $userId = Auth::id();
        $cabinetId = currentCabinetId();
        $hash = hash('sha256', $userId . '|' . $cabinetId . '|cabexpert-ical-secret');
        $token = base64_encode("{$userId}|{$cabinetId}|{$hash}");

        $url = (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . '/calendrier/ical?token=' . urlencode($token);
        jsonResponse(['success' => true, 'url' => $url]);
    }

    private function icalEscape(string $s): string
    {
        $s = str_replace(["\\", ",", ";", "\r\n", "\n"], ["\\\\", "\\,", "\\;", "\\n", "\\n"], $s);
        return $s;
    }
}
