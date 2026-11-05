<?php
require_once __DIR__.'/PayMongo.php';
require_once __DIR__.'/Promotion.php';
require_once __DIR__.'/CashShift.php';
require_once __DIR__.'/PaymentSecurity.php';
require_once __DIR__.'/SplitPayment.php';

class PosQrPayment {
    private static $confirmed = null;
    public static function allowsCheckout($key,$actor,$branch) {
        return self::$confirmed && self::$confirmed['checkout_key']===$key && (int)self::$confirmed['cashier_id']===(int)$actor && (int)self::$confirmed['branch_id']===(int)$branch;
    }
    public static function reservationPayment(){return self::$confirmed['id']??null;}
    public static function settling($actor,$branch){return self::$confirmed && (int)self::$confirmed['cashier_id']===(int)$actor && (int)self::$confirmed['branch_id']===(int)$branch;}
    public static function settlementShiftId(){return self::$confirmed['shift_id']??null;}
    public static function ready() {
        return (bool)RecipeInventory::rows("SELECT 1 FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='pos_qr_payments'");
    }
    public static function active($actor) {
        if(!self::ready())return null;
        return RecipeInventory::rows("SELECT * FROM pos_qr_payments WHERE cashier_id=? AND state IN ('creating','pending','received','review') ORDER BY id DESC LIMIT 1",'i',[$actor])[0]??null;
    }
    public static function forCart($actor,$key) {
        if(!self::ready())return null;
        return RecipeInventory::rows('SELECT * FROM pos_qr_payments WHERE cashier_id=? AND checkout_key=?','is',[$actor,$key])[0]??null;
    }
    public static function matchesCart($id,$key) {return hash_equals(self::owned($id)['checkout_key'],(string)$key);}
    private static function owned($id) {
        $p=RecipeInventory::rows('SELECT * FROM pos_qr_payments WHERE id=?','i',[(int)$id])[0]??null;
        if(!$p || (int)$p['cashier_id']!==(int)($_SESSION['user']['id']??0))throw new DomainException('This payment does not belong to your cashier account.');
        User::assert_branch($p['branch_id']);PaymentSecurity::requireTransport($p['mode']);return $p;
    }
    public static function recoverCreation($id){
        if(!PaymentSecurity::trusted())throw new DomainException('Trusted reconciliation is required.');
        return self::generate(self::owned($id));
    }
    public static function start($splitId=null) {
        if(!self::ready())throw new DomainException('Install the POS QR Ph migration first.');
        PaymentSecurity::requireReady();
        $actor=(int)$_SESSION['user']['id'];$branch=RecipeInventory::branch($splitId?SplitPayment::owned($splitId)['branch_id']:($_SESSION['pos_branch_id']??null));
        if($prior=self::active($actor)){User::assert_branch($prior['branch_id']);return self::generate($prior);}
        if(!$splitId && ($prior=self::forCart($actor,$_SESSION['pos_checkout_key'])))return self::generate($prior);
        $split=$splitId?SplitPayment::qrSpec($splitId):null;
        if(!$split && SplitPayment::active($actor))throw new DomainException('Resume or cancel your split payment plan before starting another payment.');
        $c=PayMongo::posQrConfig();PaymentSecurity::requireTransport($c['mode']);PaymentSecurity::assertMerchant($c['mode'],$c['public_key'],$branch);
        if($split){
            $data=json_decode($split['snapshot'],true);$items=$data['items'];$needs=$data['needs'];$configIds=$data['config_ids'];$quotes=[];
            $amount=(int)$split['qr_cents'];$key=$split['request_key'];$shift=$split['shift_id']?['id'=>$split['shift_id']]:null;
            $snapshot=json_encode($data+['split_id'=>(int)$split['id']],JSON_THROW_ON_ERROR);
        }else{
        $items=[];
        foreach($_SESSION['pos_cart']??[] as $item)$items[]=['product_id'=>(int)($item['product_id']??$item['id']),'quantity'=>$item['quantity'],'modifiers'=>$item['modifiers']??[]];
        if(!$items)throw new DomainException('Your cart is empty.');
        $shift=CashShift::context($actor,$branch,CashShift::posIntegrated());
        $promo=['code'=>$_SESSION['pos_promo_code']??'','customer_id'=>$_SESSION['pos_promo_customer']??null,'approval_id'=>$_SESSION['pos_discount_approval']??null];
        $discount=(string)($_SESSION['pos_discount']??'0');
        $quotes=Promotion::posQuotes($_SESSION['pos_cart'],$branch);
        $needs=[];foreach($quotes as $quote)foreach($quote['needs'] as $id=>$need)$needs[$id]=($needs[$id]??0)+$need;
        foreach($needs as $id=>$need)if(RecipeInventory::balance($id,$branch)<$need)throw new DomainException('Insufficient stock. Update the cart before requesting QR Ph payment.');
        $financial=Promotion::financial($quotes,$branch,'pos',$promo['customer_id'],$promo['code'],$discount,false,$actor,$promo['approval_id']);
        $amount=$financial['total_cents'];
        if(isset($_SESSION['pos_expected_total']) && (int)$_SESSION['pos_expected_total']!==$amount)throw new DomainException('The order total changed. Reload the cart before requesting payment.');
        if($amount<100)throw new DomainException('QR Ph requires an amount of at least ₱1.00.');
        $promo['expected_total']=$amount;
        $configIds=array_keys($needs);foreach($quotes as $quote)$configIds=array_merge($configIds,[$quote['product']['id']],$quote['lock_ids']??[]);$configIds=array_values(array_unique(array_map('intval',$configIds)));
        $snapshot=json_encode(['config_ids'=>$configIds,'items'=>$items,'discount'=>$discount,'order_type'=>$_SESSION['pos_order_type']??'Dine-in','promo'=>$promo],JSON_THROW_ON_ERROR);
        $key=$_SESSION['pos_checkout_key'];
        }
        $p=RecipeInventory::atomic(function()use($actor,$branch,$shift,$key,$amount,$c,$snapshot,$needs,$configIds,$quotes,$split,$items){
        RecipeInventory::rows('SELECT id FROM users WHERE id=? FOR UPDATE','i',[$actor]);
        if($existing=self::active($actor))return $existing;
        $currentConfig=RecipeInventory::rows('SELECT * FROM paymongo_config WHERE id=1 FOR UPDATE')[0]??null;
        if(!$currentConfig || !$currentConfig['enabled'] || $currentConfig['mode']!==$c['mode'] || $currentConfig['public_key']!==$c['public_key'] || !hash_equals(PayMongo::decrypt($currentConfig['secret_cipher']),PayMongo::decrypt($c['secret_cipher'])))throw new DomainException('Merchant configuration changed. Reload before requesting payment.');
        $c=$currentConfig;PaymentSecurity::assertMerchant($c['mode'],$c['public_key'],$branch);
        RecipeInventory::lockProducts($configIds);
        if($split && $split['purpose']==='sale'){
            $nowNeeds=[];foreach($items as $item){$quote=RecipeInventory::quoteItem($item['product_id'],$item['quantity'],$item['modifiers'],$branch);foreach($quote['needs'] as $id=>$qty)$nowNeeds[$id]=($nowNeeds[$id]??0)+$qty;}
            ksort($nowNeeds);$expectedNeeds=$needs;ksort($expectedNeeds);if($nowNeeds!=$expectedNeeds)throw new DomainException('Product configuration changed before QR creation. Cancel the plan and reload.');
        }
        $currentQuotes=$split?[]:Promotion::posQuotes($_SESSION['pos_cart'],$branch);
        foreach($quotes as $index=>$quote){foreach(['needs','price_cents','quantity','modifiers','lock_ids'] as $field)if(($quote[$field]??null)!==($currentQuotes[$index][$field]??null))throw new DomainException('Product configuration changed. Reload the cart before payment.');}
        $insert=RecipeInventory::query('INSERT IGNORE INTO pos_qr_payments(cashier_id,branch_id,shift_id,checkout_key,display_token,amount_cents,mode,secret_cipher,public_key,snapshot) VALUES(?,?,?,?,?,?,?,?,?,?)','iiississss',[$actor,$branch,$shift['id']??null,$key,bin2hex(random_bytes(32)),$amount,$c['mode'],$c['secret_cipher'],$c['public_key'],$snapshot]);
        $p=RecipeInventory::rows('SELECT * FROM pos_qr_payments WHERE checkout_key=?','s',[$key])[0];
        if((int)$p['cashier_id']!==$actor)throw new DomainException('This cart payment belongs to another account.');
        if($insert->affected_rows===1){
            RecipeInventory::query('UPDATE pos_qr_payments SET webhook_cipher=? WHERE id=?','si',[$c['webhook_cipher'],$p['id']]);
            PaymentSecurity::reserve($p['id'],$branch,$needs,$configIds);
            if($split)SplitPayment::attachQr($split['id'],$p['id']);
            PaymentSecurity::audit($p['id'],'payment_created',['source'=>'pos']);
        }
        return $p;
        });
        return self::generate($p);
    }
    private static function generate($p) {
        return PaymentSecurity::lock($p['id'],function()use($p){return self::generateLocked(self::owned($p['id']));});
    }
    private static function generateLocked($p) {
        if($p['state']!=='creating')return self::summary($p);
        if(strtotime($p['created_at'])<time()-23*3600)throw new DomainException('This payment needs reconciliation before it can be retried.');
        $secret=PayMongo::decrypt($p['secret_cipher']);$key=$p['checkout_key'];
        if(!$p['intent_id']) {
            $r=PayMongo::request('POST','/v1/payment_intents',$secret,['data'=>['attributes'=>['amount'=>(int)$p['amount_cents'],'currency'=>'PHP','payment_method_allowed'=>['qrph'],'description'=>'POS payment #'.$p['id'],'metadata'=>['pos_qr_id'=>(string)$p['id']]]]],$key.'-intent')['data']??[];
            if(!preg_match('/^pi_[A-Za-z0-9]+$/D',$r['id']??''))throw new DomainException('PayMongo did not create a valid payment intent.');
            $p['intent_id']=$r['id'];RecipeInventory::query('UPDATE pos_qr_payments SET intent_id=? WHERE id=?','si',[$r['id'],$p['id']]);
        }
        $intent=PayMongo::request('GET','/v1/payment_intents/'.$p['intent_id'],$secret)['data']??[];
        if(($intent['attributes']['status']??'')==='succeeded')return self::verify($p['id'],true);
        $image=$intent['attributes']['next_action']['code']['image_url']??null;
        if(!$image) {
            if(!$p['method_id']) {
                $r=PayMongo::request('POST','/v1/payment_methods',$p['public_key'],['data'=>['attributes'=>['type'=>'qrph','expiry_seconds'=>1800]]],$key.'-method')['data']??[];
                if(!preg_match('/^pm_[A-Za-z0-9]+$/D',$r['id']??''))throw new DomainException('PayMongo did not create a valid QR payment method.');
                $p['method_id']=$r['id'];RecipeInventory::query('UPDATE pos_qr_payments SET method_id=? WHERE id=?','si',[$r['id'],$p['id']]);
            }
            $r=PayMongo::request('POST','/v1/payment_intents/'.$p['intent_id'].'/attach',$p['public_key'],['data'=>['attributes'=>['payment_method'=>$p['method_id'],'client_key'=>$intent['attributes']['client_key']??'']]],$key.'-attach');
            $image=$r['data']['attributes']['next_action']['code']['image_url']??'';
        }
        if(!is_string($image)||!preg_match('~^data:image/(png|jpeg);base64,[A-Za-z0-9+/=\r\n]+$~D',$image))throw new DomainException('PayMongo returned an unsupported QR image. Do not accept another payment until this attempt is checked.');
        RecipeInventory::query("UPDATE pos_qr_payments SET qr_image=? WHERE id=? AND state='creating'",'si',[$image,$p['id']]);
        PaymentSecurity::transition($p['id'],'pending');
        return self::summary(self::owned($p['id']));
    }
    public static function verify($id,$force=false) {
        self::owned($id);PaymentSecurity::requireReady();
        return PaymentSecurity::lock($id,function()use($id,$force){return self::verifyLocked($id,$force);});
    }
    private static function verifyLocked($id,$force) {
        $p=self::owned($id);
        if(in_array($p['state'],['paid','cancelled','expired','refunded'],true))return self::summary($p);
        if(!$p['intent_id'])return self::summary($p);
        if(!$force && $p['checked_at'] && strtotime($p['checked_at'])>time()-4)return self::summary($p);
        RecipeInventory::query('UPDATE pos_qr_payments SET checked_at=NOW() WHERE id=?','i',[$p['id']]);
        $r=PayMongo::request('GET','/v1/payment_intents/'.$p['intent_id'],PayMongo::decrypt($p['secret_cipher']))['data']??[];$a=$r['attributes']??[];
        if(($r['id']??'')!==$p['intent_id'] || (int)($a['amount']??0)!==(int)$p['amount_cents'] || ($a['currency']??'')!=='PHP' || ($a['livemode']??null)!==($p['mode']==='live') || (string)($a['metadata']['pos_qr_id']??'')!==(string)$p['id']){PaymentSecurity::alert($id,'provider_details_mismatch');PaymentSecurity::audit($id,'verification_rejected',['reason'=>'provider_details_mismatch']);throw new DomainException('The provider payment details do not match this POS payment.');}
        if(($a['status']??'')==='canceled' || ($a['status']??'')==='cancelled') {PaymentSecurity::transition($p['id'],'cancelled');$snapshot=json_decode($p['snapshot'],true);if(!empty($snapshot['split_id']))SplitPayment::cancelledQr($snapshot['split_id']);return self::summary(self::owned($id));}
        if(($a['status']??'')!=='succeeded')return self::summary($p);
        $paidEntries=array_values(array_filter($a['payments']??[],static function($entry){return ($entry['attributes']['status']??'')==='paid';}));
        if(count($paidEntries)!==1){PaymentSecurity::alert($id,'unexpected_paid_transaction_count');throw new DomainException('A single matching paid transaction must be confirmed by PayMongo.');}
        $paid=$paidEntries[0];
        if(($p['payment_id'] && $p['payment_id']!==$paid['id']) || (isset($paid['attributes']['payment_intent_id']) && $paid['attributes']['payment_intent_id']!==$p['intent_id']) || (isset($paid['attributes']['livemode']) && $paid['attributes']['livemode']!==($p['mode']==='live'))){PaymentSecurity::alert($id,'paid_reference_mismatch');throw new DomainException('Provider payment ownership does not match this attempt.');}
        if(!$paid || !preg_match('/^pay_[A-Za-z0-9]+$/D',$paid['id']??'') || (int)($paid['attributes']['amount']??0)!==(int)$p['amount_cents'] || ($paid['attributes']['currency']??'')!=='PHP' || ($paid['attributes']['source']['type']??'')!=='qrph'){PaymentSecurity::alert($id,'paid_transaction_mismatch');throw new DomainException('A matching paid QR Ph transaction has not been confirmed.');}
        try {
            RecipeInventory::atomic(function()use($p,$paid){
                $current=RecipeInventory::rows('SELECT * FROM pos_qr_payments WHERE id=? FOR UPDATE','i',[$p['id']])[0];if($current['state']==='paid')return;
                $snapshot=json_decode($p['snapshot'],true);
                if($p['shift_id'] && !RecipeInventory::rows("SELECT id FROM cash_shifts WHERE id=? AND cashier_id=? AND branch_id=? AND status='open' FOR UPDATE",'iii',[$p['shift_id'],$p['cashier_id'],$p['branch_id']]))throw new DomainException('The original cashier shift changed.');
                self::$confirmed=$p;
                try {
                    if(!empty($snapshot['split_id'])){
                        $sale=SplitPayment::receivedQr($p);
                        if($sale===null){PaymentSecurity::transition($p['id'],'received',$paid['id']);return;}
                    }else $sale=RecipeInventory::checkout((int)$p['cashier_id'],(int)$p['branch_id'],$snapshot['items'],$snapshot['discount'],number_format($p['amount_cents']/100,2,'.',''),'QR Ph',$snapshot['order_type'],$p['checkout_key'],CashShift::posIntegrated(),$snapshot['promo']);
                    PaymentSecurity::transition($p['id'],'paid',$paid['id'],$sale);
                }finally{self::$confirmed=null;}

            });
        } catch(Throwable $error) {
            error_log('Paid POS QR reconciliation #'.$p['id'].': '.$error->getMessage());
            PaymentSecurity::transition($p['id'],'review',$paid['id']);
        }
        return self::summary(self::owned($id));
    }
    public static function cancel($id) {
        self::owned($id);return PaymentSecurity::lock($id,function()use($id){return self::cancelLocked($id);});
    }
    private static function cancelLocked($id) {
        $p=self::owned($id);PaymentSecurity::audit($id,'cancellation_requested');$verified=self::verify($id,true);
        if(in_array($verified['state'],['paid','received','review','cancelled','expired','refunded'],true))return $verified;
        if(!$p['intent_id'])throw new DomainException('Retry generating the QR to recover the pending provider reference before cancellation.');
        PayMongo::request('POST','/v1/payment_intents/'.$p['intent_id'].'/cancel',PayMongo::decrypt($p['secret_cipher']),null,$p['checkout_key'].'-cancel');
        return self::verify($id,true);
    }
    public static function summary($p,$customer=false) {
        $result=['id'=>(int)$p['id'],'state'=>$p['state'],'amount'=>number_format($p['amount_cents']/100,2,'.',''),'mode'=>$p['mode'],'qr_image'=>in_array($p['state'],['creating','pending'],true)?$p['qr_image']:null,'sale_id'=>$p['sale_id']?(int)$p['sale_id']:null,'message'=>$p['last_error']??''];
        $snapshot=json_decode($p['snapshot'],true);if(!$customer && !empty($snapshot['split_id']))$result['split']=SplitPayment::summary(SplitPayment::owned($snapshot['split_id']));
        if(!$customer)$result['display_url']=url('?route=pos_payment_display&token='.$p['display_token']);
        return $result;
    }
    public static function customer($token) {
        if(!self::ready() || !is_string($token)||!preg_match('/^[a-f0-9]{64}$/D',$token))return null;
        $p=RecipeInventory::rows('SELECT * FROM pos_qr_payments WHERE display_token=? AND created_at>DATE_SUB(NOW(),INTERVAL 1 DAY)','s',[$token])[0]??null;
        if(!$p)return null;
        PaymentSecurity::requireTransport($p['mode']);
        $result=self::summary($p,true);unset($result['sale_id'],$result['message']);return $result;
    }
}
