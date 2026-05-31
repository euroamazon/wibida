<?php
/**
 * CabExpert — Génération d'une facture depuis une période de production validée.
 *
 * Usage typique :
 *   $result = ProductionToInvoice::generateFromSession($sessionId);
 *   if ($result['ok']) {
 *       $invoiceId = $result['invoice_id'];
 *       redirect('/facturation/show?id=' . $invoiceId);
 *   }
 *
 * Ou pour récupérer juste les valeurs pré-remplies (avant validation utilisateur) :
 *   $prefill = ProductionToInvoice::buildPrefill($sessionId);
 *   // Affiche le formulaire avec ces valeurs pré-remplies
 */
class ProductionToInvoice
{
    /**
     * Construit les valeurs pré-remplies pour une facture issue d'une période production.
     * Ne crée PAS la facture — retourne juste les données pour pré-remplir un formulaire.
     *
     * @return array|null  ['client_id', 'dossier_id', 'object_text', 'unit_price', 'tva_rate', 'period_label', ...]
     */
    public static function buildPrefill(int $sessionId): ?array
    {
        $cabinetId = currentCabinetId();
        if (!$cabinetId) return null;

        $db = Database::getInstance();

        // Charger la session de production avec toutes les jointures utiles
        $stmt = $db->prepare("
            SELECT
                ps.id            AS session_id,
                ps.status        AS session_status,
                ps.invoice_id    AS already_invoice_id,
                p.id             AS period_id,
                p.volet,
                p.frequency,
                p.year,
                p.month,
                p.quarter,
                d.id             AS dossier_id,
                d.ref            AS dossier_ref,
                d.label          AS dossier_label,
                d.client_id,
                d.forfait_tva,
                d.forfait_bilan,
                d.forfait_social,
                d.forfait_autre,
                d.forfait_tva_rate,
                c.name           AS client_name
            FROM production_sessions ps
            LEFT JOIN document_periods p ON p.id = ps.period_id
            LEFT JOIN dossiers d ON d.id = ps.dossier_id
            LEFT JOIN clients  c ON c.id = d.client_id
            WHERE ps.id = ? AND ps.cabinet_id = ? AND ps.deleted_at IS NULL
            LIMIT 1
        ");
        $stmt->execute([$sessionId, $cabinetId]);
        $row = $stmt->fetch();
        if (!$row) return null;

        // Détermine le forfait selon le volet
        $volet = (string)($row['volet'] ?? 'autre');
        $forfait = self::getForfaitForVolet($row, $volet);

        // Construit le libellé de la période (ex: "TVA Janvier 2026", "Bilan 2025")
        $periodLabel = self::formatPeriodLabel($volet, $row);

        // Objet de la facture
        $objectText = $periodLabel
            . ($row['dossier_ref'] ? ' — ' . $row['dossier_ref'] : '')
            . ($row['dossier_label'] ? ' (' . $row['dossier_label'] . ')' : '');

        return [
            'session_id'           => (int)$row['session_id'],
            'session_status'       => (string)$row['session_status'],
            'already_invoice_id'   => $row['already_invoice_id'] ? (int)$row['already_invoice_id'] : null,
            'period_id'            => (int)$row['period_id'],
            'period_label'         => $periodLabel,
            'volet'                => $volet,
            'dossier_id'           => (int)$row['dossier_id'],
            'dossier_ref'          => (string)$row['dossier_ref'],
            'dossier_label'        => (string)$row['dossier_label'],
            'client_id'            => (int)$row['client_id'],
            'client_name'          => (string)$row['client_name'],
            'forfait_amount'       => (float)$forfait,
            'tva_rate'             => (float)($row['forfait_tva_rate'] ?? 20),
            'object_text'          => $objectText,
            'description_line'     => $periodLabel,
        ];
    }

    /**
     * Génère effectivement la facture depuis une période production.
     * Crée une facture en BROUILLON, lie la session à cette facture.
     *
     * @param int   $sessionId   ID de la production_session
     * @param array $overrides   Valeurs surchargées par l'utilisateur ['unit_price', 'object_text', ...]
     * @return array  ['ok' => bool, 'invoice_id' => ?int, 'error' => ?string]
     */
    public static function generateFromSession(int $sessionId, array $overrides = []): array
    {
        $cabinetId = currentCabinetId();
        if (!$cabinetId) return ['ok' => false, 'invoice_id' => null, 'error' => 'Cabinet non identifié.'];

        $prefill = self::buildPrefill($sessionId);
        if (!$prefill) {
            return ['ok' => false, 'invoice_id' => null, 'error' => 'Période production introuvable.'];
        }

        // Vérifications métier
        if ($prefill['already_invoice_id']) {
            return ['ok' => false, 'invoice_id' => null, 'error' => 'Cette période a déjà été facturée (facture #' . $prefill['already_invoice_id'] . ').'];
        }
        if ($prefill['session_status'] !== 'validated') {
            return ['ok' => false, 'invoice_id' => null, 'error' => 'Seules les périodes au statut "Validée" peuvent être facturées.'];
        }

        // Application des overrides utilisateur (montant et objet modifiables avant création)
        $unitPrice  = isset($overrides['unit_price'])  ? (float)$overrides['unit_price']  : $prefill['forfait_amount'];
        $tvaRate    = isset($overrides['tva_rate'])    ? (float)$overrides['tva_rate']    : $prefill['tva_rate'];
        $objectText = isset($overrides['object_text']) ? trim((string)$overrides['object_text']) : $prefill['object_text'];
        $descLine   = isset($overrides['description'])? trim((string)$overrides['description']) : $prefill['description_line'];

        if ($unitPrice <= 0) {
            return ['ok' => false, 'invoice_id' => null, 'error' => 'Le montant doit être supérieur à 0. Configurez le forfait dans le dossier ou saisissez un montant.'];
        }

        $db = Database::getInstance();

        // Numérotation (réutilise InvoiceNumbering existant)
        $year = (int)date('Y');
        $ref = InvoiceNumbering::next($cabinetId, 'invoice', $year);

        // Calcul TVA
        $tvaAmount = round($unitPrice * ($tvaRate / 100), 2);
        $totalTtc  = round($unitPrice + $tvaAmount, 2);
        $totalNet  = $totalTtc; // pas de RAS / timbre par défaut

        $dateEmission = date('Y-m-d');
        $dateEcheance = date('Y-m-d', strtotime('+30 days'));

        $db->beginTransaction();
        try {
            // Création facture en BROUILLON (locked_at = NULL)
            $db->prepare("INSERT INTO invoices (
                cabinet_id, client_id, dossier_id, mission_id, ref, type,
                status, locked_at, locked_by, date_emission, date_echeance, object_text,
                subtotal_ht, discount_type, discount_value, discount_amount, subtotal_ht_after_discount,
                tva_rate, tva_amount, ras_enabled, ras_rate, ras_amount, stamp_amount,
                total_ttc, total_net, amount_paid, currency, payment_method_used, notes, created_at
            ) VALUES (?, ?, ?, NULL, ?, 'facture',
                      'brouillon', NULL, NULL, ?, ?, ?,
                      ?, NULL, 0, 0, ?,
                      ?, ?, 0, 0, 0, 0,
                      ?, ?, 0, 'MAD', NULL, ?, NOW())")
                ->execute([
                    $cabinetId, $prefill['client_id'], $prefill['dossier_id'], $ref,
                    $dateEmission, $dateEcheance, $objectText,
                    $unitPrice, $unitPrice,  // subtotal_ht et subtotal_ht_after_discount = unitPrice (pas de remise)
                    $tvaRate, $tvaAmount,
                    $totalTtc, $totalNet,
                    'Facture générée automatiquement depuis la période production #' . $sessionId,
                ]);

            $invoiceId = (int)$db->lastInsertId();

            // Insérer la ligne unique (1 facture = 1 prestation = 1 ligne)
            $db->prepare("INSERT INTO invoice_items
                (invoice_id, description, quantity, unit, unit_price, discount_percent, total, total_ht_after_discount, tva_rate, tva_amount, total_ttc, sort_order)
                VALUES (?, ?, 1, 'forfait', ?, 0, ?, ?, ?, ?, ?, 0)")
                ->execute([
                    $invoiceId,
                    $descLine,
                    $unitPrice,
                    $unitPrice,           // total (= qty × unit_price)
                    $unitPrice,           // total_ht_after_discount
                    $tvaRate,
                    $tvaAmount,
                    $totalTtc,
                ]);

            // Lier la session à la facture
            $db->prepare("UPDATE production_sessions SET invoice_id = ?, updated_at = NOW() WHERE id = ?")
                ->execute([$invoiceId, $sessionId]);

            $db->commit();
        } catch (Throwable $e) {
            $db->rollBack();
            return ['ok' => false, 'invoice_id' => null, 'error' => 'Erreur création facture : ' . $e->getMessage()];
        }

        // Audit
        Audit::log('invoice_generated_from_production', 'invoice', $invoiceId, null, [
            'session_id'   => $sessionId,
            'period_id'    => $prefill['period_id'],
            'dossier_id'   => $prefill['dossier_id'],
            'unit_price'   => $unitPrice,
            'ref'          => $ref,
        ]);

        return ['ok' => true, 'invoice_id' => $invoiceId, 'error' => null];
    }

    /**
     * Récupère le forfait approprié selon le volet de la période.
     */
    private static function getForfaitForVolet(array $row, string $volet): float
    {
        switch ($volet) {
            case 'tva':    return (float)($row['forfait_tva']    ?? 0);
            case 'bilan':  return (float)($row['forfait_bilan']  ?? 0);
            case 'social': return (float)($row['forfait_social'] ?? 0);
            default:       return (float)($row['forfait_autre']  ?? 0);
        }
    }

    /**
     * Formate le libellé de la période (ex: "TVA Janvier 2026", "Bilan 2025").
     */
    private static function formatPeriodLabel(string $volet, array $row): string
    {
        $voletLabel = ['tva' => 'TVA', 'bilan' => 'Bilan', 'social' => 'Social', 'autre' => 'Mission'][$volet] ?? ucfirst($volet);
        $moisFr = ['', 'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];

        $year      = (int)($row['year'] ?? 0);
        $month     = (int)($row['month'] ?? 0);
        $quarter   = (int)($row['quarter'] ?? 0);
        $frequency = (string)($row['frequency'] ?? '');

        if ($frequency === 'monthly' && $month > 0) {
            return "$voletLabel {$moisFr[$month]} $year";
        }
        if ($frequency === 'quarterly' && $quarter > 0) {
            return "$voletLabel T$quarter $year";
        }
        return "$voletLabel $year";
    }

    /**
     * Vérifie si une session peut être facturée.
     *
     * @return array  ['can_invoice' => bool, 'reason' => string]
     */
    public static function canInvoiceSession(int $sessionId): array
    {
        $prefill = self::buildPrefill($sessionId);
        if (!$prefill) {
            return ['can_invoice' => false, 'reason' => 'Période introuvable.'];
        }
        if ($prefill['already_invoice_id']) {
            return ['can_invoice' => false, 'reason' => 'Déjà facturée (#' . $prefill['already_invoice_id'] . ').'];
        }
        if ($prefill['session_status'] !== 'validated') {
            return ['can_invoice' => false, 'reason' => 'Statut "' . $prefill['session_status'] . '" — la période doit être validée.'];
        }
        if ($prefill['forfait_amount'] <= 0) {
            return ['can_invoice' => true, 'reason' => '⚠️ Forfait non configuré sur le dossier — montant à saisir manuellement.'];
        }
        return ['can_invoice' => true, 'reason' => 'OK'];
    }

    /**
     * Récupère la facture liée à une session (si elle a déjà été facturée).
     */
    public static function getInvoiceForSession(int $sessionId): ?array
    {
        $cabinetId = currentCabinetId();
        if (!$cabinetId) return null;

        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT i.id, i.ref, i.status, i.total_ttc, i.date_emission
            FROM production_sessions ps
            JOIN invoices i ON i.id = ps.invoice_id
            WHERE ps.id = ? AND ps.cabinet_id = ? AND ps.invoice_id IS NOT NULL
            LIMIT 1
        ");
        $stmt->execute([$sessionId, $cabinetId]);
        return $stmt->fetch() ?: null;
    }
}
