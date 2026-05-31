/**
 * CabExpert Platform v4 - Main JavaScript
 */

document.addEventListener('DOMContentLoaded', function() {
    initToasts();
    initModals();
    initSidebar();
    initTableFilters();
    initDeleteConfirm();
    initTabs();
});

/* ---- TOASTS ---- */
function showToast(message, type = 'success') {
    let container = document.querySelector('.toast-container');
    if (!container) {
        container = document.createElement('div');
        container.className = 'toast-container';
        document.body.appendChild(container);
    }
    const icons = { success: '✓', error: '✕', warning: '⚠', info: 'ℹ' };
    const toast = document.createElement('div');
    toast.className = 'toast ' + type;
    toast.innerHTML = '<span>' + (icons[type] || '') + '</span> ' + message;
    container.appendChild(toast);
    setTimeout(() => { toast.style.opacity = '0'; setTimeout(() => toast.remove(), 300); }, 4000);
}

function initToasts() {
    const flashEl = document.getElementById('flash-data');
    if (flashEl) {
        showToast(flashEl.dataset.message, flashEl.dataset.type);
    }
}

/* ---- MODALS ---- */
function openModal(id) {
    const m = document.getElementById(id);
    if (m) m.classList.add('show');
}

function closeModal(id) {
    const m = document.getElementById(id);
    if (m) m.classList.remove('show');
}

function initModals() {
    document.querySelectorAll('.moverlay').forEach(overlay => {
        overlay.addEventListener('click', function(e) {
            if (e.target === this) this.classList.remove('show');
        });
    });
    document.querySelectorAll('[data-modal]').forEach(btn => {
        btn.addEventListener('click', function() { openModal(this.dataset.modal); });
    });
    document.querySelectorAll('.modal .close, [data-close-modal]').forEach(btn => {
        btn.addEventListener('click', function() {
            this.closest('.moverlay').classList.remove('show');
        });
    });
}

/* ---- SIDEBAR ---- */
function initSidebar() {
    const toggle = document.querySelector('.sidebar-toggle');
    const sidebar = document.querySelector('.sidebar');
    if (toggle && sidebar) {
        toggle.addEventListener('click', () => sidebar.classList.toggle('open'));
        document.addEventListener('click', (e) => {
            if (sidebar.classList.contains('open') && !sidebar.contains(e.target) && e.target !== toggle) {
                sidebar.classList.remove('open');
            }
        });
    }
}

/* ---- TABLE FILTERS ---- */
function initTableFilters() {
    document.querySelectorAll('[data-filter-table]').forEach(input => {
        input.addEventListener('input', function() {
            const tableId = this.dataset.filterTable;
            const table = document.getElementById(tableId);
            if (!table) return;
            const term = this.value.toLowerCase();
            table.querySelectorAll('tbody tr').forEach(row => {
                row.style.display = row.textContent.toLowerCase().includes(term) ? '' : 'none';
            });
        });
    });
}

/* ---- DELETE CONFIRM ---- */
function initDeleteConfirm() {
    document.querySelectorAll('form[data-confirm]').forEach(form => {
        form.addEventListener('submit', function(e) {
            if (!confirm(this.dataset.confirm || 'Êtes-vous sûr de vouloir supprimer cet élément ?')) {
                e.preventDefault();
            }
        });
    });
}

/* ---- TABS ---- */
function initTabs() {
    document.querySelectorAll('.tabs .tab').forEach(tab => {
        tab.addEventListener('click', function() {
            const tabGroup = this.closest('.tabs');
            const contentGroup = this.dataset.tabGroup;
            tabGroup.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
            this.classList.add('active');
            const target = this.dataset.tab;
            document.querySelectorAll('.tab-content[data-tab-group="' + contentGroup + '"]').forEach(c => {
                c.classList.toggle('active', c.dataset.tabId === target);
            });
        });
    });
}

