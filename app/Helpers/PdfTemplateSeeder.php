<?php
/**
 * CabExpert — PdfTemplateSeeder
 *
 * Catalogue des templates système Facture/Devis pour le seeding.
 * Chaque entrée correspond à un fichier de rendu dans Views/templates_renderer/.
 */
class PdfTemplateSeeder
{
    /**
     * Tous les templates système avec leurs métadonnées.
     */
    public static function systemTemplates(): array
    {
        return [
            // === Templates standards (10) ===
            [
                'code' => 'classic',
                'name' => 'Classique',
                'description' => 'Design sobre noir et blanc, lignes fines, idéal pour cabinets traditionnels.',
                'primary_color' => '#1a2d4a',
                'secondary_color' => '#666666',
                'text_color' => '#222222',
                'font_family' => 'DejaVu Sans',
            ],
            [
                'code' => 'modern',
                'name' => 'Moderne',
                'description' => 'Minimaliste avec beaucoup de blanc, typographie aérée et accent bleu nuit.',
                'primary_color' => '#1c4a8a',
                'secondary_color' => '#94a3b8',
                'text_color' => '#1f2937',
                'font_family' => 'DejaVu Sans',
            ],
            [
                'code' => 'corporate',
                'name' => 'Corporate',
                'description' => 'Design professionnel pour grandes entreprises, mise en page structurée.',
                'primary_color' => '#0f3460',
                'secondary_color' => '#16213e',
                'text_color' => '#222222',
                'font_family' => 'DejaVu Sans',
            ],
            [
                'code' => 'gold',
                'name' => 'Gold Premium',
                'description' => 'Touches dorées sur fond clair, pour un rendu haut de gamme.',
                'primary_color' => '#1a2d4a',
                'secondary_color' => '#c9a961',
                'text_color' => '#2a2a2a',
                'font_family' => 'DejaVu Sans',
            ],
            [
                'code' => 'compact',
                'name' => 'Compact',
                'description' => 'Mise en page dense pour factures à nombreuses lignes, gain d\'espace.',
                'primary_color' => '#2c3e50',
                'secondary_color' => '#7f8c8d',
                'text_color' => '#2c3e50',
                'font_family' => 'DejaVu Sans',
            ],
            [
                'code' => 'accent',
                'name' => 'Accent coloré',
                'description' => 'Bandeau coloré en haut, mise en avant des éléments clés.',
                'primary_color' => '#e74c3c',
                'secondary_color' => '#34495e',
                'text_color' => '#2c3e50',
                'font_family' => 'DejaVu Sans',
            ],
            [
                'code' => 'lineart',
                'name' => 'Line Art',
                'description' => 'Design épuré aux lignes fines, esthétique éditoriale.',
                'primary_color' => '#000000',
                'secondary_color' => '#666666',
                'text_color' => '#222222',
                'font_family' => 'DejaVu Sans',
            ],
            [
                'code' => 'official',
                'name' => 'Officiel',
                'description' => 'Style administratif marocain, mentions légales en évidence.',
                'primary_color' => '#006233',
                'secondary_color' => '#c1272d',
                'text_color' => '#000000',
                'font_family' => 'DejaVu Sans',
            ],
            [
                'code' => 'bilingue',
                'name' => 'Bilingue FR/AR',
                'description' => 'Facture en français et arabe, parfaite pour clients marocains formels.',
                'primary_color' => '#1a2d4a',
                'secondary_color' => '#c9a961',
                'text_color' => '#2a2a2a',
                'font_family' => 'DejaVu Sans',
                'bilingual' => 1,
            ],
            [
                'code' => 'avantgarde',
                'name' => 'Avant-Garde',
                'description' => 'Design audacieux, typographie expressive, pour cabinets créatifs.',
                'primary_color' => '#6b46c1',
                'secondary_color' => '#ec4899',
                'text_color' => '#1f2937',
                'font_family' => 'DejaVu Sans',
            ],

            // === Templates premium (6) ===
            [
                'code' => 'premium_corporate_navy',
                'name' => '⭐ Premium Corporate Navy',
                'description' => 'Premium : bleu nuit corporate, finitions soignées.',
                'primary_color' => '#0a1929',
                'secondary_color' => '#b8860b',
                'text_color' => '#1a2027',
                'font_family' => 'DejaVu Sans',
            ],
            [
                'code' => 'premium_corporate_emerald',
                'name' => '⭐ Premium Corporate Emerald',
                'description' => 'Premium : vert émeraude profond, distinction et prestige.',
                'primary_color' => '#064e3b',
                'secondary_color' => '#a16207',
                'text_color' => '#1a2027',
                'font_family' => 'DejaVu Sans',
            ],
            [
                'code' => 'premium_executive_burgundy',
                'name' => '⭐ Premium Executive Burgundy',
                'description' => 'Premium : bordeaux exécutif, élégance classique.',
                'primary_color' => '#7c2d12',
                'secondary_color' => '#92400e',
                'text_color' => '#1c1917',
                'font_family' => 'DejaVu Sans',
            ],
            [
                'code' => 'premium_executive_slate',
                'name' => '⭐ Premium Executive Slate',
                'description' => 'Premium : ardoise sombre, modernité épurée.',
                'primary_color' => '#1e293b',
                'secondary_color' => '#475569',
                'text_color' => '#0f172a',
                'font_family' => 'DejaVu Sans',
            ],
            [
                'code' => 'premium_signature_navy',
                'name' => '⭐ Premium Signature Navy',
                'description' => 'Premium : navy avec touches d\'or, signature exclusive.',
                'primary_color' => '#0c1a3e',
                'secondary_color' => '#d4af37',
                'text_color' => '#0a1320',
                'font_family' => 'DejaVu Sans',
            ],
            [
                'code' => 'premium_signature_charcoal',
                'name' => '⭐ Premium Signature Charcoal',
                'description' => 'Premium : anthracite profond, raffinement minimaliste.',
                'primary_color' => '#1f1f1f',
                'secondary_color' => '#b8860b',
                'text_color' => '#0a0a0a',
                'font_family' => 'DejaVu Sans',
            ],

            // === Templates ACO custom ===
            [
                'code' => 'aco_classic',
                'name' => 'ACO Consulting Classic',
                'description' => 'Template signature ACO Consulting, charte cabinet par défaut.',
                'primary_color' => '#1c4a8a',
                'secondary_color' => '#c9a84c',
                'text_color' => '#222222',
                'font_family' => 'DejaVu Sans',
            ],
        ];
    }

