<?php
// Runs only in the disposable burger integration fixture; never uses real credentials or funds.
require_once $workspace.'/models/MerchantPayout.php';
$pw='Payout test password 2026!';$hash=password_hash($pw,PASSWORD_BCRYPT);
RecipeInventory::query("INSERT INTO roles(id,name) VALUES(7001,'Admin'),(7002,'Superadmin'),(7003,'Payout clerk')");
foreach([[7001,'Owner A',1,7001],[7002,'Owner B',2,7001],[7003,'Reviewer A',1,7002],[7004,'Reviewer B',1,7002],[7005,'Clerk',1,7003]] as $u){RecipeInventory::query('INSERT INTO users(id,name,email,password,branch_id) VALUES(?,?,?,?,?)','isssi',[$u[0],$u[1],'payout'.$u[0].'@invalid.local',$hash,$u[2]]);RecipeInventory::query('INSERT INTO user_roles(user_id,role_id) VALUES(?,?)','ii',[$u[0],$u[3]]);}
$conn->multi_query(file_get_contents($root.'/tools/migrations/20261106-merchant-payouts.sql'));do{if($r=$conn->store_result())$r->free();}while($conn->more_results()&&$conn->next_result());
check(MerchantPayout::ready()&&!MerchantPayout::settings()['enabled'],'migration installs payout module disabled');
RecipeInventory::query("INSERT IGNORE INTO role_permissions(role_id,permission_id) SELECT 7001,id FROM permissions WHERE name IN ('view_merchant_payouts','request_merchant_payouts')");
RecipeInventory::query("INSERT IGNORE INTO role_permissions(role_id,permission_id) SELECT 7003,id FROM permissions WHERE module='Merchant Payouts'");
RecipeInventory::query("INSERT INTO paymongo_config(id,enabled,mode,public_key,secret_cipher,webhook_cipher,site_url) VALUES(1,1,'live','pk_live_fixture',?,'','https://store.invalid') ON DUPLICATE KEY UPDATE mode='live',secret_cipher=VALUES(secret_cipher)",'s',[PayMongo::encrypt('sk_live_fixture')]);
$_SESSION['user']=['id'=>7005];reject(function()use($pw){MerchantPayout::bind(7001,1,$pw);},'permission-bearing clerk cannot configure ownership without Superadmin role');
$_SESSION['user']=['id'=>7003];MerchantPayout::bind(7001,1,$pw);$account=(int)RecipeInventory::rows('SELECT id FROM merchant_payout_accounts WHERE owner_id=7001')[0]['id'];
reject(function()use($pw){MerchantPayout::bind(7002,1,$pw);},'owner cannot be assigned a branch outside existing branch access');
$_SESSION['user']=['id'=>7002];reject(function()use($account){MerchantPayout::data($account);},'another admin cannot view the owner payout account');
$_SESSION['user']=['id'=>7001];reject(function()use($account,$pw){MerchantPayout::request($account,'100',str_repeat('a',64),$pw);},'disabled payout requests fail closed');
MerchantPayout::destination($account,['holder'=>'Owner A','bank'=>'Fixture Bank','number'=>'1234567890','password'=>$pw]);$dest=(int)RecipeInventory::rows('SELECT MAX(id) id FROM merchant_payout_destinations')[0]['id'];
reject(function()use($dest,$pw){MerchantPayout::verifyDestination($dest,$pw,'Verified statement fixture');},'owner cannot verify their own destination');
$_SESSION['user']=['id'=>7003];MerchantPayout::verifyDestination($dest,$pw,'Independent account ownership verified');
check(RecipeInventory::rows('SELECT eligible_at>NOW() waiting FROM merchant_payout_destinations WHERE id=?','i',[$dest])[0]['waiting']==1,'destination enforces 24-hour cooldown');
MerchantPayout::configure(['password'=>$pw,'enabled'=>'1','minimum'=>'100','maximum'=>'1000','daily'=>'2000']);
// Mock provider GETs only. A future date is used for a fixture source after the dated ownership binding.
$assignment=RecipeInventory::rows('SELECT * FROM merchant_payout_assignments WHERE account_id=?','i',[$account])[0];$refunds=[];$outage=false;$net=97000;$apiCalls=0;
PayMongo::$transport=function($method,$path,$secret)use(&$refunds,&$outage,&$net,&$apiCalls){$apiCalls++;if($method!=='GET')throw new RuntimeException('Payout must never send provider writes.');if($outage)throw new DomainException('Fixture provider unavailable');if(strpos($path,'/refunds?')===0)return ['data'=>$refunds,'has_more'=>false];if(strpos($path,'/v1/payments/')===0)return ['data'=>['id'=>substr($path,strlen('/v1/payments/')),'attributes'=>['amount'=>100000,'net_amount'=>$net,'livemode'=>true,'currency'=>'PHP','status'=>'paid']]];throw new RuntimeException('Unexpected provider URL');};
$insert=function($payment,$mode,$created)use($assignment){RecipeInventory::query("INSERT INTO pos_qr_payments(cashier_id,branch_id,checkout_key,display_token,amount_cents,mode,secret_cipher,public_key,payment_id,state,snapshot,created_at) VALUES(7001,1,?,?,100000,?,?,?,?,'paid','{}',?)",'sssssss',[bin2hex(random_bytes(16)),bin2hex(random_bytes(32)),$mode,PayMongo::encrypt('sk_live_fixture'),'pk_live_fixture',$payment,$created]);};
$insert('pay_before','live',date('Y-m-d H:i:s',strtotime($assignment['valid_from'])-5));$insert('pay_test','test',$assignment['valid_from']);$insert('pay_payout_fixture','live',$assignment['valid_from']);
MerchantPayout::sync($account,$pw);MerchantPayout::sync($account,$pw);
check((int)RecipeInventory::rows('SELECT COUNT(*) n FROM merchant_payout_sources')[0]['n']===1,'sync excludes test and historical payments and deduplicates retries');
$source=(int)RecipeInventory::rows('SELECT id FROM merchant_payout_sources')[0]['id'];MerchantPayout::settle($source,$pw,'Bank settlement fixture 123');
reject(function()use($source,$pw){MerchantPayout::settle($source,$pw,'Independent statement fixture',true);},'same reviewer cannot clear their own settlement proposal');
$_SESSION['user']=['id'=>7004];MerchantPayout::settle($source,$pw,'Independent statement fixture',true);
check(MerchantPayout::balances($account)['available']===97000,'only verified net proceeds become withdrawable');
reject(function()use($source,$pw){MerchantPayout::settle($source,$pw,'Duplicate settlement fixture',true);},'clearing twice cannot duplicate a credit');
$_SESSION['user']=['id'=>7001];reject(function()use($account,$pw){MerchantPayout::request($account,'100',str_repeat('b',64),$pw);},'destination cannot be used during cooldown');
RecipeInventory::query('UPDATE merchant_payout_destinations SET eligible_at=DATE_SUB(NOW(),INTERVAL 1 SECOND)');
$key=str_repeat('c',64);$ref=MerchantPayout::request($account,'200',$key,$pw);$again=MerchantPayout::request($account,'200',$key,$pw);
check($ref===$again&&MerchantPayout::balances($account)['reserved']===20000,'duplicate request token reserves exactly once');
reject(function()use($account,$pw,$key){MerchantPayout::request($account,'201',$key,$pw);},'same request token cannot change amount');
reject(function()use($account,$pw){MerchantPayout::request($account,'800',str_repeat('d',64),$pw);},'overlapping request cannot spend reserved funds');
reject(function()use($ref,$pw){MerchantPayout::transition($ref,'approve',['password'=>$pw,'reason'=>'Owner attempted self approval']);},'owner cannot approve payout');
$_SESSION['user']=['id'=>7003];MerchantPayout::transition($ref,'approve',['password'=>$pw,'reason'=>'Sources reviewed independently']);
MerchantPayout::transition($ref,'begin',['password'=>$pw,'reason'=>'Transfer operator assigned now']);
check(MerchantPayout::details($account,'request',$ref,$pw)['number']==='1234567890','assigned operator can access frozen encrypted destination');
// A provider outage must not prevent recording a bank operation that already happened.
$outage=true;MerchantPayout::transition($ref,'record',['password'=>$pw,'reason'=>'Bank statement transfer fixture reference','transfer_reference'=>'BANK-FIXTURE-123']);
check(MerchantPayout::balances($account)['reserved']===20000,'uncertain transfer keeps funds reserved during provider outage');
reject(function()use($ref,$pw){MerchantPayout::transition($ref,'paid',['password'=>$pw,'reason'=>'Operator attempted own reconciliation','bank_confirmed'=>1]);},'transfer operator cannot confirm their own disbursement');
$_SESSION['user']=['id'=>7004];MerchantPayout::transition($ref,'paid',['password'=>$pw,'reason'=>'Independent bank statement confirms transfer','bank_confirmed'=>1]);$outage=false;
check(MerchantPayout::balances($account)['paid']===20000&&MerchantPayout::balances($account)['available']===77000&&MerchantPayout::balances($account)['reserved']===0,'independent reconciliation debits exactly once and releases reservation');
reject(function()use($ref,$pw){MerchantPayout::transition($ref,'paid',['password'=>$pw,'reason'=>'Duplicate bank statement confirmation','bank_confirmed'=>1]);},'paid withdrawal cannot be paid twice');
$_SESSION['user']=['id'=>7001];$cancelRef=MerchantPayout::request($account,'100',str_repeat('e',64),$pw);MerchantPayout::transition($cancelRef,'cancel',['password'=>$pw,'reason'=>'Owner cancelled unapproved request']);check(MerchantPayout::balances($account)['reserved']===0,'cancellation releases reserved allocations without a second credit');
// Separate PHP processes race for the same account; only one can reserve the remaining balance.
$racers=[];foreach(['1','2'] as $suffix){$data=['account'=>$account,'amount'=>'500','request_key'=>hash('sha256','race-'.$suffix),'password'=>$pw];$pipes=[];$proc=proc_open([PHP_BINARY,$root.'/tools/tests/burger-integration.php','--endpoint',$workspace,'payout_request',base64_encode(json_encode($data))],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);fclose($pipes[0]);$racers[]=[$proc,$pipes];}
$wins=0;$winningRefs=[];foreach($racers as $racer){[$proc,$pipes]=$racer;$body=stream_get_contents($pipes[1]);$stderr=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);$exit=proc_close($proc);$result=json_decode($body,true);check($exit===0&&is_array($result),'concurrent request process completes normally');if(!empty($result['success'])){$wins++;$winningRefs[]=$result['ref'];}}
check($wins===1&&MerchantPayout::balances($account)['reserved']===50000,'account lock prevents concurrent withdrawals from overspending');
foreach($winningRefs as $winningRef)MerchantPayout::transition($winningRef,'cancel',['password'=>$pw,'reason'=>'Release successful concurrency fixture']);
// A refund after disbursement becomes an explicit owner liability; never clamp it to zero.
$_SESSION['user']=['id'=>7003];$refunds=[['id'=>'ref_fixture','attributes'=>['payment_id'=>'pay_payout_fixture','status'=>'succeeded']]];MerchantPayout::refresh($account);MerchantPayout::refresh($account);
check(MerchantPayout::balances($account)['available']===-20000,'post-payout refund creates a liability and cannot be credited twice');
check(RecipeInventory::rows('SELECT state FROM merchant_payout_sources WHERE id=?','i',[$source])[0]['state']==='held','refunded source is held');
$_SESSION['user']=['id'=>7001];reject(function()use($account,$pw){MerchantPayout::request($account,'100',str_repeat('f',64),$pw);},'refund liability blocks new withdrawal');
// Explicit permission revocation must work even for Superadmin, unlike the general legacy bypass.
$_SESSION['user']=['id'=>7003];RecipeInventory::query("DELETE rp FROM role_permissions rp JOIN permissions p ON p.id=rp.permission_id WHERE rp.role_id=7002 AND p.name='configure_merchant_payouts'");
reject(function()use($pw){MerchantPayout::configure(['password'=>$pw]);},'Superadmin action requires its explicit payout permission');
$conn->multi_query(file_get_contents($root.'/tools/migrations/20261106-merchant-payouts.sql'));do{if($r=$conn->store_result())$r->free();}while($conn->more_results()&&$conn->next_result());
check(!MerchantPayout::has(7003,'configure_merchant_payouts'),'rerunning migration does not restore revoked payout grants');
check($apiCalls>0,'payout financial verification used provider GET mock');
PayMongo::$transport=null;