/* ---- AJAX FORM SUBMIT ---- */
function submitForm(form, callback) {
    const formData = new FormData(form);
    fetch(form.action, {
        method: 'POST',
        body: formData,
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            showToast(data.message || 'Opération réussie', 'success');
            if (callback) callback(data);
            else location.reload();
        } else {
            showToast(data.error || 'Une erreur est survenue', 'error');
        }
    })
    .catch(() => showToast('Erreur de connexion', 'error'));
}

/* ---- TIMESHEET TIMER ---- */
let timerInterval = null;
let timerSeconds = 0;

function startTimer() {
    const display = document.getElementById('timer-display');
    if (!display) return;

    fetch('/timesheet/timer-start', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
        body: '_token=' + encodeURIComponent(document.querySelector('meta[name="csrf-token"]').content)
    }).then(r => r.json()).then(data => {
        if (data.success) {
            timerSeconds = 0;
            timerInterval = setInterval(() => {
                timerSeconds++;
                const h = Math.floor(timerSeconds / 3600);
                const m = Math.floor((timerSeconds % 3600) / 60);
                const s = timerSeconds % 60;
                display.textContent = String(h).padStart(2,'0') + ':' + String(m).padStart(2,'0') + ':' + String(s).padStart(2,'0');
            }, 1000);
            document.getElementById('timer-btn-start').style.display = 'none';
            document.getElementById('timer-btn-stop').style.display = 'inline-flex';
        }
    });
}

function stopTimer() {
    clearInterval(timerInterval);
    fetch('/timesheet/timer-stop', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
        body: '_token=' + encodeURIComponent(document.querySelector('meta[name="csrf-token"]').content)
    }).then(r => r.json()).then(data => {
        if (data.success) {
            showToast('Temps enregistré: ' + data.hours + 'h', 'success');
            location.reload();
        }
    });
    document.getElementById('timer-btn-start').style.display = 'inline-flex';
    document.getElementById('timer-btn-stop').style.display = 'none';
}

/* ---- SEARCH ---- */
function globalSearch() {
    const term = document.getElementById('global-search').value.trim();
    if (term.length >= 2) {
        window.location.href = '/search?q=' + encodeURIComponent(term);
    }
}

/* ---- CALENDAR NAVIGATION ---- */
function calNav(direction) {
    const params = new URLSearchParams(window.location.search);
    let month = parseInt(params.get('month') || new Date().getMonth() + 1);
    let year = parseInt(params.get('year') || new Date().getFullYear());
    month += direction;
    if (month > 12) { month = 1; year++; }
    if (month < 1) { month = 12; year--; }
    window.location.href = '/calendrier?month=' + month + '&year=' + year;
}

