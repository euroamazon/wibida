<?php
/**
 * Page détail facture / avoir.
 *
 * Variables disponibles :
 *   $invoice          → row complète + JOIN client/dossier
 *   $items            → lignes de facture
 *   $payments         → liste des paiements
 *   $reminders        → liste des relances
 *   $linkedCredits    → avoirs liés à cette facture (si facture)
 *   $tvaBreakdown     → détail TVA par taux
 *   $amountInLetters  → montant en lettres
 *   $isLocked         → bool
 *   $isAvoir          → bool
 */
$canEdit = !$isLocked && userCan('facturation', 'edit');
$canPay = !$isAvoir && in_array($invoice['status'], ['envoyee', 'impayee', 'partielle']) && userCan('facturation', 'edit');
$canLock = !$isLocked && $invoice['status'] === 'brouillon' && userCan('facturation', 'edit');
$canCancel = !in_array($invoice['status'], ['annulee', 'payee']) && userCan('facturation', 'edit');
$canCreateCredit = !$isAvoir && $invoice['status'] !== 'brouillon' && $invoice['status'] !== 'annulee' && userCan('facturation', 'create');
?>

<!-- Breadcrumb -->
<div class="bc">
    <a href="/mes-taches">🏠</a>
    <span class="sep">/</span>
    <a href="/facturation">Facturation</a>
    <span class="sep">/</span>
    <span class="cur"><?= $isAvoir ? 'Avoir' : 'Facture' ?> <?= e($invoice['ref']) ?></span>
</div>

