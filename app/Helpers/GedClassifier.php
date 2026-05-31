<?php
/**
 * GedClassifier — Cerveau de la GED intelligente.
 *
 * Pipeline de classement d'un document :
 *   1. Règles sur le nom de fichier (instantané, gratuit)
 *   2. Détection de doublon (hash SHA-256)
 *   3. Classement IA (Claude) : type, volet, client, période, données clés
 *   4. Fusion : on combine règles + IA en suggestions validables
 *
 * Réutilise la configuration IA de AiExtractor (clé API, modèle).
 */
class GedClassifier
{
    private const API_URL = 'https://api.anthropic.com/v1/messages';
    private const API_VERSION = '2023-06-01';
    private const TIMEOUT = 60;
    private const MAX_FILE_SIZE = 20971520; // 20 MB

    /** Types de documents reconnus (clé => libellé + volet par défaut). */
    public const DOC_TYPES = [
        'facture_vente'       => ['label' => 'Facture de vente',        'volet' => 'tva',       'icon' => '&#129534;'],
        'facture_achat'       => ['label' => 'Facture d\'achat',        'volet' => 'tva',       'icon' => '&#128722;'],
        'devis'               => ['label' => 'Devis',                   'volet' => 'autre',     'icon' => '&#128203;'],
        'bon_commande'        => ['label' => 'Bon de commande',         'volet' => 'autre',     'icon' => '&#128203;'],
        'bon_livraison'       => ['label' => 'Bon de livraison',        'volet' => 'autre',     'icon' => '&#128230;'],
        'releve_bancaire'     => ['label' => 'Relevé bancaire',         'volet' => 'tva',       'icon' => '&#127974;'],
        'etat_caisse'         => ['label' => 'État de caisse',          'volet' => 'tva',       'icon' => '&#128181;'],
        'bulletin_paie'       => ['label' => 'Bulletin de paie',        'volet' => 'social',    'icon' => '&#128183;'],
        'declaration_cnss'    => ['label' => 'Déclaration CNSS',        'volet' => 'social',    'icon' => '&#127973;'],
        'declaration_tva'     => ['label' => 'Déclaration TVA',         'volet' => 'fiscal',    'icon' => '&#128202;'],
        'declaration_is'      => ['label' => 'Déclaration IS',          'volet' => 'fiscal',    'icon' => '&#128202;'],
        'declaration_ir'      => ['label' => 'Déclaration IR',          'volet' => 'fiscal',    'icon' => '&#128202;'],
        'liasse_fiscale'      => ['label' => 'Liasse fiscale',          'volet' => 'bilan',     'icon' => '&#128209;'],
        'bilan'               => ['label' => 'Bilan / États de synthèse','volet' => 'bilan',    'icon' => '&#128200;'],
        'contrat'             => ['label' => 'Contrat',                 'volet' => 'juridique', 'icon' => '&#128196;'],
        'statuts'             => ['label' => 'Statuts / PV',            'volet' => 'juridique', 'icon' => '&#127963;'],
        'attestation'         => ['label' => 'Attestation',            'volet' => 'autre',     'icon' => '&#128203;'],
        'courrier'            => ['label' => 'Courrier / Correspondance','volet' => 'autre',    'icon' => '&#9993;'],
        'autre'               => ['label' => 'Autre document',          'volet' => 'autre',     'icon' => '&#128196;'],
    ];

