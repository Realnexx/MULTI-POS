<?php
require_once __DIR__.'/../config/db.php';require_once __DIR__.'/../models/PosQrPayment.php';require_once __DIR__.'/../middleware/access_policy.php';
$action=$_POST['action']??'';authorize_action('split_payment',$action);header('Content-Type: application/json');header('Cache-Control: no-store');
try{
    $actor=(int)$_SESSION['user']['id'];$branch=RecipeInventory::branch($_SESSION['pos_branch_id']??$_SESSION['user']['branch_id']??null);
    if(in_array($action,['start','cash','cancel','return_cash','qr','status'],true)){
        $limit=$action==='status'?'qr_status':($action==='cancel'?'qr_cancel':($action==='qr'||($action==='start'&&(float)($_POST['qr']??0)>0)?'qr_start':($action==='start'?'split_start':'split_action')));PaymentSecurity::limit($limit,$actor);
    }
    $payment=null;$plan=null;
    if($action==='customers'){
        CustomerCredit::permission('view_customer_credit');$owner=CustomerCredit::owner($branch);$q=trim((string)($_POST['query']??''));$like='%'.$q.'%';$rows=RecipeInventory::rows('SELECT id,name,email,phone,status,limit_cents,user_id FROM credit_accounts WHERE owner_id=? AND (name LIKE ? OR phone LIKE ? OR email LIKE ?) ORDER BY name LIMIT 30','isss',[$owner,$like,$like,$like]);foreach($rows as &$row)$row['credit']=CustomerCredit::totals($row['id']);unset($row);echo json_encode(['success'=>true,'customers'=>$rows]);exit;
    }
    if($action==='create_customer'){$id=CustomerCredit::create($branch,$_POST['name']??'',$_POST['email']??'',$_POST['phone']??'');echo json_encode(['success'=>true,'account_id'=>$id,'message'=>'Customer profile created or matched. Credit requires an approved limit.']);exit;}
    if($action==='start'){
        $plan=SplitPayment::start($_POST);
        if($plan['state']==='pending' && (float)$plan['qr']>0){$payment=PosQrPayment::start($plan['id']);if(!empty($_POST['cash_received']) && (float)$plan['cash']>0){SplitPayment::confirmCash($plan['id']);$payment=PosQrPayment::verify($payment['id'],true);}$plan=SplitPayment::summary(SplitPayment::owned($plan['id']));}
    }
    else{
        $o=!empty($_POST['order_id'])?SplitPayment::owned((int)$_POST['order_id']):SplitPayment::active($actor);
        if(!$o){echo json_encode(['success'=>true,'plan'=>null]);exit;}
        if($action==='cash'){SplitPayment::confirmCash($o['id']);$o=SplitPayment::owned($o['id']);if($o['qr_payment_id'])$payment=PosQrPayment::verify($o['qr_payment_id'],true);}
        elseif($action==='cancel')SplitPayment::cancel($o['id']);
        elseif($action==='return_cash')SplitPayment::returnCash($o['id']);
        elseif($action==='qr'){$payment=PosQrPayment::start($o['id']);}
        elseif($action==='status' && $o['qr_payment_id'])$payment=PosQrPayment::verify($o['qr_payment_id']);
        $plan=SplitPayment::summary(SplitPayment::owned($o['id']));
    }
    $o=SplitPayment::owned($plan['id']);
    if($o['purpose']==='sale' && in_array($o['state'],['complete','cancelled','refunded'],true) && hash_equals($_SESSION['pos_checkout_key']??'',$o['request_key'])){
        if(in_array($o['state'],['complete','refunded'],true)){$_SESSION['pos_cart']=[];$_SESSION['pos_discount']=0;unset($_SESSION['pos_promo_code'],$_SESSION['pos_promo_customer'],$_SESSION['pos_discount_approval'],$_SESSION['pos_expected_total']);}
        $_SESSION['pos_checkout_key']=bin2hex(random_bytes(16));
    }
    echo json_encode(['success'=>true,'plan'=>$plan,'payment'=>$payment,'request_key'=>$_SESSION['pos_checkout_key']??null,'credit_totals'=>$o['purpose']==='repayment'&&$o['account_id']?CustomerCredit::totals($o['account_id']):null]);
}catch(Throwable $e){if(!($e instanceof DomainException))error_log('Split checkout: '.$e->getMessage());$pending=SplitPayment::active((int)($_SESSION['user']['id']??0));
    echo json_encode(['success'=>false,'plan'=>$pending?SplitPayment::summary($pending):null,'message'=>$e instanceof DomainException?$e->getMessage():'Payment could not be processed. Check status before collecting more money.']);}
