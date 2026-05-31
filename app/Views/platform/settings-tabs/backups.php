<!-- Tab BACKUPS -->
<h2>💾 Sauvegardes globales (toutes plateforme)</h2>
<div class="panel-subtitle">Configuration globale + lancement de sauvegarde pour <strong>TOUS les cabinets</strong> en une fois.</div>

<!-- ============================================================ -->
<!-- ☁️ CONFIGURATION CLOUD (kDrive Infomaniak via WebDAV) -->
<!-- ============================================================ -->
<div style="background:#e6f1f9;border:1px solid #2d7fb8;border-radius:14px;padding:20px 24px;margin-bottom:24px;">
    <div style="display:flex;align-items:center;gap:12px;margin-bottom:8px;">
        <h3 style="margin:0;color:#155059;font-size:1.1rem;">☁️ Stockage cloud externe (kDrive Infomaniak)</h3>
        <?php if (!empty($cloud_configured)): ?>
        <span style="background:#1f9d6b;color:#fff;padding:3px 10px;border-radius:10px;font-size:.72rem;font-weight:600;">✅ Configuré</span>
        <?php else: ?>
        <span style="background:#e0564a;color:#fff;padding:3px 10px;border-radius:10px;font-size:.72rem;font-weight:600;">⚪ Non configuré</span>
        <?php endif; ?>
    </div>
    <p style="font-size:.83rem;color:#155059;margin:0 0 14px 0;line-height:1.5;">
        Envoyez automatiquement vos backups vers votre kDrive Infomaniak (hors-site, gratuit, inclus avec votre hébergement).
        <strong>Règle 3-2-1</strong> : 3 copies, 2 supports, 1 hors-site.
    </p>

    <form method="POST" action="/platform/settings/cloud" style="background:#fff;padding:16px 20px;border-radius:10px;">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:14px;">
            <div>
                <label style="font-size:.8rem;font-weight:600;color:#155059;display:block;margin-bottom:4px;">
                    <input type="checkbox" name="cloud_enabled" value="1" <?= ($cloud['cloud_enabled'] ?? '0') === '1' ? 'checked' : '' ?>> Activer le stockage cloud
                </label>
                <label style="font-size:.78rem;color:#6b4a2f;display:block;margin-top:8px;">
                    <input type="checkbox" name="cloud_auto_upload" value="1" <?= ($cloud['cloud_auto_upload'] ?? '1') === '1' ? 'checked' : '' ?>>
                    Upload automatique à chaque nouveau backup
                </label>
                <label style="font-size:.78rem;color:#6b4a2f;display:block;margin-top:6px;">
                    <input type="checkbox" name="cloud_keep_local" value="1" <?= ($cloud['cloud_keep_local'] ?? '1') === '1' ? 'checked' : '' ?>>
                    Garder le fichier local après upload
                </label>
            </div>

            <div>
                <label style="font-size:.78rem;font-weight:600;color:#155059;display:block;margin-bottom:4px;">URL WebDAV kDrive *</label>
                <input type="text" name="cloud_webdav_url" value="<?= e($cloud['cloud_webdav_url'] ?? '') ?>"
                       placeholder="https://YOUR-ID.connect.kdrive.infomaniak.com/"
                       style="width:100%;padding:7px 10px;border:1px solid #ddd;border-radius:6px;font-size:.82rem;font-family:monospace;box-sizing:border-box;">
                <div style="font-size:.7rem;color:#666;margin-top:2px;">Trouvez-la dans Manager Infomaniak → kDrive → WebDAV</div>
            </div>

            <div>
                <label style="font-size:.78rem;font-weight:600;color:#155059;display:block;margin-bottom:4px;">Email Infomaniak *</label>
                <input type="email" name="cloud_username" value="<?= e($cloud['cloud_username'] ?? '') ?>"
                       placeholder="votre@email.com"
                       style="width:100%;padding:7px 10px;border:1px solid #ddd;border-radius:6px;font-size:.82rem;box-sizing:border-box;" autocomplete="off">
            </div>

            <div>
                <label style="font-size:.78rem;font-weight:600;color:#155059;display:block;margin-bottom:4px;">Mot de passe d'application *</label>
                <input type="password" name="cloud_password" value="<?= e($cloud['cloud_password_masked'] ?? '') ?>"
                       placeholder="••••••••••"
                       style="width:100%;padding:7px 10px;border:1px solid #ddd;border-radius:6px;font-size:.82rem;font-family:monospace;box-sizing:border-box;" autocomplete="new-password">
                <div style="font-size:.7rem;color:#e0564a;margin-top:2px;">⚠️ Pas votre mdp normal — créez un "mot de passe d'application" dans Manager Infomaniak</div>
            </div>

            <div>
                <label style="font-size:.78rem;font-weight:600;color:#155059;display:block;margin-bottom:4px;">Dossier distant</label>
                <input type="text" name="cloud_remote_folder" value="<?= e($cloud['cloud_remote_folder'] ?? '/Backups-CabExpert') ?>"
                       placeholder="/Backups-CabExpert"
                       style="width:100%;padding:7px 10px;border:1px solid #ddd;border-radius:6px;font-size:.82rem;font-family:monospace;box-sizing:border-box;">
                <div style="font-size:.7rem;color:#666;margin-top:2px;">Sera créé automatiquement s'il n'existe pas</div>
            </div>

            <input type="hidden" name="cloud_provider" value="kdrive">
        </div>

        <div style="display:flex;gap:10px;margin-top:14px;flex-wrap:wrap;">
            <button type="submit" style="background:#2d7fb8;color:#fff;border:0;padding:9px 20px;border-radius:6px;cursor:pointer;font-weight:600;font-size:.85rem;">
                💾 Enregistrer
            </button>
            <button type="button" onclick="testCloud()" id="btnTestCloud" style="background:#fff;color:#2d7fb8;border:1px solid #2d7fb8;padding:9px 20px;border-radius:6px;cursor:pointer;font-weight:600;font-size:.85rem;">
                🧪 Tester la connexion
            </button>
            <button type="button" onclick="listCloudFiles()" style="background:#fff;color:#6b4a2f;border:1px solid #ddd;padding:9px 20px;border-radius:6px;cursor:pointer;font-weight:500;font-size:.85rem;">
                📂 Voir fichiers cloud
            </button>
        </div>
        <div id="cloudTestResult" style="margin-top:10px;"></div>
    </form>

    <details style="margin-top:14px;">
        <summary style="cursor:pointer;font-size:.82rem;font-weight:600;color:#155059;">📖 Comment configurer kDrive (pas-à-pas)</summary>
        <ol style="font-size:.8rem;color:#155059;line-height:1.7;margin:10px 0 0 0;padding-left:20px;">
            <li>Connectez-vous à <a href="https://manager.infomaniak.com" target="_blank" style="color:#2d7fb8;font-weight:600;">manager.infomaniak.com</a></li>
            <li>Allez dans <strong>kDrive</strong> → votre Drive (s'il existe — sinon activez l'offre gratuite)</li>
            <li>Menu <strong>"Configuration WebDAV"</strong> → notez l'URL (forme : <code>https://abc123.connect.kdrive.infomaniak.com/</code>)</li>
            <li>Allez dans <strong>"Mots de passe d'application"</strong> → <strong>+ Créer</strong></li>
            <li>Nom : "CabExpert Backup" → Cocher accès kDrive → Générer</li>
            <li>Copier le mot de passe (visible une seule fois !)</li>
            <li>Coller dans le champ "Mot de passe d'application" ci-dessus</li>
            <li>Tester avec le bouton "🧪 Tester la connexion"</li>
        </ol>
    </details>
</div>
<!-- ============================================================ -->

