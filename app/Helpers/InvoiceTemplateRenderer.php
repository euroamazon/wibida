<?php
/**
 * CabExpert — Moteur de rendu des templates de facture / devis
 *
 * Lit le template choisi par le cabinet (setting invoice_template_code / quote_template_code),
 * charge le HTML correspondant depuis Views/templates_renderer/{code}.php,
 * et l'enrichit avec les couleurs/logo/mentions personnalisés.
 *
 * Usage typique (dans PDFGenerator) :
 *   $html = InvoiceTemplateRenderer::renderInvoice($invoice, $items, $cabinet, $client, $settings);
 *   $html = InvoiceTemplateRenderer::renderQuote($quote, $items, $cabinet, $client, $settings);
 *
 * Si aucun template n'est résolu, fallback sur 'classic'.
 */
class InvoiceTemplateRenderer
{
    public const FALLBACK_CODE = 'classic';

    /** Templates système connus (validation contre injection de codes invalides) */
    public const SYSTEM_CODES = [
        'classic', 'modern', 'corporate', 'gold', 'compact',
        'accent', 'lineart', 'official', 'bilingue', 'avantgarde',
    ];

    /**
     * Override pour le rendu (utilisé en mode preview pour forcer un template précis,
     * indépendamment du setting choisi par le cabinet).
     *
     * Doit être réinitialisé à null après usage via clearForceTemplate().
     *
     * @var array|null
     */
    private static ?array $forcedTemplate = null;

    /**
     * Force un template précis pour le prochain rendu (mode preview).
     * Crucial : sans cet override, la preview affichait toujours le template défaut du cabinet
     * au lieu du template demandé via ?code=...
     */
    public static function forceTemplate(?array $template): void
    {
        self::$forcedTemplate = $template;
    }

    /** Réinitialise l'override (à appeler après usage) */
    public static function clearForcedTemplate(): void
    {
        self::$forcedTemplate = null;
    }

    /**
     * Rend le HTML d'une facture pour mPDF.
     */
    public static function renderInvoice(array $invoice, array $items, array $cabinet, array $client, array $settings = []): string
    {
        $template = self::$forcedTemplate ?? self::resolveTemplate('invoice', (int)($invoice['cabinet_id'] ?? 0));
        return self::render('invoice', $template, $invoice, $items, $cabinet, $client, $settings);
    }

    /**
     * Rend le HTML d'un devis pour mPDF.
     */
    public static function renderQuote(array $quote, array $items, array $cabinet, array $client, array $settings = []): string
    {
        $template = self::$forcedTemplate ?? self::resolveTemplate('quote', (int)($quote['cabinet_id'] ?? 0));
        return self::render('quote', $template, $quote, $items, $cabinet, $client, $settings);
    }

    /**
     * Charge le template choisi pour ce cabinet (facture ou devis), avec fallback.
     *
     * @return array Le row complet de invoice_templates
     */
    public static function resolveTemplate(string $docType, int $cabinetId): array
    {
        $settingKey = $docType === 'quote' ? 'quote_template_code' : 'invoice_template_code';

        // 1. Récupérer le code choisi par le cabinet
        $code = self::FALLBACK_CODE;
        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("SELECT setting_value FROM settings WHERE cabinet_id = ? AND `group` = 'invoicing' AND setting_key = ? LIMIT 1");
            $stmt->execute([$cabinetId, $settingKey]);
            $found = $stmt->fetchColumn();
            if (is_string($found) && $found !== '') {
                $code = $found;
            }
        } catch (Throwable $e) {}

