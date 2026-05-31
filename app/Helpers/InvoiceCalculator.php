<?php
/**
 * Calculs centralisés pour factures, devis et avoirs.
 *
 * Logique :
 *   1) Pour chaque ligne : total_ht = qty × unit_price
 *      Puis remise ligne : total_ht_after_discount = total_ht × (1 - discount_percent/100)
 *      Puis TVA ligne : tva_amount = total_ht_after_discount × tva_rate / 100
 *
 *   2) Au niveau document :
 *      subtotal_ht = somme(total_ht des lignes)
 *      subtotal_ht_after_discount_lines = somme(total_ht_after_discount des lignes)
 *      Application remise globale (% ou montant) sur subtotal_ht_after_discount_lines
 *      → subtotal_ht_after_discount (final)
 *
 *   3) TVA = somme(tva_amount par ligne) × ratio remise globale
 *      total_ttc = subtotal_ht_after_discount + tva_total
 *
 *   4) Si RAS activée : ras_amount = (subtotal_ht_after_discount + tva) × ras_rate / 100
 *
 *   5) Si timbre fiscal : stamp_amount selon règles cabinet
 *
 *   6) total_net = total_ttc - ras_amount + stamp_amount
 */
class InvoiceCalculator
{
    /**
     * Calcule les totaux d'un document à partir de ses lignes et options.
     *
     * @param array $items   Liste de lignes : description, quantity, unit_price, discount_percent, tva_rate
     * @param array $options Options globales :
     *   - discount_type    : 'percent'|'amount'|null
     *   - discount_value   : float
     *   - ras_enabled      : bool
     *   - ras_rate         : float (ex: 10)
     *   - stamp_enabled    : bool (timbre fiscal)
     *   - stamp_threshold  : float (seuil cash, ex: 1000)
     *   - stamp_amount     : float (montant timbre, ex: 20)
     *   - payment_method   : string (si 'especes' et > seuil → timbre)
     * @return array
     */
    public static function compute(array $items, array $options = []): array
    {
        $opt = array_merge([
            'discount_type'   => null,
            'discount_value'  => 0.0,
            'ras_enabled'     => false,
            'ras_rate'        => 0.0,
            'stamp_enabled'   => false,
            'stamp_threshold' => 1000.0,
            'stamp_amount'    => 20.0,
            'payment_method'  => null,
        ], $options);

        // -----------------------------------------------------------
        // Étape 1 : calculs par ligne
        // -----------------------------------------------------------
        $computedItems = [];
        $subtotalHt = 0.0;
        $subtotalHtAfterDiscountLines = 0.0;
        $tvaTotalRaw = 0.0;

        foreach ($items as $item) {
            $qty = (float)($item['quantity'] ?? 0);
            $unitPrice = (float)($item['unit_price'] ?? 0);
            $discountPercent = (float)($item['discount_percent'] ?? 0);
            $tvaRate = (float)($item['tva_rate'] ?? 20);

            $totalHt = round($qty * $unitPrice, 2);
            $totalHtAfterDiscount = round($totalHt * (1 - $discountPercent / 100), 2);
            $tvaAmount = round($totalHtAfterDiscount * $tvaRate / 100, 2);
            $totalTtc = round($totalHtAfterDiscount + $tvaAmount, 2);

            $computedItems[] = array_merge($item, [
                'total'                    => $totalHt,
                'total_ht_after_discount'  => $totalHtAfterDiscount,
                'tva_rate'                 => $tvaRate,
                'tva_amount'               => $tvaAmount,
                'total_ttc'                => $totalTtc,
            ]);

            $subtotalHt += $totalHt;
            $subtotalHtAfterDiscountLines += $totalHtAfterDiscount;
            $tvaTotalRaw += $tvaAmount;
        }

        $subtotalHt = round($subtotalHt, 2);
        $subtotalHtAfterDiscountLines = round($subtotalHtAfterDiscountLines, 2);
        $tvaTotalRaw = round($tvaTotalRaw, 2);

        // -----------------------------------------------------------
        // Étape 2 : remise globale
        // -----------------------------------------------------------
        $discountAmount = 0.0;
        $subtotalHtFinal = $subtotalHtAfterDiscountLines;

        if ($opt['discount_type'] === 'percent' && $opt['discount_value'] > 0) {
            $discountAmount = round($subtotalHtAfterDiscountLines * (float)$opt['discount_value'] / 100, 2);
            $subtotalHtFinal = round($subtotalHtAfterDiscountLines - $discountAmount, 2);
        } elseif ($opt['discount_type'] === 'amount' && $opt['discount_value'] > 0) {
            $discountAmount = round((float)$opt['discount_value'], 2);
            // Sécurité : remise ne peut pas excéder le sous-total
            if ($discountAmount > $subtotalHtAfterDiscountLines) {
                $discountAmount = $subtotalHtAfterDiscountLines;
            }
            $subtotalHtFinal = round($subtotalHtAfterDiscountLines - $discountAmount, 2);
        }

        // Recalculer la TVA proportionnellement à la remise globale
        if ($subtotalHtAfterDiscountLines > 0 && $discountAmount > 0) {
            $ratio = $subtotalHtFinal / $subtotalHtAfterDiscountLines;
            $tvaTotal = round($tvaTotalRaw * $ratio, 2);
        } else {
            $tvaTotal = $tvaTotalRaw;
        }

        // -----------------------------------------------------------
        // Étape 3 : Total TTC
        // -----------------------------------------------------------
        $totalTtc = round($subtotalHtFinal + $tvaTotal, 2);

        // -----------------------------------------------------------
        // Étape 4 : Retenue à la source (RAS)
        // -----------------------------------------------------------
        $rasAmount = 0.0;
        $rasRate = 0.0;
        if (!empty($opt['ras_enabled']) && (float)$opt['ras_rate'] > 0) {
            $rasRate = (float)$opt['ras_rate'];
            // RAS s'applique sur le HT (base imposable, pas sur TTC)
            // Au Maroc : RAS = HT × taux
            $rasAmount = round($subtotalHtFinal * $rasRate / 100, 2);
        }

        // -----------------------------------------------------------
        // Étape 5 : Timbre fiscal
        // -----------------------------------------------------------
        $stampAmount = 0.0;
        if (!empty($opt['stamp_enabled'])
            && $opt['payment_method'] === 'especes'
            && $totalTtc > (float)$opt['stamp_threshold']) {
            $stampAmount = (float)$opt['stamp_amount'];
        }

        // -----------------------------------------------------------
        // Étape 6 : Net à payer
        // -----------------------------------------------------------
        // Net = TTC − RAS + Timbre
        $totalNet = round($totalTtc - $rasAmount + $stampAmount, 2);

        // -----------------------------------------------------------
        // Récupération taux TVA dominant (pour stocker dans invoices.tva_rate
        // si toutes les lignes ont le même taux, sinon 0 = "multi-taux")
        // -----------------------------------------------------------
        $tvaRates = array_unique(array_map(fn($i) => $i['tva_rate'] ?? 20, $computedItems));
        $dominantTvaRate = count($tvaRates) === 1 ? (float)reset($tvaRates) : 0.0;

        return [
            'items'                         => $computedItems,
            'subtotal_ht'                   => $subtotalHt,
            'subtotal_ht_after_discount'    => $subtotalHtFinal,
            'discount_amount'               => $discountAmount,
            'tva_rate'                      => $dominantTvaRate, // 0 si multi-taux
            'tva_amount'                    => $tvaTotal,
            'total_ttc'                     => $totalTtc,
            'ras_enabled'                   => !empty($opt['ras_enabled']) ? 1 : 0,
            'ras_rate'                      => $rasRate,
            'ras_amount'                    => $rasAmount,
            'stamp_amount'                  => $stampAmount,
            'total_net'                     => $totalNet,
            'is_multi_tva'                  => count($tvaRates) > 1,
            'tva_breakdown'                 => self::computeTvaBreakdown($computedItems, $subtotalHtAfterDiscountLines, $subtotalHtFinal),
        ];
    }

