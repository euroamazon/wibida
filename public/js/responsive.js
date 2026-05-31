/**
 * CabExpert — responsive.js
 *
 * Convertit AUTOMATIQUEMENT tous les tableaux en cards mobile-friendly
 * en ajoutant des attributs data-label aux <td> à partir des <th>.
 *
 * Aucune modification HTML nécessaire dans les vues.
 */
(function() {
    'use strict';

    /**
     * Pour chaque <table> dans .content :
     * - Lit les textes des <th> du <thead>
     * - Ajoute un data-label="<header>" à chaque <td> correspondant
     */
    function autoLabelTables() {
        const tables = document.querySelectorAll('.content table, table.auto-card');

        tables.forEach(function(table) {
            // Trouver les headers
            const headers = [];
            const ths = table.querySelectorAll('thead th');
            if (ths.length === 0) return; // pas de thead = pas de transformation

            ths.forEach(function(th) {
                // Récupérer le texte du header (sans icônes complexes)
                const text = th.textContent.trim().replace(/\s+/g, ' ');
                headers.push(text || '');
            });

            // Pour chaque ligne du tbody, ajouter data-label aux td
            const rows = table.querySelectorAll('tbody tr');
            rows.forEach(function(row) {
                const cells = row.querySelectorAll('td');
                cells.forEach(function(cell, idx) {
                    if (headers[idx] && !cell.hasAttribute('data-label')) {
                        cell.setAttribute('data-label', headers[idx]);
                    }
                });
            });
        });
    }

    /**
     * Init au chargement et après ajax (MutationObserver)
     */
    function init() {
        autoLabelTables();

        // Observer les changements DOM pour les tableaux ajoutés dynamiquement (AJAX)
        const observer = new MutationObserver(function(mutations) {
            for (const mutation of mutations) {
                if (mutation.addedNodes.length > 0) {
                    // Si un <table> a été ajouté ou modifié, re-labelliser
                    let needRelabel = false;
                    mutation.addedNodes.forEach(function(node) {
                        if (node.nodeType === 1 && (node.tagName === 'TABLE' || node.querySelector?.('table'))) {
                            needRelabel = true;
                        }
                    });
                    if (needRelabel) {
                        autoLabelTables();
                        break;
                    }
                }
            }
        });

        const content = document.querySelector('.content');
        if (content) {
            observer.observe(content, { childList: true, subtree: true });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();


/**
 * Pull-to-refresh natif sur listes (optionnel, non bloquant)
 */
(function() {
    'use strict';
    let startY = 0;
    let pulling = false;
    const threshold = 80;

    document.addEventListener('touchstart', function(e) {
        if (window.scrollY === 0) {
            startY = e.touches[0].clientY;
            pulling = true;
        }
    }, {passive: true});

    document.addEventListener('touchmove', function(e) {
        if (!pulling) return;
        const dy = e.touches[0].clientY - startY;
        if (dy > threshold && window.scrollY === 0) {
            // Visual feedback could go here (we keep it minimal)
            pulling = false;
        }
    }, {passive: true});

    document.addEventListener('touchend', function() {
        pulling = false;
    }, {passive: true});
})();
