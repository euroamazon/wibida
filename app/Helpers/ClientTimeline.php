<?php
/**
 * CabExpert — Timeline unifiée d'un client.
 *
 * Agrège les événements de 6 sources :
 *   - Factures (création, envoi, paiement, annulation)
 *   - Paiements
 *   - Documents (uploadés sur le client ou ses dossiers)
 *   - Emails (envoyés au client)
 *   - Dossiers (créés)
 *   - Production (sessions validées/clôturées)
 *
 * Usage :
 *   $events = ClientTimeline::getEvents($clientId, '-3 months');
 *   $events = ClientTimeline::getEvents($clientId, '-12 months', 100);
 *
 * Format unifié de chaque événement :
 *   [
 *     'type'        => 'invoice|payment|document|email|dossier|production',
 *     'subtype'     => 'created|sent|paid|cancelled|...',
 *     'date'        => '2026-04-30 14:23:00',
 *     'icon'        => '💰',
 *     'color'       => '#1e88e5',
 *     'title'       => 'Facture FAC-2026-00025 envoyée',
 *     'description' => '1 200 MAD HT · DIGITAL MAROC',
 *     'amount'      => 1200,
 *     'link'        => '/facturation/show?id=44',
 *     'actor'       => 'Said Belghali',  // qui a fait l'action (peut être null)
 *     'entity_id'   => 44,
 *   ]
 */
class ClientTimeline
{
    /**
     * Récupère les événements timeline d'un client.
     *
     * @param int    $clientId   ID du client
     * @param string $since      Date "depuis" (format strtotime, ex: '-3 months')
     * @param int    $limit      Nombre max d'événements (default 200)
     * @return array             Liste triée DESC par date
     */
    public static function getEvents(int $clientId, string $since = '-3 months', int $limit = 200): array
    {
        $cabinetId = currentCabinetId();
        if (!$cabinetId || $clientId <= 0) return [];

        $sinceDate = date('Y-m-d H:i:s', strtotime($since) ?: strtotime('-3 months'));

        $events = [];
        $events = array_merge($events, self::loadInvoices($cabinetId, $clientId, $sinceDate));
        $events = array_merge($events, self::loadPayments($cabinetId, $clientId, $sinceDate));
        $events = array_merge($events, self::loadDocuments($cabinetId, $clientId, $sinceDate));
        $events = array_merge($events, self::loadEmails($cabinetId, $clientId, $sinceDate));
        $events = array_merge($events, self::loadDossiers($cabinetId, $clientId, $sinceDate));
        $events = array_merge($events, self::loadProduction($cabinetId, $clientId, $sinceDate));

        // Tri DESC par date
        usort($events, function ($a, $b) {
            return strcmp($b['date'], $a['date']);
        });

        // Limite
        if (count($events) > $limit) {
            $events = array_slice($events, 0, $limit);
        }

        return $events;
    }

    /**
     * Compte le nombre total d'événements (utile pour pagination "Charger plus").
     */
    public static function countAll(int $clientId, string $since = '-3 months'): int
    {
        return count(self::getEvents($clientId, $since, 99999));
    }

    /**
     * Récupère les événements ANTÉRIEURS à une date donnée (pour le "Charger plus").
     *
     * @param int    $clientId
     * @param string $beforeDate  Date max (ex: '2026-04-15 12:00:00') — exclus
     * @param int    $limit       Nombre max à retourner (default 50)
     * @return array
     */
    public static function getEventsBefore(int $clientId, string $beforeDate, int $limit = 50): array
    {
        $cabinetId = currentCabinetId();
        if (!$cabinetId || $clientId <= 0 || empty($beforeDate)) return [];

        // Récupère TOUT depuis 10 ans avant beforeDate (large fenêtre)
        $tenYearsAgo = date('Y-m-d H:i:s', strtotime($beforeDate . ' -10 years'));

        $events = [];
        $events = array_merge($events, self::loadInvoices($cabinetId, $clientId, $tenYearsAgo));
        $events = array_merge($events, self::loadPayments($cabinetId, $clientId, $tenYearsAgo));
        $events = array_merge($events, self::loadDocuments($cabinetId, $clientId, $tenYearsAgo));
        $events = array_merge($events, self::loadEmails($cabinetId, $clientId, $tenYearsAgo));
        $events = array_merge($events, self::loadDossiers($cabinetId, $clientId, $tenYearsAgo));
        $events = array_merge($events, self::loadProduction($cabinetId, $clientId, $tenYearsAgo));

        // Garde uniquement ceux STRICTEMENT antérieurs à $beforeDate
        $events = array_filter($events, function ($e) use ($beforeDate) {
            return !empty($e['date']) && strcmp($e['date'], $beforeDate) < 0;
        });

        // Tri DESC par date
        usort($events, function ($a, $b) {
            return strcmp($b['date'], $a['date']);
        });

        // Limite
        return array_slice($events, 0, $limit);
    }

