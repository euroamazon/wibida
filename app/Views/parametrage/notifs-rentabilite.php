<?php
/**
 * Vue : paramétrage notifications rentabilité.
 * Variables : $settings, $users, $recentNotifs, $criticalClients, $objAlerts
 */
$flash = getFlash();

$enabled = !empty($settings['enabled']);
$channel = $settings['channel'] ?? 'inapp';
$thresholdWarning = (float)($settings['threshold_warning'] ?? 10);
$thresholdCritical = (float)($settings['threshold_critical'] ?? 0);
$thresholdObjectif = (float)($settings['threshold_objectif'] ?? 70);
$frequencyDaily = !empty($settings['frequency_daily']);
$frequencyWeekly = !empty($settings['frequency_weekly']);
$selectedRecipients = $settings['recipients'] ?? [];
if (!is_array($selectedRecipients)) $selectedRecipients = [];
$selectedRecipients = array_map('intval', $selectedRecipients);

$nbCritical = count(array_filter($criticalClients, fn($c) => $c['severity'] === 'critical'));
$nbWarning = count(array_filter($criticalClients, fn($c) => $c['severity'] === 'warning'));
$nbObjAlerts = count($objAlerts);
$totalAlerts = $nbCritical + $nbWarning + $nbObjAlerts;
?>

