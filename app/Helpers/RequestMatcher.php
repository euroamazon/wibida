<?php
/**
 * RequestMatcher — Relie automatiquement un document classé (GED) à une
 * demande de pièce en attente (document_requests).
 *
 * Logique : un document a un dossier, un volet et une période détectés par l'IA.
 * Une demande "pending" pointe vers une période (dossier+volet+année+mois) et
 * une catégorie (volet). Si ça correspond, on marque la demande "received" et
 * on la lie au document.
 *
 * 100% additif : ne modifie aucun fichier existant. À appeler après classement.
 */
class RequestMatcher
{
    /**
     * Tente de pointer un document sur une demande en attente.
     *
     * @return array  ['matched'=>bool, 'request_id'=>?int, 'reason'=>string]
     */
    public static function tryMatch(int $documentId, int $cabinetId): array
    {
        $db = Database::getInstance();

        // 1. Charger le document classé
        $stmt = $db->prepare("SELECT id, dossier_id, detected_volet, detected_period_year, detected_period_month
                              FROM documents WHERE id = ? AND cabinet_id = ? AND deleted_at IS NULL");
        $stmt->execute([$documentId, $cabinetId]);
        $doc = $stmt->fetch();

        if (!$doc || empty($doc['dossier_id'])) {
            return ['matched' => false, 'request_id' => null, 'reason' => 'document sans dossier'];
        }
        $volet = $doc['detected_volet'] ?: null;
        $year  = $doc['detected_period_year'] ? (int)$doc['detected_period_year'] : null;
        $month = $doc['detected_period_month'] ? (int)$doc['detected_period_month'] : null;

        // 2. Chercher une demande "pending" du même dossier dont la période
        //    correspond (année + mois si dispo) et le volet de la catégorie matche.
        $sql = "SELECT dr.id, dr.period_id, dr.category_id,
                       p.year AS p_year, p.month AS p_month, p.volet AS p_volet,
                       cat.volet AS cat_volet
                FROM document_requests dr
                JOIN document_periods p ON dr.period_id = p.id
                JOIN document_categories cat ON dr.category_id = cat.id
                WHERE dr.cabinet_id = ? AND dr.dossier_id = ? AND dr.status = 'pending'
                  AND (dr.deleted_at IS NULL OR dr.deleted_at IS NULL)";
        $params = [$cabinetId, (int)$doc['dossier_id']];

        // Filtrer par année si on la connaît
        if ($year) {
            $sql .= " AND p.year = ?";
            $params[] = $year;
        }
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $candidates = $stmt->fetchAll();

        if (empty($candidates)) {
            return ['matched' => false, 'request_id' => null, 'reason' => 'aucune demande en attente correspondante'];
        }

        // 3. Scorer les candidates
        $best = null; $bestScore = 0;
        foreach ($candidates as $c) {
            $score = 0;
            // volet identique (catégorie OU période)
            if ($volet && ($c['cat_volet'] === $volet || $c['p_volet'] === $volet)) $score += 50;
            // mois identique
            if ($month && (int)$c['p_month'] === $month) $score += 40;
            elseif (!$month && empty($c['p_month'])) $score += 10; // période annuelle, doc sans mois
            // année déjà filtrée = +10
            if ($year && (int)$c['p_year'] === $year) $score += 10;

            if ($score > $bestScore) { $bestScore = $score; $best = $c; }
        }

        // 4. Seuil minimal pour éviter les faux positifs
        if (!$best || $bestScore < 50) {
            return ['matched' => false, 'request_id' => null, 'reason' => 'correspondance trop faible (' . $bestScore . ')'];
        }

        // 5. Marquer la demande "received" et la lier au document
        try {
            $db->prepare("UPDATE document_requests
                          SET status = 'received', file_id = ?, file_count = file_count + 1,
                              received_at = NOW(), updated_at = NOW()
                          WHERE id = ? AND cabinet_id = ? AND status = 'pending'")
               ->execute([$documentId, (int)$best['id'], $cabinetId]);
        } catch (\Throwable $e) {
            return ['matched' => false, 'request_id' => null, 'reason' => 'erreur MAJ : ' . $e->getMessage()];
        }

        if (class_exists('Audit')) {
            Audit::log('request_auto_matched', 'document_request', (int)$best['id'], null, [
                'document_id' => $documentId, 'score' => $bestScore,
            ]);
        }

        return ['matched' => true, 'request_id' => (int)$best['id'], 'reason' => 'pointée (score ' . $bestScore . ')', 'score' => $bestScore];
    }

    /**
     * Passe en revue les documents récents non encore rattachés à une demande
     * et tente de les pointer. Retourne le nombre de rapprochements effectués.
     */
    public static function matchRecent(int $cabinetId, int $limit = 100): int
    {
        $db = Database::getInstance();
        // Documents classés récents, rattachés à un dossier, non déjà liés à une demande received
        $stmt = $db->prepare("
            SELECT d.id
            FROM documents d
            WHERE d.cabinet_id = ? AND d.deleted_at IS NULL
              AND d.dossier_id IS NOT NULL
              AND d.detected_volet IS NOT NULL
              AND d.id NOT IN (SELECT file_id FROM document_requests WHERE file_id IS NOT NULL AND cabinet_id = ?)
            ORDER BY d.created_at DESC
            LIMIT ?
        ");
        $stmt->bindValue(1, $cabinetId, PDO::PARAM_INT);
        $stmt->bindValue(2, $cabinetId, PDO::PARAM_INT);
        $stmt->bindValue(3, $limit, PDO::PARAM_INT);
        $stmt->execute();

        $matched = 0;
        foreach ($stmt->fetchAll() as $row) {
            $res = self::tryMatch((int)$row['id'], $cabinetId);
            if (!empty($res['matched'])) $matched++;
        }
        return $matched;
    }
}