<!-- Header avec ref + statut + actions -->
<div style="background:#fff;border-radius:10px;padding:20px;margin-bottom:18px;box-shadow:0 1px 2px rgba(0,0,0,.06);">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:15px;">
        <div>
            <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                <h1 style="margin:0;color:var(--navy);font-size:1.5rem;">
                    <?php if ($isAvoir): ?>
                    <span style="color:#a8447a;">📄 AVOIR</span>
                    <?php else: ?>
                    📄 Facture
                    <?php endif; ?>
                    <?= e($invoice['ref']) ?>
                </h1>
                <?php
                $statusInfo = [
                    'brouillon' => ['Brouillon',  '#666',     '#eaf0f0'],
                    'envoyee'   => ['Envoyée',    '#c98a1e',  '#fdf3dd'],
                    'payee'     => ['Payée',      '#15663f',  '#e6f6ef'],
                    'partielle' => ['Partielle',  '#155059',  '#e6f1f9'],
                    'impayee'   => ['Impayée',    '#b8392f',  '#fce9e7'],
                    'annulee'   => ['Annulée',    '#999',     '#eaf0f0'],
                ];
                $st = $statusInfo[$invoice['status']] ?? ['?', '#666', '#eaf0f0'];
                ?>
                <span style="background:<?= $st[2] ?>;color:<?= $st[1] ?>;padding:4px 12px;border-radius:6px;font-size:.8rem;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">
                    <?= $st[0] ?>
                </span>
                <?php if ($isLocked): ?>
                <span style="background:#fdf3dd;color:#c98a1e;padding:4px 10px;border-radius:6px;font-size:.78rem;">🔒 Verrouillée</span>
                <?php endif; ?>
            </div>
            <?php if (!empty($invoice['object_text'])): ?>
            <div style="margin-top:8px;color:#555;font-size:.95rem;"><?= e($invoice['object_text']) ?></div>
            <?php endif; ?>
            <?php if (!empty($invoice['credit_origin_ref'])): ?>
            <div style="margin-top:6px;font-size:.85rem;color:#888;">
                ↩ Avoir sur facture <a href="/facturation/show?id=<?= (int)$invoice['credit_origin_id'] ?>"><strong><?= e($invoice['credit_origin_ref']) ?></strong></a>
            </div>
            <?php endif; ?>
        </div>

        <!-- Actions -->
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a href="/facturation/factures/pdf?id=<?= (int)$invoice['id'] ?>" target="_blank" class="btn btn-sm btn-out">
                📥 Télécharger PDF
            </a>
            <?php if (!$isAvoir && in_array($invoice['status'], ['brouillon', 'envoyee', 'impayee', 'partielle']) && userCan('facturation', 'edit')): ?>
            <button type="button" class="btn btn-sm btn-navy" data-modal="m-email-send">
                📧 Envoyer par email
            </button>
            <?php endif; ?>
            <?php if ($canLock): ?>
            <form method="POST" action="/facturation/factures/lock" style="display:inline" onsubmit="return confirm('Verrouiller la facture ? Elle ne pourra plus être modifiée. Continuer ?');">
                <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                <input type="hidden" name="id" value="<?= (int)$invoice['id'] ?>">
                <button type="submit" class="btn btn-sm btn-out">🔒 Verrouiller</button>
            </form>
            <?php endif; ?>
            <?php if ($canPay): ?>
            <a href="/facturation?tab=paiements&invoice_id=<?= (int)$invoice['id'] ?>" class="btn btn-sm btn-gold">💰 Enregistrer paiement</a>
            <?php endif; ?>
            <?php if ($canCreateCredit): ?>
            <form method="POST" action="/facturation/factures/credit" style="display:inline" onsubmit="return confirm('Créer un avoir sur cette facture ?');">
                <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                <input type="hidden" name="source_id" value="<?= (int)$invoice['id'] ?>">
                <button type="submit" class="btn btn-sm btn-out" style="color:#a8447a;border-color:#a8447a;">↩ Créer un avoir</button>
            </form>
            <?php endif; ?>
            <?php if ($canCancel): ?>
            <form method="POST" action="/facturation/factures/cancel" style="display:inline" onsubmit="return confirm('Annuler cette facture ? Cette action est définitive.');">
                <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                <input type="hidden" name="id" value="<?= (int)$invoice['id'] ?>">
                <button type="submit" class="btn btn-sm btn-out" style="color:#e0564a;border-color:#e0564a;">✕ Annuler</button>
            </form>
            <?php endif; ?>
        </div>
    </div>

    <!-- Verrouillage info -->
    <?php if ($isLocked && !empty($invoice['locked_by_first'])): ?>
    <div style="margin-top:12px;padding:8px 12px;background:#fdf3dd;border-left:3px solid #e0a82e;font-size:.85rem;color:#c98a1e;">
        🔒 Verrouillée le <?= formatDateTime($invoice['locked_at']) ?>
        par <?= e($invoice['locked_by_first'] . ' ' . $invoice['locked_by_last']) ?>
    </div>
    <?php endif; ?>

    <!-- Badge récurrence (Vague 4) -->
    <?php if (!empty($invoice['recurring_invoice_id'])): ?>
    <?php
        $stmtRec = Database::getInstance()->prepare("SELECT name FROM recurring_invoices WHERE id = ?");
        $stmtRec->execute([(int)$invoice['recurring_invoice_id']]);
        $recName = $stmtRec->fetchColumn();
    ?>
    <?php if ($recName): ?>
    <div style="margin-top:8px;padding:8px 12px;background:#e6f1f9;border-left:3px solid #2d7fb8;font-size:.85rem;color:#155059;">
        🔄 Facture issue du modèle récurrent :
        <a href="/facturation/recurring/edit?id=<?= (int)$invoice['recurring_invoice_id'] ?>" style="color:#0b2b2f;font-weight:600;">
            <?= e($recName) ?>
        </a>
    </div>
    <?php endif; ?>
    <?php endif; ?>
</div>

