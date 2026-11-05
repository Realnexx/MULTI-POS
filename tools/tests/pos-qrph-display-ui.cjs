const assert = require('node:assert/strict');
const vm = require('node:vm');
const fs = require('node:fs');
const source = fs.readFileSync('assets/js/pos-qrph-display.js', 'utf8');

function display(mode, responses = []) {
    const elements = new Map(), timers = [];
    let fetches = 0;
    function el(id) {
        if (!elements.has(id)) elements.set(id, {hidden: false, textContent: '', lastChild: {textContent: ''}, setAttribute(name, value) {this[name] = value;}, removeAttribute(name) {delete this[name];}, addEventListener() {}});
        return elements.get(id);
    }
    const context = {URL, Intl, location: {href: 'https://store.example/pos/?route=pos_payment_display&token=example'},
        document: {body: {dataset: {displayMode: mode, state: 'creating'}}, getElementById: el, addEventListener() {}},
        clearTimeout() {}, setTimeout(fn) {timers.push(fn);return timers.length;},
        async fetch(url, options) {fetches++;assert.equal(options.credentials, 'omit');assert.ok(responses.length, 'Unexpected poll');return responses.shift()();}};
    vm.runInNewContext(source, context);
    return {context, el, timers, fetches: () => fetches};
}
const success = p => async () => ({ok: true, status: 200, json: async () => ({payment: p})});
const flush = () => new Promise(resolve => setImmediate(resolve));
(async () => {
    const loading = display('preparing');
    assert.equal(loading.fetches(), 0, 'loading display must never create, verify or poll a payment');
    assert.equal(loading.el('qr-title').textContent, 'Preparing your payment');
    assert.equal(loading.el('qr-code').hidden, true);
    assert.equal(loading.el('qr-loading-visual').hidden, false);
    const pending = {state: 'pending', amount: '100.00', mode: 'test', qr_image: 'data:image/png;base64,AA=='};
    const live = display('payment', [success(pending), async () => {throw new Error('offline');}, success({...pending, state: 'paid', qr_image: null})]);
    await flush();
    assert.equal(live.el('qr-code').hidden, false);
    assert.equal(live.el('qr-code').src, pending.qr_image);
    assert.equal(live.el('qr-loading-visual').hidden, true);
    assert.match(live.el('qr-amount').textContent, /100\.00/);
    await live.timers.shift()();await flush();
    assert.equal(live.context.document.body.dataset.state, 'connection');
    assert.equal(live.el('qr-code').hidden, true, 'connection failure hides a potentially stale QR');
    assert.equal(live.el('qr-code').src, undefined);
    await live.timers.shift()();await flush();
    assert.equal(live.context.document.body.dataset.state, 'paid');
    assert.equal(live.el('qr-title').textContent, 'Payment successful');
    assert.equal(live.el('qr-code').hidden, true);
    assert.equal(live.el('qr-result-visual').hidden, false);
    for (const state of ['cancelled', 'expired', 'refunded', 'review']) {
        const view = display('payment', [success({...pending, state, qr_image: pending.qr_image})]);await flush();
        assert.equal(view.el('qr-code').hidden, true, `${state} never displays a payable code`);
        assert.notEqual(view.el('qr-title').textContent, 'Payment successful');
    }
    console.log('PASS: customer loading screen makes no payment requests; QR, reconnecting, confirmed, review and cancellation states remain accurate.');
})().catch(error => {console.error(error);process.exitCode = 1;});
