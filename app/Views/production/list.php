<?php
/**
 * Vue LISTE des périodes de production (filtrable + paginée).
 * Variables attendues :
 *   - $periods         : array de périodes pour la page courante
 *   - $totalPeriods    : nombre total (avant pagination)
 *   - $pagination      : Pagination
 *   - $dossiers        : array (filtre)
 *   - $collaborateurs  : array (filtre)
 *   - $filterDossier, $filterAssigned, $filterVolet, $filterStatus
 *   - $statusLabels, $statusColors
 */

$voletIcons = ['tva' => '💰', 'bilan' => '📊', 'social' => '👥', 'autre' => '📁'];
$voletLabels = ['tva' => 'TVA', 'bilan' => 'Bilan', 'social' => 'Social', 'autre' => 'Autre'];
$moisNoms = ['', 'Janv.', 'Févr.', 'Mars', 'Avr.', 'Mai', 'Juin', 'Juil.', 'Août', 'Sept.', 'Oct.', 'Nov.', 'Déc.'];

// Helper local
$formatPeriod = function (array $p) use ($voletLabels, $moisNoms): string {
    $vlbl = $voletLabels[$p['volet']] ?? ucfirst((string)$p['volet']);
    if (($p['frequency'] ?? '') === 'monthly' && !empty($p['month'])) {
        return $vlbl . ' ' . ($moisNoms[(int)$p['month']] ?? '') . ' ' . $p['year'];
    }
    if (($p['frequency'] ?? '') === 'quarterly' && !empty($p['quarter'])) {
        return $vlbl . ' T' . (int)$p['quarter'] . ' ' . $p['year'];
    }
    return $vlbl . ' ' . ($p['year'] ?? '');
};
?>

<div class="bc">
    <a href="/mes-taches">🏠</a><span class="sep">/</span>
    <a href="/production">⚙️ Production</a><span class="sep">/</span>
    <span class="cur">Vue liste</span>
</div>

