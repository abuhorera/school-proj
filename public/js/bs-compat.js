/*!
 * bs-compat.js — the small part of Bootstrap's JavaScript this app relies on,
 * without Bootstrap or jQuery (BUGFIX_PLAN U1).
 *
 * Handles both Bootstrap 4 and 5 markup:
 *   [data-toggle|data-bs-toggle="modal"]   + data-target / data-bs-target / href
 *   [data-dismiss|data-bs-dismiss="modal"]
 *   [data-dismiss|data-bs-dismiss="alert"]
 *   [data-toggle|data-bs-toggle="tab"|"pill"]
 *   [data-toggle|data-bs-toggle="dropdown"]
 * and the script API used by the views:
 *   $('#id').modal('show' | 'hide' | 'toggle')   (registered on jQuery when present,
 *                                                 or a tiny $ fallback when it is not)
 *   window.AppModal.show(el) / .hide(el)
 *
 * Events dispatched on the modal element, like Bootstrap:
 *   show.bs.modal, shown.bs.modal, hide.bs.modal, hidden.bs.modal
 *   (event.relatedTarget = the button that opened it)
 *
 * Only Bootstrap-style modals are managed: elements with class "modal" that are
 * NOT Tailwind overlays (class "fixed"), which open with app.js openModal().
 */
