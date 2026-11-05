(() => {
    'use strict';const root=document.getElementById('creditRepayment');if(!root)return;
    const el=id=>document.getElementById(id);let plan=null,busy=false,timer,display;
    const key=()=>Array.from(crypto.getRandomValues(new Uint8Array(16)),v=>v.toString(16).padStart(2,'0')).join('');let requestKey=key();
    async function refreshHistory(){
        const response=await fetch(root.dataset.historyUrl,{credentials:'same-origin',cache:'no-store',headers:{Accept:'text/html'}});
        if(!response.ok)throw new Error('History could not be updated.');
        const page=new DOMParser().parseFromString(await response.text(),'text/html');
        const updated=page.getElementById('credit-panel-history');
        const current=el('credit-panel-history');
        if(!updated || !current)throw new Error('History could not be updated.');
        // Preserve the current tab state while replacing its authoritative server-rendered contents.
        current.replaceChildren(...Array.from(updated.childNodes,node=>document.importNode(node,true)));
        document.querySelectorAll('.credit-reverse-modal').forEach(modal=>{window.bootstrap?.Modal.getInstance(modal)?.dispose();modal.remove();});
        page.querySelectorAll('.credit-reverse-modal').forEach(modal=>document.body.append(document.importNode(modal,true)));
        const accountModal=el('creditAccountModal'),updatedAccount=page.getElementById('creditAccountModal');
        if(updatedAccount && !accountModal?.classList.contains('show')){
            if(accountModal){window.bootstrap?.Modal.getInstance(accountModal)?.dispose();accountModal.remove();}
            document.body.append(document.importNode(updatedAccount,true));
        }
    }
    async function send(action, fields={}){
        if(busy)return;busy=true;el('creditRepayStart').disabled=true;
        try{
            const data=new URLSearchParams({action,csrf_token:document.querySelector('meta[name="csrf-token"]').content,request_key:requestKey,branch_id:root.dataset.branch,...(plan?{order_id:plan.id}:{}),...fields});
            const response=await fetch('?route=ajax/split_payment',{method:'POST',body:data,credentials:'same-origin'});const r=await response.json();if(!r.success){if(r.plan)plan=r.plan;throw new Error(r.message);}
            if(r.plan){plan=r.plan;if(plan.purpose!=='repayment' || String(plan.account_id)!==root.dataset.account){el('creditRepayStatus').textContent='Another sale or customer repayment is in progress. Resume that transaction before starting this repayment.';return;}}el('creditRepayActions').replaceChildren();
            if(r.payment?.display_url&&display&&!display.closed)display.location.replace(r.payment.display_url);
            if(plan?.state==='complete'){
                const totals=r.credit_totals;
                if(!totals || !Number.isSafeInteger(Number(totals.debt)) || !Number.isSafeInteger(Number(totals.available)))throw new Error('Payment confirmed. The latest balance could not be loaded; check the account before collecting again.');
                const money=cents=>new Intl.NumberFormat('en-PH',{style:'currency',currency:'PHP'}).format(Number(cents)/100);
                root.dataset.debt=(Number(totals.debt)/100).toFixed(2);
                el('creditRepayBalance').textContent=money(totals.debt);
                const row=document.querySelector(`[data-credit-account-row="${root.dataset.account}"]`);
                if(row){row.querySelector('[data-label="Outstanding"]').textContent=money(totals.debt);row.querySelector('[data-label="Available"]').textContent=money(totals.available);}
                ['creditRepayCash','creditRepayQr'].forEach(id=>{el(id).value='0';el(id).max=root.dataset.debt;});
                el('creditRepayConfirm').checked=false;
                el('creditRepayStatus').textContent='';el('creditRepayReceipt').textContent='';
                const message=`Repayment of PHP ${plan.total} confirmed. Outstanding balance: ${money(totals.debt)}.`;
                if(window.showToast)window.showToast(message,'success');else el('creditRepayStatus').textContent=message;
                plan=null;requestKey=key();el('creditRepayStart').hidden=Number(totals.debt)===0;
                try{await refreshHistory();}catch(error){
                    const warning='Payment was successful, but history could not be updated. Reopen the history tab to check it; do not collect this payment again.';
                    if(window.showToast)window.showToast(warning,'warning');else el('creditRepayStatus').textContent=warning;
                }
                return;
            }
            if(plan?.state==='refunded'){el('creditRepayStatus').textContent='Repayment refund reconciled. The outstanding debt has been restored.';plan=null;requestKey=key();return;}
            if(plan?.state==='cancelled'){el('creditRepayStatus').textContent='Repayment cancelled.';plan=null;requestKey=key();return;}
            if(plan){el('creditRepayStatus').textContent=plan.qr_confirmed?'QR received. Confirm remaining cash.':plan.state==='review'?'Return the recorded cash to cancel this collection.':'Repayment is pending provider/cash confirmation.';
                const button=(label,action)=>{const b=document.createElement('button');b.type='button';b.className='btn btn-outline-primary';b.textContent=label;b.addEventListener('click',()=>{if(action==='qr'){display=window.open('?route=pos_payment_display&preparing=1','pos_qr_customer','popup,width=1100,height=850');if(display)display.opener=null;}if(action==='cash'&&!confirm('Confirm the allocated cash has been received.'))return;if(action==='return_cash'&&!confirm('Confirm the allocated cash has been returned.'))return;send(action);});el('creditRepayActions').append(b);};
                if(!plan.cash_confirmed&&Number(plan.cash)>0)button('Confirm cash received','cash');if(!plan.qr_confirmed&&Number(plan.qr)>0&&plan.state==='pending')button('Open customer QR display','qr');button('Check status','status');if(!plan.qr_confirmed)button(plan.state==='review'?'Confirm cash returned':'Cancel repayment',plan.state==='review'?'return_cash':'cancel');
            }
        }catch(e){
            const message=e.message||'Check payment status before collecting again.';
            if(message==='Confirm the allocated cash has been received.' && window.showToast){el('creditRepayStatus').textContent='';window.showToast(message,'warning');el('creditRepayConfirm').focus();}
            else el('creditRepayStatus').textContent=message;
            if(plan){el('creditRepayActions').replaceChildren();for(const [label,action] of [['Check payment status','status'],['Retry QR preparation','qr'],['Cancel unresolved repayment','cancel']]){const button=document.createElement('button');button.type='button';button.className='btn btn-outline-primary';button.textContent=label;button.addEventListener('click',()=>send(action));el('creditRepayActions').append(button);}}
        }
        finally{busy=false;el('creditRepayStart').disabled=!!plan;clearTimeout(timer);if(plan)timer=setTimeout(()=>send('status'),5000);}
    }
    el('creditRepayStart').addEventListener('click',()=>{
        if(Number(el('creditRepayCash').value)>0 && !el('creditRepayConfirm').checked){
            el('creditRepayStatus').textContent='';
            if(window.showToast)window.showToast('Confirm the allocated cash has been received.','warning');
            else el('creditRepayStatus').textContent='Confirm the allocated cash has been received.';
            el('creditRepayConfirm').focus();return;
        }
        const qr=el('creditRepayQr').value||'0';if(Number(qr)>0){display=window.open('?route=pos_payment_display&preparing=1','pos_qr_customer','popup,width=1100,height=850');if(display)display.opener=null;}send('start',{purpose:'repayment',account_id:root.dataset.account,cash:el('creditRepayCash').value||'0',qr,credit:'0',cash_received:el('creditRepayConfirm').checked?'1':''});});
    send('status');
})();
