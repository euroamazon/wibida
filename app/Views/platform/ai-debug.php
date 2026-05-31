<?php
/**
 * Vue : debug IA — affiche les raw_response des logs d'extraction.
 * Variables : $log (sélectionné), $logs (20 derniers)
 */
?>

<div style="padding:24px;max-width:1300px;margin:0 auto;">

    <!-- Header -->
    <div style="margin-bottom:18px;">
        <h1 style="font-size:1.6rem;color:#155059;margin:0 0 4px 0;">🐛 Debug IA — Réponses brutes</h1>
        <p style="color:#7e9094;margin:0;font-size:.92rem;">
            Affiche le contenu brut renvoyé par l'IA pour chaque extraction (utile pour comprendre les échecs).
        </p>
    </div>

    <!-- Liste des logs -->
    <div style="background:#fff;border-radius:10px;padding:18px 22px;box-shadow:0 2px 6px rgba(0,0,0,.06);margin-bottom:18px;">
        <h3 style="margin:0 0 12px;color:#155059;font-size:1.05rem;font-weight:700;">📋 20 derniers logs</h3>

        <div style="overflow-x:auto;">
            <table style="width:100%;border-collapse:collapse;font-size:.84rem;">
                <thead style="background:#f4f7f7;border-bottom:2px solid #dde6e6;">
                    <tr>
                        <th style="padding:8px 10px;text-align:left;font-weight:700;color:#5a6b6e;">ID</th>
                        <th style="padding:8px 10px;text-align:left;font-weight:700;color:#5a6b6e;">Date</th>
                        <th style="padding:8px 10px;text-align:left;font-weight:700;color:#5a6b6e;">Cabinet</th>
                        <th style="padding:8px 10px;text-align:left;font-weight:700;color:#5a6b6e;">Section</th>
                        <th style="padding:8px 10px;text-align:left;font-weight:700;color:#5a6b6e;">Fichier</th>
                        <th style="padding:8px 10px;text-align:center;font-weight:700;color:#5a6b6e;">Statut</th>
                        <th style="padding:8px 10px;text-align:center;font-weight:700;color:#5a6b6e;">Entries</th>
                        <th style="padding:8px 10px;text-align:center;font-weight:700;color:#5a6b6e;">Confiance</th>
                        <th style="padding:8px 10px;text-align:right;font-weight:700;color:#5a6b6e;">Tokens out</th>
                        <th style="padding:8px 10px;text-align:center;font-weight:700;color:#5a6b6e;">Raw</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $l):
                        $success = (int)$l['success'] === 1;
                        $entries = (int)($l['entries_count'] ?? 0);
                        $hasRaw = !empty($l['has_raw']);
                        $isSelected = $log && (int)$log['id'] === (int)$l['id'];
                        $rowBg = $isSelected ? '#fdf3dd' : (!$success ? '#fce9e7' : ($entries === 0 && $success ? '#fdf3dd' : '#fff'));
                    ?>
                    <tr style="border-bottom:1px solid #eaf0f0;background:<?= $rowBg ?>;">
                        <td style="padding:7px 10px;color:#9aa9ab;font-weight:700;">#<?= (int)$l['id'] ?></td>
                        <td style="padding:7px 10px;color:#7e9094;white-space:nowrap;font-size:.78rem;">
                            <?= e(date('d/m H:i:s', strtotime($l['created_at']))) ?>
                        </td>
                        <td style="padding:7px 10px;color:#155059;font-weight:600;"><?= e($l['cabinet_name']) ?></td>
                        <td style="padding:7px 10px;color:#7e9094;"><?= e($l['section'] ?? '—') ?></td>
                        <td style="padding:7px 10px;color:#7e9094;font-size:.78rem;max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="<?= e($l['file_name'] ?? '') ?>">
                            <?= e($l['file_name'] ?? '—') ?>
                        </td>
                        <td style="padding:7px 10px;text-align:center;">
                            <?= $success ? '<span style="color:#1f9d6b;font-weight:700;">✓</span>' : '<span style="color:#e0564a;font-weight:700;">✗</span>' ?>
                        </td>
                        <td style="padding:7px 10px;text-align:center;color:<?= $entries === 0 ? '#e0564a' : '#1f9d6b' ?>;font-weight:700;">
                            <?= $entries ?>
                        </td>
                        <td style="padding:7px 10px;text-align:center;color:#7e9094;">
                            <?= $l['confidence'] !== null ? $l['confidence'] . '%' : '—' ?>
                        </td>
                        <td style="padding:7px 10px;text-align:right;color:#7e9094;font-size:.78rem;">
                            <?= $l['tokens_out'] !== null ? number_format((int)$l['tokens_out'], 0, ',', ' ') : '—' ?>
                        </td>
                        <td style="padding:7px 10px;text-align:center;">
                            <?php if ($hasRaw): ?>
                            <a href="/platform/ai-debug?id=<?= (int)$l['id'] ?>" style="background:#155059;color:#fff;padding:3px 10px;border-radius:6px;text-decoration:none;font-size:.74rem;font-weight:600;">👁 Voir</a>
                            <?php else: ?>
                            <span style="color:#9aa9ab;font-size:.74rem;">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if (empty($logs)): ?>
        <div style="text-align:center;padding:30px;color:#9aa9ab;">
            <p style="margin:0;">Aucun log d'extraction.</p>
        </div>
        <?php endif; ?>
    </div>

    <!-- Détail d'un log -->
    <?php if ($log): ?>
    <div style="background:#fff;border-radius:10px;padding:18px 22px;box-shadow:0 2px 6px rgba(0,0,0,.06);margin-bottom:18px;">
        <h3 style="margin:0 0 14px;color:#155059;font-size:1.1rem;font-weight:700;">
            🔍 Détail log #<?= (int)$log['id'] ?>
            <small style="color:#7e9094;font-weight:400;font-size:.85rem;">— <?= e($log['file_name']) ?></small>
        </h3>

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;margin-bottom:18px;font-size:.85rem;">
            <div><strong style="color:#7e9094;">Cabinet :</strong> <?= e($log['cabinet_name']) ?></div>
            <div><strong style="color:#7e9094;">Utilisateur :</strong> <?= e(trim($log['user_name'] ?? '') ?: '—') ?></div>
            <div><strong style="color:#7e9094;">Section :</strong> <?= e($log['section']) ?></div>
            <div><strong style="color:#7e9094;">Date :</strong> <?= e($log['created_at']) ?></div>
            <div><strong style="color:#7e9094;">Modèle :</strong> <code style="background:#eaf0f0;padding:1px 5px;border-radius:6px;font-size:.78rem;"><?= e($log['model']) ?></code></div>
            <div><strong style="color:#7e9094;">Tokens in/out :</strong> <?= (int)$log['tokens_in'] ?> / <?= (int)$log['tokens_out'] ?></div>
            <div><strong style="color:#7e9094;">Coût :</strong> <?= number_format((float)$log['cost_eur'], 4, ',', ' ') ?>€</div>
            <div><strong style="color:#7e9094;">Temps :</strong> <?= (int)$log['response_time_ms'] ?>ms</div>
            <div><strong style="color:#7e9094;">Entries extraites :</strong> <span style="color:<?= (int)$log['entries_count'] === 0 ? '#e0564a' : '#1f9d6b' ?>;font-weight:700;"><?= (int)$log['entries_count'] ?></span></div>
            <div><strong style="color:#7e9094;">Confiance :</strong> <?= $log['confidence'] !== null ? $log['confidence'] . '%' : '—' ?></div>
        </div>

        <?php if (!empty($log['error_message'])): ?>
        <div style="background:#fce9e7;color:#b8392f;padding:12px 16px;border-radius:10px;margin-bottom:14px;">
            <strong>❌ Erreur :</strong> <?= e($log['error_message']) ?>
        </div>
        <?php endif; ?>

        <h4 style="margin:14px 0 8px;color:#155059;font-size:.95rem;font-weight:700;">📄 Réponse brute de l'IA</h4>
        <?php
        $raw = (string)($log['raw_response'] ?? '');
        $isJson = false;
        $parsed = null;
        if (!empty($raw)) {
            $cleaned = preg_replace('/^```(?:json)?\s*/', '', trim($raw));
            $cleaned = preg_replace('/\s*```$/', '', $cleaned);
            $parsed = json_decode($cleaned, true);
            $isJson = is_array($parsed);
        }
        ?>

        <?php if (empty($raw)): ?>
        <div style="background:#fdf3dd;color:#c98a1e;padding:12px 16px;border-radius:10px;">
            ⚠️ Pas de raw_response stocké. Cette extraction date d'avant le fix de debug, ou la colonne n'a pas été ajoutée.
        </div>
        <?php else: ?>

        <?php if ($isJson): ?>
        <div style="background:#e6f6ef;color:#1f9d6b;padding:8px 14px;border-radius:6px;margin-bottom:10px;font-size:.85rem;">
            ✅ JSON valide · Document type : <strong><?= e($parsed['document_type'] ?? '—') ?></strong>
            · Confiance déclarée : <strong><?= isset($parsed['confidence']) ? $parsed['confidence'] : '—' ?>%</strong>
            · Entries déclarées : <strong><?= isset($parsed['entries']) && is_array($parsed['entries']) ? count($parsed['entries']) : 0 ?></strong>
            <?php if (!empty($parsed['notes'])): ?>
            <div style="margin-top:5px;"><em>Notes IA :</em> <?= e($parsed['notes']) ?></div>
            <?php endif; ?>
        </div>
        <?php else: ?>
        <div style="background:#fce9e7;color:#b8392f;padding:8px 14px;border-radius:6px;margin-bottom:10px;font-size:.85rem;">
            ❌ JSON invalide ou incomplet (probablement tronqué — augmenter max_tokens)
        </div>
        <?php endif; ?>

        <pre style="background:#0b2b2f;color:#dde6e6;padding:14px;border-radius:10px;overflow:auto;max-height:600px;font-size:.78rem;line-height:1.5;font-family:'Courier New', monospace;"><?= e($raw) ?></pre>

        <?php endif; ?>
    </div>
    <?php endif; ?>

</div>