    /**
     * Classe un document. Retourne un tableau de suggestions.
     *
     * @param string   $filePath   Chemin absolu du fichier
     * @param string   $originalName Nom original (pour les règles)
     * @param int      $cabinetId
     * @param bool     $useAi       Active l'analyse IA (sinon règles seules)
     * @return array
     */
    public static function classify(string $filePath, string $originalName, int $cabinetId, bool $useAi = true): array
    {
        $result = [
            'detected_type'   => null,
            'detected_volet'  => null,
            'category_code'   => null,
            'client_id'       => null,
            'client_name'     => null,
            'dossier_id'      => null,
            'period_year'     => null,
            'period_month'    => null,
            'extracted'       => [],   // montant, date, reference, tiers, ice
            'confidence'      => 0,
            'method'          => 'rules',
            'duplicate_of'    => null,
            'file_hash'       => null,
            'notes'           => '',
            'cost_eur'        => 0,
            'tokens_in'       => 0,
            'tokens_out'      => 0,
        ];

        // ---- 0) Hash + détection doublon ----
        if (is_file($filePath)) {
            $hash = @hash_file('sha256', $filePath);
            if ($hash) {
                $result['file_hash'] = $hash;
                $dup = self::findDuplicate($hash, $cabinetId);
                if ($dup) {
                    $result['duplicate_of'] = $dup;
                    $result['notes'] = 'Document identique déjà présent (doublon).';
                }
            }
        }

        // ---- 1) Règles sur le nom de fichier ----
        $rules = self::applyFilenameRules($originalName);
        $result = array_merge($result, array_filter($rules, fn($v) => $v !== null));
        if (!empty($rules['detected_type'])) {
            $result['confidence'] = 55; // règles seules = confiance moyenne
        }

        // Détection client par nom de fichier (matching sur les clients du cabinet)
        $clientGuess = self::guessClientFromName($originalName, $cabinetId);
        if ($clientGuess) {
            $result['client_id']   = $clientGuess['id'];
            $result['client_name'] = $clientGuess['name'];
            $result['dossier_id']  = $clientGuess['dossier_id'] ?? null;
        }

        // Période par nom de fichier
        $period = self::guessPeriodFromName($originalName);
        if ($period['year'])  $result['period_year']  = $period['year'];
        if ($period['month']) $result['period_month'] = $period['month'];

        // ---- 2) IA (si activée et fichier analysable) ----
        if ($useAi && self::aiEnabled()) {
            $ai = self::classifyWithAi($filePath, $cabinetId);
            if ($ai['success']) {
                // L'IA prime sur les règles si sa confiance est correcte
                if (!empty($ai['detected_type']))  $result['detected_type']  = $ai['detected_type'];
                if (!empty($ai['detected_volet'])) $result['detected_volet'] = $ai['detected_volet'];
                if (!empty($ai['period_year']))    $result['period_year']    = $ai['period_year'];
                if (!empty($ai['period_month']))   $result['period_month']   = $ai['period_month'];
                if (!empty($ai['extracted']))      $result['extracted']      = $ai['extracted'];

                // Client : si l'IA propose un nom, tenter un matching
                if (!empty($ai['client_name']) && empty($result['client_id'])) {
                    $match = self::matchClientByName($ai['client_name'], $cabinetId);
                    if ($match) {
                        $result['client_id']   = $match['id'];
                        $result['client_name'] = $match['name'];
                        $result['dossier_id']  = $match['dossier_id'] ?? null;
                    } else {
                        $result['client_name'] = $ai['client_name'];
                    }
                }

                $result['confidence'] = max($result['confidence'], (int)$ai['confidence']);
                $result['method']     = 'ai';
                $result['notes']      = trim($result['notes'] . ' ' . ($ai['notes'] ?? ''));
                $result['cost_eur']   = $ai['cost_eur'] ?? 0;
                $result['tokens_in']  = $ai['tokens_in'] ?? 0;
                $result['tokens_out'] = $ai['tokens_out'] ?? 0;
            } else {
                $result['notes'] = trim($result['notes'] . ' [IA indisponible: ' . ($ai['error'] ?? '') . ']');
            }
        }

        // ---- 3) Déduire le volet depuis le type si manquant ----
        if (empty($result['detected_volet']) && !empty($result['detected_type'])) {
            $result['detected_volet'] = self::DOC_TYPES[$result['detected_type']]['volet'] ?? 'autre';
        }

        // ---- 4) Mapper vers une catégorie existante du cabinet ----
        if (!empty($result['detected_volet'])) {
            $cat = self::mapToCategory($result['detected_type'], $result['detected_volet'], $cabinetId);
            if ($cat) $result['category_code'] = $cat;
        }

        return $result;
    }

