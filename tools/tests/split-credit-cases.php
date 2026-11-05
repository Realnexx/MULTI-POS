<?php
require_once $workspace.'/models/SplitPayment.php';
// QR mock from pos-qrph-cases.php remains installed; all rows live in a disposable DB.
$creditAdminFixture=RecipeInventory::rows('SELECT id FROM users WHERE id=2')[0]??null;
if(!$creditAdminFixture){RecipeInventory::query("INSERT INTO users(id,name,email,password,branch_id) VALUES(2,'Credit owner','credit-owner@invalid.local','not-a-login',1)");RecipeInventory::query("INSERT INTO roles(id,name) VALUES(2,'Superadmin')");RecipeInventory::query('INSERT INTO user_roles(user_id,role_id) VALUES(2,2)');}
RecipeInventory::query("INSERT IGNORE INTO permissions(name,description,module) VALUES('refund_sales','Refund sales','POS')");
RecipeInventory::query("INSERT IGNORE INTO role_permissions(role_id,permission_id) SELECT 6150,id FROM permissions WHERE module='Customer Credit' OR name IN ('use_split_payments','refund_sales')");
$_SESSION['user']=['id'=>2,'branch_id'=>1];CustomerCredit::bind(1,2);
RecipeInventory::query("INSERT INTO users(id,name,email,password,branch_id) VALUES(6201,'Credit customer','linked-credit@invalid.local','not-a-login',NULL)");
$_SESSION['user']=['id'=>$qrActor,'branch_id'=>1];$_SESSION['pos_branch_id']=1;
Setting::set('pos_drawer_integration','0','security');Setting::set('tax_enabled','0','financial');Setting::set('service_charge_enabled','0','financial');
Product::adjust_stock($qrProduct,$qrActor,'stock_in','50','Split test fixture',null,null,1);
$account=CustomerCredit::create(1,'Credit customer','linked-credit@invalid.local','09123456001');
check((int)CustomerCredit::account($account)['user_id']===6201,'credit profile links to the existing customer user without creating a password or staff role');
check(CustomerCredit::account($account)['status']==='disabled' && CustomerCredit::totals($account)['available']===0,'new credit profiles start disabled with a zero limit');
check(CustomerCredit::create(1,'Credit customer','linked-credit@invalid.local','09123456001')===$account,'repeated customer creation matches one business-scoped profile');
CustomerCredit::setLimit($account,'500','active',30,'Initial reviewed limit');
$splitFixture=function($cash,$qr,$credit,$purpose='sale',$acct=null)use($qrReset,$account){$qrReset();return ['request_key'=>$_SESSION['pos_checkout_key'],'cash'=>$cash,'qr'=>$qr,'credit'=>$credit,'account_id'=>$acct??$account,'purpose'=>$purpose,'branch_id'=>1,'cash_received'=>'1'];};
$params=$splitFixture('40','0','60');$balance=RecipeInventory::balance($qrProduct,1);$split=SplitPayment::start($params);
check($split['state']==='complete' && $split['sale_id'] && CustomerCredit::totals($account)['debt']===6000 && RecipeInventory::balance($qrProduct,1)===$balance-10000,'Cash plus credit creates one sale, one debt and one stock deduction');
$parts=SplitPayment::parts($split['sale_id']);check(count($parts)===2 && array_sum(array_column($parts,'amount_cents'))===10000,'receipt payment parts reconcile exactly to the sale total');
check(SplitPayment::start($params)['sale_id']===$split['sale_id'] && CustomerCredit::totals($account)['debt']===6000,'replayed split checkout never creates a second debt or sale');
reject(function()use($splitFixture){SplitPayment::start($splitFixture('10','0','0'));},'underallocated payment plans are rejected');
reject(function()use($splitFixture){SplitPayment::start($splitFixture('0','0','600'));},'credit allocations cannot exceed the actual sale total');
CustomerCredit::setLimit($account,'60','active',30,'Reduce remaining available credit');
reject(function()use($splitFixture){SplitPayment::start($splitFixture('0','0','100'));},'available credit cannot be reused when the approved limit is already consumed');
CustomerCredit::setLimit($account,'500','active',30,'Restore reviewed credit limit');
$params=$splitFixture('40','60','0');$plan=SplitPayment::start($params);$q=PosQrPayment::start($plan['id']);$row=PosQrPayment::active($qrActor);$qrPaid($row['intent_id']);$r=PosQrPayment::verify($row['id'],true);
check($r['state']==='received' && !$r['sale_id'] && !SplitPayment::owned($plan['id'])['cash_confirmed'],'QR-first split preserves received money and waits for the remaining cash');
reject(function()use($plan){SplitPayment::cancel($plan['id']);},'paid QR portion cannot be discarded by cancelling a split plan');
SplitPayment::confirmCash($plan['id']);$r=PosQrPayment::verify($q['id'],true);
check($r['state']==='paid' && SplitPayment::owned($plan['id'])['state']==='complete','QR-first then Cash completes only after cash is confirmed');
check(count(SplitPayment::parts($r['sale_id']))===2,'QR plus cash sale records both payment components');
$plan=SplitPayment::start($splitFixture('0','30','70'));$q=PosQrPayment::start($plan['id']);$row=PosQrPayment::active($qrActor);$creditBefore=CustomerCredit::totals($account);
check($creditBefore['held']===7000,'pending QR plus credit reserves the credit allocation across refreshes');
$qrPaid($row['intent_id']);$r=PosQrPayment::verify($q['id'],true);
check($r['state']==='paid' && CustomerCredit::totals($account)['held']===0 && CustomerCredit::totals($account)['debt']===13000,'QR plus credit converts its reservation into debt exactly once');
// Cash-first with a real drawer and three-way allocations.
Setting::set('pos_drawer_integration','1','security');$shift=CashShift::open($qrRegister,$qrActor,'100',bin2hex(random_bytes(16)));
$plan=SplitPayment::start($splitFixture('20','30','50'));$q=PosQrPayment::start($plan['id']);SplitPayment::confirmCash($plan['id']);$row=PosQrPayment::active($qrActor);
check(CashShift::detail($shift)['totals']['expected_cents']===12000,'cash-first partial collection is recorded immediately while QR remains pending');
reject(function()use($shift){CashShift::close($shift,'120','',bin2hex(random_bytes(16)));},'unresolved split plans prevent the original shift from closing');
$qrPaid($row['intent_id']);$r=PosQrPayment::verify($q['id'],true);PosQrPayment::verify($q['id'],true);$totals=CashShift::detail($shift)['totals'];
check($r['state']==='paid' && $totals['expected_cents']===12000 && $totals['cash_sales_cents']===2000 && $totals['electronic_sales_cents']===3000,'three-way completion records only cash and QR collections in the drawer, never the credit portion');
$plan=SplitPayment::start($splitFixture('20','80','0'));$q=PosQrPayment::start($plan['id']);SplitPayment::confirmCash($plan['id']);SplitPayment::cancel($plan['id']);
check(SplitPayment::owned($plan['id'])['state']==='review','cancelled QR with collected cash requires a tracked cash return');
SplitPayment::returnCash($plan['id']);check(SplitPayment::owned($plan['id'])['state']==='cancelled' && CashShift::detail($shift)['totals']['expected_cents']===12000,'confirmed cash return releases the cancelled plan without losing drawer history');
reject(function()use($plan){SplitPayment::returnCash($plan['id']);},'cash return cannot be recorded twice');
$salesBefore=(int)RecipeInventory::rows('SELECT COUNT(*) n FROM sales')[0]['n'];$stockBefore=RecipeInventory::balance($qrProduct,1);$debtBefore=CustomerCredit::totals($account)['debt'];
$rep=SplitPayment::start($splitFixture('10','0','0','repayment'));
check($rep['state']==='complete' && CustomerCredit::totals($account)['debt']===$debtBefore-1000,'cash repayment reduces debt using oldest invoices first');
$rep=SplitPayment::start($splitFixture('5','15','0','repayment'));$q=PosQrPayment::start($rep['id']);SplitPayment::confirmCash($rep['id']);$row=PosQrPayment::active($qrActor);$qrPaid($row['intent_id']);$r=PosQrPayment::verify($q['id'],true);
check($r['state']==='paid' && !$r['sale_id'] && SplitPayment::owned($rep['id'])['state']==='complete','Cash plus QR repayment finishes with a collection receipt and no sale');
check(CustomerCredit::totals($account)['debt']===$debtBefore-3000 && (int)RecipeInventory::rows('SELECT COUNT(*) n FROM sales')[0]['n']===$salesBefore && RecipeInventory::balance($qrProduct,1)===$stockBefore,'repayments never double-count revenue or consume inventory');
check(CashShift::detail($shift)['totals']['credit_repayments_qr_cents']===1500,'QR debt collections are separated from electronic sales totals');
reject(function()use($splitFixture){SplitPayment::start($splitFixture('0','1','1','repayment'));},'new credit cannot be used to repay existing debt');
$_SESSION['user']=['id'=>6102,'branch_id'=>2];reject(function()use($account){CustomerCredit::account($account);},'another business branch cannot see or spend this customer credit');$_SESSION['user']=['id'=>$qrActor,'branch_id'=>1];
CustomerCredit::setLimit($account,'500','frozen',30,'Customer account under review');reject(function()use($splitFixture){SplitPayment::start($splitFixture('0','0','100'));},'frozen customer credit cannot fund new sales');CustomerCredit::setLimit($account,'500','active',30,'Customer review completed');
RecipeInventory::query('UPDATE credit_invoices SET due_at=DATE_SUB(CURDATE(),INTERVAL 1 DAY) WHERE account_id=? AND balance_cents>0','i',[$account]);reject(function()use($splitFixture){SplitPayment::start($splitFixture('0','0','100'));},'overdue accounts cannot take additional credit');RecipeInventory::query('UPDATE credit_invoices SET due_at=DATE_ADD(CURDATE(),INTERVAL 30 DAY) WHERE account_id=?','i',[$account]);
// Eligibility uses repayment quality, not borrowing frequency.
RecipeInventory::query('UPDATE credit_accounts SET created_at=DATE_SUB(NOW(),INTERVAL 60 DAY),last_increase_at=NULL WHERE id=?','i',[$account]);
for($i=0;$i<3;$i++)RecipeInventory::query('INSERT INTO credit_invoices(account_id,branch_id,sale_id,amount_cents,balance_cents,due_at,paid_at) VALUES(?,1,?,100,0,DATE_ADD(CURDATE(),INTERVAL 5 DAY),NOW())','ii',[$account,990001+$i]);
RecipeInventory::atomic(function()use($account){CustomerCredit::evaluate($account);});$review=RecipeInventory::rows("SELECT * FROM credit_limit_reviews WHERE account_id=? AND status='pending'",'i',[$account])[0];
check((int)$review['proposed_limit']===55000 && (int)CustomerCredit::account($account)['limit_cents']===50000,'on-time repayment frequency generates a bounded limit recommendation without silently increasing credit');
CustomerCredit::review($review['id'],true);check((int)CustomerCredit::account($account)['limit_cents']===55000,'authorized approval applies a recommended credit increase');RecipeInventory::atomic(function()use($account){CustomerCredit::evaluate($account);});check(count(RecipeInventory::rows("SELECT id FROM credit_limit_reviews WHERE account_id=? AND status='pending'",'i',[$account]))===0,'credit increase cooldown prevents repeated growth from the same repayments');
CashShift::close($shift,SplitPayment::money(CashShift::detail($shift)['totals']['expected_cents']),'',bin2hex(random_bytes(16)));Setting::set('pos_drawer_integration','0','security');

