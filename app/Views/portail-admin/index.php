<div style="padding:25px;max-width:1400px;margin:0 auto;">

    <!-- En-tête -->
    <div style="margin-bottom:25px;">
        <h1 style="font-size:1.6rem;color:var(--navy);margin:0 0 6px 0;">🏢 Gestion portail client</h1>
        <p style="color:var(--text-light);margin:0;font-size:.9rem;">
            Configurez les demandes de documents par client et suivez l'avancement des périodes TVA / Bilan.
        </p>
    </div>

    <!-- Stats -->
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:15px;margin-bottom:25px;">
        <div style="background:#fff;border-radius:10px;padding:18px;box-shadow:0 2px 6px rgba(0,0,0,.04);">
            <div style="font-size:.75rem;text-transform:uppercase;color:var(--text-light);letter-spacing:.5px;margin-bottom:8px;">Total dossiers</div>
            <div style="font-size:1.8rem;font-weight:700;color:var(--navy);"><?= $stats['total_dossiers'] ?></div>
        </div>
        <div style="background:#fff;border-radius:10px;padding:18px;box-shadow:0 2px 6px rgba(0,0,0,.04);">
            <div style="font-size:.75rem;text-transform:uppercase;color:var(--text-light);letter-spacing:.5px;margin-bottom:8px;">Assujettis TVA</div>
            <div style="font-size:1.8rem;font-weight:700;color:var(--gold);"><?= $stats['with_tva'] ?></div>
        </div>
        <div style="background:#fff;border-radius:10px;padding:18px;box-shadow:0 2px 6px rgba(0,0,0,.04);">
            <div style="font-size:.75rem;text-transform:uppercase;color:var(--text-light);letter-spacing:.5px;margin-bottom:8px;">Avec bilan</div>
            <div style="font-size:1.8rem;font-weight:700;color:var(--success);"><?= $stats['with_bilan'] ?></div>
        </div>
        <div style="background:#fff;border-radius:10px;padding:18px;box-shadow:0 2px 6px rgba(0,0,0,.04);">
            <div style="font-size:.75rem;text-transform:uppercase;color:var(--text-light);letter-spacing:.5px;margin-bottom:8px;">Avec salariés</div>
            <div style="font-size:1.8rem;font-weight:700;color:#2d7fb8;"><?= $stats['with_social'] ?></div>
        </div>
    </div>

    <!-- Actions rapides -->
    <div style="margin-bottom:20px;display:flex;gap:10px;flex-wrap:wrap;">
        <a href="/portail-admin/categories" style="padding:8px 16px;background:var(--navy);color:#fff;text-decoration:none;border-radius:6px;font-size:.85rem;font-weight:500;">
            📑 Gérer les catégories
        </a>
    </div>

    <!-- Tableau des dossiers -->
    <div style="background:#fff;border-radius:10px;overflow:hidden;box-shadow:0 2px 6px rgba(0,0,0,.06);">
        <div style="padding:15px 20px;border-bottom:1px solid #eaf0f0;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
            <h2 style="margin:0;font-size:1.1rem;color:var(--navy);">📂 Dossiers clients (<?= isset($pagination) ? (int)$pagination->total : count($dossiers) ?>)</h2>

            <!-- Filtres / Recherche -->
            <form method="GET" action="/portail-admin" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                <input type="text" name="search" value="<?= e($search ?? '') ?>" placeholder="🔍 Réf, label, client..." style="padding:7px 11px;border:1px solid #ddd;border-radius:6px;font-size:.85rem;width:200px;">
                <select name="tva_frequency" style="padding:7px 11px;border:1px solid #ddd;border-radius:6px;font-size:.85rem;">
                    <option value="">Toutes fréquences TVA</option>
                    <option value="monthly" <?= ($tvaFrequency ?? '') === 'monthly' ? 'selected' : '' ?>>Mensuelle</option>
                    <option value="quarterly" <?= ($tvaFrequency ?? '') === 'quarterly' ? 'selected' : '' ?>>Trimestrielle</option>
                    <option value="none" <?= ($tvaFrequency ?? '') === 'none' ? 'selected' : '' ?>>Aucune</option>
                </select>
                <button type="submit" style="background:#155059;color:#fff;border:0;padding:7px 14px;border-radius:6px;cursor:pointer;font-size:.82rem;font-weight:600;">Filtrer</button>
                <?php if (!empty($search) || !empty($tvaFrequency)): ?>
                <a href="/portail-admin" style="font-size:.78rem;color:#888;text-decoration:none;padding:7px 10px;border:1px solid #eee;border-radius:6px;background:#f4f7f7;">✕ Reset</a>
                <?php endif; ?>
            </form>
        </div>

        <?php if (empty($dossiers)): ?>
            <div style="padding:40px;text-align:center;color:var(--text-light);">
                <div style="font-size:2.5rem;margin-bottom:10px;">📁</div>
                <p>Aucun dossier client à afficher.</p>
            </div>
        <?php else: ?>
        <table style="width:100%;border-collapse:collapse;">
            <thead>
                <tr style="background:#eaf0f0;">
                    <th style="padding:10px 16px;text-align:left;font-weight:600;font-size:.82rem;color:var(--text-light);">Dossier</th>
                    <th style="padding:10px 16px;text-align:left;font-weight:600;font-size:.82rem;color:var(--text-light);">Client</th>
                    <th style="padding:10px 16px;text-align:center;font-weight:600;font-size:.82rem;color:var(--text-light);">Config</th>
                    <th style="padding:10px 16px;text-align:left;font-weight:600;font-size:.82rem;color:var(--text-light);">Période courante</th>
                    <th style="padding:10px 16px;text-align:center;font-weight:600;font-size:.82rem;color:var(--text-light);">Avancement</th>
                    <th style="padding:10px 16px;text-align:right;font-weight:600;font-size:.82rem;color:var(--text-light);">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($dossiers as $d): ?>
                <tr style="border-top:1px solid #eaf0f0;">
                    <td style="padding:12px 16px;">
                        <div style="font-weight:600;color:var(--navy);font-size:.9rem;"><?= e($d['ref']) ?></div>
                        <div style="color:var(--text-light);font-size:.8rem;"><?= e($d['label']) ?></div>
                    </td>
                    <td style="padding:12px 16px;">
                        <div style="font-weight:500;color:var(--navy);font-size:.88rem;"><?= e($d['client_name'] ?? 'N/A') ?></div>
                        <?php if (!empty($d['client_email'])): ?>
                        <div style="color:var(--text-light);font-size:.75rem;"><?= e($d['client_email']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td style="padding:12px 16px;text-align:center;">
                        <?php
                        $badges = [];
                        if ($d['tva_frequency'] === 'monthly')   $badges[] = '<span style="background:#e6f1f9;color:#2d7fb8;padding:2px 8px;border-radius:10px;font-size:.7rem;">TVA M</span>';
                        if ($d['tva_frequency'] === 'quarterly') $badges[] = '<span style="background:#e6f1f9;color:#2d7fb8;padding:2px 8px;border-radius:10px;font-size:.7rem;">TVA T</span>';
                        if ($d['tva_frequency'] === 'none')       $badges[] = '<span style="background:#eaf0f0;color:#888;padding:2px 8px;border-radius:10px;font-size:.7rem;">Pas TVA</span>';
                        if (!empty($d['has_bilan']))  $badges[] = '<span style="background:#e6f6ef;color:#1f9d6b;padding:2px 8px;border-radius:10px;font-size:.7rem;">Bilan</span>';
                        if (!empty($d['has_social'])) $badges[] = '<span style="background:#fdf3dd;color:#c98a1e;padding:2px 8px;border-radius:10px;font-size:.7rem;">Social</span>';
                        echo implode(' ', $badges);
                        ?>
                    </td>
                    <td style="padding:12px 16px;">
                        <?php if (!empty($d['current_period'])): ?>
                            <div style="font-size:.85rem;color:var(--navy);font-weight:500;">
                                <?= e(DocumentManager::periodLabel($d['current_period'])) ?>
                            </div>
                            <?php if (!empty($d['current_period']['deadline'])): ?>
                            <?php
                                $deadline = strtotime($d['current_period']['deadline']);
                                $daysLeft = ceil(($deadline - time()) / 86400);
                                $color = $daysLeft < 0 ? 'var(--danger)' : ($daysLeft < 7 ? 'var(--warn)' : 'var(--text-light)');
                            ?>
                            <div style="font-size:.72rem;color:<?= $color ?>;">
                                📅 Échéance : <?= formatDate($d['current_period']['deadline']) ?>
                                <?php if ($daysLeft < 0): ?>
                                    (<?= abs($daysLeft) ?>j de retard)
                                <?php elseif ($daysLeft < 7): ?>
                                    (J-<?= $daysLeft ?>)
                                <?php endif; ?>
                            </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <span style="color:var(--text-light);font-size:.82rem;">—</span>
                        <?php endif; ?>
                    </td>
                    <td style="padding:12px 16px;text-align:center;">
                        <?php if (!empty($d['progress'])): ?>
                            <?php
                            $pct = $d['progress']['percentage'];
                            $color = $pct >= 100 ? 'var(--success)' : ($pct >= 50 ? 'var(--warn)' : 'var(--danger)');
                            ?>
                            <div style="display:inline-flex;flex-direction:column;align-items:center;gap:3px;">
                                <div style="width:100px;height:8px;background:#eee;border-radius:6px;overflow:hidden;">
                                    <div style="width:<?= $pct ?>%;height:100%;background:<?= $color ?>;transition:.3s;"></div>
                                </div>
                                <div style="font-size:.72rem;color:<?= $color ?>;font-weight:600;">
                                    <?= $d['progress']['received'] ?> / <?= $d['progress']['total'] ?> docs
                                </div>
                            </div>
                        <?php else: ?>
                            <span style="color:var(--text-light);font-size:.82rem;">—</span>
                        <?php endif; ?>
                    </td>
                    <td style="padding:12px 16px;text-align:right;">
                        <a href="/portail-admin/config?dossier_id=<?= $d['id'] ?>" style="padding:6px 12px;background:#eaf0f0;color:var(--navy);text-decoration:none;border-radius:6px;font-size:.78rem;border:1px solid #ddd;">
                            ⚙️ Configurer
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php if (isset($pagination)): ?>
        <div style="padding:0 20px 12px;">
            <?= $pagination->render('/portail-admin') ?>
        </div>
        <?php endif; ?>
        <?php endif; ?>
    </div>

    <!-- Info -->
    <div style="background:#e6f1f9;border-left:4px solid #2d7fb8;border-radius:6px;padding:12px 16px;margin-top:20px;font-size:.85rem;color:#155059;">
        <strong>💡 Ce que fait cette page :</strong><br>
        Cette page est le <strong>centre de contrôle</strong> de la production documentaire.
        Pour chaque client, configurez la fréquence TVA (mensuelle/trimestrielle/aucune), le bilan, les salariés, etc.
        Les périodes sont créées automatiquement selon votre config.
        Le portail client (prochain ZIP) permettra aux clients de déposer les documents demandés.
    </div>

</div>