<div class="alert-info" style="margin-bottom:20px;">
    💡 <strong>À noter :</strong> Chaque cabinet dispose <strong>déjà</strong> de sa propre page de sauvegardes individuelles (menu "Sauvegardes" dans l'espace cabinet).
    Cet onglet est dédié aux <strong>opérations multi-cabinets</strong> (lancer un backup pour tous d'un coup, configurer un cron global).
</div>

<form method="POST" action="/platform/settings/backups">
    <input type="hidden" name="_token" value="<?= Csrf::token() ?>">

    <div class="form-row">
        <div>
            <div class="form-label">Activer sauvegardes auto</div>
            <div class="form-help">Nécessite un cron sur le serveur (voir aide en bas)</div>
        </div>
        <div class="form-control">
            <label class="toggle-switch">
                <input type="checkbox" name="auto_backup_enabled" value="1" <?= ($backups['auto_backup_enabled'] ?? '0') === '1' ? 'checked' : '' ?>>
                <span><strong>Sauvegardes automatiques activées</strong></span>
            </label>
        </div>
    </div>

    <div class="form-row">
        <div>
            <div class="form-label">Fréquence</div>
            <div class="form-help">Chaque sauvegarde inclut toute la BDD</div>
        </div>
        <div class="form-control">
            <select name="backup_frequency" style="max-width:300px;">
                <option value="daily"   <?= ($backups['backup_frequency'] ?? '') === 'daily'   ? 'selected' : '' ?>>📅 Quotidienne (recommandé)</option>
                <option value="weekly"  <?= ($backups['backup_frequency'] ?? '') === 'weekly'  ? 'selected' : '' ?>>🗓 Hebdomadaire</option>
                <option value="manual"  <?= ($backups['backup_frequency'] ?? '') === 'manual'  ? 'selected' : '' ?>>✋ Manuel uniquement</option>
            </select>
        </div>
    </div>

    <div class="form-row">
        <div>
            <div class="form-label">Rétention</div>
            <div class="form-help">Les anciennes sauvegardes sont supprimées après cette durée</div>
        </div>
        <div class="form-control">
            <div class="form-inline">
                <input type="number" name="backup_retention_days" min="1" max="365" value="<?= e($backups['backup_retention_days'] ?? 30) ?>" style="width:100px;"> jours
            </div>
        </div>
    </div>

    <div class="form-row">
        <div>
            <div class="form-label">Stockage</div>
            <div class="form-help">Où stocker les fichiers de sauvegarde</div>
        </div>
        <div class="form-control">
            <select name="backup_storage" style="max-width:300px;">
                <option value="local" <?= ($backups['backup_storage'] ?? '') === 'local' ? 'selected' : '' ?>>💽 Serveur local (/backups)</option>
                <option value="s3"    <?= ($backups['backup_storage'] ?? '') === 's3'    ? 'selected' : '' ?>>☁️ Amazon S3 (futur)</option>
                <option value="ftp"   <?= ($backups['backup_storage'] ?? '') === 'ftp'   ? 'selected' : '' ?>>📡 FTP distant (futur)</option>
            </select>
        </div>
    </div>

    <div class="save-bar">
        <button type="submit" class="btn-save">💾 Enregistrer</button>
    </div>
</form>

<!-- Backup manuel -->
<div style="background:#f4f7f7;padding:20px;border-radius:10px;margin-top:24px;">
    <h3 style="margin:0 0 10px 0;font-size:1rem;color:var(--navy);">🚀 Lancer un backup global (tous cabinets)</h3>
    <p style="color:var(--text-light);font-size:.85rem;margin:0 0 12px 0;">
        Crée immédiatement une sauvegarde pour <strong>chaque cabinet de la plateforme</strong>.
        Durée : ~30 sec par cabinet.
    </p>
    <button type="button" onclick="runBackup()" id="btnBackup" class="btn-secondary">📦 Démarrer backup tous cabinets</button>
    <div id="backupResult" style="margin-top:10px;"></div>
</div>

<!-- Historique -->
<div style="display:flex;justify-content:space-between;align-items:center;margin:30px 0 10px 0;flex-wrap:wrap;gap:10px;">
    <h3 style="margin:0;font-size:1rem;color:var(--navy);">
        📋 Historique récent (tous cabinets)
        <?php if (!empty($backups_total_count)): ?>
        <span style="font-size:.78rem;color:#888;font-weight:400;">(<?= (int)$backups_total_count ?> au total)</span>
        <?php endif; ?>
    </h3>

    <!-- Barre de recherche -->
    <?php
    $search = $backups_search ?? '';
    $search_label = '🔍 Cabinet, fichier ou label...';
    $search_action = '/platform/settings';
    $search_hidden = ['tab' => 'backups'];
    $search_width = '230px';
    include APP_PATH . '/Views/partials/_search_bar.php';
    ?>
</div>

<?php if (empty($backup_history)): ?>
<div class="alert-info">
    <?php if (!empty($backups_search)): ?>
    Aucun backup trouvé pour la recherche "<strong><?= e($backups_search) ?></strong>".
    <?php else: ?>
    Aucun backup historique pour l'instant.
    <?php endif; ?>
</div>
<?php else: ?>
<div style="overflow-x:auto;">
<table style="width:100%;border-collapse:collapse;font-size:.85rem;">
    <thead>
        <tr style="background:#eaf0f0;">
            <th style="padding:10px;text-align:left;">Fichier</th>
            <th style="padding:10px;text-align:left;">Cabinet</th>
            <th style="padding:10px;text-align:center;">Statut</th>
            <th style="padding:10px;text-align:right;">Taille</th>
            <th style="padding:10px;text-align:left;">Date</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($backup_history as $b):
            $sc = $b['status'] === 'completed' ? '#1f9d6b' : ($b['status'] === 'failed' ? '#e0564a' : '#c98a1e');
            $sl = $b['status'] === 'completed' ? '✅ OK' : ($b['status'] === 'failed' ? '❌ Échec' : '⏳ En cours');
            // size peut venir de 'size' ou 'file_size' selon la version
            $sz = (int)($b['file_size'] ?? $b['size'] ?? 0);
        ?>
        <tr style="border-bottom:1px solid #eee;">
            <td style="padding:8px;font-family:monospace;font-size:.78rem;word-break:break-all;"><?= e($b['filename'] ?? '-') ?></td>
            <td style="padding:8px;font-size:.82rem;"><?= e($b['cabinet_name'] ?? '-') ?></td>
            <td style="padding:8px;text-align:center;color:<?= $sc ?>;font-weight:600;"><?= $sl ?></td>
            <td style="padding:8px;text-align:right;font-family:monospace;">
                <?php
                if ($sz > 1024*1024) echo number_format($sz/(1024*1024), 1) . ' Mo';
                elseif ($sz > 1024) echo number_format($sz/1024, 1) . ' Ko';
                elseif ($sz > 0) echo $sz . ' o';
                else echo '<span style="color:#e0564a;">0 o ⚠️</span>';
                ?>
            </td>
            <td style="padding:8px;font-size:.82rem;color:var(--text-light);"><?= e(formatDateTime($b['created_at'] ?? '')) ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
</div>

<!-- Pagination simple (sans partial pour éviter conflits) -->
<?php
$pag = $backups_pagination ?? null;
$itemsCount = isset($backup_history) && is_array($backup_history) ? count($backup_history) : 0;
if (!empty($pag) && is_array($pag) && !empty($pag['show'])):
    $totalPages = (int)($pag['total_pages'] ?? 1);
    $currentPage = (int)($pag['page'] ?? 1);
    $hasPrev = !empty($pag['has_prev']);
    $hasNext = !empty($pag['has_next']);
?>
<div style="display:flex;justify-content:space-between;align-items:center;margin-top:18px;padding:12px 0;border-top:1px solid #eee;flex-wrap:wrap;gap:10px;">
    <div style="font-size:.82rem;color:#666;">
        Page <strong><?= $currentPage ?></strong> sur <strong><?= $totalPages ?></strong>
        <?php if ($itemsCount > 0): ?>
        · <?= $itemsCount ?> backup(s) affiché(s) sur <?= (int)($pag['total'] ?? 0) ?>
        <?php endif; ?>
    </div>
    <div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;">
        <?php if ($hasPrev): ?>
        <a href="?tab=backups&page=<?= max(1, $currentPage - 1) ?><?= !empty($backups_search) ? '&q=' . urlencode($backups_search) : '' ?>"
           style="background:#fff;border:1px solid #ddd;padding:6px 12px;border-radius:6px;text-decoration:none;color:#155059;font-size:.82rem;">‹ Précédent</a>
        <?php else: ?>
        <span style="background:#eaf0f0;border:1px solid #eee;padding:6px 12px;border-radius:6px;color:#aaa;font-size:.82rem;">‹ Précédent</span>
        <?php endif; ?>

        <span style="background:#155059;color:#fff;padding:6px 12px;border-radius:6px;font-size:.82rem;font-weight:700;"><?= $currentPage ?></span>

        <?php if ($hasNext): ?>
        <a href="?tab=backups&page=<?= $currentPage + 1 ?><?= !empty($backups_search) ? '&q=' . urlencode($backups_search) : '' ?>"
           style="background:#fff;border:1px solid #ddd;padding:6px 12px;border-radius:6px;text-decoration:none;color:#155059;font-size:.82rem;">Suivant ›</a>
        <?php else: ?>
        <span style="background:#eaf0f0;border:1px solid #eee;padding:6px 12px;border-radius:6px;color:#aaa;font-size:.82rem;">Suivant ›</span>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>
<?php endif; ?>

<!-- ============================================================ -->
<!-- BACKUP APPLICATION COMPLÈTE (tout en un seul fichier) -->
<!-- ============================================================ -->
<div style="background:linear-gradient(135deg,#155059,#155059);color:#fff;border-radius:14px;padding:24px 28px;margin-top:30px;">
    <h2 style="color:#fff;margin:0 0 8px 0;font-size:1.2rem;">🌍 Sauvegarde GLOBALE de l'application</h2>
    <p style="color:rgba(255,255,255,.85);font-size:.9rem;margin:0 0 16px 0;line-height:1.55;">
        Génère <strong>UN SEUL FICHIER</strong> contenant toutes les données de l'application
        (tous cabinets, tous utilisateurs, toutes les tables système).
        <br>Idéal pour un stockage <strong>hors-site</strong> en cas de catastrophe majeure.
    </p>

    <div style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;">
        <button type="button" onclick="runGlobalBackup()" id="btnGlobalBackup"
                style="background:#e0a82e;color:#155059;border:0;border-radius:10px;padding:12px 24px;font-weight:700;cursor:pointer;font-size:.92rem;">
            🌍 Lancer la sauvegarde globale
        </button>
        <div style="font-size:.82rem;color:rgba(255,255,255,.7);">
            ⚠️ Peut prendre 1-5 min selon la taille de la base. Compression maximale (.sql.gz)
        </div>
    </div>
    <div id="globalBackupResult" style="margin-top:14px;"></div>
</div>

<?php if (!empty($global_backups)): ?>
<h3 style="margin:24px 0 10px 0;font-size:1rem;color:var(--navy);">🌍 Sauvegardes globales disponibles</h3>
<div style="overflow-x:auto;">
<table style="width:100%;border-collapse:collapse;font-size:.85rem;">
    <thead>
        <tr style="background:#eaf0f0;">
            <th style="padding:10px;text-align:left;">Fichier</th>
            <th style="padding:10px;text-align:left;">Description</th>
            <th style="padding:10px;text-align:right;">Taille</th>
            <th style="padding:10px;text-align:left;">Date</th>
            <th style="padding:10px;text-align:center;width:160px;">Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($global_backups as $gb):
            $sz = (int)($gb['file_size'] ?? $gb['size'] ?? 0);
        ?>
        <tr style="border-bottom:1px solid #eee;">
            <td style="padding:10px;font-family:monospace;font-size:.78rem;word-break:break-all;">
                <span style="color:#155059;font-weight:600;">🌍</span> <?= e($gb['filename']) ?>
            </td>
            <td style="padding:10px;font-size:.82rem;">
                <?= e($gb['label']) ?>
                <?php if (!empty($gb['notes'])): ?>
                <br><span style="font-size:.72rem;color:var(--text-light);"><?= e($gb['notes']) ?></span>
                <?php endif; ?>
            </td>
            <td style="padding:10px;text-align:right;font-family:monospace;font-weight:600;">
                <?php
                if ($sz > 1024*1024*1024) echo number_format($sz/(1024*1024*1024), 2) . ' Go';
                elseif ($sz > 1024*1024) echo number_format($sz/(1024*1024), 1) . ' Mo';
                elseif ($sz > 1024) echo number_format($sz/1024, 1) . ' Ko';
                else echo $sz . ' o';
                ?>
            </td>
            <td style="padding:10px;font-size:.82rem;color:var(--text-light);">
                <?= e(formatDateTime($gb['created_at'])) ?>
                <?php if (!empty($gb['cloud_uploaded_at'])): ?>
                <div style="font-size:.7rem;color:#2d7fb8;margin-top:3px;">☁️ <?= e(date('d/m H:i', strtotime($gb['cloud_uploaded_at']))) ?></div>
                <?php elseif (!empty($gb['cloud_error'])): ?>
                <div style="font-size:.7rem;color:#e0564a;margin-top:3px;" title="<?= e($gb['cloud_error']) ?>">☁️❌ Erreur</div>
                <?php endif; ?>
            </td>
            <td style="padding:10px;text-align:center;white-space:nowrap;">
                <button type="button" onclick="verifyGlobalBackup(<?= (int)$gb['id'] ?>, '<?= e($gb['filename']) ?>')"
                        style="background:#2d7fb8;color:#fff;border:0;padding:6px 10px;border-radius:6px;cursor:pointer;font-size:.78rem;font-weight:600;margin-right:3px;"
                        title="Vérifier l'intégrité">
                    🧪
                </button>
                <a href="/platform/settings/download-global-backup?id=<?= (int)$gb['id'] ?>"
                   style="background:#1f9d6b;color:#fff;text-decoration:none;padding:6px 10px;border-radius:6px;font-size:.78rem;font-weight:600;display:inline-block;margin-right:3px;"
                   title="Télécharger">
                    ⬇️
                </a>
                <?php if (!empty($cloud_configured)): ?>
                <button type="button" onclick="uploadToCloud(<?= (int)$gb['id'] ?>, '<?= e($gb['filename']) ?>', this)"
                        style="background:<?= !empty($gb['cloud_uploaded_at']) ? '#888' : '#2d7fb8' ?>;color:#fff;border:0;padding:6px 10px;border-radius:6px;cursor:pointer;font-size:.78rem;font-weight:600;margin-right:3px;"
                        title="<?= !empty($gb['cloud_uploaded_at']) ? 'Déjà uploadé — ré-envoyer' : 'Envoyer au cloud' ?>">
                    ☁️
                </button>
                <?php endif; ?>
                <button type="button" onclick="deleteGlobalBackup(<?= (int)$gb['id'] ?>, '<?= e($gb['filename']) ?>')"
                        style="background:#e0564a;color:#fff;border:0;padding:6px 10px;border-radius:6px;cursor:pointer;font-size:.78rem;font-weight:600;"
                        title="Supprimer">
                    🗑
                </button>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php endif; ?>

<!-- ============================================================ -->
<!-- 📦 BACKUP COMPLET (BDD + FICHIERS PHYSIQUES) -->
<!-- ============================================================ -->
<div style="background:linear-gradient(135deg,#155059,#7a5bd6);color:#fff;border-radius:14px;padding:24px 28px;margin-top:30px;">
    <h2 style="color:#fff;margin:0 0 8px 0;font-size:1.2rem;">📦 Backup COMPLET (BDD + Fichiers)</h2>
    <p style="color:rgba(255,255,255,.85);font-size:.9rem;margin:0 0 16px 0;line-height:1.55;">
        Inclut <strong>les données ET les fichiers physiques</strong> (PDF, scans, photos, justificatifs uploadés).
        <br>Format : archive <code style="background:rgba(255,255,255,.2);padding:1px 6px;border-radius:6px;">.tar.gz</code> contenant <code style="background:rgba(255,255,255,.2);padding:1px 6px;border-radius:6px;">database.sql</code> + dossier <code style="background:rgba(255,255,255,.2);padding:1px 6px;border-radius:6px;">uploads/</code>.
        <br>⚠️ <strong>Indispensable</strong> avant migration ou restauration totale.
    </p>

    <div style="display:flex;gap:14px;flex-wrap:wrap;align-items:center;margin-bottom:8px;">
        <select id="fullBackupCabinet" style="padding:10px 14px;border-radius:10px;border:0;font-size:.88rem;min-width:220px;">
            <option value="0">🌍 Toute la plateforme (tous cabinets)</option>
            <?php foreach (($cabinets_list ?? []) as $c): ?>
            <option value="<?= (int)$c['id'] ?>">🏢 <?= e($c['name']) ?> uniquement</option>
            <?php endforeach; ?>
        </select>
        <button type="button" onclick="runFullBackup()" id="btnFullBackup"
                style="background:#e0a82e;color:#155059;border:0;border-radius:10px;padding:11px 22px;font-weight:700;cursor:pointer;font-size:.9rem;">
            📦 Lancer le backup complet
        </button>
        <div style="font-size:.78rem;color:rgba(255,255,255,.7);">
            Durée : 1-15 min selon volume
        </div>
    </div>
    <div id="fullBackupResult" style="margin-top:14px;"></div>
</div>

<?php if (!empty($full_backups)): ?>
<h3 style="margin:24px 0 10px 0;font-size:1rem;color:var(--navy);">📦 Backups complets disponibles</h3>
<div style="overflow-x:auto;">
<table style="width:100%;border-collapse:collapse;font-size:.85rem;">
    <thead>
        <tr style="background:#eaf0f0;">
            <th style="padding:10px;text-align:left;">Fichier</th>
            <th style="padding:10px;text-align:left;">Périmètre</th>
            <th style="padding:10px;text-align:right;">Taille</th>
            <th style="padding:10px;text-align:left;">Date</th>
            <th style="padding:10px;text-align:center;width:130px;">Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($full_backups as $fb):
            $sz = (int)($fb['file_size'] ?? $fb['size'] ?? 0);
            $isGlobalFb = empty($fb['cabinet_id']);
        ?>
        <tr style="border-bottom:1px solid #eee;">
            <td style="padding:10px;font-family:monospace;font-size:.78rem;word-break:break-all;">
                <span style="color:#155059;">📦</span> <?= e($fb['filename']) ?>
                <?php if (!empty($fb['notes'])): ?>
                <div style="font-size:.7rem;color:var(--text-light);margin-top:2px;"><?= e($fb['notes']) ?></div>
                <?php endif; ?>
            </td>
            <td style="padding:10px;font-size:.82rem;">
                <?php if ($isGlobalFb): ?>
                <span style="background:#e6f1f9;color:#155059;padding:3px 8px;border-radius:6px;font-weight:600;">🌍 Global</span>
                <?php else: ?>
                <span style="background:#ece1f9;color:#4a3578;padding:3px 8px;border-radius:6px;font-weight:600;">🏢 <?= e($fb['cabinet_name'] ?? 'Cabinet ' . $fb['cabinet_id']) ?></span>
                <?php endif; ?>
            </td>
            <td style="padding:10px;text-align:right;font-family:monospace;font-weight:600;">
                <?php
                if ($sz > 1024*1024*1024) echo number_format($sz/(1024*1024*1024), 2) . ' Go';
                elseif ($sz > 1024*1024) echo number_format($sz/(1024*1024), 1) . ' Mo';
                elseif ($sz > 1024) echo number_format($sz/1024, 1) . ' Ko';
                else echo $sz . ' o';
                ?>
            </td>
            <td style="padding:10px;font-size:.82rem;color:var(--text-light);">
                <?= e(formatDateTime($fb['created_at'])) ?>
                <?php if (!empty($fb['cloud_uploaded_at'])): ?>
                <div style="font-size:.7rem;color:#2d7fb8;margin-top:3px;">☁️ <?= e(date('d/m H:i', strtotime($fb['cloud_uploaded_at']))) ?></div>
                <?php elseif (!empty($fb['cloud_error'])): ?>
                <div style="font-size:.7rem;color:#e0564a;margin-top:3px;" title="<?= e($fb['cloud_error']) ?>">☁️❌ Erreur</div>
                <?php endif; ?>
            </td>
            <td style="padding:10px;text-align:center;white-space:nowrap;">
                <a href="/platform/settings/download-full-backup?id=<?= (int)$fb['id'] ?>"
                   style="background:#1f9d6b;color:#fff;text-decoration:none;padding:6px 10px;border-radius:6px;font-size:.78rem;font-weight:600;display:inline-block;margin-right:3px;"
                   title="Télécharger">⬇️</a>
                <?php if (!empty($cloud_configured)): ?>
                <button type="button" onclick="uploadToCloud(<?= (int)$fb['id'] ?>, '<?= e($fb['filename']) ?>', this)"
                        style="background:<?= !empty($fb['cloud_uploaded_at']) ? '#888' : '#2d7fb8' ?>;color:#fff;border:0;padding:6px 10px;border-radius:6px;cursor:pointer;font-size:.78rem;font-weight:600;margin-right:3px;"
                        title="<?= !empty($fb['cloud_uploaded_at']) ? 'Déjà uploadé — ré-envoyer' : 'Envoyer au cloud' ?>">
                    ☁️
                </button>
                <?php endif; ?>
                <button type="button" onclick="openFullRestoreModal(<?= (int)$fb['id'] ?>, '<?= e($fb['filename']) ?>', <?= $isGlobalFb ? 'true' : 'false' ?>, '<?= e($fb['cabinet_name'] ?? '') ?>')"
                        style="background:#e0564a;color:#fff;border:0;padding:6px 10px;border-radius:6px;cursor:pointer;font-size:.78rem;font-weight:600;"
                        title="Restaurer">🔄</button>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php endif; ?>

<!-- ============================================================ -->
<!-- 🔄 RESTAURATION (zone à risque) -->
<!-- ============================================================ -->
<div style="background:#fce9e7;border:2px solid #e0564a;border-radius:14px;padding:24px 28px;margin-top:30px;">
    <h2 style="color:#e0564a;margin:0 0 8px 0;font-size:1.2rem;">🔄 Restauration de sauvegarde</h2>
    <p style="color:#6b4a2f;font-size:.88rem;margin:0 0 14px 0;line-height:1.55;">
        ⚠️ <strong>ZONE À HAUT RISQUE</strong> — La restauration ÉCRASE les données existantes.
        Un backup de sécurité sera créé automatiquement avant l'opération.
    </p>

    <div style="background:#fff;border-radius:10px;padding:14px 18px;margin-bottom:14px;font-size:.83rem;color:#6b4a2f;">
        <strong>🔐 Protections actives :</strong>
        <ul style="margin:6px 0 0 0;padding-left:20px;">
            <li>✅ Backup automatique créé AVANT la restauration (rollback possible)</li>
            <li>✅ Mode maintenance activé pendant l'opération (utilisateurs déconnectés)</li>
            <li>✅ Mot de passe super-admin requis à chaque restauration</li>
            <li>✅ Mots de passe des utilisateurs préservés (hash bcrypt restauré tel quel)</li>
            <li>✅ Audit log détaillé (qui, quoi, quand)</li>
        </ul>
    </div>

    <!-- 2 modes côte à côte -->
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:14px;margin-top:18px;">

        <!-- Mode Global -->
        <div style="background:#fff;border:1px solid #f0a59d;border-radius:10px;padding:18px;">
            <h3 style="margin:0 0 4px 0;font-size:1rem;color:#e0564a;">🌍 Mode 1 : Restauration GLOBALE</h3>
            <p style="font-size:.78rem;color:#6b4a2f;margin:0 0 12px 0;">Toute la plateforme est restaurée — TOUS les cabinets.</p>

            <label style="font-size:.82rem;font-weight:600;color:#6b4a2f;display:block;margin-bottom:4px;">Backup source :</label>
            <select id="globalRestoreSelect" style="width:100%;padding:8px 10px;border:1px solid #ddd;border-radius:6px;font-size:.85rem;margin-bottom:12px;">
                <option value="">— Sélectionner un backup global —</option>
                <?php foreach (($global_backups ?? []) as $gb): ?>
                <option value="<?= (int)$gb['id'] ?>">
                    <?= e($gb['filename']) ?> · <?= e(formatDateTime($gb['created_at'])) ?>
                </option>
                <?php endforeach; ?>
            </select>

            <button type="button" onclick="openRestoreModal('global')"
                    style="width:100%;background:#e0564a;color:#fff;border:0;border-radius:10px;padding:11px;font-weight:700;cursor:pointer;font-size:.9rem;">
                🚨 Restaurer toute la plateforme
            </button>
        </div>

        <!-- Mode Cabinet -->
        <div style="background:#fff;border:1px solid #f0a59d;border-radius:10px;padding:18px;">
            <h3 style="margin:0 0 4px 0;font-size:1rem;color:#e0564a;">🏢 Mode 2 : Restauration d'un cabinet</h3>
            <p style="font-size:.78rem;color:#6b4a2f;margin:0 0 12px 0;">Seul ce cabinet est restauré. Les autres restent intacts.</p>

            <label style="font-size:.82rem;font-weight:600;color:#6b4a2f;display:block;margin-bottom:4px;">Cabinet :</label>
            <select id="cabinetSelect" onchange="loadCabinetBackups()" style="width:100%;padding:8px 10px;border:1px solid #ddd;border-radius:6px;font-size:.85rem;margin-bottom:10px;">
                <option value="">— Sélectionner un cabinet —</option>
                <?php foreach (($cabinets_list ?? []) as $c): ?>
                <option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option>
                <?php endforeach; ?>
            </select>

            <label style="font-size:.82rem;font-weight:600;color:#6b4a2f;display:block;margin-bottom:4px;">Backup source :</label>
            <select id="cabinetRestoreSelect" disabled style="width:100%;padding:8px 10px;border:1px solid #ddd;border-radius:6px;font-size:.85rem;margin-bottom:12px;background:#eaf0f0;">
                <option value="">— Choisissez un cabinet d'abord —</option>
            </select>

            <button type="button" onclick="openRestoreModal('cabinet')"
                    style="width:100%;background:#e0564a;color:#fff;border:0;border-radius:10px;padding:11px;font-weight:700;cursor:pointer;font-size:.9rem;">
                ♻️ Restaurer ce cabinet
            </button>
        </div>

    </div>
</div>

<!-- Configuration cron -->
<div style="background:#fdf3dd;border:1px solid #f2c14e;border-radius:10px;padding:18px 20px;margin-top:24px;">
    <h3 style="margin:0 0 6px 0;font-size:1rem;color:#6b4a2f;">⏰ Configuration des tâches automatiques (cron)</h3>
    <p style="font-size:.85rem;color:#6b4a2f;margin:0 0 14px 0;">
        Pour que les sauvegardes s'exécutent automatiquement, configurez ces tâches dans
        <strong>Infomaniak Manager</strong> → <strong>Hébergement</strong> → <strong>Tâches programmées</strong>.
    </p>

    <?php
    $cronKey = $cron_key ?? '';
    $cronBase = $cron_base_url ?? 'https://app.wibida.com';
    if (empty($cronKey)):
    ?>
    <div style="background:#fce9e7;color:#e0564a;padding:10px 14px;border-radius:6px;font-size:.85rem;">
        ⚠️ <strong>Clé cron manquante</strong> dans <code>config/app.php</code>. Ajoutez :<br>
        <code style="background:#fff;padding:2px 6px;border-radius:6px;display:inline-block;margin-top:4px;">'cron_key' =&gt; 'votre-clé-secrète-aléatoire',</code>
    </div>
    <?php else: ?>

    <table style="width:100%;border-collapse:collapse;font-size:.82rem;">
        <thead>
            <tr style="background:#fdf3dd;">
                <th style="padding:8px;text-align:left;">Fréquence</th>
                <th style="padding:8px;text-align:left;">Horaire conseillé</th>
                <th style="padding:8px;text-align:left;">Commande à coller dans Infomaniak</th>
                <th style="padding:8px;width:60px;"></th>
            </tr>
        </thead>
        <tbody>
            <?php
            $crons = [
                ['daily',   'Quotidien à 03:00', 'daily'],
                ['weekly',  'Dimanche à 04:00',  'weekly'],
                ['monthly', '1er du mois à 05:00', 'monthly'],
            ];
            foreach ($crons as $i => $c):
                $cmd = "curl -s \"{$cronBase}/cron/sauvegardes?key={$cronKey}&frequency={$c[2]}\"";
            ?>
            <tr style="border-bottom:1px solid #f2c14e;">
                <td style="padding:10px 8px;font-weight:600;color:#6b4a2f;"><?= e($c[0]) ?></td>
                <td style="padding:10px 8px;color:#6b4a2f;"><?= e($c[1]) ?></td>
                <td style="padding:10px 8px;">
                    <code id="cron_cmd_<?= $i ?>" style="background:#fff;padding:6px 10px;border-radius:6px;display:block;font-size:.75rem;word-break:break-all;border:1px solid #ddd;">
                        <?= e($cmd) ?>
                    </code>
                </td>
                <td style="padding:10px 8px;text-align:center;">
                    <button type="button" onclick="copyCron(<?= $i ?>, this)"
                            style="background:#155059;color:#fff;border:0;border-radius:6px;padding:6px 10px;cursor:pointer;font-size:.78rem;"
                            title="Copier la commande">
                        📋
                    </button>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div style="margin-top:14px;padding:10px 14px;background:#fff;border-radius:6px;font-size:.8rem;color:#6b4a2f;">
        <strong>💡 Astuce :</strong> Une seule tâche cron <strong>quotidienne</strong> suffit dans la plupart des cas.
        Le système gère lui-même la rotation et la rétention selon vos paramètres ci-dessus.
    </div>

    <details style="margin-top:14px;">
        <summary style="cursor:pointer;font-size:.85rem;font-weight:600;color:#6b4a2f;">📖 Pas-à-pas Infomaniak Manager</summary>
        <ol style="font-size:.82rem;color:#6b4a2f;line-height:1.8;margin:10px 0 0 0;padding-left:24px;">
            <li>Connectez-vous à <a href="https://manager.infomaniak.com" target="_blank" style="color:#155059;font-weight:600;">manager.infomaniak.com</a></li>
            <li>Sélectionnez votre hébergement <strong>app.wibida.com</strong></li>
            <li>Menu de gauche → <strong>Tâches programmées</strong> (ou "Crons")</li>
            <li>Cliquez sur <strong>+ Ajouter une tâche</strong></li>
            <li>Type : <strong>URL HTTP</strong> (ou "URL à appeler")</li>
            <li>URL : collez la commande copiée (sans <code>curl -s "</code> ni le <code>"</code> final)</li>
            <li>Périodicité : sélectionnez <strong>Quotidien à 03:00</strong> (ou heure de faible trafic)</li>
            <li>Validez. Premier backup automatique : la nuit suivante.</li>
        </ol>
    </details>

    <?php endif; ?>
</div>

<script>
function copyCron(idx, btn) {
    const code = document.getElementById('cron_cmd_' + idx);
    const text = code.textContent.trim();
    navigator.clipboard.writeText(text).then(() => {
        const orig = btn.textContent;
        btn.textContent = '✅';
        btn.style.background = '#1f9d6b';
        setTimeout(() => {
            btn.textContent = orig;
            btn.style.background = '#155059';
        }, 1200);
    }).catch(() => {
        // Fallback ancien navigateur
        const range = document.createRange();
        range.selectNode(code);
        window.getSelection().removeAllRanges();
        window.getSelection().addRange(range);
        document.execCommand('copy');
        window.getSelection().removeAllRanges();
        btn.textContent = '✅';
    });
}
</script>

<script>
function runBackup() {
    if (!confirm('🚀 Lancer un backup pour TOUS les cabinets ?\n\nCeci peut prendre plusieurs minutes selon le nombre de cabinets.')) return;
    const btn = document.getElementById('btnBackup');
    const res = document.getElementById('backupResult');
    btn.disabled = true;
    btn.textContent = '⏳ Backup global en cours...';
    res.innerHTML = '';

    const body = new URLSearchParams();
    body.append('_token', <?= json_encode(Csrf::token()) ?>);

    fetch('/platform/settings/run-backup', {
        method: 'POST', credentials: 'same-origin',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: body.toString(),
    }).then(r => r.json()).then(d => {
        btn.disabled = false;
        btn.textContent = '📦 Démarrer backup tous cabinets';
        if (d.success) {
            const sizeKb = Math.round(d.size / 1024);
            res.innerHTML = '<div style="padding:10px;background:#e6f6ef;color:#15663f;border-radius:6px;border-left:4px solid #1f9d6b;">'
                + '✅ ' + (d.message || 'Backup OK')
                + '<br>📦 Total : ' + sizeKb + ' Ko · ⏱ ' + d.duration + 's'
                + '<br><a href="javascript:location.reload()" style="color:#15663f;font-weight:600;">→ Rafraîchir pour voir l\'historique</a></div>';
        } else {
            const errs = (d.errors || []).join('<br>');
            res.innerHTML = '<div style="padding:10px;background:#fce9e7;color:#e0564a;border-radius:6px;border-left:4px solid #e0564a;">'
                + '❌ ' + (d.error || d.message || 'Erreur')
                + (errs ? '<br><small>' + errs + '</small>' : '')
                + '</div>';
        }
    }).catch(err => {
        btn.disabled = false;
        btn.textContent = '📦 Démarrer backup tous cabinets';
        res.innerHTML = '<div style="padding:10px;background:#fce9e7;color:#e0564a;border-radius:6px;">❌ Erreur réseau : ' + err.message + '</div>';
    });
}

// ============================================================
// BACKUP GLOBAL — Toute l'application en un seul fichier
// ============================================================
function runGlobalBackup() {
    if (!confirm('🌍 Lancer une sauvegarde GLOBALE de toute l\'application ?\n\nTous les cabinets, utilisateurs et tables système seront inclus.\nCela peut prendre 1-5 minutes selon la taille de la base.\n\nNe fermez PAS la page pendant l\'opération.')) return;

    const btn = document.getElementById('btnGlobalBackup');
    const res = document.getElementById('globalBackupResult');
    btn.disabled = true;
    btn.textContent = '⏳ Backup global en cours...';
    btn.style.background = '#888';
    res.innerHTML = '<div style="padding:10px;background:rgba(255,255,255,.15);color:#fff;border-radius:6px;font-size:.85rem;">⏳ Génération en cours, merci de patienter...</div>';

    const body = new URLSearchParams();
    body.append('_token', <?= json_encode(Csrf::token()) ?>);

    fetch('/platform/settings/run-global-backup', {
        method: 'POST', credentials: 'same-origin',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: body.toString(),
    }).then(r => r.json()).then(d => {
        btn.disabled = false;
        btn.textContent = '🌍 Lancer la sauvegarde globale';
        btn.style.background = '#e0a82e';
        if (d.success) {
            res.innerHTML = '<div style="padding:14px 18px;background:#1f9d6b;color:#fff;border-radius:10px;font-size:.9rem;">'
                + '<div style="font-weight:700;font-size:1rem;margin-bottom:6px;">✅ Sauvegarde globale créée !</div>'
                + '📦 <strong>' + d.filename + '</strong><br>'
                + '📊 ' + d.tables_count + ' tables · ' + d.rows_count.toLocaleString('fr-FR') + ' lignes<br>'
                + '💾 Taille : ' + d.size_formatted + ' · ⏱ ' + d.duration + 's<br>'
                + '<a href="javascript:location.reload()" style="color:#fff;font-weight:600;text-decoration:underline;">→ Rafraîchir pour télécharger</a>'
                + '</div>';
        } else {
            res.innerHTML = '<div style="padding:10px;background:#e0564a;color:#fff;border-radius:6px;">❌ ' + (d.error || 'Erreur') + '</div>';
        }
    }).catch(err => {
        btn.disabled = false;
        btn.textContent = '🌍 Lancer la sauvegarde globale';
        btn.style.background = '#e0a82e';
        res.innerHTML = '<div style="padding:10px;background:#e0564a;color:#fff;border-radius:6px;">❌ Erreur réseau ou timeout : ' + err.message + '</div>';
    });
}

function verifyGlobalBackup(id, filename) {
    // Créer/afficher la modale
    let modal = document.getElementById('verifyModal');
    if (!modal) {
        modal = document.createElement('div');
        modal.id = 'verifyModal';
        modal.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,.6);z-index:9999;display:flex;align-items:center;justify-content:center;padding:20px;';
        modal.innerHTML = '<div id="verifyModalInner" style="background:#fff;border-radius:14px;max-width:700px;width:100%;max-height:90vh;overflow-y:auto;padding:24px 28px;box-shadow:0 10px 40px rgba(0,0,0,.3);"></div>';
        document.body.appendChild(modal);
    }
    const inner = document.getElementById('verifyModalInner');
    inner.innerHTML = '<div style="text-align:center;padding:40px 20px;">'
        + '<div style="font-size:2.5rem;margin-bottom:14px;">⏳</div>'
        + '<div style="font-size:1.05rem;font-weight:600;color:#155059;">Vérification en cours...</div>'
        + '<div style="font-size:.85rem;color:#888;margin-top:6px;">Décompression et analyse du fichier</div>'
        + '<div style="font-size:.78rem;color:#888;margin-top:12px;font-family:monospace;">' + filename + '</div>'
        + '</div>';

    const body = new URLSearchParams();
    body.append('_token', <?= json_encode(Csrf::token()) ?>);
    body.append('id', id);

    fetch('/platform/settings/verify-global-backup', {
        method: 'POST', credentials: 'same-origin',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: body.toString(),
    }).then(async r => {
        // Lire en texte d'abord pour gérer les erreurs HTML
        const text = await r.text();
        // Si HTTP non-OK, afficher détail
        if (!r.ok) {
            // Extraire le message clé du HTML d'erreur si possible
            let msg = 'HTTP ' + r.status + ' ' + r.statusText;
            // Chercher Warning/Fatal error PHP
            const phpErr = text.match(/<b>(?:Fatal error|Warning|Parse error|Notice)<\/b>:?\s*([^<]+)/i);
            if (phpErr) msg += ' — ' + phpErr[1].trim();
            else if (text.length < 500) msg += ' — ' + text.replace(/<[^>]+>/g, '').trim();
            else msg += ' (route introuvable ou erreur PHP — voir console réseau du navigateur)';
            throw new Error(msg);
        }
        // Tenter le parsing JSON
        try {
            return JSON.parse(text);
        } catch (e) {
            // Réponse non-JSON, probablement HTML d'erreur
            const phpErr = text.match(/<b>(?:Fatal error|Warning|Parse error|Notice)<\/b>:?\s*([^<]+)/i);
            if (phpErr) {
                throw new Error('Erreur PHP : ' + phpErr[1].trim());
            }
            // Vérifier si c'est une page de login (redirection auth)
            if (text.indexOf('login') !== -1 && text.indexOf('password') !== -1) {
                throw new Error('Session expirée — reconnectez-vous puis réessayez.');
            }
            // Aucun pattern reconnu : afficher les premiers caractères
            throw new Error('Réponse non-JSON inattendue : "' + text.substring(0, 200) + '..."');
        }
    }).then(d => {
        if (!d.success) {
            inner.innerHTML = renderVerifyError(d.error || 'Erreur', filename);
            return;
        }
        inner.innerHTML = renderVerifyResult(d, filename);
    }).catch(err => {
        inner.innerHTML = renderVerifyError(err.message, filename);
    });
}

function closeVerifyModal() {
    const m = document.getElementById('verifyModal');
    if (m) m.remove();
}

function renderVerifyError(msg, filename) {
    return '<div style="text-align:center;padding:30px 20px;">'
        + '<div style="font-size:2.5rem;margin-bottom:10px;">❌</div>'
        + '<h3 style="margin:0 0 10px 0;color:#e0564a;">Vérification échouée</h3>'
        + '<div style="background:#fce9e7;color:#e0564a;padding:12px;border-radius:10px;font-size:.88rem;text-align:left;">' + msg + '</div>'
        + '<div style="font-size:.78rem;color:#888;margin-top:14px;font-family:monospace;">' + filename + '</div>'
        + '<button onclick="closeVerifyModal()" style="margin-top:18px;background:#155059;color:#fff;border:0;padding:9px 22px;border-radius:6px;cursor:pointer;font-weight:600;">Fermer</button>'
        + '</div>';
}

function renderVerifyResult(d, filename) {
    const status = d.global_status;
    const statusBg = status === 'success' ? '#e6f6ef' : (status === 'warning' ? '#fdf3dd' : '#fce9e7');
    const statusColor = status === 'success' ? '#1f9d6b' : (status === 'warning' ? '#c98a1e' : '#e0564a');
    const statusIcon = status === 'success' ? '✅' : (status === 'warning' ? '⚠️' : '❌');

    let html = '';

    // Header avec verdict
    html += '<div style="background:' + statusBg + ';border-radius:10px;padding:18px 22px;margin-bottom:18px;text-align:center;">'
        + '<div style="font-size:2.5rem;margin-bottom:6px;">' + statusIcon + '</div>'
        + '<h2 style="margin:0 0 4px 0;color:' + statusColor + ';font-size:1.2rem;">' + d.message + '</h2>'
        + '<div style="font-size:.82rem;color:#555;margin-top:6px;font-family:monospace;">' + filename + '</div>'
        + '<div style="margin-top:10px;font-size:.85rem;color:' + statusColor + ';font-weight:600;">Score : ' + d.score + ' / 100</div>'
        + '</div>';

    // Stats principales
    html += '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:8px;margin-bottom:16px;">';
    html += '<div style="background:#eaf0f0;padding:10px 12px;border-radius:10px;">'
        + '<div style="font-size:.72rem;color:#666;font-weight:600;">📦 Compressé</div>'
        + '<div style="font-size:1rem;font-weight:700;color:#155059;">' + d.stats.compressed_size_formatted + '</div>'
        + '</div>';
    html += '<div style="background:#eaf0f0;padding:10px 12px;border-radius:10px;">'
        + '<div style="font-size:.72rem;color:#666;font-weight:600;">📂 Décompressé</div>'
        + '<div style="font-size:1rem;font-weight:700;color:#155059;">' + d.stats.uncompressed_size_formatted + '</div>'
        + '<div style="font-size:.7rem;color:#888;">Ratio : x' + d.stats.compression_ratio + '</div>'
        + '</div>';
    html += '<div style="background:#e6f1f9;padding:10px 12px;border-radius:10px;">'
        + '<div style="font-size:.72rem;color:#2d7fb8;font-weight:600;">📋 Tables</div>'
        + '<div style="font-size:1.1rem;font-weight:700;color:#155059;">' + d.stats.tables_count + '</div>'
        + '</div>';
    html += '<div style="background:#e6f6ef;padding:10px 12px;border-radius:10px;">'
        + '<div style="font-size:.72rem;color:#1f9d6b;font-weight:600;">📝 Lignes</div>'
        + '<div style="font-size:1.1rem;font-weight:700;color:#15663f;">' + d.stats.inserts_count.toLocaleString('fr-FR') + '</div>'
        + '</div>';
    html += '</div>';

    // Checklist
    html += '<h3 style="margin:18px 0 8px 0;font-size:.95rem;color:#155059;">🔍 Vérifications</h3>';
    html += '<div style="background:#f4f7f7;border-radius:10px;padding:12px;">';
    Object.entries(d.checks).forEach(([key, check]) => {
        const icon = check.ok ? '✅' : '❌';
        const color = check.ok ? '#1f9d6b' : '#e0564a';
        html += '<div style="display:flex;justify-content:space-between;align-items:center;padding:6px 0;border-bottom:1px solid #eee;font-size:.85rem;">'
            + '<span style="color:#444;">' + check.label + '</span>'
            + '<span style="color:' + color + ';font-weight:600;">' + icon + '</span>'
            + '</div>';
    });
    html += '</div>';

    // Détail tables critiques (si certaines manquent)
    if (d.checks.critical_tables && d.checks.critical_tables.missing && d.checks.critical_tables.missing.length > 0) {
        html += '<div style="margin-top:14px;background:#fce9e7;border-left:4px solid #e0564a;padding:10px 14px;border-radius:6px;font-size:.85rem;">'
            + '<strong>❌ Tables critiques manquantes :</strong> ' + d.checks.critical_tables.missing.join(', ')
            + '</div>';
    }

    // Stats par table critique
    if (d.table_stats && Object.keys(d.table_stats).length > 0) {
        html += '<h3 style="margin:18px 0 8px 0;font-size:.95rem;color:#155059;">📊 Échantillon (lignes par table critique)</h3>';
        html += '<div style="background:#f4f7f7;border-radius:10px;padding:12px;font-size:.85rem;">';
        Object.entries(d.table_stats).forEach(([tbl, count]) => {
            html += '<div style="display:flex;justify-content:space-between;padding:4px 0;">'
                + '<span style="font-family:monospace;color:#555;">' + tbl + '</span>'
                + '<span style="font-weight:600;color:' + (count > 0 ? '#1f9d6b' : '#888') + ';">' + count.toLocaleString('fr-FR') + ' lignes</span>'
                + '</div>';
        });
        html += '</div>';
    }

    // Erreurs
    if (d.errors && d.errors.length > 0) {
        html += '<div style="margin-top:14px;background:#fce9e7;border-left:4px solid #e0564a;padding:12px 14px;border-radius:6px;font-size:.85rem;">'
            + '<strong style="color:#e0564a;">❌ Erreurs :</strong>'
            + '<ul style="margin:6px 0 0 0;padding-left:20px;">';
        d.errors.forEach(e => html += '<li style="color:#e0564a;">' + e + '</li>');
        html += '</ul></div>';
    }

    // Avertissements
    if (d.warnings && d.warnings.length > 0) {
        html += '<div style="margin-top:14px;background:#fdf3dd;border-left:4px solid #c98a1e;padding:12px 14px;border-radius:6px;font-size:.85rem;">'
            + '<strong style="color:#c98a1e;">⚠️ Avertissements :</strong>'
            + '<ul style="margin:6px 0 0 0;padding-left:20px;">';
        d.warnings.forEach(w => html += '<li style="color:#c98a1e;">' + w + '</li>');
        html += '</ul></div>';
    }

    // Conseil
    if (status === 'success') {
        html += '<div style="margin-top:14px;background:#e6f6ef;padding:12px 14px;border-radius:6px;font-size:.85rem;color:#15663f;">'
            + '💡 <strong>Le backup peut être restauré en toute confiance.</strong> '
            + 'Pour 100% de garantie, faites un test de restauration dans une base de test (Manager Infomaniak → phpMyAdmin).'
            + '</div>';
    } else if (status === 'error') {
        html += '<div style="margin-top:14px;background:#fce9e7;padding:12px 14px;border-radius:6px;font-size:.85rem;color:#e0564a;">'
            + '🚨 <strong>Ne PAS utiliser ce backup pour une restauration en production.</strong> '
            + 'Recréez un nouveau backup global et vérifiez à nouveau.'
            + '</div>';
    }

    // Durée
    html += '<div style="text-align:center;font-size:.78rem;color:#888;margin-top:14px;">⏱ Vérification effectuée en ' + d.stats.duration + 's</div>';

    // Bouton fermer
    html += '<div style="text-align:center;margin-top:18px;">'
        + '<button onclick="closeVerifyModal()" style="background:#155059;color:#fff;border:0;padding:10px 28px;border-radius:6px;cursor:pointer;font-weight:600;font-size:.9rem;">Fermer</button>'
        + '</div>';

    return html;
}

// ============================================================
// 🔄 RESTAURATION — Modes global et cabinet
// ============================================================

// Charger backups d'un cabinet quand on en sélectionne un
function loadCabinetBackups() {
    const cabinetId = document.getElementById('cabinetSelect').value;
    const select = document.getElementById('cabinetRestoreSelect');

    if (!cabinetId) {
        select.disabled = true;
        select.style.background = '#eaf0f0';
        select.innerHTML = '<option value="">— Choisissez un cabinet d\'abord —</option>';
        return;
    }

    select.disabled = true;
    select.style.background = '#eaf0f0';
    select.innerHTML = '<option value="">⏳ Chargement...</option>';

    fetch('/platform/settings/list-backups?cabinet_id=' + cabinetId, {
        credentials: 'same-origin',
    }).then(r => r.json()).then(d => {
        if (!d.success || !d.backups || d.backups.length === 0) {
            select.innerHTML = '<option value="">— Aucun backup pour ce cabinet —</option>';
            return;
        }
        let html = '<option value="">— Sélectionner un backup —</option>';
        d.backups.forEach(b => {
            const date = new Date(b.created_at).toLocaleString('fr-FR');
            html += `<option value="${b.id}">${b.filename} · ${date} · ${b.size_formatted}</option>`;
        });
        select.innerHTML = html;
        select.disabled = false;
        select.style.background = '#fff';
    }).catch(err => {
        select.innerHTML = '<option value="">❌ Erreur de chargement</option>';
    });
}

// Ouvrir la modale de confirmation (avec mot de passe)
function openRestoreModal(mode) {
    let backupId, label, source, scope, warningRows;

    if (mode === 'global') {
        backupId = document.getElementById('globalRestoreSelect').value;
        if (!backupId) {
            alert('Sélectionnez un backup global d\'abord.');
            return;
        }
        const sel = document.getElementById('globalRestoreSelect');
        source = sel.options[sel.selectedIndex].text;
        scope = '🌍 GLOBALE — toute la plateforme';
        warningRows = 'TOUS les cabinets, TOUS les utilisateurs, TOUTES les données seront remplacés.';
    } else {
        backupId = document.getElementById('cabinetRestoreSelect').value;
        if (!backupId) {
            alert('Sélectionnez un cabinet et son backup d\'abord.');
            return;
        }
        const cabSel = document.getElementById('cabinetSelect');
        const backSel = document.getElementById('cabinetRestoreSelect');
        const cabinetName = cabSel.options[cabSel.selectedIndex].text;
        source = backSel.options[backSel.selectedIndex].text;
        scope = '🏢 CABINET : ' + cabinetName;
        warningRows = `Toutes les données du cabinet "${cabinetName}" seront remplacées. Les autres cabinets restent intacts.`;
    }

    // Créer la modale
    let modal = document.getElementById('restoreModal');
    if (modal) modal.remove();
    modal = document.createElement('div');
    modal.id = 'restoreModal';
    modal.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,.7);z-index:9999;display:flex;align-items:center;justify-content:center;padding:20px;';
    modal.innerHTML = `
    <div style="background:#fff;border-radius:14px;max-width:600px;width:100%;max-height:90vh;overflow-y:auto;padding:28px 32px;box-shadow:0 20px 60px rgba(0,0,0,.4);">
        <div style="text-align:center;margin-bottom:20px;">
            <div style="font-size:3rem;margin-bottom:6px;">🚨</div>
            <h2 style="margin:0;color:#e0564a;font-size:1.3rem;">CONFIRMATION DE RESTAURATION</h2>
        </div>

        <div style="background:#fdf3dd;border-left:4px solid #c98a1e;padding:14px 18px;border-radius:6px;margin-bottom:18px;">
            <div style="font-weight:600;color:#c98a1e;margin-bottom:4px;">⚠️ Vous allez restaurer :</div>
            <div style="font-size:.88rem;color:#6b4a2f;line-height:1.7;">
                <strong>Périmètre :</strong> ${scope}<br>
                <strong>Source :</strong> <code style="background:#fff;padding:2px 6px;border-radius:6px;font-size:.78rem;">${source}</code>
            </div>
        </div>

        <div style="background:#fce9e7;border-left:4px solid #e0564a;padding:14px 18px;border-radius:6px;margin-bottom:18px;">
            <div style="font-weight:600;color:#e0564a;margin-bottom:4px;">🚨 Conséquences :</div>
            <div style="font-size:.85rem;color:#6b4a2f;line-height:1.6;">
                ${warningRows}<br>
                <strong>Action IRRÉVERSIBLE</strong> sans le backup de sécurité.
            </div>
        </div>

        <div style="background:#e6f6ef;border-left:4px solid #1f9d6b;padding:14px 18px;border-radius:6px;margin-bottom:20px;">
            <div style="font-weight:600;color:#15663f;margin-bottom:4px;">✅ Protections automatiques :</div>
            <div style="font-size:.82rem;color:#1f9d6b;line-height:1.55;">
                Backup de sécurité avant · Mode maintenance pendant · Mots de passe préservés · Audit log
            </div>
        </div>

        <div style="margin-bottom:20px;">
            <label style="font-size:.88rem;font-weight:600;color:#155059;display:block;margin-bottom:6px;">
                🔐 Votre mot de passe super-admin (pour confirmer) :
            </label>
            <input type="password" id="restorePasswordInput" placeholder="Mot de passe super-admin" autofocus
                   style="width:100%;padding:11px 14px;border:2px solid #e0564a;border-radius:10px;font-size:.95rem;font-family:monospace;box-sizing:border-box;">
        </div>

        <div id="restoreModalResult"></div>

        <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:20px;border-top:1px solid #eee;padding-top:18px;">
            <button onclick="closeRestoreModal()"
                    style="background:#fff;color:#155059;border:1px solid #ddd;padding:11px 22px;border-radius:10px;cursor:pointer;font-size:.9rem;font-weight:600;">
                Annuler
            </button>
            <button onclick="executeRestore('${mode}', ${backupId})" id="btnExecuteRestore"
                    style="background:#e0564a;color:#fff;border:0;padding:11px 22px;border-radius:10px;cursor:pointer;font-size:.9rem;font-weight:700;">
                🚨 RESTAURER (irréversible)
            </button>
        </div>
    </div>
    `;
    document.body.appendChild(modal);

    // Focus sur le password
    setTimeout(() => document.getElementById('restorePasswordInput').focus(), 100);

    // Enter pour valider
    document.getElementById('restorePasswordInput').addEventListener('keypress', function(e) {
        if (e.key === 'Enter') executeRestore(mode, backupId);
    });
}

