/* QR Ph transactions are verified server-side; the customer window is read-only. */
(() => {
    'use strict';
    let payment = null, busy = false, timer = null, customerWindow = null;
    const terminal = p => p && ['paid', 'cancelled', 'expired', 'refunded'].includes(p.state);
    const el = id => document.getElementById(id);
    function message(text, error = false) {
        el('posQrStatus').textContent = text;
        el('posQrStatus').classList.toggle('qr-error', error);
    }
    function render() {
        const pending = payment && !terminal(payment);
        const qr = el('paymentMethod').value === 'QR Ph' || pending;
        el('posQrPanel').hidden = !qr;
        $('#tenderedSection').toggle(!qr);
        if (qr) $('#presetsSection, #changeSection').hide();
        $('.pos-payment-option').prop('disabled', !!pending);
        el('posQrCheck').hidden = !pending;
        el('posQrTestBadge').hidden = payment?.mode !== 'test';
        el('posQrCancel').hidden = !pending || payment.state === 'review';
        el('posQrPreview').hidden = !payment?.qr_image || !pending;
        if (payment?.qr_image && pending) el('posQrPreview').src = payment.qr_image;
        else el('posQrPreview').removeAttribute('src');
        if (qr) {
            el('checkoutBtn').disabled = busy || !!pending || !(parseFloat(el('modalTotalDue').textContent.replace(/[^\d.]/g, '')) > 0);
            el('checkoutBtn').textContent = pending ? 'Waiting for PayMongo confirmation…' : 'Generate QR Ph payment';
        }
        el('posQrDisplay').disabled = busy;
        el('posQrCheck').disabled = busy;
        el('posQrCancel').disabled = busy;
    }
    function schedule() {
        clearTimeout(timer);
        if (payment && !terminal(payment)) timer = setTimeout(() => request('qr_status'), 5000);
    }
    function showCustomerWindow() {
        const target = payment && !terminal(payment) && payment.display_url ? payment.display_url : '?route=pos_payment_display&preparing=1';
        if (!customerWindow || customerWindow.closed) customerWindow = window.open(target, 'pos_qr_customer', 'popup,width=1100,height=850');
        else customerWindow.location.replace(target);
        if (!customerWindow) { message('Allow pop-ups, then click Open customer display again.', true); return; }
        // The dedicated display is read-only and cannot control the cashier window.
        try { customerWindow.opener = null; } catch (_) { /* Browser isolation policy. */ }
    }
    async function request(action) {
        if (busy) return;
        busy = true; render();
        try {
            const response = await $.ajax({url: '?route=ajax/pos_cart', method: 'POST', dataType: 'json', timeout: 90000,
                data: {action, request_key: posCheckoutKey, ...(payment ? {payment_id: payment.id} : {}), csrf_token: getCsrfToken()}});
            if (!response.success) throw new Error(response.message || 'Payment status is unavailable.');
            if (response.request_key) posCheckoutKey = response.request_key;
            const previous = payment;
            payment = response.payment;
            if(payment?.split){window.posSplitResume?.(payment.split);payment=null;return;}
            if (payment) {
                if (el('paymentMethod').value !== 'QR Ph' && !terminal(payment)) setPaymentMethod('QR Ph');
                if (!previous && !terminal(payment)) openPaymentModal();
                const status = {creating: 'Preparing QR code. Use Generate QR Ph payment to retry safely if preparation was interrupted.', pending: 'Waiting for the customer to pay. PayMongo will confirm payment automatically.', review: 'Payment received. The sale needs reconciliation. Do not charge the customer again. Check stock and shift setup, then check payment again.', refunded: 'PayMongo full refund has been reconciled. Do not collect another payment for this order.', paid: 'Payment confirmed by PayMongo.', cancelled: 'Payment cancelled by PayMongo. You can choose another payment method.', expired: 'Payment expired. You can generate a new QR code.'};
                message((payment.mode==='test'?'Test mode: use PayMongo simulation, not a banking app. ':'')+(status[payment.state] || 'Check payment status.'), payment.state === 'review');
                if (action === 'qr_start' && customerWindow && !customerWindow.closed) customerWindow.location.replace(payment.display_url);
                if (payment.state === 'paid' && (previous?.state !== 'paid' || action === 'qr_start')) {
                    if (response.updated_stocks) updateProductStocks(response.updated_stocks);
                    loadCart(); showReceiptModal(payment.sale_id);
                    // Reload catalog capacities when the receipt closes through the usual POS refresh flow.
                    document.dispatchEvent(new CustomEvent('pos:payment-confirmed', {detail: {saleId: payment.sale_id}}));
                }
                if (payment.state === 'refunded') {
                    loadCart(); closePaymentModal();
                    showWarningModal('PayMongo confirmed the full refund. This order will not be charged again.', 'Refund reconciled', 'Close', 'check_circle');
                    payment = null; setPaymentMethod('Cash');
                }
                if (payment && ['cancelled', 'expired'].includes(payment.state)) {
                    payment = null; setPaymentMethod('Cash'); loadCart();
                }
            }
        } catch (error) {
            message(error?.responseJSON?.message || error?.message || 'Connection interrupted. Check payment status before retrying; do not charge again.', true);
        } finally {
            busy = false; render(); schedule();
        }
    }
    window.posQrSelection = render;
    window.posQrRestore = () => { render(); if (payment && !terminal(payment)) setPaymentMethod('QR Ph'); };
    window.posQrStart = () => {
        if (payment && !terminal(payment) && payment.state !== 'creating') {showCustomerWindow(); return;}
        showCustomerWindow(); request('qr_start');
    };
    el('posQrDisplay').addEventListener('click', () => {
        if (payment && !terminal(payment)) showCustomerWindow(); else window.posQrStart();
    });
    el('posQrCheck').addEventListener('click', () => request(payment?.state === 'creating' ? 'qr_start' : 'qr_status'));
    el('posQrCancel').addEventListener('click', () => request('qr_cancel'));
    // Persistent server attempts recover across refreshes and lost responses.
    request('qr_status');
})();
