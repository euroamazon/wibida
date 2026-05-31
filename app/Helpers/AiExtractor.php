<?php
/**
 * AiExtractor — Extraction automatique de données comptables depuis PDF/images
 *
 * Utilise l'API Anthropic Claude Vision pour lire des documents (factures,
 * relevés bancaires, etc.) et retourner des données structurées prêtes à
 * être insérées dans la saisie comptable.
 *
 * USAGE :
 *   $result = AiExtractor::extract('/path/to/facture.pdf', 'ventes');
 *   // → ['success' => true, 'entries' => [...], 'confidence' => 92, ...]
 *
 * CONFIG REQUISE :
 *   - settings.anthropic_api_key (via /platform/settings/ai)
 *   - settings.ai_enabled = '1'
 *   - cURL installé (natif PHP sur Infomaniak)
 */
class AiExtractor
{
    private const API_URL = 'https://api.anthropic.com/v1/messages';
    private const API_VERSION = '2023-06-01';
    private const MAX_FILE_SIZE = 20 * 1024 * 1024; // 20 MB
    private const TIMEOUT = 60; // secondes

    // Tarifs indicatifs (EUR) par 1M tokens
    // Référence Haiku 4.5 : ~0.8€ in + 4€ out par million de tokens
    // Une facture = ~2000 tokens → ~0.001€ par doc. Négligeable.
    private const COST_PER_MTOK_IN = 0.8;
    private const COST_PER_MTOK_OUT = 4.0;

    /**
     * Point d'entrée principal : extrait les données d'un fichier.
     *
     * @param string $filePath Chemin absolu vers le PDF ou image
     * @param string $section  ventes|achats|banque|caisse|paie
     * @return array ['success' => bool, 'entries' => [], 'confidence' => 0-100, 'raw' => string, 'error' => ?string, 'cost_eur' => float]
     */
    public static function extract(string $filePath, string $section = 'ventes'): array
    {
        // 1. Vérifier config IA
        if (!self::isEnabled()) {
            return self::error('IA non activée par l\'administrateur.');
        }

        $apiKey = self::getApiKey();
        if (empty($apiKey)) {
            return self::error('Clé API Anthropic non configurée.');
        }

        // 2. Vérifier le fichier
        if (!file_exists($filePath)) {
            return self::error('Fichier introuvable : ' . basename($filePath));
        }

        $fileSize = filesize($filePath);
        if ($fileSize > self::MAX_FILE_SIZE) {
            return self::error('Fichier trop volumineux pour extraction IA (max 20 MB).');
        }

        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $supportedExts = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'gif'];
        if (!in_array($ext, $supportedExts)) {
            return self::error('Format non supporté : ' . $ext . ' (utiliser PDF, JPG, PNG).');
        }

        // 3. Encoder le fichier en base64
        $content = file_get_contents($filePath);
        if ($content === false) {
            return self::error('Impossible de lire le fichier.');
        }

        $base64 = base64_encode($content);
        $mime = self::mimeForExtension($ext);

        // 4. Construire le prompt selon la section
        $prompt = self::buildPrompt($section);

        // 5. Construire la requête API
        $body = [
            'model' => self::getModel(),
            'max_tokens' => 16000, // Augmenté pour relevés bancaires longs (~150 opérations max)
            'messages' => [
                [
                    'role' => 'user',
                    'content' => [
                        [
                            'type' => $ext === 'pdf' ? 'document' : 'image',
                            'source' => [
                                'type' => 'base64',
                                'media_type' => $mime,
                                'data' => $base64,
                            ],
                        ],
                        [
                            'type' => 'text',
                            'text' => $prompt,
                        ],
                    ],
                ],
            ],
        ];

        // 6. Appel API
        $response = self::callApi($apiKey, $body);
        if (!$response['success']) {
            return self::error($response['error']);
        }

        // 7. Parser la réponse JSON de Claude
        $result = self::parseResponse($response['data']);

        // 8. Logger l'usage
        self::logUsage($response['usage'] ?? []);

        // 9. Calculer le coût estimé
        $usage = $response['usage'] ?? [];
        $cost = self::estimateCost(
            (int)($usage['input_tokens'] ?? 0),
            (int)($usage['output_tokens'] ?? 0)
        );