    /**
     * Valeurs communes par défaut pour tous les templates système.
     */
    public static function commonDefaults(): array
    {
        return [
            'header_layout' => 'horizontal',
            'header_text' => '',
            'footer_text' => 'Merci de votre confiance.',
            'legal_mentions' => "TVA non applicable - Art. 293 B du CGI (le cas échéant).\nRC : [à compléter]  -  ICE : [à compléter]  -  Patente : [à compléter]",
            'payment_terms' => "Paiement à réception de facture, sauf accord particulier.\nEn cas de retard, une pénalité de 1,5% par mois sera appliquée conformément à la loi 32-10.",
            'quote_terms' => "Devis valable 30 jours à compter de la date d'émission.\nL'acceptation se fait par retour de ce devis signé avec mention « bon pour accord ».",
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
            'cabinet_id' => 0, // Templates système partagés
        ];
    }

    /**
     * Seed l'ensemble des templates système (cabinet_id=0).
     * Idempotent : ne crée pas de doublons.
     *
     * @return array{created:int, skipped:int, errors:array}
     */
    public static function seedSystemTemplates(): array
    {
        $db = Database::getInstance();
        $defaults = self::commonDefaults();
        $created = 0;
        $skipped = 0;
        $errors = [];

        foreach (self::systemTemplates() as $tpl) {
            // Check si existe déjà
            $stmt = $db->prepare("SELECT id FROM invoice_templates WHERE code = ? AND cabinet_id = 0 LIMIT 1");
            $stmt->execute([$tpl['code']]);
            if ($stmt->fetchColumn()) {
                $skipped++;
                continue;
            }

            // Merge avec les defaults communs
            $row = array_merge($defaults, $tpl);

            // Construire l'INSERT dynamique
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