    /** Règles de détection par mots-clés dans le nom de fichier. */
    private static function applyFilenameRules(string $name): array
    {
        $n = mb_strtolower($name);
        $out = ['detected_type' => null, 'detected_volet' => null];

        $map = [
            'devis'            => ['devis', 'quote', 'quotation', 'proforma', 'pro forma', 'pro-forma'],
            'bon_commande'     => ['bon de commande', 'bon_commande', 'bdc', 'purchase order'],
            'bon_livraison'    => ['bon de livraison', 'bon_livraison', 'bl ', 'delivery note'],
            'facture_vente'    => ['facture vente', 'fact_vente', 'fv ', 'facture-vente', 'invoice'],
            'facture_achat'    => ['facture achat', 'fact_achat', 'fa ', 'facture-achat', 'achat', 'fournisseur'],
            'releve_bancaire'  => ['releve', 'relevé', 'bank', 'banque', 'extrait de compte', 'statement'],
            'bulletin_paie'    => ['bulletin', 'paie', 'salaire', 'payslip', 'fiche de paie'],
            'declaration_cnss' => ['cnss', 'bordereau cnss', 'amo'],
            'declaration_tva'  => ['tva', 'declaration tva', 'ca3'],
            'declaration_is'   => ['is ', 'impot societe', 'impôt société', 'declaration is'],
            'declaration_ir'   => ['ir ', 'impot revenu', 'declaration ir'],
            'liasse_fiscale'   => ['liasse', 'liasse fiscale'],
            'bilan'            => ['bilan', 'etats de synthese', 'états de synthèse', 'cpc', 'compte de produits'],
            'contrat'          => ['contrat', 'contract', 'convention'],
            'statuts'          => ['statuts', 'statut', 'proces verbal', 'procès-verbal', 'pv ag', 'pv '],
            'attestation'      => ['attestation', 'certificat'],
            'courrier'         => ['courrier', 'lettre', 'correspondance'],
        ];

        foreach ($map as $type => $keywords) {
            foreach ($keywords as $kw) {
                if (strpos($n, $kw) !== false) {
                    $out['detected_type']  = $type;
                    $out['detected_volet'] = self::DOC_TYPES[$type]['volet'] ?? 'autre';
                    return $out;
                }
            }
        }
        return $out;
    }

    /** Devine le client en cherchant son nom dans le nom de fichier. */
    private static function guessClientFromName(string $name, int $cabinetId): ?array
    {
        $n = mb_strtolower($name);
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT id, name FROM clients WHERE cabinet_id = ? AND deleted_at IS NULL");
        $stmt->execute([$cabinetId]);
        $best = null; $bestLen = 0;
        foreach ($stmt->fetchAll() as $c) {
            $cn = mb_strtolower(trim($c['name']));
            if ($cn !== '' && mb_strlen($cn) >= 4 && strpos($n, $cn) !== false) {
                // on garde le match le plus long (le plus spécifique)
                if (mb_strlen($cn) > $bestLen) {
                    $best = $c; $bestLen = mb_strlen($cn);
                }
            }
        }
        if (!$best) return null;
        return self::attachDossier($best, $cabinetId);
    }

    /** Matching d'un nom de client renvoyé par l'IA (fuzzy simple). */
    private static function matchClientByName(string $clientName, int $cabinetId): ?array
    {
        $target = mb_strtolower(trim($clientName));
        if (mb_strlen($target) < 3) return null;
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT id, name FROM clients WHERE cabinet_id = ? AND deleted_at IS NULL");
        $stmt->execute([$cabinetId]);
        $best = null; $bestScore = 0.0;
        foreach ($stmt->fetchAll() as $c) {
            $cn = mb_strtolower(trim($c['name']));
            if ($cn === '') continue;
            similar_text($target, $cn, $pct);
            // bonus si l'un contient l'autre
            if (strpos($target, $cn) !== false || strpos($cn, $target) !== false) $pct = max($pct, 90);
            if ($pct > $bestScore) { $bestScore = $pct; $best = $c; }
        }
        if ($best && $bestScore >= 75) return self::attachDossier($best, $cabinetId);
        return null;
    }