// The real credit account page renders its directory, statement and repayment UI.
$pipes=[];$proc=proc_open([PHP_BINARY,$root.'/tools/tests/burger-integration.php','--endpoint',$workspace,'render_customer_credit',base64_encode(json_encode(['_account'=>$account]))],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
fclose($pipes[0]);$html=stream_get_contents($pipes[1]);$errors=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);proc_close($proc);file_put_contents($root.'/scratch/customer-credit-render.html',$html.$errors);
check(strpos($html,'Customer credit')!==false && strpos($html,'Record a repayment')!==false && !preg_match('/Warning:|Notice:|Fatal error|Parse error/',$html.$errors),'customer credit directory and account statement render without PHP errors');
check(strpos($html,'sk_test_')===false && strpos($html,'whsk_')===false,'customer credit page exposes no gateway credentials');
// An unpaid credit-only sale can be reversed without inventing an electronic refund.
$pure=SplitPayment::start($splitFixture('0','0','100'));$oldDebt=CustomerCredit::totals($account)['debt'];$originalStock=RecipeInventory::balance($qrProduct,1);
Sale::update_status($pure['sale_id'],'Refunded');
check(CustomerCredit::totals($account)['debt']===$oldDebt-10000 && RecipeInventory::balance($qrProduct,1)===$originalStock,'credit-only refund reverses the receivable without fake cash movement or automatic stock return');

