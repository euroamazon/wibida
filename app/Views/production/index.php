<div style="padding:25px;max-width:1600px;margin:0 auto;">

    <!-- Header -->
    <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:20px;flex-wrap:wrap;gap:15px;">
        <div>
            <h1 style="font-size:1.6rem;color:var(--navy);margin:0 0 6px 0;">⚙️ Production</h1>
            <p style="color:var(--text-light);margin:0;font-size:.9rem;">
                Saisie comptable des périodes — Kanban style Trello.
            </p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a href="/production/auto-generate" style="padding:8px 14px;background:linear-gradient(135deg,#1f9d6b 0%,#1f9d6b 100%);color:#fff;text-decoration:none;border-radius:6px;font-size:.82rem;font-weight:600;">
                🔄 Auto-générer périodes
            </a>
            <a href="/parametres/taux-tva" style="padding:8px 14px;background:#fff;color:var(--navy);border:1px solid #ddd;text-decoration:none;border-radius:6px;font-size:.82rem;">
                ⚙️ Taux TVA
            </a>
        </div>
    </div>

    <!-- Flash -->
    <?php $_flash = getFlash(); ?>
    <?php if ($_flash && $_flash['type'] === 'success'): ?>
    <div style="background:#e6f6ef;border-left:4px solid var(--success);border-radius:6px;padding:12px 16px;margin-bottom:20px;font-size:.9rem;color:#15663f;"><?= e($_flash['message']) ?></div>
    <?php elseif ($_flash && ($_flash['type'] === 'error' || $_flash['type'] === 'info')): ?>
    <div style="background:<?= $_flash['type'] === 'info' ? '#fdf3dd' : '#fce9e7' ?>;border-left:4px solid <?= $_flash['type'] === 'info' ? '#c98a1e' : 'var(--danger)' ?>;border-radius:6px;padding:12px 16px;margin-bottom:20px;font-size:.9rem;color:<?= $_flash['type'] === 'info' ? '#c98a1e' : '#e0564a' ?>;"><?= e($_flash['message']) ?></div>
    <?php endif; ?>

    <!-- Stats -->
    <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(140px, 1fr));gap:10px;margin-bottom:20px;">
        <?php foreach ([
            ['label'=>'À démarrer',   'key'=>'not_started', 'icon'=>'🔓', 'color'=>'#9aa9ab'],
            ['label'=>'En saisie',    'key'=>'in_progress', 'icon'=>'⚙️', 'color'=>'#2d7fb8'],
            ['label'=>'En pause',     'key'=>'paused',      'icon'=>'⏸', 'color'=>'#e0a82e'],
            ['label'=>'En revue',     'key'=>'review',      'icon'=>'👁', 'color'=>'#8e4fb8'],
            ['label'=>'Validées',     'key'=>'validated',   'icon'=>'✅', 'color'=>'#1f9d6b'],
            ['label'=>'Clôturées',    'key'=>'closed',      'icon'=>'🔒', 'color'=>'#7e9094'],
        ] as $s): ?>
        <div style="background:#fff;border-radius:10px;padding:12px;box-shadow:0 2px 6px rgba(0,0,0,.05);border-left:4px solid <?= $s['color'] ?>;">
            <div style="font-size:1.4rem;font-weight:700;color:var(--navy);"><?= (int)($stats[$s['key']] ?? 0) ?></div>
            <div style="font-size:.75rem;color:var(--text-light);"><?= $s['icon'] ?> <?= $s['label'] ?></div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Filtres -->
    <form method="GET" action="/production" style="background:#fff;border-radius:10px;padding:12px 16px;margin-bottom:15px;box-shadow:0 2px 6px rgba(0,0,0,.05);display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
        <strong style="color:var(--navy);font-size:.85rem;">🎯 Filtres :</strong>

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
            <option value="tva"    <?= ($filterVolet ?? '') === 'tva'    ? 'selected' : '' ?>>💰 TVA</option>
            <option value="bilan"  <?= ($filterVolet ?? '') === 'bilan'  ? 'selected' : '' ?>>📊 Bilan</option>
            <option value="social" <?= ($filterVolet ?? '') === 'social' ? 'selected' : '' ?>>👥 Social</option>
            <option value="autre"  <?= ($filterVolet ?? '') === 'autre'  ? 'selected' : '' ?>>📁 Autre</option>
        </select>

        <select name="assigned" style="padding:7px 10px;border:1px solid #ddd;border-radius:6px;font-size:.82rem;min-width:180px;">
            <option value="">Tous les collaborateurs</option>
            <option value="me" <?= ($filterAssigned ?? '') === 'me' ? 'selected' : '' ?>>👤 Mes assignations</option>
            <?php foreach ($collaborateurs as $c): ?>
            <option value="<?= (int)$c['id'] ?>" <?= ($filterAssigned ?? '') == $c['id'] ? 'selected' : '' ?>>
                <?= e($c['first_name'] . ' ' . $c['last_name']) ?>
            </option>
            <?php endforeach; ?>
        </select>

        <button type="submit" style="padding:7px 14px;background:var(--navy);color:#fff;border:0;border-radius:6px;font-size:.82rem;cursor:pointer;">
            Filtrer
        </button>
        <?php if (!empty($filterDossier) || !empty($filterVolet) || !empty($filterAssigned)): ?>
        <a href="/production" style="padding:7px 10px;color:var(--text-light);text-decoration:none;font-size:.82rem;">↺ Effacer</a>
        <?php endif; ?>
    </form>

    <!-- Kanban -->
    <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(280px, 1fr));gap:12px;align-items:flex-start;">
        <?php foreach ($columns as $status => $col):
            // N'afficher que les colonnes avec contenu ou les statuts actifs
            if ($status === 'closed' && empty($col['periods']) && empty($filterDossier)) continue;
        ?>
        <div style="background:#fff;border-radius:10px;overflow:hidden;box-shadow:0 2px 6px rgba(0,0,0,.06);">
            <!-- Header colonne -->
            <div style="padding:12px 15px;background:<?= $col['color'] ?>;color:#fff;display:flex;justify-content:space-between;align-items:center;">
                <strong style="font-size:.9rem;"><?= e($col['label']) ?></strong>
                <span style="background:rgba(255,255,255,.25);padding:2px 10px;border-radius:10px;font-size:.72rem;font-weight:600;">
                    <?php $colTotal = $columnTotals[$status] ?? count($col['periods']); ?>
                    <?php if (!empty($columnHasMore[$status])): ?>
                        <?= count($col['periods']) ?> / <?= $colTotal ?>
                    <?php else: ?>
                        <?= $colTotal ?>
                    <?php endif; ?>
                </span>
            </div>

            <!-- Cards -->
            <div style="padding:10px;min-height:80px;">
                <?php if (empty($col['periods'])): ?>
                <div style="padding:20px 10px;text-align:center;color:var(--text-light);font-size:.8rem;font-style:italic;">
                    Aucune période
                </div>
                <?php else: ?>
                    <?php foreach ($col['periods'] as $p):
                        // Formater label période
                        $voletIcons = ['tva' => '💰', 'bilan' => '📊', 'social' => '👥', 'autre' => '📁'];
                        $icon = $voletIcons[$p['volet']] ?? '📁';

                        if ($p['frequency'] === 'monthly' && $p['month']) {
                            $moisNoms = ['','Jan','Fév','Mar','Avr','Mai','Juin','Juil','Aoû','Sep','Oct','Nov','Déc'];
                            $periodLabel = ($moisNoms[(int)$p['month']] ?? '') . ' ' . $p['year'];
                        } elseif ($p['frequency'] === 'quarterly' && $p['quarter']) {
                            $periodLabel = 'T' . (int)$p['quarter'] . ' ' . $p['year'];
                        } else {
                            $periodLabel = $p['year'];
                        }

                        // Progression documents
                        $docsTotal = (int)($p['docs_total'] ?? 0);
                        $docsReceived = (int)($p['docs_received'] ?? 0);
                        $docsPct = $docsTotal > 0 ? round(($docsReceived / $docsTotal) * 100) : 0;

                        // Deadline
                        $deadlineInfo = null;
                        if (!empty($p['deadline'])) {
                            $today = new DateTime();
                            $dl = new DateTime($p['deadline']);
                            $diff = (int)$today->diff($dl)->format('%r%a');
                            if ($diff < 0) {
                                $deadlineInfo = ['text' => 'En retard', 'color' => '#e0564a', 'icon' => '🔴'];
                            } elseif ($diff <= 3) {
                                $deadlineInfo = ['text' => 'J-' . $diff, 'color' => '#e0a82e', 'icon' => '🟠'];
                            } elseif ($diff <= 7) {
                                $deadlineInfo = ['text' => 'J-' . $diff, 'color' => '#2d7fb8', 'icon' => '🔵'];
                            }
                        }
                    ?>
                    <?php $isInvoiced = !empty($p['invoice_id']); ?>
                    <div style="background:<?= $isInvoiced ? '#e6f1f9' : '#f4f7f7' ?>;border:1px solid <?= $isInvoiced ? '#cfe6f5' : '#dde6e6' ?>;border-radius:10px;padding:10px;margin-bottom:8px;transition:box-shadow .1s;<?= $isInvoiced ? 'border-left:3px solid #4a3578;' : '' ?>"
                         onmouseover="this.style.boxShadow='0 2px 6px rgba(0,0,0,.1)'"
                         onmouseout="this.style.boxShadow='none'">

                        <!-- Titre -->
                        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px;margin-bottom:6px;">
                            <div style="font-weight:600;color:var(--navy);font-size:.85rem;">
                                <?= $icon ?> <?= e(ucfirst($p['volet'])) ?> <?= e($periodLabel) ?>
                            </div>
                            <div style="display:flex;flex-direction:column;align-items:flex-end;gap:3px;">
                                <?php if ($isInvoiced): ?>
                                <span style="background:#4a3578;color:#fff;padding:1px 7px;border-radius:10px;font-size:.62rem;font-weight:700;white-space:nowrap;letter-spacing:.3px;">
                                    📄 FACTURÉE
                                </span>
                                <?php endif; ?>
                                <?php if ($deadlineInfo): ?>
                                <span style="background:<?= $deadlineInfo['color'] ?>15;color:<?= $deadlineInfo['color'] ?>;padding:1px 6px;border-radius:10px;font-size:.65rem;font-weight:600;white-space:nowrap;">
                                    <?= $deadlineInfo['icon'] ?> <?= e($deadlineInfo['text']) ?>
                                </span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Client / Dossier -->
                        <div style="font-size:.75rem;color:var(--text-light);margin-bottom:6px;">
                            🏢 <?= e($p['client_name'] ?? '-') ?>
                            <div style="color:#999;font-size:.7rem;"><?= e($p['dossier_ref']) ?></div>
                        </div>

                        <!-- Barre de progression documents -->
                        <?php if ($docsTotal > 0): ?>
                        <div style="margin:8px 0;">
                            <div style="display:flex;justify-content:space-between;font-size:.68rem;color:var(--text-light);margin-bottom:3px;">
                                <span>📎 Documents</span>
                                <span><?= $docsReceived ?>/<?= $docsTotal ?></span>
                            </div>
                            <div style="background:#dde6e6;height:5px;border-radius:6px;overflow:hidden;">
                                <div style="background:<?= $docsPct === 100 ? '#1f9d6b' : ($docsPct >= 50 ? '#2d7fb8' : '#e0a82e') ?>;height:100%;width:<?= $docsPct ?>%;"></div>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- Infos session -->
                        <?php if ($p['session_id']): ?>
                        <div style="display:flex;justify-content:space-between;align-items:center;font-size:.7rem;color:var(--text-light);margin-top:8px;padding-top:6px;border-top:1px dashed #dde6e6;">
                            <?php if ($p['assigned_to']): ?>
                            <span>👤 <?= e(substr($p['assigned_first'] ?? '', 0, 1) . '. ' . ($p['assigned_last'] ?? '')) ?></span>
                            <?php endif; ?>
                            <?php if ((int)$p['entries_count'] > 0): ?>
                            <span>📝 <?= (int)$p['entries_count'] ?> lignes</span>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>

                        <!-- Actions -->
                        <div style="margin-top:8px;">
                            <?php if (!$p['session_id'] || $p['session_status'] === 'paused'): ?>
                            <form method="POST" action="/production/start" style="margin:0;">
                                <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                                <input type="hidden" name="period_id" value="<?= (int)$p['period_id'] ?>">
                                <button type="submit" style="width:100%;padding:6px;background:var(--navy);color:#fff;border:0;border-radius:6px;font-size:.75rem;cursor:pointer;font-weight:600;">
                                    <?= $p['session_id'] ? '▶️ Reprendre' : '🚀 Démarrer' ?>
                                </button>
                            </form>
                            <?php elseif ($p['session_status'] === 'in_progress'): ?>
                            <a href="/production/show?session_id=<?= (int)$p['session_id'] ?>" style="display:block;text-align:center;padding:6px;background:#2d7fb8;color:#fff;border-radius:6px;font-size:.75rem;text-decoration:none;font-weight:600;">
                                ✏️ Continuer
                            </a>
                            <?php elseif ($p['session_status'] === 'review'): ?>
                            <a href="/production/show?session_id=<?= (int)$p['session_id'] ?>" style="display:block;text-align:center;padding:6px;background:#8e4fb8;color:#fff;border-radius:6px;font-size:.75rem;text-decoration:none;font-weight:600;">
                                👁 Réviser
                            </a>
                            <?php elseif (in_array($p['session_status'], ['validated','closed'])): ?>
                            <a href="/production/show?session_id=<?= (int)$p['session_id'] ?>" style="display:block;text-align:center;padding:6px;background:#eaf0f0;color:var(--navy);border-radius:6px;font-size:.75rem;text-decoration:none;margin-bottom:5px;">
                                👁 Consulter
                            </a>
                            <?php if (!empty($p['invoice_id'])): ?>
                                <!-- Période déjà facturée → lien vers la facture -->
                                <a href="/facturation/show?id=<?= (int)$p['invoice_id'] ?>" style="display:block;text-align:center;padding:6px;background:#e4e0f7;color:#4a3578;border-radius:6px;font-size:.74rem;text-decoration:none;font-weight:600;border:1px solid #cdb8ee;">
                                    📄 Facture #<?= (int)$p['invoice_id'] ?>
                                </a>
                            <?php elseif ($p['session_status'] === 'validated'): ?>
                                <!-- Bouton "Facturer" uniquement sur les périodes validées non encore facturées -->
                                <a href="/production/invoice-form?session_id=<?= (int)$p['session_id'] ?>" style="display:block;text-align:center;padding:7px;background:linear-gradient(135deg,#e0a82e 0%,#f2c14e 100%);color:#fff;border-radius:6px;font-size:.74rem;text-decoration:none;font-weight:700;letter-spacing:.3px;">
                                    💰 Facturer
                                </a>
                            <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php if (!empty($columnHasMore[$status])): ?>
                        <a href="/production?view=list&status=<?= e($status) ?><?= !empty($filterDossier) ? '&dossier_id=' . (int)$filterDossier : '' ?><?= !empty($filterVolet) ? '&volet=' . urlencode($filterVolet) : '' ?><?= !empty($filterAssigned) ? '&assigned=' . urlencode((string)$filterAssigned) : '' ?>" style="display:block;text-align:center;padding:8px;margin-top:6px;background:rgba(0,0,0,.04);color:var(--navy);text-decoration:none;border-radius:6px;font-size:.78rem;border:1px dashed #ccc;">
                            Voir les <?= (int)$columnTotals[$status] ?> périodes →
                        </a>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Info footer -->
    <div style="background:#e6f1f9;border-left:4px solid #2d7fb8;border-radius:6px;padding:12px 14px;margin-top:20px;font-size:.82rem;color:#155059;">
        💡 <strong>Fonctionnement :</strong> Les périodes apparaissent automatiquement ici dès qu'elles sont créées dans les dossiers clients.
        Démarrez une session pour commencer la saisie. Les documents déposés par les clients sont utilisables comme référence pendant la saisie.
        <br><small style="color:var(--text-light);">🚧 Saisie Excel-like et exports disponibles dans les prochaines parties du ZIP 3.</small>
    </div>

</div>