<div style="display:grid;grid-template-columns:2fr 1fr;gap:18px;">

    <!-- Colonne gauche : détails -->
    <div>
        <!-- Client + dates -->
        <div style="background:#fff;border-radius:10px;padding:18px;margin-bottom:18px;box-shadow:0 1px 2px rgba(0,0,0,.06);">
            <h3 style="margin:0 0 12px;color:var(--navy);font-size:1rem;">📋 Informations</h3>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:15px;font-size:.9rem;">
                <div>
                    <strong style="color:#888;font-size:.78rem;text-transform:uppercase;">Client</strong><br>
                    <strong style="color:var(--navy);"><?= e($invoice['client_name']) ?></strong><br>
                    <?php if (!empty($invoice['client_ice'])): ?>ICE : <?= e($invoice['client_ice']) ?><br><?php endif; ?>
                    <?php if (!empty($invoice['client_email'])): ?>📧 <?= e($invoice['client_email']) ?><br><?php endif; ?>
                    <?php if (!empty($invoice['client_phone'])): ?>📞 <?= e($invoice['client_phone']) ?><?php endif; ?>
                </div>
                <div>
                    <strong style="color:#888;font-size:.78rem;text-transform:uppercase;">Dates</strong><br>
                    Émission : <strong><?= formatDate($invoice['date_emission']) ?></strong><br>
                    <?php if (!empty($invoice['date_echeance'])): ?>
                    Échéance : <strong><?= formatDate($invoice['date_echeance']) ?></strong>
                    <?php
                    $daysLeft = (strtotime($invoice['date_echeance']) - time()) / 86400;
                    if ($invoice['status'] !== 'payee' && $invoice['status'] !== 'annulee') {
                        if ($daysLeft < 0) {
                            echo ' <span style="color:#e0564a;font-weight:600;">(en retard de ' . abs((int)$daysLeft) . 'j)</span>';
                        } elseif ($daysLeft < 7) {
                            echo ' <span style="color:#c98a1e;">(échéance dans ' . (int)$daysLeft . 'j)</span>';
                        }
                    }
                    ?>
                    <br>
                    <?php endif; ?>
                    <?php if (!empty($invoice['dossier_label'])): ?>
                    Dossier : <a href="/dossiers/show?id=<?= (int)$invoice['dossier_id'] ?>"><?= e($invoice['dossier_ref']) ?> — <?= e($invoice['dossier_label']) ?></a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php if (!empty($linkedSession)): ?>
        <!-- Lot 3 : Période production liée -->
        <div style="background:linear-gradient(135deg,#fdf3dd 0%,#fdf3dd 100%);border-left:4px solid #e0a82e;border-radius:10px;padding:16px 18px;margin-bottom:18px;">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
                <div>
                    <h3 style="margin:0 0 4px;color:var(--navy);font-size:1rem;">📋 Période production liée</h3>
                    <p style="margin:0;color:#666;font-size:.84rem;">
                        Cette facture a été générée automatiquement depuis la période :
                        <strong style="color:var(--navy);"><?= e($linkedSession['label']) ?></strong>
                        <?php if (!empty($linkedSession['dossier_ref'])): ?>
                            — <?= e($linkedSession['dossier_ref']) ?>
                        <?php endif; ?>
                    </p>
                </div>
                <a href="/production/show?session_id=<?= (int)$linkedSession['session_id'] ?>"
                   style="padding:8px 14px;background:#e0a82e;color:#fff;text-decoration:none;border-radius:6px;font-size:.82rem;font-weight:600;white-space:nowrap;">
                    👁 Voir la période
                </a>
            </div>
        </div>
        <?php endif; ?>

        <!-- Lignes -->
        <div style="background:#fff;border-radius:10px;padding:18px;margin-bottom:18px;box-shadow:0 1px 2px rgba(0,0,0,.06);">
            <h3 style="margin:0 0 12px;color:var(--navy);font-size:1rem;">📦 Lignes</h3>
            <table style="width:100%;border-collapse:collapse;font-size:.88rem;">
                <thead>
                    <tr style="border-bottom:2px solid #eaf0f0;color:#666;">
                        <th style="text-align:left;padding:8px 6px;">Description</th>
                        <th style="text-align:center;padding:8px 6px;width:70px;">Qté</th>
                        <th style="text-align:center;padding:8px 6px;width:70px;">Unité</th>
                        <th style="text-align:right;padding:8px 6px;width:90px;">P.U. HT</th>
                        <th style="text-align:center;padding:8px 6px;width:70px;">Remise</th>
                        <th style="text-align:center;padding:8px 6px;width:60px;">TVA</th>
                        <th style="text-align:right;padding:8px 6px;width:100px;">Total HT</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $it): ?>
                    <tr style="border-bottom:1px solid #eaf0f0;">
                        <td style="padding:8px 6px;"><?= nl2br(e($it['description'])) ?></td>
                        <td style="padding:8px 6px;text-align:center;"><?= number_format((float)$it['quantity'], 2, ',', ' ') ?></td>
                        <td style="padding:8px 6px;text-align:center;color:#888;"><?= e($it['unit'] ?? 'unité') ?></td>
                        <td style="padding:8px 6px;text-align:right;"><?= formatMoney($it['unit_price']) ?></td>
                        <td style="padding:8px 6px;text-align:center;"><?= ((float)($it['discount_percent'] ?? 0)) > 0 ? number_format((float)$it['discount_percent'], 1) . '%' : '-' ?></td>
                        <td style="padding:8px 6px;text-align:center;"><?= number_format((float)($it['tva_rate'] ?? 20), 0) ?>%</td>
                        <td style="padding:8px 6px;text-align:right;font-weight:600;"><?= formatMoney($it['total_ht_after_discount'] ?? $it['total']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Paiements -->
        <?php if (!$isAvoir): ?>
        <div style="background:#fff;border-radius:10px;padding:18px;margin-bottom:18px;box-shadow:0 1px 2px rgba(0,0,0,.06);">
            <h3 style="margin:0 0 12px;color:var(--navy);font-size:1rem;">💰 Paiements (<?= count($payments) ?>)</h3>
            <?php if (empty($payments)): ?>
            <p style="color:#888;font-style:italic;font-size:.88rem;">Aucun paiement enregistré.</p>
            <?php else: ?>
            <table style="width:100%;border-collapse:collapse;font-size:.88rem;">
                <thead>
                    <tr style="border-bottom:2px solid #eaf0f0;color:#666;">
                        <th style="text-align:left;padding:8px 6px;">Date</th>
                        <th style="text-align:left;padding:8px 6px;">Mode</th>
                        <th style="text-align:left;padding:8px 6px;">Référence</th>
                        <th style="text-align:right;padding:8px 6px;">Montant</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($payments as $p): ?>
                    <tr style="border-bottom:1px solid #eaf0f0;">
                        <td style="padding:8px 6px;"><?= formatDate($p['date']) ?></td>
                        <td style="padding:8px 6px;text-transform:capitalize;"><?= e($p['method']) ?></td>
                        <td style="padding:8px 6px;color:#888;"><?= e($p['reference'] ?? '-') ?></td>
                        <td style="padding:8px 6px;text-align:right;font-weight:600;color:#15663f;"><?= formatMoney($p['amount']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- Avoirs liés -->
        <?php if (!empty($linkedCredits)): ?>
        <div style="background:#fff;border-radius:10px;padding:18px;margin-bottom:18px;box-shadow:0 1px 2px rgba(0,0,0,.06);">
            <h3 style="margin:0 0 12px;color:var(--navy);font-size:1rem;">↩ Avoirs liés</h3>
            <table style="width:100%;border-collapse:collapse;font-size:.88rem;">
                <thead>
                    <tr style="border-bottom:2px solid #eaf0f0;color:#666;">
                        <th style="text-align:left;padding:8px 6px;">Référence</th>
                        <th style="text-align:left;padding:8px 6px;">Date</th>
                        <th style="text-align:right;padding:8px 6px;">Montant</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($linkedCredits as $cr): ?>
                    <tr style="border-bottom:1px solid #eaf0f0;">
                        <td style="padding:8px 6px;"><a href="/facturation/show?id=<?= (int)$cr['id'] ?>"><strong><?= e($cr['ref']) ?></strong></a></td>
                        <td style="padding:8px 6px;"><?= formatDate($cr['date_emission']) ?></td>
                        <td style="padding:8px 6px;text-align:right;color:#a8447a;"><?= formatMoney($cr['total_ttc']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <!-- Notes -->
        <?php if (!empty($invoice['notes'])): ?>
        <div style="background:#fff;border-radius:10px;padding:18px;box-shadow:0 1px 2px rgba(0,0,0,.06);">
            <h3 style="margin:0 0 8px;color:var(--navy);font-size:1rem;">📝 Notes</h3>
            <div style="font-size:.9rem;color:#555;"><?= nl2br(e($invoice['notes'])) ?></div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Colonne droite : totaux + récap -->
    <div>
        <div style="background:#fff;border-radius:10px;padding:18px;margin-bottom:18px;box-shadow:0 1px 2px rgba(0,0,0,.06);position:sticky;top:20px;">
            <h3 style="margin:0 0 15px;color:var(--navy);font-size:1rem;">💵 Totaux</h3>

            <table style="width:100%;font-size:.9rem;">
                <tr><td style="padding:5px 0;color:#666;">Total HT</td><td style="text-align:right;font-weight:600;"><?= formatMoney($invoice['subtotal_ht']) ?></td></tr>

                <?php if (!empty($invoice['discount_amount']) && (float)$invoice['discount_amount'] != 0): ?>
                <tr><td style="padding:5px 0;color:#e0564a;">
                    Remise<?php if ($invoice['discount_type'] === 'percent'): ?> (<?= number_format((float)$invoice['discount_value'], 1) ?>%)<?php endif; ?>
                </td><td style="text-align:right;color:#e0564a;">− <?= formatMoney(abs((float)$invoice['discount_amount'])) ?></td></tr>
                <tr><td style="padding:5px 0;color:#666;">HT après remise</td><td style="text-align:right;font-weight:600;"><?= formatMoney($invoice['subtotal_ht_after_discount']) ?></td></tr>
                <?php endif; ?>

                <tr><td style="padding:5px 0;color:#666;">
                    <?php if (count($tvaBreakdown) > 1): ?>
                    TVA (multi-taux)
                    <?php else: ?>
                    TVA (<?= number_format((float)$invoice['tva_rate'], 0) ?>%)
                    <?php endif; ?>
                </td><td style="text-align:right;font-weight:600;"><?= formatMoney($invoice['tva_amount']) ?></td></tr>

                <tr style="background:#f4f7f7;"><td style="padding:8px 6px;font-weight:bold;color:var(--navy);">Total TTC</td><td style="text-align:right;padding:8px 6px;font-weight:bold;color:var(--navy);"><?= formatMoney($invoice['total_ttc']) ?></td></tr>

                <?php if (!empty($invoice['ras_amount']) && (float)$invoice['ras_amount'] > 0): ?>
                <tr><td style="padding:5px 0;color:#e0564a;">RAS (<?= number_format((float)$invoice['ras_rate'], 1) ?>%)</td><td style="text-align:right;color:#e0564a;">− <?= formatMoney($invoice['ras_amount']) ?></td></tr>
                <?php endif; ?>

                <?php if (!empty($invoice['stamp_amount']) && (float)$invoice['stamp_amount'] > 0): ?>
                <tr><td style="padding:5px 0;color:#c98a1e;">Timbre fiscal</td><td style="text-align:right;color:#c98a1e;">+ <?= formatMoney($invoice['stamp_amount']) ?></td></tr>
                <?php endif; ?>

                <tr style="background:var(--navy);color:white;"><td style="padding:12px 8px;font-weight:bold;">Net à payer</td><td style="text-align:right;padding:12px 8px;font-weight:bold;color:#e0a82e;font-size:1.05rem;"><?= formatMoney($invoice['total_net']) ?></td></tr>
            </table>

            <?php if (!$isAvoir && (float)$invoice['amount_paid'] > 0): ?>
            <hr style="border:0;border-top:1px solid #eaf0f0;margin:12px 0;">
            <table style="width:100%;font-size:.88rem;">
                <tr><td style="color:#15663f;">Déjà payé</td><td style="text-align:right;color:#15663f;font-weight:600;"><?= formatMoney($invoice['amount_paid']) ?></td></tr>
                <tr><td style="color:#666;">Reste à payer</td><td style="text-align:right;font-weight:bold;color:<?= ((float)$invoice['total_net'] - (float)$invoice['amount_paid']) > 0 ? '#e0564a' : '#15663f' ?>;">
                    <?= formatMoney(max(0, (float)$invoice['total_net'] - (float)$invoice['amount_paid'])) ?>
                </td></tr>
            </table>
            <?php endif; ?>

            <!-- Détail multi-TVA -->
            <?php if (count($tvaBreakdown) > 1): ?>
            <hr style="border:0;border-top:1px solid #eaf0f0;margin:12px 0;">
            <h4 style="margin:0 0 8px;color:#666;font-size:.82rem;text-transform:uppercase;">Détail TVA</h4>
            <table style="width:100%;font-size:.82rem;">
                <?php foreach ($tvaBreakdown as $b): ?>
                <tr><td style="padding:3px 0;color:#666;"><?= number_format($b['rate'], 0) ?>% sur <?= formatMoney($b['base']) ?></td><td style="text-align:right;"><?= formatMoney($b['amount']) ?></td></tr>
                <?php endforeach; ?>
            </table>
            <?php endif; ?>

            <hr style="border:0;border-top:1px solid #eaf0f0;margin:12px 0;">
            <div style="font-size:.78rem;color:#888;font-style:italic;line-height:1.5;">
                <strong style="color:#0b2b2f;font-style:normal;">Montant en lettres :</strong><br>
                « <?= e($amountInLetters) ?> »
            </div>
        </div>
    </div>

</div>

<!-- ============================================================
     HISTORIQUE EMAILS (Vague 3)
============================================================ -->
<?php
// Charger l'historique des emails
$emailLogs = [];
try {
    $stmtEmails = Database::getInstance()->prepare("
        SELECT el.*, u.first_name, u.last_name
        FROM email_logs el
        LEFT JOIN users u ON u.id = el.sent_by
        WHERE el.invoice_id = ?
        ORDER BY el.created_at DESC
        LIMIT 20
    ");
    $stmtEmails->execute([(int)$invoice['id']]);
    $emailLogs = $stmtEmails->fetchAll();
} catch (Throwable $e) {
    // table n'existe peut-être pas (Vague 3 pas installée)
}
?>

<?php if (!empty($emailLogs)): ?>
<div style="background:#fff;border-radius:10px;padding:18px;margin-top:18px;box-shadow:0 1px 2px rgba(0,0,0,.06);">
    <h3 style="margin:0 0 12px;color:var(--navy);font-size:1rem;">📧 Historique emails (<?= count($emailLogs) ?>)</h3>
    <table style="width:100%;border-collapse:collapse;font-size:.85rem;">
        <thead>
            <tr style="border-bottom:2px solid #eaf0f0;color:#666;">
                <th style="text-align:left;padding:8px 6px;">Date</th>
                <th style="text-align:left;padding:8px 6px;">Type</th>
                <th style="text-align:left;padding:8px 6px;">Destinataire</th>
                <th style="text-align:left;padding:8px 6px;">Expéditeur</th>
                <th style="text-align:center;padding:8px 6px;">Statut</th>
                <th style="text-align:center;padding:8px 6px;">Tracking</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($emailLogs as $log): ?>
            <tr style="border-bottom:1px solid #eaf0f0;">
                <td style="padding:8px 6px;"><?= formatDateTime($log['created_at']) ?></td>
                <td style="padding:8px 6px;">
                    <?php
                    $typeLabel = [
                        'invoice_send'    => '📤 Envoi',
                        'reminder_1'      => '🔔 Relance 1',
                        'reminder_2'      => '⚠️ Relance 2',
                        'reminder_3'      => '🚨 Relance 3',
                        'payment_confirm' => '✅ Confirm. paiement',
                    ][$log['template_type']] ?? $log['template_type'];
                    ?>
                    <span style="font-size:.8rem;"><?= e($typeLabel) ?></span>
                </td>
                <td style="padding:8px 6px;color:#555;"><?= e($log['to_email']) ?></td>
                <td style="padding:8px 6px;color:#888;font-size:.8rem;">
                    <?= $log['sent_by'] ? e(($log['first_name'] ?? '') . ' ' . ($log['last_name'] ?? '')) : '<em>Auto (cron)</em>' ?>
                </td>
                <td style="padding:8px 6px;text-align:center;">
                    <?php
                    $statusInfo = [
                        'queued'  => ['En file', '#666',  '#eaf0f0'],
                        'sent'    => ['Envoyé', '#15663f', '#e6f6ef'],
                        'opened'  => ['Ouvert', '#155059', '#e6f1f9'],
                        'clicked' => ['Cliqué', '#c98a1e', '#fdf3dd'],
                        'failed'  => ['Échec',  '#b8392f', '#fce9e7'],
                    ];
                    $st = $statusInfo[$log['status']] ?? ['?', '#666', '#eaf0f0'];
                    ?>
                    <span style="background:<?= $st[2] ?>;color:<?= $st[1] ?>;padding:3px 8px;border-radius:6px;font-size:.75rem;font-weight:600;"><?= $st[0] ?></span>
                    <?php if (!empty($log['error_message'])): ?>
                    <div style="font-size:.7rem;color:#e0564a;margin-top:2px;" title="<?= e($log['error_message']) ?>">⚠ Erreur</div>
                    <?php endif; ?>
                </td>
                <td style="padding:8px 6px;text-align:center;font-size:.8rem;">
                    <?php if ($log['open_count'] > 0): ?>
                    <span title="Ouvertures">👁️ <?= (int)$log['open_count'] ?></span>
                    <?php endif; ?>
                    <?php if ($log['click_count'] > 0): ?>
                    <span title="Clics" style="margin-left:4px;">🔗 <?= (int)$log['click_count'] ?></span>
                    <?php endif; ?>
                    <?php if ($log['open_count'] == 0 && $log['click_count'] == 0): ?>
                    <span style="color:#aaa;">-</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<!-- ============================================================
     MODALE D'ENVOI EMAIL (Vague 3)
============================================================ -->
<?php
$emailModalDocType = 'invoice';
$emailModalDocId = (int)$invoice['id'];
$emailModalDocRef = $invoice['ref'];
$emailModalClientEmail = $invoice['client_email'] ?? '';
$emailModalIsAvoir = $isAvoir;
include APP_PATH . '/Views/facturation/email-modal.php';
?>
