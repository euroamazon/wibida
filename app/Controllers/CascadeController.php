<?php
/**
 * CabExpert — API de cascade pour les dropdowns dépendants.
 *
 * Endpoint unique sécurisé qui répond aux requêtes AJAX pour repopuler
 * un select enfant en fonction de la valeur du select parent.
 *
 * Sécurité :
 *   - Whitelist stricte des relations (anti-injection)
 *   - Tenant scoping automatique (cabinet_id du user courant)
 *   - Auth requise (utilise le routeur /api/* qui passe par Auth::check())
 *
 * URL : GET /api/cascade?relation=clients_dossiers&parent_id=42
 * Réponse : {"items": [{"id": 1, "label": "DOS-2026-001 — Comptabilité Annuelle"}, ...]}
 */
class CascadeController
{
    /**
     * Whitelist des relations autorisées.
     *
     * Format de chaque entrée :
     *   'relation_key' => [
     *       'table'      => 'nom_table_enfant',
     *       'fk'         => 'colonne_fk_vers_parent',
     *       'id_field'   => 'colonne_id (default: id)',
     *       'label_expr' => 'expression SQL pour le label affiché',
     *       'extra_where'=> 'WHERE supplémentaire (ex: deleted_at IS NULL)',
     *       'order_by'   => 'ORDER BY (default: label_expr)',
     *   ]
     */
    private const RELATIONS = [
        // === FACTURATION ===
        'clients_dossiers' => [
            'table'      => 'dossiers',
            'fk'         => 'client_id',
            'label_expr' => "CONCAT(ref, ' — ', label)",
            'extra_where'=> "deleted_at IS NULL AND status IN ('actif', 'en_cours')",
            'order_by'   => 'label',
        ],
        'dossiers_missions' => [
            'table'      => 'missions',
            'fk'         => 'dossier_id',
            'label_expr' => "CONCAT(COALESCE(CONCAT(ref, ' — '), ''), label)",
            'extra_where'=> "status NOT IN ('annule')",
            'order_by'   => 'label',
        ],
        'missions_taches' => [
            'table'      => 'taches',
            'fk'         => 'mission_id',
            'label_expr' => "CONCAT(COALESCE(CONCAT(ref, ' — '), ''), label)",
            'extra_where'=> "status NOT IN ('termine')",
            'order_by'   => 'label',
        ],
        'dossiers_periods' => [
            'table'      => 'document_periods',
            'fk'         => 'dossier_id',
            'label_expr' => "CONCAT(volet, ' ', year, IFNULL(CONCAT(' Q', quarter), ''), IFNULL(CONCAT(' M', month), ''))",
            'extra_where'=> "status != 'closed'",
            'order_by'   => 'year DESC, COALESCE(month, quarter * 3) DESC',
        ],
        'clients_appointments' => [
            'table'      => 'appointments',
            'fk'         => 'client_id',
            'label_expr' => "CONCAT(DATE_FORMAT(date, '%d/%m/%Y'), ' — ', title)",
            'extra_where'=> "deleted_at IS NULL",
            'order_by'   => 'date DESC',
        ],
        // === DOSSIERS ↔ FACTURES ===
        'dossiers_invoices' => [
            'table'      => 'invoices',
            'fk'         => 'dossier_id',
            'label_expr' => "CONCAT(ref, ' — ', DATE_FORMAT(date_emission, '%d/%m/%Y'))",
            'extra_where'=> "deleted_at IS NULL AND type = 'facture'",
            'order_by'   => 'date_emission DESC',
        ],
        'clients_invoices' => [
            'table'      => 'invoices',
            'fk'         => 'client_id',
            'label_expr' => "CONCAT(ref, ' — ', DATE_FORMAT(date_emission, '%d/%m/%Y'))",
            'extra_where'=> "deleted_at IS NULL AND type = 'facture'",
            'order_by'   => 'date_emission DESC',
        ],
    ];

    /**
     * Endpoint principal : retourne les options en JSON.
     */
    public function get(): void
    {
        // Sécurité : nécessite une session valide (le routeur /api/* le fait déjà,
        // mais double-check ici si on est sur des données sensibles)
        if (!Auth::check()) {
            jsonResponse(['error' => 'Authentification requise'], 401);
        }

        $cabinetId = currentCabinetId();
        if (!$cabinetId) {
            jsonResponse(['error' => 'Aucun cabinet courant'], 403);
        }

        $relationKey = trim(input('relation', ''));
        $parentId = inputInt('parent_id', 0);

        // Validation : relation dans la whitelist
        if (!isset(self::RELATIONS[$relationKey])) {
            jsonResponse(['error' => 'Relation inconnue ou non autorisée'], 400);
        }

        // parent_id = 0 → retourner liste vide (parent pas encore choisi)
        if ($parentId <= 0) {
            jsonResponse(['items' => []]);
        }

        $rel = self::RELATIONS[$relationKey];
        $table = $rel['table'];
        $fk = $rel['fk'];
        $idField = $rel['id_field'] ?? 'id';
        $labelExpr = $rel['label_expr'];
        $extraWhere = $rel['extra_where'] ?? '';
        $orderBy = $rel['order_by'] ?? $labelExpr;

        // Construction de la requête (toutes les valeurs de whitelist sont safes)
        $sql = "SELECT $idField AS id, $labelExpr AS label
                FROM `$table`
                WHERE cabinet_id = ?
                  AND $fk = ?";

        if ($extraWhere !== '') {
            $sql .= " AND ($extraWhere)";
        }

        $sql .= " ORDER BY $orderBy LIMIT 500";

        try {
            $db = Database::getInstance();
            $stmt = $db->prepare($sql);
            $stmt->execute([$cabinetId, $parentId]);
            $items = $stmt->fetchAll();

            jsonResponse(['items' => $items]);
        } catch (Throwable $e) {
            error_log('CascadeController::get error: ' . $e->getMessage());
            jsonResponse(['error' => 'Erreur lors du chargement'], 500);
        }
    }

    /**
     * Liste des relations disponibles (debug/dev).
     */
    public function relations(): void
    {
        if (!Auth::check()) {
            jsonResponse(['error' => 'Auth requise'], 401);
        }

        $list = array_keys(self::RELATIONS);
        jsonResponse(['relations' => $list]);
    }
}