    /** Récupère le dossier principal d'un client (s'il existe). */
    private static function attachDossier(array $client, int $cabinetId): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT id FROM dossiers WHERE cabinet_id = ? AND client_id = ? AND deleted_at IS NULL ORDER BY id DESC LIMIT 1");
        $stmt->execute([$cabinetId, $client['id']]);
        $did = $stmt->fetchColumn();
        $client['dossier_id'] = $did ?: null;
        return $client;
    }

    /** Devine la période (année/mois) depuis le nom de fichier. */
    private static function guessPeriodFromName(string $name): array
    {
        $out = ['year' => null, 'month' => null];
        // Année 20xx
        if (preg_match('/(20[1-3][0-9])/', $name, $m)) {
            $out['year'] = (int)$m[1];
        }
        // Format YYYY-MM ou YYYY_MM
        if (preg_match('/20[1-3][0-9][-_\/.](0[1-9]|1[0-2])/', $name, $m)) {
            $parts = preg_split('/[-_\/.]/', $m[0]);
            $out['year'] = (int)$parts[0];
            $out['month'] = (int)$parts[1];
        }
        // Mois en lettres (français)
        $months = ['janvier'=>1,'fevrier'=>2,'février'=>2,'mars'=>3,'avril'=>4,'mai'=>5,'juin'=>6,
                   'juillet'=>7,'aout'=>8,'août'=>8,'septembre'=>9,'octobre'=>10,'novembre'=>11,'decembre'=>12,'décembre'=>12];
        $low = mb_strtolower($name);
        foreach ($months as $mname => $mnum) {
            if (strpos($low, $mname) !== false) { $out['month'] = $mnum; break; }
        }
        // Trimestre T1..T4 -> mois central
        if (preg_match('/\bt([1-4])\b/i', $name, $m)) {
            $out['month'] = ((int)$m[1] - 1) * 3 + 2;
        }
        return $out;
    }

    /** Cherche un doublon par hash. */
    private static function findDuplicate(string $hash, int $cabinetId): ?int
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT id FROM documents WHERE cabinet_id = ? AND file_hash = ? AND deleted_at IS NULL LIMIT 1");
        $stmt->execute([$cabinetId, $hash]);
        $id = $stmt->fetchColumn();
        return $id ? (int)$id : null;
    }

    /** Mappe type+volet vers une catégorie existante du cabinet. */
    private static function mapToCategory(?string $type, string $volet, int $cabinetId): ?string
    {
        $db = Database::getInstance();
        // 1) Essai : une catégorie dont le code/label correspond au type
        if ($type) {
            $stmt = $db->prepare("SELECT code FROM document_categories WHERE cabinet_id = ? AND is_active = 1 AND (code = ? OR LOWER(label) LIKE ?) LIMIT 1");
            $stmt->execute([$cabinetId, $type, '%' . str_replace('_', ' ', $type) . '%']);
            $code = $stmt->fetchColumn();
            if ($code) return $code;
        }
        // 2) Sinon : première catégorie du même volet
        $stmt = $db->prepare("SELECT code FROM document_categories WHERE cabinet_id = ? AND is_active = 1 AND volet = ? ORDER BY sort_order LIMIT 1");
        $stmt->execute([$cabinetId, $volet]);
        $code = $stmt->fetchColumn();
        return $code ?: null;
    }

    // ============================================================
    //  COUCHE IA
    // ============================================================

    private static function aiEnabled(): bool
    {
        return class_exists('AiExtractor') && AiExtractor::isEnabled() && AiExtractor::getApiKey() !== '';
    }

    /** Classement IA d'un document via Claude. */
    private static function classifyWithAi(string $filePath, int $cabinetId): array
    {
        if (!is_file($filePath)) return ['success' => false, 'error' => 'fichier introuvable'];
        if (filesize($filePath) > self::MAX_FILE_SIZE) return ['success' => false, 'error' => 'fichier trop volumineux'];

        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $supported = ['pdf','jpg','jpeg','png','webp','gif'];
        if (!in_array($ext, $supported)) return ['success' => false, 'error' => 'format non analysable: ' . $ext];

        $content = @file_get_contents($filePath);
        if ($content === false) return ['success' => false, 'error' => 'lecture impossible'];

        $base64 = base64_encode($content);
        $mime = self::mimeForExtension($ext);
        $prompt = self::buildClassificationPrompt();

        $body = [
            'model' => AiExtractor::getModel(),
            'max_tokens' => 1500,
            'messages' => [[
                'role' => 'user',
                'content' => [
                    ['type' => $ext === 'pdf' ? 'document' : 'image',
                     'source' => ['type' => 'base64', 'media_type' => $mime, 'data' => $base64]],
                    ['type' => 'text', 'text' => $prompt],
                ],
            ]],
        ];

        $resp = self::callApi(AiExtractor::getApiKey(), $body);
        if (!$resp['success']) return ['success' => false, 'error' => $resp['error']];

        $parsed = self::parseJson($resp['data']);
        if (!$parsed) return ['success' => false, 'error' => 'réponse IA illisible'];

        $usage = $resp['usage'] ?? [];
        $tin = (int)($usage['input_tokens'] ?? 0);
        $tout = (int)($usage['output_tokens'] ?? 0);

        return [
            'success'        => true,
            'detected_type'  => $parsed['document_type'] ?? null,
            'detected_volet' => $parsed['volet'] ?? null,
            'client_name'    => $parsed['client_name'] ?? null,
            'period_year'    => isset($parsed['period_year']) ? (int)$parsed['period_year'] : null,
            'period_month'   => isset($parsed['period_month']) ? (int)$parsed['period_month'] : null,
            'extracted'      => [
                'reference' => $parsed['reference'] ?? null,
                'date'      => $parsed['date'] ?? null,
                'montant_ttc' => $parsed['montant_ttc'] ?? null,
                'tiers'     => $parsed['tiers'] ?? null,
                'ice'       => $parsed['ice'] ?? null,
            ],
            'confidence'     => (int)($parsed['confidence'] ?? 0),
            'notes'          => $parsed['notes'] ?? '',
            'cost_eur'       => self::estimateCost($tin, $tout),
            'tokens_in'      => $tin,
            'tokens_out'     => $tout,
        ];
    }

    private static function buildClassificationPrompt(): string
    {
        $types = implode('|', array_keys(self::DOC_TYPES));
        return <<<PROMPT
Tu es un assistant d'expert-comptable marocain. Analyse ce document et CLASSE-le.
Retourne STRICTEMENT un JSON (aucun texte avant/après, pas de markdown) :

{
  "document_type": "{$types}",
  "volet": "tva|bilan|social|juridique|fiscal|autre",
  "client_name": "Nom de l'entreprise/personne concernée par le document, ou null",
  "tiers": "Nom du tiers (émetteur/fournisseur/client) si différent, ou null",
  "ice": "ICE marocain (15 chiffres) si présent, ou null",
  "reference": "N° de facture/pièce/document ou null",
  "date": "YYYY-MM-DD (date principale du document) ou null",
  "period_year": 2026,
  "period_month": 3,
  "montant_ttc": 1234.56,
  "confidence": 85,
  "notes": "Brève remarque (qualité, ambiguïté) ou vide"
}

RÈGLES :
- "document_type" : choisis le type le PLUS précis dans la liste donnée.
- DISTINCTION IMPORTANTE devis / facture / bon de commande :
  * Un **devis** (ou "proforma", "quotation") est une OFFRE non définitive. Marqueurs : le mot "DEVIS" ou "PROFORMA" en titre, "Validité de l'offre", "Offre valable jusqu'au", "Conditions de paiement : X% à la commande", absence de "Facture N°". → document_type = "devis".
  * Une **facture** est une demande de paiement DÉFINITIVE. Marqueurs : le mot "FACTURE" en titre, "Facture N°", une date de facturation, mention TVA détaillée, "Net à payer". → facture_vente ou facture_achat.
  * Un **bon de commande** : titre "Bon de commande"/"Purchase Order". Un **bon de livraison** : titre "Bon de livraison", souvent sans prix.
  * En cas de doute entre devis et facture : si le document parle d'une OFFRE, d'une VALIDITÉ, ou d'un ACOMPTE à la commande → c'est un DEVIS. Ne classe en facture QUE si le mot "facture" apparaît clairement.
- "volet" : tva (factures, relevés, caisse), social (paie, CNSS), fiscal (déclarations TVA/IS/IR), bilan (liasse, états de synthèse), juridique (contrats, statuts), autre sinon.
- "client_name" : l'entreprise À QUI appartient ce document du point de vue du cabinet comptable (pas forcément l'émetteur).
- "period_year"/"period_month" : la période comptable concernée (mois en chiffre 1-12). null si inconnu.
- "montant_ttc" : montant total en MAD, nombre décimal sans séparateur. null si non applicable.
- "confidence" : 0-100, ta confiance globale.
- Ne JAMAIS inventer : champ inconnu = null.