(function () {
    'use strict';

    var BACKDROP_ID = 'app-modal-backdrop';
    var openStack = [];

    function attr(el, name) {
        return el.getAttribute('data-bs-' + name) || el.getAttribute('data-' + name);
    }

    function isManagedModal(el) {
        return el && el.classList && el.classList.contains('modal') && !el.classList.contains('fixed');
    }

    function resolve(target) {
        if (!target) return null;
        if (typeof target === 'string') {
            try { return document.querySelector(target); } catch (e) { return null; }
        }
        if (target.jquery) return target[0] || null;
        return target;
    }

    function fire(el, name, relatedTarget) {
        var ev;
        try {
            ev = new CustomEvent(name, { bubbles: true, cancelable: true, detail: { relatedTarget: relatedTarget } });
        } catch (e) {
            ev = document.createEvent('CustomEvent');
            ev.initCustomEvent(name, true, true, { relatedTarget: relatedTarget });
        }
        ev.relatedTarget = relatedTarget || null;
        el.dispatchEvent(ev);
        // Listeners attached with jQuery's .on('show.bs.modal') see native events too.
        return !ev.defaultPrevented;
    }

    function backdrop(show) {
        var bd = document.getElementById(BACKDROP_ID);
        if (show) {
            if (!bd) {
                bd = document.createElement('div');
                bd.id = BACKDROP_ID;
                bd.className = 'modal-backdrop fade';
                document.body.appendChild(bd);
                bd.offsetWidth; // reflow so the fade runs
            }
            bd.classList.add('show');
        } else if (bd) {
            bd.classList.remove('show');
            setTimeout(function () { if (bd.parentNode && !openStack.length) bd.parentNode.removeChild(bd); }, 160);
        }
    }

    function show(target, relatedTarget) {
        var el = resolve(target);
        if (!isManagedModal(el) || el.classList.contains('show')) return;
        if (!fire(el, 'show.bs.modal', relatedTarget)) return;

        // Stacked modals: keep the newest on top.
        el.style.zIndex = String(1050 + openStack.length * 20);
        openStack.push(el);

        el.style.display = 'block';
        el.removeAttribute('aria-hidden');
        el.setAttribute('aria-modal', 'true');
        el.setAttribute('role', el.getAttribute('role') || 'dialog');
        document.body.classList.add('modal-open');
        backdrop(true);
        el.offsetWidth;
        el.classList.add('show');
        el.scrollTop = 0;

        setTimeout(function () {
            var f = el.querySelector('[autofocus], input:not([type=hidden]):not([disabled]):not([readonly]), select:not([disabled]), textarea:not([disabled]), button:not([disabled])');
            try { (f || el).focus({ preventScroll: true }); } catch (e) { (f || el).focus(); }
            fire(el, 'shown.bs.modal', relatedTarget);
        }, 160);
    }

    function hide(target) {
        var el = resolve(target);
        if (!isManagedModal(el) || !el.classList.contains('show')) return;
        if (!fire(el, 'hide.bs.modal')) return;

        el.classList.remove('show');
        el.setAttribute('aria-hidden', 'true');
        el.removeAttribute('aria-modal');
        openStack = openStack.filter(function (m) { return m !== el; });
        if (!openStack.length) {
            document.body.classList.remove('modal-open');
            backdrop(false);
        }
        setTimeout(function () {
            el.style.display = '';
            el.style.zIndex = '';
            fire(el, 'hidden.bs.modal');
        }, 160);
    }

    function toggle(target, relatedTarget) {
        var el = resolve(target);
        if (el && el.classList.contains('show')) hide(el); else show(el, relatedTarget);
    }

    function targetOf(trigger) {
        var sel = attr(trigger, 'target') || trigger.getAttribute('href');
        if (!sel || sel === '#') return null;
        return resolve(sel);
    }

    // ── Tabs ────────────────────────────────────────────────────────────────
    function showTab(trigger) {
        var pane = targetOf(trigger);
        var nav = trigger.closest('.nav, [role=tablist], .list-group');
        if (nav) {
            nav.querySelectorAll('[data-toggle="tab"],[data-bs-toggle="tab"],[data-toggle="pill"],[data-bs-toggle="pill"]').forEach(function (t) {
                t.classList.remove('active');
                t.setAttribute('aria-selected', 'false');
            });
        }
        trigger.classList.add('active');
        trigger.setAttribute('aria-selected', 'true');
        if (pane && pane.parentElement) {
            Array.prototype.forEach.call(pane.parentElement.children, function (p) {
                if (p.classList.contains('tab-pane')) p.classList.remove('active', 'show');
            });
            pane.classList.add('active', 'show');
        }
    }

    // ── Dropdowns ───────────────────────────────────────────────────────────
    function closeDropdowns(except) {
        document.querySelectorAll('.dropdown-menu.show').forEach(function (m) {
            if (m !== except) m.classList.remove('show');
        });
    }

    // ── Click handling (event delegation, works for content added later) ───
    document.addEventListener('click', function (e) {
        var t = e.target.closest ? e.target : e.target.parentElement;
        if (!t) return;

        var toggleEl = t.closest('[data-toggle],[data-bs-toggle]');
        var kind = toggleEl && attr(toggleEl, 'toggle');

        if (kind === 'modal') {
            e.preventDefault();
            toggle(targetOf(toggleEl), toggleEl);
            return;
        }
        if (kind === 'tab' || kind === 'pill') {
            e.preventDefault();
            showTab(toggleEl);
            return;
        }
        if (kind === 'dropdown') {
            e.preventDefault();
            var menu = toggleEl.parentElement && toggleEl.parentElement.querySelector('.dropdown-menu');
            closeDropdowns(menu);
            if (menu) menu.classList.toggle('show');
            return;
        }

        var dismissEl = t.closest('[data-dismiss],[data-bs-dismiss]');
        var what = dismissEl && attr(dismissEl, 'dismiss');
        if (what === 'modal') {
            e.preventDefault();
            hide(dismissEl.closest('.modal'));
            return;
        }
        if (what === 'alert') {
            e.preventDefault();
            var alertEl = dismissEl.closest('.alert');
            if (alertEl && alertEl.parentNode) alertEl.parentNode.removeChild(alertEl);
            return;
        }

        // Click on the dark area around a dialog closes it (unless static).
        if (isManagedModal(e.target) && e.target.classList.contains('show')) {
            var stat = attr(e.target, 'backdrop') === 'static';
            if (!stat) hide(e.target);
            return;
        }

        if (!t.closest('.dropdown-menu')) closeDropdowns(null);
    });

    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape' || !openStack.length) return;
        var top = openStack[openStack.length - 1];
        if (attr(top, 'keyboard') !== 'false') hide(top);
    });

    // ── Script API ──────────────────────────────────────────────────────────
    window.AppModal = { show: show, hide: hide, toggle: toggle };

    function modalPlugin(action) {
        return this.each(function () {
            if (action === 'hide') hide(this);
            else if (action === 'toggle') toggle(this);
            else show(this); // 'show', undefined or an options object
        });
    }

    function registerOnJquery() {
        var jq = window.jQuery;
        if (jq && jq.fn && jq.fn.modal !== modalPlugin) jq.fn.modal = modalPlugin;
    }

    if (!window.jQuery) {
        // jQuery could not load (offline). Provide just enough $ for $(sel).modal().
        var mini = function (sel) {
            var els = typeof sel === 'string' ? Array.prototype.slice.call(document.querySelectorAll(sel))
                : (sel && sel.nodeType ? [sel] : []);
            var api = {
                length: els.length,
                each: function (fn) { els.forEach(function (el, i) { fn.call(el, i, el); }); return api; },
                modal: function (action) { return modalPlugin.call(api, action); }
            };
            if (typeof sel === 'function') {
                if (document.readyState !== 'loading') sel(); else document.addEventListener('DOMContentLoaded', sel);
            }
            return api;
        };
        window.$ = window.$ || mini;
    }
    registerOnJquery();
    // Pages that load their own jQuery later replace window.jQuery; register again.
    document.addEventListener('DOMContentLoaded', registerOnJquery);
    window.addEventListener('load', registerOnJquery);
})();
