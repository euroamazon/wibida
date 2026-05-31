<?php
/**
 * CabExpert — PortailDashboardService
 *
 * Enrichit le dashboard portail client avec :
 *   - KPIs factures (nb, montant impayé)
 *   - KPIs paiements (encaissé sur 12 mois)
 *   - KPIs documents (nb total, à fournir)
 *   - KPIs messages (non lus)
 *   - Données pour mini-graph CA
 */
class PortailDashboardService
{
    /**
     * KPIs du dashboard pour un client donné.
     */
    public static function kpis(int $cabinetId, int $clientId): array
    {
        $db = Database::getInstance();

        // Factures
        try {
            $stmt = $db->prepare("
                SELECT
                    COUNT(*) AS nb_factures,
                    COALESCE(SUM(CASE WHEN status IN ('envoyee','impayee','partielle') THEN total_ttc - amount_paid ELSE 0 END), 0) AS impaye,
                    COALESCE(SUM(total_ttc), 0) AS ca_total
                  FROM invoices
                 WHERE cabinet_id = ? AND client_id = ?
                   AND deleted_at IS NULL
                   AND type = 'facture'
                   AND status NOT IN ('brouillon','draft')
            ");
            $stmt->execute([$cabinetId, $clientId]);
            $factures = $stmt->fetch() ?: [];
        } catch (Exception $e) {
            $factures = ['nb_factures' => 0, 'impaye' => 0, 'ca_total' => 0];
        }

        // Documents (via dossiers du client)
        try {
            $stmt = $db->prepare("
                SELECT COUNT(*) FROM documents doc
                 INNER JOIN dossiers d ON d.id = doc.dossier_id
                 WHERE d.cabinet_id = ? AND d.client_id = ?
                   AND doc.deleted_at IS NULL
            ");
            $stmt->execute([$cabinetId, $clientId]);
            $nbDocuments = (int)$stmt->fetchColumn();
        } catch (Exception $e) {
            $nbDocuments = 0;
        }

        // Messages non lus
        try {
            $stmt = $db->prepare("
                SELECT COUNT(*) FROM messages
                 WHERE cabinet_id = ? AND client_id = ?
                   AND is_read = 0
                   AND sender_type = 'cabinet'
            ");
            $stmt->execute([$cabinetId, $clientId]);
            $nbMessages = (int)$stmt->fetchColumn();
        } catch (Exception $e) {
            $nbMessages = 0;
        }

        // Prochain RDV
        $nextAppointment = null;
        try {
            $stmt = $db->prepare("
                SELECT * FROM appointments
                 WHERE cabinet_id = ? AND client_id = ?
                   AND deleted_at IS NULL
                   AND date >= CURDATE()
              ORDER BY date ASC, time_start ASC
                 LIMIT 1
            ");
            $stmt->execute([$cabinetId, $clientId]);
            $nextAppointment = $stmt->fetch() ?: null;
        } catch (Exception $e) {
            // ignore
        }

        return [
            'nb_factures' => (int)($factures['nb_factures'] ?? 0),
            'impaye' => (float)($factures['impaye'] ?? 0),
            'ca_total' => (float)($factures['ca_total'] ?? 0),
            'nb_documents' => $nbDocuments,
            'nb_messages_non_lus' => $nbMessages,
            'next_appointment' => $nextAppointment,
        ];
    }

    /**
     * Évolution du CA mensuel sur 12 mois.
     */
    public static function caMensuel12Mois(int $cabinetId, int $clientId): array
    {
        $db = Database::getInstance();
        $result = [];

        try {
            for ($i = 11; $i >= 0; $i--) {
                $monthStart = date('Y-m-01', strtotime("-$i months"));
                $monthEnd = date('Y-m-t', strtotime("-$i months"));

                $stmt = $db->prepare("
                    SELECT COALESCE(SUM(total_ttc), 0) AS ca
                      FROM invoices
                     WHERE cabinet_id = ? AND client_id = ?
                       AND deleted_at IS NULL
                       AND type = 'facture'
                       AND status NOT IN ('brouillon','draft')
                       AND date_emission BETWEEN ? AND ?
                ");
                $stmt->execute([$cabinetId, $clientId, $monthStart, $monthEnd]);
                $result[] = [
                    'label' => date('M y', strtotime($monthStart)),
                    'value' => (float)$stmt->fetchColumn(),
                ];
            }
        } catch (Exception $e) {
            // Si erreur, retourner tableau vide
        }

        return $result;
    }
}
