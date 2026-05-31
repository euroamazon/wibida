<?php
/**
 * Galerie des templates Facture & Devis (Lots 1+3+4+5+6).
 * Variables : $templates, $invoiceCode, $quoteCode, $cabinet (avec champ logo)
 */
$cabinetLogo = $cabinet['logo'] ?? null;
$logoUrl = $cabinetLogo ? LogoUploader::url($cabinetLogo) : null;
?>
<div class="bc">
    <a href="/mes-taches">🏠</a><span class="sep">/</span>
    <a href="/parametrage/users">Paramétrage</a><span class="sep">/</span>
    <span class="cur">Templates Facture & Devis</span>
</div>

<div style="background:#fff;border-radius:10px;padding:20px;box-shadow:0 2px 6px rgba(0,0,0,.06);margin-bottom:20px;">
    <h1 style="margin:0 0 8px;color:var(--navy);font-size:1.4rem;">🎨 Templates Facture & Devis</h1>
    <p style="margin:0;color:var(--text-light);font-size:.88rem;">
        Personnalisez l'apparence de vos factures et devis : choisissez un modèle, ajoutez votre logo,
        clonez et modifiez les couleurs et les mentions selon votre charte.
    </p>
</div>

<!-- ============================================================ -->
<!-- LOT 5 : Bloc Logo cabinet -->
<!-- ============================================================ -->
<div style="background:#fff;border-radius:10px;padding:20px;box-shadow:0 2px 6px rgba(0,0,0,.06);margin-bottom:20px;">
    <h2 style="margin:0 0 12px;color:var(--navy);font-size:1.05rem;">🖼️ Logo de votre cabinet</h2>
    <p style="margin:0 0 14px;color:var(--text-light);font-size:.85rem;">
        Le logo apparaîtra automatiquement sur toutes vos factures et devis.
        Formats acceptés : <strong>PNG, JPG, SVG</strong>. Taille max : <strong>2 Mo</strong>. Dimensions max : <strong>1500 × 1500 px</strong>.
    </p>

    <div style="display:flex;gap:20px;align-items:flex-start;flex-wrap:wrap;">

        <!-- Aperçu du logo actuel -->
        <div style="flex:0 0 220px;background:#f4f7f7;border:2px dashed #ddd;border-radius:10px;padding:14px;text-align:center;min-height:120px;display:flex;align-items:center;justify-content:center;">
            <?php if ($logoUrl): ?>
                <img src="<?= e($logoUrl) ?>" alt="Logo cabinet" style="max-width:180px;max-height:90px;object-fit:contain;">
            <?php else: ?>
                <div style="color:var(--text-light);font-size:.85rem;">
                    <div style="font-size:2rem;margin-bottom:4px;">🖼️</div>
                    Aucun logo défini
                </div>
            <?php endif; ?>
        </div>

        <!-- Formulaire d'upload -->
        <div style="flex:1;min-width:280px;">
            <form method="POST" action="/parametrage/templates/upload-logo" enctype="multipart/form-data" style="margin:0;">
                <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                <label style="display:block;font-size:.82rem;font-weight:600;color:var(--navy);margin-bottom:6px;">
                    <?= $logoUrl ? 'Remplacer le logo' : 'Téléverser un logo' ?>
                </label>
                <input type="file" name="logo" accept=".png,.jpg,.jpeg,.svg,image/png,image/jpeg,image/svg+xml"
                       required
                       style="display:block;width:100%;padding:8px;border:1px solid #ddd;border-radius:6px;background:#fff;font-size:.85rem;">
                <button type="submit" style="margin-top:10px;padding:9px 18px;background:var(--navy);color:#fff;border:0;border-radius:6px;font-size:.85rem;font-weight:600;cursor:pointer;">
                    📤 Téléverser
                </button>
            </form>

            <?php if ($logoUrl): ?>
            <form method="POST" action="/parametrage/templates/remove-logo" style="margin-top:8px;" data-confirm="Supprimer définitivement le logo de votre cabinet ?">
                <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                <button type="submit" style="padding:6px 12px;background:#fff;color:#e0564a;border:1px solid #e0564a;border-radius:6px;font-size:.78rem;cursor:pointer;">
                    🗑️ Supprimer le logo
                </button>
            </form>
            <?php endif; ?>
        </div>

    </div>
</div>