function closeRestoreModal() {
    const m = document.getElementById('restoreModal');
    if (m) m.remove();
}

function executeRestore(mode, backupId) {
    const password = document.getElementById('restorePasswordInput').value;
    if (!password) {
        document.getElementById('restoreModalResult').innerHTML =
            '<div style="background:#fce9e7;color:#e0564a;padding:10px;border-radius:6px;margin:10px 0;font-size:.85rem;">❌ Mot de passe requis</div>';
        return;
    }

    const btn = document.getElementById('btnExecuteRestore');
    const res = document.getElementById('restoreModalResult');
    btn.disabled = true;
    btn.textContent = '⏳ Restauration en cours...';
    btn.style.background = '#888';
    res.innerHTML = '<div style="background:#fdf3dd;color:#c98a1e;padding:14px;border-radius:6px;margin:10px 0;font-size:.85rem;">'
        + '⏳ <strong>Opération en cours</strong>, ne fermez PAS la page...<br>'
        + '<span style="font-size:.78rem;">1. Backup de sécurité · 2. Mode maintenance · 3. Restauration · 4. Vérifications</span>'
        + '</div>';

    const url = mode === 'global' ? '/platform/settings/restore-global' : '/platform/settings/restore-cabinet';
    const body = new URLSearchParams();
    body.append('_token', <?= json_encode(Csrf::token()) ?>);
    body.append('backup_id', backupId);
    body.append('password', password);

    fetch(url, {
        method: 'POST', credentials: 'same-origin',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: body.toString(),
    }).then(async r => {
        const text = await r.text();
        try { return { status: r.status, data: JSON.parse(text) }; }
        catch { return { status: r.status, data: { success: false, error: 'Réponse non-JSON : ' + text.substring(0, 300) } }; }
    }).then(({status, data}) => {
        btn.disabled = false;
        btn.textContent = '🚨 RESTAURER (irréversible)';
        btn.style.background = '#e0564a';

        if (data.success) {
            // Afficher rapport de succès
            let html = '<div style="background:#e6f6ef;border-left:4px solid #1f9d6b;padding:16px;border-radius:6px;margin:14px 0;">';
            html += '<div style="font-size:1.05rem;font-weight:700;color:#15663f;margin-bottom:8px;">✅ ' + (data.message || 'Restauration réussie') + '</div>';

            if (data.cabinet_name) {
                html += '<div style="font-size:.85rem;color:#1f9d6b;">Cabinet : <strong>' + data.cabinet_name + '</strong></div>';
            }
            html += '<div style="font-size:.85rem;color:#1f9d6b;margin-top:6px;">';
            html += '📊 <strong>' + data.statements + '</strong> requêtes · ⏱ ' + data.duration + 's';
            if (data.errors_count > 0) html += ' · ⚠️ ' + data.errors_count + ' erreurs (logs serveur)';
            html += '</div>';

            if (data.verify) {
                html += '<div style="font-size:.82rem;color:#1f9d6b;margin-top:6px;">Après restauration : ';
                html += Object.entries(data.verify).map(([k, v]) => v + ' ' + k).join(' · ');
                html += '</div>';
            }
            if (data.pre_backup_filename) {
                html += '<div style="font-size:.78rem;color:#666;margin-top:8px;font-family:monospace;">🔐 Rollback possible via : ' + data.pre_backup_filename + '</div>';
            }
            html += '</div>';

            html += '<div style="text-align:center;margin-top:14px;">';
            html += '<button onclick="location.reload()" style="background:#1f9d6b;color:#fff;border:0;padding:10px 24px;border-radius:6px;font-weight:600;cursor:pointer;">→ Rafraîchir la page</button>';
            html += '</div>';

            res.innerHTML = html;
            // Désactiver le bouton restaurer (déjà fait)
            btn.style.display = 'none';
        } else {
            // Erreur — afficher message + log si dispo
            let html = '<div style="background:#fce9e7;border-left:4px solid #e0564a;padding:14px;border-radius:6px;margin:10px 0;">';
            html += '<div style="font-weight:700;color:#e0564a;margin-bottom:6px;">❌ ' + (data.error || 'Erreur') + '</div>';
            if (data.log && data.log.length) {
                html += '<details style="margin-top:8px;"><summary style="cursor:pointer;font-size:.82rem;color:#6b4a2f;">📋 Logs (cliquer)</summary>';
                html += '<pre style="font-size:.7rem;background:#fff;padding:10px;border-radius:6px;margin-top:6px;max-height:200px;overflow:auto;">' + data.log.join('\n') + '</pre>';
                html += '</details>';
            }
            if (data.pre_backup_id) {
                html += '<div style="font-size:.8rem;color:#6b4a2f;margin-top:8px;">💾 Un backup de sécurité a été créé (ID ' + data.pre_backup_id + ') avant l\'erreur.</div>';
            }
            html += '</div>';
            res.innerHTML = html;
        }
    }).catch(err => {
        btn.disabled = false;
        btn.textContent = '🚨 RESTAURER (irréversible)';
        btn.style.background = '#e0564a';
        res.innerHTML = '<div style="background:#fce9e7;color:#e0564a;padding:10px;border-radius:6px;margin:10px 0;font-size:.85rem;">❌ Erreur réseau : ' + err.message + '</div>';
    });
}

