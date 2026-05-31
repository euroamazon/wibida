<?php
/**
 * BankReconciliation — Moteur de rapprochement facture ↔ paiement bancaire.
 *
 * À partir des opérations de CRÉDIT d'un relevé bancaire (encaissements),
 * propose les factures impayées correspondantes via un score de matching :
 *   - montant exact / proche
 *   - nom du client présent dans le libellé
 *   - référence facture présente dans le libellé
 *   - proximité de date avec l'échéance
 *
 * Le rapprochement validé crée un paiement (table `payments`) et met à jour
 * le statut de la facture, en réutilisant la même logique que la facturation.
 */
class BankReconciliation
{
    /** Tolérance sur le montant pour un match "exact" (en MAD). */
    private const AMOUNT_TOLERANCE = 0.50;

    /**
     * Pour une opération bancaire (montant, libellé, date), retourne les
     * factures candidates triées par score décroissant.
     *
     * @param array $operation ['amount'=>float, 'label'=>string, 'date'=>?string]
     * @return array  liste de candidats [invoice + score + reasons]
     */
    public static function findMatches(array $operation, int $cabinetId, int $maxResults = 5): array
    {
        $amount = (float)($operation['amount'] ?? 0);
        $label  = mb_strtolower(trim((string)($operation['label'] ?? '')));
        $opDate = !empty($operation['date']) ? strtotime((string)$operation['date']) : null;
        if ($amount <= 0) return [];

        $db = Database::getInstance();
        // Factures non soldées du cabinet
        $stmt = $db->prepare("
            SELECT i.id, i.ref, i.total_ttc, i.total_net, i.ras_enabled, i.amount_paid,
                   i.date_emission, i.date_echeance, i.status, c.name AS client_name
            FROM invoices i
            LEFT JOIN clients c ON i.client_id = c.id
            WHERE i.cabinet_id = ? AND i.deleted_at IS NULL
              AND i.status IN ('envoyee','partielle','impayee')
        ");
        $stmt->execute([$cabinetId]);
        $invoices = $stmt->fetchAll();

        $candidates = [];
        foreach ($invoices as $inv) {
            $refAmount = !empty($inv['ras_enabled']) ? (float)$inv['total_net'] : (float)$inv['total_ttc'];
            $remaining = round($refAmount - (float)$inv['amount_paid'], 2);
            if ($remaining <= 0) continue;

            $score = 0;
            $reasons = [];

            // --- Montant ---
            $diff = abs($remaining - $amount);
            if ($diff <= self::AMOUNT_TOLERANCE) {
                $score += 50; $reasons[] = 'Montant exact';
            } elseif ($diff <= $remaining * 0.02) {
                $score += 35; $reasons[] = 'Montant très proche';
            } elseif ($amount < $remaining && $amount >= $remaining * 0.3) {
                $score += 15; $reasons[] = 'Paiement partiel possible';
            } elseif ($diff <= $remaining * 0.1) {
                $score += 10; $reasons[] = 'Montant approchant';
            }

            // --- Référence facture dans le libellé ---
            $ref = mb_strtolower(trim((string)$inv['ref']));
            if ($ref !== '' && mb_strlen($ref) >= 3 && strpos($label, $ref) !== false) {
                $score += 30; $reasons[] = 'Référence facture trouvée';
            }

            // --- Nom du client dans le libellé ---
            $client = mb_strtolower(trim((string)$inv['client_name']));
            if ($client !== '' && mb_strlen($client) >= 4) {
                if (strpos($label, $client) !== false) {
                    $score += 25; $reasons[] = 'Nom du client trouvé';
                } else {
                    // match partiel sur le premier mot significatif du nom
                    $firstWord = self::firstSignificantWord($client);
                    if ($firstWord && mb_strlen($firstWord) >= 4 && strpos($label, $firstWord) !== false) {
                        $score += 12; $reasons[] = 'Client probable';
                    }
                }
            }

            // --- Proximité de date (échéance) ---
            if ($opDate && !empty($inv['date_echeance'])) {
                $ech = strtotime($inv['date_echeance']);
                $days = abs($opDate - $ech) / 86400;
                if ($days <= 7)      { $score += 10; $reasons[] = 'Date proche échéance'; }
                elseif ($days <= 30) { $score += 5; }
            }

            if ($score <= 0) continue;

            $candidates[] = [
                'invoice_id'    => (int)$inv['id'],
                'ref'           => $inv['ref'],
                'client_name'   => $inv['client_name'],
                'total'         => $refAmount,
                'remaining'     => $remaining,
                'date_echeance' => $inv['date_echeance'],
                'status'        => $inv['status'],
                'score'         => min(100, $score),
                'reasons'       => $reasons,
                'exact'         => ($diff <= self::AMOUNT_TOLERANCE),
            ];
        }

        // Tri par score décroissant
        usort($candidates, fn($a, $b) => $b['score'] <=> $a['score']);
        return array_slice($candidates, 0, $maxResults);
    }

    /**
     * Enregistre un paiement sur une facture (rapprochement validé).
     * Réutilise la logique de calcul de statut de la facturation.
     */
    public static function reconcile(int $cabinetId, int $invoiceId, float $amount, string $date, string $method, string $reference, string $notes = ''): array
    {
        if ($amount <= 0) return ['success' => false, 'error' => 'Montant invalide'];
        if (!Tenant::owns('invoices', $invoiceId)) return ['success' => false, 'error' => 'Accès refusé'];

        $db = Database::getInstance();
        $db->beginTransaction();
        try {
            $db->prepare("INSERT INTO payments (cabinet_id, invoice_id, amount, date, method, reference, notes) VALUES (?, ?, ?, ?, ?, ?, ?)")
               ->execute([
                   $cabinetId, $invoiceId, $amount, $date ?: date('Y-m-d'),
                   in_array($method, ['virement','cheque','especes','carte','autre'], true) ? $method : 'virement',
                   mb_substr($reference, 0, 100), $notes ?: null,
               ]);
            $paymentId = (int)$db->lastInsertId();

            // Recalcul statut (même logique que FacturationController::storePaiement)
            $stmt = $db->prepare("SELECT total_ttc, total_net, ras_enabled, amount_paid FROM invoices WHERE id = ?");
            $stmt->execute([$invoiceId]);
            $invoice = $stmt->fetch();
            if (!$invoice) throw new \RuntimeException('Facture introuvable');

            $newAmountPaid = (float)$invoice['amount_paid'] + $amount;
            $refAmount = !empty($invoice['ras_enabled']) ? (float)$invoice['total_net'] : (float)$invoice['total_ttc'];

            if ($newAmountPaid + 0.01 >= $refAmount) {
                $newStatus = 'payee';
            } elseif ($newAmountPaid > 0) {
                $newStatus = 'partielle';
            } else {
                $newStatus = 'envoyee';
            }

            $db->prepare("UPDATE invoices SET amount_paid = ?, status = ? WHERE id = ? AND cabinet_id = ?")
               ->execute([$newAmountPaid, $newStatus, $invoiceId, $cabinetId]);

            $db->commit();
        } catch (\Throwable $e) {
            $db->rollBack();
            return ['success' => false, 'error' => $e->getMessage()];
        }

        if (class_exists('Audit')) Audit::log('payment_reconciled', 'payment', $paymentId, null, ['invoice_id' => $invoiceId]);
        if (class_exists('PDFGenerator')) PDFGenerator::invalidateCache('invoice', $cabinetId, $invoiceId);

        return ['success' => true, 'payment_id' => $paymentId, 'new_status' => $newStatus];
    }

    /** Premier mot significatif d'un nom (ignore SARL, SA, société...). */
    private static function firstSignificantWord(string $name): ?string
    {
        $stop = ['sarl','sa','sas','snc','société','societe','ste','ets','etablissements','co','company','group','groupe','el','le','la','les'];
        foreach (preg_split('/\s+/', $name) as $w) {
            $w = trim($w);
            if (mb_strlen($w) >= 4 && !in_array(mb_strtolower($w), $stop, true)) {
                return mb_strtolower($w);
            }
        }
        return null;
    }
}