Analyse le document et renvoie le JSON.
PROMPT;
    }

    // ============================================================
    //  Utilitaires bas niveau (repris du pattern AiExtractor)
    // ============================================================

    private static function callApi(string $apiKey, array $body): array
    {
        $ch = curl_init(self::API_URL);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($body, JSON_UNESCAPED_UNICODE),
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'x-api-key: ' . $apiKey,
                'anthropic-version: ' . self::API_VERSION,
            ],
            CURLOPT_TIMEOUT => self::TIMEOUT,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $raw = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($raw === false) return ['success' => false, 'error' => 'cURL: ' . $err];
        $data = json_decode($raw, true);
        if (!is_array($data)) return ['success' => false, 'error' => 'réponse non-JSON'];
        if ($code !== 200) return ['success' => false, 'error' => $data['error']['message'] ?? ('HTTP ' . $code)];

        $text = '';
        foreach (($data['content'] ?? []) as $b) {
            if (($b['type'] ?? '') === 'text') $text .= $b['text'] ?? '';
        }
        return ['success' => true, 'data' => $text, 'usage' => $data['usage'] ?? []];
    }

    private static function parseJson(string $raw): ?array
    {
        $clean = trim($raw);
        $clean = preg_replace('/^```(json)?/i', '', $clean);
        $clean = preg_replace('/```$/', '', trim($clean));
        $data = json_decode(trim($clean), true);
        if (!is_array($data)) {
            if (preg_match('/\{.*\}/s', $raw, $m)) {
                $data = json_decode($m[0], true);
            }
        }
        return is_array($data) ? $data : null;
    }

    private static function estimateCost(int $tin, int $tout): float
    {
        // Tarifs indicatifs Haiku (USD/M tokens) -> approximation EUR
        $in = $tin / 1000000 * 0.80;
        $out = $tout / 1000000 * 4.00;
        return round(($in + $out) * 0.92, 5);
    }

    private static function mimeForExtension(string $ext): string
    {
        return [
            'pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png', 'webp' => 'image/webp', 'gif' => 'image/gif',
        ][$ext] ?? 'application/octet-stream';
    }

    /** Libellé lisible d'un type. */
    public static function typeLabel(?string $type): string
    {
        return self::DOC_TYPES[$type]['label'] ?? 'Document';
    }
    public static function typeIcon(?string $type): string
    {
        return self::DOC_TYPES[$type]['icon'] ?? '&#128196;';
    }
}
