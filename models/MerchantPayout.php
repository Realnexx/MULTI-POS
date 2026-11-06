<?php
require_once __DIR__.'/User.php';
require_once __DIR__.'/PayMongo.php';
require_once __DIR__.'/AuthSecurity.php';

/** Owner-scoped manual disbursements. No transfer API calls or balance setters. */
class MerchantPayout {
 public static function ready(){return count(RecipeInventory::rows("SHOW TABLES LIKE 'merchant_payout_settings'"))>0;}
 public static function actor(){return (int)($_SESSION['user']['id']??0);}
 public static function has($id,$name){return (bool)RecipeInventory::rows('SELECT 1 FROM users u JOIN user_roles ur ON ur.user_id=u.id JOIN role_permissions rp ON rp.role_id=ur.role_id JOIN permissions p ON p.id=rp.permission_id WHERE u.id=? AND u.deleted_at IS NULL AND p.name=? LIMIT 1','is',[(int)$id,$name]);}
 public static function permission($name,$super=false){$id=self::actor();if(!$id || !User::find_by_id($id) || !self::has($id,$name) || ($super&&!User::is_superadmin($id)))throw new DomainException('You do not have permission for this payout action.');}
 public static function stepUp($password){
  if(AuthSecurity::consume('payout_step_up',(string)self::actor(),5,900))throw new DomainException('Too many payout authorization attempts. Try again in 15 minutes.');
  $user=User::find_by_id(self::actor());
  if(!is_string($password)||!$user||!password_verify($password,$user['password']))throw new DomainException('Your current password is incorrect.');
  AuthSecurity::clear_limit('payout_step_up',(string)self::actor());
 }
 public static function settings(){return RecipeInventory::rows('SELECT * FROM merchant_payout_settings WHERE id=1')[0];}
 public static function cents($value){if(!is_string($value)||!preg_match('/^(0|[1-9][0-9]{0,8})(?:[.]([0-9]{1,2}))?$/D',$value,$m))throw new DomainException('Enter an amount with at most two decimal places.');return (int)$m[1]*100+(int)str_pad($m[2]??'',2,'0');}
 public static function money($c){return number_format($c/100,2,'.',',');}
 private static function text($value,$min=5,$max=180){if(!is_string($value)||mb_strlen(trim($value))<$min||mb_strlen(trim($value))>$max)throw new DomainException("Enter a reference or explanation between $min and $max characters.");return trim($value);}
 public static function audit($account,$action,$details){RecipeInventory::query('INSERT INTO merchant_payout_audit(account_id,actor_id,action,details) VALUES(?,?,?,?)','iiss',[$account,self::actor(),$action,$details]);}
 public static function account($id,$lock=false){
  $a=RecipeInventory::rows('SELECT * FROM merchant_payout_accounts WHERE id=?'.($lock?' FOR UPDATE':''),'i',[(int)$id])[0]??null;
  if(!$a||(!User::is_superadmin(self::actor())&&(int)$a['owner_id']!==self::actor()))throw new DomainException('This payout account is not accessible.');return $a;
 }
 private static function enabled($a){$s=self::settings();if(!$s['enabled']||!$a['enabled'])throw new DomainException('Payout requests are disabled. Contact the Superadmin.');return $s;}
 public static function configure($input){
  self::permission('configure_merchant_payouts',true);self::stepUp($input['password']??'');
  $min=self::cents($input['minimum']??'');$max=self::cents($input['maximum']??'');$daily=self::cents($input['daily']??'');
  if($min<10000||$max<$min||$daily<$max)throw new DomainException('Minimum must be at least PHP 100; daily limit must cover the maximum request.');
  RecipeInventory::atomic(function()use($input,$min,$max,$daily){RecipeInventory::query('UPDATE merchant_payout_settings SET enabled=?,minimum_cents=?,maximum_cents=?,daily_cents=? WHERE id=1','iiii',[empty($input['enabled'])?0:1,$min,$max,$daily]);self::audit(null,'configure','Payout limits and enabled state updated.');});
 }
 public static function bind($owner,$branch,$password){
  self::permission('configure_merchant_payouts',true);self::stepUp($password);$owner=(int)$owner;$branch=(int)$branch;
  if(!User::find_by_id($owner)||!User::is_product_branch_admin($owner))throw new DomainException('Choose an active Admin or Superadmin owner.');
  $ctx=User::access_context($owner);if(!$ctx['global']&&!in_array($branch,array_map('intval',$ctx['branch_ids']),true))throw new DomainException('The owner must already have access to this branch.');
  $c=RecipeInventory::rows("SELECT * FROM paymongo_config WHERE id=1 AND mode='live'")[0]??null;
  if(!$c||!$c['secret_cipher'])throw new DomainException('Configure live PayMongo credentials first. Test funds cannot be withdrawn.');
  $key=hash('sha256','live:'.PayMongo::decrypt($c['secret_cipher']));$active=hash('sha256',$branch.':'.$key);
  RecipeInventory::atomic(function()use($owner,$branch,$key,$active){
   // Settings lock serializes assignment changes even when there is no previous row.
   RecipeInventory::rows('SELECT id FROM merchant_payout_settings WHERE id=1 FOR UPDATE');
   if(!RecipeInventory::rows('SELECT id FROM branches WHERE id=?','i',[$branch]))throw new DomainException('Branch not found.');
   RecipeInventory::query('INSERT IGNORE INTO merchant_payout_accounts(owner_id) VALUES(?)','i',[$owner]);
   $a=RecipeInventory::rows('SELECT * FROM merchant_payout_accounts WHERE owner_id=?','i',[$owner])[0];
   $old=RecipeInventory::rows('SELECT * FROM merchant_payout_assignments WHERE active_key=? FOR UPDATE','s',[$active])[0]??null;
   if($old&&(int)$old['account_id']===(int)$a['id'])return;
   // Next second deliberately excludes all pre-existing attempts, including same-second attempts.
   $from=RecipeInventory::rows('SELECT DATE_ADD(NOW(),INTERVAL 1 SECOND) t')[0]['t'];
   if($old)RecipeInventory::query('UPDATE merchant_payout_assignments SET active_key=NULL,valid_until=? WHERE id=?','si',[$from,$old['id']]);
   RecipeInventory::query('INSERT INTO merchant_payout_assignments(account_id,branch_id,merchant_key,active_key,valid_from,created_by) VALUES(?,?,?,?,?,?)','iisssi',[$a['id'],$branch,$key,$active,$from,self::actor()]);
   self::audit($a['id'],'assign_branch',json_encode(['branch'=>$branch,'effective_from'=>$from,'previous_account'=>$old['account_id']??null]));
  });
 }
 public static function destination($account,$input){
  self::permission('request_merchant_payouts');self::stepUp($input['password']??'');$holder=self::text($input['holder']??'',2,100);$bank=self::text($input['bank']??'',2,80);$number=$input['number']??'';
  if(!is_string($number)||!preg_match('/^[0-9]{6,30}$/D',$number))throw new DomainException('Enter a valid bank or wallet account number (6–30 digits).');
  RecipeInventory::atomic(function()use($account,$holder,$bank,$number){$a=self::account($account,true);if((int)$a['owner_id']!==self::actor())throw new DomainException('Only the fund owner can nominate a destination.');
   $label=$bank.' · '.$holder.' · ending '.substr($number,-4);$cipher=PayMongo::encrypt(json_encode(['holder'=>$holder,'bank'=>$bank,'number'=>$number]));
   RecipeInventory::query('INSERT INTO merchant_payout_destinations(account_id,details_cipher,masked_label,created_by) VALUES(?,?,?,?)','issi',[$a['id'],$cipher,$label,self::actor()]);self::audit($a['id'],'destination_proposed',$label);
  });
 }
 public static function verifyDestination($id,$password,$reason){
  self::permission('configure_merchant_payouts',true);self::stepUp($password);$reason=self::text($reason,10,500);
  RecipeInventory::atomic(function()use($id,$reason){$d=RecipeInventory::rows('SELECT * FROM merchant_payout_destinations WHERE id=?','i',[(int)$id])[0]??null;if(!$d)throw new DomainException('Destination not found.');$a=self::account($d['account_id'],true);
   if($d['state']!=='pending'||(int)$d['created_by']===self::actor()||(int)$a['owner_id']===self::actor())throw new DomainException('Another authorized Superadmin must verify the owner and destination independently.');
   RecipeInventory::query("UPDATE merchant_payout_destinations SET state='retired' WHERE account_id=? AND state='verified'",'i',[$a['id']]);
   RecipeInventory::query("UPDATE merchant_payout_destinations SET state='verified',verified_by=?,verified_at=NOW(),eligible_at=DATE_ADD(NOW(),INTERVAL 24 HOUR) WHERE id=?",'ii',[self::actor(),$id]);self::audit($a['id'],'destination_verified',$d['masked_label'].'; '.$reason);
  });
 }
 private static function sourceRow($s){$table=$s['source_type']==='online'?'paymongo_payments':'pos_qr_payments';$p=RecipeInventory::rows("SELECT * FROM $table WHERE id=?",'i',[$s['source_id']])[0]??null;
  if(!$p||$p['mode']!=='live'||!hash_equals($p['payment_id']??'',$s['payment_id'])||(int)$p['amount_cents']!==(int)$s['gross_cents'])throw new DomainException('Payment source no longer matches its payout record.');return $p;
 }
 private static function provider($s){
  $p=self::sourceRow($s);$secret=PayMongo::decrypt($p['secret_cipher']);
  $assignment=RecipeInventory::rows('SELECT merchant_key FROM merchant_payout_assignments WHERE id=?','i',[$s['assignment_id']])[0];
  if(!hash_equals($assignment['merchant_key'],hash('sha256','live:'.$secret)))throw new DomainException('Payment merchant does not match its immutable assignment.');
  $r=PayMongo::request('GET','/v1/payments/'.rawurlencode($s['payment_id']),$secret)['data']??null;$v=$r['attributes']??[];
  if(!$r||($r['id']??'')!==$s['payment_id']||($v['livemode']??null)!==true||($v['currency']??'')!=='PHP'||!isset($v['amount'],$v['net_amount'])||(int)$v['amount']!==(int)$s['gross_cents']||(int)$v['net_amount']<0||(int)$v['net_amount']>(int)$s['gross_cents'])throw new DomainException('PayMongo verification failed. Funds remain reserved.');
  // Refund list is required, including pagination; any unsettled or successful refund holds the full payment.
  $after=null;$refund=false;$pages=0;
  do{$q=['data'=>['attributes'=>['payment_id'=>$s['payment_id'],'limit'=>100]]];if($after)$q['data']['attributes']['after']=$after;
   $list=PayMongo::request('GET','/refunds?'.http_build_query($q),$secret);
   if(!isset($list['data'])||!is_array($list['data'])||++$pages>20)throw new DomainException('Refund verification is incomplete. Funds remain reserved.');
   foreach($list['data'] as $f){$fa=$f['attributes']??[];if(($fa['payment_id']??'')!==$s['payment_id']||!isset($fa['status']))throw new DomainException('Refund verification returned mismatched data.');if($fa['status']!=='failed')$refund=true;}
   if(!array_key_exists('has_more',$list)&&count($list['data'])>=100)throw new DomainException('Refund pagination cannot be confirmed.');$more=!empty($list['has_more']);$last=end($list['data']);$next=$last['id']??null;if($more&&(!$next||$next===$after))throw new DomainException('Refund verification pagination failed.');$after=$next;
  }while($more);
  $v['safe']=!$refund&&$p['state']==='paid'&&($v['status']??'')==='paid'&&empty($v['refund_amount'])&&empty($v['dispute']);return $v;
 }
 public static function sync($account,$password){
  self::permission('reconcile_merchant_funds',true);self::stepUp($password);self::account($account);
  // Attribution is based on original attempt creation and frozen assignment periods, never current branch ownership.
  foreach(['online'=>'paymongo_payments','pos'=>'pos_qr_payments'] as $type=>$table){
   if(!RecipeInventory::rows("SHOW TABLES LIKE '$table'"))continue;
   $rows=RecipeInventory::rows("SELECT p.*,a.id assignment_id,a.merchant_key FROM $table p JOIN merchant_payout_assignments a ON a.branch_id=p.branch_id AND p.created_at>=a.valid_from AND (a.valid_until IS NULL OR p.created_at<a.valid_until) LEFT JOIN merchant_payout_sources s ON s.source_type=? AND s.source_id=p.id WHERE a.account_id=? AND p.mode='live' AND p.state='paid' AND p.payment_id IS NOT NULL AND s.id IS NULL ORDER BY p.id LIMIT 100",'si',[$type,$account]);
   foreach($rows as $p){if(!hash_equals($p['merchant_key'],hash('sha256','live:'.PayMongo::decrypt($p['secret_cipher']))))continue;
    RecipeInventory::atomic(function()use($account,$type,$p){self::account($account,true);RecipeInventory::query('INSERT IGNORE INTO merchant_payout_sources(account_id,assignment_id,branch_id,source_type,source_id,payment_id,gross_cents) VALUES(?,?,?,?,?,?,?)','iiisisi',[$account,$p['assignment_id'],$p['branch_id'],$type,$p['id'],$p['payment_id'],$p['amount_cents']]);});
   }
  }
  self::refresh($account);self::audit($account,'sources_synced','Imported at most 100 new payments per channel; existing settled funds verified. Repeat to import more.');
 }
 public static function refresh($account){
  // No external side effects: GET verification only. Limit account size per operation; fail closed rather than skip checks.
  $rows=RecipeInventory::rows("SELECT * FROM merchant_payout_sources WHERE account_id=? AND state IN ('cleared','proposed') ORDER BY id LIMIT 201",'i',[$account]);
  if(count($rows)>200)throw new DomainException('This account needs batch reconciliation before further payouts.');
  foreach($rows as $s){$v=self::provider($s);RecipeInventory::atomic(function()use($account,$s,$v){self::account($account,true);$current=RecipeInventory::rows('SELECT * FROM merchant_payout_sources WHERE id=? FOR UPDATE','i',[$s['id']])[0];
    if(!$v['safe']||(int)$v['net_amount']!==(int)$current['net_cents']){if($current['state']==='cleared')self::entry($account,$s['id'],null,'hold:'.$s['id'],-(int)$current['net_cents'],'risk_hold');RecipeInventory::query("UPDATE merchant_payout_sources SET state='held',checked_at=NOW() WHERE id=?",'i',[$s['id']]);self::audit($account,'source_held','Payment '.$s['payment_id'].' failed refund, net amount or payment status verification.');}
    else RecipeInventory::query('UPDATE merchant_payout_sources SET checked_at=NOW() WHERE id=?','i',[$s['id']]);
   });}
 }
 private static function entry($a,$s,$r,$key,$amount,$type){RecipeInventory::query('INSERT INTO merchant_payout_ledger(account_id,source_id,request_id,event_key,amount_cents,entry_type,actor_id) VALUES(?,?,?,?,?,?,?)','iiisisi',[$a,$s,$r,$key,$amount,$type,self::actor()]);}
 public static function settle($id,$password,$reference,$clear=false){
  self::permission('reconcile_merchant_funds',true);self::stepUp($password);$reference=self::text($reference,10,180);
  $s=RecipeInventory::rows('SELECT * FROM merchant_payout_sources WHERE id=?','i',[(int)$id])[0]??null;if(!$s)throw new DomainException('Payment source not found.');self::account($s['account_id']);$v=self::provider($s);if(!$v['safe'])throw new DomainException('Refunded, disputed or unverified payments cannot be cleared.');
  RecipeInventory::atomic(function()use($s,$v,$reference,$clear){$a=self::account($s['account_id'],true);$s=RecipeInventory::rows('SELECT * FROM merchant_payout_sources WHERE id=? FOR UPDATE','i',[$s['id']])[0];
   if((int)$a['owner_id']===self::actor())throw new DomainException('An owner cannot reconcile their own funds.');
   if($clear){if($s['state']!=='proposed'||(int)$s['settlement_by']===self::actor())throw new DomainException('A different Superadmin must confirm the bank settlement.');if((int)$v['net_amount']!==(int)$s['net_cents'])throw new DomainException('Payment net amount changed. Funds cannot be cleared.');
    RecipeInventory::query("UPDATE merchant_payout_sources SET state='cleared',cleared_by=?,checked_at=NOW() WHERE id=?",'ii',[self::actor(),$s['id']]);self::entry($a['id'],$s['id'],null,'clear:'.$s['id'],(int)$s['net_cents'],'settled_credit');
   }else{if($s['state']!=='pending')throw new DomainException('Only pending sources can be proposed. Held sources need investigation.');RecipeInventory::query("UPDATE merchant_payout_sources SET state='proposed',settlement_reference=?,settlement_by=?,net_cents=?,checked_at=NOW() WHERE id=?",'siii',[$reference,self::actor(),$v['net_amount'],$s['id']]);}
   self::audit($a['id'],$clear?'source_cleared':'settlement_proposed',$s['payment_id'].'; '.$reference);
  });
 }
 public static function balances($account){
  $ledger=(int)RecipeInventory::rows('SELECT COALESCE(SUM(amount_cents),0) n FROM merchant_payout_ledger WHERE account_id=?','i',[$account])[0]['n'];
  $reserved=(int)RecipeInventory::rows("SELECT COALESCE(SUM(amount_cents),0) n FROM merchant_payout_requests WHERE account_id=? AND state IN ('submitted','approved','processing','uncertain')",'i',[$account])[0]['n'];
  $pending=(int)RecipeInventory::rows("SELECT COALESCE(SUM(gross_cents),0) n FROM merchant_payout_sources WHERE account_id=? AND state IN ('pending','proposed')",'i',[$account])[0]['n'];
  $paid=(int)RecipeInventory::rows("SELECT COALESCE(SUM(amount_cents),0) n FROM merchant_payout_requests WHERE account_id=? AND state='paid'",'i',[$account])[0]['n'];
  return ['available'=>$ledger-$reserved,'reserved'=>$reserved,'pending'=>$pending,'paid'=>$paid];
 }
 public static function request($account,$amount,$key,$password){
  self::permission('request_merchant_payouts');self::stepUp($password);$cents=self::cents($amount);if(!is_string($key)||!preg_match('/^[a-f0-9]{64}$/D',$key))throw new DomainException('Invalid request token.');
  $a=self::account($account);if((int)$a['owner_id']!==self::actor())throw new DomainException('Only the fund owner may request a withdrawal.');
  // Owners cannot force provider traffic. Require a recent Superadmin reconciliation instead.
  return RecipeInventory::atomic(function()use($account,$cents,$key){$a=self::account($account,true);$settings=self::enabled($a);
   $prior=RecipeInventory::rows('SELECT * FROM merchant_payout_requests WHERE request_key=?','s',[$key])[0]??null;if($prior){if((int)$prior['account_id']!==$account||(int)$prior['amount_cents']!==$cents)throw new DomainException('Request token was already used.');return $prior['public_ref'];}
   if($cents<(int)$settings['minimum_cents']||$cents>(int)$settings['maximum_cents'])throw new DomainException('Amount is outside the configured request limits.');
   $used=(int)RecipeInventory::rows("SELECT COALESCE(SUM(amount_cents),0) n FROM merchant_payout_requests WHERE account_id=? AND created_at>=CURRENT_DATE() AND state NOT IN ('rejected','cancelled','failed')",'i',[$account])[0]['n'];if($used+$cents>(int)$settings['daily_cents'])throw new DomainException('Daily withdrawal limit exceeded.');
   $d=RecipeInventory::rows("SELECT * FROM merchant_payout_destinations WHERE account_id=? AND state='verified' AND eligible_at<=NOW() ORDER BY id DESC LIMIT 1",'i',[$account])[0]??null;if(!$d)throw new DomainException('A verified payout destination must complete its 24-hour cooldown first.');
   if(self::balances($account)['available']<$cents)throw new DomainException('Insufficient cleared funds. Pending payments are not withdrawable.');
   $sources=RecipeInventory::rows("SELECT s.*,s.net_cents-COALESCE((SELECT SUM(x.amount_cents) FROM merchant_payout_allocations x JOIN merchant_payout_requests r ON r.id=x.request_id WHERE x.source_id=s.id AND r.state IN ('submitted','approved','processing','uncertain','paid')),0) remaining FROM merchant_payout_sources s WHERE s.account_id=? AND s.state='cleared' AND s.checked_at>=DATE_SUB(NOW(),INTERVAL 15 MINUTE) ORDER BY s.id",'i',[$account]);
   $eligible=0;foreach($sources as $s)$eligible+=max(0,(int)$s['remaining']);if($eligible<$cents)throw new DomainException('Ask the Superadmin to refresh fund reconciliation before requesting this amount.');
   $ref=bin2hex(random_bytes(16));RecipeInventory::query('INSERT INTO merchant_payout_requests(public_ref,account_id,requested_by,request_key,amount_cents,destination_id,destination_cipher,destination_label) VALUES(?,?,?,?,?,?,?,?)','siisiiss',[$ref,$account,self::actor(),$key,$cents,$d['id'],$d['details_cipher'],$d['masked_label']]);global $conn;$id=$conn->insert_id;$left=$cents;
   foreach($sources as $s){$take=min($left,max(0,(int)$s['remaining']));if($take>0)RecipeInventory::query('INSERT INTO merchant_payout_allocations(request_id,source_id,amount_cents) VALUES(?,?,?)','iii',[$id,$s['id'],$take]);$left-=$take;if(!$left)break;}
   self::audit($account,'requested',$ref.'; PHP '.self::money($cents));return $ref;
  });
 }
 public static function transition($ref,$action,$input){
  $permission=in_array($action,['approve','reject'],true)?'review_merchant_payouts':($action==='cancel'?'request_merchant_payouts':'disburse_merchant_payouts');self::permission($permission,$action!=='cancel');self::stepUp($input['password']??'');$reason=self::text($input['reason']??'',10,500);
  $r=RecipeInventory::rows('SELECT * FROM merchant_payout_requests WHERE public_ref=?','s',[$ref])[0]??null;if(!$r)throw new DomainException('Withdrawal not found.');self::account($r['account_id']);
  if(in_array($action,['approve','begin'],true))self::refresh($r['account_id']);
  return RecipeInventory::atomic(function()use($r,$action,$input,$reason){$a=self::account($r['account_id'],true);$r=RecipeInventory::rows('SELECT * FROM merchant_payout_requests WHERE id=? FOR UPDATE','i',[$r['id']])[0];
   $next=['approve'=>['submitted','approved'],'reject'=>['submitted','rejected'],'cancel'=>['submitted','cancelled'],'begin'=>['approved','processing'],'record'=>['processing','uncertain'],'paid'=>['uncertain','paid'],'failed'=>['uncertain','failed']];
   if(!isset($next[$action])||$r['state']!==$next[$action][0])throw new DomainException('This action is no longer available. Refresh the withdrawal.');
   if($action==='cancel'){if((int)$r['requested_by']!==self::actor())throw new DomainException('Only the requester may cancel an unapproved withdrawal.');}
   elseif((int)$r['requested_by']===self::actor()||(int)$a['owner_id']===self::actor())throw new DomainException('You cannot approve, transfer or reconcile your own payout.');
   if(in_array($action,['approve','begin'],true)){
    self::enabled($a);if(self::balances($a['id'])['available']<0)throw new DomainException('A refund or hold has reduced this account balance. Resolve it first.');
    $bad=RecipeInventory::rows("SELECT s.id FROM merchant_payout_allocations x JOIN merchant_payout_sources s ON s.id=x.source_id WHERE x.request_id=? AND (s.state<>'cleared' OR s.checked_at IS NULL OR s.checked_at<DATE_SUB(NOW(),INTERVAL 5 MINUTE)) LIMIT 1",'i',[$r['id']]);if($bad)throw new DomainException('Allocated funds are held or not recently verified.');
    $d=RecipeInventory::rows("SELECT id FROM merchant_payout_destinations WHERE id=? AND state='verified' AND eligible_at<=NOW()",'i',[$r['destination_id']]);if(!$d)throw new DomainException('The payout destination was replaced or is not eligible. Cancel and submit a new request.');
   }
   if($action==='approve')RecipeInventory::query('UPDATE merchant_payout_requests SET approved_by=? WHERE id=?','ii',[self::actor(),$r['id']]);
   if($action==='begin'){RecipeInventory::query('UPDATE merchant_payout_requests SET transfer_by=? WHERE id=?','ii',[self::actor(),$r['id']]);}
   if($action==='record'){
    if((int)$r['transfer_by']!==self::actor())throw new DomainException('Only the designated transfer operator can record this transfer.');$reference=self::text($input['transfer_reference']??'',6,180);
    RecipeInventory::query('UPDATE merchant_payout_requests SET transfer_reference=?,transfer_evidence=? WHERE id=?','ssi',[$reference,$reason,$r['id']]);
   }
   if(in_array($action,['paid','failed'],true)){
    if((int)$r['transfer_by']===self::actor())throw new DomainException('A different Superadmin must independently reconcile the bank transaction.');
    if(empty($input['bank_confirmed']))throw new DomainException('Confirm the outcome against the bank or wallet statement first.');
    RecipeInventory::query('UPDATE merchant_payout_requests SET reconciled_by=? WHERE id=?','ii',[self::actor(),$r['id']]);
    if($action==='paid')self::entry($a['id'],null,$r['id'],'paid:'.$r['id'],-(int)$r['amount_cents'],'disbursed');
   }
   RecipeInventory::query('UPDATE merchant_payout_requests SET state=? WHERE id=?','si',[$next[$action][1],$r['id']]);self::audit($a['id'],$action,$r['public_ref'].'; '.$reason);return $next[$action][1];
  });
 }
 public static function details($account,$kind,$value,$password){
  self::stepUp($password);$a=self::account($account);
  if($kind==='destination') {self::permission('configure_merchant_payouts',true);$row=RecipeInventory::rows('SELECT details_cipher cipher FROM merchant_payout_destinations WHERE id=? AND account_id=?','ii',[(int)$value,$account])[0]??null;}
  else {self::permission('disburse_merchant_payouts',true);$row=RecipeInventory::rows("SELECT destination_cipher cipher FROM merchant_payout_requests WHERE public_ref=? AND account_id=? AND transfer_by=? AND state IN ('processing','uncertain')",'sii',[$value,$account,self::actor()])[0]??null;}
  if(!$row)throw new DomainException('Destination details are not accessible for this action.');self::audit($a['id'],'destination_accessed',$kind.' verification or transfer details viewed.');return json_decode(PayMongo::decrypt($row['cipher']),true);
 }
 public static function freeze($account,$password,$reason,$enabled){self::permission('configure_merchant_payouts',true);self::stepUp($password);$reason=self::text($reason,10,500);RecipeInventory::atomic(function()use($account,$reason,$enabled){$a=self::account($account,true);RecipeInventory::query('UPDATE merchant_payout_accounts SET enabled=? WHERE id=?','ii',[$enabled?1:0,$a['id']]);self::audit($a['id'],$enabled?'account_enabled':'account_frozen',$reason);});}
 public static function data($account){
  self::permission('view_merchant_payouts');$a=self::account($account);
  $requests=RecipeInventory::rows('SELECT public_ref,amount_cents,destination_label,state,created_at,updated_at,transfer_reference FROM merchant_payout_requests WHERE account_id=? ORDER BY id DESC LIMIT 100','i',[$account]);
  $sources=RecipeInventory::rows('SELECT s.id,s.payment_id,s.source_type,s.gross_cents,s.net_cents,s.state,s.settlement_reference,s.checked_at,b.name branch_name FROM merchant_payout_sources s LEFT JOIN branches b ON b.id=s.branch_id WHERE s.account_id=? ORDER BY s.id DESC LIMIT 100','i',[$account]);
  return ['account'=>$a,'balances'=>self::balances($account),'requests'=>$requests,'sources'=>$sources,'destinations'=>RecipeInventory::rows('SELECT id,masked_label,state,eligible_at FROM merchant_payout_destinations WHERE account_id=? ORDER BY id DESC LIMIT 20','i',[$account]),'audit'=>RecipeInventory::rows('SELECT actor_id,action,details,created_at FROM merchant_payout_audit WHERE account_id=? ORDER BY id DESC LIMIT 100','i',[$account])];
 }
}