        return [
            'success'    => true,
            'entries'    => $result['entries'] ?? [],
            'confidence' => $result['confidence'] ?? 0,
            'doc_type'   => $result['document_type'] ?? 'unknown',
            'notes'      => $result['notes'] ?? '',
            'raw'        => $response['raw_text'] ?? '',
            'cost_eur'   => $cost,
            'tokens_in'  => (int)($usage['input_tokens'] ?? 0),
            'tokens_out' => (int)($usage['output_tokens'] ?? 0),
        ];
    }

    /**
     * Construit le prompt spécialisé selon la section.
     */
    private static function buildPrompt(string $section): string
    {
        $sectionHints = [
            'ventes' => "Il s'agit probablement d'une **facture de vente** (ou journal de ventes). Le tiers est le CLIENT.",
            'achats' => "Il s'agit probablement d'une **facture d'achat** (ou pièce de dépense). Le tiers est le FOURNISSEUR.",
            'banque' => "Il s'agit probablement d'un **relevé bancaire** ou d'un **avis bancaire**. Chaque opération = 1 entry. tiers = expéditeur/bénéficiaire. Le mode_paiement peut être 'virement', 'prélèvement', 'chèque'.",
            'caisse' => "Il s'agit probablement d'un **état de caisse** ou de **reçus**. mode_paiement = 'espèces'.",
            'paie'   => "Il s'agit probablement d'un **bulletin de paie** ou d'un **état de pointage**. Le tiers est l'EMPLOYÉ.",
        ];

        $hint = $sectionHints[$section] ?? '';

        return <<<PROMPT
Tu es un expert-comptable marocain spécialisé dans la saisie de documents comptables.

CONTEXTE : {$hint}

MISSION : Analyse ce document et extrait toutes les opérations comptables qu'il contient.
Retourne STRICTEMENT un JSON (sans texte avant/après, sans markdown).

FORMAT DE RÉPONSE OBLIGATOIRE :
```
{
  "document_type": "facture_vente|facture_achat|releve_bancaire|etat_caisse|bulletin_paie|autre",
  "entries": [
    {
      "date_piece": "YYYY-MM-DD ou null",
      "reference": "N° facture/pièce/référence opération ou null",
      "tiers": "Nom complet du tiers (client, fournisseur, bénéficiaire, émetteur)",
      "tiers_ice": "ICE (15 chiffres) ou null",
      "description": "Libellé court de l'opération",
      "montant_ht": 1234.56,
      "taux_tva": 20,
      "montant_tva": 246.91,
      "montant_ttc": 1481.47,
      "mode_paiement": "espèces|chèque|virement|carte|prélèvement|null"
    }
  ],
  "confidence": 85,
  "notes": "Remarques éventuelles (qualité du scan, ambiguïtés, etc.)"
}
```

RÈGLES STRICTES :
1. **Dates** : Format ISO YYYY-MM-DD. Si illisible : null.
2. **Montants** : Nombres décimaux sans séparateurs ("1234.56", PAS "1 234,56 DH"). TOUJOURS positifs.
3. **TVA Maroc** : Taux valides = 0, 7, 10, 14, 20. Si non précisé sur une facture, déduis-le des montants (TVA = TTC - HT).
4. **Calculs** : Vérifie cohérence HT + TVA = TTC. Si incohérent, fais confiance au TTC affiché et recalcule.
5. **Multi-opérations** : Si le document contient plusieurs opérations (journal, relevé bancaire, factures multiples), crée **UN entry par opération**.
6. **ICE marocain** : 15 chiffres. Si tu vois "ICE: 00123...", extrait. Sinon null.
7. **Jamais inventer** : Champ manquant = null. Jamais de valeur plausible mais non vérifiée.
8. **Confidence** : Score 0-100 reflétant ta confiance globale sur cette extraction. Plus faible si scan de mauvaise qualité, si certaines valeurs sont floues.
9. **Devise** : Toujours en MAD (dirhams marocains). Si autre devise détectée, mets-le en note.
10. **Tiers** : Nom commercial complet, nettoyé (enlever "Sarl", "SA" seulement si redondant).

CAS PARTICULIER — RELEVÉ BANCAIRE :
Pour les relevés bancaires, applique cette règle CRUCIALE :
- **DÉBIT** (sortie de fonds, virement émis, paiement, frais, prélèvement) :
  - `montant_ht` = montant_débit
  - `montant_ttc` = montant_débit
  - `montant_tva` = 0
  - `taux_tva` = 0
  - `description` doit contenir "DÉBIT - " en préfixe pour clarté
- **CRÉDIT** (entrée de fonds, virement reçu, encaissement, remise) :
  - `montant_ht` = montant_crédit
  - `montant_ttc` = montant_crédit
  - `montant_tva` = 0
  - `taux_tva` = 0
  - `description` doit contenir "CRÉDIT - " en préfixe pour clarté
- `tiers` = nom du bénéficiaire (pour débit) OU émetteur (pour crédit), extrait du libellé
- `reference` = numéro de référence de l'opération bancaire (ex: 562870, 008KA0)
- `mode_paiement` = "virement", "chèque", "prélèvement", "carte", "espèces" selon le libellé
- Crée UN entry par ligne du relevé. Tu peux retourner 100+ lignes.

EXEMPLES :
- Facture simple 1 opération → 1 entry
- Journal de ventes 50 factures → 50 entries
- Relevé bancaire 30 lignes → 30 entries (avec préfixe DÉBIT/CRÉDIT)
- Document illisible → entries: [] avec notes expliquant le problème

Analyse maintenant le document joint et retourne le JSON.
PROMPT;
    }

    /**
     * Appel HTTP à l'API Anthropic via cURL.
     */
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

        $rawResponse = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($rawResponse === false) {
            return ['success' => false, 'error' => 'Erreur cURL : ' . $curlError];
        }

        $data = json_decode($rawResponse, true);
        if (!is_array($data)) {
            return ['success' => false, 'error' => 'Réponse API invalide (non JSON).'];
        }

        if ($httpCode !== 200) {
            $errMsg = $data['error']['message'] ?? ('HTTP ' . $httpCode);
            return ['success' => false, 'error' => 'API Anthropic : ' . $errMsg];
        }

        // Extraire le texte de la réponse
        $content = $data['content'] ?? [];
        $rawText = '';
        foreach ($content as $block) {
            if (($block['type'] ?? '') === 'text') {
                $rawText .= $block['text'] ?? '';
            }
        }

        return [
            'success'  => true,
            'data'     => $rawText,
            'raw_text' => $rawText,
            'usage'    => $data['usage'] ?? [],
        ];
    }

    /**
     * Parse la réponse JSON de Claude (qui peut contenir des balises ```json ... ```).
     */
    private static function parseResponse(string $rawText): array
    {
        // Nettoyer balises markdown éventuelles
        $clean = trim($rawText);
        $clean = preg_replace('/^```(?:json)?\s*/', '', $clean);
        $clean = preg_replace('/\s*```$/', '', $clean);
        $clean = trim($clean);

        // Parser
        $data = json_decode($clean, true);
        if (!is_array($data)) {
            // Fallback : essayer de trouver un bloc JSON dans le texte
            if (preg_match('/\{.*\}/s', $clean, $m)) {
                $data = json_decode($m[0], true);
            }
        }

        if (!is_array($data)) {
            return [
                'entries' => [],
                'confidence' => 0,
                'document_type' => 'unknown',
                'notes' => 'Réponse IA non parsable : ' . substr($rawText, 0, 200),
            ];
        }

        // Normaliser entries
        $entries = [];
        foreach (($data['entries'] ?? []) as $e) {
            if (!is_array($e)) continue;
            $entries[] = [
                'date_piece'    => self::cleanDate($e['date_piece'] ?? null),
                'reference'     => self::cleanString($e['reference'] ?? null, 100),
                'tiers'         => self::cleanString($e['tiers'] ?? null, 255),
                'tiers_ice'     => self::cleanString($e['tiers_ice'] ?? null, 50),
                'description'   => self::cleanString($e['description'] ?? null, 500),
                'montant_ht'    => self::cleanDecimal($e['montant_ht'] ?? null),
                'taux_tva'      => self::cleanDecimal($e['taux_tva'] ?? null, 20.00),
                'montant_tva'   => self::cleanDecimal($e['montant_tva'] ?? null),
                'montant_ttc'   => self::cleanDecimal($e['montant_ttc'] ?? null),
                'mode_paiement' => self::cleanString($e['mode_paiement'] ?? null, 50),
            ];
        }

        return [
            'entries'       => $entries,
            'confidence'    => (int)($data['confidence'] ?? 0),
            'document_type' => (string)($data['document_type'] ?? 'unknown'),
            'notes'         => (string)($data['notes'] ?? ''),
        ];
    }

    // ==================== HELPERS CONFIG ====================

    public static function isEnabled(): bool
    {
        return self::getSetting('ai_enabled') === '1';
    }

    public static function getApiKey(): string
    {
        return (string)self::getSetting('anthropic_api_key');
    }

    public static function getModel(): string
    {
        $m = self::getSetting('ai_model');
        return !empty($m) ? $m : 'claude-haiku-4-5-20251001';
    }

    /**
     * Récupère une setting globale (cabinet_id = 0).
     */
    private static function getSetting(string $key): ?string
    {
        static $cache = [];
        if (array_key_exists($key, $cache)) return $cache[$key];

        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT setting_value FROM settings WHERE cabinet_id = 0 AND setting_key = ? LIMIT 1");
        $stmt->execute([$key]);
        $value = $stmt->fetchColumn();
        $cache[$key] = ($value !== false) ? $value : null;
        return $cache[$key];
    }

    /**
     * Met à jour une setting globale.
     */
    public static function setSetting(string $key, string $value, string $type = 'string', string $group = 'ai'): bool
    {
        $db = Database::getInstance();
        // Upsert
        $stmt = $db->prepare("
            INSERT INTO settings (cabinet_id, `group`, setting_key, setting_value, type, created_at, updated_at)
            VALUES (0, ?, ?, ?, ?, NOW(), NOW())
            ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()
        ");
        // Note: pour que ON DUPLICATE KEY marche, il faut une UNIQUE key sur (cabinet_id, setting_key).
        // Si pas présent, on fait UPDATE manuel.
        $check = $db->prepare("SELECT id FROM settings WHERE cabinet_id = 0 AND setting_key = ?");
        $check->execute([$key]);
        $id = $check->fetchColumn();

        if ($id) {
            $up = $db->prepare("UPDATE settings SET setting_value = ?, updated_at = NOW() WHERE id = ?");
            return $up->execute([$value, $id]);
        } else {
            $ins = $db->prepare("INSERT INTO settings (cabinet_id, `group`, setting_key, setting_value, type, created_at, updated_at) VALUES (0, ?, ?, ?, ?, NOW(), NOW())");
            return $ins->execute([$group, $key, $value, $type]);
        }
    }

    // ==================== USAGE TRACKING ====================

    /**
     * Log l'usage de l'API (tokens) pour suivi des coûts.
     */
    private static function logUsage(array $usage): void
    {
        if (empty($usage)) return;

        $currentMonth = date('Y-m');
        $lastMonth = self::getSetting('ai_usage_month');

        // Reset mensuel
        if ($lastMonth !== $currentMonth) {
            self::setSetting('ai_usage_month', $currentMonth);
            self::setSetting('ai_usage_count', '0');
        }

        // Incrémenter le compteur d'appels
        $count = (int)self::getSetting('ai_usage_count') + 1;
        self::setSetting('ai_usage_count', (string)$count);
    }

    /**
     * Estime le coût d'un appel en euros.
     */
    private static function estimateCost(int $tokensIn, int $tokensOut): float
    {
        $costIn  = ($tokensIn / 1_000_000) * self::COST_PER_MTOK_IN;
        $costOut = ($tokensOut / 1_000_000) * self::COST_PER_MTOK_OUT;
        return round($costIn + $costOut, 5);
    }

    /**
     * Test de la clé API (pour page de config).
     */
    public static function testApiKey(string $apiKey): array
    {
        if (empty($apiKey)) {
            return ['success' => false, 'error' => 'Clé vide.'];
        }

        $body = [
            'model' => self::getModel(),
            'max_tokens' => 20,
            'messages' => [['role' => 'user', 'content' => 'Say "OK" only.']],
        ];

        $response = self::callApi($apiKey, $body);
        if (!$response['success']) {
            return ['success' => false, 'error' => $response['error']];
        }

        return ['success' => true, 'message' => 'Clé valide. Modèle : ' . self::getModel()];
    }

    // ==================== NETTOYAGE VALEURS ====================

    private static function cleanDate($value): ?string
    {
        if (empty($value) || $value === 'null') return null;
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) return $value;
        // Essayer de parser d'autres formats
        $ts = strtotime($value);
        return $ts ? date('Y-m-d', $ts) : null;
    }

    private static function cleanString($value, int $maxLen): ?string
    {
        if ($value === null || $value === 'null' || $value === '') return null;
        $value = trim((string)$value);
        return $value !== '' ? mb_substr($value, 0, $maxLen) : null;
    }

    private static function cleanDecimal($value, float $default = 0.0): float
    {
        if ($value === null || $value === 'null' || $value === '') return $default;
        // Remplacer virgule par point, enlever espaces
        $clean = str_replace([' ', ','], ['', '.'], (string)$value);
        $clean = preg_replace('/[^0-9.\-]/', '', $clean);
        return is_numeric($clean) ? (float)$clean : $default;
    }

    private static function mimeForExtension(string $ext): string
    {
        return match ($ext) {
            'pdf'  => 'application/pdf',
            'jpg', 'jpeg' => 'image/jpeg',
            'png'  => 'image/png',
            'gif'  => 'image/gif',
            'webp' => 'image/webp',
            default => 'application/octet-stream',
        };
    }

    private static function error(string $msg): array
    {
        return [
            'success'    => false,
            'error'      => $msg,
            'entries'    => [],
            'confidence' => 0,
        ];
    }
}
