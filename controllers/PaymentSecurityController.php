<?php
require_once __DIR__.'/../models/PosQrPayment.php';
class PaymentSecurityController {
    public function index(){
        $actor=(int)$_SESSION['user']['id'];$error=null;
        if($_SERVER['REQUEST_METHOD']==='POST'){
            try{
                if(($_POST['action']??'')==='reconcile')PaymentSecurity::reconcile((int)($_POST['payment_id']??0));
                elseif(($_POST['action']??'')==='refund')PaymentSecurity::reconcileRefund((int)($_POST['payment_id']??0),$_POST['refund_reference']??'',$_POST['password']??'',$_POST['reason']??'');
                else throw new DomainException('Unknown payment action.');
                set_flash('success','Provider status checked and payment records reconciled.');redirect('?route=pos/payments');return;
            }catch(DomainException $e){$error=$e->getMessage();}
            catch(Throwable $e){error_log('Payment security action failed: '.get_class($e));$error='The payment could not be reconciled. No new charge was requested. Check the provider reference and try again.';}
        }
        $ready=PaymentSecurity::ready();$rows=[];$total=0;$page=max(1,(int)($_GET['page']??1));
        if($ready){
            $ctx=User::access_context($actor);$scope=$ctx['global']?'1=1':(!empty($ctx['branch_ids'])?'p.branch_id IN ('.implode(',',array_map('intval',$ctx['branch_ids'])).')':'1=0');
            $total=(int)RecipeInventory::rows('SELECT COUNT(*) n FROM pos_qr_payments p WHERE '.$scope)[0]['n'];
            $page=min($page,max(1,(int)ceil($total/20)));$offset=($page-1)*20;
            $rows=RecipeInventory::rows("SELECT p.id,p.branch_id,p.cashier_id,p.state,p.amount_cents,p.mode,p.intent_id,p.payment_id,p.sale_id,p.created_at,p.last_error,b.name branch_name,u.name cashier_name,(SELECT COUNT(*) FROM payment_alerts a WHERE a.payment_id=p.id AND a.resolved_at IS NULL) alerts FROM pos_qr_payments p LEFT JOIN branches b ON b.id=p.branch_id LEFT JOIN users u ON u.id=p.cashier_id WHERE $scope ORDER BY p.id DESC LIMIT 20 OFFSET $offset");
            foreach($rows as &$row)$row['audit']=RecipeInventory::rows('SELECT event,details,actor_id,created_at FROM payment_audit WHERE payment_id=? ORDER BY id DESC LIMIT 12','i',[$row['id']]);unset($row);
        }
        require __DIR__.'/../views/modules/payment_security.php';
    }
}
