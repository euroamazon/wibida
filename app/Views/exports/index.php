<!-- Exports unifiés (Rapide + Avancé) -->
<div class="bc">
    <a href="/dashboard">🏠</a><span class="sep">/</span>
    <span class="cur">Exports</span>
</div>

<div style="max-width:1200px; margin:0 auto;">

    <!-- Header -->
    <div style="background:linear-gradient(135deg,#155059 0%,#22808f 100%); color:#fff; padding:22px 28px; border-radius:14px; margin-bottom:20px;">
        <h1 style="margin:0 0 6px 0; font-size:1.5rem;">📥 Exports</h1>
        <p style="margin:0; opacity:.85; font-size:.92rem;">Exportez vos données ou générez des PDF professionnels</p>
    </div>

    <!-- Onglets -->
    <div style="display:flex; gap:0; margin-bottom:20px; border-bottom:2px solid #dde6e6;">
        <a href="?tab=rapide" class="exp-tab <?= $activeTab === 'rapide' ? 'on' : '' ?>"
           style="padding:12px 22px; text-decoration:none; font-weight:600; font-size:.95rem; color:<?= $activeTab === 'rapide' ? '#155059' : '#7e9094' ?>; border-bottom:3px solid <?= $activeTab === 'rapide' ? '#e0a82e' : 'transparent' ?>; margin-bottom:-2px; transition:.15s;">
            ⚡ Export rapide
        </a>
        <a href="?tab=avance" class="exp-tab <?= $activeTab === 'avance' ? 'on' : '' ?>"
           style="padding:12px 22px; text-decoration:none; font-weight:600; font-size:.95rem; color:<?= $activeTab === 'avance' ? '#155059' : '#7e9094' ?>; border-bottom:3px solid <?= $activeTab === 'avance' ? '#e0a82e' : 'transparent' ?>; margin-bottom:-2px; transition:.15s;">
            📑 Exports avancés (PDF & rapports)
        </a>
    </div>

    <?php if ($activeTab === 'rapide'): ?>
    <!-- ============================================================ -->
    <!-- ONGLET RAPIDE : Excel/CSV par type de données                  -->
    <!-- ============================================================ -->

    <div style="background:#e6f1f9; border-left:4px solid #2d7fb8; border-radius:6px; padding:12px 16px; margin-bottom:20px; font-size:.88rem; line-height:1.5;">
        <strong style="color:#155059;">📤 Exports de données brutes</strong><br>
        <span style="color:#555;">
            Exportez vos données au format <strong>Excel (.xlsx)</strong> ou <strong>CSV</strong>.
            Le format Excel est recommandé : il préserve les accents, les nombres, et s'ouvre directement dans Excel, LibreOffice, Numbers ou Google Sheets.
        </span>
    </div>

    <div class="card-flush" style="max-width:700px;">
        <div class="ch">
            <span class="ctitle">📊 Sélectionner un type d'export</span>
        </div>
        <div class="cb" style="padding:20px;">
            <form method="POST" action="/exports/download">
                <input type="hidden" name="_token" value="<?= Csrf::token() ?>">

                <div class="fg" style="margin-bottom:20px;">
                    <label style="font-weight:600; color:var(--navy); display:block; margin-bottom:8px;">Type de données *</label>
                    <select name="module" required style="width:100%; padding:10px; border:1px solid var(--border); border-radius:6px; font-size:.95rem;">
                        <option value="">-- Sélectionnez --</option>
                        <option value="dossiers">📁 Dossiers clients</option>
                        <option value="missions">💼 Missions</option>
                        <option value="taches">✅ Tâches</option>
                        <option value="clients">👤 Clients</option>
                        <option value="invoices">💰 Factures</option>
                        <option value="timesheet">⏱️ Feuilles de temps</option>
                        <option value="pieces">📄 Pièces comptables</option>
                        <option value="users">👥 Utilisateurs</option>
                    </select>
                </div>

                <div class="fg" style="margin-bottom:20px;">
                    <label style="font-weight:600; color:var(--navy); display:block; margin-bottom:8px;">Format</label>
                    <div style="display:flex; gap:12px;">
                        <label style="flex:1; position:relative; cursor:pointer;">
                            <input type="radio" name="format" value="xlsx" checked style="position:absolute; opacity:0;">
                            <div class="format-card" data-format="xlsx" style="border:2px solid var(--gold); background:#f4f7f7; border-radius:10px; padding:12px 16px; text-align:center; transition:.15s;">
                                <div style="font-size:1.6rem; margin-bottom:4px;">📗</div>
                                <div style="font-weight:600; color:var(--navy);">Excel (.xlsx)</div>
                                <div style="font-size:.75rem; color:var(--text-light);">Recommandé</div>
                            </div>
                        </label>
                        <label style="flex:1; position:relative; cursor:pointer;">
                            <input type="radio" name="format" value="csv" style="position:absolute; opacity:0;">
                            <div class="format-card" data-format="csv" style="border:2px solid #ddd; background:#f4f7f7; border-radius:10px; padding:12px 16px; text-align:center; transition:.15s;">
                                <div style="font-size:1.6rem; margin-bottom:4px;">📄</div>
                                <div style="font-weight:600; color:var(--navy);">CSV</div>
                                <div style="font-size:.75rem; color:var(--text-light);">Compatibilité</div>
                            </div>
                        </label>
                    </div>
                </div>

                <button type="submit" style="width:100%; padding:12px; background:var(--navy); color:#fff; border:0; border-radius:6px; font-weight:600; font-size:.95rem; cursor:pointer;">
                    ⬇️ Télécharger l'export
                </button>
            </form>
        </div>
    </div>

    <div style="background:#eaf0f0; border-radius:10px; padding:15px 20px; margin-top:20px; font-size:.85rem; color:var(--text-light); max-width:700px;">
        <strong style="color:var(--navy);">💡 Quel format choisir ?</strong>
        <ul style="margin:8px 0; padding-left:20px;">
            <li><strong>📗 Excel (.xlsx)</strong> : idéal pour travailler les données. Préserve les nombres, les accents, les dates.</li>
            <li><strong>📄 CSV</strong> : format universel pour import dans d'autres logiciels (comptabilité, ERP, paie).</li>
        </ul>
    </div>

    <script>
    document.querySelectorAll('input[name="format"]').forEach(radio => {
        radio.addEventListener('change', function() {
            document.querySelectorAll('.format-card').forEach(card => {
                if (card.dataset.format === this.value) {
                    card.style.border = '2px solid var(--gold)';
                    card.style.background = '#f4f7f7';
                } else {
                    card.style.border = '2px solid #ddd';
                    card.style.background = '#f4f7f7';
                }
            });
        });
    });
    </script>

    <?php else: ?>
    <!-- ============================================================ -->
    <!-- ONGLET AVANCÉ : 5 cards d'exports professionnels               -->
    <!-- ============================================================ -->

    <div style="background:#fdf3dd; border-left:4px solid #e0a82e; border-radius:6px; padding:12px 16px; margin-bottom:20px; font-size:.88rem; line-height:1.5;">
        <strong style="color:#c98a1e;">📑 Exports avancés</strong><br>
        <span style="color:#555;">
            PDF professionnels et fichiers Excel multi-feuilles pour vos clients et la DGI.
            Tous les exports respectent les couleurs et le logo de votre cabinet.
        </span>
    </div>

    <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(310px,1fr)); gap:18px;">

        <!-- 1. PDF Facture moderne -->
        <div style="background:#fff; border-radius:14px; padding:20px; box-shadow:0 1px 4px rgba(0,0,0,.06); border-top:4px solid #155059;">
            <div style="font-size:1.8rem; margin-bottom:6px;">📄</div>
            <h3 style="margin:0 0 6px 0; color:#155059; font-size:1.05rem;">PDF Facture moderne</h3>
            <p style="color:#7e9094; font-size:.85rem; margin:0 0 14px 0; line-height:1.5;">
                Design moderne avec gradient, watermark "BROUILLON" automatique, et coordonnées bancaires.
            </p>
            <form method="GET" action="/exports/invoice-modern" style="display:flex; gap:6px; align-items:center;">
                <select name="id" required style="flex:1; padding:8px; border:1px solid #c4d0d0; border-radius:6px; font-size:.85rem;">
                    <option value="">— Facture —</option>
                    <?php foreach (($invoices ?? []) as $f): ?>
                        <option value="<?= (int)$f['id'] ?>"><?= e($f['ref']) ?> — <?= e($f['client_name'] ?? '?') ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-navy" style="padding:8px 12px; white-space:nowrap;">👁️ Voir</button>
            </form>
        </div>

        <!-- 2. Relevé client -->
        <div style="background:#fff; border-radius:14px; padding:20px; box-shadow:0 1px 4px rgba(0,0,0,.06); border-top:4px solid #e0a82e;">
            <div style="font-size:1.8rem; margin-bottom:6px;">📋</div>
            <h3 style="margin:0 0 6px 0; color:#155059; font-size:1.05rem;">Relevé de compte client</h3>
            <p style="color:#7e9094; font-size:.85rem; margin:0 0 14px 0; line-height:1.5;">
                Synthèse complète : factures, paiements, soldes, retards. Idéal pour relancer un client.
            </p>
            <form method="GET" action="/exports/client-statement">
                <select name="client_id" required style="width:100%; padding:8px; border:1px solid #c4d0d0; border-radius:6px; font-size:.85rem; margin-bottom:6px;">
                    <option value="">— Client —</option>
                    <?php foreach (($clients ?? []) as $c): ?>
                        <option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <div style="display:flex; gap:6px; margin-bottom:6px;">
                    <input type="date" name="from" style="flex:1; padding:8px; border:1px solid #c4d0d0; border-radius:6px; font-size:.82rem;">
                    <input type="date" name="to" style="flex:1; padding:8px; border:1px solid #c4d0d0; border-radius:6px; font-size:.82rem;">
                </div>
                <button type="submit" class="btn btn-gold" style="width:100%; padding:8px;">📄 Générer relevé</button>
            </form>
        </div>

        <!-- 3. Excel multi-feuilles -->
        <div style="background:#fff; border-radius:14px; padding:20px; box-shadow:0 1px 4px rgba(0,0,0,.06); border-top:4px solid #1f9d6b;">
            <div style="font-size:1.8rem; margin-bottom:6px;">📊</div>
            <h3 style="margin:0 0 6px 0; color:#155059; font-size:1.05rem;">Export Excel complet</h3>
            <p style="color:#7e9094; font-size:.85rem; margin:0 0 14px 0; line-height:1.5;">
                Fichier .xlsx multi-feuilles : KPIs, factures, paiements, TVA, top clients.
            </p>
            <form method="GET" action="/exports/xlsx-full">
                <div style="display:flex; gap:6px; margin-bottom:6px;">
                    <select name="year" style="flex:1; padding:8px; border:1px solid #c4d0d0; border-radius:6px; font-size:.85rem;">
                        <?php for ($y = $currentYear; $y >= $currentYear - 3; $y--): ?>
                            <option value="<?= $y ?>" <?= $y == $currentYear ? 'selected' : '' ?>><?= $y ?></option>
                        <?php endfor; ?>
                    </select>
                    <select name="client_id" style="flex:2; padding:8px; border:1px solid #c4d0d0; border-radius:6px; font-size:.85rem;">
                        <option value="0">Tous les clients</option>
                        <?php foreach (($clients ?? []) as $c): ?>
                            <option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" style="width:100%; padding:9px; background:#1f9d6b; color:#fff; border:0; border-radius:6px; font-weight:600; cursor:pointer;">
                    📥 Télécharger Excel
                </button>
            </form>
        </div>

        <!-- 4. Déclaration TVA -->
        <div style="background:#fff; border-radius:14px; padding:20px; box-shadow:0 1px 4px rgba(0,0,0,.06); border-top:4px solid #e0564a;">
            <div style="font-size:1.8rem; margin-bottom:6px;">🏛️</div>
            <h3 style="margin:0 0 6px 0; color:#155059; font-size:1.05rem;">Déclaration TVA pré-remplie</h3>
            <p style="color:#7e9094; font-size:.85rem; margin:0 0 14px 0; line-height:1.5;">
                Format DGI avec calcul auto. À compléter avant transmission via SIMPL-TVA.
            </p>
            <form method="GET" action="/exports/tva-declaration">
                <select name="client_id" required style="width:100%; padding:8px; border:1px solid #c4d0d0; border-radius:6px; font-size:.85rem; margin-bottom:6px;">
                    <option value="">— Client —</option>
                    <?php foreach (($clients ?? []) as $c): ?>
                        <option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <div style="display:flex; gap:6px; margin-bottom:6px;">
                    <select name="year" style="flex:1; padding:8px; border:1px solid #c4d0d0; border-radius:6px; font-size:.85rem;">
                        <?php for ($y = $currentYear; $y >= $currentYear - 2; $y--): ?>
                            <option value="<?= $y ?>" <?= $y == $currentYear ? 'selected' : '' ?>><?= $y ?></option>
                        <?php endfor; ?>
                    </select>
                    <select name="period" style="flex:2; padding:8px; border:1px solid #c4d0d0; border-radius:6px; font-size:.85rem;">
                        <optgroup label="Mensuelle">
                            <?php
                            $months = ['Janvier','Février','Mars','Avril','Mai','Juin','Juillet','Août','Septembre','Octobre','Novembre','Décembre'];
                            foreach ($months as $i => $m):
                                $code = 'M' . sprintf('%02d', $i+1);
                            ?>
                                <option value="<?= $code ?>" <?= $code === 'M' . date('m') ? 'selected' : '' ?>><?= $m ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                        <optgroup label="Trimestrielle">
                            <option value="T1">T1</option>
                            <option value="T2">T2</option>
                            <option value="T3">T3</option>
                            <option value="T4">T4</option>
                        </optgroup>
                    </select>
                </div>
                <button type="submit" style="width:100%; padding:9px; background:#e0564a; color:#fff; border:0; border-radius:6px; font-weight:600; cursor:pointer;">
                    🏛️ Générer déclaration
                </button>
            </form>
        </div>

        <!-- 5. Bilan annuel -->
        <div style="background:#fff; border-radius:14px; padding:20px; box-shadow:0 1px 4px rgba(0,0,0,.06); border-top:4px solid #7a5bd6;">
            <div style="font-size:1.8rem; margin-bottom:6px;">📈</div>
            <h3 style="margin:0 0 6px 0; color:#155059; font-size:1.05rem;">Bilan annuel avec graphiques</h3>
            <p style="color:#7e9094; font-size:.85rem; margin:0 0 14px 0; line-height:1.5;">
                Rapport visuel : KPIs, évolution CA mensuelle, top clients, statut factures.
            </p>
            <form method="GET" action="/exports/rapport-annuel">
                <div style="display:flex; gap:6px; margin-bottom:6px;">
                    <select name="year" style="flex:1; padding:8px; border:1px solid #c4d0d0; border-radius:6px; font-size:.85rem;">
                        <?php for ($y = $currentYear; $y >= $currentYear - 3; $y--): ?>
                            <option value="<?= $y ?>" <?= $y == $currentYear ? 'selected' : '' ?>><?= $y ?></option>
                        <?php endfor; ?>
                    </select>
                    <select name="client_id" style="flex:2; padding:8px; border:1px solid #c4d0d0; border-radius:6px; font-size:.85rem;">
                        <option value="0">Bilan cabinet entier</option>
                        <?php foreach (($clients ?? []) as $c): ?>
                            <option value="<?= (int)$c['id'] ?>">Client : <?= e($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" style="width:100%; padding:9px; background:#7a5bd6; color:#fff; border:0; border-radius:6px; font-weight:600; cursor:pointer;">
                    📈 Générer bilan
                </button>
            </form>
        </div>

    </div>

    <?php if (empty($invoices ?? []) && empty($clients ?? [])): ?>
    <div style="margin-top:20px; padding:14px 18px; background:#fdf3dd; border-left:4px solid #e0a82e; border-radius:6px; font-size:.88rem; color:#c98a1e;">
        ⚠️ <strong>Aucune donnée disponible :</strong> il faut au moins un client et une facture pour générer ces exports.
    </div>
    <?php endif; ?>

    <?php endif; ?>

</div>
