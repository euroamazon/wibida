<?php
/**
 * CabExpert — CrmService
 *
 * Logique métier du module CRM :
 *   - Récupération des prospects organisés par statut (pour kanban)
 *   - Statistiques commerciales (conversion, durée cycle, CA potentiel)
 *   - Timeline d'interactions d'un prospect
 *   - Conversion prospect → client (avec création optionnelle dossier/mission)
 *
 * Toutes les requêtes filtrent par cabinet_id (multi-tenant safe).
 */
class CrmService
{
    public const STATUSES = [
        'nouveau'     => ['label' => 'Prospect',     'color' => '#6b7280', 'order' => 1],
        'contacte'    => ['label' => 'Contacté',     'color' => '#3b82f6', 'order' => 2],
        'qualifie'    => ['label' => 'Qualifié',     'color' => '#8b5cf6', 'order' => 3],
        'proposition' => ['label' => 'Négociation',  'color' => '#c9a84c', 'order' => 4],
        'gagne'       => ['label' => 'Gagné',        'color' => '#10b981', 'order' => 5],
        'perdu'       => ['label' => 'Perdu',        'color' => '#ef4444', 'order' => 6],
    ];

    /**
     * Prospects organisés par statut (pour kanban).
     */
    public static function prospectsByStatus(int $cabinetId, array $filters = []): array
    {
        $db = Database::getInstance();
        $params = [$cabinetId];
        $where = "p.cabinet_id = ? AND p.deleted_at IS NULL";

        if (!empty($filters['assigned_to'])) {
            $where .= " AND p.assigned_to = ?";
            $params[] = (int)$filters['assigned_to'];
        }
        if (!empty($filters['search'])) {
            $where .= " AND (p.company LIKE ? OR p.name LIKE ? OR p.email LIKE ?)";
            $params[] = '%' . $filters['search'] . '%';
            $params[] = '%' . $filters['search'] . '%';
            $params[] = '%' . $filters['search'] . '%';
        }

        $stmt = $db->prepare("
            SELECT p.*, u.first_name AS assigned_first, u.last_name AS assigned_last
              FROM prospects p
              LEFT JOIN users u ON u.id = p.assigned_to
             WHERE $where
          ORDER BY p.updated_at DESC
        ");
        $stmt->execute($params);
        $prospects = $stmt->fetchAll();

        // Grouper par statut
        $columns = [];
        foreach (self::STATUSES as $status => $meta) {
            $columns[$status] = [
                'meta' => $meta,
                'status' => $status,
                'items' => [],
                'total_value' => 0,
            ];
        }

        foreach ($prospects as $p) {
            $status = $p['status'] ?? 'nouveau';
            if (!isset($columns[$status])) {
                $columns['nouveau']['items'][] = $p;
                $columns['nouveau']['total_value'] += (float)$p['estimated_value'];
            } else {
                $columns[$status]['items'][] = $p;
                $columns[$status]['total_value'] += (float)$p['estimated_value'];
            }
        }

        return $columns;
    }

    /**
     * Statistiques commerciales globales.
     */
    public static function stats(int $cabinetId): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN status IN ('nouveau','contacte') THEN 1 ELSE 0 END) AS nouveaux,
                SUM(CASE WHEN status = 'qualifie' THEN 1 ELSE 0 END) AS qualifies,
                SUM(CASE WHEN status = 'proposition' THEN 1 ELSE 0 END) AS en_negociation,
                SUM(CASE WHEN status = 'gagne' THEN 1 ELSE 0 END) AS gagnes,
                SUM(CASE WHEN status = 'perdu' THEN 1 ELSE 0 END) AS perdus,
                COALESCE(SUM(CASE WHEN status NOT IN ('gagne','perdu') THEN estimated_value ELSE 0 END), 0) AS ca_potentiel,
                COALESCE(SUM(CASE WHEN status = 'gagne' THEN estimated_value ELSE 0 END), 0) AS ca_gagne
              FROM prospects
             WHERE cabinet_id = ? AND deleted_at IS NULL
        ");
        $stmt->execute([$cabinetId]);
        $row = $stmt->fetch() ?: [];

        // Calcul taux conversion : gagne / (gagne + perdu) sur prospects clôturés
        $clos = (int)($row['gagnes'] ?? 0) + (int)($row['perdus'] ?? 0);
        $tauxConv = $clos > 0 ? round((int)($row['gagnes'] ?? 0) / $clos * 100, 1) : 0;