// ============================================================
// 📦 BACKUP COMPLET (BDD + Fichiers)
// ============================================================
function runFullBackup() {
    const cabinetId = document.getElementById('fullBackupCabinet').value;
    const cabinetSel = document.getElementById('fullBackupCabinet');
    const scope = cabinetId === '0' ? 'TOUTE la plateforme (tous cabinets)' : cabinetSel.options[cabinetSel.selectedIndex].text;

    if (!confirm('📦 Lancer un backup COMPLET ?\n\n' + scope + '\n\nInclut BDD + tous les fichiers physiques (PDF, scans, etc.).\nDurée : 1-15 minutes selon volume.\n\nNe fermez PAS la page.')) return;

    const btn = document.getElementById('btnFullBackup');
    const res = document.getElementById('fullBackupResult');
    btn.disabled = true;
    btn.textContent = '⏳ Backup en cours...';
    btn.style.background = '#888';
    res.innerHTML = '<div style="background:rgba(255,255,255,.15);color:#fff;padding:12px;border-radius:6px;font-size:.85rem;">'
        + '⏳ <strong>Backup complet en cours</strong>...<br>'
        + '<span style="font-size:.78rem;">1. Dump BDD · 2. Compression fichiers · 3. Création archive .tar.gz</span>'
        + '</div>';

    const body = new URLSearchParams();
    body.append('_token', <?= json_encode(Csrf::token()) ?>);
    body.append('cabinet_id', cabinetId);

    fetch('/platform/settings/run-full-backup', {
        method: 'POST', credentials: 'same-origin',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: body.toString(),
    }).then(async r => {
        const text = await r.text();
        try { return JSON.parse(text); }
        catch { throw new Error('Réponse non-JSON : ' + text.substring(0, 200)); }
    }).then(d => {
        btn.disabled = false;
        btn.textContent = '📦 Lancer le backup complet';
        btn.style.background = '#e0a82e';
        if (d.success) {
            res.innerHTML = '<div style="background:#1f9d6b;color:#fff;padding:14px 18px;border-radius:10px;">'
                + '<div style="font-weight:700;font-size:1rem;margin-bottom:6px;">✅ Backup complet créé !</div>'
                + '📦 <strong>' + d.filename + '</strong><br>'
                + '📂 ' + d.files_count + ' fichier(s) · 💾 ' + d.size_formatted + ' total<br>'
                + '⏱ ' + d.duration + 's'
                + (d.cabinet_name ? '<br>🏢 Cabinet : ' + d.cabinet_name : '')
                + '<br><a href="javascript:location.reload()" style="color:#fff;font-weight:600;text-decoration:underline;margin-top:6px;display:inline-block;">→ Rafraîchir</a>'
                + '</div>';
        } else {
            res.innerHTML = '<div style="background:#e0564a;color:#fff;padding:12px;border-radius:6px;">❌ ' + (d.error || 'Erreur') + '</div>';
        }
    }).catch(err => {
        btn.disabled = false;
        btn.textContent = '📦 Lancer le backup complet';
        btn.style.background = '#e0a82e';
        res.innerHTML = '<div style="background:#e0564a;color:#fff;padding:12px;border-radius:6px;">❌ ' + err.message + '</div>';
    });
}