<div class="card-flush">
    <div style="padding:14px 18px;">
        <h1 style="font-size:1.4rem;color:var(--navy);margin:0 0 6px 0;">⚙️ Production — Vue liste</h1>
        <p style="color:var(--text-light);margin:0;font-size:.85rem;">
            <?= (int)$totalPeriods ?> période<?= $totalPeriods > 1 ? 's' : '' ?> trouvée<?= $totalPeriods > 1 ? 's' : '' ?>
            <?php if (!empty($filterStatus) && isset($statusLabels[$filterStatus])): ?>
                · Statut : <strong style="color:<?= e($statusColors[$filterStatus] ?? '#666') ?>;"><?= e($statusLabels[$filterStatus]) ?></strong>
            <?php endif; ?>
            <?php if (($filterInvoiced ?? '') === 'yes'): ?>
                · <strong style="color:#4a3578;">📄 Facturées uniquement</strong>
            <?php elseif (($filterInvoiced ?? '') === 'no'): ?>
                · <strong style="color:#e0a82e;">⏳ À facturer uniquement</strong>
            <?php endif; ?>
        </p>
    </div>

    <!-- Filtres -->
    <form method="GET" action="/production" style="background:#f4f7f7;padding:12px 16px;border-top:1px solid #eee;border-bottom:1px solid #eee;display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
        <input type="hidden" name="view" value="list">

        <strong style="color:var(--navy);font-size:.85rem;">🎯 Filtres :</strong>

        <select name="status" style="padding:7px 10px;border:1px solid #ddd;border-radius:6px;font-size:.82rem;">
            <option value="">Tous statuts</option>
            <?php foreach ($statusLabels as $sk => $slbl): ?>
            <option value="<?= e($sk) ?>" <?= $filterStatus === $sk ? 'selected' : '' ?>>
                <?= e($slbl) ?>
            </option>
            <?php endforeach; ?>
        </select>

        <select name="dossier_id" style="padding:7px 10px;border:1px solid #ddd;border-radius:6px;font-size:.82rem;min-width:180px;">
            <option value="">Tous les dossiers</option>
            <?php foreach ($dossiers as $d): ?>
            <option value="<?= (int)$d['id'] ?>" <?= ($filterDossier ?? 0) == $d['id'] ? 'selected' : '' ?>>
                <?= e($d['ref']) ?> — <?= e($d['label']) ?>
            </option>
            <?php endforeach; ?>
        </select>

        <select name="volet" style="padding:7px 10px;border:1px solid #ddd;border-radius:6px;font-size:.82rem;">
            <option value="">Tous volets</option>
            <option value="tva"    <?= $filterVolet === 'tva'    ? 'selected' : '' ?>>💰 TVA</option>
            <option value="bilan"  <?= $filterVolet === 'bilan'  ? 'selected' : '' ?>>📊 Bilan</option>
            <option value="social" <?= $filterVolet === 'social' ? 'selected' : '' ?>>👥 Social</option>
            <option value="autre"  <?= $filterVolet === 'autre'  ? 'selected' : '' ?>>📁 Autre</option>
        </select>

        <select name="invoiced" style="padding:7px 10px;border:1px solid #ddd;border-radius:6px;font-size:.82rem;">
            <option value="">💰 Toutes (facturées + non)</option>
            <option value="yes" <?= ($filterInvoiced ?? '') === 'yes' ? 'selected' : '' ?>>📄 Facturées</option>
            <option value="no"  <?= ($filterInvoiced ?? '') === 'no'  ? 'selected' : '' ?>>⏳ À facturer (validées non facturées)</option>
        </select>

        <select name="assigned" style="padding:7px 10px;border:1px solid #ddd;border-radius:6px;font-size:.82rem;min-width:180px;">
            <option value="">Tous les collaborateurs</option>
            <option value="me" <?= $filterAssigned === 'me' ? 'selected' : '' ?>>👤 Mes assignations</option>
            <?php foreach ($collaborateurs as $c): ?>
            <option value="<?= (int)$c['id'] ?>" <?= $filterAssigned == $c['id'] ? 'selected' : '' ?>>
                <?= e($c['first_name'] . ' ' . $c['last_name']) ?>
            </option>
            <?php endforeach; ?>
        </select>

        <button type="submit" style="padding:7px 14px;background:var(--navy);color:#fff;border:0;border-radius:6px;font-size:.82rem;cursor:pointer;">
            Filtrer
        </button>

        <?php if (!empty($filterDossier) || !empty($filterVolet) || !empty($filterAssigned) || !empty($filterStatus)): ?>
        <a href="/production?view=list" style="padding:7px 10px;color:var(--text-light);text-decoration:none;font-size:.82rem;">↺ Effacer</a>
        <?php endif; ?>

        <span style="margin-left:auto;">
            <a href="/production" style="padding:7px 12px;background:#fff;color:var(--navy);border:1px solid #ddd;border-radius:6px;font-size:.82rem;text-decoration:none;">
                ← Retour Kanban
            </a>
        </span>
    </form>

    <?php if (empty($periods)): ?>
    <div style="padding:60px 20px;text-align:center;color:var(--text-light);">
        <div style="font-size:2.4rem;margin-bottom:12px;">📭</div>
        <p style="font-size:.9rem;">Aucune période ne correspond à ces filtres.</p>
    </div>
    <?php else: ?>
    <table>
        <thead>
            <tr>
                <th>Période</th>
                <th>Dossier / Client</th>
                <th>Statut</th>
                <th>Assigné</th>
                <th>Documents</th>
                <th>Échéance</th>
                <th>Progression</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($periods as $p):
                $status = $p['session_status'] ?? 'not_started';
                $isLate = !empty($p['deadline']) && strtotime($p['deadline']) < strtotime('today') && !in_array($status, ['validated','closed']);
                $voletIcon = $voletIcons[$p['volet']] ?? '📁';
            ?>
            <tr>
                <td>
                    <strong><?= $voletIcon ?> <?= e($formatPeriod($p)) ?></strong>
                </td>
                <td>
                    <?= e($p['client_name'] ?? '-') ?>
                    <br><small style="color:var(--text-light);"><?= e($p['dossier_ref'] ?? '') ?></small>
                </td>
                <td>
                    <span style="background:<?= e($statusColors[$status] ?? '#999') ?>;color:#fff;padding:3px 10px;border-radius:10px;font-size:.72rem;font-weight:600;white-space:nowrap;">
                        <?= e($statusLabels[$status] ?? $status) ?>
                    </span>
                </td>
                <td>
                    <?php if (!empty($p['assigned_first']) || !empty($p['assigned_last'])): ?>
                        <?= e(($p['assigned_first'] ?? '') . ' ' . ($p['assigned_last'] ?? '')) ?>
                    <?php else: ?>
                        <span style="color:var(--text-light);font-style:italic;">—</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php $docsTotal = (int)($p['docs_total'] ?? 0); $docsRecv = (int)($p['docs_received'] ?? 0); ?>
                    <?php if ($docsTotal > 0): ?>
                        <span style="color:<?= $docsRecv === $docsTotal ? '#15663f' : '#666' ?>;font-weight:500;">
                            <?= $docsRecv ?>/<?= $docsTotal ?>
                        </span>
                    <?php else: ?>
                        <span style="color:var(--text-light);">0/0</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if (!empty($p['deadline'])): ?>
                        <span style="<?= $isLate ? 'color:#e0564a;font-weight:600;' : '' ?>">
                            <?= $isLate ? '⚠ ' : '' ?><?= formatDate($p['deadline']) ?>
                        </span>
                    <?php else: ?>
                        <span style="color:var(--text-light);">—</span>
                    <?php endif; ?>
                </td>
                <td style="width:120px;">
                    <?php $progress = (int)($p['progress'] ?? 0); ?>
                    <?= progressBar($progress) ?>
                </td>
                <td style="text-align:right;white-space:nowrap;">
                    <?php if (!empty($p['session_id'])): ?>
                        <?php if (in_array($status, ['validated','closed'])): ?>
                            <a href="/production/show?session_id=<?= (int)$p['session_id'] ?>" class="btn btn-sm btn-out">👁 Voir</a>
                            <?php if (!empty($p['invoice_id'])): ?>
                                <a href="/facturation/show?id=<?= (int)$p['invoice_id'] ?>" class="btn btn-sm" style="background:#e4e0f7;color:#4a3578;border:1px solid #cdb8ee;font-weight:600;">
                                    📄 Fact #<?= (int)$p['invoice_id'] ?>
                                </a>
                            <?php elseif ($status === 'validated'): ?>
                                <a href="/production/invoice-form?session_id=<?= (int)$p['session_id'] ?>" class="btn btn-sm" style="background:linear-gradient(135deg,#e0a82e 0%,#f2c14e 100%);color:#fff;font-weight:700;border:0;">
                                    💰 Facturer
                                </a>
                            <?php endif; ?>
                        <?php else: ?>
                            <a href="/production/show?session_id=<?= (int)$p['session_id'] ?>" class="btn btn-sm btn-gold">▶ Ouvrir</a>
                        <?php endif; ?>
                    <?php else: ?>
                        <form method="POST" action="/production/start-session" style="display:inline;margin:0;">
                            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                            <input type="hidden" name="period_id" value="<?= (int)$p['period_id'] ?>">
                            <button type="submit" class="btn btn-sm btn-gold">🚀 Démarrer</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <div style="padding:0 18px;">
        <?= $pagination->render('/production?view=list'
            . ($filterStatus  !== '' ? '&status='   . urlencode($filterStatus)  : '')
            . ($filterDossier > 0    ? '&dossier_id=' . (int)$filterDossier    : '')
            . ($filterVolet   !== '' ? '&volet='    . urlencode($filterVolet)   : '')
            . ($filterAssigned!== '' ? '&assigned=' . urlencode((string)$filterAssigned) : '')
            . (($filterInvoiced ?? '') !== '' ? '&invoiced=' . urlencode($filterInvoiced) : '')
        ) ?>
    </div>
    <?php endif; ?>
</div>
