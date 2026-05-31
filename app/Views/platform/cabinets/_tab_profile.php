<?php
/** Partial : Onglet Identité.
 *  Variables : $cabinet, $cabinetAdmin, $plan, $topUsers, $topClients, $healthData, $statusColors */
?>

<div class="cp3-grid-2">
    <!-- Colonne 1 : Identité -->
    <div class="cp3-card">
        <div class="cp3-card-head">
            <h3>📋 Informations <span class="sub">— fiche cabinet</span></h3>
        </div>
        <div class="cp3-row"><span class="lbl">ID interne</span><span class="val">#<?= (int)$cabinet['id'] ?></span></div>
        <div class="cp3-row"><span class="lbl">Nom</span><span class="val"><?= e((string)$cabinet['name']) ?></span></div>
        <div class="cp3-row"><span class="lbl">Slug</span>
            <span class="val"><code><?= e((string)$cabinet['slug']) ?></code>
                <button class="copy" onclick="navigator.clipboard.writeText('<?= e((string)$cabinet['slug']) ?>');this.textContent='✓';" title="Copier">📋</button>
            </span>
        </div>
        <div class="cp3-row"><span class="lbl">Email</span><span class="val"><?= e((string)($cabinet['email'] ?? '—')) ?></span></div>
        <?php if (!empty($cabinet['phone'])): ?>
        <div class="cp3-row"><span class="lbl">Téléphone</span><span class="val"><?= e((string)$cabinet['phone']) ?></span></div>
        <?php endif; ?>
        <?php if (!empty($cabinet['address'])): ?>
        <div class="cp3-row"><span class="lbl">Adresse</span><span class="val"><?= e((string)$cabinet['address']) ?></span></div>
        <?php endif; ?>
        <?php if (!empty($cabinet['city'])): ?>
        <div class="cp3-row"><span class="lbl">Ville</span><span class="val"><?= e((string)$cabinet['city']) ?></span></div>
        <?php endif; ?>
        <?php foreach (['ice' => 'ICE', 'if' => 'IF', 'rc' => 'RC', 'patente' => 'Patente', 'cnss' => 'CNSS'] as $k => $lbl):
            if (empty($cabinet[$k])) continue; ?>
        <div class="cp3-row"><span class="lbl"><?= e($lbl) ?></span>
            <span class="val"><code><?= e((string)$cabinet[$k]) ?></code>
                <button class="copy" onclick="navigator.clipboard.writeText('<?= e((string)$cabinet[$k]) ?>');this.textContent='✓';" title="Copier">📋</button>
            </span>
        </div>
        <?php endforeach; ?>
        <div class="cp3-row"><span class="lbl">Date d'inscription</span><span class="val"><?= e(formatDateTime($cabinet['created_at'])) ?></span></div>
        <?php if (!empty($cabinet['updated_at'])): ?>
        <div class="cp3-row"><span class="lbl">Dernière modification</span><span class="val"><?= e(formatDateTime($cabinet['updated_at'])) ?></span></div>
        <?php endif; ?>
    </div>

    <!-- Colonne 2 : Admin + résumé plan -->
    <div>
        <div class="cp3-card" style="margin-bottom:14px;">
            <div class="cp3-card-head">
                <h3>👤 Administrateur principal</h3>
            </div>
            <?php if ($cabinetAdmin):
                $admName = trim(($cabinetAdmin['first_name'] ?? '') . ' ' . ($cabinetAdmin['last_name'] ?? ''));
                $initials = '';
                if (!empty($cabinetAdmin['first_name'])) $initials .= mb_strtoupper(mb_substr((string)$cabinetAdmin['first_name'], 0, 1));
                if (!empty($cabinetAdmin['last_name'])) $initials .= mb_strtoupper(mb_substr((string)$cabinetAdmin['last_name'], 0, 1));
                if ($initials === '') $initials = mb_strtoupper(mb_substr((string)($cabinetAdmin['email'] ?? '?'), 0, 1));
                $admStatus = (string)($cabinetAdmin['status'] ?? 'active');
                $admSc = $statusColors[$admStatus] ?? $statusColors['active'];
            ?>
            <div class="cp3-user-row">
                <div class="cp3-avatar"><?= e($initials) ?></div>
                <div class="info">
                    <div class="name"><?= e($admName ?: $cabinetAdmin['email']) ?></div>
                    <div class="role"><?= e((string)($cabinetAdmin['role_label'] ?? 'Administrateur')) ?></div>
                    <div class="last">
                        Dernière connexion :
                        <?= !empty($cabinetAdmin['last_login_at']) ? e(formatDateTime($cabinetAdmin['last_login_at'])) : 'jamais' ?>
                    </div>
                </div>
                <div>
                    <span class="cp3-pill" style="background:<?= e($admSc['bg']) ?>;color:<?= e($admSc['fg']) ?>;font-size:.68rem;"><?= e($admSc['label']) ?></span>
                </div>
            </div>
            <div class="cp3-row"><span class="lbl">Email</span><span class="val"><?= e((string)$cabinetAdmin['email']) ?>
                <button class="copy" onclick="navigator.clipboard.writeText('<?= e((string)$cabinetAdmin['email']) ?>');this.textContent='✓';" title="Copier">📋</button>
            </span></div>
            <?php if (!empty($cabinetAdmin['phone'])): ?>
            <div class="cp3-row"><span class="lbl">Téléphone</span><span class="val"><?= e((string)$cabinetAdmin['phone']) ?></span></div>
            <?php endif; ?>
            <?php else: ?>
            <div class="cp3-empty"><div class="icn">👤</div><div class="ttl">Aucun administrateur</div><div class="sub">Ce cabinet n'a pas encore d'admin actif.</div></div>
            <?php endif; ?>
        </div>

        <?php if ($plan): ?>
        <div class="cp3-card">
            <div class="cp3-card-head">
                <h3>💳 Plan actuel</h3>
                <a href="/platform/cabinets/abonnement?id=<?= (int)$cabinet['id'] ?>" class="more">Détails →</a>
            </div>
            <div class="cp3-row"><span class="lbl">Plan</span><span class="val"><?= e((string)$plan['name']) ?></span></div>
            <div class="cp3-row"><span class="lbl">Tarif mensuel</span><span class="val" style="color:#1f9d6b;"><?= e(formatMoney((float)$plan['price_monthly'])) ?></span></div>
            <?php if (!empty($cabinet['subscription_ends_at'])): ?>
            <div class="cp3-row"><span class="lbl">Échéance</span><span class="val"><?= e(formatDate($cabinet['subscription_ends_at'])) ?></span></div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<div class="cp3-grid-1">
    <!-- Top utilisateurs -->
    <div class="cp3-card">
        <div class="cp3-card-head">
            <h3>👥 Top utilisateurs <span class="sub">— par dernière connexion</span></h3>
        </div>
        <?php if (empty($topUsers)): ?>
        <div class="cp3-empty"><div class="icn">👥</div><div class="ttl">Aucun utilisateur</div></div>
        <?php else: foreach ($topUsers as $u):
            $name = trim(($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? '')) ?: $u['email'];
            $ini = '';
            if (!empty($u['first_name'])) $ini .= mb_strtoupper(mb_substr((string)$u['first_name'], 0, 1));
            if (!empty($u['last_name'])) $ini .= mb_strtoupper(mb_substr((string)$u['last_name'], 0, 1));
            if ($ini === '') $ini = mb_strtoupper(mb_substr((string)($u['email'] ?? '?'), 0, 1));
        ?>
        <div class="cp3-user-row">
            <div class="cp3-avatar"><?= e($ini) ?></div>
            <div class="info">
                <div class="name"><?= e($name) ?></div>
                <div class="role"><?= e((string)($u['role_label'] ?? '—')) ?></div>
                <div class="last">
                    <?= !empty($u['last_login_at']) ? '✓ ' . e(formatDateTime($u['last_login_at'])) : '◯ Jamais connecté' ?>
                </div>
            </div>
            <div class="stat-mini"><?= (int)($u['actions_30d'] ?? 0) ?> actions<br><span style="color:#9aa9ab;font-weight:500;">sur 30j</span></div>
        </div>
        <?php endforeach; endif; ?>
    </div>

    <!-- Top clients -->
    <div class="cp3-card">
        <div class="cp3-card-head">
            <h3>🏢 Top clients <span class="sub">— par chiffre d'affaires</span></h3>
        </div>
        <?php if (empty($topClients)): ?>
        <div class="cp3-empty"><div class="icn">🏢</div><div class="ttl">Aucun client</div><div class="sub">Ce cabinet n'a pas encore de clients.</div></div>
        <?php else: foreach ($topClients as $cl):
            $clName = (string)($cl['name'] ?? '—');
            $clIni = mb_strtoupper(mb_substr($clName, 0, 2));
        ?>
        <div class="cp3-user-row">
            <div class="cp3-avatar" style="background:linear-gradient(135deg,#9a78e0 0%,#7a5bd6 100%);"><?= e($clIni) ?></div>
            <div class="info">
                <div class="name"><?= e($clName) ?></div>
                <?php if (!empty($cl['email'])): ?>
                <div class="role"><?= e((string)$cl['email']) ?></div>
                <?php endif; ?>
                <?php if ((int)($cl['nb_invoices'] ?? 0) > 0): ?>
                <div class="last">📑 <?= (int)$cl['nb_invoices'] ?> facture(s)</div>
                <?php endif; ?>
            </div>
            <?php if ((float)($cl['total_ca'] ?? 0) > 0): ?>
            <div class="stat-mini" style="color:#1f9d6b;"><?= e(formatMoney((float)$cl['total_ca'])) ?><br><span style="color:#9aa9ab;font-weight:500;">CA total</span></div>
            <?php endif; ?>
        </div>
        <?php endforeach; endif; ?>
    </div>
