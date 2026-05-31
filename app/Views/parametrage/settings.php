<!-- Paramètres du cabinet (V1 Facturation enrichie) -->
<?php $activeTab = input('section', 'general'); ?>

<style>
.settings-tabs { display: flex; gap: 4px; margin-bottom: 18px; border-bottom: 2px solid #eaf0f0; }
.settings-tab { padding: 10px 18px; background: transparent; border: none; cursor: pointer; color: #555; font-weight: 500; border-bottom: 3px solid transparent; margin-bottom: -2px; }
.settings-tab.on { color: var(--navy); border-bottom-color: #e0a82e; font-weight: 700; }
.settings-tab:hover { color: var(--navy); }
.settings-section { display: none; }
.settings-section.on { display: block; }
.help-text { font-size: .8rem; color: #888; margin-top: 3px; font-style: italic; }
.preview-box { background: #f4f7f7; border-left: 3px solid #e0a82e; padding: 8px 12px; margin-top: 5px; font-family: monospace; font-size: .9rem; color: var(--navy); }
</style>

<div class="card">
    <h3>Paramètres du cabinet</h3>

    <!-- Onglets -->
    <div class="settings-tabs">
        <button class="settings-tab <?= $activeTab === 'general' ? 'on' : '' ?>" type="button" onclick="showSection('general')">Général</button>
        <button class="settings-tab <?= $activeTab === 'smtp' ? 'on' : '' ?>" type="button" onclick="showSection('smtp')">Email SMTP</button>
        <button class="settings-tab <?= $activeTab === 'facturation' ? 'on' : '' ?>" type="button" onclick="showSection('facturation')">Facturation 🇲🇦</button>
        <button class="settings-tab <?= $activeTab === 'relances' ? 'on' : '' ?>" type="button" onclick="showSection('relances')">Relances auto 📧</button>
        <button class="settings-tab <?= $activeTab === 'comptabilite' ? 'on' : '' ?>" type="button" onclick="showSection('comptabilite')">Comptabilité 📒</button>
        <button class="settings-tab <?= $activeTab === 'autres' ? 'on' : '' ?>" type="button" onclick="showSection('autres')">Autres</button>
    </div>

    <form method="POST" action="/parametrage/settings/save">
        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">

        <!-- ============================================
             GÉNÉRAL — Infos cabinet
        ============================================ -->
        <div class="settings-section <?= $activeTab === 'general' ? 'on' : '' ?>" id="sec-general">
            <h4 style="margin-top:5px;">Informations du cabinet</h4>
            <div class="form-row">
                <div class="fg"><label>Nom du cabinet *</label><input type="text" name="cabinet_name" value="<?= e($cabinet['name'] ?? '') ?>" required></div>
                <div class="fg"><label>Email</label><input type="email" name="cabinet_email" value="<?= e($cabinet['email'] ?? '') ?>"></div>
            </div>
            <div class="form-row">
                <div class="fg"><label>Téléphone</label><input type="text" name="cabinet_phone" value="<?= e($cabinet['phone'] ?? '') ?>"></div>
                <div class="fg"><label>Adresse</label><input type="text" name="cabinet_address" value="<?= e($cabinet['address'] ?? '') ?>"></div>
            </div>
            <div class="form-row">
                <div class="fg"><label>Ville</label><input type="text" name="cabinet_city" value="<?= e($cabinet['city'] ?? '') ?>"></div>
                <div class="fg"></div>
            </div>

            <h4 style="margin-top:20px;">Mentions légales (Maroc)</h4>
            <div class="form-row">
                <div class="fg"><label>ICE</label><input type="text" name="cabinet_ice" value="<?= e($cabinet['ice'] ?? '') ?>" placeholder="Identifiant Commun Entreprise"></div>
                <div class="fg"><label>RC</label><input type="text" name="cabinet_rc" value="<?= e($cabinet['rc'] ?? '') ?>" placeholder="Registre du Commerce"></div>
            </div>
            <div class="form-row">
                <div class="fg"><label>IF</label><input type="text" name="cabinet_if" value="<?= e($cabinet['if'] ?? '') ?>" placeholder="Identifiant Fiscal"></div>
                <div class="fg"><label>Patente</label><input type="text" name="cabinet_patente" value="<?= e($cabinet['patente'] ?? '') ?>"></div>
            </div>
            <div class="form-row">
                <div class="fg"><label>CNSS</label><input type="text" name="cabinet_cnss" value="<?= e($cabinet['cnss'] ?? '') ?>"></div>
                <div class="fg"></div>
            </div>
        </div>

        <!-- ============================================
             SMTP
        ============================================ -->
        <div class="settings-section <?= $activeTab === 'smtp' ? 'on' : '' ?>" id="sec-smtp">
            <?php
            // Vérifier si SMTP global disponible
            $globalSmtpAvailable = false;
            $globalSmtpInfo = '';
            if (class_exists('PlatformSettings') && PlatformSettings::smtpConfigured()) {
                $globalSmtpAvailable = true;
                $globalHost = PlatformSettings::get('smtp_host');
                $globalFrom = PlatformSettings::get('smtp_from_email', '');
                $globalSmtpInfo = $globalHost . ($globalFrom ? ' (' . $globalFrom . ')' : '');
            }

            // Détermine si le cabinet a son propre SMTP
            $cabinetHasOwnSmtp = !empty($settings['smtp_host']);

            // Calcul quota utilisé aujourd'hui (si SMTP global utilisé)
            $quotaUsed = 0; $quotaLimit = 100;
            if ($globalSmtpAvailable && !$cabinetHasOwnSmtp) {
                try {
                    $cabinetIdNow = function_exists('currentCabinetId') ? currentCabinetId() : 0;
                    $stmtQ = Database::getInstance()->prepare("SELECT COUNT(*) FROM email_logs
                        WHERE cabinet_id = ? AND DATE(created_at) = CURDATE()
                        AND status IN ('sent', 'opened', 'clicked')
                        AND (template_type IS NULL OR template_type != 'test_smtp')");
                    $stmtQ->execute([$cabinetIdNow]);
                    $quotaUsed = (int)$stmtQ->fetchColumn();
                    $quotaLimit = (int)PlatformSettings::getInt('smtp_global_quota_per_day', 100);
                } catch (Throwable $e) {}
            }
            ?>

            <?php if ($globalSmtpAvailable): ?>
            <div style="background:#e6f1f9;border-left:4px solid #2d7fb8;padding:14px 18px;margin-bottom:18px;border-radius:0 6px 6px 0;">
                <strong style="color:#155059;">✉️ SMTP partagé disponible</strong><br>
                <span style="font-size:.88rem;color:#555;">Un serveur SMTP est mis à disposition par CabExpert : <code style="background:#fff;padding:2px 6px;border-radius:6px;"><?= e($globalSmtpInfo) ?></code></span>
                <?php if (!$cabinetHasOwnSmtp): ?>
                <div style="margin-top:8px;font-size:.85rem;color:#15663f;">
                    ✅ <strong>Vous utilisez actuellement le SMTP partagé.</strong> Aucune configuration nécessaire.
                </div>
                <div style="margin-top:6px;font-size:.82rem;color:#666;">
                    📊 Quota du jour : <strong><?= $quotaUsed ?></strong> / <?= $quotaLimit ?> emails envoyés
                    <?php if ($quotaUsed >= $quotaLimit * 0.8): ?>
                    <span style="color:#c98a1e;font-weight:600;">⚠️ Quota presque atteint</span>
                    <?php endif; ?>
                </div>
                <?php else: ?>
                <div style="margin-top:8px;font-size:.85rem;color:#c98a1e;">
                    ⚙️ Vous avez configuré votre propre SMTP ci-dessous, qui sera utilisé en priorité.
                </div>
                <?php endif; ?>
            </div>
            <?php else: ?>
            <div style="background:#fdf3dd;border-left:4px solid #e0a82e;padding:12px 16px;margin-bottom:18px;font-size:.88rem;color:#c98a1e;">
                <strong>⚠️ Aucun SMTP n'est configuré.</strong> Vous devez configurer un serveur SMTP ci-dessous pour pouvoir envoyer des emails.
            </div>
            <?php endif; ?>

            <h4 style="margin-top:5px;">⚙️ Configuration personnalisée (optionnelle)</h4>
            <p style="font-size:.85rem;color:#666;margin-bottom:14px;">
                <?php if ($globalSmtpAvailable): ?>
                Si vous souhaitez utiliser <strong>votre propre serveur SMTP</strong> (par exemple pour un quota illimité ou un meilleur contrôle de votre identité d'envoi), remplissez les champs ci-dessous.
                <?php else: ?>
                Configurez votre serveur SMTP pour activer l'envoi d'emails.
                <?php endif; ?>
                Pour Infomaniak : <code>mail.infomaniak.com</code> port <code>465</code> (SSL).
            </p>

            <div class="form-row">
                <div class="fg"><label>Serveur SMTP</label><input type="text" name="smtp_host" value="<?= e($settings['smtp_host'] ?? '') ?>" placeholder="<?= $globalSmtpAvailable ? 'Laisser vide pour utiliser le SMTP partagé' : 'mail.infomaniak.com' ?>"></div>
                <div class="fg"><label>Port</label><input type="number" name="smtp_port" value="<?= e($settings['smtp_port'] ?? '465') ?>"></div>
            </div>
            <div class="form-row">
                <div class="fg"><label>Utilisateur SMTP</label><input type="text" name="smtp_user" value="<?= e($settings['smtp_user'] ?? '') ?>" placeholder="email@domaine.com"></div>
                <div class="fg"><label>Mot de passe SMTP</label><input type="password" name="smtp_password" value="<?= e($settings['smtp_password'] ?? '') ?>"></div>
            </div>
            <div class="fg">
                <label>Email expéditeur</label>
                <input type="email" name="smtp_from" value="<?= e($settings['smtp_from'] ?? '') ?>" placeholder="no-reply@votre-cabinet.com">
                <div class="help">Doit correspondre à l'utilisateur SMTP (ou un alias autorisé) pour éviter le blocage anti-spoofing.</div>
            </div>

            <?php if ($cabinetHasOwnSmtp && $globalSmtpAvailable): ?>
            <div style="margin-top:14px;padding:10px;background:#f4f7f7;border-radius:6px;font-size:.85rem;color:#555;">
                💡 <strong>Pour revenir au SMTP partagé</strong> : effacez le champ "Serveur SMTP" et sauvegardez.
            </div>
            <?php endif; ?>
        </div>

        <!-- ============================================
             FACTURATION (Vague 1 — Conformité Maroc)
        ============================================ -->
        <div class="settings-section <?= $activeTab === 'facturation' ? 'on' : '' ?>" id="sec-facturation">

            <h4 style="margin-top:5px;">📋 Numérotation</h4>
            <p style="font-size:.85rem;color:#666;margin-bottom:10px;">
                Variables disponibles : <code>{YEAR}</code>, <code>{MONTH}</code>, <code>{NUM:5}</code> (5 chiffres), <code>{CABINET}</code>
            </p>

            <div class="form-row">
                <div class="fg">
                    <label>Format référence facture</label>
                    <input type="text" name="invoice_format" id="invoice_format" value="<?= e($settings['invoice_format'] ?? 'FAC-{YEAR}-{NUM:5}') ?>" placeholder="FAC-{YEAR}-{NUM:5}">
                    <div class="preview-box" id="prev-invoice">FAC-<?= date('Y') ?>-00001</div>
                </div>
                <div class="fg">
                    <label>Format référence devis</label>
                    <input type="text" name="quote_format" id="quote_format" value="<?= e($settings['quote_format'] ?? 'DEV-{YEAR}-{NUM:5}') ?>" placeholder="DEV-{YEAR}-{NUM:5}">
                    <div class="preview-box" id="prev-quote">DEV-<?= date('Y') ?>-00001</div>
                </div>
                <div class="fg">
                    <label>Format référence avoir</label>
                    <input type="text" name="credit_format" id="credit_format" value="<?= e($settings['credit_format'] ?? 'AVO-{YEAR}-{NUM:5}') ?>" placeholder="AVO-{YEAR}-{NUM:5}">
                    <div class="preview-box" id="prev-credit">AVO-<?= date('Y') ?>-00001</div>
                </div>
            </div>

            <h4 style="margin-top:20px;">💼 Règles fiscales (Maroc)</h4>
            <div class="form-row">
                <div class="fg">
                    <label>TVA par défaut (%)</label>
                    <select name="default_tva_rate">
                        <?php $currentTva = $settings['default_tva_rate'] ?? '20'; ?>
                        <option value="0" <?= $currentTva === '0' ? 'selected' : '' ?>>0% (exonéré)</option>
                        <option value="7" <?= $currentTva === '7' ? 'selected' : '' ?>>7%</option>
                        <option value="10" <?= $currentTva === '10' ? 'selected' : '' ?>>10%</option>
                        <option value="14" <?= $currentTva === '14' ? 'selected' : '' ?>>14%</option>
                        <option value="20" <?= $currentTva === '20' ? 'selected' : '' ?>>20% (par défaut)</option>
                    </select>
                </div>
                <div class="fg">
                    <label>Taux RAS par défaut (%)</label>
                    <select name="default_ras_rate">
                        <?php $currentRas = $settings['default_ras_rate'] ?? '10'; ?>
                        <option value="5" <?= $currentRas === '5' ? 'selected' : '' ?>>5%</option>
                        <option value="10" <?= $currentRas === '10' ? 'selected' : '' ?>>10% (par défaut)</option>
                        <option value="20" <?= $currentRas === '20' ? 'selected' : '' ?>>20%</option>
                    </select>
                    <div class="help-text">Pré-rempli quand l'utilisateur active la RAS sur une facture</div>
                </div>
                <div class="fg">
                    <label>Délai de paiement (jours)</label>
                    <input type="number" name="payment_terms_days" value="<?= e($settings['payment_terms_days'] ?? '30') ?>" min="0">
                    <div class="help-text">Calcul automatique de la date d'échéance</div>
                </div>
            </div>

            <h4 style="margin-top:20px;">🪙 Timbre fiscal</h4>
            <div class="form-row">
                <div class="fg">
                    <label>
                        <input type="checkbox" name="stamp_enabled" value="1" <?= ($settings['stamp_enabled'] ?? '1') === '1' ? 'checked' : '' ?>>
                        Activer le timbre fiscal
                    </label>
                    <div class="help-text">Appliqué automatiquement si paiement espèces > seuil</div>
                </div>
                <div class="fg">
                    <label>Seuil cash (MAD)</label>
                    <input type="number" name="stamp_threshold" value="<?= e($settings['stamp_threshold'] ?? '1000') ?>" step="0.01">
                </div>
                <div class="fg">
                    <label>Montant timbre (MAD)</label>
                    <input type="number" name="stamp_amount" value="<?= e($settings['stamp_amount'] ?? '20') ?>" step="0.01">
                </div>
            </div>

            <h4 style="margin-top:20px;">🏦 Coordonnées bancaires</h4>
            <div class="form-row">
                <div class="fg"><label>Nom de la banque</label><input type="text" name="bank_name" value="<?= e($settings['bank_name'] ?? '') ?>" placeholder="Ex: Attijariwafa Bank"></div>
                <div class="fg"><label>RIB</label><input type="text" name="bank_rib" value="<?= e($settings['bank_rib'] ?? '') ?>" placeholder="007 780 0000123456789012 34"></div>
            </div>

            <h4 style="margin-top:20px;">📝 Mentions sur facture</h4>
            <div class="fg">
                <label>
                    <input type="checkbox" name="show_amount_in_letters" value="1" <?= ($settings['show_amount_in_letters'] ?? '1') === '1' ? 'checked' : '' ?>>
                    Afficher le montant en lettres (obligatoire au Maroc)
                </label>
            </div>
            <div class="fg" style="margin-top:10px;">
                <label>Texte de pied de page</label>
                <textarea name="footer_text" rows="2" placeholder="Merci de votre confiance."><?= e($settings['footer_text'] ?? 'Merci de votre confiance.') ?></textarea>
            </div>
            <div class="fg" style="margin-top:10px;">
                <label>Mentions légales (bas de facture)</label>
                <textarea name="legal_mentions" rows="3" placeholder="En cas de retard de paiement..."><?= e($settings['legal_mentions'] ?? 'En cas de retard de paiement, des pénalités seront appliquées conformément à la loi.') ?></textarea>
            </div>

        </div>

        <!-- ============================================
             RELANCES AUTOMATIQUES (Vague 3)
        ============================================ -->
        <div class="settings-section <?= $activeTab === 'relances' ? 'on' : '' ?>" id="sec-relances">

            <div style="background:#fdf3dd;border-left:4px solid #e0a82e;padding:12px 16px;margin-bottom:18px;font-size:.88rem;">
                <strong style="color:var(--navy);">📧 Relances automatiques par email</strong><br>
                <span style="color:#555;">Le système envoie automatiquement des relances par email aux clients dont les factures sont en retard de paiement.</span><br>
                <span style="color:#888;font-size:.8rem;margin-top:4px;display:block;">⚙️ Nécessite un cron actif sur le serveur. Voir README Vague 3.</span>
            </div>

            <h4 style="margin-top:5px;">⚡ Activation</h4>
            <div class="fg" style="margin-bottom:14px;">
                <label>
                    <input type="checkbox" name="relances_auto_enabled" value="1" <?= ($settings['auto_enabled'] ?? '0') === '1' ? 'checked' : '' ?>>
                    <strong>Activer les relances automatiques</strong>
                </label>
                <div class="help-text" style="margin-left:24px;">Une fois activé, le cron quotidien enverra les relances aux échéances configurées.</div>
            </div>

            <h4 style="margin-top:20px;">📅 Délais de relance</h4>
            <div class="form-row">
                <div class="fg">
                    <label>Relance 1 — Rappel courtois</label>
                    <input type="number" name="relances_reminder_1_days" value="<?= e($settings['reminder_1_days'] ?? '5') ?>" min="1" max="365">
                    <div class="help-text">Jours après échéance (défaut : 5)</div>
                </div>
                <div class="fg">
                    <label>Relance 2 — Ferme</label>
                    <input type="number" name="relances_reminder_2_days" value="<?= e($settings['reminder_2_days'] ?? '15') ?>" min="1" max="365">
                    <div class="help-text">Jours après échéance (défaut : 15)</div>
                </div>
                <div class="fg">
                    <label>Relance 3 — Mise en demeure</label>
                    <input type="number" name="relances_reminder_3_days" value="<?= e($settings['reminder_3_days'] ?? '30') ?>" min="1" max="365">
                    <div class="help-text">Jours après échéance (défaut : 30)</div>
                </div>
            </div>

            <h4 style="margin-top:20px;">🔁 Limites</h4>
            <div class="form-row">
                <div class="fg">
                    <label>Nombre maximum de relances</label>
                    <input type="number" name="relances_max_reminders" value="<?= e($settings['max_reminders'] ?? '3') ?>" min="0" max="10">
                    <div class="help-text">0 = illimité, 3 = standard (anti-harcèlement)</div>
                </div>
                <div class="fg">
                    <label>Email à mettre en copie (CC)</label>
                    <input type="email" name="relances_cc_admin" value="<?= e($settings['cc_admin'] ?? '') ?>" placeholder="admin@cabinet.com">
                    <div class="help-text">Copie de toutes les relances envoyées (optionnel)</div>
                </div>
            </div>

            <h4 style="margin-top:20px;">🎯 Personnalisation des modèles</h4>
            <p style="font-size:.88rem;color:#555;">
                Les modèles d'emails (sujet et corps) sont éditables séparément.
                <a href="/parametrage/email-templates" class="btn btn-sm btn-out" style="margin-left:8px;">→ Éditer les modèles email</a>
            </p>

            <h4 style="margin-top:20px;">⚙️ URL du cron</h4>
            <div style="background:#f4f7f7;padding:12px;border-radius:6px;font-family:monospace;font-size:.85rem;color:var(--navy);word-break:break-all;">
                <?php
                $appConfig = require CONFIG_PATH . '/app.php';
                $cronKey = $appConfig['cron_key'] ?? 'CONFIGUREZ_DANS_app.php';
                $appUrl = $appConfig['url'] ?? 'https://app.wibida.com';
                ?>
                <?= e(rtrim($appUrl, '/')) ?>/cron/relances?key=<?= e($cronKey) ?>
            </div>
            <div class="help-text" style="margin-top:6px;">
                À configurer dans le manager Infomaniak en cron quotidien (par exemple à 9h).
            </div>
        </div>

        <!-- ============================================
             COMPTABILITÉ (Vague 4) — Plan comptable Maroc
        ============================================ -->
        <div class="settings-section <?= $activeTab === 'comptabilite' ? 'on' : '' ?>" id="sec-comptabilite">

            <div style="background:#fdf3dd;border-left:4px solid #e0a82e;padding:12px 16px;margin-bottom:18px;font-size:.88rem;">
                <strong style="color:var(--navy);">📒 Plan comptable marocain (CGNC)</strong><br>
                <span style="color:#555;">Ces codes sont utilisés pour l'export comptable Sage et le livre journal. Codes par défaut conformes au Code Général de Normalisation Comptable Marocain.</span>
            </div>

            <h4 style="margin-top:5px;">📤 Comptes de ventes</h4>
            <div class="form-row">
                <div class="fg">
                    <label>Compte ventes (HT)</label>
                    <input type="text" name="compta_compte_ventes" value="<?= e($settings['compte_ventes'] ?? '7110') ?>" placeholder="7110">
                    <div class="help-text">Défaut : 7110 (Ventes de prestations)</div>
                </div>
                <div class="fg">
                    <label>TVA collectée</label>
                    <input type="text" name="compta_compte_tva_collectee" value="<?= e($settings['compte_tva_collectee'] ?? '44570') ?>" placeholder="44570">
                    <div class="help-text">Défaut : 44570</div>
                </div>
                <div class="fg">
                    <label>Compte clients</label>
                    <input type="text" name="compta_compte_clients" value="<?= e($settings['compte_clients'] ?? '3421') ?>" placeholder="3421">
                    <div class="help-text">Défaut : 3421</div>
                </div>
            </div>

            <h4 style="margin-top:20px;">💰 Comptes de trésorerie</h4>
            <div class="form-row">
                <div class="fg">
                    <label>Banque</label>
                    <input type="text" name="compta_compte_banque" value="<?= e($settings['compte_banque'] ?? '5141') ?>" placeholder="5141">
                    <div class="help-text">Défaut : 5141</div>
                </div>
                <div class="fg">
                    <label>Caisse (espèces)</label>
                    <input type="text" name="compta_compte_caisse" value="<?= e($settings['compte_caisse'] ?? '5161') ?>" placeholder="5161">
                    <div class="help-text">Défaut : 5161</div>
                </div>
            </div>

            <h4 style="margin-top:20px;">🔢 Comptes spéciaux</h4>
            <div class="form-row">
                <div class="fg">
                    <label>Retenue à la source</label>
                    <input type="text" name="compta_compte_ras" value="<?= e($settings['compte_ras'] ?? '4458') ?>" placeholder="4458">
                </div>
                <div class="fg">
                    <label>Timbre fiscal</label>
                    <input type="text" name="compta_compte_timbre" value="<?= e($settings['compte_timbre'] ?? '6147') ?>" placeholder="6147">
                </div>
                <div class="fg">
                    <label>Remises accordées</label>
                    <input type="text" name="compta_compte_remise" value="<?= e($settings['compte_remise'] ?? '7129') ?>" placeholder="7129">
                </div>
            </div>

            <h4 style="margin-top:20px;">📚 Codes journaux</h4>
            <div class="form-row">
                <div class="fg">
                    <label>Journal ventes</label>
                    <input type="text" name="compta_journal_ventes" value="<?= e($settings['journal_ventes'] ?? 'VTE') ?>" placeholder="VTE">
                    <div class="help-text">Code court (3 lettres max recommandé)</div>
                </div>
                <div class="fg">
                    <label>Journal banque</label>
                    <input type="text" name="compta_journal_banque" value="<?= e($settings['journal_banque'] ?? 'BQ') ?>" placeholder="BQ">
                </div>
            </div>

            <div style="margin-top:20px;padding:12px;background:#f4f7f7;border-radius:6px;font-size:.85rem;color:#555;">
                💡 <strong>Note :</strong> Ces codes peuvent différer selon ton logiciel comptable. Si tu utilises un autre logiciel que Sage 100c Maroc, adapte les codes en fonction de ton plan comptable.
                <br><br>
                <a href="/facturation/export" class="btn btn-sm btn-out">→ Voir les exports comptables</a>
            </div>
        </div>

        <!-- ============================================
             AUTRES
        ============================================ -->
        <div class="settings-section <?= $activeTab === 'autres' ? 'on' : '' ?>" id="sec-autres">
            <h4 style="margin-top:5px;">Année fiscale</h4>
            <div class="form-row">
                <div class="fg"><label>Début année fiscale</label><input type="text" name="fiscal_year_start" value="<?= e($settings['fiscal_year_start'] ?? '01-01') ?>" placeholder="MM-JJ"></div>
                <div class="fg"><label>Email notifications</label><input type="email" name="notification_email" value="<?= e($settings['notification_email'] ?? '') ?>"></div>
            </div>

            <h4 style="margin-top:20px;">Sauvegarde</h4>
            <div class="fg"><label>Fréquence sauvegarde</label>
                <select name="backup_frequency">
                    <option value="daily" <?= ($settings['backup_frequency'] ?? '') === 'daily' ? 'selected' : '' ?>>Quotidienne</option>
                    <option value="weekly" <?= ($settings['backup_frequency'] ?? '') === 'weekly' ? 'selected' : '' ?>>Hebdomadaire</option>
                    <option value="monthly" <?= ($settings['backup_frequency'] ?? '') === 'monthly' ? 'selected' : '' ?>>Mensuelle</option>
                </select>
            </div>
        </div>

        <input type="hidden" name="active_section" id="active_section" value="<?= e($activeTab) ?>">
        <button type="submit" class="btn btn-gold" style="margin-top:20px;">💾 Sauvegarder</button>
    </form>
</div>

<script>
function showSection(section) {
    document.querySelectorAll('.settings-tab').forEach(t => t.classList.remove('on'));
    document.querySelectorAll('.settings-section').forEach(s => s.classList.remove('on'));
    document.querySelector('.settings-tab[onclick*="' + section + '"]').classList.add('on');
    document.getElementById('sec-' + section).classList.add('on');
    document.getElementById('active_section').value = section;
    history.replaceState({}, '', '/parametrage/settings?section=' + section);
}

// Aperçu live des formats de numérotation
function applyFormat(format, num, year, month, cabinetId) {
    let result = format;
    result = result.replace(/{YEAR}/g, year);
    result = result.replace(/{MONTH}/g, String(month).padStart(2, '0'));
    result = result.replace(/{CABINET}/g, cabinetId);
    result = result.replace(/{NUM:(\d+)}/g, (m, n) => String(num).padStart(parseInt(n), '0'));
    result = result.replace(/{NUM}/g, num);
    return result;
}

function updatePreview(formatId, prevId) {
    const fmt = document.getElementById(formatId).value;
    const now = new Date();
    document.getElementById(prevId).textContent = applyFormat(fmt, 1, now.getFullYear(), now.getMonth() + 1, '<?= (int)currentCabinetId() ?>');
}

document.getElementById('invoice_format').addEventListener('input', () => updatePreview('invoice_format', 'prev-invoice'));
document.getElementById('quote_format').addEventListener('input', () => updatePreview('quote_format', 'prev-quote'));
document.getElementById('credit_format').addEventListener('input', () => updatePreview('credit_format', 'prev-credit'));

// Init aperçus
updatePreview('invoice_format', 'prev-invoice');
updatePreview('quote_format', 'prev-quote');
updatePreview('credit_format', 'prev-credit');
</script>
