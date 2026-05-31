<?php
/**
 * MessageController — Messagerie côté cabinet.
 *
 * Permet au chargé de dossier (admin/expert/senior/collaborateur) de :
 *   - Voir sa boîte de réception (messages reçus)
 *   - Voir les messages envoyés
 *   - Lire un fil de discussion avec un client
 *   - Répondre à un message
 *
 * NB : les messages sont liés à un destinataire (receiver_id).
 * Quand un client envoie "au cabinet", on crée N messages (un par admin/expert).
 * Chaque destinataire voit le message dans SA propre inbox.
 */
class MessageController
{
    private function checkAccess(): void
    {
        if (empty(currentUser())) redirect('/login');
    }

    /**
     * Inbox : messages groupés par THREAD (style Gmail).
     *
     * Un thread = ensemble de messages liés par parent_id.
     * On affiche une ligne par thread avec :
     *   - Dernier message (le plus récent)
     *   - Nombre de messages dans le thread
     *   - Badge "non lu" si au moins un message non lu
     */
    public function inbox(): void
    {
        $this->checkAccess();
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $userId = Auth::id();

        $filter = input('filter', 'all');  // all / unread / sent
        $search = trim(input('search', ''));
        $filterClientId = inputInt('client_id');  // filtre par client spécifique

        // 1) Récupérer TOUS les messages concernant l'utilisateur
        $whereBase = ["m.cabinet_id = ?"];
        $params = [$cabinetId];

        if ($filter === 'sent') {
            $whereBase[] = "m.sender_id = ?";
            $params[] = $userId;
        } else {
            $whereBase[] = "(m.sender_id = ? OR m.receiver_id = ?)";
            $params[] = $userId;
            $params[] = $userId;
        }

        if (!empty($search)) {
            $whereBase[] = "(m.subject LIKE ? OR m.body LIKE ?)";
            $s = '%' . $search . '%';
            array_push($params, $s, $s);
        }
        $whereClause = implode(' AND ', $whereBase);

        // 2) Récupérer tous les messages pertinents
        //    ON IDENTIFIE LE CLIENT via l'email de l'utilisateur (sender ou receiver)
        $sql = "
            SELECT m.id, m.sender_id, m.receiver_id, m.parent_id, m.subject, m.body,
                   m.is_read, m.created_at, m.dossier_id,
                   COALESCE(m.parent_id, m.id) AS thread_root,
                   s.first_name AS sender_first, s.last_name AS sender_last,
                   s.email AS sender_email,
                   sr.name AS sender_role,
                   r_user.first_name AS receiver_first, r_user.last_name AS receiver_last,
                   r_user.email AS receiver_email,
                   rr.name AS receiver_role,
                   sc.id AS sender_client_id, sc.name AS sender_client_name,
                   rc.id AS receiver_client_id, rc.name AS receiver_client_name
            FROM messages m
            LEFT JOIN users s ON s.id = m.sender_id
            LEFT JOIN roles sr ON sr.id = s.role_id
            LEFT JOIN users r_user ON r_user.id = m.receiver_id
            LEFT JOIN roles rr ON rr.id = r_user.role_id
            LEFT JOIN clients sc ON sc.email = s.email AND sc.cabinet_id = m.cabinet_id
            LEFT JOIN clients rc ON rc.email = r_user.email AND rc.cabinet_id = m.cabinet_id
            WHERE {$whereClause}
            ORDER BY m.created_at DESC
            LIMIT 500
        ";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $rawMessages = $stmt->fetchAll();

        // 3) Regrouper par thread_root
        $threads = [];
        foreach ($rawMessages as $m) {
            $rootId = $m['thread_root'];
            $isFromMe = ((int)$m['sender_id'] === $userId);

            // Déterminer l'autre partie (pas moi)
            if ($isFromMe) {
                $otherName      = trim(($m['receiver_first'] ?? '') . ' ' . ($m['receiver_last'] ?? ''));
                $otherRole      = $m['receiver_role'] ?? '';
                $otherClientId  = $m['receiver_client_id'] ?? null;
                $otherClientName= $m['receiver_client_name'] ?? '';
            } else {
                $otherName      = trim(($m['sender_first'] ?? '') . ' ' . ($m['sender_last'] ?? ''));
                $otherRole      = $m['sender_role'] ?? '';
                $otherClientId  = $m['sender_client_id'] ?? null;
                $otherClientName= $m['sender_client_name'] ?? '';
            }

            if (!isset($threads[$rootId])) {
                $threads[$rootId] = [
                    'root_id'       => $rootId,
                    'last_msg'      => $m,
                    'latest_at'     => $m['created_at'],
                    'count'         => 0,
                    'unread_count'  => 0,
                    'has_unread'    => false,
                    'other_name'    => $otherName ?: '(inconnu)',
                    'other_role'    => $otherRole,
                    'client_id'     => $otherClientId,
                    'client_name'   => $otherClientName,
                ];
            }
            $threads[$rootId]['count']++;

            if (!$isFromMe && (int)$m['receiver_id'] === $userId && !$m['is_read']) {
                $threads[$rootId]['unread_count']++;
                $threads[$rootId]['has_unread'] = true;
            }

            // Priorité à l'interlocuteur "non-moi" pour identifier le thread
            if (!$isFromMe && !empty($otherName)) {
                $threads[$rootId]['other_name'] = $otherName;
                $threads[$rootId]['other_role'] = $otherRole;
                if ($otherClientId) {
                    $threads[$rootId]['client_id']   = $otherClientId;
                    $threads[$rootId]['client_name'] = $otherClientName;
                }
            }
        }

        // 4) Filtre "unread"
        if ($filter === 'unread') {
            $threads = array_filter($threads, fn($t) => $t['has_unread']);
        }

        // 5) Filtre par client_id spécifique
        if ($filterClientId > 0) {
            $threads = array_filter($threads, fn($t) => (int)$t['client_id'] === $filterClientId);
        }

        $threadsList = array_values($threads);
        usort($threadsList, fn($a, $b) => strcmp($b['latest_at'], $a['latest_at']));

        // Pagination sur la liste de threads AVANT regroupement par client
        $totalThreads = count($threadsList);
        $pagination = new Pagination($totalThreads);
        $threadsList = array_slice($threadsList, $pagination->offset(), $pagination->perPage);

        // 6) Grouper par client pour l'affichage (sur la page courante uniquement)
        $threadsByClient = [];
        foreach ($threadsList as $t) {
            $groupKey = $t['client_id'] ? ('client_' . $t['client_id']) : 'no_client';
            $groupLabel = $t['client_name'] ?: '💼 Interne / Autres';
            if (!isset($threadsByClient[$groupKey])) {
                $threadsByClient[$groupKey] = [
                    'label'      => $groupLabel,
                    'client_id'  => $t['client_id'],
                    'threads'    => [],
                    'unread_sum' => 0,
                ];
            }
            $threadsByClient[$groupKey]['threads'][] = $t;
            $threadsByClient[$groupKey]['unread_sum'] += $t['unread_count'];
        }

        // Trier groupes : non-lus d'abord, puis alphabétique
        uasort($threadsByClient, function($a, $b) {
            if (($a['unread_sum'] > 0) !== ($b['unread_sum'] > 0)) {
                return $b['unread_sum'] - $a['unread_sum'];
            }
            return strcmp($a['label'], $b['label']);
        });

        // Liste des clients ayant des conversations (pour le sélecteur)
        $clientsWithConvos = [];
        foreach ($threadsList as $t) {
            if ($t['client_id'] && !isset($clientsWithConvos[$t['client_id']])) {
                $clientsWithConvos[$t['client_id']] = $t['client_name'];
            }
        }
        asort($clientsWithConvos);

        // Stats
        $s = $db->prepare("SELECT COUNT(*) FROM messages WHERE cabinet_id = ? AND receiver_id = ? AND is_read = 0");
        $s->execute([$cabinetId, $userId]);
        $unreadCount = (int)$s->fetchColumn();

        $s = $db->prepare("SELECT COUNT(*) FROM messages WHERE cabinet_id = ? AND (sender_id = ? OR receiver_id = ?) AND sender_id != ?");
        $s->execute([$cabinetId, $userId, $userId, $userId]);
        $totalInbox = (int)$s->fetchColumn();

        $s = $db->prepare("SELECT COUNT(*) FROM messages WHERE cabinet_id = ? AND sender_id = ?");
        $s->execute([$cabinetId, $userId]);
        $totalSent = (int)$s->fetchColumn();

        $threads = $threadsList;

        $pageTitle = 'Messagerie';
        ob_start();
        include APP_PATH . '/Views/messages/inbox.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * Affiche un message + le fil de discussion + formulaire de réponse.
     */
    public function show(): void
    {
        $this->checkAccess();
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $userId = Auth::id();
        $id = inputInt('id');

        // Vérifier que le message concerne cet utilisateur
        $stmt = $db->prepare("
            SELECT m.*, u.first_name, u.last_name, u.email AS user_email,
                   r.name AS role_name,
                   d.ref AS dossier_ref, d.label AS dossier_label
            FROM messages m
            LEFT JOIN users u ON u.id = m.sender_id
            LEFT JOIN roles r ON r.id = u.role_id
            LEFT JOIN dossiers d ON d.id = m.dossier_id
            WHERE m.id = ? AND m.cabinet_id = ?
              AND (m.receiver_id = ? OR m.sender_id = ?)
        ");
        $stmt->execute([$id, $cabinetId, $userId, $userId]);
        $message = $stmt->fetch();

        if (!$message) {
            flash('error', 'Message introuvable ou accès refusé.');
            redirect('/messages');
        }

        $rootId = $message['parent_id'] ?? $message['id'];

        // Identifier le CLIENT de la conversation (via l'utilisateur client qui y participe)
        $clientInfoStmt = $db->prepare("
            SELECT DISTINCT c.id AS client_id, c.name AS client_name
            FROM messages m
            LEFT JOIN users u ON (u.id = m.sender_id OR u.id = m.receiver_id)
            LEFT JOIN roles r ON r.id = u.role_id
            LEFT JOIN clients c ON c.email = u.email AND c.cabinet_id = m.cabinet_id
            WHERE m.cabinet_id = ?
              AND (m.id = ? OR m.parent_id = ?)
              AND r.name = 'client'
              AND c.id IS NOT NULL
            LIMIT 1
        ");
        $clientInfoStmt->execute([$cabinetId, $rootId, $rootId]);
        $ci = $clientInfoStmt->fetch();
        $message['client_id']   = $ci['client_id'] ?? null;
        $message['client_name'] = $ci['client_name'] ?? null;

        // Marquer TOUS les messages du thread reçus par moi comme lus
        $db->prepare("UPDATE messages SET is_read = 1
                      WHERE cabinet_id = ?
                        AND receiver_id = ?
                        AND is_read = 0
                        AND (id = ? OR parent_id = ?)")
           ->execute([$cabinetId, $userId, $rootId, $rootId]);
        $message['is_read'] = 1;

        // Récupérer le fil complet
        $threadStmt = $db->prepare("
            SELECT m.*, u.first_name, u.last_name, u.email AS user_email, r.name AS role_name
            FROM messages m
            LEFT JOIN users u ON u.id = m.sender_id
            LEFT JOIN roles r ON r.id = u.role_id
            WHERE m.cabinet_id = ?
              AND (m.id = ? OR m.parent_id = ?)
              AND (m.sender_id = ? OR m.receiver_id = ?)
            ORDER BY m.created_at ASC
        ");
        $threadStmt->execute([$cabinetId, $rootId, $rootId, $userId, $userId]);
        $thread = $threadStmt->fetchAll();

        $pageTitle = e($message['subject'] ?: 'Message');
        ob_start();
        include APP_PATH . '/Views/messages/show.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * Envoyer une réponse à un message.
     */
    public function reply(): void
    {
        $this->checkAccess();
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $userId = Auth::id();

        $parentId = inputInt('parent_id');
        $body = trim(input('body', ''));

        if (empty($body)) {
            flash('error', 'Le message ne peut pas être vide.');
            redirect('/messages/show?id=' . $parentId);
        }

        // Récupérer le message parent pour connaître le destinataire
        $stmt = $db->prepare("SELECT * FROM messages WHERE id = ? AND cabinet_id = ? AND (sender_id = ? OR receiver_id = ?)");
        $stmt->execute([$parentId, $cabinetId, $userId, $userId]);
        $parent = $stmt->fetch();

        if (!$parent) {
            flash('error', 'Message parent introuvable.');
            redirect('/messages');
        }

        // Le destinataire de la réponse = l'autre partie du message d'origine
        $receiverId = ((int)$parent['sender_id'] === $userId) ? (int)$parent['receiver_id'] : (int)$parent['sender_id'];

        // Sujet avec "Re:"
        $subject = $parent['subject'] ?: '';
        if (!preg_match('/^Re:\s/i', $subject)) {
            $subject = 'Re: ' . $subject;
        }

        // Insérer la réponse
        $db->prepare("
            INSERT INTO messages (cabinet_id, sender_id, receiver_id, dossier_id, subject, body, parent_id, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
        ")->execute([$cabinetId, $userId, $receiverId, $parent['dossier_id'], $subject, $body, $parentId]);

        Audit::log('message_replied', 'message', (int)$db->lastInsertId(), null, ['parent_id' => $parentId]);
        flash('success', '✅ Réponse envoyée.');
        redirect('/messages/show?id=' . $parentId);
    }

    /**
     * Nouveau message (composer à un client).
     */
    public function compose(): void
    {
        $this->checkAccess();
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();

        // Liste des utilisateurs portail (clients) destinataires possibles
        $stmt = $db->prepare("
            SELECT u.id, u.email, u.first_name, u.last_name, c.name AS client_name
            FROM users u
            JOIN roles r ON u.role_id = r.id
            LEFT JOIN clients c ON c.cabinet_id = u.cabinet_id AND c.email = u.email
            WHERE u.cabinet_id = ?
              AND u.status = 'active'
              AND u.deleted_at IS NULL
              AND r.name = 'client'
            ORDER BY c.name, u.last_name
        ");
        $stmt->execute([$cabinetId]);
        $clients = $stmt->fetchAll();

        // Pré-sélection client si id fourni
        $presetReceiver = inputInt('to');
        $presetDossier = inputInt('dossier_id');

        $pageTitle = 'Nouveau message';
        ob_start();
        include APP_PATH . '/Views/messages/compose.php';
        $content = ob_get_clean();
        include APP_PATH . '/Views/layouts/app.php';
    }

    /**
     * Envoyer un nouveau message.
     */
    public function send(): void
    {
        $this->checkAccess();
        $db = Database::getInstance();
        $cabinetId = currentCabinetId();
        $userId = Auth::id();

        $receiverId = inputInt('receiver_id');
        $subject = trim(input('subject', ''));
        $body = trim(input('body', ''));
        $dossierId = inputInt('dossier_id') ?: null;

        if ($receiverId <= 0) {
            flash('error', 'Veuillez sélectionner un destinataire.');
            redirect('/messages/compose');
        }
        if (empty($body)) {
            flash('error', 'Le message ne peut pas être vide.');
            redirect('/messages/compose');
        }

        // Vérifier que le destinataire est bien un user du même cabinet
        $checkStmt = $db->prepare("SELECT id FROM users WHERE id = ? AND cabinet_id = ? AND deleted_at IS NULL");
        $checkStmt->execute([$receiverId, $cabinetId]);
        if (!$checkStmt->fetch()) {
            flash('error', 'Destinataire invalide.');
            redirect('/messages/compose');
        }

        $db->prepare("
            INSERT INTO messages (cabinet_id, sender_id, receiver_id, dossier_id, subject, body, created_at)
            VALUES (?, ?, ?, ?, ?, ?, NOW())
        ")->execute([$cabinetId, $userId, $receiverId, $dossierId, $subject, $body]);

        Audit::log('message_sent', 'message', (int)$db->lastInsertId(), null, ['to' => $receiverId]);
        flash('success', '✅ Message envoyé.');
        redirect('/messages');
    }
}
