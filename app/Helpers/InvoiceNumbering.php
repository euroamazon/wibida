<?php
/**
 * Génération de numéros séquentiels pour factures, devis et avoirs.
 *
 * Utilise la table invoice_counters pour garantir l'unicité même en cas
 * de suppression/annulation (pas de COUNT(*) qui peut donner des doublons).
 *
 * Format personnalisable par cabinet via settings.
 * Variables supportées :
 *   {YEAR}    → 2026
 *   {MONTH}   → 04 (avec zéro)
 *   {NUM:n}   → numéro padded sur n chiffres (ex: NUM:5 → 00001)
 *   {CABINET} → ID du cabinet
 *
 * Exemples de formats :
 *   FAC-{YEAR}-{NUM:5}    → FAC-2026-00001
 *   {YEAR}/{NUM:4}        → 2026/0001
 *   F{YEAR}{MONTH}{NUM:4} → F202604/0001
 */
class InvoiceNumbering
{
    /**
     * Génère le prochain numéro pour un type donné.
     *
     * @param int    $cabinetId
     * @param string $type      'invoice', 'quote', ou 'credit'
     * @param int    $year      Année (par défaut année courante)
     * @return string  Référence formatée (ex: "FAC-2026-00001")
     */
    public static function next(int $cabinetId, string $type = 'invoice', ?int $year = null): string
    {
        if (!in_array($type, ['invoice', 'quote', 'credit'], true)) {
            throw new InvalidArgumentException("Type invalide: $type");
        }

        $year = $year ?? (int)date('Y');
        $db = Database::getInstance();

        // Transaction pour éviter les race conditions
        $db->beginTransaction();
        try {
            // Lock pour éviter les doublons en cas d'accès concurrent
            $stmt = $db->prepare("
                SELECT id, last_number
                FROM invoice_counters
                WHERE cabinet_id = ? AND type = ? AND year = ?
                FOR UPDATE
            ");
            $stmt->execute([$cabinetId, $type, $year]);
            $row = $stmt->fetch();

            if ($row) {
                $newNumber = (int)$row['last_number'] + 1;
                $upd = $db->prepare("UPDATE invoice_counters SET last_number = ? WHERE id = ?");
                $upd->execute([$newNumber, $row['id']]);
            } else {
                $newNumber = 1;
                $ins = $db->prepare("
                    INSERT INTO invoice_counters (cabinet_id, type, year, last_number)
                    VALUES (?, ?, ?, ?)
                ");
                $ins->execute([$cabinetId, $type, $year, $newNumber]);
            }

            $db->commit();
        } catch (Throwable $e) {
            $db->rollBack();
            throw $e;
        }

        // Récupérer le format depuis les settings du cabinet
        $format = self::getFormat($cabinetId, $type);

        return self::applyFormat($format, $newNumber, $year, $cabinetId);
    }

    /**
     * Récupère le format de numérotation depuis les settings.
     */
    public static function getFormat(int $cabinetId, string $type): string
    {
        $defaults = [
            'invoice' => 'FAC-{YEAR}-{NUM:5}',
            'quote'   => 'DEV-{YEAR}-{NUM:5}',
            'credit'  => 'AVO-{YEAR}-{NUM:5}',
        ];

        $key = $type . '_format';

        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("
                SELECT setting_value FROM settings
                WHERE cabinet_id = ? AND `group` = 'facturation' AND setting_key = ?
                LIMIT 1
            ");
            $stmt->execute([$cabinetId, $key]);
            $value = $stmt->fetchColumn();
            if ($value !== false && $value !== null && $value !== '') {
                return (string)$value;
            }
        } catch (Throwable $e) {
            // ignore et fallback default
        }

        return $defaults[$type] ?? 'REF-{YEAR}-{NUM:5}';
    }

    /**
     * Applique le format avec les variables.
     */
    public static function applyFormat(string $format, int $number, int $year, int $cabinetId): string
    {
        $result = $format;

        // {YEAR} → 2026
        $result = str_replace('{YEAR}', (string)$year, $result);

        // {MONTH} → 04
        $result = str_replace('{MONTH}', str_pad((string)date('n'), 2, '0', STR_PAD_LEFT), $result);

        // {CABINET} → 4
        $result = str_replace('{CABINET}', (string)$cabinetId, $result);

        // {NUM:n} → numéro padded sur n chiffres
        $result = preg_replace_callback(
            '/\{NUM:(\d+)\}/',
            function ($m) use ($number) {
                $width = (int)$m[1];
                return str_pad((string)$number, $width, '0', STR_PAD_LEFT);
            },
            $result
        );

        // {NUM} sans padding (compat)
        $result = str_replace('{NUM}', (string)$number, $result);

        return $result;
    }

    /**
     * Aperçu : génère un exemple sans incrémenter le compteur.
     */
    public static function preview(string $format, int $cabinetId, ?int $year = null, int $sampleNumber = 1): string
    {
        $year = $year ?? (int)date('Y');
        return self::applyFormat($format, $sampleNumber, $year, $cabinetId);
    }

    /**
     * Vérifie qu'un format contient bien {NUM:n} ou {NUM}.
     */
    public static function isValidFormat(string $format): bool
    {
        return preg_match('/\{NUM(:\d+)?\}/', $format) === 1;
    }
}