        // 2. Charger le template (priorité au template personnalisé du cabinet)
        $template = self::loadTemplateByCode($code, $cabinetId);
        if ($template === null) {
            $template = self::loadTemplateByCode(self::FALLBACK_CODE, 0);
        }
        if ($template === null) {
            // Fallback ultime : template virtuel en mémoire
            return self::buildVirtualTemplate(self::FALLBACK_CODE);
        }
        return $template;
    }

    /**
     * Charge un template depuis la BDD (cabinet personnalisé d'abord, puis système).
     */
    private static function loadTemplateByCode(string $code, int $cabinetId): ?array
    {
        try {
            $db = Database::getInstance();
            // Priorité au template personnalisé du cabinet
            if ($cabinetId > 0) {
                $stmt = $db->prepare("SELECT * FROM invoice_templates WHERE cabinet_id = ? AND code = ? AND is_active = 1 AND deleted_at IS NULL LIMIT 1");
                $stmt->execute([$cabinetId, $code]);
                $row = $stmt->fetch();
                if ($row) return $row;
            }
            // Sinon template système
            $stmt = $db->prepare("SELECT * FROM invoice_templates WHERE cabinet_id = 0 AND code = ? AND is_system = 1 AND is_active = 1 AND deleted_at IS NULL LIMIT 1");
            $stmt->execute([$code]);
            $row = $stmt->fetch();
            return $row ?: null;
        } catch (Throwable $e) {
            return null;
        }
    }

    /**
     * Construit un template virtuel par défaut (utilisé si la table n'existe pas encore).
     */
    private static function buildVirtualTemplate(string $code): array
    {
        return [
            'id'              => 0,
            'cabinet_id'      => 0,
            'code'            => $code,
            'name'            => 'Classique (fallback)',
            'is_system'       => 1,
            'primary_color'   => '#1a2d4a',
            'secondary_color' => '#c9a961',
            'text_color'      => '#222222',
            'font_family'     => 'helvetica',
            'header_layout'   => 'standard',
            'header_text'     => null,
            'footer_text'     => null,
            'legal_mentions'  => null,
            'payment_terms'   => null,
            'quote_terms'     => null,
            'show_logo'              => 1,
            'show_quantity_column'   => 1,
            'show_unit_column'       => 1,
            'show_discount_column'   => 1,
            'show_tva_column'        => 1,
            'show_amount_in_words'   => 1,
            'show_signature_block'   => 1,
            'show_qr_code'           => 0,
            'bilingual'              => 0,
        ];
    }

    /**
     * Rend le HTML complet d'un document (facture ou devis) avec un template donné.
     *
     * @param string $docType  'invoice' ou 'quote'
     * @param array  $template Row complet de invoice_templates
     */
    private static function render(string $docType, array $template, array $doc, array $items, array $cabinet, array $client, array $settings): string
    {
        // Sécurité : code template doit exister en fichier physique
        $code = $template['code'] ?? self::FALLBACK_CODE;
        $viewPath = APP_PATH . '/Views/templates_renderer/' . $code . '.php';
        if (!file_exists($viewPath)) {
            // Fallback sur classic si le fichier de rendu n'existe pas encore
            $viewPath = APP_PATH . '/Views/templates_renderer/' . self::FALLBACK_CODE . '.php';
        }
        if (!file_exists($viewPath)) {
            // Aucun template installé → fallback sur l'ancien renderer hardcodé du PDFGenerator
            // (compatibilité avec l'avant-installation des templates)
            return self::legacyRender($docType, $doc, $items, $cabinet, $client, $settings);
        }

        // Variables disponibles dans le template :
        //   $doc, $items, $cabinet, $client, $settings, $template, $docType
        ob_start();
        try {
            include $viewPath;
        } catch (Throwable $e) {
            ob_end_clean();
            // Log et fallback
            if (class_exists('ErrorLogger')) {
                try {
                    ErrorLogger::error('Template render failed: ' . $e->getMessage(), [
                        'template_code' => $code,
                        'doc_type'      => $docType,
                        'file'          => $e->getFile(),
                        'line'          => $e->getLine(),
                    ]);
                } catch (Throwable $eLog) {}
            }
            return self::legacyRender($docType, $doc, $items, $cabinet, $client, $settings);
        }
        return (string)ob_get_clean();
    }

    /**
     * Fallback : utilise l'ancien renderer hardcodé de PDFGenerator (compat avant installation).
     */
    private static function legacyRender(string $docType, array $doc, array $items, array $cabinet, array $client, array $settings): string
    {
        if ($docType === 'quote') {
            return PDFGenerator::buildQuoteHtmlLegacy($doc, $items, $cabinet, $client, $settings);
        }
        return PDFGenerator::buildInvoiceHtmlLegacy($doc, $items, $cabinet, $client, $settings);
    }

    /**
     * Liste tous les templates disponibles pour un cabinet (système + perso).
     */
    public static function listForCabinet(int $cabinetId): array
    {
        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("
                SELECT * FROM invoice_templates
                WHERE (cabinet_id = 0 OR cabinet_id = ?)
                  AND is_active = 1 AND deleted_at IS NULL
                ORDER BY is_system DESC, name ASC
            ");
            $stmt->execute([$cabinetId]);
            return $stmt->fetchAll();
        } catch (Throwable $e) {
            return [];
        }
    }

    /**
     * Helper : récupère un template par son ID, avec contrôle d'accès cabinet.
     */
    public static function getById(int $id, int $cabinetId): ?array
    {
        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("SELECT * FROM invoice_templates WHERE id = ? AND (cabinet_id = 0 OR cabinet_id = ?) AND deleted_at IS NULL LIMIT 1");
            $stmt->execute([$id, $cabinetId]);
            $row = $stmt->fetch();
            return $row ?: null;
        } catch (Throwable $e) {
            return null;
        }
    }

    /**
     * Échappe une couleur HEX en sécurité (pour injection en CSS inline).
     */
    public static function safeColor(?string $color, string $default = '#000000'): string
    {
        if (!$color) return $default;
        if (preg_match('/^#[0-9a-fA-F]{6}$/', $color) || preg_match('/^#[0-9a-fA-F]{3}$/', $color)) {
            return $color;
        }
        return $default;
    }
}