<!-- Choix actuels -->
<div class="two-col" style="margin-bottom:24px;">
    <div style="background:linear-gradient(135deg,#155059 0%,#155059 100%);color:#fff;padding:20px;border-radius:10px;">
        <div style="font-size:.78rem;text-transform:uppercase;letter-spacing:2px;opacity:.7;">Modèle actuel pour</div>
        <div style="font-size:1.4rem;font-weight:600;margin:6px 0;">📄 Vos factures</div>
        <?php $cur = null; foreach ($templates as $t) { if ($t['code'] === $invoiceCode) { $cur = $t; break; } } ?>
        <div style="font-size:1.1rem;color:var(--gold,#e0a82e);">
            <?= $cur ? e($cur['name']) : '<em>Aucun</em>' ?>
        </div>
    </div>
    <div style="background:linear-gradient(135deg,#e0a82e 0%,#f2c14e 100%);color:#155059;padding:20px;border-radius:10px;">
        <div style="font-size:.78rem;text-transform:uppercase;letter-spacing:2px;opacity:.7;">Modèle actuel pour</div>
        <div style="font-size:1.4rem;font-weight:600;margin:6px 0;">📋 Vos devis</div>
        <?php $cur = null; foreach ($templates as $t) { if ($t['code'] === $quoteCode) { $cur = $t; break; } } ?>
        <div style="font-size:1.1rem;color:#fff;">
            <?= $cur ? e($cur['name']) : '<em>Aucun</em>' ?>
        </div>
    </div>
</div>

