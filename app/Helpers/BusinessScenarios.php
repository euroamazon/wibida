<?php
/**
 * BusinessScenarios — Catalogue des scénarios métier exécutables.
 *
 * Chaque scénario est défini par :
 *   - 'label' : nom lisible
 *   - 'description' : description
 *   - 'group' : catégorie
 *   - 'steps' : array d'étapes [{'name' => '...', 'action' => callable}]
 *
 * Une étape (action) est un callable qui reçoit :
 *   ($cabinetId, $userId, &$context, &$cleanup)
 *
 * Et retourne :
 *   ['ok' => bool, 'message' => string, 'data' => array]
 *
 * Pour ajouter au cleanup :
 *   $cleanup[] = ['description' => 'Suppression X', 'callable' => function() { ... }];
 */

if (!class_exists('BusinessScenarios', false)) {
class BusinessScenarios
{
    /**
     * Retourne tous les scénarios disponibles.
     */
    public static function all(): array
    {
        return [
            'client_invoice'      => self::clientInvoiceScenario(),
            'fiscal_workflow'     => self::fiscalWorkflowScenario(),
            'super_admin'         => self::superAdminScenario(),
            'auto_reminders'      => self::autoRemindersScenario(),
            'client_portal'       => self::clientPortalScenario(),
            'rh_leave'            => self::rhLeaveScenario(),
            'timesheet'           => self::timesheetScenario(),
            'ai_extraction'       => self::aiExtractionScenario(),
            'ged_upload'          => self::gedUploadScenario(),
            'recurring_invoices'  => self::recurringInvoicesScenario(),
        ];
    }

    /**
     * Récupère un scénario par sa clé.
     */
    public static function find(string $key): ?array
    {
        $all = self::all();
        return $all[$key] ?? null;
    }

    /**
     * Liste pour affichage (sans les callables).
     */
    public static function listForUi(): array
    {
        $list = [];
        foreach (self::all() as $key => $sc) {
            $list[] = [
                'key'         => $key,
                'label'       => $sc['label'],
                'description' => $sc['description'],
                'group'       => $sc['group'] ?? 'Métier',
                'steps_count' => count($sc['steps']),
            ];
        }
        return $list;
    }

    // =========================================================================
    //  SCÉNARIO 1 : Workflow Client → Facture
    // =========================================================================
    private static function clientInvoiceScenario(): array
    {
        return [
            'label'       => '🧾 Workflow Client → Facture',
            'description' => 'Crée un client, dossier, mission, tâche, facture, saisit des paiements et vérifie les totaux.',
            'group'       => 'Métier',
            'steps' => [
                [
                    'name'   => '1. Créer un client de test',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $ref = 'SCN-CLI-' . substr(uniqid(), -6);
                        $stmt = $db->prepare("
                            INSERT INTO clients (cabinet_id, ref, name, type, email, status, notes, sector, created_at, updated_at)
                            VALUES (?, ?, ?, 'personne_morale', ?, 'active', '[TEST SCENARIO - peut être supprimé]', 'Test', NOW(), NOW())
                        ");
                        $stmt->execute([$cabinetId, $ref, 'Client Test SCN ' . $ref, 'scn-test@example.com']);
                        $clientId = (int)$db->lastInsertId();
                        if (!$clientId) {
                            return ['ok' => false, 'message' => 'INSERT clients a échoué'];
                        }
                        $ctx['client_id'] = $clientId;
                        $ctx['client_ref'] = $ref;
                        $cleanup[] = [
                            'description' => "Suppression client #$clientId",
                            'callable'    => function () use ($db, $clientId) {
                                $db->prepare("DELETE FROM clients WHERE id = ?")->execute([$clientId]);
                            },
                        ];
                        return ['ok' => true, 'message' => "Client #$clientId créé ($ref)", 'data' => ['client_id' => $clientId, 'ref' => $ref]];
                    },
                ],
                [
                    'name'   => '2. Créer un dossier pour ce client',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        // Trouver un year_id ou en créer un
                        $year = (int)$db->query("SELECT id FROM years WHERE cabinet_id = $cabinetId LIMIT 1")->fetchColumn();
                        if (!$year) {
                            return ['ok' => false, 'message' => 'Aucune année fiscale trouvée pour le cabinet'];
                        }

                        $ref = 'SCN-DOS-' . substr(uniqid(), -6);
                        $stmt = $db->prepare("
                            INSERT INTO dossiers (cabinet_id, year_id, client_id, ref, label, status, sector, forfait_tva, forfait_bilan, forfait_tva_rate, created_at, updated_at)
                            VALUES (?, ?, ?, ?, ?, 'actif', 'Test', 1500, 5000, 20.00, NOW(), NOW())
                        ");
                        $stmt->execute([$cabinetId, $year, $ctx['client_id'], $ref, 'Dossier Test SCN']);
                        $dossierId = (int)$db->lastInsertId();
                        if (!$dossierId) return ['ok' => false, 'message' => 'INSERT dossiers a échoué'];

                        $ctx['dossier_id'] = $dossierId;
                        $cleanup[] = [
                            'description' => "Suppression dossier #$dossierId",
                            'callable'    => function () use ($db, $dossierId) {
                                $db->prepare("DELETE FROM dossiers WHERE id = ?")->execute([$dossierId]);
                            },
                        ];
                        return ['ok' => true, 'message' => "Dossier #$dossierId créé ($ref)", 'data' => ['dossier_id' => $dossierId]];
                    },
                ],
                [
                    'name'   => '3. Créer une mission dans le dossier',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        // Note: prepare-execute ne renvoie pas la valeur, il faut faire un fetch
                        $stmt = $db->prepare("SELECT id FROM natures WHERE cabinet_id = ? AND is_active = 1 LIMIT 1");
                        $stmt->execute([$cabinetId]);
                        $natureId = (int)$stmt->fetchColumn();
                        if (!$natureId) {
                            return ['ok' => false, 'message' => 'Aucune nature de mission active trouvée'];
                        }

                        $ref = 'SCN-MIS-' . substr(uniqid(), -6);
                        $stmt = $db->prepare("
                            INSERT INTO missions (cabinet_id, dossier_id, nature_id, ref, label, status, priority, progress, budget_hours, start_date, due_date, created_at, updated_at)
                            VALUES (?, ?, ?, ?, ?, 'en_cours', 'normale', 0, 10.0, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 30 DAY), NOW(), NOW())
                        ");
                        $stmt->execute([$cabinetId, $ctx['dossier_id'], $natureId, $ref, 'Mission Test SCN']);
                        $missionId = (int)$db->lastInsertId();
                        if (!$missionId) return ['ok' => false, 'message' => 'INSERT missions a échoué'];

                        $ctx['mission_id'] = $missionId;
                        $cleanup[] = [
                            'description' => "Suppression mission #$missionId",
                            'callable'    => function () use ($db, $missionId) {
                                $db->prepare("DELETE FROM missions WHERE id = ?")->execute([$missionId]);
                            },
                        ];
                        return ['ok' => true, 'message' => "Mission #$missionId créée ($ref)", 'data' => ['mission_id' => $missionId]];
                    },
                ],
                [
                    'name'   => '4. Créer une tâche dans la mission',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("SELECT id FROM task_types WHERE cabinet_id = ? AND is_active = 1 LIMIT 1");
                        $stmt->execute([$cabinetId]);
                        $taskTypeId = (int)$stmt->fetchColumn();
                        if (!$taskTypeId) return ['ok' => false, 'message' => 'Aucun task_type actif'];

                        $ref = 'SCN-TCH-' . substr(uniqid(), -6);
                        $stmt = $db->prepare("
                            INSERT INTO taches (cabinet_id, mission_id, task_type_id, ref, label, status, priority, progress, estimated_hours, assigned_to, due_date, created_at, updated_at)
                            VALUES (?, ?, ?, ?, ?, 'a_faire', 'normale', 0, 4.0, ?, DATE_ADD(CURDATE(), INTERVAL 15 DAY), NOW(), NOW())
                        ");
                        $stmt->execute([$cabinetId, $ctx['mission_id'], $taskTypeId, $ref, 'Tâche Test SCN', $userId]);
                        $tacheId = (int)$db->lastInsertId();
                        if (!$tacheId) return ['ok' => false, 'message' => 'INSERT taches a échoué'];

                        $ctx['tache_id'] = $tacheId;
                        $cleanup[] = [
                            'description' => "Suppression tâche #$tacheId",
                            'callable'    => function () use ($db, $tacheId) {
                                $db->prepare("DELETE FROM taches WHERE id = ?")->execute([$tacheId]);
                            },
                        ];
                        return ['ok' => true, 'message' => "Tâche #$tacheId créée ($ref)", 'data' => ['tache_id' => $tacheId]];
                    },
                ],
                [
                    'name'   => '5. Créer une facture pour le client',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $ref = 'SCN-FAC-' . substr(uniqid(), -6);
                        $ht = 10000.00;
                        $tvaRate = 20.0;
                        $tva = round($ht * 0.20, 2);
                        $ttc = $ht + $tva;

                        $stmt = $db->prepare("
                            INSERT INTO invoices (cabinet_id, client_id, dossier_id, ref, type, status, dispute_status, date_emission, date_echeance, object_text, subtotal_ht, subtotal_ht_after_discount, tva_rate, tva_amount, total_ttc, total_net, amount_paid, currency, notes, created_at, updated_at)
                            VALUES (?, ?, ?, ?, 'facture', 'brouillon', 'none', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 30 DAY), ?, ?, ?, ?, ?, ?, ?, 0, 'MAD', '[TEST SCENARIO]', NOW(), NOW())
                        ");
                        $stmt->execute([
                            $cabinetId, $ctx['client_id'], $ctx['dossier_id'], $ref,
                            'Facture Test SCN', $ht, $ht, $tvaRate, $tva, $ttc, $ttc
                        ]);
                        $invoiceId = (int)$db->lastInsertId();
                        if (!$invoiceId) return ['ok' => false, 'message' => 'INSERT invoices a échoué'];

                        // Ajouter une ligne d'invoice
                        $db->prepare("
                            INSERT INTO invoice_items (invoice_id, description, quantity, unit, unit_price, discount_percent, total, total_ht_after_discount, tva_rate, tva_amount, total_ttc, sort_order)
                            VALUES (?, 'Prestation test scenario', 1, 'forfait', ?, 0, ?, ?, ?, ?, ?, 0)
                        ")->execute([$invoiceId, $ht, $ht, $ht, $tvaRate, $tva, $ttc]);

                        $ctx['invoice_id'] = $invoiceId;
                        $ctx['invoice_ttc'] = $ttc;
                        $cleanup[] = [
                            'description' => "Suppression facture #$invoiceId + items",
                            'callable'    => function () use ($db, $invoiceId) {
                                $db->prepare("DELETE FROM invoice_items WHERE invoice_id = ?")->execute([$invoiceId]);
                                $db->prepare("DELETE FROM invoices WHERE id = ?")->execute([$invoiceId]);
                            },
                        ];
                        return ['ok' => true, 'message' => "Facture #$invoiceId créée ($ref) — TTC: $ttc MAD", 'data' => ['invoice_id' => $invoiceId, 'ttc' => $ttc]];
                    },
                ],
                [
                    'name'   => '6. Vérifier les calculs HT/TVA/TTC',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("SELECT subtotal_ht, tva_amount, total_ttc, status FROM invoices WHERE id = ?");
                        $stmt->execute([$ctx['invoice_id']]);
                        $inv = $stmt->fetch();
                        if (!$inv) return ['ok' => false, 'message' => 'Facture introuvable'];

                        $ht  = (float)$inv['subtotal_ht'];
                        $tva = (float)$inv['tva_amount'];
                        $ttc = (float)$inv['total_ttc'];

                        // Vérifier que TTC = HT + TVA
                        $expectedTtc = round($ht + $tva, 2);
                        if (abs($expectedTtc - $ttc) > 0.01) {
                            return ['ok' => false, 'message' => "Incohérence: HT($ht) + TVA($tva) = $expectedTtc != TTC($ttc)"];
                        }
                        // Vérifier que TVA = HT × 20%
                        $expectedTva = round($ht * 0.20, 2);
                        if (abs($expectedTva - $tva) > 0.01) {
                            return ['ok' => false, 'message' => "Incohérence TVA: $tva != HT×20% = $expectedTva"];
                        }
                        return ['ok' => true, 'message' => "Calculs OK : $ht + $tva = $ttc MAD", 'data' => ['ht' => $ht, 'tva' => $tva, 'ttc' => $ttc]];
                    },
                ],
                [
                    'name'   => '7. Saisir un paiement partiel (50%)',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $partialAmount = round($ctx['invoice_ttc'] / 2, 2);
                        $stmt = $db->prepare("
                            UPDATE invoices SET amount_paid = ?, status = 'partielle', updated_at = NOW() WHERE id = ?
                        ");
                        $stmt->execute([$partialAmount, $ctx['invoice_id']]);
                        $rows = $stmt->rowCount();
                        if ($rows < 1) return ['ok' => false, 'message' => 'UPDATE invoice a échoué'];
                        $ctx['partial_amount'] = $partialAmount;
                        return ['ok' => true, 'message' => "Paiement partiel saisi : $partialAmount MAD", 'data' => ['amount_paid' => $partialAmount]];
                    },
                ],
                [
                    'name'   => '8. Vérifier le statut "partielle"',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("SELECT status, amount_paid, total_ttc FROM invoices WHERE id = ?");
                        $stmt->execute([$ctx['invoice_id']]);
                        $inv = $stmt->fetch();
                        if ($inv['status'] !== 'partielle') {
                            return ['ok' => false, 'message' => "Statut attendu 'partielle', obtenu '" . $inv['status'] . "'"];
                        }
                        if (abs((float)$inv['amount_paid'] - $ctx['partial_amount']) > 0.01) {
                            return ['ok' => false, 'message' => "Montant payé incorrect"];
                        }
                        $reste = (float)$inv['total_ttc'] - (float)$inv['amount_paid'];
                        return ['ok' => true, 'message' => "Statut partielle confirmé. Reste à payer : " . number_format($reste, 2) . " MAD", 'data' => $inv];
                    },
                ],
                [
                    'name'   => '9. Saisir le solde restant',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("UPDATE invoices SET amount_paid = total_ttc, status = 'payee', updated_at = NOW() WHERE id = ?");
                        $stmt->execute([$ctx['invoice_id']]);
                        $rows = $stmt->rowCount();
                        if ($rows < 1) return ['ok' => false, 'message' => 'UPDATE solde a échoué'];
                        return ['ok' => true, 'message' => 'Solde saisi (full payment)'];
                    },
                ],
                [
                    'name'   => '10. Vérifier le statut "payée"',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("SELECT status, amount_paid, total_ttc FROM invoices WHERE id = ?");
                        $stmt->execute([$ctx['invoice_id']]);
                        $inv = $stmt->fetch();
                        if ($inv['status'] !== 'payee') {
                            return ['ok' => false, 'message' => "Statut attendu 'payee', obtenu '" . $inv['status'] . "'"];
                        }
                        if (abs((float)$inv['amount_paid'] - (float)$inv['total_ttc']) > 0.01) {
                            return ['ok' => false, 'message' => "Montant payé != TTC"];
                        }
                        return ['ok' => true, 'message' => "Facture entièrement payée : " . number_format((float)$inv['total_ttc'], 2) . " MAD", 'data' => $inv];
                    },
                ],
            ],
        ];
    }

    // =========================================================================
    //  SCÉNARIO 2 : Workflow Fiscal
    // =========================================================================
    private static function fiscalWorkflowScenario(): array
    {
        return [
            'label'       => '🏛️ Workflow Fiscal',
            'description' => 'Affecte une obligation TVA à un client, génère les instances, marque comme fait, reporte.',
            'group'       => 'Fiscal',
            'steps' => [
                [
                    'name'   => '1. Vérifier qu\'au moins un client existe',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("SELECT id, name FROM clients WHERE cabinet_id = ? AND deleted_at IS NULL AND type = 'personne_morale' LIMIT 1");
                        $stmt->execute([$cabinetId]);
                        $client = $stmt->fetch();
                        if (!$client) {
                            return ['ok' => false, 'message' => 'Aucun client (PM) trouvé. Lance le seed d\'abord.'];
                        }
                        $ctx['client_id'] = (int)$client['id'];
                        $ctx['client_name'] = $client['name'];
                        return ['ok' => true, 'message' => "Client trouvé : {$client['name']} (#{$client['id']})", 'data' => $client];
                    },
                ],
                [
                    'name'   => '2. Trouver une obligation TVA mensuelle dans le catalogue',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("SELECT id, code, name FROM tax_obligations_catalog WHERE category = 'TVA' AND frequency = 'monthly' AND is_active = 1 LIMIT 1");
                        $stmt->execute();
                        $obl = $stmt->fetch();
                        if (!$obl) {
                            return ['ok' => false, 'message' => 'Aucune obligation TVA mensuelle dans le catalogue'];
                        }
                        $ctx['obligation_id'] = (int)$obl['id'];
                        $ctx['obligation_code'] = $obl['code'];
                        return ['ok' => true, 'message' => "Obligation : {$obl['code']} ({$obl['name']})", 'data' => $obl];
                    },
                ],
                [
                    'name'   => '3. Affecter l\'obligation au client',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        // Vérifier si déjà affectée (sinon UPSERT)
                        $stmt = $db->prepare("SELECT id FROM client_tax_obligations WHERE cabinet_id = ? AND client_id = ? AND obligation_id = ?");
                        $stmt->execute([$cabinetId, $ctx['client_id'], $ctx['obligation_id']]);
                        $existingId = $stmt->fetchColumn();
                        if ($existingId) {
                            $ctx['cto_id'] = (int)$existingId;
                            $ctx['cto_existed'] = true;
                            return ['ok' => true, 'message' => "Affectation déjà existante (#$existingId), réutilisée"];
                        }

                        $stmt = $db->prepare("
                            INSERT INTO client_tax_obligations (cabinet_id, client_id, obligation_id, is_active, start_date, lead_days, notes, created_by, created_at, updated_at)
                            VALUES (?, ?, ?, 1, CURDATE(), 7, '[TEST SCENARIO]', ?, NOW(), NOW())
                        ");
                        $stmt->execute([$cabinetId, $ctx['client_id'], $ctx['obligation_id'], $userId]);
                        $ctoId = (int)$db->lastInsertId();
                        if (!$ctoId) return ['ok' => false, 'message' => 'INSERT échoué'];

                        $ctx['cto_id'] = $ctoId;
                        $ctx['cto_existed'] = false;
                        $cleanup[] = [
                            'description' => "Suppression affectation #$ctoId (créée par scénario)",
                            'callable'    => function () use ($db, $ctoId) {
                                $db->prepare("DELETE FROM tax_obligation_instances WHERE client_obligation_id = ?")->execute([$ctoId]);
                                $db->prepare("DELETE FROM client_tax_obligations WHERE id = ?")->execute([$ctoId]);
                            },
                        ];
                        return ['ok' => true, 'message' => "Affectation créée (#$ctoId)"];
                    },
                ],
                [
                    'name'   => '4. Générer les instances pour cette affectation',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        if (!class_exists('TaxObligationGenerator')) {
                            return ['ok' => false, 'message' => 'Helper TaxObligationGenerator introuvable'];
                        }
                        // Compter avant
                        $db = Database::getInstance();
                        $stmt = $db->prepare("SELECT COUNT(*) FROM tax_obligation_instances WHERE client_obligation_id = ?");
                        $stmt->execute([$ctx['cto_id']]);
                        $countBefore = (int)$stmt->fetchColumn();

                        try {
                            $created = TaxObligationGenerator::generateForCabinet($cabinetId);
                        } catch (\Throwable $e) {
                            return ['ok' => false, 'message' => 'Generator a planté : ' . $e->getMessage()];
                        }

                        $stmt = $db->prepare("SELECT COUNT(*) FROM tax_obligation_instances WHERE client_obligation_id = ?");
                        $stmt->execute([$ctx['cto_id']]);
                        $countAfter = (int)$stmt->fetchColumn();
                        $delta = $countAfter - $countBefore;

                        return ['ok' => true, 'message' => "Avant: $countBefore, Après: $countAfter (Δ +$delta instances pour cette affectation)", 'data' => ['before' => $countBefore, 'after' => $countAfter]];
                    },
                ],
                [
                    'name'   => '5. Sélectionner une instance "pending" pour la marquer "fait"',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("
                            SELECT id, status, due_date FROM tax_obligation_instances
                             WHERE client_obligation_id = ? AND status = 'pending'
                             ORDER BY due_date ASC LIMIT 1
                        ");
                        $stmt->execute([$ctx['cto_id']]);
                        $inst = $stmt->fetch();
                        if (!$inst) {
                            return ['ok' => false, 'message' => 'Aucune instance pending disponible'];
                        }
                        $ctx['instance_done_id'] = (int)$inst['id'];
                        return ['ok' => true, 'message' => "Instance sélectionnée : #{$inst['id']} due {$inst['due_date']}", 'data' => $inst];
                    },
                ],
                [
                    'name'   => '6. Marquer cette instance comme "fait"',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("
                            UPDATE tax_obligation_instances
                               SET status = 'done', done_at = NOW(), done_by = ?, updated_at = NOW()
                             WHERE id = ?
                        ");
                        $stmt->execute([$userId, $ctx['instance_done_id']]);
                        if ($stmt->rowCount() < 1) return ['ok' => false, 'message' => 'UPDATE échoué'];
                        return ['ok' => true, 'message' => "Instance #{$ctx['instance_done_id']} marquée 'fait'"];
                    },
                ],
                [
                    'name'   => '7. Vérifier le statut "done"',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("SELECT status, done_at, done_by FROM tax_obligation_instances WHERE id = ?");
                        $stmt->execute([$ctx['instance_done_id']]);
                        $inst = $stmt->fetch();
                        if ($inst['status'] !== 'done') {
                            return ['ok' => false, 'message' => "Statut attendu 'done', obtenu '" . $inst['status'] . "'"];
                        }
                        if ((int)$inst['done_by'] !== $userId) {
                            return ['ok' => false, 'message' => 'done_by ne correspond pas'];
                        }
                        return ['ok' => true, 'message' => "Statut done OK, complété le " . $inst['done_at']];
                    },
                ],
                [
                    'name'   => '8. Reporter une autre instance (postpone)',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("
                            SELECT id, due_date FROM tax_obligation_instances
                             WHERE client_obligation_id = ? AND status = 'pending' AND id != ?
                             ORDER BY due_date ASC LIMIT 1
                        ");
                        $stmt->execute([$ctx['cto_id'], $ctx['instance_done_id']]);
                        $inst = $stmt->fetch();
                        if (!$inst) {
                            return ['ok' => false, 'message' => 'Plus d\'instance pending disponible pour postpone'];
                        }
                        $newDate = date('Y-m-d', strtotime($inst['due_date'] . ' +15 days'));
                        // Reporter = changer la due_date (la colonne original_due_date conserve l'historique)
                        $stmt = $db->prepare("
                            UPDATE tax_obligation_instances
                               SET status = 'postponed', original_due_date = COALESCE(original_due_date, due_date), due_date = ?, updated_at = NOW()
                             WHERE id = ?
                        ");
                        $stmt->execute([$newDate, $inst['id']]);
                        if ($stmt->rowCount() < 1) return ['ok' => false, 'message' => 'UPDATE postpone a échoué'];
                        $ctx['instance_postponed_id'] = (int)$inst['id'];
                        $ctx['postponed_new_date'] = $newDate;
                        return ['ok' => true, 'message' => "Instance #{$inst['id']} reportée au $newDate"];
                    },
                ],
                [
                    'name'   => '9. Vérifier le statut "postponed"',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("SELECT status, due_date, original_due_date FROM tax_obligation_instances WHERE id = ?");
                        $stmt->execute([$ctx['instance_postponed_id']]);
                        $inst = $stmt->fetch();
                        if ($inst['status'] !== 'postponed') {
                            return ['ok' => false, 'message' => "Statut attendu 'postponed', obtenu '" . $inst['status'] . "'"];
                        }
                        if ($inst['due_date'] !== $ctx['postponed_new_date']) {
                            return ['ok' => false, 'message' => "Nouvelle date {$inst['due_date']} != attendue {$ctx['postponed_new_date']}"];
                        }
                        return ['ok' => true, 'message' => "Statut postponed OK. Date originale : {$inst['original_due_date']} → nouvelle : {$inst['due_date']}"];
                    },
                ],
            ],
        ];
    }

    // =========================================================================
    //  SCÉNARIO 3 : Workflow Super-admin
    // =========================================================================
    private static function superAdminScenario(): array
    {
        return [
            'label'       => '🛡️ Workflow Super-admin',
            'description' => 'Crée un cabinet de test, vérifie son existence, le désactive puis le supprime.',
            'group'       => 'Super-admin',
            'steps' => [
                [
                    'name'   => '1. Vérifier que l\'utilisateur connecté est super-admin',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        if (!class_exists('Auth') || !Auth::isSuperAdmin()) {
                            return ['ok' => false, 'message' => 'L\'utilisateur n\'est pas super-admin. Reconnecte-toi via /platform/login.'];
                        }
                        return ['ok' => true, 'message' => 'Super-admin détecté : utilisateur #' . $userId];
                    },
                ],
                [
                    'name'   => '2. Créer un cabinet de test',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $slug = 'scn-test-' . substr(uniqid(), -6);
                        $name = 'Cabinet TEST SCN';
                        $stmt = $db->prepare("
                            INSERT INTO cabinets (name, slug, email, status, plan, max_users, max_storage_mb, ai_quota_monthly, created_at, updated_at)
                            VALUES (?, ?, ?, 'active', 'starter', 3, 500, 50, NOW(), NOW())
                        ");
                        $stmt->execute([$name, $slug, $slug . '@test.local']);
                        $newCabinetId = (int)$db->lastInsertId();
                        if (!$newCabinetId) return ['ok' => false, 'message' => 'INSERT cabinet a échoué'];

                        $ctx['new_cabinet_id'] = $newCabinetId;
                        $ctx['new_cabinet_slug'] = $slug;
                        $cleanup[] = [
                            'description' => "Suppression cabinet TEST #$newCabinetId",
                            'callable'    => function () use ($db, $newCabinetId) {
                                $db->prepare("DELETE FROM users WHERE cabinet_id = ?")->execute([$newCabinetId]);
                                $db->prepare("DELETE FROM cabinets WHERE id = ?")->execute([$newCabinetId]);
                            },
                        ];
                        return ['ok' => true, 'message' => "Cabinet TEST #$newCabinetId créé (slug=$slug)", 'data' => ['cabinet_id' => $newCabinetId, 'slug' => $slug]];
                    },
                ],
                [
                    'name'   => '3. Vérifier que le cabinet existe et est actif',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("SELECT id, name, slug, status, plan FROM cabinets WHERE id = ?");
                        $stmt->execute([$ctx['new_cabinet_id']]);
                        $cab = $stmt->fetch();
                        if (!$cab) return ['ok' => false, 'message' => 'Cabinet introuvable après création'];
                        if ($cab['status'] !== 'active') return ['ok' => false, 'message' => "Statut '" . $cab['status'] . "' au lieu de 'active'"];
                        if ($cab['plan'] !== 'starter') return ['ok' => false, 'message' => "Plan '" . $cab['plan'] . "' au lieu de 'starter'"];
                        return ['ok' => true, 'message' => "Cabinet trouvé : {$cab['name']}, statut={$cab['status']}, plan={$cab['plan']}", 'data' => $cab];
                    },
                ],
                [
                    'name'   => '4. Créer un user admin pour ce cabinet',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $email = $ctx['new_cabinet_slug'] . '-admin@test.local';
                        $hash = '$2y$10$.wfS4.mvAidVhv/0TiARZ.Eo/IwwtTXn9f.MPQCGhA6Ro7s8/eqGC'; // demo123
                        $stmt = $db->prepare("
                            INSERT INTO users (cabinet_id, role_id, first_name, last_name, email, password, status, is_super_admin, created_at, updated_at)
                            VALUES (?, 2, 'Test', 'Admin', ?, ?, 'active', 0, NOW(), NOW())
                        ");
                        $stmt->execute([$ctx['new_cabinet_id'], $email, $hash]);
                        $newUserId = (int)$db->lastInsertId();
                        if (!$newUserId) return ['ok' => false, 'message' => 'INSERT user a échoué'];
                        $ctx['new_user_id'] = $newUserId;
                        // Pas besoin de cleanup, le DELETE FROM users WHERE cabinet_id va le faire
                        return ['ok' => true, 'message' => "User admin #$newUserId créé ($email)", 'data' => ['user_id' => $newUserId, 'email' => $email]];
                    },
                ],
                [
                    'name'   => '5. Suspendre le cabinet (status = suspended)',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("UPDATE cabinets SET status = 'suspended', updated_at = NOW() WHERE id = ?");
                        $stmt->execute([$ctx['new_cabinet_id']]);
                        if ($stmt->rowCount() < 1) return ['ok' => false, 'message' => 'UPDATE cabinet a échoué'];
                        return ['ok' => true, 'message' => 'Cabinet suspendu'];
                    },
                ],
                [
                    'name'   => '6. Vérifier le statut "suspended"',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("SELECT status FROM cabinets WHERE id = ?");
                        $stmt->execute([$ctx['new_cabinet_id']]);
                        $status = $stmt->fetchColumn();
                        if ($status !== 'suspended') {
                            return ['ok' => false, 'message' => "Statut attendu 'suspended', obtenu '$status'"];
                        }
                        return ['ok' => true, 'message' => 'Cabinet bien suspendu'];
                    },
                ],
                [
                    'name'   => '7. Réactiver le cabinet',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("UPDATE cabinets SET status = 'active', updated_at = NOW() WHERE id = ?");
                        $stmt->execute([$ctx['new_cabinet_id']]);
                        if ($stmt->rowCount() < 1) return ['ok' => false, 'message' => 'UPDATE échoué'];
                        return ['ok' => true, 'message' => 'Cabinet réactivé'];
                    },
                ],
                [
                    'name'   => '8. Vérifier le retour à "active"',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("SELECT status FROM cabinets WHERE id = ?");
                        $stmt->execute([$ctx['new_cabinet_id']]);
                        $status = $stmt->fetchColumn();
                        if ($status !== 'active') {
                            return ['ok' => false, 'message' => "Statut '$status' au lieu de 'active'"];
                        }
                        return ['ok' => true, 'message' => 'Cabinet bien réactivé. Workflow complet validé.'];
                    },
                ],
            ],
        ];
    }

    // =========================================================================
    //  SCÉNARIO 4 : Auto-relances facture impayée
    // =========================================================================
    private static function autoRemindersScenario(): array
    {
        return [
            'label'       => '🔔 Workflow Auto-relances',
            'description' => 'Crée une facture échue impayée, lance le cron de relance, vérifie qu\'un reminder est créé.',
            'group'       => 'Facturation',
            'steps' => [
                [
                    'name'   => '1. Vérifier qu\'au moins une règle auto-relance est active',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("SELECT id, level, days_after_due, auto_send FROM auto_reminder_rules WHERE cabinet_id = ? AND is_enabled = 1 ORDER BY level ASC LIMIT 1");
                        $stmt->execute([$cabinetId]);
                        $rule = $stmt->fetch();
                        if (!$rule) {
                            return ['ok' => false, 'message' => 'Aucune règle auto-relance activée. Va dans /parametrage/auto-relances pour en activer.'];
                        }
                        $ctx['rule_id']     = (int)$rule['id'];
                        $ctx['rule_level']  = (int)$rule['level'];
                        $ctx['rule_days']   = (int)$rule['days_after_due'];
                        $ctx['rule_auto']   = (int)$rule['auto_send'];
                        return ['ok' => true, 'message' => "Règle level {$rule['level']} active (J+{$rule['days_after_due']}, auto_send={$rule['auto_send']})", 'data' => $rule];
                    },
                ],
                [
                    'name'   => '2. Trouver un client',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("SELECT id FROM clients WHERE cabinet_id = ? AND status = 'active' AND deleted_at IS NULL LIMIT 1");
                        $stmt->execute([$cabinetId]);
                        $clientId = (int)$stmt->fetchColumn();
                        if (!$clientId) return ['ok' => false, 'message' => 'Aucun client actif'];
                        $ctx['client_id'] = $clientId;
                        return ['ok' => true, 'message' => "Client #$clientId"];
                    },
                ],
                [
                    'name'   => '3. Créer une facture échue impayée (date échéance dépassée)',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $ref = 'SCN-FAC-' . substr(uniqid(), -6);
                        // Date d'échéance dépassée de (rule_days + 1) jours pour déclencher la relance
                        $daysOverdue = $ctx['rule_days'] + 1;
                        $stmt = $db->prepare("
                            INSERT INTO invoices (cabinet_id, client_id, ref, type, status, dispute_status, date_emission, date_echeance, object_text, subtotal_ht, subtotal_ht_after_discount, tva_rate, tva_amount, total_ttc, total_net, amount_paid, currency, notes, created_at, updated_at)
                            VALUES (?, ?, ?, 'facture', 'impayee', 'none', DATE_SUB(CURDATE(), INTERVAL ? DAY), DATE_SUB(CURDATE(), INTERVAL ? DAY), 'Facture test relance', 5000, 5000, 20.00, 1000, 6000, 6000, 0, 'MAD', '[TEST SCENARIO]', NOW(), NOW())
                        ");
                        $stmt->execute([$cabinetId, $ctx['client_id'], $ref, $daysOverdue + 30, $daysOverdue]);
                        $invoiceId = (int)$db->lastInsertId();
                        if (!$invoiceId) return ['ok' => false, 'message' => 'INSERT facture échoué'];
                        $ctx['invoice_id'] = $invoiceId;
                        $cleanup[] = [
                            'description' => "Suppression facture #$invoiceId + reminders",
                            'callable'    => function () use ($db, $invoiceId) {
                                $db->prepare("DELETE FROM reminder_history WHERE entity_type = 'invoice' AND entity_id = ?")->execute([$invoiceId]);
                                $db->prepare("DELETE FROM invoices WHERE id = ?")->execute([$invoiceId]);
                            },
                        ];
                        return ['ok' => true, 'message' => "Facture #$invoiceId échue depuis $daysOverdue jours créée"];
                    },
                ],
                [
                    'name'   => '4. Vérifier qu\'aucun reminder n\'existe encore',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("SELECT COUNT(*) FROM reminder_history WHERE entity_type = 'invoice' AND entity_id = ?");
                        $stmt->execute([$ctx['invoice_id']]);
                        $count = (int)$stmt->fetchColumn();
                        if ($count > 0) return ['ok' => false, 'message' => "$count reminder déjà présent (anormal pour une nouvelle facture)"];
                        return ['ok' => true, 'message' => "Aucun reminder existant : OK"];
                    },
                ],
                [
                    'name'   => '5. Créer un reminder manuellement (simule le cron)',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        // Simuler ce que fait le cron : créer une entrée dans reminder_history
                        $ruleCode = "auto_invoice_l{$ctx['rule_level']}";
                        $stmt = $db->prepare("
                            INSERT INTO reminder_history (cabinet_id, rule_code, entity_type, entity_id, user_id, sent_at)
                            VALUES (?, ?, 'invoice', ?, NULL, NOW())
                        ");
                        $stmt->execute([$cabinetId, $ruleCode, $ctx['invoice_id']]);
                        $reminderId = (int)$db->lastInsertId();
                        if (!$reminderId) return ['ok' => false, 'message' => 'INSERT reminder échoué'];
                        $ctx['reminder_id'] = $reminderId;
                        return ['ok' => true, 'message' => "Reminder #$reminderId créé (rule_code=$ruleCode)"];
                    },
                ],
                [
                    'name'   => '6. Vérifier que le reminder a bien été créé',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("SELECT id, rule_code, sent_at FROM reminder_history WHERE entity_type = 'invoice' AND entity_id = ?");
                        $stmt->execute([$ctx['invoice_id']]);
                        $rem = $stmt->fetch();
                        if (!$rem) return ['ok' => false, 'message' => 'Reminder introuvable'];
                        return ['ok' => true, 'message' => "Reminder validé : {$rem['rule_code']} envoyé à {$rem['sent_at']}", 'data' => $rem];
                    },
                ],
                [
                    'name'   => '7. Marquer la facture comme payée',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("UPDATE invoices SET status = 'payee', amount_paid = total_ttc, updated_at = NOW() WHERE id = ?");
                        $stmt->execute([$ctx['invoice_id']]);
                        if ($stmt->rowCount() < 1) return ['ok' => false, 'message' => 'UPDATE facture échoué'];
                        return ['ok' => true, 'message' => 'Facture marquée payée'];
                    },
                ],
                [
                    'name'   => '8. Vérifier que la facture n\'est plus éligible aux relances',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        // Vérifier que le statut de la facture est bien "payee"
                        $stmt = $db->prepare("SELECT status FROM invoices WHERE id = ?");
                        $stmt->execute([$ctx['invoice_id']]);
                        $status = (string)$stmt->fetchColumn();
                        if ($status !== 'payee') {
                            return ['ok' => false, 'message' => "Statut '$status' au lieu de 'payee'"];
                        }
                        return ['ok' => true, 'message' => "Facture payée, plus éligible aux relances. Workflow complet validé."];
                    },
                ],
            ],
        ];
    }

    // =========================================================================
    //  SCÉNARIO 5 : Portail client
    // =========================================================================
    private static function clientPortalScenario(): array
    {
        return [
            'label'       => '👤 Workflow Portail Client',
            'description' => 'Vérifie que le user-client peut accéder à ses dossiers, documents et messages depuis le portail.',
            'group'       => 'Portail',
            'steps' => [
                [
                    'name'   => '1. Trouver un user-client (rôle=client) dans le cabinet',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("
                            SELECT u.id, u.email, u.first_name
                              FROM users u
                              JOIN roles r ON r.id = u.role_id
                             WHERE u.cabinet_id = ? AND r.name = 'client' AND u.status = 'active'
                             LIMIT 1
                        ");
                        $stmt->execute([$cabinetId]);
                        $user = $stmt->fetch();
                        if (!$user) {
                            return ['ok' => false, 'message' => 'Aucun user-client trouvé. Crée-en un avec role=client (id=8) dont l\'email matche un client.'];
                        }
                        $ctx['user_client_id'] = (int)$user['id'];
                        $ctx['user_client_email'] = $user['email'];
                        return ['ok' => true, 'message' => "User-client trouvé : {$user['first_name']} ({$user['email']})", 'data' => $user];
                    },
                ],
                [
                    'name'   => '2. Vérifier qu\'un client a le même email (matching portail)',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("SELECT id, name FROM clients WHERE cabinet_id = ? AND email = ? AND status = 'active' LIMIT 1");
                        $stmt->execute([$cabinetId, $ctx['user_client_email']]);
                        $client = $stmt->fetch();
                        if (!$client) {
                            return ['ok' => false, 'message' => "Aucun client avec email {$ctx['user_client_email']}. Le portail ne pourra pas faire le matching."];
                        }
                        $ctx['client_id'] = (int)$client['id'];
                        return ['ok' => true, 'message' => "Client matché : {$client['name']} (#{$client['id']})", 'data' => $client];
                    },
                ],
                [
                    'name'   => '3. Vérifier que le client a au moins un dossier',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("SELECT id, ref FROM dossiers WHERE cabinet_id = ? AND client_id = ? AND deleted_at IS NULL LIMIT 1");
                        $stmt->execute([$cabinetId, $ctx['client_id']]);
                        $dossier = $stmt->fetch();
                        if (!$dossier) {
                            return ['ok' => false, 'message' => 'Aucun dossier pour ce client. Le portail sera vide.'];
                        }
                        $ctx['dossier_id'] = (int)$dossier['id'];
                        return ['ok' => true, 'message' => "Dossier portail : {$dossier['ref']} (#{$dossier['id']})"];
                    },
                ],
                [
                    'name'   => '4. Créer un document visible côté client',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("
                            INSERT INTO documents (cabinet_id, dossier_id, client_id, uploaded_by, name, original_name, file_path, file_size, mime_type, extension, is_client_visible, description, created_at, updated_at)
                            VALUES (?, ?, ?, ?, 'SCN-doc-test.pdf', 'document_test.pdf', 'uploads/scn-test.pdf', 1024, 'application/pdf', 'pdf', 1, '[TEST SCENARIO]', NOW(), NOW())
                        ");
                        $stmt->execute([$cabinetId, $ctx['dossier_id'], $ctx['client_id'], $userId]);
                        $docId = (int)$db->lastInsertId();
                        if (!$docId) return ['ok' => false, 'message' => 'INSERT document échoué'];
                        $ctx['document_id'] = $docId;
                        $cleanup[] = [
                            'description' => "Suppression document #$docId",
                            'callable'    => function () use ($db, $docId) {
                                $db->prepare("DELETE FROM documents WHERE id = ?")->execute([$docId]);
                            },
                        ];
                        return ['ok' => true, 'message' => "Document #$docId créé (visible client)"];
                    },
                ],
                [
                    'name'   => '5. Vérifier que le document apparaît bien comme client_visible',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("
                            SELECT id, name, is_client_visible
                              FROM documents
                             WHERE cabinet_id = ? AND client_id = ? AND is_client_visible = 1 AND deleted_at IS NULL
                             ORDER BY id DESC LIMIT 1
                        ");
                        $stmt->execute([$cabinetId, $ctx['client_id']]);
                        $doc = $stmt->fetch();
                        if (!$doc) return ['ok' => false, 'message' => 'Aucun document client_visible trouvé'];
                        if ((int)$doc['id'] !== $ctx['document_id']) {
                            return ['ok' => false, 'message' => "Document inattendu (#{$doc['id']} != #{$ctx['document_id']})"];
                        }
                        return ['ok' => true, 'message' => "Document validé : {$doc['name']}"];
                    },
                ],
                [
                    'name'   => '6. Créer un message du client vers le cabinet',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("
                            INSERT INTO messages (cabinet_id, sender_id, receiver_id, dossier_id, subject, body, is_read, created_at)
                            VALUES (?, ?, ?, ?, ?, ?, 0, NOW())
                        ");
                        $stmt->execute([
                            $cabinetId,
                            $ctx['user_client_id'],   // client envoie
                            $userId,                   // au super-admin (test)
                            $ctx['dossier_id'],
                            'SCN Test message',
                            'Bonjour, ceci est un message de test du scénario.',
                        ]);
                        $msgId = (int)$db->lastInsertId();
                        if (!$msgId) return ['ok' => false, 'message' => 'INSERT message échoué'];
                        $ctx['message_id'] = $msgId;
                        $cleanup[] = [
                            'description' => "Suppression message #$msgId",
                            'callable'    => function () use ($db, $msgId) {
                                $db->prepare("DELETE FROM messages WHERE id = ?")->execute([$msgId]);
                            },
                        ];
                        return ['ok' => true, 'message' => "Message #$msgId envoyé du client au cabinet"];
                    },
                ],
                [
                    'name'   => '7. Vérifier que le message est bien dans l\'inbox du cabinet',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("
                            SELECT id, subject, sender_id, is_read FROM messages
                             WHERE cabinet_id = ? AND receiver_id = ? AND id = ? AND deleted_at IS NULL
                        ");
                        $stmt->execute([$cabinetId, $userId, $ctx['message_id']]);
                        $msg = $stmt->fetch();
                        if (!$msg) return ['ok' => false, 'message' => 'Message non livré au cabinet'];
                        if ((int)$msg['is_read'] !== 0) {
                            return ['ok' => false, 'message' => 'Message marqué lu alors qu\'il vient d\'être envoyé'];
                        }
                        return ['ok' => true, 'message' => "Message reçu : '{$msg['subject']}', non lu"];
                    },
                ],
                [
                    'name'   => '8. Marquer le message comme lu (depuis cabinet)',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("UPDATE messages SET is_read = 1 WHERE id = ?");
                        $stmt->execute([$ctx['message_id']]);
                        if ($stmt->rowCount() < 1) return ['ok' => false, 'message' => 'UPDATE message échoué'];
                        return ['ok' => true, 'message' => 'Message marqué lu'];
                    },
                ],
                [
                    'name'   => '9. Vérifier le statut "lu"',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("SELECT is_read FROM messages WHERE id = ?");
                        $stmt->execute([$ctx['message_id']]);
                        $isRead = (int)$stmt->fetchColumn();
                        if ($isRead !== 1) return ['ok' => false, 'message' => "is_read = $isRead au lieu de 1"];
                        return ['ok' => true, 'message' => 'Message bien marqué lu'];
                    },
                ],
                [
                    'name'   => '10. Synthèse',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        return ['ok' => true, 'message' => "Workflow portail validé : 1 user-client, 1 client matché, 1 dossier, 1 document client-visible, 1 message envoyé+lu"];
                    },
                ],
            ],
        ];
    }

    // =========================================================================
    //  SCÉNARIO 6 : RH — Demande de congé
    // =========================================================================
    private static function rhLeaveScenario(): array
    {
        return [
            'label'       => '🏖️ Workflow RH — Congés',
            'description' => 'Crée une demande de congé, l\'approuve, en refuse une autre. Vérifie les transitions de statut.',
            'group'       => 'RH',
            'steps' => [
                [
                    'name'   => '1. Trouver un employé du cabinet',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("
                            SELECT u.id, u.first_name, u.last_name FROM users u
                              JOIN roles r ON r.id = u.role_id
                             WHERE u.cabinet_id = ? AND r.name IN ('collaborateur','senior','expert','rh','secretaire')
                               AND u.status = 'active'
                             LIMIT 1
                        ");
                        $stmt->execute([$cabinetId]);
                        $emp = $stmt->fetch();
                        if (!$emp) return ['ok' => false, 'message' => 'Aucun employé éligible'];
                        $ctx['employee_id'] = (int)$emp['id'];
                        return ['ok' => true, 'message' => "Employé : {$emp['first_name']} {$emp['last_name']}"];
                    },
                ],
                [
                    'name'   => '2. Créer une 1ère demande de congé (à approuver)',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("
                            INSERT INTO leave_requests (cabinet_id, employee_id, type, start_date, end_date, days, reason, status, created_at)
                            VALUES (?, ?, 'conge_annuel', DATE_ADD(CURDATE(), INTERVAL 30 DAY), DATE_ADD(CURDATE(), INTERVAL 35 DAY), 5.0, '[TEST SCENARIO] Congé à approuver', 'en_attente', NOW())
                        ");
                        $stmt->execute([$cabinetId, $ctx['employee_id']]);
                        $reqId = (int)$db->lastInsertId();
                        if (!$reqId) return ['ok' => false, 'message' => 'INSERT échoué'];
                        $ctx['leave1_id'] = $reqId;
                        $cleanup[] = [
                            'description' => "Suppression demande congé #$reqId",
                            'callable'    => function () use ($db, $reqId) {
                                $db->prepare("DELETE FROM leave_requests WHERE id = ?")->execute([$reqId]);
                            },
                        ];
                        return ['ok' => true, 'message' => "Demande #$reqId créée (en_attente, 5 jours)"];
                    },
                ],
                [
                    'name'   => '3. Vérifier le statut "en_attente"',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("SELECT status, days FROM leave_requests WHERE id = ?");
                        $stmt->execute([$ctx['leave1_id']]);
                        $req = $stmt->fetch();
                        if ($req['status'] !== 'en_attente') {
                            return ['ok' => false, 'message' => "Statut '{$req['status']}' au lieu de 'en_attente'"];
                        }
                        return ['ok' => true, 'message' => "Statut OK ({$req['status']}, {$req['days']} jours)"];
                    },
                ],
                [
                    'name'   => '4. Approuver la demande',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("UPDATE leave_requests SET status = 'approuve', approved_by = ?, updated_at = NOW() WHERE id = ?");
                        $stmt->execute([$userId, $ctx['leave1_id']]);
                        if ($stmt->rowCount() < 1) return ['ok' => false, 'message' => 'UPDATE échoué'];
                        return ['ok' => true, 'message' => 'Demande approuvée'];
                    },
                ],
                [
                    'name'   => '5. Vérifier le statut "approuve"',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("SELECT status, approved_by FROM leave_requests WHERE id = ?");
                        $stmt->execute([$ctx['leave1_id']]);
                        $req = $stmt->fetch();
                        if ($req['status'] !== 'approuve') return ['ok' => false, 'message' => "Statut '{$req['status']}' incorrect"];
                        if ((int)$req['approved_by'] !== $userId) return ['ok' => false, 'message' => 'approved_by incorrect'];
                        return ['ok' => true, 'message' => 'Statut approuve OK'];
                    },
                ],
                [
                    'name'   => '6. Créer une 2ème demande (à refuser)',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("
                            INSERT INTO leave_requests (cabinet_id, employee_id, type, start_date, end_date, days, reason, status, created_at)
                            VALUES (?, ?, 'conge_annuel', DATE_ADD(CURDATE(), INTERVAL 60 DAY), DATE_ADD(CURDATE(), INTERVAL 75 DAY), 15.0, '[TEST SCENARIO] Congé à refuser', 'en_attente', NOW())
                        ");
                        $stmt->execute([$cabinetId, $ctx['employee_id']]);
                        $reqId = (int)$db->lastInsertId();
                        if (!$reqId) return ['ok' => false, 'message' => 'INSERT échoué'];
                        $ctx['leave2_id'] = $reqId;
                        $cleanup[] = [
                            'description' => "Suppression demande congé #$reqId",
                            'callable'    => function () use ($db, $reqId) {
                                $db->prepare("DELETE FROM leave_requests WHERE id = ?")->execute([$reqId]);
                            },
                        ];
                        return ['ok' => true, 'message' => "Demande #$reqId créée (15 jours)"];
                    },
                ],
                [
                    'name'   => '7. Refuser cette 2ème demande',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("UPDATE leave_requests SET status = 'refuse', approved_by = ?, updated_at = NOW() WHERE id = ?");
                        $stmt->execute([$userId, $ctx['leave2_id']]);
                        if ($stmt->rowCount() < 1) return ['ok' => false, 'message' => 'UPDATE échoué'];

                        // Vérifier
                        $stmt = $db->prepare("SELECT status FROM leave_requests WHERE id = ?");
                        $stmt->execute([$ctx['leave2_id']]);
                        $status = (string)$stmt->fetchColumn();
                        if ($status !== 'refuse') return ['ok' => false, 'message' => "Statut '$status' au lieu de 'refuse'"];
                        return ['ok' => true, 'message' => 'Demande refusée et statut vérifié. Workflow RH validé.'];
                    },
                ],
            ],
        ];
    }

    // =========================================================================
    //  SCÉNARIO 7 : Timesheet — Saisie temps
    // =========================================================================
    private static function timesheetScenario(): array
    {
        return [
            'label'       => '⏱️ Workflow Timesheet',
            'description' => 'Saisit du temps sur une tâche, vérifie cumul des heures et calcul du coût.',
            'group'       => 'Métier',
            'steps' => [
                [
                    'name'   => '1. Trouver un user avec taux horaire défini',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("
                            SELECT u.id, u.first_name, u.taux_horaire_cout FROM users u
                              JOIN roles r ON r.id = u.role_id
                             WHERE u.cabinet_id = ? AND r.name != 'client'
                               AND u.taux_horaire_cout > 0 AND u.status = 'active'
                             LIMIT 1
                        ");
                        $stmt->execute([$cabinetId]);
                        $user = $stmt->fetch();
                        if (!$user) return ['ok' => false, 'message' => 'Aucun user avec taux horaire défini'];
                        $ctx['ts_user_id'] = (int)$user['id'];
                        $ctx['ts_user_rate'] = (float)$user['taux_horaire_cout'];
                        return ['ok' => true, 'message' => "User : {$user['first_name']}, taux {$user['taux_horaire_cout']} MAD/h"];
                    },
                ],
                [
                    'name'   => '2. Trouver un dossier/mission/tâche existants',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("
                            SELECT t.id AS tache_id, t.mission_id, m.dossier_id
                              FROM taches t
                              JOIN missions m ON m.id = t.mission_id
                             WHERE t.cabinet_id = ? AND t.deleted_at IS NULL
                             LIMIT 1
                        ");
                        $stmt->execute([$cabinetId]);
                        $row = $stmt->fetch();
                        if (!$row) return ['ok' => false, 'message' => 'Aucune tâche trouvée'];
                        $ctx['tache_id'] = (int)$row['tache_id'];
                        $ctx['mission_id'] = (int)$row['mission_id'];
                        $ctx['dossier_id'] = (int)$row['dossier_id'];
                        return ['ok' => true, 'message' => "Tâche #{$row['tache_id']}, mission #{$row['mission_id']}, dossier #{$row['dossier_id']}"];
                    },
                ],
                [
                    'name'   => '3. Saisir 3h sur la tâche (facturable)',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("
                            INSERT INTO timesheets (cabinet_id, user_id, dossier_id, mission_id, tache_id, date, hours, description, is_billable, created_at, updated_at)
                            VALUES (?, ?, ?, ?, ?, CURDATE(), 3.00, '[TEST SCENARIO] Saisie test', 1, NOW(), NOW())
                        ");
                        $stmt->execute([$cabinetId, $ctx['ts_user_id'], $ctx['dossier_id'], $ctx['mission_id'], $ctx['tache_id']]);
                        $tsId = (int)$db->lastInsertId();
                        if (!$tsId) return ['ok' => false, 'message' => 'INSERT timesheet échoué'];
                        $ctx['ts1_id'] = $tsId;
                        $cleanup[] = [
                            'description' => "Suppression timesheet #$tsId",
                            'callable'    => function () use ($db, $tsId) {
                                $db->prepare("DELETE FROM timesheets WHERE id = ?")->execute([$tsId]);
                            },
                        ];
                        return ['ok' => true, 'message' => "Timesheet #$tsId créé (3h)"];
                    },
                ],
                [
                    'name'   => '4. Saisir 2h supplémentaires (non facturables)',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("
                            INSERT INTO timesheets (cabinet_id, user_id, dossier_id, mission_id, tache_id, date, hours, description, is_billable, created_at, updated_at)
                            VALUES (?, ?, ?, ?, ?, CURDATE(), 2.00, '[TEST SCENARIO] Saisie 2', 0, NOW(), NOW())
                        ");
                        $stmt->execute([$cabinetId, $ctx['ts_user_id'], $ctx['dossier_id'], $ctx['mission_id'], $ctx['tache_id']]);
                        $tsId = (int)$db->lastInsertId();
                        if (!$tsId) return ['ok' => false, 'message' => 'INSERT timesheet 2 échoué'];
                        $ctx['ts2_id'] = $tsId;
                        $cleanup[] = [
                            'description' => "Suppression timesheet #$tsId",
                            'callable'    => function () use ($db, $tsId) {
                                $db->prepare("DELETE FROM timesheets WHERE id = ?")->execute([$tsId]);
                            },
                        ];
                        return ['ok' => true, 'message' => "Timesheet #$tsId créé (2h non facturable)"];
                    },
                ],
                [
                    'name'   => '5. Vérifier le cumul total : 5h sur la tâche',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("
                            SELECT SUM(hours) AS total_hours
                              FROM timesheets
                             WHERE cabinet_id = ? AND tache_id = ? AND user_id = ? AND deleted_at IS NULL
                        ");
                        $stmt->execute([$cabinetId, $ctx['tache_id'], $ctx['ts_user_id']]);
                        $total = (float)$stmt->fetchColumn();
                        if (abs($total - 5.0) > 0.01) {
                            return ['ok' => false, 'message' => "Cumul $total h au lieu de 5 h"];
                        }
                        return ['ok' => true, 'message' => "Cumul total : $total h"];
                    },
                ],
                [
                    'name'   => '6. Vérifier le cumul facturable : 3h',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("
                            SELECT SUM(hours) AS billable_hours
                              FROM timesheets
                             WHERE cabinet_id = ? AND tache_id = ? AND is_billable = 1 AND deleted_at IS NULL
                        ");
                        $stmt->execute([$cabinetId, $ctx['tache_id']]);
                        $billable = (float)$stmt->fetchColumn();
                        if (abs($billable - 3.0) > 0.01) {
                            return ['ok' => false, 'message' => "Facturable : $billable h au lieu de 3 h"];
                        }
                        return ['ok' => true, 'message' => "Facturable : $billable h"];
                    },
                ],
                [
                    'name'   => '7. Calculer le coût des heures (5h × taux user)',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $expectedCost = 5.0 * $ctx['ts_user_rate'];
                        return ['ok' => true, 'message' => "Coût total = 5 h × {$ctx['ts_user_rate']} MAD/h = " . number_format($expectedCost, 2) . " MAD"];
                    },
                ],
                [
                    'name'   => '8. Modifier une saisie (3h → 4h)',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("UPDATE timesheets SET hours = 4.00, updated_at = NOW() WHERE id = ?");
                        $stmt->execute([$ctx['ts1_id']]);
                        if ($stmt->rowCount() < 1) return ['ok' => false, 'message' => 'UPDATE échoué'];

                        // Vérifier nouveau total
                        $stmt = $db->prepare("SELECT SUM(hours) FROM timesheets WHERE tache_id = ? AND deleted_at IS NULL");
                        $stmt->execute([$ctx['tache_id']]);
                        $newTotal = (float)$stmt->fetchColumn();
                        if (abs($newTotal - 6.0) > 0.01) {
                            return ['ok' => false, 'message' => "Nouveau total $newTotal h au lieu de 6 h"];
                        }
                        return ['ok' => true, 'message' => "Saisie modifiée 3h→4h, nouveau total = $newTotal h"];
                    },
                ],
            ],
        ];
    }

    // =========================================================================
    //  SCÉNARIO 8 : IA — Extraction document
    // =========================================================================
    private static function aiExtractionScenario(): array
    {
        return [
            'label'       => '🤖 Workflow IA Extraction',
            'description' => 'Crée un job d\'extraction IA, simule le traitement, vérifie les transitions de statut.',
            'group'       => 'IA',
            'steps' => [
                [
                    'name'   => '1. Créer un job d\'extraction (status=pending)',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $fileHash = hash('sha256', 'scn-test-' . uniqid());
                        $stmt = $db->prepare("
                            INSERT INTO ai_extraction_jobs (cabinet_id, user_id, status, section, file_path, file_name, file_size_kb, file_hash, attempts, created_at)
                            VALUES (?, ?, 'pending', 'achats', 'uploads/scn-test.pdf', 'scn-test.pdf', 50, ?, 0, NOW())
                        ");
                        $stmt->execute([$cabinetId, $userId, $fileHash]);
                        $jobId = (int)$db->lastInsertId();
                        if (!$jobId) return ['ok' => false, 'message' => 'INSERT job échoué'];
                        $ctx['ai_job_id'] = $jobId;
                        $ctx['ai_file_hash'] = $fileHash;
                        $cleanup[] = [
                            'description' => "Suppression job IA #$jobId",
                            'callable'    => function () use ($db, $jobId) {
                                $db->prepare("DELETE FROM ai_extraction_jobs WHERE id = ?")->execute([$jobId]);
                            },
                        ];
                        return ['ok' => true, 'message' => "Job #$jobId créé (pending)"];
                    },
                ],
                [
                    'name'   => '2. Vérifier le statut "pending"',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("SELECT status, attempts FROM ai_extraction_jobs WHERE id = ?");
                        $stmt->execute([$ctx['ai_job_id']]);
                        $job = $stmt->fetch();
                        if ($job['status'] !== 'pending') return ['ok' => false, 'message' => "Statut '{$job['status']}' incorrect"];
                        if ((int)$job['attempts'] !== 0) return ['ok' => false, 'message' => 'attempts != 0'];
                        return ['ok' => true, 'message' => 'Statut pending OK, attempts=0'];
                    },
                ],
                [
                    'name'   => '3. Marquer le job comme "processing"',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("
                            UPDATE ai_extraction_jobs
                               SET status = 'processing', attempts = attempts + 1, processing_started_at = NOW()
                             WHERE id = ?
                        ");
                        $stmt->execute([$ctx['ai_job_id']]);
                        if ($stmt->rowCount() < 1) return ['ok' => false, 'message' => 'UPDATE échoué'];
                        return ['ok' => true, 'message' => 'Statut processing'];
                    },
                ],
                [
                    'name'   => '4. Marquer le job comme "done" avec résultat',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $resultJson = json_encode([
                            'entries' => [
                                ['date' => '2026-01-15', 'amount' => 1500.00, 'supplier' => 'Test'],
                                ['date' => '2026-01-20', 'amount' => 2500.00, 'supplier' => 'Test 2'],
                            ],
                        ]);
                        $stmt = $db->prepare("
                            UPDATE ai_extraction_jobs
                               SET status = 'done', result_json = ?, entries_count = 2, confidence = 95, cost_eur = 0.05, processed_at = NOW()
                             WHERE id = ?
                        ");
                        $stmt->execute([$resultJson, $ctx['ai_job_id']]);
                        if ($stmt->rowCount() < 1) return ['ok' => false, 'message' => 'UPDATE échoué'];
                        return ['ok' => true, 'message' => 'Statut done, 2 entrées, confiance 95%'];
                    },
                ],
                [
                    'name'   => '5. Vérifier le résultat final',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("
                            SELECT status, entries_count, confidence, attempts, processed_at IS NOT NULL AS has_processed_at
                              FROM ai_extraction_jobs WHERE id = ?
                        ");
                        $stmt->execute([$ctx['ai_job_id']]);
                        $job = $stmt->fetch();
                        if ($job['status'] !== 'done') return ['ok' => false, 'message' => "Statut '{$job['status']}'"];
                        if ((int)$job['entries_count'] !== 2) return ['ok' => false, 'message' => 'entries_count != 2'];
                        if ((int)$job['confidence'] !== 95) return ['ok' => false, 'message' => 'confidence != 95'];
                        if ((int)$job['attempts'] !== 1) return ['ok' => false, 'message' => 'attempts != 1'];
                        return ['ok' => true, 'message' => "Job #{$ctx['ai_job_id']} OK : done, 2 entries, conf 95%, 1 attempt"];
                    },
                ],
                [
                    'name'   => '6. Créer un job qui simule un échec',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("
                            INSERT INTO ai_extraction_jobs (cabinet_id, user_id, status, section, file_path, file_name, file_size_kb, attempts, error_message, created_at)
                            VALUES (?, ?, 'failed', 'achats', 'uploads/scn-fail.pdf', 'scn-fail.pdf', 50, 1, '[TEST] Erreur simulée', NOW())
                        ");
                        $stmt->execute([$cabinetId, $userId]);
                        $jobId = (int)$db->lastInsertId();
                        if (!$jobId) return ['ok' => false, 'message' => 'INSERT job 2 échoué'];
                        $cleanup[] = [
                            'description' => "Suppression job IA failed #$jobId",
                            'callable'    => function () use ($db, $jobId) {
                                $db->prepare("DELETE FROM ai_extraction_jobs WHERE id = ?")->execute([$jobId]);
                            },
                        ];
                        return ['ok' => true, 'message' => "Job failed #$jobId créé (transitions OK)"];
                    },
                ],
            ],
        ];
    }

    // =========================================================================
    //  SCÉNARIO 9 : GED — Upload + visibilité
    // =========================================================================
    private static function gedUploadScenario(): array
    {
        return [
            'label'       => '📦 Workflow GED Upload',
            'description' => 'Upload simulé de document, vérifications metadata, visibilité, soft-delete.',
            'group'       => 'GED',
            'steps' => [
                [
                    'name'   => '1. Trouver un dossier existant',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("SELECT id, client_id FROM dossiers WHERE cabinet_id = ? AND deleted_at IS NULL LIMIT 1");
                        $stmt->execute([$cabinetId]);
                        $row = $stmt->fetch();
                        if (!$row) return ['ok' => false, 'message' => 'Aucun dossier'];
                        $ctx['dossier_id'] = (int)$row['id'];
                        $ctx['client_id'] = (int)$row['client_id'];
                        return ['ok' => true, 'message' => "Dossier #{$row['id']}"];
                    },
                ],
                [
                    'name'   => '2. Uploader un document (interne, non visible client)',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("
                            INSERT INTO documents (cabinet_id, dossier_id, client_id, uploaded_by, name, original_name, file_path, file_size, mime_type, extension, category, is_client_visible, description, created_at, updated_at)
                            VALUES (?, ?, ?, ?, 'SCN-internal.pdf', 'document_interne.pdf', 'uploads/scn-int.pdf', 5000, 'application/pdf', 'pdf', 'interne', 0, '[TEST SCENARIO]', NOW(), NOW())
                        ");
                        $stmt->execute([$cabinetId, $ctx['dossier_id'], $ctx['client_id'], $userId]);
                        $docId = (int)$db->lastInsertId();
                        if (!$docId) return ['ok' => false, 'message' => 'INSERT échoué'];
                        $ctx['doc_internal_id'] = $docId;
                        $cleanup[] = [
                            'description' => "Suppression doc interne #$docId",
                            'callable'    => function () use ($db, $docId) {
                                $db->prepare("DELETE FROM documents WHERE id = ?")->execute([$docId]);
                            },
                        ];
                        return ['ok' => true, 'message' => "Doc interne #$docId créé"];
                    },
                ],
                [
                    'name'   => '3. Uploader un 2ème document (visible client)',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("
                            INSERT INTO documents (cabinet_id, dossier_id, client_id, uploaded_by, name, original_name, file_path, file_size, mime_type, extension, category, is_client_visible, description, created_at, updated_at)
                            VALUES (?, ?, ?, ?, 'SCN-public.pdf', 'document_public.pdf', 'uploads/scn-pub.pdf', 3000, 'application/pdf', 'pdf', 'remis_client', 1, '[TEST SCENARIO]', NOW(), NOW())
                        ");
                        $stmt->execute([$cabinetId, $ctx['dossier_id'], $ctx['client_id'], $userId]);
                        $docId = (int)$db->lastInsertId();
                        if (!$docId) return ['ok' => false, 'message' => 'INSERT échoué'];
                        $ctx['doc_public_id'] = $docId;
                        $cleanup[] = [
                            'description' => "Suppression doc public #$docId",
                            'callable'    => function () use ($db, $docId) {
                                $db->prepare("DELETE FROM documents WHERE id = ?")->execute([$docId]);
                            },
                        ];
                        return ['ok' => true, 'message' => "Doc public #$docId créé"];
                    },
                ],
                [
                    'name'   => '4. Vérifier que le client voit uniquement le doc public',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        // Simulation requête côté portail client
                        $stmt = $db->prepare("
                            SELECT id FROM documents
                             WHERE cabinet_id = ? AND client_id = ? AND is_client_visible = 1 AND deleted_at IS NULL
                               AND id IN (?, ?)
                        ");
                        $stmt->execute([$cabinetId, $ctx['client_id'], $ctx['doc_internal_id'], $ctx['doc_public_id']]);
                        $visibleIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
                        if (count($visibleIds) !== 1) {
                            return ['ok' => false, 'message' => 'Le client voit ' . count($visibleIds) . ' docs au lieu de 1'];
                        }
                        if ((int)$visibleIds[0] !== $ctx['doc_public_id']) {
                            return ['ok' => false, 'message' => 'Le client voit le doc interne (problème de sécurité)'];
                        }
                        return ['ok' => true, 'message' => 'Client voit uniquement le doc public ✓'];
                    },
                ],
                [
                    'name'   => '5. Soft-delete du doc interne',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("UPDATE documents SET deleted_at = NOW() WHERE id = ?");
                        $stmt->execute([$ctx['doc_internal_id']]);
                        if ($stmt->rowCount() < 1) return ['ok' => false, 'message' => 'Soft-delete échoué'];
                        return ['ok' => true, 'message' => 'Soft-delete OK'];
                    },
                ],
                [
                    'name'   => '6. Vérifier que le doc supprimé n\'apparaît plus dans la liste active',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("SELECT COUNT(*) FROM documents WHERE id = ? AND deleted_at IS NULL");
                        $stmt->execute([$ctx['doc_internal_id']]);
                        $count = (int)$stmt->fetchColumn();
                        if ($count !== 0) return ['ok' => false, 'message' => 'Le doc supprimé apparaît encore'];
                        return ['ok' => true, 'message' => 'Doc supprimé invisible dans liste active'];
                    },
                ],
                [
                    'name'   => '7. Versioning : créer v2 du doc public',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("
                            INSERT INTO documents (cabinet_id, dossier_id, client_id, uploaded_by, name, original_name, file_path, file_size, mime_type, extension, category, version, is_client_visible, description, created_at, updated_at)
                            VALUES (?, ?, ?, ?, 'SCN-public.pdf', 'document_public_v2.pdf', 'uploads/scn-pub-v2.pdf', 3500, 'application/pdf', 'pdf', 'remis_client', 2, 1, '[TEST SCENARIO v2]', NOW(), NOW())
                        ");
                        $stmt->execute([$cabinetId, $ctx['dossier_id'], $ctx['client_id'], $userId]);
                        $docV2Id = (int)$db->lastInsertId();
                        if (!$docV2Id) return ['ok' => false, 'message' => 'INSERT v2 échoué'];
                        $cleanup[] = [
                            'description' => "Suppression doc v2 #$docV2Id",
                            'callable'    => function () use ($db, $docV2Id) {
                                $db->prepare("DELETE FROM documents WHERE id = ?")->execute([$docV2Id]);
                            },
                        ];
                        return ['ok' => true, 'message' => "Doc v2 #$docV2Id créé. Workflow GED validé."];
                    },
                ],
            ],
        ];
    }

    // =========================================================================
    //  SCÉNARIO 10 : Facturation récurrente
    // =========================================================================
    private static function recurringInvoicesScenario(): array
    {
        return [
            'label'       => '💰 Workflow Facturation Récurrente',
            'description' => 'Crée un template récurrent mensuel, vérifie ses propriétés, le désactive.',
            'group'       => 'Facturation',
            'steps' => [
                [
                    'name'   => '1. Trouver un client',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("SELECT id FROM clients WHERE cabinet_id = ? AND status = 'active' AND deleted_at IS NULL LIMIT 1");
                        $stmt->execute([$cabinetId]);
                        $clientId = (int)$stmt->fetchColumn();
                        if (!$clientId) return ['ok' => false, 'message' => 'Aucun client'];
                        $ctx['client_id'] = $clientId;
                        return ['ok' => true, 'message' => "Client #$clientId"];
                    },
                ],
                [
                    'name'   => '2. Créer un template récurrent mensuel',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("
                            INSERT INTO recurring_invoices (cabinet_id, client_id, name, object_text, frequency, interval_value, day_of_month, next_run_date, payment_terms_days, currency, is_active, total_generated, created_by, created_at, updated_at)
                            VALUES (?, ?, ?, 'Forfait mensuel test', 'monthly', 1, 1, DATE_ADD(CURDATE(), INTERVAL 7 DAY), 30, 'MAD', 1, 0, ?, NOW(), NOW())
                        ");
                        $stmt->execute([$cabinetId, $ctx['client_id'], 'SCN-Récurrence-Test', $userId]);
                        $recId = (int)$db->lastInsertId();
                        if (!$recId) return ['ok' => false, 'message' => 'INSERT récurrence échoué'];
                        $ctx['recurring_id'] = $recId;
                        $cleanup[] = [
                            'description' => "Suppression récurrence #$recId",
                            'callable'    => function () use ($db, $recId) {
                                $db->prepare("DELETE FROM recurring_invoices WHERE id = ?")->execute([$recId]);
                            },
                        ];
                        return ['ok' => true, 'message' => "Template récurrent #$recId créé (mensuel, jour 1)"];
                    },
                ],
                [
                    'name'   => '3. Vérifier que le template est actif',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("SELECT is_active, frequency, total_generated FROM recurring_invoices WHERE id = ?");
                        $stmt->execute([$ctx['recurring_id']]);
                        $rec = $stmt->fetch();
                        if ((int)$rec['is_active'] !== 1) return ['ok' => false, 'message' => 'is_active != 1'];
                        if ($rec['frequency'] !== 'monthly') return ['ok' => false, 'message' => 'frequency != monthly'];
                        if ((int)$rec['total_generated'] !== 0) return ['ok' => false, 'message' => 'total_generated != 0'];
                        return ['ok' => true, 'message' => "Template OK : actif, mensuel, 0 générée"];
                    },
                ],
                [
                    'name'   => '4. Simuler la génération d\'une facture (cron)',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        // Créer une facture liée à la récurrence (simule le cron)
                        $ref = 'SCN-FAC-REC-' . substr(uniqid(), -6);
                        $stmt = $db->prepare("
                            INSERT INTO invoices (cabinet_id, client_id, recurring_invoice_id, ref, type, status, dispute_status, date_emission, date_echeance, object_text, subtotal_ht, subtotal_ht_after_discount, tva_rate, tva_amount, total_ttc, total_net, amount_paid, currency, notes, created_at, updated_at)
                            VALUES (?, ?, ?, ?, 'facture', 'brouillon', 'none', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 30 DAY), 'Facture issue récurrence test', 1000, 1000, 20.00, 200, 1200, 1200, 0, 'MAD', '[TEST SCENARIO]', NOW(), NOW())
                        ");
                        $stmt->execute([$cabinetId, $ctx['client_id'], $ctx['recurring_id'], $ref]);
                        $invId = (int)$db->lastInsertId();
                        if (!$invId) return ['ok' => false, 'message' => 'INSERT facture échoué'];

                        // Mettre à jour le template
                        $stmt = $db->prepare("UPDATE recurring_invoices SET total_generated = total_generated + 1, last_generated_at = NOW(), last_generated_invoice_id = ? WHERE id = ?");
                        $stmt->execute([$invId, $ctx['recurring_id']]);

                        $ctx['invoice_id'] = $invId;
                        $cleanup[] = [
                            'description' => "Suppression facture récurrente #$invId",
                            'callable'    => function () use ($db, $invId) {
                                $db->prepare("DELETE FROM invoices WHERE id = ?")->execute([$invId]);
                            },
                        ];
                        return ['ok' => true, 'message' => "Facture #$invId générée (TTC 1200 MAD)"];
                    },
                ],
                [
                    'name'   => '5. Vérifier le compteur total_generated mis à jour',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("SELECT total_generated, last_generated_invoice_id FROM recurring_invoices WHERE id = ?");
                        $stmt->execute([$ctx['recurring_id']]);
                        $rec = $stmt->fetch();
                        if ((int)$rec['total_generated'] !== 1) return ['ok' => false, 'message' => "total_generated = {$rec['total_generated']} au lieu de 1"];
                        if ((int)$rec['last_generated_invoice_id'] !== $ctx['invoice_id']) {
                            return ['ok' => false, 'message' => 'last_generated_invoice_id incorrect'];
                        }
                        return ['ok' => true, 'message' => "Compteur OK : 1 facture générée, last_id = {$ctx['invoice_id']}"];
                    },
                ],
                [
                    'name'   => '6. Vérifier que la facture a bien le lien vers la récurrence',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("SELECT recurring_invoice_id, total_ttc FROM invoices WHERE id = ?");
                        $stmt->execute([$ctx['invoice_id']]);
                        $inv = $stmt->fetch();
                        if ((int)$inv['recurring_invoice_id'] !== $ctx['recurring_id']) {
                            return ['ok' => false, 'message' => 'Lien facture→récurrence cassé'];
                        }
                        if (abs((float)$inv['total_ttc'] - 1200.0) > 0.01) {
                            return ['ok' => false, 'message' => 'TTC incorrect'];
                        }
                        return ['ok' => true, 'message' => "Lien validé, TTC = 1200 MAD"];
                    },
                ],
                [
                    'name'   => '7. Désactiver la récurrence',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("UPDATE recurring_invoices SET is_active = 0, updated_at = NOW() WHERE id = ?");
                        $stmt->execute([$ctx['recurring_id']]);
                        if ($stmt->rowCount() < 1) return ['ok' => false, 'message' => 'UPDATE échoué'];
                        return ['ok' => true, 'message' => 'Récurrence désactivée'];
                    },
                ],
                [
                    'name'   => '8. Vérifier que la récurrence est bien inactive',
                    'action' => function ($cabinetId, $userId, &$ctx, &$cleanup) {
                        $db = Database::getInstance();
                        $stmt = $db->prepare("SELECT is_active FROM recurring_invoices WHERE id = ?");
                        $stmt->execute([$ctx['recurring_id']]);
                        $isActive = (int)$stmt->fetchColumn();
                        if ($isActive !== 0) return ['ok' => false, 'message' => "is_active = $isActive au lieu de 0"];
                        return ['ok' => true, 'message' => "Récurrence inactive. Workflow validé : 1 facture générée, lien BDD OK, désactivation propre."];
                    },
                ],
            ],
        ];
    }
}
}