// Credit growth cannot be farmed by reversing the debt; auto mode remains explicitly controlled.
$limitBefore=(int)CustomerCredit::account($account)['limit_cents'];CustomerCredit::savePolicy(2,['min_repayments'=>3,'min_age_days'=>30,'cooldown_days'=>30,'increase_percent'=>10,'max_limit'=>'600','auto_increase'=>'1']);
RecipeInventory::query('UPDATE credit_accounts SET last_increase_at=DATE_SUB(NOW(),INTERVAL 40 DAY) WHERE id=?','i',[$account]);
RecipeInventory::atomic(function()use($account){CustomerCredit::evaluate($account);});
check((int)CustomerCredit::account($account)['limit_cents']===60000,'explicitly enabled automatic credit growth respects the business maximum limit');
// Held credit and debtor balances remain protected against an account limit reduction.
$pending=SplitPayment::start($splitFixture('0','50','50'));$pendingQr=PosQrPayment::start($pending['id']);
reject(function()use($account){CustomerCredit::setLimit($account,'0','active',30,'Attempt to bypass held credit');},'limit changes cannot remove existing debt or reserved credit');
SplitPayment::cancel($pending['id']);check(CustomerCredit::totals($account)['held']===0,'provider-confirmed QR cancellation releases unused credit exactly once');

