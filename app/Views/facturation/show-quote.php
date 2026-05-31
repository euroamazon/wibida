<?php
/**
 * Page détail devis.
 *
 * Variables disponibles :
 *   $quote            → row complète + JOIN client/dossier/converted invoice
 *   $items            → lignes du devis
 *   $tvaBreakdown     → détail TVA par taux
 *   $amountInLetters  → montant en lettres
 */
$isConverted = !empty($quote['converted_to_invoice_id']);
$canConvert = !$isConverted && in_array($quote['status'], ['envoye', 'accepte']) && userCan('facturation', 'create');
$canEdit = !$isConverted && $quote['status'] === 'brouillon' && userCan('facturation', 'edit');
?>

<!-- Breadcrumb -->
<div class="bc">
    <a href="/mes-taches">🏠</a>
    <span class="sep">/</span>
    <a href="/facturation?tab=devis">Devis</a>
    <span class="sep">/</span>
    <span class="cur"><?= e($quote['ref']) ?></span>
</div>

<!-- Header -->
<div style="background:#fff;border-radius:10px;padding:20px;margin-bottom:18px;box-shadow:0 1px 2px rgba(0,0,0,.06);">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:15px;">
        <div>
            <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                <h1 style="margin:0;color:var(--navy);font-size:1.5rem;">📄 Devis <?= e($quote['ref']) ?></h1>
                <?php
                $statusInfo = [
                    'brouillon' => ['Brouillon',  '#666',     '#eaf0f0'],
                    'envoye'    => ['Envoyé',     '#c98a1e',  '#fdf3dd'],
                    'accepte'   => ['Accepté',    '#15663f',  '#e6f6ef'],
                    'refuse'    => ['Refusé',     '#b8392f',  '#fce9e7'],
                    'expire'    => ['Expiré',     '#999',     '#eaf0f0'],
                ];
                $st = $statusInfo[$quote['status']] ?? ['?', '#666', '#eaf0f0'];
                ?>
                <span style="background:<?= $st[2] ?>;color:<?= $st[1] ?>;padding:4px 12px;border-radius:6px;font-size:.8rem;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">
                    <?= $st[0] ?>
                </span>
                <?php if ($isConverted): ?>
                <span style="background:#e6f6ef;color:#15663f;padding:4px 10px;border-radius:6px;font-size:.78rem;">✓ Converti en facture</span>
                <?php endif; ?>
            </div>
            <?php if (!empty($quote['object_text'])): ?>
            <div style="margin-top:8px;color:#555;font-size:.95rem;"><?= e($quote['object_text']) ?></div>
            <?php endif; ?>
            <?php if ($isConverted && !empty($quote['converted_invoice_ref'])): ?>
            <div style="margin-top:6px;font-size:.85rem;color:#15663f;">
                ↪ Converti en facture <a href="/facturation/show?id=<?= (int)$quote['converted_invoice_id'] ?>"><strong><?= e($quote['converted_invoice_ref']) ?></strong></a>
            </div>
            <?php endif; ?>
        </div>

        <!-- Actions -->
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a href="/facturation/devis/pdf?id=<?= (int)$quote['id'] ?>" target="_blank" class="btn btn-sm btn-out">
                📥 Télécharger PDF
            </a>
            <?php if (!$isConverted && in_array($quote['status'], ['brouillon', 'envoye']) && userCan('facturation', 'edit')): ?>
            <button type="button" class="btn btn-sm btn-navy" data-modal="m-email-send">
                📧 Envoyer par email
            </button>
            <?php endif; ?>
            <?php if ($canConvert): ?>
            <form method="POST" action="/facturation/devis/convert" style="display:inline" onsubmit="return confirm('Convertir ce devis en facture ?');">
                <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                <input type="hidden" name="id" value="<?= (int)$quote['id'] ?>">
                <button type="submit" class="btn btn-sm btn-gold">✓ Convertir en facture</button>
            </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<div style="display:grid;grid-template-columns:2fr 1fr;gap:18px;">
    <!-- Colonne gauche -->
    <div>
        <!-- Client + dates -->
        <div style="background:#fff;border-radius:10px;padding:18px;margin-bottom:18px;box-shadow:0 1px 2px rgba(0,0,0,.06);">
            <h3 style="margin:0 0 12px;color:var(--navy);font-size:1rem;">📋 Informations</h3>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:15px;font-size:.9rem;">
                <div>
                    <strong style="color:#888;font-size:.78rem;text-transform:uppercase;">Client</strong><br>
                    <strong style="color:var(--navy);"><?= e($quote['client_name']) ?></strong><br>
                    <?php if (!empty($quote['client_ice'])): ?>ICE : <?= e($quote['client_ice']) ?><br><?php endif; ?>
                    <?php if (!empty($quote['client_email'])): ?>📧 <?= e($quote['client_email']) ?><br><?php endif; ?>
                    <?php if (!empty($quote['client_phone'])): ?>📞 <?= e($quote['client_phone']) ?><?php endif; ?>
                </div>
                <div>
                    <strong style="color:#888;font-size:.78rem;text-transform:uppercase;">Dates</strong><br>
                    Émission : <strong><?= formatDate($quote['date_emission']) ?></strong><br>
                    <?php if (!empty($quote['date_validite'])): ?>
                    Validité : <strong><?= formatDate($quote['date_validite']) ?></strong>
                    <?php
                    $daysLeft = (strtotime($quote['date_validite']) - time()) / 86400;
                    if (!$isConverted && in_array($quote['status'], ['envoye', 'brouillon'])) {
                        if ($daysLeft < 0) {
                            echo ' <span style="color:#e0564a;">(expiré depuis ' . abs((int)$daysLeft) . 'j)</span>';
                        } elseif ($daysLeft < 7) {
                            echo ' <span style="color:#c98a1e;">(' . (int)$daysLeft . 'j restants)</span>';
                        }
                    }
                    ?>
                    <br>
                    <?php endif; ?>
                    <?php if (!empty($quote['dossier_label'])): ?>
                    Dossier : <a href="/dossiers/show?id=<?= (int)$quote['dossier_id'] ?>"><?= e($quote['dossier_ref']) ?> — <?= e($quote['dossier_label']) ?></a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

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

        <!-- Notes -->
        <?php if (!empty($quote['notes'])): ?>
        <div style="background:#fff;border-radius:10px;padding:18px;box-shadow:0 1px 2px rgba(0,0,0,.06);">
            <h3 style="margin:0 0 8px;color:var(--navy);font-size:1rem;">📝 Notes</h3>
            <div style="font-size:.9rem;color:#555;"><?= nl2br(e($quote['notes'])) ?></div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Colonne droite : totaux -->
    <div>
        <div style="background:#fff;border-radius:10px;padding:18px;margin-bottom:18px;box-shadow:0 1px 2px rgba(0,0,0,.06);position:sticky;top:20px;">
            <h3 style="margin:0 0 15px;color:var(--navy);font-size:1rem;">💵 Totaux</h3>
            <table style="width:100%;font-size:.9rem;">
                <tr><td style="padding:5px 0;color:#666;">Total HT</td><td style="text-align:right;font-weight:600;"><?= formatMoney($quote['subtotal_ht']) ?></td></tr>

                <?php if (!empty($quote['discount_amount']) && (float)$quote['discount_amount'] != 0): ?>
                <tr><td style="padding:5px 0;color:#e0564a;">
                    Remise<?php if ($quote['discount_type'] === 'percent'): ?> (<?= number_format((float)$quote['discount_value'], 1) ?>%)<?php endif; ?>
                </td><td style="text-align:right;color:#e0564a;">− <?= formatMoney(abs((float)$quote['discount_amount'])) ?></td></tr>
                <tr><td style="padding:5px 0;color:#666;">HT après remise</td><td style="text-align:right;font-weight:600;"><?= formatMoney($quote['subtotal_ht_after_discount']) ?></td></tr>
                <?php endif; ?>

                <tr><td style="padding:5px 0;color:#666;">TVA</td><td style="text-align:right;font-weight:600;"><?= formatMoney($quote['tva_amount']) ?></td></tr>

                <tr style="background:var(--navy);color:white;"><td style="padding:12px 8px;font-weight:bold;">Total TTC</td><td style="text-align:right;padding:12px 8px;font-weight:bold;color:#e0a82e;font-size:1.05rem;"><?= formatMoney($quote['total_ttc']) ?></td></tr>
            </table>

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
$emailLogs = [];
try {
    $stmtEmails = Database::getInstance()->prepare("
        SELECT el.*, u.first_name, u.last_name
        FROM email_logs el
        LEFT JOIN users u ON u.id = el.sent_by
        WHERE el.quote_id = ?
        ORDER BY el.created_at DESC
        LIMIT 20
    ");
    $stmtEmails->execute([(int)$quote['id']]);
    $emailLogs = $stmtEmails->fetchAll();
} catch (Throwable $e) {}
?>

<?php if (!empty($emailLogs)): ?>
<div style="background:#fff;border-radius:10px;padding:18px;margin-top:18px;box-shadow:0 1px 2px rgba(0,0,0,.06);">
    <h3 style="margin:0 0 12px;color:var(--navy);font-size:1rem;">📧 Historique emails (<?= count($emailLogs) ?>)</h3>
    <table style="width:100%;border-collapse:collapse;font-size:.85rem;">
        <thead>
            <tr style="border-bottom:2px solid #eaf0f0;color:#666;">
                <th style="text-align:left;padding:8px 6px;">Date</th>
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
                <td style="padding:8px 6px;color:#555;"><?= e($log['to_email']) ?></td>
                <td style="padding:8px 6px;color:#888;font-size:.8rem;">
                    <?= $log['sent_by'] ? e(($log['first_name'] ?? '') . ' ' . ($log['last_name'] ?? '')) : '<em>Auto</em>' ?>
                </td>
                <td style="padding:8px 6px;text-align:center;">
                    <?php
                    $statusInfo = [
                        'queued'  => ['En file',  '#666',  '#eaf0f0'],
                        'sent'    => ['Envoyé',  '#15663f', '#e6f6ef'],
                        'opened'  => ['Ouvert',  '#155059', '#e6f1f9'],
                        'clicked' => ['Cliqué',  '#c98a1e', '#fdf3dd'],
                        'failed'  => ['Échec',   '#b8392f', '#fce9e7'],
                    ];
                    $st = $statusInfo[$log['status']] ?? ['?', '#666', '#eaf0f0'];
                    ?>
                    <span style="background:<?= $st[2] ?>;color:<?= $st[1] ?>;padding:3px 8px;border-radius:6px;font-size:.75rem;font-weight:600;"><?= $st[0] ?></span>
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
$emailModalDocType = 'quote';
$emailModalDocId = (int)$quote['id'];
$emailModalDocRef = $quote['ref'];
$emailModalClientEmail = $quote['client_email'] ?? '';
include APP_PATH . '/Views/facturation/email-modal.php';
?>
