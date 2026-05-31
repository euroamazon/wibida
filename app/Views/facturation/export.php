<!-- Export comptable Sage Maroc + DGI -->
<div class="bc">
    <a href="/mes-taches">🏠</a><span class="sep">/</span>
    <a href="/facturation">Facturation</a><span class="sep">/</span>
    <span class="cur">Export comptable</span>
</div>

<!-- Onglets -->
<div class="ptabs">
    <button class="ptab" onclick="location.href='/facturation?tab=factures'">Factures</button>
    <button class="ptab" onclick="location.href='/facturation?tab=devis'">Devis</button>
    <button class="ptab" onclick="location.href='/facturation?tab=paiements'">Paiements</button>
    <button class="ptab" onclick="location.href='/facturation?tab=relances'">Relances</button>
    <button class="ptab" onclick="location.href='/facturation/recurring'">🔄 Récurrences</button>
    <button class="ptab" onclick="location.href='/facturation/kpi'">📊 KPI</button>
    <button class="ptab" onclick="location.href='/facturation/pipeline'">🎯 Pipeline</button>
    <button class="ptab on" onclick="location.href='/facturation/export'">📤 Export</button>
</div>

<!-- Stats rapides -->
<div class="inv-stats">
    <div class="scard c-ok">
        <div class="sval"><?= (int)($stats['exportable'] ?? 0) ?></div>
        <div class="slbl">Exportables (verrouillées)</div>
    </div>
    <div class="scard c-warn">
        <div class="sval"><?= (int)($stats['drafts'] ?? 0) ?></div>
        <div class="slbl">Brouillons (non exportables)</div>
    </div>
    <div class="scard c-bad">
        <div class="sval"><?= (int)($stats['cancelled'] ?? 0) ?></div>
        <div class="slbl">Annulées (exclues)</div>
    </div>
</div>

<div style="display:grid;grid-template-columns:2fr 1fr;gap:18px;">

    <!-- Formulaires d'export -->
    <div>

        <!-- Export Sage 100c Maroc -->
        <div style="background:#fff;border-radius:10px;padding:20px;margin-bottom:18px;box-shadow:0 1px 2px rgba(0,0,0,.06);">
            <h3 style="margin:0 0 14px;color:var(--navy);font-size:1.1rem;">📦 Export Sage 100c Maroc</h3>
            <p style="font-size:.88rem;color:#555;margin-bottom:14px;">
                Génère un fichier CSV des écritures comptables au format Sage 100c.
                Inclut factures + avoirs + paiements de la période.
            </p>

            <form method="GET" action="/facturation/export/sage">
                <div class="form-row">
                    <div class="fg">
                        <label>Date de début <span class="req">*</span></label>
                        <input type="date" name="date_from" required value="<?= date('Y-m-01') ?>">
                    </div>
                    <div class="fg">
                        <label>Date de fin <span class="req">*</span></label>
                        <input type="date" name="date_to" required value="<?= date('Y-m-t') ?>">
                    </div>
                </div>

                <div class="fg" style="margin:10px 0;">
                    <label>
                        <input type="checkbox" name="include_payments" value="1" checked>
                        Inclure les paiements (journal banque)
                    </label>
                </div>

                <button type="submit" class="btn btn-gold">📥 Télécharger CSV Sage</button>
            </form>
        </div>

        <!-- Livre journal -->
        <div style="background:#fff;border-radius:10px;padding:20px;margin-bottom:18px;box-shadow:0 1px 2px rgba(0,0,0,.06);">
            <h3 style="margin:0 0 14px;color:var(--navy);font-size:1.1rem;">📒 Livre journal</h3>
            <p style="font-size:.88rem;color:#555;margin-bottom:14px;">
                Toutes les écritures comptables de la période avec totaux Débit/Crédit.
                Format CSV lisible (compatible Excel).
            </p>

            <form method="GET" action="/facturation/export/livre-journal">
                <div class="form-row">
                    <div class="fg">
                        <label>Date de début <span class="req">*</span></label>
                        <input type="date" name="date_from" required value="<?= date('Y-m-01') ?>">
                    </div>
                    <div class="fg">
                        <label>Date de fin <span class="req">*</span></label>
                        <input type="date" name="date_to" required value="<?= date('Y-m-t') ?>">
                    </div>
                </div>

                <button type="submit" class="btn btn-navy">📥 Télécharger livre journal</button>
            </form>
        </div>

        <!-- Ventilation TVA (DGI) -->
        <div style="background:#fff;border-radius:10px;padding:20px;box-shadow:0 1px 2px rgba(0,0,0,.06);">
            <h3 style="margin:0 0 14px;color:var(--navy);font-size:1.1rem;">🇲🇦 Ventilation TVA (déclaration DGI)</h3>
            <p style="font-size:.88rem;color:#555;margin-bottom:14px;">
                Ventilation par taux de TVA (0% / 7% / 10% / 14% / 20%) — utile pour la déclaration trimestrielle DGI.
            </p>

            <form method="GET" action="/facturation/export/tva">
                <div class="form-row">
                    <div class="fg">
                        <label>Date de début <span class="req">*</span></label>
                        <input type="date" name="date_from" required value="<?= date('Y-m-01') ?>">
                    </div>
                    <div class="fg">
                        <label>Date de fin <span class="req">*</span></label>
                        <input type="date" name="date_to" required value="<?= date('Y-m-t') ?>">
                    </div>
                </div>

                <button type="submit" class="btn btn-out">📥 Télécharger ventilation TVA</button>
            </form>
        </div>

    </div>

    <!-- Comptes paramétrés -->
    <div>
        <div style="background:#fff;border-radius:10px;padding:20px;box-shadow:0 1px 2px rgba(0,0,0,.06);position:sticky;top:20px;">
            <h3 style="margin:0 0 14px;color:var(--navy);font-size:1rem;">⚙️ Plan comptable</h3>
            <p style="font-size:.85rem;color:#888;margin-bottom:12px;">
                Codes utilisés (CGNC Maroc). Modifiables dans
                <a href="/parametrage/settings?section=comptabilite">Paramètres → Comptabilité</a>.
            </p>

            <table style="width:100%;font-size:.85rem;">
                <?php
                $accountLabels = [
                    'compte_ventes' => 'Compte ventes (HT)',
                    'compte_tva_collectee' => 'TVA collectée',
                    'compte_clients' => 'Clients',
                    'compte_banque' => 'Banque',
                    'compte_caisse' => 'Caisse',
                    'compte_ras' => 'Retenue à la source',
                    'compte_timbre' => 'Timbre fiscal',
                    'journal_ventes' => 'Journal ventes',
                    'journal_banque' => 'Journal banque',
                ];
                foreach ($accountLabels as $key => $label):
                ?>
                <tr>
                    <td style="padding:6px 0;color:#666;"><?= e($label) ?></td>
                    <td style="text-align:right;padding:6px 0;font-family:monospace;font-weight:600;color:var(--navy);">
                        <?= e($accountSettings[$key] ?? '?') ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </table>

            <div style="margin-top:14px;padding:10px;background:#fdf3dd;border-left:3px solid #e0a82e;font-size:.78rem;color:#c98a1e;">
                💡 <strong>Astuce :</strong> Tu peux modifier ces codes pour qu'ils correspondent à ton plan comptable spécifique avant l'export.
            </div>
        </div>
    </div>
</div>