    /**
     * Statistiques par type pour résumé en haut de timeline.
     * @return array  ['invoices' => 12, 'payments' => 8, ...]
     */
    public static function stats(int $clientId, string $since = '-3 months'): array
    {
        $events = self::getEvents($clientId, $since, 99999);
        $stats = ['invoices' => 0, 'payments' => 0, 'documents' => 0, 'emails' => 0, 'dossiers' => 0, 'production' => 0];
        foreach ($events as $e) {
            $t = $e['type'] ?? 'other';
            if (isset($stats[$t.'s'])) $stats[$t.'s']++;
            elseif (isset($stats[$t])) $stats[$t]++;
        }
        return $stats;
    }

    // ============================================================
    // LOADERS PRIVÉS PAR SOURCE
    // ============================================================

    /**
     * Factures du client : création + envoi + annulation
     */
    private static function loadInvoices(int $cabinetId, int $clientId, string $since): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT i.id, i.ref, i.type, i.status, i.total_ttc, i.currency,
                   i.created_at, i.sent_at, i.locked_at, i.date_emission,
                   d.label AS dossier_label, d.ref AS dossier_ref
            FROM invoices i
            LEFT JOIN dossiers d ON d.id = i.dossier_id
            WHERE i.cabinet_id = ? AND i.client_id = ? AND i.deleted_at IS NULL
              AND (i.created_at >= ? OR i.sent_at >= ? OR i.locked_at >= ?)
            ORDER BY i.id DESC
            LIMIT 500
        ");
        $stmt->execute([$cabinetId, $clientId, $since, $since, $since]);
        $rows = $stmt->fetchAll();

