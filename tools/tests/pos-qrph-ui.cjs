const assert = require('node:assert/strict');
const vm = require('node:vm');
const fs = require('node:fs');

async function test() {
    const elements = new Map(), calls = [], receipts = [], timers = [];
    let queued = [], opened = 0, loads = 0, stocks = 0;
    function element(id) {
        if (!elements.has(id)) elements.set(id, {hidden: false, disabled: false, value: id === 'paymentMethod' ? 'Cash' : '', textContent: id === 'modalTotalDue' ? '₱100.00' : '', classList: {toggle() {}}, removeAttribute(name) {delete this[name];}, addEventListener(name, callback) {this[name] = callback;}});
        return elements.get(id);
    }
    const customer = {closed: false, opener: {}, document: {body: {}}, location: {replace(url) {this.url = url;}}};
    const $ = () => ({toggle() {}, hide() {}, prop() {}});
    $.ajax = data => {
        calls.push(data);
        assert.ok(queued.length, 'unexpected API call');
        return queued.shift()();
    };
    const pending = {id: 9, state: 'pending', mode: 'test', amount: '100.00', qr_image: 'data:image/png;base64,AA==', display_url: '?route=pos_payment_display&token=read-only'};
    queued.push(async () => ({success: true, payment: null}));
    const context = {document: {getElementById: element, dispatchEvent() {}}, $, posCheckoutKey: 'original', getCsrfToken: () => 'csrf',
        setTimeout: fn => {timers.push(fn);return timers.length;}, clearTimeout() {}, CustomEvent: function() {},
        loadCart: () => loads++, showReceiptModal: id => receipts.push(id), updateProductStocks: () => stocks++,
        setPaymentMethod(method) {element('paymentMethod').value = method;context.window.posQrSelection(method);},
        openPaymentModal() {context.window.posQrRestore();},
        window: {open(target) {assert.match(target,/route=pos_payment_display&preparing=1/,'popup opens the designed loading screen');opened++;assert.equal(calls.length, 1, 'popup opens synchronously before payment API');return customer;}}};
    vm.runInNewContext(fs.readFileSync('assets/js/pos-qrph.js', 'utf8'), context);
    const flush = () => new Promise(resolve => setImmediate(resolve));
    await flush();
    assert.equal(calls[0].data.action, 'qr_status');
    assert.equal(calls[0].data.csrf_token, 'csrf');
    context.setPaymentMethod('QR Ph');
    queued.push(async () => ({success: true, payment: pending}));
    context.window.posQrStart();
    assert.equal(opened, 1);
    await flush();
    assert.equal(customer.opener, null);
    assert.equal(customer.location.url, pending.display_url);
    assert.equal(receipts.length, 0, 'QR generation must not mark payment paid');
    assert.equal(element('checkoutBtn').disabled, true);
    const count = calls.length;
    context.window.posQrStart();
    assert.equal(calls.length, count, 'opening an existing display never starts another charge');
    queued.push(async () => ({success: false, message: 'Provider could not cancel'}));
    element('posQrCancel').click();await flush();
    assert.equal(element('checkoutBtn').disabled, true, 'failed cancellation keeps checkout locked');
    assert.match(element('posQrStatus').textContent, /could not cancel/);
    queued.push(async () => ({success: true, payment: {...pending, state: 'paid', qr_image: null, sale_id: 72}, request_key: 'next-cart', updated_stocks: []}));
    element('posQrCheck').click();await flush();
    assert.deepEqual(receipts, [72]);
    assert.equal(context.posCheckoutKey, 'next-cart');
    assert.equal(loads, 1);
    assert.equal(stocks, 1);
    assert.equal(element('posQrPreview').hidden, true);
    console.log('PASS: QR Ph UI opens display before network, resumes pending payments, preserves cancellation locks and renders a receipt only after server confirmation.');
}
test().catch(error => {console.error(error);process.exitCode = 1;});
