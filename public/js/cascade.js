/**
 * CabExpert — Cascading dropdowns (filtres en cascade).
 *
 * Helper générique pour les dropdowns dépendants. Tu déclares la dépendance
 * en HTML, ce script gère tout (AJAX + repopulation + état initial).
 *
 * USAGE :
 *
 *   <select name="client_id" id="select-client">
 *       <option value="">— Sélectionner —</option>
 *       <option value="5">SARL Exemple</option>
 *       <option value="7">Atlas Trading</option>
 *   </select>
 *
 *   <select name="dossier_id"
 *           data-cascade-parent="select-client"
 *           data-cascade-relation="clients_dossiers"
 *           data-cascade-placeholder="— Choisir un client d'abord —"
 *           data-cascade-current="42"           [optionnel : pour mode édition]>
 *   </select>
 *
 * COMPORTEMENT :
 *   - Au load : si parent a une valeur → charge les enfants → si data-cascade-current, le pré-sélectionne
 *   - À chaque change du parent : reset le child → fetch /api/cascade → repopule
 *   - data-cascade-allow-empty="1" → affiche aussi "— Aucun —" en première option
 *   - data-cascade-on-change="myFn" → callback JS après chargement
 */
(function () {
    'use strict';

    const ENDPOINT = '/api/cascade';

    /**
     * Initialise tous les dropdowns en cascade trouvés dans le DOM.
     */
    function initCascadeDropdowns(root = document) {
        const childSelects = root.querySelectorAll('select[data-cascade-parent]');
        childSelects.forEach(setupChild);
    }

    function setupChild(childSelect) {
        const parentId = childSelect.dataset.cascadeParent;
        const relation = childSelect.dataset.cascadeRelation;
        const placeholder = childSelect.dataset.cascadePlaceholder || '— Sélectionner —';
        const allowEmpty = childSelect.dataset.cascadeAllowEmpty === '1';
        const emptyLabel = childSelect.dataset.cascadeEmptyLabel || '— Aucun —';
        const currentValue = childSelect.dataset.cascadeCurrent || '';
        const onChangeFn = childSelect.dataset.cascadeOnChange || '';

        if (!parentId || !relation) {
            console.warn('[cascade] data-cascade-parent ou data-cascade-relation manquant', childSelect);
            return;
        }

        const parent = document.getElementById(parentId);
        if (!parent) {
            console.warn('[cascade] Parent introuvable: ' + parentId);
            return;
        }

        // Marquer comme initialisé pour éviter double-init
        if (childSelect.dataset.cascadeInit === '1') return;
        childSelect.dataset.cascadeInit = '1';

        // Setup l'écouteur sur le parent
        parent.addEventListener('change', function () {
            loadChild(childSelect, parent.value, relation, placeholder, allowEmpty, emptyLabel, '');
            if (onChangeFn && typeof window[onChangeFn] === 'function') {
                window[onChangeFn](childSelect, parent.value);
            }
        });

        // État initial : si parent a déjà une valeur, charge immédiatement
        if (parent.value) {
            loadChild(childSelect, parent.value, relation, placeholder, allowEmpty, emptyLabel, currentValue);
        } else {
            renderEmpty(childSelect, placeholder);
        }
    }

    function loadChild(select, parentValue, relation, placeholder, allowEmpty, emptyLabel, preselectId) {
        // État loading
        select.disabled = true;
        renderLoading(select);

        const url = ENDPOINT + '?relation=' + encodeURIComponent(relation) +
                    '&parent_id=' + encodeURIComponent(parentValue);

        fetch(url, {
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' },
        })
            .then(r => {
                if (!r.ok) throw new Error('HTTP ' + r.status);
                return r.json();
            })
            .then(data => {
                if (data.error) throw new Error(data.error);
                renderItems(select, data.items || [], placeholder, allowEmpty, emptyLabel, preselectId);
                select.disabled = false;
            })
            .catch(err => {
                console.error('[cascade] Erreur:', err);
                renderError(select, err.message);
                select.disabled = false;
            });
    }

    function renderEmpty(select, placeholder) {
        select.innerHTML = '<option value="">' + escapeHtml(placeholder) + '</option>';
    }

    function renderLoading(select) {
        select.innerHTML = '<option value="">⏳ Chargement…</option>';
    }

    function renderError(select, msg) {
        select.innerHTML = '<option value="">⚠️ Erreur : ' + escapeHtml(msg) + '</option>';
    }

    function renderItems(select, items, placeholder, allowEmpty, emptyLabel, preselectId) {
        let html = '';

        // Première option : placeholder ou "Aucun"
        if (allowEmpty) {
            html += '<option value="">' + escapeHtml(emptyLabel) + '</option>';
        } else if (items.length === 0) {
            // Pas d'items disponibles
            html += '<option value="">— Aucun élément disponible —</option>';
        } else {
            html += '<option value="">' + escapeHtml(placeholder) + '</option>';
        }

        items.forEach(item => {
            const isSelected = String(item.id) === String(preselectId);
            html += '<option value="' + escapeHtml(item.id) + '"' +
                    (isSelected ? ' selected' : '') + '>' +
                    escapeHtml(item.label) + '</option>';
        });

        select.innerHTML = html;
    }

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    // Init au chargement
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => initCascadeDropdowns());
    } else {
        initCascadeDropdowns();
    }

    // Re-init après ouverture de modale (event personnalisé optionnel)
    document.addEventListener('cabexpert:modal-opened', (e) => {
        if (e.detail && e.detail.element) {
            initCascadeDropdowns(e.detail.element);
        }
    });

    // Expose globalement pour réinit manuel si besoin
    window.CascadeDropdowns = { init: initCascadeDropdowns };
})();
