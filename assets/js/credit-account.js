/* Customer details open in a scoped, server-rendered modal without leaving the directory. */
(() => {
    'use strict';
    const show = element => window.bootstrap.Modal.getOrCreateInstance(element).show();
    const initial = document.getElementById('creditAccountModal');
    const params = new URL(location.href).searchParams;
    if (initial && (!params.has('tab') || params.get('tab') === 'account') && window.bootstrap?.Modal) show(initial);
    document.addEventListener('click', async event => {
        const link = event.target.closest('[data-credit-open-account]');
        if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || !window.bootstrap?.Modal) return;
        event.preventDefault();
        if (link.getAttribute('aria-busy') === 'true') return;
        link.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(link.href, {credentials: 'same-origin', headers: {'Accept': 'text/html'}});
            if (!response.ok) throw new Error('Account unavailable');
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            const modal = page.getElementById('creditAccountModal');
            if (!modal) throw new Error('Account unavailable');
            const old = document.getElementById('creditAccountModal');
            if (old) { window.bootstrap.Modal.getInstance(old)?.dispose(); old.remove(); }
            document.body.append(document.importNode(modal, true));
            const element = document.getElementById('creditAccountModal');
            element.addEventListener('hidden.bs.modal', () => link.focus(), {once: true});
            show(element);
        } catch (error) {
            // The normal route retains authorization, session handling and error messages.
            window.location.assign(link.href);
        } finally { link.removeAttribute('aria-busy'); }
    });
})();