        // Durée moyenne cycle (création → gagné)
        $stmt = $db->prepare("
            SELECT AVG(DATEDIFF(updated_at, created_at)) AS avg_days
              FROM prospects
             WHERE cabinet_id = ? AND deleted_at IS NULL AND status = 'gagne'
        ");
        $stmt->execute([$cabinetId]);
        $avgCycle = (float)$stmt->fetchColumn();

        // Prospects sans contact depuis 30j
        $stmt = $db->prepare("
            SELECT COUNT(*) FROM prospects
             WHERE cabinet_id = ? AND deleted_at IS NULL
               AND status NOT IN ('gagne', 'perdu')
               AND (updated_at < DATE_SUB(NOW(), INTERVAL 30 DAY) OR updated_at IS NULL)
        ");
        $stmt->execute([$cabinetId]);
        $silencieux = (int)$stmt->fetchColumn();

        // Garde aussi les anciens noms pour compat
        return [
            'total'           => (int)($row['total'] ?? 0),
            'prospects'       => (int)($row['nouveaux'] ?? 0),
            'nouveaux'        => (int)($row['nouveaux'] ?? 0),
            'qualifies'       => (int)($row['qualifies'] ?? 0),
            'en_negociation'  => (int)($row['en_negociation'] ?? 0),
            'devis_envoyes'   => (int)($row['en_negociation'] ?? 0), // alias pour vue existante
            'gagnes'          => (int)($row['gagnes'] ?? 0),
            'perdus'          => (int)($row['perdus'] ?? 0),
            'ca_potentiel'    => (float)($row['ca_potentiel'] ?? 0),
            'ca_gagne'        => (float)($row['ca_gagne'] ?? 0),
            'taux_conversion' => $tauxConv,
            'avg_cycle_days'  => $avgCycle ? round($avgCycle) : 0,
            'silencieux'      => $silencieux,
        ];
    }

    /**
     * Timeline complète d'un prospect (interactions + appels + RDV).
     */
    public static function timeline(int $prospectId, int $cabinetId): array
    {
        $db = Database::getInstance();
        $items = [];

        // Interactions saisies dans prospect_interactions
        try {
            $stmt = $db->prepare("
                SELECT pi.*, u.first_name, u.last_name
                  FROM prospect_interactions pi
                  LEFT JOIN users u ON u.id = pi.user_id
                 WHERE pi.prospect_id = ? AND pi.cabinet_id = ?
              ORDER BY COALESCE(pi.interaction_date, pi.created_at) DESC
            ");
            $stmt->execute([$prospectId, $cabinetId]);
            foreach ($stmt->fetchAll() as $r) {
                $items[] = [
                    'kind' => 'interaction',
                    'type' => $r['type'] ?? 'note',
                    'date' => $r['interaction_date'] ?: $r['created_at'],
                    'title' => $r['subject'] ?? self::typeLabel($r['type']),
                    'content' => $r['content'] ?? '',
                    'author' => trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? '')),
                    'icon' => self::typeIcon($r['type']),
                    'color' => self::typeColor($r['type']),
                    'id' => (int)$r['id'],
                ];
            }
        } catch (Exception $e) {
            // Table peut-être pas encore créée
        }

        return $items;
    }

    /**
     * Crée une interaction (note, appel, email, etc.) liée à un prospect.
     */
    public static function addInteraction(array $data): int
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            INSERT INTO prospect_interactions
                (cabinet_id, prospect_id, user_id, type, direction, subject, content, interaction_date, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([
            (int)$data['cabinet_id'],
            (int)$data['prospect_id'],
            isset($data['user_id']) ? (int)$data['user_id'] : null,
            $data['type'] ?? 'note',
            $data['direction'] ?? 'none',
            $data['subject'] ?? null,
            $data['content'] ?? null,
            $data['interaction_date'] ?? date('Y-m-d H:i:s'),
        ]);

        // Touch le prospect (updated_at)
        $stmt = $db->prepare("UPDATE prospects SET updated_at = NOW() WHERE id = ? AND cabinet_id = ?");
        $stmt->execute([(int)$data['prospect_id'], (int)$data['cabinet_id']]);

        return (int)$db->lastInsertId();
    }

