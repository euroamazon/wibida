<?php
/**
 * CabExpert — PdfTemplateSeederExperts v3.4
 *
 * Ajoute 10 templates spécifiques aux experts-comptables marocains,
 * segmentés par taille de cabinet + spécialités.
 *
 * Idempotent : peut être ré-exécuté sans dupliquer.
 */
class PdfTemplateSeederExperts
{
    /**
     * Les 10 templates Expert-Comptable.
     */
    public static function expertTemplates(): array
    {
        return [
            // === SOLO (2) ===
            [
                'code' => 'expert_solo_simple',
                'name' => '🧍 Solo Simple',
                'description' => 'Pour expert-comptable solo / auto-entrepreneur. Design minimaliste 1 page, ultra-épuré.',
                'primary_color' => '#1a2d4a',
                'secondary_color' => '#94a3b8',
                'text_color' => '#1f2937',
                'document_title' => "NOTE D'HONORAIRES",
                'document_title_ar' => 'أتعاب',
                'header_tagline' => 'Expert-Comptable agréé',
            ],
            [
                'code' => 'expert_solo_premium',
                'name' => '🧍 Solo Premium',
                'description' => 'Pour expert-comptable solo haut de gamme. Touches dorées sur fond anthracite, distinction et raffinement.',
                'primary_color' => '#1f1f1f',
                'secondary_color' => '#d4af37',
                'text_color' => '#0a0a0a',
                'document_title' => "NOTE D'HONORAIRES",
                'document_title_ar' => 'أتعاب',
                'header_tagline' => 'Cabinet d\'Expertise Comptable',
            ],

            // === PETIT (2) ===
            [
                'code' => 'expert_petit_cabinet',
                'name' => '👥 Petit Cabinet',
                'description' => 'Pour petit cabinet (2-5 personnes). Style convivial, accent or, sobre et professionnel.',
                'primary_color' => '#1c4a8a',
                'secondary_color' => '#c9a961',
                'text_color' => '#222222',
                'document_title' => "NOTE D'HONORAIRES",
                'document_title_ar' => 'أتعاب',
                'header_tagline' => 'Expertise Comptable & Conseil',
            ],
            [
                'code' => 'expert_petit_moderne',
                'name' => '👥 Petit Cabinet Moderne',
                'description' => 'Pour cabinet jeune et dynamique (2-5). Couleurs vives, design contemporain, mise en page punchy.',
                'primary_color' => '#0891b2',
                'secondary_color' => '#7c3aed',
                'text_color' => '#1f2937',
                'document_title' => "NOTE D'HONORAIRES",
                'document_title_ar' => 'أتعاب',
                'header_tagline' => 'Votre partenaire financier nouvelle génération',
            ],

            // === MOYEN (2) ===
            [
                'code' => 'expert_moyen_corporate',
                'name' => '🏢 Moyen Corporate',
                'description' => 'Cabinet moyen (5-15) corporate. Structure rigoureuse, navy professionnel, mention "Membre OECM" en évidence.',
                'primary_color' => '#0a1929',
                'secondary_color' => '#b8860b',
                'text_color' => '#1a2027',
                'document_title' => "NOTE D'HONORAIRES",
                'document_title_ar' => 'أتعاب',
                'header_tagline' => 'Cabinet d\'Expertise Comptable & Audit',
            ],
            [
                'code' => 'expert_moyen_audit',
                'name' => '🏢 Spécialité Audit',
                'description' => 'Cabinet spécialisé audit (5-15). Couleurs gris/blanc neutres, technique et rigoureux.',
                'primary_color' => '#374151',
                'secondary_color' => '#6b7280',
                'text_color' => '#111827',
                'document_title' => "NOTE D'HONORAIRES",
                'document_title_ar' => 'أتعاب',
                'header_tagline' => 'Audit Légal · Contractuel · Conseil',
            ],

            // === GRAND (2) ===
            [
                'code' => 'expert_grand_executif',
                'name' => '🏢🏢 Grand Cabinet Exécutif',
                'description' => 'Grand cabinet premium executive. Bordeaux profond + or, prestige pour clientèle haut de gamme.',
                'primary_color' => '#7c2d12',
                'secondary_color' => '#d4af37',
                'text_color' => '#1c1917',
                'document_title' => "NOTE D'HONORAIRES",
                'document_title_ar' => 'أتعاب',
                'header_tagline' => 'Cabinet d\'Expertise Comptable & Conseil Stratégique',
            ],
            [
                'code' => 'expert_grand_reseau',
                'name' => '🏢🏢 Cabinet Réseau',
                'description' => 'Cabinet réseau multi-bureau. Design moderne luxueux, branding fort, multi-localisations.',
                'primary_color' => '#064e3b',
                'secondary_color' => '#fbbf24',
                'text_color' => '#1a2027',
                'document_title' => "NOTE D'HONORAIRES",
                'document_title_ar' => 'أتعاب',
                'header_tagline' => 'Réseau d\'Experts-Comptables · Conseil & Audit',
            ],

            // === SPÉCIALITÉS (2) ===
            [
                'code' => 'expert_specialise_fiscal',
                'name' => '⚖️ Spécialité Fiscalité',
                'description' => 'Cabinet spécialisé en fiscalité. Mentions juridiques mises en avant, références CGI et loi 32-10.',
                'primary_color' => '#7e22ce',
                'secondary_color' => '#c9a961',
                'text_color' => '#1f2937',
                'document_title' => "NOTE D'HONORAIRES",
                'document_title_ar' => 'أتعاب',
                'header_tagline' => 'Conseil Fiscal · Optimisation · Contentieux',
            ],
            [
                'code' => 'expert_specialise_paie',
                'name' => '👥💼 Spécialité Paie & RH',
                'description' => 'Cabinet spécialisé en paie/RH. CNSS/AMO mis en avant, adapté aux mentions sociales et obligations RH.',
                'primary_color' => '#0e7490',
                'secondary_color' => '#f59e0b',
                'text_color' => '#1f2937',
                'document_title' => "NOTE D'HONORAIRES",
                'document_title_ar' => 'أتعاب',
                'header_tagline' => 'Externalisation Paie · CNSS · AMO · Conseil RH',
            ],
        ];
    }