// Refund a QR repayment without pretending the repaid debt is still settled.
Setting::set('pos_drawer_integration','1','security');$refundShift=CashShift::open($qrRegister,$qrActor,'100',bin2hex(random_bytes(16)));
$repaymentRow=RecipeInventory::rows("SELECT * FROM split_orders WHERE purpose='repayment' AND account_id=? AND qr_cents>0 AND state='complete' ORDER BY id DESC LIMIT 1",'i',[$account])[0];$repaymentQr=RecipeInventory::rows('SELECT * FROM pos_qr_payments WHERE id=?','i',[$repaymentRow['qr_payment_id']])[0];
$beforeRefundDebt=CustomerCredit::totals($account)['debt'];$qrRefund=['id'=>'ref_SplitCollectionRefund','attributes'=>['payment_id'=>$repaymentQr['payment_id'],'amount'=>(int)$repaymentQr['amount_cents'],'currency'=>'PHP','livemode'=>false,'status'=>'succeeded']];
AuthSecurity::clear_limit('payment:refund:account',(string)$qrActor);PaymentSecurity::reconcileRefund($repaymentQr['id'],$qrRefund['id'],$qrPassword,'Refund the debt collection');
check(CustomerCredit::totals($account)['debt']===$beforeRefundDebt+(int)$repaymentRow['total_cents'] && RecipeInventory::rows('SELECT status FROM credit_repayments WHERE order_id=?','i',[$repaymentRow['id']])[0]['status']==='refunded','provider-confirmed repayment refund restores the original invoice debt and marks its collection reversed');
// An abandoned QR-first sale can refund its received portion without collecting the rest.
$partialPlan=SplitPayment::start($splitFixture('40','60','0'));$partialQr=PosQrPayment::start($partialPlan['id']);$partialRow=PosQrPayment::active($qrActor);$qrPaid($partialRow['intent_id']);$partialResult=PosQrPayment::verify($partialQr['id'],true);check($partialResult['state']==='received','partial QR receipt waits safely for the uncollected cash');
$partialRow=RecipeInventory::rows('SELECT * FROM pos_qr_payments WHERE id=?','i',[$partialQr['id']])[0];$qrRefund=['id'=>'ref_AbandonedSplitRefund','attributes'=>['payment_id'=>$partialRow['payment_id'],'amount'=>(int)$partialRow['amount_cents'],'currency'=>'PHP','livemode'=>false,'status'=>'succeeded']];PaymentSecurity::reconcileRefund($partialRow['id'],$qrRefund['id'],$qrPassword,'Customer abandoned partial payment');
check(SplitPayment::owned($partialPlan['id'])['state']==='refunded' && !SplitPayment::owned($partialPlan['id'])['sale_id'] && PaymentSecurity::held($qrProduct,1)===0,'refunding a received QR portion cancels the unfinished order and releases stock without inventing a full sale');
CashShift::close($refundShift,SplitPayment::money(CashShift::detail($refundShift)['totals']['expected_cents']),'',bin2hex(random_bytes(16)));Setting::set('pos_drawer_integration','0','security');
// No drawer integration still requires explicit cash-return acknowledgment.
$noDrawer=SplitPayment::start($splitFixture('10','90','0'));PosQrPayment::start($noDrawer['id']);SplitPayment::confirmCash($noDrawer['id']);SplitPayment::cancel($noDrawer['id']);
check(SplitPayment::owned($noDrawer['id'])['state']==='review','cash received outside an integrated drawer cannot disappear on QR cancellation');SplitPayment::returnCash($noDrawer['id']);
check(SplitPayment::owned($noDrawer['id'])['state']==='cancelled','cash return without drawer integration is still acknowledged and audited');