// Modale de restauration COMPLETE (BDD + fichiers)
function openFullRestoreModal(backupId, filename, isGlobal, cabinetName) {
    let modal = document.getElementById('restoreModal');
    if (modal) modal.remove();
    modal = document.createElement('div');
    modal.id = 'restoreModal';
    modal.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,.7);z-index:9999;display:flex;align-items:center;justify-content:center;padding:20px;';

    const scope = isGlobal ? '🌍 PLATEFORME ENTIÈRE' : '🏢 Cabinet : ' + (cabinetName || 'inconnu');
    const warning = isGlobal
        ? 'TOUS les cabinets, TOUS les utilisateurs, TOUTES les données BDD ET TOUS les fichiers physiques seront remplacés.'
        : `Toutes les données du cabinet "${cabinetName}" (BDD + fichiers physiques) seront remplacées. Les autres cabinets restent intacts.`;

    modal.innerHTML = `
    <div style="background:#fff;border-radius:14px;max-width:620px;width:100%;max-height:90vh;overflow-y:auto;padding:28px 32px;box-shadow:0 20px 60px rgba(0,0,0,.4);">
        <div style="text-align:center;margin-bottom:20px;">
            <div style="font-size:3rem;margin-bottom:6px;">🚨</div>
            <h2 style="margin:0;color:#e0564a;font-size:1.3rem;">RESTAURATION COMPLÈTE</h2>
            <p style="font-size:.85rem;color:#6b4a2f;margin:4px 0 0 0;">BDD + Fichiers physiques</p>
        </div>

        <div style="background:#fdf3dd;border-left:4px solid #c98a1e;padding:14px 18px;border-radius:6px;margin-bottom:18px;">
            <div style="font-weight:600;color:#c98a1e;margin-bottom:4px;">⚠️ Vous allez restaurer :</div>
            <div style="font-size:.88rem;color:#6b4a2f;line-height:1.7;">
                <strong>Périmètre :</strong> ${scope}<br>
                <strong>Source :</strong> <code style="background:#fff;padding:2px 6px;border-radius:6px;font-size:.75rem;word-break:break-all;">${filename}</code>
            </div>
        </div>

        <div style="background:#fce9e7;border-left:4px solid #e0564a;padding:14px 18px;border-radius:6px;margin-bottom:18px;">
            <div style="font-weight:600;color:#e0564a;margin-bottom:4px;">🚨 Conséquences :</div>
            <div style="font-size:.85rem;color:#6b4a2f;line-height:1.6;">
                ${warning}<br>
                <strong>Action IRRÉVERSIBLE</strong> sans le backup de sécurité.
            </div>
        </div>

        <div style="background:#e6f6ef;border-left:4px solid #1f9d6b;padding:14px 18px;border-radius:6px;margin-bottom:20px;">
            <div style="font-weight:600;color:#15663f;margin-bottom:4px;">✅ Protections automatiques :</div>
            <div style="font-size:.82rem;color:#1f9d6b;line-height:1.55;">
                Backup complet de sécurité avant · Mode maintenance · Mots de passe préservés · Audit log<br>
                Durée estimée : 2-20 min selon volume des fichiers
            </div>
        </div>

        <div style="margin-bottom:20px;">
            <label style="font-size:.88rem;font-weight:600;color:#155059;display:block;margin-bottom:6px;">
                🔐 Mot de passe super-admin :
            </label>
            <input type="password" id="restorePasswordInput" placeholder="Mot de passe" autofocus
                   style="width:100%;padding:11px 14px;border:2px solid #e0564a;border-radius:10px;font-size:.95rem;font-family:monospace;box-sizing:border-box;">
        </div>

        <div id="restoreModalResult"></div>

        <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:20px;border-top:1px solid #eee;padding-top:18px;">
            <button onclick="closeRestoreModal()"
                    style="background:#fff;color:#155059;border:1px solid #ddd;padding:11px 22px;border-radius:10px;cursor:pointer;font-size:.9rem;font-weight:600;">
                Annuler
            </button>
            <button onclick="executeFullRestore(${backupId})" id="btnExecuteRestore"
                    style="background:#e0564a;color:#fff;border:0;padding:11px 22px;border-radius:10px;cursor:pointer;font-size:.9rem;font-weight:700;">
                🚨 RESTAURER (irréversible)
            </button>
        </div>
    </div>
    `;
    document.body.appendChild(modal);
    setTimeout(() => document.getElementById('restorePasswordInput').focus(), 100);
    document.getElementById('restorePasswordInput').addEventListener('keypress', e => {
        if (e.key === 'Enter') executeFullRestore(backupId);
    });
}