<div style="padding:24px;max-width:1100px;margin:0 auto;">

    <!-- Header -->
    <div style="margin-bottom:18px;">
        <a href="/parametrage" style="color:var(--text-light);text-decoration:none;font-size:.85rem;">← Paramétrage</a>
        <h1 style="font-size:1.6rem;color:var(--navy);margin:8px 0 4px 0;">🔔 Notifications de rentabilité</h1>
        <p style="color:#7e9094;margin:0;font-size:.92rem;">
            Soyez alerté automatiquement quand un client devient déficitaire ou que ses objectifs ne sont pas atteints.
        </p>
    </div>

    <?php if ($flash): ?>
    <div style="margin-bottom:16px;padding:12px 16px;border-radius:10px;background:<?= $flash['type']==='success'?'#e6f6ef':($flash['type']==='warning'?'#fdf3dd':($flash['type']==='info'?'#e6f1f9':'#fce9e7')) ?>;color:<?= $flash['type']==='success'?'#1f9d6b':($flash['type']==='warning'?'#c98a1e':($flash['type']==='info'?'#155059':'#b8392f')) ?>;font-size:.88rem;">
        <?= e($flash['message']) ?>
    </div>
    <?php endif; ?>

    <!-- Aperçu des alertes actuelles -->
    <?php if ($totalAlerts > 0): ?>
    <div style="background:linear-gradient(135deg,#155059 0%,#155059 100%);color:#fff;border-radius:10px;padding:16px 20px;margin-bottom:18px;">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
            <div>
                <div style="font-weight:700;font-size:1rem;">📡 Aperçu : <?= (int)$totalAlerts ?> alerte<?= $totalAlerts > 1 ? 's' : '' ?> actuellement détectée<?= $totalAlerts > 1 ? 's' : '' ?></div>
                <div style="font-size:.82rem;opacity:.85;margin-top:4px;">
                    <?php if ($nbCritical > 0): ?>🔴 <?= $nbCritical ?> critique<?= $nbCritical > 1 ? 's' : '' ?><?php endif; ?>
                    <?php if ($nbWarning > 0): ?> · 🟡 <?= $nbWarning ?> warning<?= $nbWarning > 1 ? 's' : '' ?><?php endif; ?>
                    <?php if ($nbObjAlerts > 0): ?> · 🎯 <?= $nbObjAlerts ?> objectif<?= $nbObjAlerts > 1 ? 's' : '' ?> en retard<?php endif; ?>
                </div>
            </div>
            <a href="/clients/rentabilite" style="background:rgba(255,255,255,.15);color:#fff;padding:8px 16px;border-radius:6px;text-decoration:none;font-size:.85rem;font-weight:600;">
                📊 Voir le détail →
            </a>
        </div>
    </div>
    <?php else: ?>
    <div style="background:#e6f6ef;color:#1f9d6b;border-radius:10px;padding:14px 18px;margin-bottom:18px;font-size:.88rem;">
        ✅ Aucune alerte actuellement. Tous vos clients sont rentables !
    </div>
    <?php endif; ?>

    <!-- Formulaire -->
    <form method="POST" action="/parametrage/notifs-rentabilite/save" id="notifsForm">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">

        <!-- Activation -->
        <div style="background:#fff;border-radius:10px;box-shadow:0 2px 6px rgba(0,0,0,.06);margin-bottom:16px;">
            <div style="padding:14px 22px;border-bottom:1px solid #dde6e6;background:#f4f7f7;">
                <h3 style="margin:0;color:var(--navy);font-size:1rem;font-weight:700;">🔔 Activation</h3>
            </div>
            <div style="padding:18px 22px;">
                <label style="display:flex;align-items:center;gap:10px;cursor:pointer;">
                    <input type="checkbox" name="enabled" value="1" <?= $enabled ? 'checked' : '' ?> style="width:18px;height:18px;cursor:pointer;">
                    <div>
                        <div style="font-weight:600;color:var(--navy);">Activer les notifications de rentabilité</div>
                        <div style="font-size:.82rem;color:#7e9094;margin-top:2px;">
                            Sans activation, aucune notification ne sera envoyée même si le cron tourne.
                        </div>
                    </div>
                </label>
            </div>
        </div>

        <!-- Canaux -->
        <div style="background:#fff;border-radius:10px;box-shadow:0 2px 6px rgba(0,0,0,.06);margin-bottom:16px;">
            <div style="padding:14px 22px;border-bottom:1px solid #dde6e6;background:#f4f7f7;">
                <h3 style="margin:0;color:var(--navy);font-size:1rem;font-weight:700;">📡 Canaux de notification</h3>
            </div>
            <div style="padding:18px 22px;">
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;">
                    <?php foreach ([
                        'inapp' => ['🔔', 'In-app uniquement', 'Notif dans la cloche'],
                        'email' => ['📧', 'Email uniquement', 'Email aux destinataires'],
                        'both'  => ['🔔📧', 'Email + In-app', 'Recommandé'],
                        'none'  => ['🚫', 'Désactivé', 'Pas de notification'],
                    ] as $val => $info): ?>
                    <label style="display:flex;align-items:center;gap:10px;padding:12px;border:2px solid <?= $channel === $val ? '#155059' : '#dde6e6' ?>;border-radius:10px;cursor:pointer;background:<?= $channel === $val ? '#f4f7f7' : '#fff' ?>;transition:all .15s;">
                        <input type="radio" name="channel" value="<?= e($val) ?>" <?= $channel === $val ? 'checked' : '' ?> style="cursor:pointer;">
                        <div>
                            <div style="font-weight:600;color:var(--navy);font-size:.9rem;"><?= $info[0] ?> <?= e($info[1]) ?></div>
                            <div style="font-size:.78rem;color:#7e9094;margin-top:2px;"><?= e($info[2]) ?></div>
                        </div>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Seuils -->
        <div style="background:#fff;border-radius:10px;box-shadow:0 2px 6px rgba(0,0,0,.06);margin-bottom:16px;">
            <div style="padding:14px 22px;border-bottom:1px solid #dde6e6;background:#f4f7f7;">
                <h3 style="margin:0;color:var(--navy);font-size:1rem;font-weight:700;">⚙️ Seuils d'alerte</h3>
            </div>
            <div style="padding:18px 22px;">
                <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:14px;">
                    <div>
                        <label style="display:block;font-weight:600;color:var(--navy);font-size:.88rem;margin-bottom:6px;">
                            🟡 Marge faible (alerte)
                        </label>
                        <div style="display:flex;align-items:center;gap:6px;">
                            <input type="number" name="threshold_warning" value="<?= $thresholdWarning ?>"
                                   step="0.5" min="-100" max="100"
                                   style="width:90px;padding:7px 10px;border:1px solid #b6c4c4;border-radius:6px;font-size:.88rem;text-align:right;">
                            <span style="color:#7e9094;font-weight:600;">%</span>
                        </div>
                        <p style="font-size:.74rem;color:#7e9094;margin:4px 0 0;">
                            Alerte si marge < ce seuil. Défaut : 10%.
                        </p>
                    </div>
                    <div>
                        <label style="display:block;font-weight:600;color:var(--navy);font-size:.88rem;margin-bottom:6px;">
                            🔴 Marge critique
                        </label>
                        <div style="display:flex;align-items:center;gap:6px;">
                            <input type="number" name="threshold_critical" value="<?= $thresholdCritical ?>"
                                   step="0.5" min="-100" max="100"
                                   style="width:90px;padding:7px 10px;border:1px solid #b6c4c4;border-radius:6px;font-size:.88rem;text-align:right;">
                            <span style="color:#7e9094;font-weight:600;">%</span>
                        </div>
                        <p style="font-size:.74rem;color:#7e9094;margin:4px 0 0;">
                            Alerte critique si marge < ce seuil. Défaut : 0% (déficitaire).
                        </p>
                    </div>
                    <div>
                        <label style="display:block;font-weight:600;color:var(--navy);font-size:.88rem;margin-bottom:6px;">
                            🎯 Projection objectif
                        </label>
                        <div style="display:flex;align-items:center;gap:6px;">
                            <input type="number" name="threshold_objectif" value="<?= $thresholdObjectif ?>"
                                   step="1" min="0" max="100"
                                   style="width:90px;padding:7px 10px;border:1px solid #b6c4c4;border-radius:6px;font-size:.88rem;text-align:right;">
                            <span style="color:#7e9094;font-weight:600;">%</span>
                        </div>
                        <p style="font-size:.74rem;color:#7e9094;margin:4px 0 0;">
                            Alerte si projection < ce % de l'objectif. Défaut : 70%.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Fréquence -->
        <div style="background:#fff;border-radius:10px;box-shadow:0 2px 6px rgba(0,0,0,.06);margin-bottom:16px;">
            <div style="padding:14px 22px;border-bottom:1px solid #dde6e6;background:#f4f7f7;">
                <h3 style="margin:0;color:var(--navy);font-size:1rem;font-weight:700;">📅 Fréquence</h3>
            </div>
            <div style="padding:18px 22px;display:flex;flex-direction:column;gap:14px;">
                <label style="display:flex;align-items:center;gap:10px;cursor:pointer;">
                    <input type="checkbox" name="frequency_daily" value="1" <?= $frequencyDaily ? 'checked' : '' ?> style="width:18px;height:18px;cursor:pointer;">
                    <div>
                        <div style="font-weight:600;color:var(--navy);">⚡ Alerte immédiate (quotidien)</div>
                        <div style="font-size:.82rem;color:#7e9094;margin-top:2px;">
                            Notifier dès qu'un nouveau client passe en zone critique. Anti-spam : 1 alerte / 7 jours / client.
                        </div>
                    </div>
                </label>
                <label style="display:flex;align-items:center;gap:10px;cursor:pointer;">
                    <input type="checkbox" name="frequency_weekly" value="1" <?= $frequencyWeekly ? 'checked' : '' ?> style="width:18px;height:18px;cursor:pointer;">
                    <div>
                        <div style="font-weight:600;color:var(--navy);">📊 Récapitulatif hebdomadaire (lundi 8h)</div>
                        <div style="font-size:.82rem;color:#7e9094;margin-top:2px;">
                            Bilan complet de tous les clients en alerte chaque lundi.
                        </div>
                    </div>
                </label>
            </div>
        </div>

        <!-- Destinataires -->
        <div style="background:#fff;border-radius:10px;box-shadow:0 2px 6px rgba(0,0,0,.06);margin-bottom:16px;">
            <div style="padding:14px 22px;border-bottom:1px solid #dde6e6;background:#f4f7f7;">
                <h3 style="margin:0;color:var(--navy);font-size:1rem;font-weight:700;">👥 Destinataires</h3>
            </div>
            <div style="padding:18px 22px;">
                <p style="font-size:.84rem;color:#7e9094;margin:0 0 14px;">
                    Si aucun destinataire n'est sélectionné, tous les <strong>cabinet_admin</strong> recevront les notifications par défaut.
                </p>
                <?php if (empty($users)): ?>
                <div style="text-align:center;padding:20px;color:#9aa9ab;">
                    Aucun utilisateur éligible (cabinet_admin / expert).
                </div>
                <?php else: ?>
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:10px;">
                    <?php foreach ($users as $u):
                        $isSelected = in_array((int)$u['id'], $selectedRecipients, true);
                        $isAdmin = ($u['role_name'] ?? '') === 'cabinet_admin';
                    ?>
                    <label style="display:flex;align-items:center;gap:10px;padding:10px 14px;border:1px solid #dde6e6;border-radius:6px;cursor:pointer;background:<?= $isSelected ? '#e6f6ef' : '#fff' ?>;">
                        <input type="checkbox" name="recipients[]" value="<?= (int)$u['id'] ?>" <?= $isSelected ? 'checked' : '' ?> style="width:16px;height:16px;cursor:pointer;">
                        <div style="flex:1;min-width:0;">
                            <div style="color:var(--navy);font-weight:600;font-size:.86rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                <?= e(trim(($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? ''))) ?>
                                <?php if ($isAdmin): ?>
                                <span style="background:#155059;color:#fff;font-size:.65rem;padding:1px 6px;border-radius:10px;font-weight:500;margin-left:4px;">admin</span>
                                <?php endif; ?>
                            </div>
                            <div style="font-size:.74rem;color:#7e9094;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                <?= e($u['email']) ?> · <?= e($u['role_label']) ?>
                            </div>
                        </div>
                    </label>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Boutons -->
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-top:18px;">
            <div></div>
            <div style="display:flex;gap:10px;flex-wrap:wrap;">
                <button type="submit" style="padding:10px 24px;background:linear-gradient(135deg,#155059,#155059);color:#fff;border:0;border-radius:6px;font-size:.92rem;font-weight:600;cursor:pointer;">
                    💾 Sauvegarder
                </button>
            </div>
        </div>
    </form>

    <!-- Bouton tester (séparé du form principal) -->
    <?php if ($enabled): ?>
    <form method="POST" action="/parametrage/notifs-rentabilite/test" style="margin-top:14px;">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
        <div style="background:#e6f1f9;border:1px solid #cfe6f5;border-radius:10px;padding:14px 18px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
            <div style="color:#155059;font-size:.86rem;">
                💡 Vous pouvez tester l'envoi des notifications maintenant. Anti-spam désactivé pour le test.
            </div>
            <button type="submit" style="padding:8px 18px;background:#fff;color:#155059;border:1px solid #155059;border-radius:6px;font-size:.85rem;font-weight:600;cursor:pointer;">
                📧 Tester maintenant
            </button>
        </div>
    </form>
    <?php endif; ?>

    <!-- Historique -->
    <?php if (!empty($recentNotifs)): ?>
    <div style="background:#fff;border-radius:10px;box-shadow:0 2px 6px rgba(0,0,0,.06);margin-top:18px;overflow:hidden;">
        <div style="padding:14px 22px;border-bottom:1px solid #dde6e6;background:#f4f7f7;">
            <h3 style="margin:0;color:var(--navy);font-size:1rem;font-weight:700;">📜 Historique des 10 dernières notifications</h3>
        </div>
        <div style="overflow-x:auto;">
            <table style="width:100%;border-collapse:collapse;font-size:.84rem;">
                <thead style="background:#f4f7f7;">
                    <tr>
                        <th style="padding:9px 12px;text-align:left;font-weight:700;color:#5a6b6e;">Date</th>
                        <th style="padding:9px 12px;text-align:left;font-weight:700;color:#5a6b6e;">Type</th>
                        <th style="padding:9px 12px;text-align:left;font-weight:700;color:#5a6b6e;">Client</th>
                        <th style="padding:9px 12px;text-align:left;font-weight:700;color:#5a6b6e;">Sujet</th>
                        <th style="padding:9px 12px;text-align:center;font-weight:700;color:#5a6b6e;">Canal</th>
                        <th style="padding:9px 12px;text-align:center;font-weight:700;color:#5a6b6e;">Destinataires</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentNotifs as $n):
                        $sevColor = $n['severity'] === 'critical' ? '#e0564a' : ($n['severity'] === 'warning' ? '#e0a82e' : '#22808f');
                        $sevIcon = $n['severity'] === 'critical' ? '🔴' : ($n['severity'] === 'warning' ? '🟡' : 'ℹ️');
                    ?>
                    <tr style="border-top:1px solid #eaf0f0;">
                        <td style="padding:8px 12px;color:#7e9094;font-size:.78rem;white-space:nowrap;">
                            <?= e(date('d/m H:i', strtotime($n['sent_at']))) ?>
                        </td>
                        <td style="padding:8px 12px;">
                            <span style="background:<?= $sevColor ?>15;color:<?= $sevColor ?>;padding:2px 8px;border-radius:10px;font-size:.74rem;font-weight:700;">
                                <?= $sevIcon ?> <?= e($n['notification_type']) ?>
                            </span>
                        </td>
                        <td style="padding:8px 12px;color:var(--navy);font-weight:600;">
                            <?= e($n['client_name'] ?? '— (récap)') ?>
                        </td>
                        <td style="padding:8px 12px;color:#7e9094;max-width:300px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                            <?= e($n['subject'] ?? '—') ?>
                        </td>
                        <td style="padding:8px 12px;text-align:center;color:#9aa9ab;font-size:.78rem;">
                            <?= e($n['channel']) ?>
                        </td>
                        <td style="padding:8px 12px;text-align:center;color:#155059;font-weight:600;">
                            <?= (int)$n['recipients_count'] ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

</div>

<style>
@media (max-width: 768px) {
    div[style*="grid-template-columns:repeat(3,1fr)"] {
        grid-template-columns: 1fr !important;
    }
}
</style>
