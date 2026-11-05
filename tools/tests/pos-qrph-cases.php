<?php
require_once $workspace.'/models/PosQrPayment.php';
require_once $workspace.'/models/PermissionSeeder.php';
PermissionSeeder::syncInventoryActions($conn);
$qrActor=6101;
RecipeInventory::query("INSERT INTO users(id,name,email,password,branch_id) VALUES(6101,'QR cashier','qr@invalid.local','not-a-login',1),(6102,'Other QR cashier','qr2@invalid.local','not-a-login',2)");
RecipeInventory::query('INSERT INTO user_roles(user_id,role_id) VALUES(6101,1),(6102,1)');
$_SESSION['user']=['id'=>$qrActor,'branch_id'=>1];$_SESSION['pos_branch_id']=1;
Setting::set('pos_drawer_integration','0','security');Setting::set('cashier_schedule_enforcement','0','security');
RecipeInventory::query('DELETE FROM cash_shift_policies WHERE branch_id=1');
RecipeInventory::query("INSERT INTO paymongo_config(id,enabled,mode,public_key,secret_cipher,webhook_cipher,site_url) VALUES(1,1,'test','pk_test_QrPublic1234',?,'','https://store.example') ON DUPLICATE KEY UPDATE enabled=1,mode='test',public_key=VALUES(public_key),secret_cipher=VALUES(secret_cipher)",'s',[PayMongo::encrypt('sk_test_QrSecret1234')]);
RecipeInventory::query("INSERT INTO paymongo_methods(mode,code,label,available) VALUES('test','qrph','QR Ph',1) ON DUPLICATE KEY UPDATE available=1");
RecipeInventory::query('UPDATE paymongo_config SET webhook_cipher=? WHERE id=1','s',[PayMongo::encrypt('whsk_QrSecurity1234')]);
RecipeInventory::query('INSERT INTO payment_merchant_branches(merchant_key,branch_id) VALUES(?,1)','s',[PaymentSecurity::merchantKey('test','pk_test_QrPublic1234')]);
$qrProduct=product('QR Ph fixture','simple');
Product::adjust_stock($qrProduct,$qrActor,'stock_in','10','QR test',null,null,1);
$qrReset=function()use($qrProduct){$_SESSION['pos_checkout_key']=bin2hex(random_bytes(16));$_SESSION['pos_cart']=[['id'=>$qrProduct,'quantity'=>1,'modifiers'=>[]]];$_SESSION['pos_discount']='0';$_SESSION['pos_order_type']='Dine-in';unset($_SESSION['pos_promo_code'],$_SESSION['pos_promo_customer'],$_SESSION['pos_discount_approval'],$_SESSION['pos_expected_total']);};
$qrRefund=null;$qrResources=[];$qrKeys=[];$qrCreates=0;$qrTimeout=false;$qrFailCancel=false;
PayMongo::$transport=function($method,$path,$credential,$payload,$key)use(&$qrResources,&$qrKeys,&$qrCreates,&$qrTimeout,&$qrFailCancel,&$qrRefund){
    if($method==='GET' && strpos($path,'/v1/refunds/')===0)return ['data'=>$qrRefund];
    if($method==='POST' && $path==='/v1/payment_intents'){
        if(!isset($qrKeys[$key])){
            $id='pi_Qr'.(++$qrCreates);$a=$payload['data']['attributes'];$a['livemode']=false;$a['status']='awaiting_payment_method';$a['client_key']='private_client_key';$a['payments']=[];
            $qrResources[$id]=['id'=>$id,'attributes'=>$a];$qrKeys[$key]=$id;
        }
        if($qrTimeout){$qrTimeout=false;throw new PayMongoApiException('Simulated lost creation response');}
        return ['data'=>$qrResources[$qrKeys[$key]]];
    }
    if($path==='/v1/payment_methods')return ['data'=>['id'=>'pm_Qr'.substr(hash('sha256',$key),0,12)]];
    if(preg_match('~/payment_intents/(pi_[A-Za-z0-9]+)(?:/(attach|cancel))?$~',$path,$m)){
        $id=$m[1];$action=$m[2]??'';
        if($action==='attach'){$qrResources[$id]['attributes']['status']='awaiting_next_action';$qrResources[$id]['attributes']['next_action']=['code'=>['image_url'=>'data:image/png;base64,iVBORw0KGgo=']];}
        if($action==='cancel'){
            if($payload!==null)throw new RuntimeException('Cancellation must not send an empty attributes array.');
            if($qrFailCancel)throw new PayMongoApiException('Processing; cannot cancel',400);
            $qrResources[$id]['attributes']['status']='canceled';
        }
        return ['data'=>$qrResources[$id]];
    }
    throw new RuntimeException('Unexpected POS QR request '.$path);
};
$qrPaid=function($id)use(&$qrResources){$qrResources[$id]['attributes']['status']='succeeded';$qrResources[$id]['attributes']['payments']=[['id'=>'pay_Qr'.substr($id,3),'attributes'=>['amount'=>$qrResources[$id]['attributes']['amount'],'currency'=>'PHP','status'=>'paid','source'=>['type'=>'qrph']]]];};
$qrReset();$before=RecipeInventory::balance($qrProduct,1);
reject(function()use($qrProduct,$qrActor){RecipeInventory::checkout($qrActor,1,[['product_id'=>$qrProduct,'quantity'=>1]],'0','100','QR Ph','Dine-in',bin2hex(random_bytes(16)));},'manual QR Ph checkout cannot bypass provider confirmation');
$first=PosQrPayment::start();$row=PosQrPayment::active($qrActor);
check($first['state']==='pending' && $first['qr_image'] && $first['amount']==='100.00','POS QR generates a transaction-specific code for the authoritative total');
check(PosQrPayment::start()['id']===$first['id'] && $qrCreates===1,'refresh and repeated QR creation reuse one intent');
check(PosQrPayment::verify($first['id'],true)['state']==='pending' && RecipeInventory::balance($qrProduct,1)===$before-10000 && (float)RecipeInventory::rows('SELECT SUM(quantity) n FROM product_batches WHERE product_id=?','i',[$qrProduct])[0]['n']===10.0,'unpaid QR reserves availability without deducting physical stock');
reject(function()use($qrProduct,$qrActor){RecipeInventory::checkout($qrActor,1,[['product_id'=>$qrProduct,'quantity'=>1]],'0','100','Cash','Dine-in',bin2hex(random_bytes(16)));},'pending QR blocks a second payment method');
$display=PosQrPayment::customer($row['display_token']);
check(!isset($display['display_url'],$display['sale_id'],$display['message']) && strpos(json_encode($display),'QrSecret')===false && strpos(json_encode($first),'private_client_key')===false,'customer display exposes no credentials or cashier data');
check(PosQrPayment::customer('bad')===null && PosQrPayment::customer(str_repeat('a',64))===null,'invalid display tokens disclose no payment');
$_SESSION['user']=['id'=>6102,'branch_id'=>2];
reject(function()use($first){PosQrPayment::verify($first['id'],true);},'another cashier and branch cannot verify or cancel the payment');
$_SESSION['user']=['id'=>$qrActor,'branch_id'=>1];
$qrResources[$row['intent_id']]['attributes']['amount']++;
reject(function()use($first){PosQrPayment::verify($first['id'],true);},'provider amount mismatch is rejected');
$qrResources[$row['intent_id']]['attributes']['amount']--;
$qrResources[$row['intent_id']]['attributes']['livemode']=true;
reject(function()use($first){PosQrPayment::verify($first['id'],true);},'test and live payment mode mismatch is rejected');
$qrResources[$row['intent_id']]['attributes']['livemode']=false;
$originalGateway=RecipeInventory::rows('SELECT * FROM paymongo_config WHERE id=1')[0];
RecipeInventory::query("UPDATE paymongo_config SET mode='live',public_key='pk_live_AnotherMerchant1234',secret_cipher=? WHERE id=1",'s',[PayMongo::encrypt('sk_live_AnotherMerchant1234')]);
$qrPaid($row['intent_id']);$paid=PosQrPayment::verify($first['id'],true);PosQrPayment::verify($first['id'],true);
check($paid['state']==='paid','a pending QR payment settles with its original credentials and mode after active merchant settings change');
RecipeInventory::query('UPDATE paymongo_config SET mode=?,public_key=?,secret_cipher=? WHERE id=1','sss',[$originalGateway['mode'],$originalGateway['public_key'],$originalGateway['secret_cipher']]);
check($paid['state']==='paid' && $paid['sale_id'] && RecipeInventory::balance($qrProduct,1)===$before-10000,'confirmed QR creates one sale and consumes stock once');
check((int)RecipeInventory::rows('SELECT COUNT(*) n FROM sales WHERE request_key=?','s',[$row['checkout_key']])[0]['n']===1,'duplicate paid status checks are idempotent');
reject(function()use($paid){PayMongo::assertLocalRefundAllowed($paid['sale_id']);},'local refund cannot pretend to return QR Ph gateway funds');
check(PosQrPayment::matchesCart($paid['id'],$row['checkout_key']) && !PosQrPayment::matchesCart($paid['id'],'new-cart'),'paid recovery cannot clear a newer cart');
$qrReset();$qrTimeout=true;
reject(function(){PosQrPayment::start();},'lost intent creation response keeps an unresolved payment for recovery');
$retry=PosQrPayment::start();check($retry['state']==='pending' && $qrCreates===2,'retry after network timeout reuses the provider idempotency key');
$qrFailCancel=true;
reject(function()use($retry){PosQrPayment::cancel($retry['id']);},'failed provider cancellation never locally releases the payment');
check(PosQrPayment::active($qrActor)['state']==='pending','uncertain payment remains locked until provider cancellation succeeds');
$qrFailCancel=false;check(PosQrPayment::cancel($retry['id'])['state']==='cancelled','only provider-confirmed cancellation unlocks a cart');
$qrReset();$review=PosQrPayment::start();$reviewRow=PosQrPayment::active($qrActor);
reject(function()use($qrProduct,$qrActor){Product::adjust_stock($qrProduct,$qrActor,'stock_out','9','QR reservation race test',null,null,1);},'stock adjustment cannot consume inventory held for a pending QR payment');
RecipeInventory::query('UPDATE products SET price=110 WHERE id=?','i',[$qrProduct]);
$qrPaid($reviewRow['intent_id']);$needsReview=PosQrPayment::verify($review['id'],true);
check($needsReview['state']==='review' && !$needsReview['sale_id'] && !$needsReview['qr_image'],'paid order with a changed price is flagged for reconciliation without a false sale');
check(PosQrPayment::start()['id']===$review['id'],'reconciliation blocks a second charge');
RecipeInventory::query('UPDATE products SET price=100 WHERE id=?','i',[$qrProduct]);
check(PosQrPayment::verify($review['id'],true)['state']==='paid','paid reconciliation can finalize after the price is corrected without another charge');
RecipeInventory::query("INSERT INTO cash_registers(branch_id,name,created_by) VALUES(1,'QR test register',6101)");$qrRegister=(int)$conn->insert_id;
Setting::set('pos_drawer_integration','1','security');
$qrShift=CashShift::open($qrRegister,$qrActor,'100',bin2hex(random_bytes(16)));
$qrReset();$drawerPayment=PosQrPayment::start();$drawerRow=PosQrPayment::active($qrActor);
reject(function()use($qrShift){CashShift::close($qrShift,'100','',bin2hex(random_bytes(16)));},'cashier cannot close a shift with a pending QR payment');
$qrPaid($drawerRow['intent_id']);$drawerPaid=PosQrPayment::verify($drawerPayment['id'],true);
$drawerTotals=CashShift::detail($qrShift)['totals'];
check($drawerPaid['state']==='paid' && $drawerTotals['electronic_sales_cents']===10000 && $drawerTotals['expected_cents']===10000,'QR payment is recorded as electronic revenue without increasing drawer cash');
PosQrPayment::verify($drawerPayment['id'],true);
check((int)RecipeInventory::rows('SELECT COUNT(*) n FROM cash_drawer_entries WHERE sale_id=?','i',[$drawerPaid['sale_id']])[0]['n']===1,'repeated QR confirmation creates exactly one electronic ledger entry');
CashShift::close($qrShift,'100','',bin2hex(random_bytes(16)));
Setting::set('pos_drawer_integration','0','security');
require $root.'/tools/tests/payment-security-cases.php';
require $root.'/tools/tests/split-credit-cases.php';
PayMongo::$transport=null;