/* ---- EXPORT CSV ---- */
function exportTableCSV(tableId, filename) {
    const table = document.getElementById(tableId);
    if (!table) return;
    let csv = [];
    table.querySelectorAll('tr').forEach(row => {
        let cols = [];
        row.querySelectorAll('th, td').forEach(col => {
            cols.push('"' + col.textContent.trim().replace(/"/g, '""') + '"');
        });
        csv.push(cols.join(';'));
    });
    const blob = new Blob(['\ufeff' + csv.join('\n')], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = filename || 'export.csv';
    link.click();
}
/* ==========================================================================
 * AUTOCOMPLETE SEARCH — à ajouter à la fin de public/js/app.js
 * ==========================================================================
 * Ce code active un dropdown d'autocomplete en temps réel sur
 * #global-search (barre de recherche de la topbar).
 * Debounced à 250ms, appelle /search/autocomplete.
 */
(function() {
    const input = document.getElementById('global-search');
    if (!input) return;

    // Wrapper pour positionner le dropdown
    const wrap = document.createElement('div');
    wrap.style.position = 'relative';
    wrap.style.display = 'inline-block';
    input.parentNode.insertBefore(wrap, input);
    wrap.appendChild(input);

    // Dropdown
    const dropdown = document.createElement('div');
    dropdown.className = 'search-autocomplete';
    dropdown.style.cssText = `
        position: absolute;
        top: calc(100% + 4px);
        left: 0;
        right: 0;
        min-width: 400px;
        max-width: 500px;
        background: #fff;
        border: 1px solid var(--border, #e5e5e5);
        border-radius: 8px;
        box-shadow: 0 8px 24px rgba(0,0,0,.12);
        max-height: 480px;
        overflow-y: auto;
        z-index: 9999;
        display: none;
    `;
    wrap.appendChild(dropdown);

    let debounceTimer = null;
    let lastQuery = '';

    function hideDropdown() {
        dropdown.style.display = 'none';
    }
    function showDropdown() {
        dropdown.style.display = 'block';
    }

    function renderEmpty(query) {
        dropdown.innerHTML = `
            <div style="padding:20px;text-align:center;color:#888;font-size:.85rem;">
                Aucun résultat pour « ${escapeHtml(query)} »
            </div>
            <div style="padding:8px 12px;border-top:1px solid #eee;background:#fafafa;text-align:center;">
                <a href="/search?q=${encodeURIComponent(query)}" style="font-size:.8rem;color:var(--navy);">
                    Voir la page de recherche complète →
                </a>
            </div>
        `;
    }

    function renderResults(results, query) {
        if (!results.length) {
            renderEmpty(query);
            return;
        }

        let html = '';
        let lastType = null;
        results.forEach(r => {
            if (r.type !== lastType) {
                if (lastType !== null) html += '</div>';
                html += `<div style="padding:6px 12px;background:#f7f7f7;font-size:.72rem;text-transform:uppercase;color:#888;font-weight:600;letter-spacing:.5px;">
                           ${r.icon} ${escapeHtml(r.type_label)}
                         </div><div>`;
                lastType = r.type;
            }
            html += `
                <a href="${escapeHtml(r.url)}" style="display:block;padding:10px 14px;border-bottom:1px solid #f0f0f0;text-decoration:none;color:#222;">
                    <div style="font-weight:600;font-size:.88rem;">${escapeHtml(r.title)}</div>
                    ${r.subtitle ? `<div style="font-size:.75rem;color:#888;margin-top:2px;">${escapeHtml(r.subtitle)}</div>` : ''}
                </a>
            `;
        });
        html += '</div>';
        html += `
            <div style="padding:8px 12px;border-top:1px solid #eee;background:#fafafa;text-align:center;">
                <a href="/search?q=${encodeURIComponent(query)}" style="font-size:.78rem;color:var(--navy);">
                    Voir tous les résultats →
                </a>
            </div>
        `;
        dropdown.innerHTML = html;
    }

    function escapeHtml(s) {
        return String(s).replace(/[&<>"']/g, c => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        }[c]));
    }

    function doSearch(query) {
        if (query === lastQuery) return;
        lastQuery = query;

        if (query.length < 2) {
            hideDropdown();
            return;
        }

        fetch('/search/autocomplete?q=' + encodeURIComponent(query), {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.json())
        .then(data => {
            if (data.query !== input.value.trim()) return; // obsolète
            renderResults(data.results || [], query);
            showDropdown();
        })
        .catch(() => {
            hideDropdown();
        });
    }

    input.addEventListener('input', function() {
        clearTimeout(debounceTimer);
        const query = this.value.trim();
        if (query.length < 2) {
            hideDropdown();
            return;
        }
        debounceTimer = setTimeout(() => doSearch(query), 250);
    });

    input.addEventListener('focus', function() {
        if (this.value.trim().length >= 2 && dropdown.innerHTML) {
            showDropdown();
        }
    });

    // Fermer en cliquant en dehors
    document.addEventListener('click', function(e) {
        if (!wrap.contains(e.target)) hideDropdown();
    });

    // Échap pour fermer
    input.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            hideDropdown();
            this.blur();
        }
    });
})();

