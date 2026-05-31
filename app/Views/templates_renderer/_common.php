<?php
/**
 * CabExpert — Helpers partagés par tous les renderers de templates.
 *
 * Inclus en haut de chaque fichier {code}.php via :
 *   include __DIR__ . '/_common.php';
 *
 * Variables disponibles à l'inclusion :
 *   $doc, $items, $cabinet, $client, $settings, $template, $docType
 *
 * Variables produites par ce helper :
 *   $isQuote, $isAvoir, $docTitle, $docTitleAr, $primaryColor, $secondaryColor,
 *   $textColor, $fontFamily, $logoPath, $logoTag, $totalsBlock, $itemsRows,
 *   $cabinetBlock, $clientBlock, $legalMentions, $footerText
 *
 *   v3.2 ─ Nouvelles variables :
 *     $headerMode        : 'logo_and_name' | 'logo_only' | 'name_only' | 'none'
 *     $tagline           : slogan personnalisable (ex: "Expertise comptable")
 *     $showLogoInHeader  : bool — afficher le logo dans le header
 *     $showCabinetName   : bool — afficher le nom du cabinet
 *     $showTagline       : bool — afficher le slogan
 */

// ===== Helpers locaux =====
if (!function_exists('e')) { function e($s) { return htmlspecialchars((string)($s ?? ''), ENT_QUOTES, 'UTF-8'); } }

// Constantes du document
$isQuote = ($docType ?? 'invoice') === 'quote';
$isAvoir = !$isQuote && (($doc['type'] ?? 'facture') === 'avoir');

// ===== Titres par défaut =====
if ($isQuote)      { $docTitle = 'DEVIS';  $docTitleAr = 'عرض سعر'; }
elseif ($isAvoir)  { $docTitle = 'AVOIR';  $docTitleAr = 'إشعار دائن'; }
else               { $docTitle = 'FACTURE'; $docTitleAr = 'فاتورة'; }

// ===== Override par template (v3.3) =====
// Permet de remplacer "FACTURE" par "NOTE D'HONORAIRES", "ÉTAT D'HONORAIRES", etc.
// 3 niveaux de priorité :
//   1. Override dans le template (priorité haute)
//   2. Defaut par type de document (FACTURE/DEVIS/AVOIR)
//
// Les champs override existent uniquement pour les factures (pas pour les devis/avoirs
// qui sont toujours appelés DEVIS/AVOIR, terminologie standard).
if (!$isQuote && !$isAvoir) {
    if (!empty($template['document_title'])) {
        $docTitle = trim((string)$template['document_title']);
    }
    if (!empty($template['document_title_ar'])) {
        $docTitleAr = trim((string)$template['document_title_ar']);
    }
}

// Personnalisation
$primaryColor   = InvoiceTemplateRenderer::safeColor($template['primary_color']   ?? null, '#155059');
$secondaryColor = InvoiceTemplateRenderer::safeColor($template['secondary_color'] ?? null, '#e0a82e');
$textColor      = InvoiceTemplateRenderer::safeColor($template['text_color']      ?? null, '#16282b');
$fontFamily     = preg_match('/^[a-zA-Z0-9_-]+$/', (string)($template['font_family'] ?? '')) ? $template['font_family'] : 'helvetica';

// Logo cabinet (chemin physique pour mPDF)
$logoPath = '';
$logoTag = '';
$logoFilename = $cabinet['logo'] ?? null; // Colonne réelle de la table cabinets

// ===== Header mode & tagline (v3.2) =====
// Modes : 'logo_and_name' (défaut), 'logo_only', 'name_only', 'none'
$headerMode = $template['header_mode'] ?? 'logo_and_name';
if (!in_array($headerMode, ['logo_and_name', 'logo_only', 'name_only', 'none'], true)) {
    $headerMode = 'logo_and_name';
}

// Tagline (slogan) personnalisable par template
$tagline = $template['header_tagline'] ?? 'Expertise comptable';

// Calculer les flags d'affichage
$showLogoInHeader = in_array($headerMode, ['logo_and_name', 'logo_only'], true) && !empty($template['show_logo']);
$showCabinetName  = in_array($headerMode, ['logo_and_name', 'name_only'], true);
$showTagline      = $showCabinetName && !empty($tagline); // tagline seulement si nom affiché