</div>

<!-- Mini santé en bas -->
<?php if ($healthData): ?>
<div class="cp3-card">
    <div class="cp3-card-head">
        <h3>🩺 Santé du cabinet <span class="sub">— vue rapide</span></h3>
        <a href="/platform/cabinets/sante?id=<?= (int)$cabinet['id'] ?>" class="more">Voir le détail →</a>
    </div>
    <div class="cp3-health-main">
        <div class="cp3-health-circle <?= e((string)$healthData['global']['level']) ?>">
            <span class="num"><?= (int)$healthData['global']['score'] ?></span>
            <span class="lbl">/100</span>
        </div>
        <div class="cp3-subscores">
            <?php foreach ($healthData['breakdown'] as $sub):
                $lvl = $sub['score'] >= 75 ? 'good' : ($sub['score'] >= 50 ? 'warning' : 'bad');
            ?>
            <div class="cp3-subscore <?= e($lvl) ?>">
                <span class="icn"><?= e($sub['icon']) ?></span>
                <div class="meta">
                    <div class="meta-top">
                        <span class="lbl"><?= e($sub['label']) ?> <span class="weight">(<?= (int)$sub['weight'] ?>%)</span></span>
                        <span class="pct"><?= (int)$sub['score'] ?>/100</span>
                    </div>
                    <div class="bar"><div class="fill" style="width:<?= (int)$sub['score'] ?>%;"></div></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endif; ?>
