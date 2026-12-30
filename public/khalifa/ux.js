/* Khalifa UX: preserve context only for a same-page form return or explicit reload. */
(() => {
    'use strict';
    const key = 'kn.ux.return.v1';
    const route = location.pathname;
    const nav = performance.getEntriesByType('navigation')[0];
    let saved = null;
    const lists = new Map();
    const pending = new Set();
    try {
        const item = JSON.parse(sessionStorage.getItem(key) || 'null');
        sessionStorage.removeItem(key);
        if (item && item.path === route && Number.isFinite(item.time)
            && Date.now() >= item.time && Date.now() - item.time < 180000
            && nav?.type !== 'back_forward') saved = item;
    } catch (_) { /* Storage may be disabled. Forms still work. */ }

    const scrollAreas = () => Array.from(document.querySelectorAll('body.kn-staff .kn-main, body.kn-staff .main, body.kn-staff .pay-main, body.kn-staff .acs-main, body.kn-staff main'));
    const mainScroll = () => scrollAreas().find(el => el.scrollHeight > el.clientHeight + 2 && /auto|scroll/.test(getComputedStyle(el).overflowY)) || scrollAreas()[0];
    const wraps = () => Array.from(document.querySelectorAll('.table-wrap,.table-responsive,.table-wrapper,.pay-table-wrap,.acs-table-wrap,.pkg-table-wrap'));
    function remember() {
        const state = {};
        for (const [name, get] of lists) {
            try { state[name] = get(); } catch (_) {}
        }
        const main = mainScroll();
        try {
            sessionStorage.setItem(key, JSON.stringify({
                path: route, time: Date.now(), windowY: window.scrollY,
                mainY: main?.scrollTop || 0, areas: scrollAreas().map(el => el.scrollTop), tables: wraps().map(x => x.scrollLeft), lists: state
            }));
        } catch (_) {}
    }
    function clearSaved() {
        try { sessionStorage.removeItem(key); } catch (_) {}
    }
    function restore() {
        if (!saved) return;
        const main = mainScroll();
        // Setting positions directly avoids smooth animations and modal focus jumps.
        document.documentElement.classList.add('kn-ux-restoring');
        window.scrollTo({top: Number(saved.windowY) || 0, behavior: 'instant'});
        if (Array.isArray(saved.areas)) scrollAreas().forEach((el,i) => { el.scrollTop = Number(saved.areas[i]) || 0; });
        else if (main) main.scrollTop = Number(saved.mainY) || 0;
        wraps().forEach((el, i) => { if (Array.isArray(saved.tables)) el.scrollLeft = Number(saved.tables[i]) || 0; });
        requestAnimationFrame(() => document.documentElement.classList.remove('kn-ux-restoring'));
    }

    function region() {
        let host = document.getElementById('knUxToasts');
        if (!host) {
            host = document.createElement('div');
            host.id = 'knUxToasts';
            host.className = 'kn-ux-toasts';
            host.setAttribute('aria-label', 'Notifikasi');
            document.body.append(host);
        }
        return host;
    }
    function toast(message, kind = 'success') {
        const value = String(message || '').trim();
        if (!value) return;
        const host = region();
        // Limit the visible queue; never insert server text as HTML.
        while (host.children.length >= 4) host.firstElementChild.remove();
        const box = document.createElement('div');
        box.className = 'kn-ux-toast ' + (kind === 'error' ? 'is-error' : kind === 'info' ? 'is-info' : 'is-success');
        const content = document.createElement('div');
        content.className = 'kn-ux-toast-content';
        content.setAttribute('role', kind === 'error' ? 'alert' : 'status');
        const title = document.createElement('strong');
        title.textContent = kind === 'error' ? 'Perlu diperiksa' : kind === 'info' ? 'Informasi' : 'Berhasil';
        const body = document.createElement('span');
        body.textContent = value;
        content.append(title, body);
        const close = document.createElement('button');
        close.type = 'button'; close.className = 'kn-ux-toast-close';
        close.textContent = '×'; close.setAttribute('aria-label', 'Tutup notifikasi');
        let timer;
        const dismiss = () => { clearTimeout(timer); box.remove(); };
        const start = () => { if (kind !== 'error') timer = setTimeout(dismiss, 6000); };
        close.addEventListener('click', dismiss);
        box.addEventListener('mouseenter', () => clearTimeout(timer));
        box.addEventListener('mouseleave', start);
        box.addEventListener('focusin', () => clearTimeout(timer));
        box.addEventListener('focusout', e => { if (!box.contains(e.relatedTarget)) start(); });
        box.append(content, close); host.append(box); start();
    }

    function ownPost(form, submitter) {
        if (!(form instanceof HTMLFormElement)) return false;
        const method = (submitter?.getAttribute('formmethod') || form.method || 'get').toLowerCase();
        const target = submitter?.getAttribute('formtarget') || form.target;
        if (method !== 'post' || (target && target !== '_self')) return false;
        if (form.hasAttribute('data-no-loading') || form.hasAttribute('data-kn-ux-skip')) return false;
        try {
            return new URL(submitter?.getAttribute('formaction') || form.action, location.href).origin === location.origin;
        } catch (_) { return false; }
    }
    function authentication(form, submitter) {
        try {
            const pathname = new URL(submitter?.getAttribute('formaction') || form.action, location.href).pathname;
            return /\/(?:login|logout|otp|verify)\/?$/.test(pathname);
        } catch (_) { return true; }
    }
    function unlock() {
        for (const form of pending) {
            form.removeAttribute('aria-busy');
            form.removeAttribute('data-kn-submitting');
        }
        pending.clear();
    }
    // Do not disable a named submit button: Laravel must receive its name/value.
    document.addEventListener('submit', event => {
        const form = event.target;
        if (event.defaultPrevented || !(form instanceof HTMLFormElement)) return;
        if ((form.method || 'get').toLowerCase() === 'get' && !form.hasAttribute('data-kn-ux-skip') && (!form.target || form.target === '_self')) {
            try {
                const url = new URL(form.action,location.href);
                if (url.origin === location.origin && url.pathname === route) queueMicrotask(() => { if (!event.defaultPrevented) remember(); });
            } catch (_) {}
            return;
        }
        if (!ownPost(form, event.submitter) || form.hasAttribute('data-kn-wa-permission')) return;
        if (pending.has(form)) {
            event.preventDefault();
            return;
        }
        pending.add(form);
        queueMicrotask(() => {
            if (event.defaultPrevented) { pending.delete(form); return; }
            form.setAttribute('aria-busy', 'true');
            form.setAttribute('data-kn-submitting', '');
            if (authentication(form, event.submitter)) clearSaved();
            else remember();
        });
    });

    document.addEventListener('click', event => {
        const a = event.target.closest?.('a[href]');
        if (!a || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || a.download || (a.target && a.target !== '_self') || a.closest('.sidebar,.kn-sidebar,#knSidebar') || a.hasAttribute('data-kn-ux-skip')) return;
        try {
            const url = new URL(a.href,location.href);
            if (url.origin === location.origin && url.pathname === route && url.search !== location.search && !url.hash) remember();
        } catch (_) {}
    });

    window.KhalifaUX = {
        remember,
        get restoring() { return Boolean(saved); },
        listState(name) { return saved?.lists?.[name] || null; },
        registerList(name, getter) { lists.set(name, getter); },
        toast,
        reload() { remember(); location.reload(); }
    };

    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('[data-kn-flash]').forEach(el => {
            const msg = el.textContent.trim();
            if (msg) { toast(msg, el.dataset.knFlash); el.remove(); }
        });
        // Keep actual validation errors in the document, plus a non-blocking signal
        // when the current scroll position is far from the error summary.
        if (saved && document.querySelector('[data-kn-validation]')) {
            const summary = document.querySelector('[data-kn-validation]').textContent.trim().replace(/\s+/g, ' ');
            toast(summary.slice(0, 360) || 'Data belum tersimpan. Periksa pesan validasi pada formulir.', 'error');
        }
        if (saved) { restore(); requestAnimationFrame(restore); }
    });
    window.addEventListener('pageshow', event => { if (event.persisted) { unlock(); clearSaved(); } });
})();