// Charger le logo si nécessaire — chemin physique pour mPDF, URL HTTP pour aperçu HTML
if ($showLogoInHeader && !empty($logoFilename)) {
    // Détecter le contexte : aperçu HTML vs génération PDF
    // L'aperçu HTML est servi par PdfTemplatesController::preview()
    // La génération PDF passe par mPDF (qui n'envoie pas de headers HTTP HTML)
    $isHtmlPreview = (defined('PDF_RENDER_MODE') && PDF_RENDER_MODE === 'preview')
                  || (isset($_SERVER['REQUEST_URI']) && strpos($_SERVER['REQUEST_URI'], '/parametrage/templates/preview') !== false);

    if (class_exists('LogoUploader')) {
        if ($isHtmlPreview && method_exists('LogoUploader', 'url')) {
            // Mode aperçu navigateur : URL HTTP relative
            $logoPath = LogoUploader::url($logoFilename) ?? '';
        } else {
            // Mode PDF (mPDF) : chemin filesystem absolu
            $logoPath = LogoUploader::physicalPath($logoFilename) ?? '';
        }
    } else {
        // Fallback ancien code
        $candidate = $logoFilename;
        if ($isHtmlPreview) {
            // URL relative pour le navigateur
            $logoPath = '/uploads/logos/' . basename($logoFilename);
        } else {
            if (strpos($candidate, '/') !== 0 && !preg_match('/^https?:/', $candidate)) {
                $candidate = ROOT_PATH . '/public/uploads/logos/' . basename($candidate);
            } elseif (strpos($candidate, '/uploads/') === 0) {
                $candidate = ROOT_PATH . '/public' . $candidate;
            }
            $logoPath = file_exists($candidate) ? $candidate : '';
        }
    }
    if ($logoPath) {
        $logoTag = '<img src="' . e($logoPath) . '" alt="logo" style="max-height:60px;max-width:200px;">';
    }
}

// ===== Bloc cabinet (émetteur) =====
$cabinetBlock = '<strong>' . e($cabinet['name'] ?? '') . '</strong><br>';
if (!empty($cabinet['address'])) $cabinetBlock .= e($cabinet['address']) . '<br>';
if (!empty($cabinet['city']))    $cabinetBlock .= e($cabinet['city']) . '<br>';
if (!empty($cabinet['phone']))   $cabinetBlock .= 'Tél : ' . e($cabinet['phone']) . '<br>';
if (!empty($cabinet['email']))   $cabinetBlock .= 'Email : ' . e($cabinet['email']) . '<br>';

// ===== Bloc client (destinataire) =====
$clientBlock = '<strong>' . e($client['name'] ?? '') . '</strong><br>';
if (!empty($client['address'])) $clientBlock .= e($client['address']) . '<br>';
if (!empty($client['city']))    $clientBlock .= e($client['city']) . '<br>';
if (!empty($client['ice']))     $clientBlock .= 'ICE : ' . e($client['ice']) . '<br>';
if (!empty($client['rc']))      $clientBlock .= 'RC : '  . e($client['rc'])  . '<br>';
if (!empty($client['if']))      $clientBlock .= 'IF : '  . e($client['if'])  . '<br>';
if (!empty($client['patente'])) $clientBlock .= 'Patente : ' . e($client['patente']) . '<br>';

// ===== Mentions légales (cabinet émetteur) =====
$legalMentions = '';
if (!empty($template['legal_mentions'])) {
    // Mentions personnalisées (peuvent inclure des variables {ICE} {RC} {IF})
    $legalMentions = $template['legal_mentions'];
    $legalMentions = str_replace(
        ['{ICE}', '{RC}', '{IF}', '{PATENTE}', '{CNSS}', '{CABINET_NAME}'],
        [e($cabinet['ice'] ?? ''), e($cabinet['rc'] ?? ''), e($cabinet['if'] ?? ''),
         e($cabinet['patente'] ?? ''), e($cabinet['cnss'] ?? ''), e($cabinet['name'] ?? '')],
        $legalMentions
    );
} else {
    // Mentions par défaut (extraites des champs du cabinet)
    $bits = [];
    if (!empty($cabinet['ice']))     $bits[] = 'ICE : '     . e($cabinet['ice']);
    if (!empty($cabinet['rc']))      $bits[] = 'RC : '      . e($cabinet['rc']);
    if (!empty($cabinet['if']))      $bits[] = 'IF : '      . e($cabinet['if']);
    if (!empty($cabinet['patente'])) $bits[] = 'Patente : ' . e($cabinet['patente']);
    if (!empty($cabinet['cnss']))    $bits[] = 'CNSS : '    . e($cabinet['cnss']);
    $legalMentions = implode(' &nbsp;·&nbsp; ', $bits);
}

