<?php
require_once __DIR__.'/AuthSecurity.php';
/** Durable safeguards. No browser or webhook payload can authorize settlement. */
class PaymentSecurity {
    private static $trusted=false;
    private static $ready=null;
    public static function ready(){
        if(self::$ready===null)self::$ready=(int)RecipeInventory::rows("SELECT COUNT(*) n FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name IN ('payment_audit','payment_alerts','payment_webhook_events','payment_stock_reservations','payment_refund_checks','payment_merchant_branches')")[0]['n']===6;
        return self::$ready;
    }
    public static function requireReady(){if(!self::ready())throw new DomainException('Install the payment security migration before accepting QR Ph payments.');}
    public static function trusted(){return self::$trusted;}
    public static function requireTransport($mode){
        if($mode==='live' && PHP_SAPI!=='cli' && (empty($_SERVER['HTTPS']) || $_SERVER['HTTPS']==='off') && (int)($_SERVER['SERVER_PORT']??0)!==443)throw new DomainException('Open this page over HTTPS to use live payments.');
    }
    public static function merchantKey($mode,$public){return hash('sha256',$mode.':'.$public);}
    public static function merchantBranches($mode,$public){
        if(!self::ready())return [];
        return array_map('intval',array_column(RecipeInventory::rows('SELECT branch_id FROM payment_merchant_branches WHERE merchant_key=?','s',[self::merchantKey($mode,$public)]),'branch_id'));
    }
    public static function saveMerchantBranches($mode,$public,array $branches,$actor){
        self::requireReady();
        if((int)($_SESSION['user']['id']??0)!==(int)$actor || !User::is_superadmin($actor))throw new DomainException('Only Superadmin can bind branches to the system merchant account.');
        $key=self::merchantKey($mode,$public);$branches=array_values(array_unique(array_map('intval',$branches)));
        foreach($branches as $id)if(!RecipeInventory::rows("SELECT id FROM branches WHERE id=? AND LOWER(status)='active'",'i',[$id]))throw new DomainException('Select active branches for this merchant account.');
        RecipeInventory::query('DELETE FROM payment_merchant_branches WHERE merchant_key=?','s',[$key]);
        foreach($branches as $id)RecipeInventory::query('INSERT INTO payment_merchant_branches(merchant_key,branch_id) VALUES(?,?)','si',[$key,$id]);
        self::audit(null,'merchant_branch_bindings_updated',['reason'=>'explicit_superadmin_selection'],$actor);
    }
    public static function assertMerchant($mode,$public,$branch){
        self::requireReady();
        if(!RecipeInventory::rows('SELECT branch_id FROM payment_merchant_branches WHERE merchant_key=? AND branch_id=? FOR UPDATE','si',[self::merchantKey($mode,$public),(int)$branch]))throw new DomainException('This branch is not bound to the configured PayMongo merchant. Ask Superadmin to authorize the correct merchant account in payment settings.');
    }
    public static function audit($id,$event,array $details=[],$actor=null){
        if(!self::ready())return;
        $p=$id?RecipeInventory::rows('SELECT branch_id FROM pos_qr_payments WHERE id=?','i',[$id])[0]??null:null;
        $safe=array_intersect_key($details,array_flip(['from','to','source','reason','reference','wait_seconds','state']));
        if(self::$trusted && !isset($safe['source']))$safe['source']='trusted_reconciliation';
        RecipeInventory::query('INSERT INTO payment_audit(payment_id,actor_id,branch_id,event,details) VALUES(?,?,?,?,?)','iiiss',[$id,$actor??(self::$trusted?0:($_SESSION['user']['id']??null)),$p['branch_id']??null,substr($event,0,60),json_encode($safe,JSON_THROW_ON_ERROR)]);
    }
    public static function alert($id,$kind){
        if(!self::ready())return;
        RecipeInventory::query('INSERT INTO payment_alerts(payment_id,kind) VALUES(?,?) ON DUPLICATE KEY UPDATE occurrences=occurrences+1,last_seen=NOW(),resolved_at=NULL','is',[$id,$kind]);
    }
    public static function limit($action,$actor){
        self::requireReady();
        $limits=['split_start'=>[60,240],'split_action'=>[30,120],'qr_start'=>[8,30],'qr_cancel'=>[6,24],'qr_status'=>[30,240],'reconcile'=>[15,60],'refund'=>[5,20]];
        if(!isset($limits[$action]))throw new LogicException('Unknown payment rate limit.');
        foreach([['account',(string)$actor,$limits[$action][0]],['ip',AuthSecurity::ip(),$limits[$action][1]]] as $bucket){
            $wait=AuthSecurity::consume('payment:'.$action.':'.$bucket[0],$bucket[1],$bucket[2],60);
            if($wait){
                self::audit(null,'rate_limited',['reason'=>$action,'wait_seconds'=>$wait],$actor);
                $p=RecipeInventory::rows('SELECT id FROM pos_qr_payments WHERE cashier_id=? ORDER BY id DESC LIMIT 1','i',[$actor])[0]??null;
                if($p)self::alert($p['id'],'payment_rate_limit_exceeded');
                if(PHP_SAPI!=='cli'){http_response_code(429);header('Retry-After: '.$wait);}
                throw new DomainException('Too many payment requests. Wait '.$wait.' seconds before retrying.');
            }
        }
    }
    public static function lock($id,callable $work){
        $key='payment:'.substr(hash('sha256',RecipeInventory::rows('SELECT DATABASE() db')[0]['db'].':'.$id),0,48);
        if(!(int)RecipeInventory::rows('SELECT GET_LOCK(?,5) acquired','s',[$key])[0]['acquired'])throw new DomainException('This payment is being checked. Please retry shortly.');
        try{return $work();}finally{RecipeInventory::query('SELECT RELEASE_LOCK(?)','s',[$key]);}
    }
    public static function transition($id,$to,$payment=null,$sale=null){
        return RecipeInventory::atomic(function()use($id,$to,$payment,$sale){
            $p=RecipeInventory::rows('SELECT * FROM pos_qr_payments WHERE id=? FOR UPDATE','i',[$id])[0];
            if($p['state']===$to)return;
            $allowed=['creating'=>['pending','paid','received','review','cancelled'],'pending'=>['paid','received','review','cancelled'],'received'=>['paid','review','refunded'],'review'=>['paid','refunded'],'paid'=>['refunded'], 'cancelled'=>[], 'expired'=>[], 'refunded'=>[]];
            if(!in_array($to,$allowed[$p['state']]??[],true))throw new DomainException('Invalid payment state transition. Reconcile the provider transaction.');
            if(in_array($to,['paid','received','review'],true) && !$payment)throw new DomainException('A provider payment reference is required.');
            if($to==='paid' && (($sale===null) || !PosQrPayment::allowsCheckout($p['checkout_key'],$p['cashier_id'],$p['branch_id'])))throw new DomainException('A verified settlement context and completed sale are required.');
            if($to==='refunded' && !RecipeInventory::rows('SELECT payment_id FROM payment_refund_checks WHERE payment_id=?','i',[$id]))throw new DomainException('A verified full provider refund is required.');
            RecipeInventory::query('UPDATE pos_qr_payments SET state=?,payment_id=COALESCE(?,payment_id),sale_id=COALESCE(?,sale_id),qr_image=IF(? IN (\'creating\',\'pending\'),qr_image,NULL),last_error=? WHERE id=?','ssissi',[$to,$payment,$sale?:null,$to,$to==='review'?'Payment received. Sale needs reconciliation; do not charge again.':null,$id]);
            if(in_array($to,['paid','cancelled','refunded'],true)){
                RecipeInventory::query('DELETE FROM payment_stock_reservations WHERE payment_id=?','i',[$id]);
                RecipeInventory::query('UPDATE payment_alerts SET resolved_at=NOW() WHERE payment_id=? AND resolved_at IS NULL','i',[$id]);
            }
            self::audit($id,'state_changed',['from'=>$p['state'],'to'=>$to]);
            if($to==='review')self::alert($id,'paid_sale_needs_reconciliation');
        });
    }
    public static function held($product,$branch,$except=null){
        if(!self::ready() || $branch===null)return 0;
        $sum=0;
        foreach(RecipeInventory::rows('SELECT payment_id,quantity FROM payment_stock_reservations WHERE product_id=? AND branch_id=? FOR UPDATE','ii',[$product,$branch]) as $row){if($except===null || (int)$row['payment_id']!==(int)$except)$sum+=(int)$row['quantity'];}
        return $sum;
    }
    public static function reserve($id,$branch,array $needs,array $configIds=[]){
        self::requireReady();$all=$needs;foreach($configIds as $product)if(!isset($all[$product]))$all[$product]=0;
        ksort($all,SORT_NUMERIC);RecipeInventory::lockProducts(array_keys($all));
        foreach($needs as $product=>$quantity)if(RecipeInventory::balance($product,$branch)<$quantity)throw new DomainException('Stock changed before payment. Reload the cart.');
        foreach($all as $product=>$quantity)RecipeInventory::query('INSERT INTO payment_stock_reservations(payment_id,product_id,branch_id,quantity) VALUES(?,?,?,?)','iiii',[$id,$product,$branch,$quantity]);
        self::audit($id,'stock_reserved');
    }
    public static function assertMovable($product){
        if(self::ready() && RecipeInventory::rows('SELECT payment_id FROM payment_stock_reservations WHERE product_id=? LIMIT 1 FOR UPDATE','i',[$product]))throw new DomainException('This product is reserved by an unresolved QR Ph payment. Complete or cancel it before changing its configuration.');
    }
    public static function authorize($id,$permission){
        self::requireReady();$actor=(int)($_SESSION['user']['id']??0);
        if(!User::has_permission($actor,$permission))throw new DomainException('You do not have permission for this payment action.');
        $p=RecipeInventory::rows('SELECT * FROM pos_qr_payments WHERE id=?','i',[(int)$id])[0]??null;
        if(!$p)throw new DomainException('Payment not found.');User::assert_branch($p['branch_id']);return $p;
    }
    public static function reconcile($id){
        $p=self::authorize($id,'reconcile_payments');self::limit('reconcile',(int)$_SESSION['user']['id']);
        self::audit($id,'manual_reconciliation_requested');
        return self::asCashier($id,function()use($id,$p){return $p['state']==='creating'?PosQrPayment::recoverCreation($id):PosQrPayment::verify($id,true);});
    }
    public static function reconcileRefund($id,$ref,$password,$reason){
        $p=self::authorize($id,'reconcile_payment_refunds');self::requireTransport($p['mode']);$actor=(int)$_SESSION['user']['id'];self::limit('refund',$actor);
        $user=RecipeInventory::rows('SELECT password FROM users WHERE id=? AND deleted_at IS NULL','i',[$actor])[0]??null;
        if(!$user || !is_string($password)||strlen($password)>1024||!password_verify($password,$user['password'])){self::audit($id,'refund_reauthentication_failed');self::alert($id,'refund_reauthentication_failed');throw new DomainException('Confirm your current password to reconcile a refund.');}
        if(!is_string($ref)||!preg_match('/^ref_[A-Za-z0-9]{1,95}$/D',$ref)||!is_string($reason)||strlen(trim($reason))<5||strlen($reason)>500)throw new DomainException('Enter a valid provider refund reference and a reason of 5–500 characters.');
        return self::lock($id,function()use($id,$p,$actor,$ref,$reason){
            $current=RecipeInventory::rows('SELECT * FROM pos_qr_payments WHERE id=?','i',[$id])[0];
            if($current['state']==='refunded'){
                $prior=RecipeInventory::rows('SELECT provider_ref FROM payment_refund_checks WHERE payment_id=?','i',[$id])[0];
                if(!hash_equals($prior['provider_ref'],$ref))throw new DomainException('This payment already has a different reconciled refund.');return;
            }
            if(!in_array($current['state'],['paid','received','review'],true) || !$current['payment_id'])throw new DomainException('Only a provider-confirmed paid payment can be refunded.');
            self::audit($id,'refund_verification_requested',['reference'=>$ref,'reason'=>trim($reason)]);
            $r=PayMongo::request('GET','/v1/refunds/'.$ref,PayMongo::decrypt($p['secret_cipher']))['data']??[];$a=$r['attributes']??[];
            if(($r['id']??'')!==$ref || ($a['payment_id']??'')!==$current['payment_id'] || ($a['status']??'')!=='succeeded' || ($a['currency']??'')!=='PHP' || ($a['livemode']??null)!==($p['mode']==='live') || (int)($a['amount']??0)!==(int)$p['amount_cents']){
                self::alert($id,'refund_verification_mismatch');self::audit($id,'refund_verification_rejected');throw new DomainException('PayMongo has not confirmed a matching full refund. No local refund was recorded.');
            }
            RecipeInventory::atomic(function()use($id,$current,$ref,$actor){
                RecipeInventory::query('INSERT INTO payment_refund_checks(payment_id,provider_ref,amount_cents,actor_id) VALUES(?,?,?,?)','isii',[$id,$ref,$current['amount_cents'],$actor]);
                SplitPayment::refundCollectionOrPending($current,$actor);
                if($current['sale_id']){
                    $sale=RecipeInventory::rows('SELECT * FROM sales WHERE id=? FOR UPDATE','i',[$current['sale_id']])[0];
                    if($sale['status']!=='Completed')throw new DomainException('The sale status needs administrator reconciliation.');
                    if(!SplitPayment::refund($sale,true))CashShift::refund($sale,$actor);
                    RecipeInventory::query("UPDATE sales SET status='Refunded' WHERE id=?",'i',[$sale['id']]);Promotion::refund($sale['id']);
                }
                self::transition($id,'refunded',$current['payment_id'],$current['sale_id']);self::audit($id,'full_refund_reconciled',['reference'=>$ref]);
            });
        });
    }
    private static function asCashier($id,callable $work){
        $p=RecipeInventory::rows('SELECT * FROM pos_qr_payments WHERE id=?','i',[$id])[0]??null;
        if(!$p)throw new DomainException('Payment not found.');
        $session=$_SESSION??[];$trusted=self::$trusted;
        try{self::$trusted=true;$_SESSION['user']=['id'=>(int)$p['cashier_id'],'branch_id'=>(int)$p['branch_id']];$_SESSION['pos_branch_id']=(int)$p['branch_id'];return $work();}
        finally{$_SESSION=$session;self::$trusted=$trusted;}
    }
    public static function webhook($body,$signature){
        self::requireReady();require_once __DIR__.'/PosQrPayment.php';
        $j=json_decode($body,true);$event=$j['data']['attributes']??$j['data']??[];$type=$event['type']??'';
        if(!in_array($type,['payment.paid','payment.failed','payment_intent.succeeded','qrph.expired'],true))return false;
        $resource=$event['data']??[];$a=$resource['attributes']??[];
        $intent=$a['payment_intent_id']??(($resource['type']??'')==='payment_intent'?($resource['id']??''):null);
        $p=$intent?RecipeInventory::rows('SELECT * FROM pos_qr_payments WHERE intent_id=?','s',[$intent])[0]??null:null;
        if(!$p && isset($resource['id']))$p=RecipeInventory::rows('SELECT * FROM pos_qr_payments WHERE payment_id=? OR method_id=?','ss',[$resource['id'],$resource['id']])[0]??null;
        if(!$p){$config=PayMongo::posWebhookConfig();if(!$config)throw new DomainException('Webhook is not configured.');PayMongo::verifySignature($body,$signature,PayMongo::decrypt($config['webhook_cipher']),$config['mode']);return true;}
        $cipher=$p['webhook_cipher']??null;
        if(!$cipher){$config=PayMongo::posWebhookConfig();if(!$config)throw new DomainException('Webhook configuration is unavailable.');if(!hash_equals(PayMongo::decrypt($config['secret_cipher']),PayMongo::decrypt($p['secret_cipher'])))throw new DomainException('Webhook credentials do not match this payment.');$cipher=$config['webhook_cipher'];}
        try{PayMongo::verifySignature($body,$signature,PayMongo::decrypt($cipher),$p['mode']);}catch(DomainException $e){
            $config=PayMongo::posWebhookConfig();$valid=false;
            if($config && $config['mode']===$p['mode'] && $config['public_key']===$p['public_key'] && hash_equals(PayMongo::decrypt($config['secret_cipher']),PayMongo::decrypt($p['secret_cipher']))){
                try{PayMongo::verifySignature($body,$signature,PayMongo::decrypt($config['webhook_cipher']),$p['mode']);$valid=true;}catch(DomainException $ignored){}
            }
            if(!$valid){self::audit($p['id'],'webhook_signature_rejected',[],0);self::alert($p['id'],'webhook_signature_rejected');throw $e;}
        }
        if(($event['livemode']??null)!==($p['mode']==='live'))throw new DomainException('Webhook mode mismatch.');
        $eventId=$j['data']['id']??$j['id']??'';
        if(!is_string($eventId)||!preg_match('/^evt_[A-Za-z0-9_]{1,95}$/D',$eventId))throw new DomainException('Invalid payment event reference.');
        $key=hash('sha256',$p['mode'].'|'.$eventId);$hash=hash('sha256',$body);
        RecipeInventory::query('INSERT IGNORE INTO payment_webhook_events(event_key,provider_event,payment_id,event_type,body_hash) VALUES(?,?,?,?,?)','ssiss',[$key,$eventId,$p['id'],$type,$hash]);
        $stored=RecipeInventory::rows('SELECT * FROM payment_webhook_events WHERE event_key=?','s',[$key])[0];
        if(!hash_equals($stored['body_hash'],$hash) || (int)$stored['payment_id']!==(int)$p['id']){self::alert($p['id'],'conflicting_webhook');throw new DomainException('Conflicting webhook event.');}
        if($stored['processed_at'])return true;
        self::audit($p['id'],'webhook_received',['reference'=>$eventId,'reason'=>$type],0);
        if($type==='payment.failed')self::alert($p['id'],'provider_reported_payment_failure');
        // Durable receipt precedes provider verification; failed processing is retried by provider/worker.
        self::asCashier($p['id'],function()use($p){return PosQrPayment::verify($p['id'],true);});
        RecipeInventory::query('UPDATE payment_webhook_events SET processed_at=NOW() WHERE event_key=?','s',[$key]);
        return true;
    }
    public static function worker($limit=30){
        if(PHP_SAPI!=='cli')throw new DomainException('Reconciliation worker is CLI only.');
        self::requireReady();require_once __DIR__.'/PosQrPayment.php';$result=['checked'=>0,'errors'=>0];
        $rows=RecipeInventory::rows("SELECT * FROM pos_qr_payments WHERE state IN ('creating','pending','received','review') AND (checked_at IS NULL OR checked_at<DATE_SUB(NOW(),INTERVAL 30 SECOND)) ORDER BY COALESCE(checked_at,'2000-01-01'),id LIMIT ".max(1,min(100,(int)$limit)));
        foreach($rows as $p){
            RecipeInventory::query('UPDATE pos_qr_payments SET checked_at=NOW() WHERE id=?','i',[$p['id']]);
            try{
                $outcome=self::asCashier($p['id'],function()use($p){
                    if($p['state']==='creating')return PosQrPayment::recoverCreation($p['id']);
                    $verified=PosQrPayment::verify($p['id'],true);
                    if($verified['state']==='pending' && strtotime($p['created_at'])<time()-1860)return PosQrPayment::cancel($p['id']);
                    return $verified;
                });$result['checked']++;
                RecipeInventory::query('UPDATE payment_webhook_events SET processed_at=NOW() WHERE payment_id=? AND processed_at IS NULL','i',[$p['id']]);
                if(strtotime($p['created_at'])<time()-1800 && in_array($outcome['state']??'', ['creating','pending'],true))self::alert($p['id'],'payment_unresolved_over_30_minutes');
            }catch(Throwable $e){$result['errors']++;self::alert($p['id'],'provider_verification_failed');self::audit($p['id'],'reconciliation_failed',['reason'=>'provider_or_local_verification'],0);}
        }
        Setting::set('payment_reconciliation_heartbeat',gmdate('Y-m-d H:i:s'),'monitoring');return $result;
    }
}