        $events = [];
        foreach ($rows as $r) {
            $isAvoir = $r['type'] === 'avoir';
            $icon = $isAvoir ? '↩️' : '💰';
            $color = $isAvoir ? '#a855f7' : '#1e88e5';
            $amount = (float)$r['total_ttc'];
            $currency = $r['currency'] ?: 'MAD';
            $dossierTxt = $r['dossier_ref'] ? ' · ' . $r['dossier_ref'] : '';

            // Événement "Création"
            if (!empty($r['created_at']) && $r['created_at'] >= $since) {
                $events[] = [
                    'type'        => 'invoice',
                    'subtype'     => 'created',
                    'date'        => $r['created_at'],
                    'icon'        => $icon,
                    'color'       => $color,
                    'title'       => ($isAvoir ? 'Avoir' : 'Facture') . ' ' . $r['ref'] . ' créé' . ($isAvoir ? '' : 'e'),
                    'description' => self::fmtMoney($amount, $currency) . $dossierTxt,
                    'amount'      => $amount,
                    'link'        => '/facturation/show?id=' . (int)$r['id'],
                    'actor'       => null,
                    'entity_id'   => (int)$r['id'],
                ];
            }
            // Événement "Envoi" (si distinct)
            if (!empty($r['sent_at']) && $r['sent_at'] >= $since && $r['sent_at'] !== $r['created_at']) {
                $events[] = [
                    'type'        => 'invoice',
                    'subtype'     => 'sent',
                    'date'        => $r['sent_at'],
                    'icon'        => '📤',
                    'color'       => '#16a34a',
                    'title'       => ($isAvoir ? 'Avoir' : 'Facture') . ' ' . $r['ref'] . ' envoyée par email',
                    'description' => self::fmtMoney($amount, $currency) . $dossierTxt,
                    'amount'      => $amount,
                    'link'        => '/facturation/show?id=' . (int)$r['id'],
                    'actor'       => null,
                    'entity_id'   => (int)$r['id'],
                ];
            }
            // Événement "Annulation"
            if ($r['status'] === 'annulee' && !empty($r['locked_at']) && $r['locked_at'] >= $since) {
                $events[] = [
                    'type'        => 'invoice',
                    'subtype'     => 'cancelled',
                    'date'        => $r['locked_at'],
                    'icon'        => '❌',
                    'color'       => '#dc2626',
                    'title'       => ($isAvoir ? 'Avoir' : 'Facture') . ' ' . $r['ref'] . ' annulée',
                    'description' => self::fmtMoney($amount, $currency) . $dossierTxt,
                    'amount'      => $amount,
                    'link'        => '/facturation/show?id=' . (int)$r['id'],
                    'actor'       => null,
                    'entity_id'   => (int)$r['id'],
                ];
            }
        }
        return $events;
    }

    /**
     * Paiements reçus du client.
     */
    private static function loadPayments(int $cabinetId, int $clientId, string $since): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT p.id, p.amount, p.date, p.method, p.reference, p.created_at,
                   i.ref AS invoice_ref, i.id AS invoice_id, i.currency
            FROM payments p
            JOIN invoices i ON i.id = p.invoice_id
            WHERE p.cabinet_id = ? AND i.client_id = ?
              AND (p.created_at >= ? OR p.date >= ?)
            ORDER BY p.id DESC
            LIMIT 200
        ");
        $stmt->execute([$cabinetId, $clientId, $since, substr($since, 0, 10)]);
        $rows = $stmt->fetchAll();

        $methodLabels = [
            'virement' => '🏦 Virement',
            'cheque'   => '📑 Chèque',
            'especes'  => '💵 Espèces',
            'carte'    => '💳 Carte',
            'autre'    => '· Autre',
        ];

        $events = [];
        foreach ($rows as $r) {
            $amount = (float)$r['amount'];
            $currency = $r['currency'] ?: 'MAD';
            $methodLabel = $methodLabels[$r['method']] ?? '· ' . ($r['method'] ?? 'autre');
            $events[] = [
                'type'        => 'payment',
                'subtype'     => 'received',
                'date'        => $r['created_at'] ?: ($r['date'] . ' 00:00:00'),
                'icon'        => '💸',
                'color'       => '#15803d',
                'title'       => 'Paiement reçu : ' . self::fmtMoney($amount, $currency),
                'description' => $methodLabel . ($r['invoice_ref'] ? ' · ' . $r['invoice_ref'] : '') . ($r['reference'] ? ' · Réf : ' . $r['reference'] : ''),
                'amount'      => $amount,
                'link'        => '/facturation/show?id=' . (int)$r['invoice_id'],
                'actor'       => null,
                'entity_id'   => (int)$r['id'],
            ];
        }
        return $events;
    }

    /**
     * Documents liés au client OU à ses dossiers.
     */
    private static function loadDocuments(int $cabinetId, int $clientId, string $since): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT doc.id, doc.name, doc.original_name, doc.extension, doc.file_size, doc.category,
                   doc.created_at, doc.uploaded_by,
                   u.first_name, u.last_name
            FROM documents doc
            LEFT JOIN users u ON u.id = doc.uploaded_by
            WHERE doc.cabinet_id = ?
              AND (doc.client_id = ?
                   OR doc.dossier_id IN (SELECT id FROM dossiers WHERE client_id = ?))
              AND doc.deleted_at IS NULL
              AND doc.created_at >= ?
            ORDER BY doc.id DESC
            LIMIT 200
        ");
        $stmt->execute([$cabinetId, $clientId, $clientId, $since]);
        $rows = $stmt->fetchAll();

        $events = [];
        foreach ($rows as $r) {
            $name = $r['original_name'] ?: $r['name'];
            $sizeKb = $r['file_size'] ? ' · ' . round($r['file_size'] / 1024) . ' Ko' : '';
            $catTxt = $r['category'] ? ' · ' . $r['category'] : '';
            $actor = trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? '')) ?: null;

            $events[] = [
                'type'        => 'document',
                'subtype'     => 'uploaded',
                'date'        => $r['created_at'],
                'icon'        => self::iconForExtension($r['extension'] ?? ''),
                'color'       => '#7c3aed',
                'title'       => 'Document uploadé : ' . $name,
                'description' => trim(($r['extension'] ? strtoupper($r['extension']) : '') . $sizeKb . $catTxt),
                'amount'      => null,
                'link'        => '/documents/show?id=' . (int)$r['id'],
                'actor'       => $actor,
                'entity_id'   => (int)$r['id'],
            ];
        }
        return $events;
    }

    /**
     * Emails envoyés au client (factures, devis, relances).
     */
    private static function loadEmails(int $cabinetId, int $clientId, string $since): array
    {
        $db = Database::getInstance();
        // Cherche les emails liés à des factures de ce client
        $stmt = $db->prepare("
            SELECT el.id, el.template_type, el.to_email, el.subject, el.status,
                   el.created_at, el.opened_at, el.clicked_at,
                   i.ref AS invoice_ref, i.id AS invoice_id
            FROM email_logs el
            LEFT JOIN invoices i ON i.id = el.invoice_id
            WHERE el.cabinet_id = ?
              AND ((el.invoice_id IS NOT NULL AND i.client_id = ?))
              AND el.created_at >= ?
            ORDER BY el.id DESC
            LIMIT 200
        ");
        $stmt->execute([$cabinetId, $clientId, $since]);
        $rows = $stmt->fetchAll();

        $events = [];
        foreach ($rows as $r) {
            $statusBadges = [
                'sent'    => '✓ envoyé',
                'opened'  => '👁 ouvert',
                'clicked' => '👆 cliqué',
                'failed'  => '⚠ échec',
                'queued'  => '⏳ en attente',
            ];
            $badge = $statusBadges[$r['status']] ?? '';
            $tplLabels = [
                'invoice'        => '📧 Facture',
                'quote'          => '📋 Devis',
                'reminder'       => '🔔 Relance',
                'payment_confirm'=> '💰 Confirmation paiement',
            ];
            $tpl = $tplLabels[$r['template_type']] ?? '📧 Email';

            $events[] = [
                'type'        => 'email',
                'subtype'     => $r['status'],
                'date'        => $r['created_at'],
                'icon'        => '📧',
                'color'       => '#0891b2',
                'title'       => $tpl . ' envoyé à ' . $r['to_email'],
                'description' => trim($r['subject'] . ' · ' . $badge),
                'amount'      => null,
                'link'        => $r['invoice_id'] ? '/facturation/show?id=' . (int)$r['invoice_id'] : null,
                'actor'       => null,
                'entity_id'   => (int)$r['id'],
            ];
        }
        return $events;
    }

    /**
     * Dossiers créés pour ce client.
     */
    private static function loadDossiers(int $cabinetId, int $clientId, string $since): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT d.id, d.ref, d.label, d.sector, d.status, d.created_at,
                   u.first_name, u.last_name
            FROM dossiers d
            LEFT JOIN users u ON u.id = d.responsable_id
            WHERE d.cabinet_id = ? AND d.client_id = ? AND d.deleted_at IS NULL
              AND d.created_at >= ?
            ORDER BY d.id DESC
            LIMIT 100
        ");
        $stmt->execute([$cabinetId, $clientId, $since]);
        $rows = $stmt->fetchAll();

        $events = [];
        foreach ($rows as $r) {
            $actor = trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? '')) ?: null;
            $events[] = [
                'type'        => 'dossier',
                'subtype'     => 'created',
                'date'        => $r['created_at'],
                'icon'        => '📁',
                'color'       => '#c9a961',
                'title'       => 'Dossier créé : ' . $r['ref'],
                'description' => trim(($r['label'] ?? '') . ($r['sector'] ? ' · ' . $r['sector'] : '')),
                'amount'      => null,
                'link'        => '/dossiers/show?id=' . (int)$r['id'],
                'actor'       => $actor,
                'entity_id'   => (int)$r['id'],
            ];
        }
        return $events;
    }

    /**
     * Sessions de production validées / clôturées sur les dossiers du client.
     */
    private static function loadProduction(int $cabinetId, int $clientId, string $since): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT ps.id, ps.status, ps.completed_at, ps.last_activity_at,
                   p.volet, p.year, p.month, p.quarter, p.frequency,
                   d.ref AS dossier_ref,
                   u.first_name, u.last_name
            FROM production_sessions ps
            JOIN dossiers d ON d.id = ps.dossier_id
            LEFT JOIN document_periods p ON p.id = ps.period_id
            LEFT JOIN users u ON u.id = ps.assigned_to
            WHERE ps.cabinet_id = ? AND d.client_id = ? AND ps.deleted_at IS NULL
              AND ps.status IN ('validated', 'closed')
              AND COALESCE(ps.completed_at, ps.last_activity_at) >= ?
            ORDER BY ps.id DESC
            LIMIT 100
        ");
        $stmt->execute([$cabinetId, $clientId, $since]);
        $rows = $stmt->fetchAll();

        $voletLabels = ['tva' => 'TVA', 'bilan' => 'Bilan', 'social' => 'Social', 'autre' => 'Mission'];
        $moisFr = ['', 'Janvier','Février','Mars','Avril','Mai','Juin','Juillet','Août','Septembre','Octobre','Novembre','Décembre'];

        $events = [];
        foreach ($rows as $r) {
            $voletLabel = $voletLabels[$r['volet']] ?? ucfirst((string)$r['volet']);
            $year = (int)($r['year'] ?? 0);
            $month = (int)($r['month'] ?? 0);
            $quarter = (int)($r['quarter'] ?? 0);
            $frequency = (string)($r['frequency'] ?? '');

            if ($frequency === 'monthly' && $month > 0) {
                $periodLabel = $voletLabel . ' ' . ($moisFr[$month] ?? '') . ' ' . $year;
            } elseif ($frequency === 'quarterly' && $quarter > 0) {
                $periodLabel = $voletLabel . ' T' . $quarter . ' ' . $year;
            } else {
                $periodLabel = $voletLabel . ' ' . $year;
            }

            $isClosed = $r['status'] === 'closed';
            $actor = trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? '')) ?: null;

            $events[] = [
                'type'        => 'production',
                'subtype'     => $r['status'],
                'date'        => $r['completed_at'] ?: $r['last_activity_at'],
                'icon'        => $isClosed ? '🔒' : '✅',
                'color'       => $isClosed ? '#607d8b' : '#16a34a',
                'title'       => 'Production ' . ($isClosed ? 'clôturée' : 'validée') . ' : ' . $periodLabel,
                'description' => $r['dossier_ref'] ?? '',
                'amount'      => null,
                'link'        => '/production/show?session_id=' . (int)$r['id'],
                'actor'       => $actor,
                'entity_id'   => (int)$r['id'],
            ];
        }
        return $events;
    }

    // ============================================================
    // HELPERS PRIVÉS
    // ============================================================

    private static function fmtMoney(float $amount, string $currency = 'MAD'): string
    {
        return number_format($amount, 2, ',', ' ') . ' ' . $currency;
    }

    private static function iconForExtension(string $ext): string
    {
        $ext = strtolower($ext);
        return match (true) {
            in_array($ext, ['pdf']) => '📕',
            in_array($ext, ['doc', 'docx', 'odt']) => '📘',
            in_array($ext, ['xls', 'xlsx', 'ods', 'csv']) => '📗',
            in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp']) => '🖼',
            in_array($ext, ['zip', 'rar', '7z', 'tar', 'gz']) => '🗜',
            default => '📄',
        };
    }

    /**
     * Groupe les événements par jour pour l'affichage.
     * Retourne ['Aujourd'hui' => [...], 'Hier' => [...], '28 Avril 2026' => [...]]
     */
    public static function groupByDay(array $events): array
    {
        $today = date('Y-m-d');
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        $moisFr = ['', 'Janvier','Février','Mars','Avril','Mai','Juin','Juillet','Août','Septembre','Octobre','Novembre','Décembre'];

        $groups = [];
        foreach ($events as $e) {
            $d = substr((string)$e['date'], 0, 10);
            if ($d === $today) {
                $key = "Aujourd'hui";
            } elseif ($d === $yesterday) {
                $key = 'Hier';
            } else {
                $ts = strtotime($d);
                $day = date('j', $ts);
                $month = (int)date('n', $ts);
                $year = date('Y', $ts);
                $key = $day . ' ' . ($moisFr[$month] ?? '') . ' ' . $year;
            }
            if (!isset($groups[$key])) $groups[$key] = [];
            $groups[$key][] = $e;
        }
        return $groups;
    }
}