function executeFullRestore(backupId) {
    const password = document.getElementById('restorePasswordInput').value;
    if (!password) {
        document.getElementById('restoreModalResult').innerHTML =
            '<div style="background:#fce9e7;color:#e0564a;padding:10px;border-radius:6px;margin:10px 0;font-size:.85rem;">❌ Mot de passe requis</div>';
        return;
    }

    const btn = document.getElementById('btnExecuteRestore');
    const res = document.getElementById('restoreModalResult');
    btn.disabled = true;
    btn.textContent = '⏳ Restauration complète...';
    btn.style.background = '#888';
    res.innerHTML = '<div style="background:#fdf3dd;color:#c98a1e;padding:14px;border-radius:6px;margin:10px 0;font-size:.85rem;">'
        + '⏳ <strong>Restauration en cours, peut prendre plusieurs minutes...</strong><br>'
        + '<span style="font-size:.78rem;">1. Backup sécurité · 2. Maintenance · 3. Décompression .tar.gz · 4. Restauration BDD · 5. Restauration fichiers · 6. Vérifications</span>'
        + '</div>';

    const body = new URLSearchParams();
    body.append('_token', <?= json_encode(Csrf::token()) ?>);
    body.append('backup_id', backupId);
    body.append('password', password);

    fetch('/platform/settings/restore-full', {
        method: 'POST', credentials: 'same-origin',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: body.toString(),
    }).then(async r => {
        const text = await r.text();
        try { return { status: r.status, data: JSON.parse(text) }; }
        catch { return { status: r.status, data: { success: false, error: 'Réponse non-JSON : ' + text.substring(0, 300) } }; }
    }).then(({status, data}) => {
        btn.disabled = false;
        btn.textContent = '🚨 RESTAURER (irréversible)';
        btn.style.background = '#e0564a';

        if (data.success) {
            let html = '<div style="background:#e6f6ef;border-left:4px solid #1f9d6b;padding:16px;border-radius:6px;margin:14px 0;">';
            html += '<div style="font-size:1.05rem;font-weight:700;color:#15663f;margin-bottom:8px;">✅ ' + (data.message || 'Restauration réussie') + '</div>';
            html += '<div style="font-size:.85rem;color:#1f9d6b;">';
            html += '🗄️ <strong>' + (data.sql_statements || 0) + '</strong> requêtes SQL<br>';
            html += '📂 <strong>' + (data.files_restored || 0) + '</strong> fichiers restaurés<br>';
            html += '⏱ ' + (data.duration || 0) + 's';
            if (data.sql_errors > 0) html += ' · ⚠️ ' + data.sql_errors + ' erreurs SQL (logs serveur)';
            html += '</div>';
            if (data.pre_backup_filename) {
                html += '<div style="font-size:.78rem;color:#666;margin-top:8px;font-family:monospace;">🔐 Rollback possible via : ' + data.pre_backup_filename + '</div>';
            }
            html += '</div>';
            html += '<div style="text-align:center;margin-top:14px;">';
            html += '<button onclick="location.reload()" style="background:#1f9d6b;color:#fff;border:0;padding:10px 24px;border-radius:6px;font-weight:600;cursor:pointer;">→ Rafraîchir</button>';
            html += '</div>';
            res.innerHTML = html;
            btn.style.display = 'none';
        } else {
            let html = '<div style="background:#fce9e7;border-left:4px solid #e0564a;padding:14px;border-radius:6px;margin:10px 0;">';
            html += '<div style="font-weight:700;color:#e0564a;margin-bottom:6px;">❌ ' + (data.error || 'Erreur') + '</div>';
            if (data.log && data.log.length) {
                html += '<details style="margin-top:8px;"><summary style="cursor:pointer;font-size:.82rem;color:#6b4a2f;">📋 Logs détaillés</summary>';
                html += '<pre style="font-size:.7rem;background:#fff;padding:10px;border-radius:6px;margin-top:6px;max-height:200px;overflow:auto;white-space:pre-wrap;">' + data.log.join('\n') + '</pre>';
                html += '</details>';
            }
            if (data.pre_backup_id) {
                html += '<div style="font-size:.8rem;color:#6b4a2f;margin-top:8px;">💾 Backup de sécurité créé (ID ' + data.pre_backup_id + ').</div>';
            }
            html += '</div>';
            res.innerHTML = html;
        }
    }).catch(err => {
        btn.disabled = false;
        btn.textContent = '🚨 RESTAURER (irréversible)';
        btn.style.background = '#e0564a';
        res.innerHTML = '<div style="background:#fce9e7;color:#e0564a;padding:10px;border-radius:6px;margin:10px 0;font-size:.85rem;">❌ ' + err.message + '</div>';
    });
}

