<?php
/**
 * Timeline d'activité du client (Lot 2 — design enrichi + filtres).
 * Variables disponibles : $client, $timelineEvents, $timelineGroupedEvents, $timelineStats, $since
 */
$totalEvents = count($timelineEvents ?? []);
$periodLabels = [
    '-1 month'  => '1 mois',
    '-3 months' => '3 mois',
    '-6 months' => '6 mois',
    '-12 months'=> '12 mois',
    '-3 years'  => '3 ans',
    '-10 years' => 'tout l\'historique',
];
$currentSince = $since ?? '-3 months';

// Configuration des types d'événements pour les filtres
$typesConfig = [
    'invoice'    => ['label' => 'Factures',   'icon' => '💰', 'color' => '#2d7fb8'],
    'payment'    => ['label' => 'Paiements',  'icon' => '💸', 'color' => '#1f9d6b'],
    'document'   => ['label' => 'Documents',  'icon' => '📄', 'color' => '#7a5bd6'],
    'email'      => ['label' => 'Emails',     'icon' => '📧', 'color' => '#22808f'],
    'dossier'    => ['label' => 'Dossiers',   'icon' => '📁', 'color' => '#e0a82e'],
    'production' => ['label' => 'Production', 'icon' => '⚙️', 'color' => '#1f9d6b'],
];

// Compter par type pour les badges sidebar
$countByType = ['invoice' => 0, 'payment' => 0, 'document' => 0, 'email' => 0, 'dossier' => 0, 'production' => 0];
foreach (($timelineEvents ?? []) as $e) {
    $t = $e['type'] ?? '';
    if (isset($countByType[$t])) $countByType[$t]++;
}
?>

<!-- En-tête timeline -->
<div style="background:#fff;border-radius:10px;padding:18px 22px;box-shadow:0 2px 6px rgba(0,0,0,.06);margin-bottom:18px;">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:14px;">
        <div>
            <h2 style="margin:0 0 4px;color:var(--navy);font-size:1.1rem;">
                📅 Activité du client
            </h2>
            <p style="margin:0;color:#666;font-size:.85rem;" id="timelineCounter">
                <span id="visibleCount"><?= $totalEvents ?></span> événement<?= $totalEvents > 1 ? 's' : '' ?>
                <span id="totalSuffix">sur les <?= e($periodLabels[$currentSince] ?? '3 mois') ?> derniers</span>
            </p>
        </div>

        <!-- Sélecteur de période + Export PDF -->
        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
            <form method="GET" action="/clients/show" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin:0;">
                <input type="hidden" name="id" value="<?= (int)$client['id'] ?>">
                <input type="hidden" name="tab" value="activity">
                <label style="font-size:.82rem;color:#666;">Période :</label>
                <select name="since" onchange="this.form.submit()" style="padding:7px 10px;border:1px solid #ddd;border-radius:6px;font-size:.85rem;background:#fff;">
                    <option value="-1 month"   <?= $currentSince === '-1 month'   ? 'selected' : '' ?>>1 mois</option>
                    <option value="-3 months"  <?= $currentSince === '-3 months'  ? 'selected' : '' ?>>3 mois</option>
                    <option value="-6 months"  <?= $currentSince === '-6 months'  ? 'selected' : '' ?>>6 mois</option>
                    <option value="-12 months" <?= $currentSince === '-12 months' ? 'selected' : '' ?>>12 mois</option>
                    <option value="-3 years"   <?= $currentSince === '-3 years'   ? 'selected' : '' ?>>3 ans</option>
                    <option value="-10 years"  <?= $currentSince === '-10 years'  ? 'selected' : '' ?>>Tout</option>
                </select>
            </form>

            <?php if ($totalEvents > 0): ?>
            <a href="/clients/timeline-export-pdf?id=<?= (int)$client['id'] ?>&since=<?= urlencode($currentSince) ?>"
               style="padding:7px 14px;background:linear-gradient(135deg,#e0564a 0%,#e0564a 100%);color:#fff;text-decoration:none;border-radius:6px;font-size:.82rem;font-weight:600;display:inline-flex;align-items:center;gap:5px;">
                📄 Export PDF
            </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if ($totalEvents === 0): ?>
<!-- État vide -->
<div style="background:#fff;border-radius:10px;padding:50px 24px;box-shadow:0 2px 6px rgba(0,0,0,.06);text-align:center;color:#888;">
    <div style="font-size:3.5rem;margin-bottom:12px;">📭</div>
    <h3 style="margin:0 0 6px;color:#5a6b6e;">Aucune activité sur cette période</h3>
    <p style="margin:0;font-size:.88rem;">
        Essaie d'élargir la période avec le sélecteur ci-dessus.
    </p>