<!-- Galerie -->
<div style="background:#fff;border-radius:10px;padding:20px;box-shadow:0 2px 6px rgba(0,0,0,.06);">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;flex-wrap:wrap;gap:10px;">
        <h2 style="margin:0;color:var(--navy);font-size:1.1rem;">Modèles disponibles (<?= count($templates) ?>)</h2>
        <span style="font-size:.78rem;color:var(--text-light);">
            💡 Vous pouvez <strong>cloner</strong> un modèle système pour créer votre version éditable.
        </span>
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(290px,1fr));gap:18px;">
        <?php foreach ($templates as $t):
            $isInvoiceActive = $t['code'] === $invoiceCode;
            $isQuoteActive   = $t['code'] === $quoteCode;
            $isSystem        = !empty($t['is_system']) && (int)$t['cabinet_id'] === 0;
            $isCustom        = !$isSystem;
            $primary  = $t['primary_color']   ?? '#155059';
            $secondary= $t['secondary_color'] ?? '#e0a82e';
        ?>
        <div style="border:2px solid <?= $isInvoiceActive || $isQuoteActive ? e($primary) : '#dde6e6' ?>;border-radius:10px;overflow:hidden;background:#fff;">

            <!-- Vignette colorimétrique -->
            <div style="height:80px;background:linear-gradient(135deg,<?= e($primary) ?> 0%,<?= e($primary) ?> 60%,<?= e($secondary) ?> 100%);position:relative;">
                <?php if ($isInvoiceActive): ?>
                <span style="position:absolute;top:8px;left:8px;background:rgba(255,255,255,.95);color:<?= e($primary) ?>;padding:3px 10px;border-radius:10px;font-size:.7rem;font-weight:700;">📄 Facture</span>
                <?php endif; ?>
                <?php if ($isQuoteActive): ?>
                <span style="position:absolute;top:8px;right:8px;background:rgba(255,255,255,.95);color:<?= e($primary) ?>;padding:3px 10px;border-radius:10px;font-size:.7rem;font-weight:700;">📋 Devis</span>
                <?php endif; ?>
                <?php if ($isSystem): ?>
                <span style="position:absolute;bottom:8px;right:8px;background:rgba(0,0,0,.45);color:#fff;padding:2px 8px;border-radius:10px;font-size:.65rem;">🔒 Système</span>
                <?php else: ?>
                <span style="position:absolute;bottom:8px;right:8px;background:rgba(46,125,50,.85);color:#fff;padding:2px 8px;border-radius:10px;font-size:.65rem;">✨ Personnalisé</span>
                <?php endif; ?>
            </div>

            <div style="padding:14px;">
                <div style="font-weight:600;color:var(--navy);margin-bottom:4px;font-size:.95rem;">
                    <?= e($t['name']) ?>
                </div>
                <div style="color:var(--text-light);font-size:.78rem;min-height:38px;line-height:1.4;margin-bottom:10px;">
                    <?= e($t['description'] ?? '—') ?>
                </div>

                <!-- Aperçus -->
                <div style="display:flex;gap:4px;margin-bottom:6px;">
                    <a href="/parametrage/templates/preview?code=<?= e($t['code']) ?>&amp;doc_type=invoice&amp;format=html" target="_blank"
                       style="flex:1;text-align:center;padding:6px 4px;background:#eaf0f0;color:var(--navy);text-decoration:none;border-radius:6px;font-size:.7rem;border:1px solid #ddd;" title="Aperçu HTML rapide">
                        👁 HTML
                    </a>
                    <a href="/parametrage/templates/preview?code=<?= e($t['code']) ?>&amp;doc_type=invoice&amp;format=pdf" target="_blank"
                       style="flex:1;text-align:center;padding:6px 4px;background:#fdf3dd;color:#c98a1e;text-decoration:none;border-radius:6px;font-size:.7rem;border:1px solid #f2c14e;font-weight:600;" title="Aperçu PDF réel">
                        📄 PDF
                    </a>
                </div>
                <div style="display:flex;gap:4px;margin-bottom:8px;">
                    <a href="/parametrage/templates/preview?code=<?= e($t['code']) ?>&amp;doc_type=quote&amp;format=html" target="_blank"
                       style="flex:1;text-align:center;padding:5px 4px;background:#f4f7f7;color:#7e9094;text-decoration:none;border-radius:6px;font-size:.68rem;border:1px solid #dde6e6;" title="Aperçu HTML devis">
                        👁 Devis HTML
                    </a>
                    <a href="/parametrage/templates/preview?code=<?= e($t['code']) ?>&amp;doc_type=quote&amp;format=pdf" target="_blank"
                       style="flex:1;text-align:center;padding:5px 4px;background:#f4f7f7;color:#7e9094;text-decoration:none;border-radius:6px;font-size:.68rem;border:1px solid #dde6e6;" title="Aperçu PDF devis">
                        📄 Devis PDF
                    </a>
                </div>

                <!-- Choix par défaut -->
                <div style="display:flex;gap:6px;margin-bottom:8px;">
                    <form method="POST" action="/parametrage/templates/choose" style="flex:1;margin:0;">
                        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                        <input type="hidden" name="code" value="<?= e($t['code']) ?>">
                        <input type="hidden" name="doc_type" value="invoice">
                        <button type="submit" <?= $isInvoiceActive ? 'disabled' : '' ?>
                                style="width:100%;padding:7px;background:<?= $isInvoiceActive ? '#e6f6ef' : e($primary) ?>;color:<?= $isInvoiceActive ? '#1f9d6b' : '#fff' ?>;border:0;border-radius:6px;font-size:.74rem;font-weight:600;cursor:<?= $isInvoiceActive ? 'default' : 'pointer' ?>;">
                            <?= $isInvoiceActive ? '✓ Facture' : '→ Facture' ?>
                        </button>
                    </form>
                    <form method="POST" action="/parametrage/templates/choose" style="flex:1;margin:0;">
                        <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                        <input type="hidden" name="code" value="<?= e($t['code']) ?>">
                        <input type="hidden" name="doc_type" value="quote">
                        <button type="submit" <?= $isQuoteActive ? 'disabled' : '' ?>
                                style="width:100%;padding:7px;background:<?= $isQuoteActive ? '#e6f6ef' : e($secondary) ?>;color:<?= $isQuoteActive ? '#1f9d6b' : '#155059' ?>;border:0;border-radius:6px;font-size:.74rem;font-weight:600;cursor:<?= $isQuoteActive ? 'default' : 'pointer' ?>;">
                            <?= $isQuoteActive ? '✓ Devis' : '→ Devis' ?>
                        </button>
                    </form>
                </div>

                <!-- Actions édition -->
                <div style="display:flex;gap:6px;border-top:1px solid #eee;padding-top:8px;">
                    <?php if ($isCustom): ?>
                        <a href="/parametrage/templates/edit?id=<?= (int)$t['id'] ?>"
                           style="flex:1;text-align:center;padding:6px 4px;background:#fdf3dd;color:#c98a1e;text-decoration:none;border:1px solid #f2c14e;border-radius:6px;font-size:.72rem;font-weight:600;">
                            ✏️ Modifier
                        </a>
                        <form method="POST" action="/parametrage/templates/delete" style="margin:0;flex:0 0 auto;" data-confirm="Supprimer ce template personnalisé ?">
                            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                            <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                            <button type="submit" style="padding:6px 10px;background:#fff;color:#e0564a;border:1px solid #fce9e7;border-radius:6px;font-size:.72rem;cursor:pointer;" title="Supprimer">
                                🗑️
                            </button>
                        </form>
                    <?php else: ?>
                        <form method="POST" action="/parametrage/templates/clone" style="margin:0;width:100%;">
                            <input type="hidden" name="_token" value="<?= Csrf::token() ?>">
                            <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                            <button type="submit"
                                    style="width:100%;padding:6px 4px;background:#e6f1f9;color:#155059;border:1px solid #e6f1f9;border-radius:6px;font-size:.72rem;font-weight:600;cursor:pointer;">
                                ✨ Cloner pour personnaliser
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<div class="alert-info" style="background:#e6f1f9;border-left:4px solid #2d7fb8;padding:14px 16px;margin-top:20px;border-radius:6px;font-size:.85rem;color:#155059;">
    💡 <strong>Comment ça marche :</strong>
    <ul style="margin:6px 0 0 18px;">
        <li>Les <strong>10 modèles système</strong> (verrouillés 🔒) sont fournis par CabExpert et ne sont pas modifiables.</li>
        <li>Pour <strong>personnaliser</strong> un modèle (couleurs, mentions, conditions de paiement), cliquez sur <strong>"✨ Cloner pour personnaliser"</strong> : une copie éditable est créée.</li>
        <li>Vous pouvez ensuite la <strong>modifier</strong>, l'utiliser comme défaut pour vos factures ou devis, ou la supprimer à tout moment.</li>
        <li>Les variables <code>{ICE}</code>, <code>{RC}</code>, <code>{IF}</code>, <code>{PATENTE}</code>, <code>{CNSS}</code>, <code>{CABINET_NAME}</code> peuvent être utilisées dans les mentions légales et seront remplacées automatiquement.</li>
    </ul>
</div>