// ============================================================
// ☁️ CLOUD STORAGE (kDrive WebDAV)
// ============================================================

function testCloud() {
    const btn = document.getElementById('btnTestCloud');
    const res = document.getElementById('cloudTestResult');
    btn.disabled = true;
    btn.textContent = '⏳ Test...';
    res.innerHTML = '<div style="padding:10px;background:#fff;color:#155059;border-radius:6px;font-size:.85rem;">⏳ Connexion en cours...</div>';

    const body = new URLSearchParams();
    body.append('_token', <?= json_encode(Csrf::token()) ?>);

    fetch('/platform/settings/cloud-test', {
        method: 'POST', credentials: 'same-origin',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: body.toString(),
    }).then(async r => {
        const text = await r.text();
        try { return JSON.parse(text); }
        catch { throw new Error('Réponse invalide : ' + text.substring(0, 200)); }
    }).then(d => {
        btn.disabled = false;
        btn.textContent = '🧪 Tester la connexion';
        if (d.success) {
            res.innerHTML = '<div style="padding:10px;background:#e6f6ef;color:#15663f;border-radius:6px;border-left:3px solid #1f9d6b;font-size:.85rem;">'
                + '✅ <strong>Connexion OK</strong> — ' + (d.message || 'kDrive accessible')
                + (d.http_code ? ' <span style="color:#888;font-size:.78rem;">(HTTP ' + d.http_code + ')</span>' : '')
                + '</div>';
        } else {
            res.innerHTML = '<div style="padding:10px;background:#fce9e7;color:#e0564a;border-radius:6px;border-left:3px solid #e0564a;font-size:.85rem;">'
                + '❌ <strong>Échec :</strong> ' + (d.error || 'Erreur inconnue')
                + (d.http_code ? ' <span style="color:#888;font-size:.78rem;">(HTTP ' + d.http_code + ')</span>' : '')
                + '</div>';
        }
    }).catch(err => {
        btn.disabled = false;
        btn.textContent = '🧪 Tester la connexion';
        res.innerHTML = '<div style="padding:10px;background:#fce9e7;color:#e0564a;border-radius:6px;font-size:.85rem;">❌ ' + err.message + '</div>';
    });
}

