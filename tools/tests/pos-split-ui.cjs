const assert=require('node:assert/strict'),fs=require('node:fs'),vm=require('node:vm');
const elements=new Map(),calls=[],queue=[],receipts=[];let loaded=0,opened=0;
const element=id=>{if(!elements.has(id))elements.set(id,{value:id==='paymentMethod'?'Cash':id==='modalTotalDue'?'':'0',textContent:id==='modalTotalDue'?'₱100.00':'',hidden:false,checked:false,classList:{toggle(){}},addEventListener(name,cb){this[name]=cb;},getAttribute(name){return this[name];},removeAttribute(name){delete this[name];},replaceChildren(){},add(){}});return elements.get(id);};
const $=()=>({hide(){},prop(){}});$.ajax=options=>{calls.push(options);assert.ok(queue.length,'Unexpected split API request');return queue.shift()();};
const display={closed:false,opener:{},location:{replace(url){this.url=url;}}};
const context={document:{getElementById:element,querySelectorAll:()=>[]},window:{open(){opened++;return display;}},$,posCheckoutKey:'original-key',getCsrfToken:()=> 'csrf',setTimeout:()=>1,clearTimeout(){},Option:function(){},confirm:()=>true,loadCart(){loaded++;},showReceiptModal(id){receipts.push(id);},Intl,
setPaymentMethod(method){element('paymentMethod').value=method;context.window.posQrSelection(method);}};
queue.push(async()=>({success:true,plan:null}));vm.runInNewContext(fs.readFileSync('assets/js/pos-split.js','utf8'),context);
const flush=()=>new Promise(r=>setImmediate(r));
(async()=>{
await flush();context.setPaymentMethod('Credit');assert.equal(element('posSplitCash').value,'0');assert.equal(element('posSplitQr').value,'0');assert.equal(element('posSplitCredit').value,'100.00');assert.equal(element('posSplitCredit').readOnly,true);assert.equal(element('checkoutBtn').textContent,'Charge full amount to credit');context.setPaymentMethod('Split');assert.equal(element('posSplitCredit').readOnly,false);element('posSplitCash').value='40';element('posSplitQr').value='60';element('posSplitCredit').value='0';element('posSplitCustomer').value='';
const pending={id:5,purpose:'sale',state:'pending',cash:'40.00',qr:'60.00',credit:'0.00',cash_confirmed:false,qr_confirmed:false,sale_id:null};
queue.push(async()=>({success:true,plan:pending,payment:{qr_image:'data:image/png;base64,AA==',display_url:'?route=pos_payment_display&token=read-only'}}));context.window.posSplitStart();assert.equal(opened,1);await flush();
assert.equal(calls[1].data.cash,'40');assert.equal(calls[1].data.qr,'60');assert.equal(calls[1].data.csrf_token,'csrf');assert.equal(element('checkoutBtn').disabled,true);assert.equal(element('posSplitCashConfirm').hidden,false);assert.equal(display.opener,null);assert.equal(receipts.length,0);
const before=calls.length;context.window.posSplitStart();assert.equal(calls.length,before,'pending plans never create another charge');
queue.push(async()=>({success:true,plan:{...pending,qr_confirmed:true}}));element('posSplitCheck').click();await flush();assert.equal(element('posSplitCancel').hidden,true,'QR already received cannot be discarded');assert.equal(element('posSplitQrImage').hidden,true);assert.equal(element('posSplitCashConfirm').hidden,false);assert.match(element('posSplitStatus').textContent,/remaining cash/);
queue.push(async()=>({success:true,plan:{...pending,state:'complete',cash_confirmed:true,qr_confirmed:true,sale_id:88},request_key:'new-key'}));element('posSplitCashConfirm').click();await flush();assert.deepEqual(receipts,[88]);assert.equal(loaded,1);assert.equal(context.posCheckoutKey,'new-key');assert.equal(element('paymentMethod').value,'Cash');
console.log('PASS: split UI sends exact allocations, locks pending plans, preserves paid QR portions and opens a receipt only after full settlement.');
})().catch(e=>{console.error(e);process.exitCode=1;});