    /**
     * Valeurs communes par défaut pour les 10 templates Expert.
     */
    public static function commonDefaults(): array
    {
        return [
            'font_family' => 'DejaVu Sans',
            'header_layout' => 'horizontal',
            'header_text' => '',
            'header_mode' => 'logo_and_name',
            'footer_text' => "Membre de l'Ordre des Experts-Comptables du Maroc (OECM)",
            'legal_mentions' => "Cabinet d'expertise comptable inscrit au tableau de l'OECM.\n"
                . "Mention obligatoire (loi 9-88) : ICE, RC, IF, Patente, CNSS du cabinet émetteur.\n"
                . "Pour toute contestation, contactez-nous dans les 8 jours suivant réception.",
            'payment_terms' => "Paiement à 30 jours à compter de la date d'émission (conformément à la loi 32-10).\n"
                . "Pénalité de retard : 1,5% par mois.\n"
                . "Règlement par virement bancaire ou chèque à l'ordre du cabinet.\n"
                . "Référence à indiquer en libellé pour traçabilité.",
            'quote_terms' => "Devis valable 30 jours à compter de la date d'émission.\n"
                . "Acceptation par retour signé avec mention « bon pour accord ».\n"
                . "Les honoraires sont exprimés en MAD hors taxes, sauf mention contraire.",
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
     * Seed les 10 templates Expert. Idempotent.
     */
    public static function seedExpertTemplates(): array
    {
        $db = Database::getInstance();
        $defaults = self::commonDefaults();
        $created = 0;
        $skipped = 0;
        $errors = [];

        foreach (self::expertTemplates() as $tpl) {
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
