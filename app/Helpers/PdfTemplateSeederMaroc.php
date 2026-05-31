<?php
/**
 * CabExpert — PdfTemplateSeeder v3.3
 *
 * Ajoute 3 nouveaux templates spécifiques au Maroc :
 *   - maroc_expert : Note d'honoraires (experts-comptables OECM)
 *   - maroc_administratif : Style officiel bilingue FR/AR
 *   - maroc_societe_moderne : PME/SARL modernes
 *
 * Idempotent : peut être ré-exécuté sans dupliquer.
 */
class PdfTemplateSeederMaroc
{
    /**
     * Liste des nouveaux templates à seeder (v3.3).
     */
    public static function newMarocTemplates(): array
    {
        return [
            [
                'code' => 'maroc_expert',
                'name' => '🇲🇦 Maroc Expert-Comptable',
                'description' => 'Note d\'honoraires pour experts-comptables marocains (OECM). Mise en page sobre bleu/or, mentions légales complètes, ICE/RC/IF/Patente bien visibles.',
                'primary_color' => '#1a2d4a',
                'secondary_color' => '#c9a961',
                'text_color' => '#222222',
                'font_family' => 'DejaVu Sans',
                'document_title' => "NOTE D'HONORAIRES",
                'document_title_ar' => 'أتعاب',
                'header_mode' => 'logo_and_name',
                'header_tagline' => 'Expert-Comptable agréé',
            ],
            [
                'code' => 'maroc_administratif',
                'name' => '🇲🇦 Maroc Administratif',
                'description' => 'Style officiel marocain bilingue FR/AR pour administrations, marchés publics et institutionnels. Couleurs sobres, mentions légales en évidence.',
                'primary_color' => '#1a2d4a',
                'secondary_color' => '#006233',
                'text_color' => '#000000',
                'font_family' => 'DejaVu Sans',
                'document_title' => 'FACTURE',
                'document_title_ar' => 'فاتورة',
                'header_mode' => 'logo_and_name',
                'header_tagline' => 'Expertise comptable & Conseil fiscal',
                'bilingual' => 1,
            ],
            [
                'code' => 'maroc_societe_moderne',
                'name' => '🇲🇦 Maroc Société Moderne',
                'description' => 'Design contemporain pour PME/SARL marocaines. Mise en avant ICE/IF, conditions loi 32-10 incluses.',
                'primary_color' => '#1c4a8a',
                'secondary_color' => '#0891b2',
                'text_color' => '#1f2937',
                'font_family' => 'DejaVu Sans',
                'document_title' => 'FACTURE',
                'document_title_ar' => 'فاتورة',
                'header_mode' => 'logo_and_name',
                'header_tagline' => 'Votre partenaire financier',
            ],
        ];
    }

    /**
     * Valeurs communes par défaut.
     */
    public static function commonDefaults(): array
    {
        return [
            'header_layout' => 'horizontal',
            'header_text' => '',
            'footer_text' => 'Merci de votre confiance.',
            'legal_mentions' => "Conformément à la loi marocaine, cette facture est soumise aux mentions obligatoires :\nICE, RC, IF, Patente et CNSS du cabinet émetteur.\nPour toute contestation, contactez-nous dans les 8 jours suivant la réception.",
            'payment_terms' => "Paiement à 30 jours à compter de la date d'émission (conformément à la loi 32-10).\nEn cas de retard, une pénalité de 1,5% par mois sera appliquée.\nRèglement par virement bancaire ou chèque à l'ordre du cabinet.",
            'quote_terms' => "Devis valable 30 jours à compter de la date d'émission.\nL'acceptation se fait par retour de ce devis signé avec mention « bon pour accord ».\nLes prix sont exprimés en MAD HT.",
            'show_logo' => 1,
            'show_quantity_column' => 1,
            'show_unit_column' => 1,
            'show_discount_column' => 1,
            'show_tva_column' => 1,
            'show_amount_in_words' => 1,
            'show_signature_block' => 1,
            'show_qr_code' => 0,
            'bilingual' => 0,
            'is_system' => 1,
            'is_active' => 1,
            'cabinet_id' => 0,
        ];
    }

    /**
     * Seed uniquement les nouveaux templates Maroc.
     */
    public static function seedMarocTemplates(): array
    {
        $db = Database::getInstance();
        $defaults = self::commonDefaults();
        $created = 0;
        $skipped = 0;
        $errors = [];

        foreach (self::newMarocTemplates() as $tpl) {
            // Check si existe déjà
            $stmt = $db->prepare("SELECT id FROM invoice_templates WHERE code = ? AND cabinet_id = 0 LIMIT 1");
            $stmt->execute([$tpl['code']]);
            if ($stmt->fetchColumn()) {
                $skipped++;
                continue;
            }

            $row = array_merge($defaults, $tpl);

            $cols = array_keys($row);
            $placeholders = array_fill(0, count($cols), '?');
            $sql = "INSERT INTO invoice_templates (`" . implode("`,`", $cols) . "`, created_at) VALUES (" . implode(',', $placeholders) . ", NOW())";

            try {
                $stmt = $db->prepare($sql);
                $stmt->execute(array_values($row));
                $created++;
            } catch (Exception $e) {
                $errors[] = "{$tpl['code']} : " . $e->getMessage();
            }
        }

        return ['created' => $created, 'skipped' => $skipped, 'errors' => $errors];
    }
}
