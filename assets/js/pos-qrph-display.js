(() => {
    'use strict';
    const byId = id => document.getElementById(id);
    const endpoint = new URL(location.href);
    endpoint.searchParams.set('format', 'json');
    let timer;
    const states = {
        creating: {label: 'Getting ready', title: 'Preparing your payment', help: 'We’re getting your QR code ready. Please wait a moment.', status: 'Waiting for your cashier…'},
        pending: {label: 'Ready to scan', title: 'Scan to pay', help: 'Open your banking or e-wallet app and scan the code above.', status: 'Waiting for payment confirmation…'},
        paid: {label: 'Payment verified', title: 'Payment successful', help: 'Thank you! Your payment has been confirmed.', status: 'You’re all set. Your cashier will assist you next.'},
        received: {label: 'QR payment received', title: 'QR portion received', help: 'Please pay the remaining portion with your cashier.', status: 'Do not scan or pay this QR code again.'},
        review: {label: 'Payment received', title: 'Your payment is received', help: 'Your cashier is finalizing the order. Please wait.', status: 'Do not pay again. Please speak to your cashier.'},
        refunded: {label: 'Refund verified', title: 'Full refund confirmed', help: 'PayMongo has confirmed the full refund.', status: 'Please speak to your cashier for assistance.'},
        cancelled: {label: 'Cancelled', title: 'Payment cancelled', help: 'This QR code is no longer available for payment.', status: 'Please speak to your cashier before trying again.'},
        expired: {label: 'Expired', title: 'This payment has expired', help: 'Please ask your cashier to check this payment.', status: 'Do not use a saved copy of this QR code.'},
        unavailable: {label: 'Unavailable', title: 'Payment display unavailable', help: 'Please ask your cashier to reopen the customer display.', status: 'We cannot confirm this payment from this screen.'},
        connection: {label: 'Reconnecting', title: 'Checking your connection', help: 'Please wait while we check the payment status.', status: 'Do not pay again until your cashier confirms the status.'}
    };
    function showState(state, image = null) {
        const name = Object.prototype.hasOwnProperty.call(states, state) ? state : 'unavailable';
        const config = states[name];
        document.body.dataset.state = name;
        byId('qr-state-label').lastChild.textContent = config.label;
        byId('qr-title').textContent = config.title;
        byId('qr-help').textContent = config.help;
        byId('qr-customer-status').textContent = config.status;
        const scanning = name === 'pending' && typeof image === 'string' && /^data:image\/(png|jpeg);base64,/.test(image);
        byId('qr-code').hidden = !scanning;
        if (scanning) byId('qr-code').src = image;
        else byId('qr-code').removeAttribute('src');
        byId('qr-loading-visual').hidden = scanning || !['creating', 'pending'].includes(name);
        byId('qr-result-visual').hidden = scanning || ['creating', 'pending'].includes(name);
        byId('qr-placeholder').hidden = scanning;
        byId('qr-placeholder').textContent = ['creating', 'pending'].includes(name) ? 'Your QR code will appear here' : name === 'paid' ? 'Verified with PayMongo' : name === 'review' ? 'Payment received — please do not pay again' : 'Your cashier is here to help';
        const paths = {paid: 'm13 24 8 8 15-16', review: 'M24 12v15m0 6v3', connection: 'M24 12v15m0 6v3', refunded: 'M16 13 7 22l9 9M8 22h21a10 10 0 0 1 0 20', cancelled: 'm15 15 18 18m0-18L15 33', expired: 'M24 12v13l9 5', unavailable: 'M24 12v15m0 6v3'};
        byId('qr-result-path').setAttribute('d', paths[name] || paths.unavailable);
    }
    async function refresh() {
        clearTimeout(timer);
        try {
            const response = await fetch(endpoint, {cache: 'no-store', credentials: 'omit'});
            if (response.status === 404 || response.status === 403) {showState('unavailable');return;}
            if (!response.ok) throw new Error('Payment status unavailable');
            const {payment: p} = await response.json();
            if (!p) {showState('unavailable');return;}
            byId('qr-mode').hidden = p.mode !== 'test';
            byId('qr-amount').textContent = new Intl.NumberFormat('en-PH', {style: 'currency', currency: 'PHP'}).format(Number(p.amount));
            showState(p.state, p.qr_image);
            if (['creating', 'pending', 'received', 'review'].includes(p.state)) timer = setTimeout(refresh, 3000);
        } catch (_) {
            // Hide a stale code until the server can confirm the current state again.
            showState('connection');
            timer = setTimeout(refresh, 5000);
        }
    }
    const fullscreen = byId('qr-fullscreen');
    fullscreen.addEventListener('click', async () => {
        try { if (!document.fullscreenElement) await document.documentElement.requestFullscreen(); else await document.exitFullscreen(); }
        catch (_) {byId('qr-customer-status').textContent = 'Full screen is unavailable. You can still scan and pay from this window.';}
    });
    document.addEventListener('fullscreenchange', () => {
        const label = fullscreen.querySelector('span');
        label.textContent = document.fullscreenElement ? 'Exit full screen' : 'Full screen';
        fullscreen.setAttribute('aria-label', label.textContent);
    });
    if (document.body.dataset.displayMode === 'preparing') {
        showState('creating');
        timer = setTimeout(() => {
            byId('qr-help').textContent = 'This is taking a little longer. Your cashier is checking the payment connection.';
            byId('qr-customer-status').textContent = 'Please wait for a QR code before paying.';
        }, 25000);
    } else if (document.body.dataset.state === 'unavailable') showState('unavailable');
    else refresh();
})();