    /**
     * Change le statut d'un prospect (avec log automatique dans timeline).
     */
    public static function changeStatus(int $prospectId, int $cabinetId, string $newStatus, ?int $userId = null): bool
    {
        if (!isset(self::STATUSES[$newStatus])) return false;

        $db = Database::getInstance();

        // Récup ancien statut pour log
        $stmt = $db->prepare("SELECT status FROM prospects WHERE id = ? AND cabinet_id = ?");
        $stmt->execute([$prospectId, $cabinetId]);
        $oldStatus = $stmt->fetchColumn();
        if ($oldStatus === false) return false;
        if ($oldStatus === $newStatus) return true; // no-op

        $stmt = $db->prepare("UPDATE prospects SET status = ?, updated_at = NOW() WHERE id = ? AND cabinet_id = ?");
        $stmt->execute([$newStatus, $prospectId, $cabinetId]);

        // Log dans la timeline
        $oldLabel = self::STATUSES[$oldStatus]['label'] ?? $oldStatus;
        $newLabel = self::STATUSES[$newStatus]['label'] ?? $newStatus;
        self::addInteraction([
            'cabinet_id' => $cabinetId,
            'prospect_id' => $prospectId,
            'user_id' => $userId,
            'type' => 'status_change',
            'subject' => "Statut : {$oldLabel} → {$newLabel}",
            'content' => "Le prospect est passé de \"{$oldLabel}\" à \"{$newLabel}\".",
        ]);

        return true;
    }

    /**
     * Convertir un prospect en client.
     *
     * @return array{success:bool, client_id?:int, error?:string}
     */
    public static function convertToClient(int $prospectId, int $cabinetId, array $options = []): array
    {
        $db = Database::getInstance();

        $stmt = $db->prepare("SELECT * FROM prospects WHERE id = ? AND cabinet_id = ? AND deleted_at IS NULL");
        $stmt->execute([$prospectId, $cabinetId]);
        $prospect = $stmt->fetch();
        if (!$prospect) {
            return ['success' => false, 'error' => 'Prospect introuvable'];
        }

        try {
            $db->beginTransaction();

            // 1. Créer le client
            $clientName = $prospect['company'] ?: $prospect['name'];
            $clientRef = 'CLI-' . str_pad((string)($prospectId + 1000), 5, '0', STR_PAD_LEFT);

            $stmt = $db->prepare("
                INSERT INTO clients
                    (cabinet_id, ref, name, type, email, phone, contact_name, notes, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([
                $cabinetId,
                $clientRef,
                $clientName,
                $prospect['company'] ? 'societe' : 'particulier',
                $prospect['email'],
                $prospect['phone'],
                $prospect['name'],
                "Converti depuis le prospect #{$prospectId}\n" . ($prospect['notes'] ?? ''),
            ]);
            $clientId = (int)$db->lastInsertId();

            // 2. Marquer le prospect comme gagné
            $stmt = $db->prepare("
                UPDATE prospects
                   SET status = 'gagne', updated_at = NOW()
                 WHERE id = ? AND cabinet_id = ?
            ");
            $stmt->execute([$prospectId, $cabinetId]);

            // 3. Log dans la timeline
            self::addInteraction([
                'cabinet_id' => $cabinetId,
                'prospect_id' => $prospectId,
                'user_id' => $options['user_id'] ?? null,
                'type' => 'status_change',
                'subject' => '🎉 Converti en client',
                'content' => "Ce prospect a été converti en client #{$clientId} ({$clientName}).",
            ]);

            $db->commit();
            return ['success' => true, 'client_id' => $clientId];
        } catch (Exception $e) {
            $db->rollBack();
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Helpers visuels.
     */
    public static function typeLabel(string $type): string
    {
        return match($type) {
            'note' => 'Note',
            'call' => 'Appel',
            'email' => 'Email',
            'meeting' => 'Rendez-vous',
            'status_change' => 'Changement de statut',
            'custom' => 'Action',
            default => 'Interaction',
        };
    }

    public static function typeIcon(string $type): string
    {
        return match($type) {
            'note' => '📝',
            'call' => '📞',
            'email' => '✉️',
            'meeting' => '🤝',
            'status_change' => '🔄',
            default => '⚡',
        };
    }

    public static function typeColor(string $type): string
    {
        return match($type) {
            'note' => '#6b7280',
            'call' => '#3b82f6',
            'email' => '#8b5cf6',
            'meeting' => '#10b981',
            'status_change' => '#c9a84c',
            default => '#1c4a8a',
        };
    }
}
