(() => {
 'use strict';
 function init(){
 const element=document.getElementById('pmCheckoutsTable');if(!element||!window.jQuery?.fn.DataTable)return;
 const esc=value=>String(value??'').replace(/[&<>"']/g,char=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char]));
 const text=(data,type)=>type==='display'?esc(data):data;
 const table=jQuery(element).DataTable({serverSide:true,processing:true,autoWidth:false,pageLength:10,lengthMenu:[10,25,50],order:[[5,'desc']],ajax:{url:element.dataset.endpoint,type:'GET'},columns:[
 {data:'tracking_number',render:text},{data:'branch_name',defaultContent:'—',render:text},
 {data:'mode',render:(d,t)=>t==='display'?'<span class="pm-mode">'+esc(d)+'</span>':d},
 {data:'amount_cents',render:(d,t)=>t==='display'?new Intl.NumberFormat('en-PH',{style:'currency',currency:'PHP'}).format(Number(d)/100):d},
 {data:'state',render:(d,t)=>t==='display'?'<span class="pm-state">'+esc(d).replace(/_/g,' ')+'</span>':d},
 {data:'created_at',render:text},
 {data:null,orderable:false,searchable:false,render:(d,t)=>{if(t!=='display'||!d.can_check)return '—';return '<form method="post" action="'+esc(element.dataset.action)+'" class="pm-checkout-actions"><input type="hidden" name="csrf_token" value="'+esc(document.querySelector('meta[name="csrf-token"]').content)+'"><input type="hidden" name="setting_category" value="paymongo"><input type="hidden" name="paymongo[payment_id]" value="'+Number(d.id)+'"><button class="btn btn-outline-primary" name="paymongo[action]" value="reconcile"><i class="ti ti-refresh" aria-hidden="true"></i> Check status</button>'+(d.can_expire?'<button class="btn btn-outline-danger" name="paymongo[action]" value="expire"><i class="ti ti-clock-x" aria-hidden="true"></i> Expire checkout</button>':'')+'</form>';}}
 ],createdRow:row=>[...row.cells].forEach((cell,i)=>cell.dataset.label=['Order','Branch','Mode','Amount','Status','Created','Actions'][i]),language:{search:'',searchPlaceholder:'Search orders, branches or status',emptyTable:'No payment attempts found.'}});
 document.getElementById('pmCheckoutReload').addEventListener('click',()=>table.ajax.reload(null,false));
 document.querySelector('[data-bs-target="#tab-paymongo"]')?.addEventListener('shown.bs.tab',()=>table.columns.adjust());
 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
})();