// Multiple QR-only debt collections must not collide on a fake sale ID.
$debt=CustomerCredit::totals($account)['debt'];
for($n=0;$n<2;$n++){$collection=SplitPayment::start($splitFixture('0','1','0','repayment'));$qrCollection=PosQrPayment::start($collection['id']);$providerCollection=PosQrPayment::active($qrActor);$qrPaid($providerCollection['intent_id']);$finished=PosQrPayment::verify($qrCollection['id'],true);check($finished['state']==='paid' && RecipeInventory::rows('SELECT sale_id FROM pos_qr_payments WHERE id=?','i',[$qrCollection['id']])[0]['sale_id']===null,'QR-only repayment '.$n.' completes without allocating a fictitious sale ID');}
check(CustomerCredit::totals($account)['debt']===$debt-200,'sequential QR-only repayments each reduce debt once');

$cashReverseShift=CashShift::open($qrRegister,$qrActor,'100',bin2hex(random_bytes(16)));
$cashCollection=RecipeInventory::rows("SELECT * FROM split_orders WHERE account_id=? AND purpose='repayment' AND qr_cents=0 AND state='complete' ORDER BY id DESC LIMIT 1",'i',[$account])[0];$beforeCashReverse=CustomerCredit::totals($account)['debt'];AuthSecurity::clear_limit('payment:refund:account',(string)$qrActor);
reject(function()use($cashCollection){SplitPayment::refundCashCollection($cashCollection['id'],'wrong','Reverse collection');},'cash collection reversal requires password reauthentication');
SplitPayment::refundCashCollection($cashCollection['id'],$qrPassword,'Correct duplicate cash collection');
check(CustomerCredit::totals($account)['debt']===$beforeCashReverse+(int)$cashCollection['total_cents'],'authorized cash collection reversal restores debt and retains its audit history');
reject(function()use($cashCollection,$qrPassword){SplitPayment::refundCashCollection($cashCollection['id'],$qrPassword,'Repeat collection reversal');},'cash collection cannot be reversed twice');

CashShift::close($cashReverseShift,SplitPayment::money(CashShift::detail($cashReverseShift)['totals']['expected_cents']),'',bin2hex(random_bytes(16)));