    /**
     * Détail TVA par taux (utile pour PDF avec tableau récapitulatif TVA).
     *
     * @return array  [['rate' => 20, 'base' => 1000, 'amount' => 200], ...]
     */
    public static function computeTvaBreakdown(array $items, float $subtotalBeforeGlobalDiscount = 0, float $subtotalAfterGlobalDiscount = 0): array
    {
        $byRate = [];
        $ratio = ($subtotalBeforeGlobalDiscount > 0)
            ? ($subtotalAfterGlobalDiscount / $subtotalBeforeGlobalDiscount)
            : 1.0;

        foreach ($items as $item) {
            $rate = (float)($item['tva_rate'] ?? 20);
            $base = (float)($item['total_ht_after_discount'] ?? 0) * $ratio;
            $amount = round($base * $rate / 100, 2);

            if (!isset($byRate[(string)$rate])) {
                $byRate[(string)$rate] = [
                    'rate' => $rate,
                    'base' => 0,
                    'amount' => 0,
                ];
            }
            $byRate[(string)$rate]['base'] += $base;
            $byRate[(string)$rate]['amount'] += $amount;
        }

        // Arrondir et trier par taux décroissant
        $result = array_values(array_map(function ($r) {
            return [
                'rate'   => $r['rate'],
                'base'   => round($r['base'], 2),
                'amount' => round($r['amount'], 2),
            ];
        }, $byRate));

        usort($result, fn($a, $b) => $b['rate'] <=> $a['rate']);

        return $result;
    }

    /**
     * Récupère les options par défaut depuis les settings cabinet.
     */
    public static function getDefaultOptionsFromCabinet(int $cabinetId): array
    {
        $defaults = [
            'default_tva_rate'  => 20,
            'default_ras_rate'  => 10,
            'stamp_enabled'     => 1,
            'stamp_threshold'   => 1000,
            'stamp_amount'      => 20,
        ];

        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("
                SELECT setting_key, setting_value
                FROM settings
                WHERE cabinet_id = ? AND `group` = 'facturation'
                  AND setting_key IN ('default_tva_rate', 'default_ras_rate', 'stamp_enabled', 'stamp_threshold', 'stamp_amount')
            ");
            $stmt->execute([$cabinetId]);
            $rows = $stmt->fetchAll();
            foreach ($rows as $r) {
                $defaults[$r['setting_key']] = $r['setting_value'];
            }
        } catch (Throwable $e) {
            // ignore
        }

        return $defaults;
    }
}