function uploadToCloud(backupId, filename, btn) {
    if (!confirm('☁️ Envoyer ce backup vers le cloud ?\n\n' + filename + '\n\nDurée selon taille du fichier.')) return;

    const original = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '⏳';
    btn.style.background = '#888';

    const body = new URLSearchParams();
    body.append('_token', <?= json_encode(Csrf::token()) ?>);
    body.append('id', backupId);

    fetch('/platform/settings/cloud-upload-backup', {
        method: 'POST', credentials: 'same-origin',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: body.toString(),
    }).then(async r => {
        const text = await r.text();
        try { return JSON.parse(text); }
        catch { throw new Error('Réponse invalide : ' + text.substring(0, 200)); }
    }).then(d => {
        btn.disabled = false;
        btn.innerHTML = original;
        if (d.success) {
            btn.style.background = '#1f9d6b';
            btn.title = 'Uploadé : ' + d.remote_path;
            // Toast de succès
            showToast('✅ ' + (d.message || 'Upload réussi'), 'success');
            // Refresh la page après 1.5s pour mettre à jour le badge
            setTimeout(() => location.reload(), 1500);
        } else {
            btn.style.background = '#e0564a';
            showToast('❌ ' + (d.error || 'Échec upload'), 'error');
        }
    }).catch(err => {
        btn.disabled = false;
        btn.innerHTML = original;
        btn.style.background = '#e0564a';
        showToast('❌ Erreur réseau : ' + err.message, 'error');
    });
}

function listCloudFiles() {
    // Créer modale
    let modal = document.getElementById('cloudFilesModal');
    if (modal) modal.remove();
    modal = document.createElement('div');
    modal.id = 'cloudFilesModal';
    modal.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,.6);z-index:9999;display:flex;align-items:center;justify-content:center;padding:20px;';
    modal.innerHTML = '<div style="background:#fff;border-radius:14px;max-width:700px;width:100%;max-height:80vh;overflow-y:auto;padding:24px 28px;">'
        + '<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">'
        + '<h3 style="margin:0;color:#155059;">📂 Fichiers sur le cloud</h3>'
        + '<button onclick="closeCloudFilesModal()" style="background:transparent;border:0;font-size:1.2rem;cursor:pointer;">✕</button>'
        + '</div>'
        + '<div id="cloudFilesContent" style="font-size:.88rem;color:#6b4a2f;">⏳ Chargement...</div>'
        + '</div>';
    document.body.appendChild(modal);

    fetch('/platform/settings/cloud-list', {
        credentials: 'same-origin',
    }).then(async r => {
        const text = await r.text();
        try { return JSON.parse(text); }
        catch { throw new Error('Réponse invalide'); }
    }).then(d => {
        const content = document.getElementById('cloudFilesContent');
        if (!d.success) {
            content.innerHTML = '<div style="padding:14px;background:#fce9e7;color:#e0564a;border-radius:6px;">❌ ' + (d.error || 'Erreur') + '</div>';
            return;
        }
        if (!d.files || d.files.length === 0) {
            content.innerHTML = '<div style="padding:14px;background:#fdf3dd;color:#c98a1e;border-radius:6px;">📂 Dossier vide. Lancez un backup avec auto-upload activé pour le voir apparaître ici.</div>';
            return;
        }
        let html = '<div style="background:#e6f6ef;color:#15663f;padding:8px 12px;border-radius:6px;margin-bottom:10px;font-size:.82rem;">✅ ' + d.files.length + ' fichier(s) trouvé(s) sur le cloud</div>';
        html += '<table style="width:100%;border-collapse:collapse;">';
        html += '<thead><tr style="background:#eaf0f0;"><th style="padding:8px;text-align:left;font-size:.78rem;">Fichier</th><th style="padding:8px;text-align:right;font-size:.78rem;">Taille</th></tr></thead><tbody>';
        d.files.forEach(f => {
            const sz = f.size > 1024*1024 ? (f.size/(1024*1024)).toFixed(1)+' Mo' : (f.size/1024).toFixed(1)+' Ko';
            html += '<tr style="border-bottom:1px solid #eee;"><td style="padding:6px 8px;font-family:monospace;font-size:.78rem;word-break:break-all;">' + f.name + '</td><td style="padding:6px 8px;text-align:right;font-family:monospace;font-size:.78rem;">' + sz + '</td></tr>';
        });
        html += '</tbody></table>';
        content.innerHTML = html;
    }).catch(err => {
        document.getElementById('cloudFilesContent').innerHTML = '<div style="padding:14px;background:#fce9e7;color:#e0564a;border-radius:6px;">❌ ' + err.message + '</div>';
    });
}

function closeCloudFilesModal() {
    const m = document.getElementById('cloudFilesModal');
    if (m) m.remove();
}

function showToast(message, type) {
    const toast = document.createElement('div');
    const bg = type === 'success' ? '#1f9d6b' : (type === 'error' ? '#e0564a' : '#2d7fb8');
    toast.style.cssText = 'position:fixed;top:20px;right:20px;background:' + bg + ';color:#fff;padding:14px 22px;border-radius:10px;font-size:.9rem;font-weight:600;z-index:99999;box-shadow:0 4px 12px rgba(0,0,0,.2);max-width:400px;';
    toast.textContent = message;
    document.body.appendChild(toast);
    setTimeout(() => toast.style.opacity = '0', 4000);
    setTimeout(() => toast.remove(), 4500);
    toast.style.transition = 'opacity .5s';
}

function deleteGlobalBackup(id, filename) {
    if (!confirm('🗑 Supprimer définitivement le backup ?\n\n' + filename + '\n\nCette action est irréversible.')) return;

    const body = new URLSearchParams();
    body.append('_token', <?= json_encode(Csrf::token()) ?>);
    body.append('id', id);

    fetch('/platform/settings/delete-global-backup', {
        method: 'POST', credentials: 'same-origin',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: body.toString(),
    }).then(r => r.json()).then(d => {
        if (d.success) {
            location.reload();
        } else {
            alert('❌ Erreur : ' + (d.error || 'inconnue'));
        }
    }).catch(err => alert('❌ Erreur réseau'));
}
</script>