$pipes=[];$proc=proc_open([PHP_BINARY,$root.'/tools/tests/burger-integration.php','--endpoint',$workspace,'render_customer_credit',base64_encode(json_encode(['_account'=>$account,'_print'=>1]))],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
fclose($pipes[0]);$printHtml=stream_get_contents($pipes[1]);$printErrors=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);proc_close($proc);file_put_contents($root.'/scratch/customer-credit-print.html',$printHtml.$printErrors);
check(strpos($printHtml,'Customer Credit Statement')!==false && !preg_match('/Warning:|Notice:|Fatal error|Parse error/',$printHtml.$printErrors),'portrait credit statement print page renders without PHP errors');
// Rerunning the migration does not restore explicitly removed credit grants.
$creditPermission=RecipeInventory::rows("SELECT id FROM permissions WHERE name='charge_customer_credit'")[0]['id'];RecipeInventory::query('DELETE FROM role_permissions WHERE role_id=6150 AND permission_id=?','i',[$creditPermission]);
$conn->multi_query(file_get_contents($root.'/tools/migrations/20261105-split-credit.sql'));do{if($migrationResult=$conn->store_result())$migrationResult->free();}while($conn->more_results()&&$conn->next_result());
check(!User::has_permission($qrActor,'charge_customer_credit'),'rerunning the split credit migration preserves explicitly revoked credit permissions');
reject(function()use($splitFixture){SplitPayment::start($splitFixture('0','0','100'));},'revoked credit permission is enforced at the service layer');

$pipes=[];$proc=proc_open([PHP_BINARY,$root.'/tools/tests/burger-integration.php','--endpoint',$workspace,'render_split_receipt',base64_encode(json_encode(['_sale'=>$split['sale_id']]))],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
fclose($pipes[0]);$receiptHtml=stream_get_contents($pipes[1]);$receiptErrors=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);proc_close($proc);file_put_contents($root.'/scratch/split-sale-history-receipt.html',$receiptHtml.$receiptErrors);
check(strpos($receiptHtml,'Credit / Utang (owed)')!==false && strpos($receiptHtml,'Cash:')!==false && !preg_match('/Warning:|Notice:|Fatal error|Parse error/',$receiptHtml.$receiptErrors),'sale history receipt renders both collected cash and credit owed without PHP errors');

foreach([['owner_id'=>6102,'expected'=>false],['owner_id'=>2,'expected'=>true]] as $modalCase){
 $pipes=[];$proc=proc_open([PHP_BINARY,$root.'/tools/tests/burger-integration.php','--endpoint',$workspace,'credit_modal_post',base64_encode(json_encode(['action'=>'bind','branch_id'=>1,'owner_id'=>$modalCase['owner_id'],'csrf_token'=>'test-csrf']))],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
 fclose($pipes[0]);$body=stream_get_contents($pipes[1]);$errors=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);proc_close($proc);$result=json_decode($body,true);
 check(is_array($result)&&$result['success']===$modalCase['expected']&&!preg_match('/Warning:|Notice:|Fatal error/',$body.$errors),'ownership modal returns structured JSON for '.($modalCase['expected']?'successful saves':'validation errors'));
 if(!$modalCase['expected'])check(isset($result['field_errors']['owner_id'])&&strpos($result['message'],'Admin assigned')!==false,'ownership validation points to the owner selector and explains the actual error');
}

$parsed=CustomerCredit::normalizeProfile('Ignored forged full name',' JOANA@EXAMPLE.COM ','+63 916 106 1525',['firstname'=>' Joana ','middlename'=>'Dela','lastname'=>'Golosino','suffix'=>'Jr.']);
check($parsed['name']==='Joana Dela Golosino Jr.'&&$parsed['email']==='joana@example.com'&&$parsed['phone']==='09161061525','customer profile derives the full name from structured fields and normalizes email and Philippine mobile number');
foreach([['Joana','invalid-email','09161061525'],['Joana','joana@example.com','0916106+1525'],['Joana','',''],['Joana','joana@example.com','09letters123']] as $invalidProfile)reject(function()use($invalidProfile){CustomerCredit::normalizeProfile(...$invalidProfile);},'invalid customer email or phone cannot bypass server validation');
try{CustomerCredit::normalizeProfile('','','',['firstname'=>'','lastname'=>'']);check(false,'missing names rejected');}catch(CustomerCreditValidation $e){check(isset($e->fieldErrors['firstname'],$e->fieldErrors['lastname'],$e->fieldErrors['email'],$e->fieldErrors['phone']),'profile validation returns inline errors for every missing identity/contact field');}
