<div style="padding:25px;max-width:1200px;margin:0 auto;">

    <!-- En-tête -->
    <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:25px;flex-wrap:wrap;gap:15px;">
        <div>
            <h1 style="font-size:1.6rem;color:var(--navy);margin:0 0 6px 0;">⚡ Rappels automatiques</h1>
            <p style="color:var(--text-light);margin:0;font-size:.9rem;max-width:700px;">
                Activez les rappels qui vous intéressent. Ils seront envoyés automatiquement par notification
                au bon utilisateur, sans configuration technique.
            </p>
        </div>
        <form method="POST" action="/rappels/run-now" style="flex-shrink:0;">
            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
            <button type="submit" style="padding:10px 18px;background:var(--gold);color:var(--navy);border:0;border-radius:6px;font-weight:600;cursor:pointer;font-size:.9rem;">
                ▶️ Tester maintenant
            </button>
        </form>
    </div>

    <!-- Statistiques globales -->
    <?php
    $totalStats30d = array_sum($stats);
    $enabledCount = count(array_filter($rulesByCode, fn($r) => (int)$r['is_enabled'] === 1));
    $totalCount = count($catalog);
    ?>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:15px;margin-bottom:25px;">
        <div style="background:#fff;border-radius:10px;padding:18px;box-shadow:0 2px 6px rgba(0,0,0,.04);">
            <div style="font-size:.75rem;text-transform:uppercase;color:var(--text-light);letter-spacing:.5px;margin-bottom:8px;">Règles actives</div>
            <div style="font-size:1.8rem;font-weight:700;color:var(--navy);">
                <?= $enabledCount ?> <span style="font-size:1rem;color:var(--text-light);font-weight:400;">/ <?= $totalCount ?></span>
            </div>
        </div>
        <div style="background:#fff;border-radius:10px;padding:18px;box-shadow:0 2px 6px rgba(0,0,0,.04);">
            <div style="font-size:.75rem;text-transform:uppercase;color:var(--text-light);letter-spacing:.5px;margin-bottom:8px;">Rappels envoyés (30j)</div>
            <div style="font-size:1.8rem;font-weight:700;color:var(--gold);"><?= $totalStats30d ?></div>
        </div>
        <div style="background:#fff;border-radius:10px;padding:18px;box-shadow:0 2px 6px rgba(0,0,0,.04);">
            <div style="font-size:.75rem;text-transform:uppercase;color:var(--text-light);letter-spacing:.5px;margin-bottom:8px;">Dernière exécution</div>
            <div style="font-size:1rem;font-weight:600;color:var(--navy);">
                <?php
                $lastRun = null;
                foreach ($rulesByCode as $r) {
                    if ($r['last_run_at'] && (!$lastRun || $r['last_run_at'] > $lastRun)) {
                        $lastRun = $r['last_run_at'];
                    }
                }
                echo $lastRun ? formatDateTime($lastRun) : '<span style="color:var(--text-light);font-weight:400;">Jamais</span>';
                ?>
            </div>
        </div>
    </div>

    <!-- Règles groupées par catégorie -->
    <?php foreach ($catalogByCategory as $category => $rules): ?>
    <div style="margin-bottom:30px;">
        <h2 style="font-size:1.1rem;color:var(--navy);margin:0 0 12px 0;padding-bottom:8px;border-bottom:2px solid var(--gold);">
            <?= e($category) ?>
        </h2>

        <?php foreach ($rules as $code => $meta): ?>
            <?php
            $rule = $rulesByCode[$code] ?? ['is_enabled' => 0, 'channel_notif' => 1, 'config_arr' => [], 'last_count' => 0];
            $isEnabled = (int)$rule['is_enabled'] === 1;
            $sentCount = $stats[$code] ?? 0;
            ?>
            <div style="background:#fff;border-radius:10px;margin-bottom:12px;overflow:hidden;
                        box-shadow:0 2px 6px rgba(0,0,0,.04);
                        border-left:4px solid <?= $isEnabled ? 'var(--success)' : '#ddd' ?>;">

                <form method="POST" action="/rappels/save">
                    <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                    <input type="hidden" name="code" value="<?= e($code) ?>">

                    <div style="padding:16px 20px;">
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:20px;flex-wrap:wrap;">

                            <!-- Infos règle -->
                            <div style="flex:1;min-width:300px;">
                                <div style="font-weight:600;color:var(--navy);margin-bottom:4px;">
                                    <span style="font-size:1.15rem;margin-right:6px;"><?= $meta['icon'] ?></span>
                                    <?= e($meta['label']) ?>
                                </div>
                                <div style="font-size:.85rem;color:var(--text-light);margin-bottom:6px;">
                                    <?= e($meta['desc']) ?>
                                </div>
                                <div style="font-size:.75rem;color:var(--text-light);">
                                    👥 <strong>Destinataires :</strong> <?= e($meta['target']) ?>
                                    <?php if ($sentCount > 0): ?>
                                        · 📬 <strong><?= $sentCount ?></strong> envoyé(s) les 30 derniers jours
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Switch + params + bouton -->
                            <div style="display:flex;gap:12px;align-items:center;flex-wrap:wrap;">

                                <?php if (!empty($meta['params'])): ?>
                                    <?php foreach ($meta['params'] as $param => $pmeta): ?>
                                        <?php $value = $rule['config_arr'][$param] ?? $pmeta['default']; ?>
                                        <label style="display:flex;flex-direction:column;gap:2px;font-size:.75rem;color:var(--text-light);">
                                            <span><?= e($pmeta['label']) ?></span>
                                            <input type="number"
                                                   name="<?= e($param) ?>"
                                                   value="<?= (int)$value ?>"
                                                   min="<?= (int)($pmeta['min'] ?? 1) ?>"
                                                   max="<?= (int)($pmeta['max'] ?? 999) ?>"
                                                   style="width:70px;padding:5px 8px;border:1px solid var(--border);border-radius:6px;">
                                        </label>
                                    <?php endforeach; ?>
                                <?php endif; ?>

                                <!-- Checkbox notification -->
                                <label style="display:flex;align-items:center;gap:4px;font-size:.75rem;color:var(--text-light);cursor:pointer;">
                                    <input type="checkbox" name="channel_notif" value="1"
                                           <?= (int)$rule['channel_notif'] === 1 ? 'checked' : '' ?>>
                                    🔔 Notif
                                </label>

                                <!-- Switch Activé/Désactivé -->
                                <label style="position:relative;display:inline-block;width:52px;height:28px;cursor:pointer;">
                                    <input type="checkbox" name="is_enabled" value="1"
                                           <?= $isEnabled ? 'checked' : '' ?>
                                           style="opacity:0;width:0;height:0;"
                                           onchange="this.closest('form').querySelector('button[type=submit]').click()">
                                    <span style="position:absolute;top:0;left:0;right:0;bottom:0;
                                                 background:<?= $isEnabled ? 'var(--success)' : '#ccc' ?>;
                                                 transition:.2s;border-radius:18px;"></span>
                                    <span style="position:absolute;top:3px;left:<?= $isEnabled ? '27px' : '3px' ?>;
                                                 width:22px;height:22px;background:#fff;border-radius:50%;
                                                 transition:.2s;"></span>
                                </label>

                                <button type="submit" style="padding:6px 12px;background:var(--navy);color:#fff;border:0;border-radius:6px;font-size:.8rem;cursor:pointer;">
                                    Enregistrer
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
    <?php endforeach; ?>

    <!-- Info technique -->
    <div style="background:#eaf0f0;border-radius:10px;padding:15px 20px;margin-top:30px;font-size:.85rem;color:var(--text-light);">
        <strong style="color:var(--navy);">💡 Comment ça marche ?</strong>
        <ul style="margin:8px 0;padding-left:20px;">
            <li>Les rappels sont exécutés automatiquement toutes les heures (tâche planifiée côté serveur).</li>
            <li>Un même rappel n'est envoyé qu'une seule fois pour chaque facture / tâche / événement concerné.</li>
            <li>Utilisez le bouton « Tester maintenant » pour déclencher immédiatement la vérification.</li>
            <li>Les notifications apparaissent dans la cloche 🔔 en haut à droite.</li>
        </ul>
    </div>

</div>