// ===== Lignes du tableau =====
$showQty   = !empty($template['show_quantity_column']);
$showUnit  = !empty($template['show_unit_column']);
$showDisc  = !empty($template['show_discount_column']);
$showTva   = !empty($template['show_tva_column']);

$itemsRows = '';
$totalHt = 0; $totalTva = 0; $totalRemise = 0;
foreach (($items ?? []) as $i => $item) {
    $qty   = (float)($item['quantity'] ?? 1);
    $unit  = (float)($item['unit_price'] ?? 0);
    $remise= (float)($item['discount'] ?? 0);
    $tva   = (float)($item['tva_rate'] ?? 20);
    $sousTotal = $qty * $unit;
    $apresRemise = $sousTotal - $remise;
    $tvaAmount = $apresRemise * ($tva / 100);

    $totalHt     += $apresRemise;
    $totalTva    += $tvaAmount;
    $totalRemise += $remise;

    $itemsRows .= '<tr>';
    $itemsRows .= '<td style="padding:8px;border-bottom:1px solid #eee;">' . e($item['description'] ?? '') . '</td>';
    if ($showQty)  { $itemsRows .= '<td style="padding:8px;text-align:center;border-bottom:1px solid #eee;">' . number_format($qty, 2, ',', ' ') . '</td>'; }
    if ($showUnit) { $itemsRows .= '<td style="padding:8px;text-align:right;border-bottom:1px solid #eee;">' . formatMoney($unit) . '</td>'; }
    if ($showDisc) { $itemsRows .= '<td style="padding:8px;text-align:right;border-bottom:1px solid #eee;">' . ($remise > 0 ? formatMoney($remise) : '-') . '</td>'; }
    if ($showTva)  { $itemsRows .= '<td style="padding:8px;text-align:center;border-bottom:1px solid #eee;">' . number_format($tva, 0) . '%</td>'; }
    $itemsRows .= '<td style="padding:8px;text-align:right;border-bottom:1px solid #eee;font-weight:600;">' . formatMoney($apresRemise) . '</td>';
    $itemsRows .= '</tr>';
}
$colCount = 2 + (int)$showQty + (int)$showUnit + (int)$showDisc + (int)$showTva;

// ===== Totaux =====
$ttc = (float)($doc['total_ttc'] ?? ($totalHt + $totalTva));
$timbre = (float)($doc['stamp_amount'] ?? 0);
$ras    = (float)($doc['ras_amount'] ?? 0);
$net    = $ttc + $timbre - $ras;

// ===== Footer / texte libre =====
$footerText = $template['footer_text'] ?? '';
if (empty($footerText)) {
    if ($isQuote) {
        $footerText = $template['quote_terms'] ?? 'Devis valable 30 jours. Bon pour accord après signature du client.';
    } else {
        $footerText = $template['payment_terms'] ?? '';
        if (empty($footerText) && !empty($settings['payment_terms'])) {
            $footerText = $settings['payment_terms'];
        }
    }
}

// ===== Numéro et dates =====
$docRef = e($doc['ref'] ?? '');
$docDate = formatDate($doc['date_emission'] ?? $doc['date_creation'] ?? null);
$docDueLabel = $isQuote ? 'Validité' : 'Échéance';
$docDueDate = $isQuote
    ? formatDate($doc['date_validite'] ?? null)
    : formatDate($doc['date_echeance'] ?? null);

// Watermark BROUILLON (factures non verrouillées)
$showWatermark = !$isQuote && in_array(($doc['status'] ?? ''), ['brouillon', 'draft'], true);
$watermarkHtml = $showWatermark
    ? '<div style="position:fixed;top:40%;left:50%;transform:translate(-50%,-50%) rotate(-30deg);font-size:80pt;color:rgba(200,0,0,0.12);font-weight:bold;z-index:-1;">BROUILLON</div>'
    : '';
