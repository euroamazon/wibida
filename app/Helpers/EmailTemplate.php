<?php
/**
 * CabExpert — Moteur de templates email avec variables.
 *
 * Variables supportées :
 *   {{client.name}}, {{client.email}}, {{client.address}}
 *   {{invoice.ref}}, {{invoice.total_net}}, {{invoice.total_ttc}}, {{invoice.date_emission}}, {{invoice.date_echeance}}
 *   {{quote.ref}}, {{quote.total_ttc}}, {{quote.date_validite}}
 *   {{cabinet.name}}, {{cabinet.email}}, {{cabinet.phone}}, {{cabinet.address}}
 *   {{pdf_link}}    Lien direct PDF (avec tracking si activé)
 *   {{user.first_name}}, {{user.last_name}}  (utilisateur expéditeur)
 *   {{date_today}}  Date du jour
 */
class EmailTemplate
{
    /**
     * Charge un template depuis la BDD.
     *
     * @return array|null  ['subject' => ..., 'body' => ...] ou null si introuvable
     */
    public static function load(int $cabinetId, string $type): ?array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT subject, body, is_active FROM email_templates
            WHERE cabinet_id = ? AND type = ? AND is_active = 1 LIMIT 1");
        $stmt->execute([$cabinetId, $type]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Remplit les variables d'un template avec les données fournies.
     *
     * @param string $template  Texte avec {{variables}}
     * @param array  $data      ['client' => [...], 'invoice' => [...], 'cabinet' => [...], etc.]
     * @return string
     */
    public static function render(string $template, array $data): string
    {
        $variables = self::flattenData($data);

        // Remplacer toutes les {{key.subkey}} ou {{key}}
        $rendered = preg_replace_callback(
            '/\{\{\s*([a-zA-Z_][a-zA-Z0-9_.]*)\s*\}\}/',
            function ($m) use ($variables) {
                $key = $m[1];
                return $variables[$key] ?? $m[0]; // garde la variable telle quelle si introuvable
            },
            $template
        );

        return $rendered;
    }

    /**
     * Aplatit un tableau imbriqué en clés plates avec point.
     * Ex: ['client' => ['name' => 'X']] → ['client.name' => 'X']
     */
    private static function flattenData(array $data, string $prefix = ''): array
    {
        $result = [];
        foreach ($data as $key => $value) {
            $fullKey = $prefix === '' ? $key : "$prefix.$key";
            if (is_array($value)) {
                $result += self::flattenData($value, $fullKey);
            } elseif (is_scalar($value) || $value === null) {
                $result[$fullKey] = $value === null ? '' : (string)$value;
            }
        }
        return $result;
    }

    /**
     * Helper qui prépare automatiquement le contexte standard depuis BDD.
     *
     * @param int    $cabinetId
     * @param array  $invoice    OU $quote (selon $type)
     * @param string $type       'invoice' | 'quote'
     * @param string $pdfLink    URL du PDF (avec tracking si activé)
     * @return array
     */
    public static function buildContext(int $cabinetId, array $document, string $type, string $pdfLink = ''): array
    {
        $db = Database::getInstance();

        // Cabinet
        $stmt = $db->prepare("SELECT * FROM cabinets WHERE id = ?");
        $stmt->execute([$cabinetId]);
        $cabinet = $stmt->fetch() ?: [];

        // Client
        $client = [];
        if (!empty($document['client_id'])) {
            $stmt = $db->prepare("SELECT * FROM clients WHERE id = ? AND cabinet_id = ?");
            $stmt->execute([$document['client_id'], $cabinetId]);
            $client = $stmt->fetch() ?: [];
        }

        // User actuel
        $user = [];
        if (function_exists('currentUser')) {
            $current = currentUser();
            if ($current) {
                $user = [
                    'first_name' => $current['first_name'] ?? '',
                    'last_name'  => $current['last_name'] ?? '',
                    'email'      => $current['email'] ?? '',
                ];
            }
        }

        // Format des montants pour affichage
        $invoiceFmt = self::formatDocument($document, $type);

        $context = [
            'cabinet'    => [
                'name'    => $cabinet['name'] ?? '',
                'email'   => $cabinet['email'] ?? '',
                'phone'   => $cabinet['phone'] ?? '',
                'address' => $cabinet['address'] ?? '',
                'city'    => $cabinet['city'] ?? '',
                'ice'     => $cabinet['ice'] ?? '',
                'rc'      => $cabinet['rc'] ?? '',
            ],
            'client'     => [
                'name'    => $client['name'] ?? '',
                'email'   => $client['email'] ?? '',
                'phone'   => $client['phone'] ?? '',
                'address' => $client['address'] ?? '',
                'ice'     => $client['ice'] ?? '',
            ],
            'user'       => $user,
            'pdf_link'   => $pdfLink,
            'date_today' => date('d/m/Y'),
        ];

        if ($type === 'invoice') {
            $context['invoice'] = $invoiceFmt;
        } elseif ($type === 'quote') {
            $context['quote'] = $invoiceFmt;
        }

        return $context;
    }

    /**
     * Formate un document (facture/devis) pour usage dans templates.
     */
    private static function formatDocument(array $doc, string $type): array
    {
        $formatted = [
            'ref'             => $doc['ref'] ?? '',
            'date_emission'   => self::formatDate($doc['date_emission'] ?? null),
            'subtotal_ht'     => self::formatMoney($doc['subtotal_ht'] ?? 0, $doc['currency'] ?? 'MAD'),
            'tva_amount'      => self::formatMoney($doc['tva_amount'] ?? 0, $doc['currency'] ?? 'MAD'),
            'total_ttc'       => self::formatMoney($doc['total_ttc'] ?? 0, $doc['currency'] ?? 'MAD'),
            'currency'        => $doc['currency'] ?? 'MAD',
            'object_text'     => $doc['object_text'] ?? '',
            'notes'           => $doc['notes'] ?? '',
        ];

        if ($type === 'invoice') {
            $formatted['date_echeance'] = self::formatDate($doc['date_echeance'] ?? null);
            $formatted['total_net'] = self::formatMoney($doc['total_net'] ?? $doc['total_ttc'] ?? 0, $doc['currency'] ?? 'MAD');
            $formatted['amount_paid'] = self::formatMoney($doc['amount_paid'] ?? 0, $doc['currency'] ?? 'MAD');
            $formatted['amount_remaining'] = self::formatMoney(
                ((float)($doc['total_net'] ?? $doc['total_ttc'] ?? 0)) - ((float)($doc['amount_paid'] ?? 0)),
                $doc['currency'] ?? 'MAD'
            );
            $formatted['status'] = self::statusLabel($doc['status'] ?? 'brouillon');
        } elseif ($type === 'quote') {
            $formatted['date_validite'] = self::formatDate($doc['date_validite'] ?? null);
        }

        return $formatted;
    }

    private static function formatDate(?string $date): string
    {
        if (!$date) return '';
        $ts = strtotime($date);
        return $ts ? date('d/m/Y', $ts) : '';
    }

    private static function formatMoney(float $amount, string $currency = 'MAD'): string
    {
        return number_format($amount, 2, ',', ' ') . ' ' . $currency;
    }

    private static function statusLabel(string $status): string
    {
        $labels = [
            'brouillon' => 'Brouillon',
            'envoyee'   => 'Envoyée',
            'payee'     => 'Payée',
            'partielle' => 'Paiement partiel',
            'impayee'   => 'Impayée',
            'annulee'   => 'Annulée',
        ];
        return $labels[$status] ?? $status;
    }

    /**
     * Liste des variables disponibles pour aide UI.
     */
    public static function getAvailableVariables(): array
    {
        return [
            'Cabinet (émetteur)' => [
                '{{cabinet.name}}'    => 'Nom du cabinet',
                '{{cabinet.email}}'   => 'Email du cabinet',
                '{{cabinet.phone}}'   => 'Téléphone',
                '{{cabinet.address}}' => 'Adresse',
                '{{cabinet.city}}'    => 'Ville',
                '{{cabinet.ice}}'     => 'ICE',
            ],
            'Client (destinataire)' => [
                '{{client.name}}'    => 'Nom du client',
                '{{client.email}}'   => 'Email du client',
                '{{client.phone}}'   => 'Téléphone',
                '{{client.address}}' => 'Adresse',
                '{{client.ice}}'     => 'ICE du client',
            ],
            'Facture' => [
                '{{invoice.ref}}'             => 'Référence (FAC-2026-00001)',
                '{{invoice.date_emission}}'   => 'Date d\'émission',
                '{{invoice.date_echeance}}'   => 'Date d\'échéance',
                '{{invoice.total_ttc}}'       => 'Total TTC',
                '{{invoice.total_net}}'       => 'Net à payer (après RAS/timbre)',
                '{{invoice.amount_paid}}'     => 'Montant déjà payé',
                '{{invoice.amount_remaining}}' => 'Reste à payer',
                '{{invoice.status}}'          => 'Statut',
                '{{invoice.object_text}}'     => 'Objet',
            ],
            'Devis' => [
                '{{quote.ref}}'           => 'Référence (DEV-2026-00001)',
                '{{quote.date_emission}}' => 'Date d\'émission',
                '{{quote.date_validite}}' => 'Date de validité',
                '{{quote.total_ttc}}'     => 'Total TTC',
                '{{quote.object_text}}'   => 'Objet',
            ],
            'Système' => [
                '{{pdf_link}}'        => 'Lien direct vers le PDF (tracké)',
                '{{date_today}}'      => 'Date du jour (format JJ/MM/AAAA)',
                '{{user.first_name}}' => 'Prénom de l\'expéditeur',
                '{{user.last_name}}'  => 'Nom de l\'expéditeur',
                '{{user.email}}'      => 'Email de l\'expéditeur',
            ],
        ];
    }
}
