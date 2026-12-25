/* Only the three recipient permission operations are asynchronous.
   Queue preparation, review and sending retain their existing Laravel flows. */
(() => {
    'use strict';
    const ux = window.KhalifaUX;
    if (!ux || !window.fetch) return;
    const inflight = new WeakSet();
    function freeze(row) {
        const controls = Array.from(row.querySelectorAll('button,input,select,textarea'));
        const states = controls.map(control => control.disabled);
        controls.forEach(control => { control.disabled = true; });
        row.setAttribute('aria-busy', 'true');
        row.setAttribute('data-kn-wa-busy', '');
        return () => {
            controls.forEach((control, index) => { control.disabled = states[index]; });
            row.removeAttribute('aria-busy');
            row.removeAttribute('data-kn-wa-busy');
        };
    }
    function uncertain(row, message) {
        // A failed connection can happen after the transaction committed.
        // Do not send the same request again or show a guessed permission.
        row.removeAttribute('aria-busy');
        const notice = document.createElement('div');
        notice.className = 'pay-hint';
        notice.textContent = 'Status belum dapat dipastikan. ';
        const refresh = document.createElement('button');
        refresh.type = 'button'; refresh.className = 'pay-btn secondary';
        refresh.textContent = 'Perbarui tampilan';
        refresh.addEventListener('click', () => ux.reload());
        notice.append(refresh);
        row.lastElementChild?.append(notice);
        ux.toast(message, 'error');
    }
    function replaceRow(row, html, id, submitter, hadFocus) {
        if (typeof html !== 'string' || html.length > 120000) throw new Error('row');
        const doc = new DOMParser().parseFromString('<table><tbody>' + html + '</tbody></table>', 'text/html');
        const rows = doc.querySelectorAll('tbody > tr');
        if (rows.length !== 1 || rows[0].dataset.knWaRecipient !== id || rows[0].querySelector('script')) throw new Error('row');
        const next = document.importNode(rows[0], true);
        const anchor = row.getBoundingClientRect();
        const scroller = row.closest('.pay-main');
        const root = scroller && scroller.scrollHeight > scroller.clientHeight ? scroller : null;
        const focused = hadFocus && (document.activeElement === document.body || row.contains(document.activeElement));
        const formAction = submitter?.form?.getAttribute('action');
        const permission = submitter?.form?.querySelector('input[name="permission"]')?.value || '';
        row.replaceWith(next);
        // Keep the active row at the same screen position when its height changes.
        if (anchor.bottom > 0 && anchor.top < window.innerHeight) {
            const delta = next.getBoundingClientRect().top - anchor.top;
            if (Math.abs(delta) > 1) {
                if (root) root.scrollTop += delta;
                else window.scrollBy({top: delta, behavior: 'instant'});
            }
        }
        if (focused) {
            const form = [...next.querySelectorAll('form[data-kn-wa-permission]')].find(f =>
                f.getAttribute('action') === formAction && (f.querySelector('input[name="permission"]')?.value || '') === permission);
            (form?.querySelector('button[type="submit"]') || next.querySelector('button[type="submit"]'))?.focus({preventScroll:true});
        }
    }
    function updateQueue(id, phone) {
        document.querySelectorAll('[data-kn-wa-queue-customer]').forEach(el => {
            if (el.dataset.knWaQueueCustomer === id) {
                el.hidden = typeof phone === 'string' && phone === el.dataset.knWaQueuePhone;
            }
        });
    }
    document.addEventListener('submit', async event => {
        const form = event.target;
        if (event.defaultPrevented || !(form instanceof HTMLFormElement) || !form.matches('[data-kn-wa-permission]')) return;
        const row = form.closest('tr[data-kn-wa-recipient]');
        if (!row) return;
        // A normal submit remains the no-JavaScript fallback.
        event.preventDefault();
        if (inflight.has(row)) return;
        const url = new URL(form.action, location.href);
        if (url.origin !== location.origin || form.method.toLowerCase() !== 'post') {
            ux.toast('Alamat penyimpanan tidak valid.', 'error'); return;
        }
        const id = row.dataset.knWaRecipient;
        const body = new FormData(form); // includes original CSRF and consent fields
        const submitter = event.submitter;
        const hadFocus = row.contains(document.activeElement);
        const originalLabel = submitter instanceof HTMLButtonElement ? submitter.textContent : null;
        if (submitter?.name) body.append(submitter.name, submitter.value);
        inflight.add(row);
        const unfreeze = freeze(row);
        if (originalLabel !== null) submitter.textContent = 'Menyimpan…';
        const abort = new AbortController();
        const timeout = setTimeout(() => abort.abort(), 25000);
        let known = false;
        try {
            const res = await fetch(url, {
                method: 'POST', body, credentials: 'same-origin', cache: 'no-store', signal: abort.signal,
                redirect: 'error', headers: {'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}
            });
            if (res.status === 422) {
                const data = await res.json();
                const errors = Object.values(data.errors || {}).flat().filter(v => typeof v === 'string');
                known = true;
                ux.toast(errors[0] || data.message || 'Periksa izin pelanggan.', 'error');
                return;
            }
            if ([401,403,419].includes(res.status)) {
                uncertain(row, 'Sesi atau izin akses berubah. Perbarui tampilan sebelum melanjutkan.'); return;
            }
            if (!res.ok || !res.headers.get('content-type')?.includes('application/json')) throw new Error('response');
            const data = await res.json();
            if (data.ok !== true || String(data.customer_id) !== id) throw new Error('response');
            replaceRow(row, data.row_html, id, submitter, hadFocus);
            updateQueue(id, data.testing_phone);
            known = true;
            ux.toast(data.message || 'Pengaturan izin tersimpan.');
        } catch (_) {
            uncertain(row, 'Penyimpanan belum dapat dikonfirmasi. Perbarui tampilan untuk melihat kondisi terakhir; jangan ulangi aksi langsung.');
        } finally {
            // Definitive validation failures can be corrected; unknown outcomes
            // remain visibly locked until the explicit refresh.
            clearTimeout(timeout);
            if (originalLabel !== null) submitter.textContent = originalLabel;
            if (known) { unfreeze(); inflight.delete(row); }
        }
    });
})();
