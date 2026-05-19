// Waste Exchange Textile — minimal vanilla JS.
(function () {
    'use strict';
    if (Object.freeze && !Object.isFrozen(Object.prototype)) {
        try { Object.freeze(Object.prototype); } catch (_) {}
    }

    window.WET = {
        csrf: function () {
            var m = document.querySelector('meta[name="csrf-token"]');
            return m ? m.getAttribute('content') : '';
        }
    };

    var EYE_OPEN  = '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>';
    var EYE_OFF   = '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.94 10.94 0 0 1 12 20c-7 0-11-8-11-8a19.77 19.77 0 0 1 4.06-5.06"/><path d="M9.9 4.24A10.94 10.94 0 0 1 12 4c7 0 11 8 11 8a19.86 19.86 0 0 1-3.17 4.19"/><path d="M14.12 14.12A3 3 0 1 1 9.88 9.88"/><line x1="1" y1="1" x2="23" y2="23"/></svg>';

    function attachPasswordToggle(input) {
        if (input.dataset.pwToggle === 'done') return;
        input.dataset.pwToggle = 'done';

        var wrap = document.createElement('div');
        wrap.className = 'pw-wrap';
        input.parentNode.insertBefore(wrap, input);
        wrap.appendChild(input);

        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'pw-toggle';
        btn.setAttribute('aria-label', 'Mostra password');
        btn.setAttribute('aria-pressed', 'false');
        btn.innerHTML = '<span class="pw-icon">' + EYE_OPEN + '</span><span class="pw-text">Mostra</span>';

        btn.addEventListener('click', function () {
            var shown = input.type === 'text';
            input.type = shown ? 'password' : 'text';
            btn.setAttribute('aria-pressed', shown ? 'false' : 'true');
            btn.setAttribute('aria-label', shown ? 'Mostra password' : 'Nascondi password');
            btn.querySelector('.pw-icon').innerHTML = shown ? EYE_OPEN : EYE_OFF;
            btn.querySelector('.pw-text').textContent = shown ? 'Mostra' : 'Nascondi';
        });
        wrap.appendChild(btn);
    }

    // ===== Material list / search filter — pure client-side =====
    function initMaterialFilter() {
        var grid  = document.querySelector('[data-material-grid]');
        if (!grid) return;

        var form       = document.querySelector('[data-search-form]');
        var input      = document.querySelector('[data-search-input]');
        var catSel     = document.querySelector('[data-filter-categoria]');
        var areaSel    = document.querySelector('[data-filter-area]');
        var empty      = document.querySelector('[data-empty]');
        var emptyTerm  = document.querySelector('[data-empty-term]');
        var counter    = document.querySelector('[data-results-count]');
        var resetCtls  = document.querySelectorAll('[data-search-reset]');

        // "TUTTI i materiali" — snapshot iniziale (DOM nodes)
        var allCards = Array.prototype.slice.call(grid.querySelectorAll('[data-material]'));

        function norm(s) {
            // case-insensitive + trim. Robust su null/undefined.
            return ((s == null) ? '' : String(s)).toLowerCase().trim();
        }

        function applyFilter() {
            var q    = input  ? norm(input.value)    : '';
            var cat  = catSel ? norm(catSel.value)   : '';
            var area = areaSel? norm(areaSel.value)  : '';
            var shown = 0;

            // Itera su TUTTI i materiali → calcola "Materiali Filtrati"
            allCards.forEach(function (card) {
                var blob  = (card.getAttribute('data-search')   || '').toLowerCase();
                var cCat  = (card.getAttribute('data-categoria') || '').toLowerCase();
                var cArea = (card.getAttribute('data-area')      || '').toLowerCase();
                var ok = true;
                // Salta filtro se vuoto (no blocco su campo vuoto)
                if (cat  !== '' && cCat  !== cat)            ok = false;
                if (area !== '' && cArea !== area)           ok = false;
                if (q    !== '' && blob.indexOf(q) === -1)   ok = false;
                card.hidden = !ok;
                if (ok) shown++;
            });
            if (counter) counter.textContent = String(shown);
            if (empty) {
                if (shown === 0) {
                    if (emptyTerm) emptyTerm.textContent = (input && input.value) ? input.value : '(filtri attivi)';
                    empty.hidden = false;
                } else {
                    empty.hidden = true;
                }
            }
        }

        function resetAll(e) {
            if (e && e.preventDefault) e.preventDefault();
            if (input)  input.value  = '';
            if (catSel) catSel.value = '';
            if (areaSel) areaSel.value = '';
            applyFilter();
            if (input) input.focus();
        }

        // Form submit → preventDefault + client filter (no chiamate server)
        if (form) {
            form.addEventListener('submit', function (e) {
                e.preventDefault();
                applyFilter();
            });
        }

        if (input) {
            var t = null;
            input.addEventListener('input', function () {
                if (t) clearTimeout(t);
                t = setTimeout(applyFilter, 100);
            });
            input.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') resetAll();
            });
        }
        if (catSel)  catSel.addEventListener('change', applyFilter);
        if (areaSel) areaSel.addEventListener('change', applyFilter);

        resetCtls.forEach(function (el) {
            el.addEventListener('click', resetAll);
        });

        // Stato iniziale: applica filtri da URL (?q=...) o mostra tutti
        applyFilter();
    }

    // ===== GDPR Cookie banner =====
    function initCookieBanner() {
        var banner = document.getElementById('cookie-banner');
        var accept = document.getElementById('cookie-accept');
        if (!banner || !accept) return;

        var KEY = 'wet_cookie_consent_v1';
        var stored = null;
        try { stored = localStorage.getItem(KEY); } catch (_) { /* localStorage disabled */ }

        if (stored === 'accepted') {
            banner.hidden = true;
            return;
        }

        banner.hidden = false;
        accept.addEventListener('click', function () {
            try { localStorage.setItem(KEY, 'accepted'); } catch (_) {}
            banner.hidden = true;
        });

        // Esc dismisses banner senza salvare
        document.addEventListener('keydown', function (e) {
            if (!banner.hidden && e.key === 'Escape') {
                banner.hidden = true;
            }
        });
    }

    // ===== Buy / Bid logic (localStorage) =====
    var SOLD_KEY = 'wet_sold_materials_v2';
    var BIDS_KEY = 'wet_bids_v2';

    // Reset one-shot: pulisce TUTTE offerte/acquisti (legacy + correnti) UNA volta.
    // Bump RESET_TOKEN per forzare nuovo ripristino in futuro.
    (function resetOnce() {
        var RESET_TOKEN = 'wet_reset_2026_05_19';
        try {
            if (localStorage.getItem('wet_reset_done') !== RESET_TOKEN) {
                localStorage.removeItem('wet_sold_materials_v1');
                localStorage.removeItem('wet_bids_v1');
                localStorage.removeItem('wet_sold_materials_v2');
                localStorage.removeItem('wet_bids_v2');
                localStorage.setItem('wet_reset_done', RESET_TOKEN);
            }
        } catch (_) {}
    })();

    function currentUser() {
        var m = function (n) { var el = document.querySelector('meta[name="' + n + '"]'); return el ? el.getAttribute('content') : ''; };
        var auth = m('wet-user-auth') === '1';
        return {
            auth: auth,
            email: m('wet-user-email') || '',
            company: m('wet-user-company') || ''
        };
    }

    function showToast(message, type) {
        var t = document.createElement('div');
        t.className = 'toast toast-' + (type || 'success');
        t.setAttribute('role', 'status');
        t.setAttribute('aria-live', 'polite');
        t.innerHTML = '<div class="toast__icon" aria-hidden="true">✓</div><div class="toast__body">' + message + '</div>';
        document.body.appendChild(t);
        // Trigger fade-in
        requestAnimationFrame(function () { t.classList.add('is-visible'); });
        setTimeout(function () {
            t.classList.remove('is-visible');
            setTimeout(function () { t.remove(); }, 350);
        }, 6500);
    }

    function showLoginRequired() {
        var dialog = document.getElementById('login-required-modal');
        if (dialog && typeof dialog.showModal === 'function') {
            dialog.showModal();
            return;
        }
        // Fallback
        if (confirm('Devi effettuare l\'accesso per poter acquistare o fare un\'offerta. Andare al login?')) {
            window.location.href = '/login?intended=' + encodeURIComponent(window.location.pathname);
        }
    }

    function escapeHtml(s) {
        return String(s).replace(/[&<>"']/g, function (c) {
            return { '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[c];
        });
    }

    /**
     * Invio email reale via EmailJS.
     * params: { to_email, to_name, from_company, from_email, subject, action_type, material_title, amount, sold_at }
     * Ritorna Promise.
     */
    function sendEmailViaEmailJS(params) {
        if (!window.WET_EMAILJS_READY || typeof window.emailjs === 'undefined') {
            return Promise.reject(new Error('EmailJS non inizializzato'));
        }
        var cfg = window.WET_EMAILJS || {};
        if (!cfg.SERVICE_ID || cfg.SERVICE_ID === 'YOUR_SERVICE_ID' ||
            !cfg.TEMPLATE_ID || cfg.TEMPLATE_ID === 'YOUR_TEMPLATE_ID' ||
            !cfg.PUBLIC_KEY || cfg.PUBLIC_KEY === 'YOUR_PUBLIC_KEY') {
            return Promise.reject(new Error('EmailJS: chiavi non configurate (sostituisci i placeholder in emailjs-config.js)'));
        }
        // EmailJS v4: publicKey OBBLIGATORIO come 4° parametro
        return window.emailjs.send(cfg.SERVICE_ID, cfg.TEMPLATE_ID, params, cfg.PUBLIC_KEY);
    }

    function lsGet(key, fallback) {
        try {
            var v = localStorage.getItem(key);
            return v ? JSON.parse(v) : fallback;
        } catch (_) { return fallback; }
    }
    function lsSet(key, val) {
        try { localStorage.setItem(key, JSON.stringify(val)); } catch (_) {}
    }

    function fmtEur(n) {
        var v = Number(n) || 0;
        return '€ ' + v.toLocaleString('it-IT', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function markCardSold(card) {
        var overlay = card.querySelector('[data-sold-overlay]');
        if (overlay) overlay.hidden = false;
        card.classList.add('is-sold');
        card.querySelectorAll('button[data-action]').forEach(function (b) { b.disabled = true; });
        var bidInput = card.querySelector('[data-bid-input]');
        if (bidInput) bidInput.disabled = true;
    }

    function showFlashLike(msg, type) {
        var el = document.createElement('div');
        el.className = 'flash flash-' + (type || 'success');
        el.setAttribute('role', 'status');
        el.textContent = msg;
        var main = document.getElementById('main') || document.body;
        main.parentNode.insertBefore(el, main);
        setTimeout(function () { el.style.display = 'none'; }, 5000);
    }

    function initMarketActions() {
        var modal = document.getElementById('buy-modal');
        if (!modal) return;

        var modalTitleEl = modal.querySelector('[data-buy-modal-title]');
        var modalPriceEl = modal.querySelector('[data-buy-modal-price]');
        var btnCancel    = modal.querySelector('[data-buy-cancel]');
        var btnConfirm   = modal.querySelector('[data-buy-confirm]');
        var currentBuy   = null;

        function openModal(id, title, prezzo) {
            currentBuy = { id: id, title: title, prezzo: prezzo };
            if (modalTitleEl) modalTitleEl.textContent = title;
            if (modalPriceEl) modalPriceEl.textContent = fmtEur(prezzo);
            if (typeof modal.showModal === 'function') {
                modal.showModal();
            } else {
                modal.setAttribute('open', '');
            }
        }
        function closeModal() {
            currentBuy = null;
            if (typeof modal.close === 'function' && modal.open) modal.close();
            else modal.removeAttribute('open');
        }
        if (btnCancel) btnCancel.addEventListener('click', closeModal);
        modal.addEventListener('cancel', function (e) { e.preventDefault(); closeModal(); });

        if (btnConfirm) btnConfirm.addEventListener('click', function () {
            if (!currentBuy) return closeModal();
            var u = currentUser();
            var buyData = {
                id: currentBuy.id,
                price: currentBuy.prezzo,
                title: currentBuy.title,
                sold_at: new Date().toISOString(),
                acquirente: u.company || 'Acquirente',
                acquirente_email: u.email || ''
            };

            // Disabilita CTA durante invio
            btnConfirm.disabled = true;
            btnConfirm.textContent = 'Invio in corso...';

            var emailParams = {
                to_email:      u.email || '',
                from_name:     u.company || 'Cliente',
                material_name: currentBuy.title,
                offer_amount:  fmtEur(currentBuy.prezzo),
                action_type:   'Acquisto diretto',
                reply_to:      u.email || '',
                message:       'Acquisto del lotto "' + currentBuy.title + '" per ' + fmtEur(currentBuy.prezzo) + ' da ' + (u.company || 'cliente') + ' (' + (u.email || 'n/d') + ').'
            };

            sendEmailViaEmailJS(emailParams)
                .then(function () {
                    // Salva sold + UI update
                    var sold = lsGet(SOLD_KEY, {});
                    sold[buyData.id] = buyData;
                    lsSet(SOLD_KEY, sold);
                    var card = document.querySelector('[data-material-id="' + buyData.id + '"]');
                    if (card) markCardSold(card);
                    closeModal();
                    showToast(
                        'Operazione completata! Un\'email reale è stata inviata a <strong>' +
                        escapeHtml(u.email) + '</strong>.',
                        'success'
                    );
                })
                .catch(function (err) {
                    console.warn('[EmailJS] send failed:', err);
                    closeModal();
                    // Persistenza garantita: salva acquisto in localStorage anche se email ko
                    var sold = lsGet(SOLD_KEY, {});
                    sold[buyData.id] = buyData;
                    lsSet(SOLD_KEY, sold);
                    var card = document.querySelector('[data-material-id="' + buyData.id + '"]');
                    if (card) markCardSold(card);
                    var detail = (err && (err.text || err.message)) ? (': ' + (err.text || err.message)) : '';
                    showToast('Acquisto salvato localmente. Invio email FALLITO' +
                              escapeHtml(detail) + ' — riprova più tardi.', 'error');
                })
                .finally(function () {
                    btnConfirm.disabled = false;
                    btnConfirm.textContent = 'Conferma acquisto';
                });
        });

        // Delegated click handlers
        document.addEventListener('click', function (e) {
            var btn = e.target.closest('button[data-action]');
            if (!btn) return;
            var action = btn.getAttribute('data-action');
            var id = btn.getAttribute('data-id');
            var u = currentUser();

            // Block guests
            if (!u.auth) {
                showLoginRequired();
                return;
            }

            if (action === 'buy') {
                var title  = btn.getAttribute('data-title') || '';
                var prezzo = parseFloat(btn.getAttribute('data-prezzo')) || 0;
                openModal(id, title, prezzo);
                return;
            }

            if (action === 'bid') {
                var card = btn.closest('[data-material]');
                var input = card ? card.querySelector('[data-bid-input]') : null;
                var status = card ? card.querySelector('[data-bid-status]') : null;
                var min = parseFloat(btn.getAttribute('data-min')) || 0;
                var val = input ? parseFloat(input.value) : NaN;

                if (!isFinite(val) || val <= 0) {
                    if (status) { status.textContent = 'Inserisci un importo valido.'; status.classList.add('is-error'); }
                    return;
                }
                if (val <= min) {
                    if (status) { status.textContent = 'L\'offerta deve essere superiore a ' + fmtEur(min) + '.'; status.classList.add('is-error'); }
                    return;
                }
                var bids = lsGet(BIDS_KEY, {});
                var currentBest = (bids[id] && bids[id].amount) || 0;
                if (val <= currentBest) {
                    if (status) { status.textContent = 'Esiste già un\'offerta più alta: ' + fmtEur(currentBest) + '. Aumenta la tua.'; status.classList.add('is-error'); }
                    return;
                }
                var bidData = {
                    amount: val,
                    placed_at: new Date().toISOString(),
                    offerente: u.company || 'Offerente',
                    offerente_email: u.email || ''
                };
                // Trova titolo del materiale per il template
                var matTitle = (card && card.querySelector('.material-card__title'))
                    ? card.querySelector('.material-card__title').textContent.trim()
                    : ('Materiale #' + id);

                btn.disabled = true;
                var origLabel = btn.textContent;
                btn.textContent = 'Invio in corso...';

                var emailParams = {
                    to_email:      u.email || '',
                    from_name:     u.company || 'Cliente',
                    material_name: matTitle,
                    offer_amount:  fmtEur(val),
                    action_type:   'Asta — Offerta',
                    reply_to:      u.email || '',
                    message:       'Offerta di ' + fmtEur(val) + ' per "' + matTitle + '" da ' + (u.company || 'cliente') + ' (' + (u.email || 'n/d') + '). Prezzo base ' + fmtEur(min) + '.'
                };

                sendEmailViaEmailJS(emailParams)
                    .then(function () {
                        bids[id] = bidData;
                        lsSet(BIDS_KEY, bids);
                        if (status) {
                            status.classList.remove('is-error');
                            status.textContent = 'Tua offerta attuale: ' + fmtEur(val) + ' (da ' + (u.company || 'tu') + ')';
                        }
                        showToast(
                            'Operazione completata! Un\'email reale è stata inviata a <strong>' +
                            escapeHtml(u.email) + '</strong>.',
                            'success'
                        );
                    })
                    .catch(function (err) {
                        console.warn('[EmailJS] bid send failed:', err);
                        // Persistenza garantita: offerta salvata anche se email ko
                        bids[id] = bidData;
                        lsSet(BIDS_KEY, bids);
                        if (status) {
                            status.classList.remove('is-error');
                            status.textContent = 'Offerta salvata: ' + fmtEur(val) + ' (da ' + (u.company || 'tu') + ')';
                        }
                        var detail = (err && (err.text || err.message)) ? (': ' + (err.text || err.message)) : '';
                        showToast('Offerta salvata localmente. Invio email FALLITO' +
                                  escapeHtml(detail) + ' — riprova più tardi.', 'error');
                    })
                    .finally(function () {
                        btn.disabled = false;
                        btn.textContent = origLabel;
                    });
            }
        });

        // On load: applica stato salvato (sold / bids)
        var sold = lsGet(SOLD_KEY, {});
        var bids = lsGet(BIDS_KEY, {});
        document.querySelectorAll('[data-material]').forEach(function (card) {
            var id = card.getAttribute('data-material-id');
            if (sold[id]) markCardSold(card);
            if (bids[id]) {
                var status = card.querySelector('[data-bid-status]');
                if (status) status.textContent = 'Tua offerta attuale: ' + fmtEur(bids[id].amount);
            }
        });
    }

    // ===== Cascading select Provincia → Comune (Toscana) =====
    function initToscanaGeoCascade() {
        var dataEl = document.getElementById('toscana-geo-data');
        var provSel = document.querySelector('[data-geo-provincia]');
        var comSel  = document.querySelector('[data-geo-comune]');
        if (!dataEl || !provSel || !comSel) return;

        var geoMap = {};
        try { geoMap = JSON.parse(dataEl.textContent || '{}'); } catch (_) { geoMap = {}; }

        function populateComuni(provincia, preserveValue) {
            var current = preserveValue ? comSel.value : '';
            // Reset
            comSel.innerHTML = '';
            var placeholder = document.createElement('option');
            placeholder.value = '';
            placeholder.textContent = provincia ? '— Seleziona comune —' : '— Seleziona prima la provincia —';
            comSel.appendChild(placeholder);

            var list = geoMap[provincia] || [];
            list.forEach(function (com) {
                var opt = document.createElement('option');
                opt.value = com;
                opt.textContent = com;
                if (preserveValue && com === current) opt.selected = true;
                comSel.appendChild(opt);
            });

            if (!provincia) {
                comSel.disabled = true;
                comSel.setAttribute('aria-disabled', 'true');
            } else {
                comSel.disabled = false;
                comSel.removeAttribute('aria-disabled');
            }
        }

        provSel.addEventListener('change', function () {
            populateComuni(provSel.value, false);
            comSel.focus();
        });

        // Stato iniziale: se provincia ha valore (es. dopo validation fail), popola
        if (provSel.value) {
            populateComuni(provSel.value, true);
        } else {
            comSel.disabled = true;
        }
    }

    // ===== Auth gate per link /pubblica =====
    function initPublishGate() {
        var modal = document.getElementById('auth-required-publish');
        document.addEventListener('click', function (e) {
            var link = e.target.closest('a[href="/pubblica"], a[href^="/pubblica?"]');
            if (!link) return;
            if (currentUser().auth) return;   // loggato → vai normale
            e.preventDefault();
            if (modal && typeof modal.showModal === 'function') {
                modal.showModal();
            } else if (confirm('Devi accedere o registrarti per pubblicare. Andare al login?')) {
                window.location.href = '/login?intended=/pubblica';
            }
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.flash').forEach(function (el) {
            setTimeout(function () { el.style.display = 'none'; }, 8000);
        });
        document.querySelectorAll('input[type="password"]').forEach(attachPasswordToggle);
        initMaterialFilter();
        initCookieBanner();
        initMarketActions();
        initToscanaGeoCascade();
        initPublishGate();
    });
})();