</div>

<?php else: ?>
<!-- Layout 2 colonnes : sidebar filtres + timeline -->
<div style="display:grid;grid-template-columns:240px 1fr;gap:18px;align-items:flex-start;">

    <!-- ============================================================ -->
    <!-- SIDEBAR — Filtres -->
    <!-- ============================================================ -->
    <div style="background:#fff;border-radius:10px;padding:16px;box-shadow:0 2px 6px rgba(0,0,0,.06);position:sticky;top:18px;">
        <h3 style="margin:0 0 12px;color:var(--navy);font-size:.95rem;font-weight:700;">🎛 Filtres</h3>

        <!-- Recherche texte -->
        <div style="margin-bottom:14px;">
            <input type="text" id="timelineSearch" placeholder="🔍 Rechercher..."
                   style="width:100%;padding:8px 12px;border:1px solid #ddd;border-radius:6px;font-size:.84rem;box-sizing:border-box;">
        </div>

        <!-- Boutons Tout/Rien -->
        <div style="display:flex;gap:6px;margin-bottom:12px;">
            <button type="button" onclick="toggleAllFilters(true)" style="flex:1;padding:5px 8px;background:#eaf0f0;border:0;border-radius:6px;font-size:.74rem;cursor:pointer;color:#5a6b6e;font-weight:600;">✓ Tout</button>
            <button type="button" onclick="toggleAllFilters(false)" style="flex:1;padding:5px 8px;background:#eaf0f0;border:0;border-radius:6px;font-size:.74rem;cursor:pointer;color:#5a6b6e;font-weight:600;">✗ Rien</button>
        </div>

        <!-- Checkboxes par type -->
        <div style="display:flex;flex-direction:column;gap:8px;">
            <?php foreach ($typesConfig as $typeKey => $cfg):
                $count = $countByType[$typeKey] ?? 0;
                if ($count === 0) continue; // ne montre pas les types sans événements
            ?>
            <label style="display:flex;align-items:center;gap:8px;padding:7px 10px;border-radius:6px;background:#f4f7f7;cursor:pointer;border:1px solid transparent;transition:all .1s;"
                   onmouseover="this.style.borderColor='<?= $cfg['color'] ?>40';"
                   onmouseout="this.style.borderColor='transparent';">
                <input type="checkbox" class="timeline-filter" data-type="<?= e($typeKey) ?>" checked
                       style="width:15px;height:15px;cursor:pointer;accent-color:<?= e($cfg['color']) ?>;flex-shrink:0;">
                <span style="font-size:1rem;flex-shrink:0;"><?= $cfg['icon'] ?></span>
                <span style="flex:1;font-size:.84rem;color:var(--navy);font-weight:500;"><?= e($cfg['label']) ?></span>
                <span style="background:<?= e($cfg['color']) ?>15;color:<?= e($cfg['color']) ?>;padding:2px 7px;border-radius:10px;font-size:.7rem;font-weight:700;">
                    <?= $count ?>
                </span>
            </label>
            <?php endforeach; ?>
        </div>

        <!-- Aucun résultat (caché par défaut) -->
        <div id="noFiltersHint" style="display:none;margin-top:14px;padding:10px;background:#fdf3dd;border-left:3px solid #e0a82e;border-radius:6px;font-size:.78rem;color:#c98a1e;">
            ⚠️ Aucun filtre actif. Coche au moins un type pour voir les événements.
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- TIMELINE -->
    <!-- ============================================================ -->
    <div style="background:#fff;border-radius:10px;padding:22px 24px;box-shadow:0 2px 6px rgba(0,0,0,.06);">

        <!-- Aucun résultat (recherche/filtre) -->
        <div id="noResults" style="display:none;padding:40px 20px;text-align:center;color:#888;">
            <div style="font-size:2.5rem;margin-bottom:8px;">🔍</div>
            <p style="margin:0;font-size:.9rem;">Aucun événement ne correspond à tes critères.</p>
        </div>

        <!-- Liste des jours -->
        <div id="timelineContent">
        <?php
        // Réutilisation du fragment partagé
        $grouped = $timelineGroupedEvents ?? [];
        include APP_PATH . '/Views/clients/_timeline_events.php';
        ?>
        </div>

        <!-- Bouton "Charger plus" -->
        <?php
        $oldestDate = !empty($timelineEvents) ? end($timelineEvents)['date'] : null;
        ?>
        <?php if ($oldestDate && $totalEvents >= 50): ?>
        <div id="loadMoreContainer" style="text-align:center;margin-top:20px;padding-top:18px;border-top:1px dashed #dde6e6;">
            <button type="button" id="loadMoreBtn"
                    data-client-id="<?= (int)$client['id'] ?>"
                    data-oldest="<?= e($oldestDate) ?>"
                    style="padding:10px 22px;background:linear-gradient(135deg,#155059 0%,#155059 100%);color:#fff;border:0;border-radius:6px;font-size:.88rem;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:8px;">
                📜 Charger 50 événements antérieurs
            </button>
            <div id="loadMoreSpinner" style="display:none;color:#666;font-size:.82rem;margin-top:8px;">⏳ Chargement en cours...</div>
            <div id="loadMoreEnd" style="display:none;color:#9aa9ab;font-size:.82rem;font-style:italic;margin-top:8px;">✓ Tous les événements ont été chargés.</div>
        </div>
        <?php endif; ?>
    </div>

