<!-- Exports avancés -->
<div class="bc">
    <a href="/dashboard">🏠</a><span class="sep">/</span>
    <a href="/exports">Exports</a><span class="sep">/</span>
    <span class="cur">Avancés</span>
</div>

<div style="max-width:1100px; margin:0 auto;">

    <!-- Header -->
    <div class="page-header" style="background:linear-gradient(135deg,#155059 0%,#22808f 100%); color:#fff; padding:25px 30px; border-radius:14px; margin-bottom:24px;">
        <h1 style="margin:0 0 8px 0; font-size:1.6rem;">📑 Exports avancés</h1>
        <p style="margin:0; opacity:.85; font-size:.95rem;">PDF professionnels et Excel multi-feuilles pour vos clients et la DGI</p>
    </div>

    <!-- 5 cards d'export -->
    <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(330px,1fr)); gap:20px;">

        <!-- 1. PDF Facture moderne -->
        <div class="export-card" style="background:#fff; border-radius:14px; padding:24px; box-shadow:0 1px 4px rgba(0,0,0,.06); border-top:4px solid #155059;">
            <div style="font-size:2rem; margin-bottom:8px;">📄</div>
            <h3 style="margin:0 0 6px 0; color:#155059; font-size:1.1rem;">PDF Facture moderne</h3>
            <p style="color:#7e9094; font-size:.88rem; margin:0 0 16px 0; line-height:1.5;">
                Design moderne et professionnel pour vos factures, avec gradient, watermark "BROUILLON" automatique, et coordonnées bancaires.
            </p>
            <form method="GET" action="/exports/invoice-modern" style="display:flex; gap:8px; align-items:center;">
                <select name="id" required style="flex:1; padding:8px 10px; border:1px solid #c4d0d0; border-radius:6px; font-size:.85rem;">
                    <option value="">— Sélectionner facture —</option>
                    <?php foreach (($invoices ?? []) as $f): ?>
                        <option value="<?= (int)$f['id'] ?>"><?= e($f['ref']) ?> — <?= e($f['client_name'] ?? '?') ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-navy" style="padding:9px 14px; white-space:nowrap;">
                    👁️ Voir
                </button>
            </form>
        </div>

        <!-- 2. Relevé client -->
        <div class="export-card" style="background:#fff; border-radius:14px; padding:24px; box-shadow:0 1px 4px rgba(0,0,0,.06); border-top:4px solid #e0a82e;">
            <div style="font-size:2rem; margin-bottom:8px;">📋</div>
            <h3 style="margin:0 0 6px 0; color:#155059; font-size:1.1rem;">Relevé de compte client</h3>
            <p style="color:#7e9094; font-size:.88rem; margin:0 0 16px 0; line-height:1.5;">
                Synthèse complète : factures, paiements, soldes, retards. Idéal pour relancer un client ou présenter un état des comptes.
            </p>
            <form method="GET" action="/exports/client-statement">
                <select name="client_id" required style="width:100%; padding:8px 10px; border:1px solid #c4d0d0; border-radius:6px; font-size:.85rem; margin-bottom:8px;">
                    <option value="">— Sélectionner client —</option>
                    <?php foreach ($clients as $c): ?>
                        <option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <div style="display:flex; gap:8px; margin-bottom:8px;">
                    <input type="date" name="from" placeholder="Du" style="flex:1; padding:8px; border:1px solid #c4d0d0; border-radius:6px; font-size:.85rem;">
                    <input type="date" name="to" placeholder="Au" style="flex:1; padding:8px; border:1px solid #c4d0d0; border-radius:6px; font-size:.85rem;">
                </div>
                <button type="submit" class="btn btn-gold" style="width:100%; padding:9px;">
                    📄 Générer le relevé PDF
                </button>
            </form>
        </div>

        <!-- 3. Export Excel multi-feuilles -->
        <div class="export-card" style="background:#fff; border-radius:14px; padding:24px; box-shadow:0 1px 4px rgba(0,0,0,.06); border-top:4px solid #1f9d6b;">
            <div style="font-size:2rem; margin-bottom:8px;">📊</div>
            <h3 style="margin:0 0 6px 0; color:#155059; font-size:1.1rem;">Export Excel complet</h3>
            <p style="color:#7e9094; font-size:.88rem; margin:0 0 16px 0; line-height:1.5;">
                Fichier .xlsx multi-feuilles : KPIs, factures, paiements, détail TVA, top clients. Idéal pour analyses et reporting.
            </p>
            <form method="GET" action="/exports/xlsx-full">
                <div style="display:flex; gap:8px; margin-bottom:8px;">
                    <select name="year" style="flex:1; padding:8px 10px; border:1px solid #c4d0d0; border-radius:6px; font-size:.85rem;">
                        <?php for ($y = $currentYear; $y >= $currentYear - 3; $y--): ?>
                            <option value="<?= $y ?>" <?= $y == $currentYear ? 'selected' : '' ?>><?= $y ?></option>
                        <?php endfor; ?>
                    </select>
                    <select name="client_id" style="flex:2; padding:8px 10px; border:1px solid #c4d0d0; border-radius:6px; font-size:.85rem;">
                        <option value="0">Tous les clients</option>
                        <?php foreach ($clients as $c): ?>
                            <option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn" style="width:100%; padding:9px; background:#1f9d6b; color:#fff; border:0; border-radius:6px; font-weight:600; cursor:pointer;">
                    📥 Télécharger Excel
                </button>
            </form>
        </div>

        <!-- 4. Déclaration TVA -->
        <div class="export-card" style="background:#fff; border-radius:14px; padding:24px; box-shadow:0 1px 4px rgba(0,0,0,.06); border-top:4px solid #e0564a;">
            <div style="font-size:2rem; margin-bottom:8px;">🏛️</div>
            <h3 style="margin:0 0 6px 0; color:#155059; font-size:1.1rem;">Déclaration TVA pré-remplie</h3>
            <p style="color:#7e9094; font-size:.88rem; margin:0 0 16px 0; line-height:1.5;">
                Format DGI Maroc avec calcul auto TVA collectée/déductible. À compléter avant transmission via SIMPL-TVA.
            </p>
            <form method="GET" action="/exports/tva-declaration">
                <select name="client_id" required style="width:100%; padding:8px 10px; border:1px solid #c4d0d0; border-radius:6px; font-size:.85rem; margin-bottom:8px;">
                    <option value="">— Sélectionner client —</option>
                    <?php foreach ($clients as $c): ?>
                        <option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <div style="display:flex; gap:8px; margin-bottom:8px;">
                    <select name="year" style="flex:1; padding:8px 10px; border:1px solid #c4d0d0; border-radius:6px; font-size:.85rem;">
                        <?php for ($y = $currentYear; $y >= $currentYear - 2; $y--): ?>
                            <option value="<?= $y ?>" <?= $y == $currentYear ? 'selected' : '' ?>><?= $y ?></option>
                        <?php endfor; ?>
                    </select>
                    <select name="period" style="flex:2; padding:8px 10px; border:1px solid #c4d0d0; border-radius:6px; font-size:.85rem;">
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
                            <option value="T1">T1 (Jan-Mar)</option>
                            <option value="T2">T2 (Avr-Jun)</option>
                            <option value="T3">T3 (Jul-Sep)</option>
                            <option value="T4">T4 (Oct-Déc)</option>
                        </optgroup>
                    </select>
                </div>
                <button type="submit" class="btn" style="width:100%; padding:9px; background:#e0564a; color:#fff; border:0; border-radius:6px; font-weight:600; cursor:pointer;">
                    🏛️ Générer la déclaration
                </button>
            </form>
        </div>

        <!-- 5. Bilan annuel -->
        <div class="export-card" style="background:#fff; border-radius:14px; padding:24px; box-shadow:0 1px 4px rgba(0,0,0,.06); border-top:4px solid #7a5bd6;">
            <div style="font-size:2rem; margin-bottom:8px;">📈</div>
            <h3 style="margin:0 0 6px 0; color:#155059; font-size:1.1rem;">Bilan annuel avec graphiques</h3>
            <p style="color:#7e9094; font-size:.88rem; margin:0 0 16px 0; line-height:1.5;">
                Rapport visuel complet : KPIs, évolution mensuelle CA, top clients, statut factures. Pour bilan cabinet ou par client.
            </p>
            <form method="GET" action="/exports/rapport-annuel">
                <div style="display:flex; gap:8px; margin-bottom:8px;">
                    <select name="year" style="flex:1; padding:8px 10px; border:1px solid #c4d0d0; border-radius:6px; font-size:.85rem;">
                        <?php for ($y = $currentYear; $y >= $currentYear - 3; $y--): ?>
                            <option value="<?= $y ?>" <?= $y == $currentYear ? 'selected' : '' ?>><?= $y ?></option>
                        <?php endfor; ?>
                    </select>
                    <select name="client_id" style="flex:2; padding:8px 10px; border:1px solid #c4d0d0; border-radius:6px; font-size:.85rem;">
                        <option value="0">Bilan cabinet entier</option>
                        <?php foreach ($clients as $c): ?>
                            <option value="<?= (int)$c['id'] ?>">Client : <?= e($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn" style="width:100%; padding:9px; background:#7a5bd6; color:#fff; border:0; border-radius:6px; font-weight:600; cursor:pointer;">
                    📈 Générer le bilan
                </button>
            </form>
        </div>

    </div>

    <!-- Info bottom -->
    <div style="margin-top:30px; padding:18px 22px; background:#fdf3dd; border-left:4px solid #e0a82e; border-radius:10px; font-size:.88rem; line-height:1.5;">
        <strong style="color:#c98a1e;">💡 Astuce :</strong>
        Tous les exports respectent les couleurs et le logo de votre cabinet (configurables dans <a href="/parametrage" style="color:#155059; text-decoration:underline;">les paramètres</a>).
        Les PDF s'ouvrent directement dans le navigateur — vous pouvez les imprimer ou les télécharger ensuite.
    </div>

</div>
