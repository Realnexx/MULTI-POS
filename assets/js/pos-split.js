(() => {
    'use strict';
    const el = id => document.getElementById(id);
    if (!el('posSplitPanel')) return;
    let plan = null, busy = false, timer, customerWindow, receiptShown = null;
    const active = () => plan && ['pending', 'review'].includes(plan.state);
    const selected = () => ['Split', 'Credit'].includes(el('paymentMethod').value);
    const money = cents => new Intl.NumberFormat('en-PH', {style:'currency', currency:'PHP'}).format(cents / 100);
    const cents = value => Math.round((Number(value) || 0) * 100);
    function status(text, error = false) {el('posSplitStatus').textContent = text;el('posSplitStatus').classList.toggle('is-error', error);}
    function render() {
        const show = selected() || active();el('posSplitPanel').hidden = !show;
        const creditOnly=el('paymentMethod').value==='Credit' && !active();
        if(creditOnly){el('posSplitCash').value='0';el('posSplitQr').value='0';el('posSplitCredit').value=(cents(el('modalTotalDue').textContent.replace(/[^\d.]/g,''))/100).toFixed(2);}
        ['posSplitCash','posSplitQr','posSplitCredit'].forEach(id=>el(id).readOnly=creditOnly);
        el('posSplitCashReceived').closest?.('label')?.toggleAttribute('hidden',creditOnly);
        if (show) {
            el('posQrPanel').hidden = true;$('#tenderedSection, #presetsSection, #changeSection').hide();
            $('.pos-payment-option').prop('disabled', !!active());
            el('checkoutBtn').textContent = active() ? 'Payment plan in progress' : creditOnly ? 'Charge full amount to credit' : 'Start payment plan';
            el('checkoutBtn').disabled = busy || !!active();
        }
        el('posSplitFields').hidden = !!active();el('posSplitActions').hidden = !active();
        el('posSplitCashConfirm').hidden = !active() || plan.cash_confirmed || Number(plan.cash) === 0 || plan.state !== 'pending';
        el('posSplitQrOpen').hidden = !active() || !Number(plan.qr) || plan.qr_confirmed || plan.state !== 'pending';
        el('posSplitCancel').hidden = !active() || plan.qr_confirmed || plan.state !== 'pending';
        el('posSplitReturn').hidden = !active() || plan.state !== 'review' || plan.qr_confirmed;
        el('posSplitCheck').hidden = !active();
        el('posSplitQrImage').hidden = !el('posSplitQrImage').getAttribute('src') || !active() || plan.qr_confirmed;
        if (active()) {
            el('posSplitBreakdown').textContent = `Cash ${money(cents(plan.cash))} ${plan.cash_confirmed?'received':'remaining'} · QR Ph ${money(cents(plan.qr))} ${plan.qr_confirmed?'received':'pending'} · Credit ${money(cents(plan.credit))}`;
        } else {
            const total = cents(el('modalTotalDue').textContent.replace(/[^\d.]/g,''));
            const allocated = cents(el('posSplitCash').value) + cents(el('posSplitQr').value) + cents(el('posSplitCredit').value);
            el('posSplitBreakdown').textContent = `Allocated ${money(allocated)} · Remaining to allocate ${money(total-allocated)}`;
        }
        document.querySelectorAll('#posSplitActions button').forEach(button => button.disabled = busy);
    }
    function paymentWindow(payment) {
        if (!customerWindow || customerWindow.closed) customerWindow = window.open(payment?.display_url || '?route=pos_payment_display&preparing=1','pos_qr_customer','popup,width=1100,height=850');
        else if (payment?.display_url) customerWindow.location.replace(payment.display_url);
        try {if(customerWindow)customerWindow.opener=null;} catch (_) {}
    }
    async function api(action, fields = {}) {
        if (busy) return;busy = true;render();
        try {
            const response = await $.ajax({url:'?route=ajax/split_payment',method:'POST',dataType:'json',timeout:90000,data:{action,csrf_token:getCsrfToken(),request_key:posCheckoutKey,...(plan?{order_id:plan.id}:{}),...fields}});
            if(!response.success && response.plan)plan=response.plan;
            if (!response.success) throw new Error(response.message || 'Payment action failed.');
            if (response.request_key) posCheckoutKey=response.request_key;
            if (response.plan) {plan=response.plan;if(plan.purpose!=='sale'){status('A credit repayment is pending. Resume it from Customer Credit / Utang before making a sale.',true);return;}}
            el('posSplitTestNotice').hidden=response.payment?.mode!=='test';
            if (response.payment?.qr_image) {el('posSplitQrImage').src=response.payment.qr_image;if(customerWindow&&!customerWindow.closed)customerWindow.location.replace(response.payment.display_url);}
            if (active()) {
                if(!selected())setPaymentMethod('Split');
                status(plan.state==='review'?'QR cancelled. Return the recorded cash before releasing this plan. An authorized cashier must confirm the cash return.':plan.qr_confirmed?'QR portion received. Collect and confirm the remaining cash; do not charge the QR portion again.':'Payment plan saved. Confirm cash when received and open the customer QR display.');
            }
            if (plan?.state==='complete') {
                if(plan.sale_id && receiptShown!==plan.sale_id){receiptShown=plan.sale_id;loadCart();showReceiptModal(plan.sale_id);}
                plan=null;el('posSplitQrImage').removeAttribute('src');setPaymentMethod('Cash');
            } else if (plan?.state==='refunded') {status('Payment refunded and credit reservations released.');plan=null;el('posSplitQrImage').removeAttribute('src');setPaymentMethod('Cash');loadCart();}
            else if (plan?.state==='cancelled') {status('Payment plan cancelled. Recorded cash has been returned where applicable.');plan=null;el('posSplitQrImage').removeAttribute('src');setPaymentMethod('Cash');loadCart();}
        } catch(error) {status(error?.responseJSON?.message || error.message || 'Connection interrupted. Check status before collecting more money.',true);}
        finally {busy=false;render();clearTimeout(timer);if(active())timer=setTimeout(()=>api('status'),5000);}
    }
    const previousSelection=window.posQrSelection;
    window.posQrSelection=method=>{previousSelection?.(method);render();if(method==='Credit'&&!active())status('The full order will be charged to the selected customer’s approved credit. No cash or QR payment is required.');};
    window.posSplitResume=p=>{plan=p;if(!selected())setPaymentMethod('Split');render();api('status');};
    window.posSplitOpen=()=>{render();if(active())setPaymentMethod('Split');};
    window.posSplitStart=async()=>{
        if(active()||busy)return;
        if(Number(el('posSplitQr').value)>0)paymentWindow();
        if(Number(el('posSplitCredit').value)>0 && !el('posSplitCustomer').value && el('posSplitNewName').value.trim()){
            busy=true;render();try{const customer=await $.ajax({url:'?route=ajax/split_payment',method:'POST',dataType:'json',data:{action:'create_customer',name:el('posSplitNewName').value,email:el('posSplitNewEmail').value,phone:el('posSplitNewPhone').value,csrf_token:getCsrfToken()}});if(!customer.success)throw new Error(customer.message);el('posSplitCustomer').add(new Option(el('posSplitNewName').value,customer.account_id,true,true));}catch(e){status(e.message,true);busy=false;render();return;}busy=false;
        }
        api('start',{cash:el('posSplitCash').value||'0',qr:el('posSplitQr').value||'0',credit:el('posSplitCredit').value||'0',account_id:el('posSplitCustomer').value,cash_received:el('posSplitCashReceived').checked?'1':''});
    };
    el('posSplitCashConfirm').addEventListener('click',()=>api('cash'));
    el('posSplitCheck').addEventListener('click',()=>api('status'));
    el('posSplitCancel').addEventListener('click',()=>api('cancel'));
    el('posSplitReturn').addEventListener('click',()=>{if(confirm('Confirm you have returned the allocated cash to the customer.'))api('return_cash');});
    el('posSplitQrOpen').addEventListener('click',()=>{paymentWindow();api('qr');});
    ['posSplitCash','posSplitQr','posSplitCredit'].forEach(id=>el(id).addEventListener('input',render));
    let searchTimer, sequence=0;
    el('posSplitSearch').addEventListener('input',()=>{clearTimeout(searchTimer);const version=++sequence;searchTimer=setTimeout(async()=>{
        try {const r=await $.ajax({url:'?route=ajax/split_payment',method:'POST',dataType:'json',data:{action:'customers',query:el('posSplitSearch').value,csrf_token:getCsrfToken()}});if(version!==sequence)return;if(!r.success)throw new Error(r.message);el('posSplitCustomer').replaceChildren(new Option('Select customer',''));for(const c of r.customers)el('posSplitCustomer').add(new Option(`${c.name} · available ${money(c.credit.available)} · ${c.status}`,c.id));}catch(e){status(e.message,true);}
    },300);});
    el('posSplitCreateCustomer').addEventListener('click',async()=>{
        try{const r=await $.ajax({url:'?route=ajax/split_payment',method:'POST',dataType:'json',data:{action:'create_customer',name:el('posSplitNewName').value,email:el('posSplitNewEmail').value,phone:el('posSplitNewPhone').value,csrf_token:getCsrfToken()}});if(!r.success)throw new Error(r.message);el('posSplitCustomer').add(new Option(el('posSplitNewName').value,r.account_id,true,true));status(r.message);}catch(e){status(e.message,true);}
    });
    api('status');
})();