</div>

<!-- Mobile responsive : sidebar passe au-dessus de la timeline -->
<style>
@media (max-width: 768px) {
    [data-timeline-grid] { grid-template-columns: 1fr !important; }
}
</style>

<script>
(function() {
    'use strict';

    const filters = document.querySelectorAll('.timeline-filter');
    const events = document.querySelectorAll('.timeline-event');
    const days = document.querySelectorAll('.timeline-day');
    const searchInput = document.getElementById('timelineSearch');
    const noResults = document.getElementById('noResults');
    const noFiltersHint = document.getElementById('noFiltersHint');
    const visibleCountEl = document.getElementById('visibleCount');
    const totalSuffix = document.getElementById('totalSuffix');
    const totalEvents = <?= (int)$totalEvents ?>;

    function applyFilters() {
        // Récupère les types actifs
        const activeTypes = Array.from(filters)
            .filter(f => f.checked)
            .map(f => f.dataset.type);

        const searchTerm = (searchInput.value || '').toLowerCase().trim();
        let visibleCount = 0;

        events.forEach(ev => {
            const matchType = activeTypes.includes(ev.dataset.type);
            const matchSearch = searchTerm === '' || (ev.dataset.search || '').includes(searchTerm);
            const visible = matchType && matchSearch;

            ev.style.display = visible ? '' : 'none';
            if (visible) visibleCount++;
        });

        // Cache les jours qui n'ont aucun événement visible
        days.forEach(day => {
            const visibleEvents = day.querySelectorAll('.timeline-event:not([style*="display: none"])');
            const dayCounter = day.querySelector('.day-counter');
            day.style.display = visibleEvents.length === 0 ? 'none' : '';
            if (dayCounter && visibleEvents.length > 0) {
                dayCounter.textContent = visibleEvents.length + ' événement' + (visibleEvents.length > 1 ? 's' : '');
            }
        });

        // Affiche/cache "no results"
        if (visibleCount === 0) {
            noResults.style.display = 'block';
        } else {
            noResults.style.display = 'none';
        }

        // Affiche/cache "no filters"
        const anyFilterActive = activeTypes.length > 0;
        noFiltersHint.style.display = anyFilterActive ? 'none' : 'block';

        // Met à jour le compteur
        visibleCountEl.textContent = visibleCount;
        if (visibleCount === totalEvents) {
            totalSuffix.style.display = '';
            totalSuffix.textContent = totalEvents === 1 ? 'au total' : 'au total';
        } else {
            totalSuffix.textContent = 'affiché' + (visibleCount > 1 ? 's' : '') + ' sur ' + totalEvents;
        }
    }

    // Listeners
    filters.forEach(f => f.addEventListener('change', applyFilters));
    if (searchInput) {
        let debounceTimer;
        searchInput.addEventListener('input', function() {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(applyFilters, 150);
        });
    }

    // Tout / Rien
    window.toggleAllFilters = function(checked) {
        filters.forEach(f => f.checked = checked);
        applyFilters();
    };

    // ============================================================
    // LOT 3 — Bouton "Charger plus" (lazy loading AJAX)
    // ============================================================
    const loadMoreBtn = document.getElementById('loadMoreBtn');
    const loadMoreSpinner = document.getElementById('loadMoreSpinner');
    const loadMoreEnd = document.getElementById('loadMoreEnd');
    const loadMoreContainer = document.getElementById('loadMoreContainer');
    const timelineContent = document.getElementById('timelineContent');

    if (loadMoreBtn) {
        loadMoreBtn.addEventListener('click', async function() {
            const clientId = this.dataset.clientId;
            let oldest = this.dataset.oldest;

            // Mode loading
            loadMoreBtn.style.display = 'none';
            loadMoreSpinner.style.display = 'block';

            try {
                const url = '/clients/timeline-load-more?id=' + encodeURIComponent(clientId)
                          + '&before=' + encodeURIComponent(oldest)
                          + '&limit=50';
                const resp = await fetch(url, {
                    method: 'GET',
                    credentials: 'same-origin',
                    headers: { 'Accept': 'application/json' }
                });

                if (!resp.ok) {
                    throw new Error('HTTP ' + resp.status);
                }

                const data = await resp.json();

                if (!data.ok) {
                    throw new Error(data.error || 'Erreur inconnue');
                }

                if (data.count === 0) {
                    // Plus rien à charger
                    loadMoreSpinner.style.display = 'none';
                    loadMoreEnd.style.display = 'block';
                    return;
                }

                // Fusion intelligente : si le 1er jour ajouté correspond au dernier jour existant,
                // on fusionne au lieu de créer un doublon
                const tempDiv = document.createElement('div');
                tempDiv.innerHTML = data.html;
                const newDays = tempDiv.querySelectorAll('.timeline-day');

                newDays.forEach(newDay => {
                    const dayLabel = newDay.dataset.day;
                    // Cherche un jour existant avec le même label (peu probable mais possible)
                    const existingDay = timelineContent.querySelector(
                        '.timeline-day[data-day="' + CSS.escape(dayLabel) + '"]'
                    );
                    if (existingDay) {
                        // Fusion : prendre les events du nouveau et les ajouter à la fin du jour existant
                        const eventsContainer = existingDay.querySelector('div[style*="border-left"]');
                        const newEventsContainer = newDay.querySelector('div[style*="border-left"]');
                        if (eventsContainer && newEventsContainer) {
                            while (newEventsContainer.firstChild) {
                                eventsContainer.appendChild(newEventsContainer.firstChild);
                            }
                            // MAJ compteur
                            const counter = existingDay.querySelector('.day-counter');
                            const totalEvts = existingDay.querySelectorAll('.timeline-event').length;
                            if (counter) counter.textContent = totalEvts + ' événement' + (totalEvts > 1 ? 's' : '');
                        }
                    } else {
                        timelineContent.appendChild(newDay);
                    }
                });

                // MAJ pour le prochain "Load more"
                if (data.has_more && data.oldest_date) {
                    loadMoreBtn.dataset.oldest = data.oldest_date;
                    loadMoreBtn.style.display = '';
                    loadMoreSpinner.style.display = 'none';
                } else {
                    // Plus rien à charger
                    loadMoreSpinner.style.display = 'none';
                    loadMoreEnd.style.display = 'block';
                }

                // Re-applique les filtres aux nouveaux événements
                // (refresh les NodeLists)
                setTimeout(function() {
                    const newFilters = document.querySelectorAll('.timeline-filter');
                    const allEvents = document.querySelectorAll('.timeline-event');
                    const allDays = document.querySelectorAll('.timeline-day');
                    const activeTypes = Array.from(newFilters).filter(f => f.checked).map(f => f.dataset.type);
                    const search = (searchInput.value || '').toLowerCase().trim();

                    allEvents.forEach(ev => {
                        const matchType = activeTypes.includes(ev.dataset.type);
                        const matchSearch = search === '' || (ev.dataset.search || '').includes(search);
                        ev.style.display = (matchType && matchSearch) ? '' : 'none';
                    });

                    // MAJ visibilité des jours et compteur global
                    let totalVisible = 0;
                    allDays.forEach(day => {
                        const visEvts = day.querySelectorAll('.timeline-event:not([style*="display: none"])');
                        day.style.display = visEvts.length === 0 ? 'none' : '';
                        totalVisible += visEvts.length;
                        const dayCounter = day.querySelector('.day-counter');
                        if (dayCounter && visEvts.length > 0) {
                            dayCounter.textContent = visEvts.length + ' événement' + (visEvts.length > 1 ? 's' : '');
                        }
                    });

                    // MAJ compteur global
                    const newTotal = allEvents.length;
                    if (visibleCountEl) visibleCountEl.textContent = totalVisible;
                    if (totalSuffix) totalSuffix.textContent = 'affiché' + (totalVisible > 1 ? 's' : '') + ' sur ' + newTotal;
                }, 50);

            } catch (err) {
                loadMoreSpinner.style.display = 'none';
                loadMoreBtn.style.display = '';
                alert('❌ Erreur lors du chargement : ' + err.message);
                console.error('Timeline load-more error:', err);
            }
        });
    }
})();
</script>

<?php endif; ?>
