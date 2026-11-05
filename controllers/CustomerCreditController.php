<?php
require_once __DIR__.'/../models/PosQrPayment.php';
class CustomerCreditController {
    // Random session-bound references conceal database keys; normal authorization still applies.
    public static function link($query,$absolute=true){
        parse_str(ltrim($query,'?'),$args);$selection=[];
        foreach(['branch_id','account','print_collection'] as $key)if(isset($args[$key])){$selection[$key]=$args[$key];unset($args[$key]);}
        if($selection){
            $refs=&$_SESSION['credit_page_refs'];if(!is_array($refs))$refs=[];
            $token=null;foreach($refs as $ref=>$entry)if($entry['actor']==(int)$_SESSION['user']['id']&&$entry['selection']===$selection){$token=$ref;break;}
            if(!$token){$token=bin2hex(random_bytes(24));$refs[$token]=['actor'=>(int)$_SESSION['user']['id'],'selection'=>$selection];if(count($refs)>500)array_shift($refs);}
            $args['ref']=$token;
        }
        $path='?'.http_build_query($args);return $absolute?url($path):$path;
    }
    public function index(){
        if(isset($_GET['ref'])){
            $ref=is_string($_GET['ref'])?$_GET['ref']:'';$entry=$_SESSION['credit_page_refs'][$ref]??null;
            if(!$entry || $entry['actor']!==(int)$_SESSION['user']['id']){access_denied('This account link has expired. Reopen it from the customer directory.',404);return;}
            foreach($entry['selection'] as $key=>$value)$_GET[$key]=$value;
        }
        $legacySelection=!isset($_GET['ref'])&&(isset($_GET['branch_id'])||isset($_GET['account'])||isset($_GET['print_collection']));
        $actor=(int)$_SESSION['user']['id'];$ctx=User::access_context($actor);try{$branch=User::scoped_branch($_GET['branch_id']??$_POST['branch_id']??$ctx['branch_id']);}catch(DomainException $e){access_denied($e->getMessage());}$error=null;$owner=null;$ready=CustomerCredit::ready();
        if($ready && $branch){
            try{
                if($_SERVER['REQUEST_METHOD']==='POST'){
                    $action=$_POST['action']??'';
                    if($action==='bind')CustomerCredit::bind($branch,(int)($_POST['owner_id']??0));
                    else{
                        $owner=CustomerCredit::owner($branch);$id=(int)($_POST['account_id']??0);
                        if($id && (int)CustomerCredit::account($id)['owner_id']!==$owner)throw new DomainException('Customer account does not belong to the selected business.');
                        if($action==='create')$id=CustomerCredit::create($branch,$_POST['name']??'',$_POST['email']??'',$_POST['phone']??'',0,array_key_exists('firstname',$_POST)?$_POST:null);
                        elseif($action==='refund_collection'){
                            $collectionOrder=RecipeInventory::rows('SELECT account_id FROM split_orders WHERE id=?','i',[(int)($_POST['order_id']??0)])[0]??null;if(!$collectionOrder || (int)$collectionOrder['account_id']!==$id)throw new DomainException('Collection does not belong to this account.');
                            SplitPayment::refundCashCollection((int)$_POST['order_id'],$_POST['password']??'',$_POST['reason']??'');
                        }
                        elseif($action==='limit')CustomerCredit::setLimit($id,$_POST['limit']??'0',$_POST['status']??'',$_POST['terms_days']??0,$_POST['reason']??'');
                        elseif($action==='policy')CustomerCredit::savePolicy($owner,$_POST);
                        elseif($action==='evaluate'){CustomerCredit::permission('manage_credit_limits');RecipeInventory::atomic(function()use($id){CustomerCredit::evaluate($id);});}
                        elseif($action==='review')CustomerCredit::review((int)($_POST['review_id']??0),!empty($_POST['approve']));
                        else throw new DomainException('Unknown credit action.');
                    }
                    set_flash('success','Customer credit updated.');$tab=['bind'=>'ownership','create'=>'account','limit'=>'account','evaluate'=>'account','review'=>'account','refund_collection'=>'history','policy'=>'policy'][$action]??'profiles';redirect(self::link('?route=pos/credit&branch_id='.$branch.(!empty($id)?'&account='.$id:'').'&tab='.$tab,false));return;
                }
                $owner=CustomerCredit::owner($branch);
            }catch(DomainException $e){
                $error=$e->getMessage();
                if(($_SERVER['HTTP_X_MODAL_FORM']??'')==='1' && $_SERVER['REQUEST_METHOD']==='POST'){
                    http_response_code(422);header('Content-Type: application/json');
                    $result=['success'=>false,'message'=>$error];if($e instanceof CustomerCreditValidation)$result['field_errors']=$e->fieldErrors;if(($_POST['action']??'')==='bind')$result['field_errors']=['owner_id'=>$error];echo json_encode($result);return;
                }
            }catch(Throwable $e){
                error_log('Customer credit update failed: '.get_class($e));$error='Customer credit could not be updated. Check the migration and try again.';
                if(($_SERVER['HTTP_X_MODAL_FORM']??'')==='1' && $_SERVER['REQUEST_METHOD']==='POST'){http_response_code(500);header('Content-Type: application/json');echo json_encode(['success'=>false,'message'=>$error]);return;}
            }
        }
        if($_SERVER['REQUEST_METHOD']==='POST' && ($_SERVER['HTTP_X_MODAL_FORM']??'')==='1'){http_response_code(422);header('Content-Type: application/json');echo json_encode(['success'=>false,'message'=>!$ready?'Install the split and credit migration first.':'Select a branch before saving business ownership.']);return;}
        $branches=$ctx['global']?RecipeInventory::rows("SELECT id,name FROM branches WHERE LOWER(status)='active' ORDER BY name"):($ctx['branch_ids']?RecipeInventory::rows('SELECT id,name FROM branches WHERE id IN ('.implode(',',array_map('intval',$ctx['branch_ids'])).') ORDER BY name'):[]);
        $accounts=[];$account=null;$invoices=[];$repayments=[];$audit=[];$reviews=[];$total=0;$page=max(1,(int)($_GET['page']??1));$search=trim((string)($_GET['search']??''));
        if($ready && $owner){
            $like='%'.$search.'%';$total=(int)RecipeInventory::rows('SELECT COUNT(*) n FROM credit_accounts WHERE owner_id=? AND (name LIKE ? OR phone LIKE ? OR email LIKE ?)','isss',[$owner,$like,$like,$like])[0]['n'];$page=min($page,max(1,(int)ceil($total/20)));
            $accounts=RecipeInventory::rows('SELECT * FROM credit_accounts WHERE owner_id=? AND (name LIKE ? OR phone LIKE ? OR email LIKE ?) ORDER BY name LIMIT 20 OFFSET '.(($page-1)*20),'isss',[$owner,$like,$like,$like]);foreach($accounts as &$a)$a['totals']=CustomerCredit::totals($a['id']);unset($a);
            if(!empty($_GET['account'])){try{$account=CustomerCredit::account((int)$_GET['account']);if((int)$account['owner_id']!==$owner)throw new DomainException('Customer belongs to another business.');}catch(DomainException $e){access_denied($e->getMessage());}$account['totals']=CustomerCredit::totals($account['id']);
                $invoices=RecipeInventory::rows('SELECT * FROM credit_invoices WHERE account_id=? ORDER BY id DESC LIMIT 100','i',[$account['id']]);$repayments=RecipeInventory::rows('SELECT r.*,o.cash_cents,o.qr_cents FROM credit_repayments r JOIN split_orders o ON o.id=r.order_id WHERE r.account_id=? ORDER BY r.id DESC LIMIT 100','i',[$account['id']]);$audit=RecipeInventory::rows('SELECT * FROM credit_audit WHERE account_id=? ORDER BY id DESC LIMIT 30','i',[$account['id']]);$reviews=RecipeInventory::rows("SELECT * FROM credit_limit_reviews WHERE account_id=? AND status='pending' ORDER BY id DESC",'i',[$account['id']]);
                if($legacySelection && $_SERVER['REQUEST_METHOD']==='GET'){redirect(self::link('?'.http_build_query($_GET),false));return;}
                if(isset($_GET['print_statement']) || isset($_GET['print_collection'])){
                    CustomerCredit::permission('export_customer_credit');$collection=null;
                    if(isset($_GET['print_collection'])){$collection=RecipeInventory::rows('SELECT r.*,o.cash_cents,o.qr_cents FROM credit_repayments r JOIN split_orders o ON o.id=r.order_id WHERE r.account_id=? AND r.order_id=?','ii',[$account['id'],(int)$_GET['print_collection']])[0]??null;if(!$collection)access_denied('Collection receipt not found.',404);}
                    else{$invoices=RecipeInventory::rows('SELECT * FROM credit_invoices WHERE account_id=? ORDER BY id','i',[$account['id']]);$repayments=RecipeInventory::rows('SELECT r.*,o.cash_cents,o.qr_cents FROM credit_repayments r JOIN split_orders o ON o.id=r.order_id WHERE r.account_id=? ORDER BY r.id','i',[$account['id']]);}
                    require __DIR__.'/../views/modules/credit_statement_print.php';return;
                }
                if(($_GET['export']??'')==='csv'){CustomerCredit::permission('export_customer_credit');header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename="credit-statement.csv"');$out=fopen('php://output','w');fputcsv($out,['Type','Reference','Date','Amount PHP','Outstanding PHP','Due']);foreach(RecipeInventory::rows('SELECT * FROM credit_invoices WHERE account_id=? ORDER BY id','i',[$account['id']]) as $i)fputcsv($out,['Credit invoice',$i['sale_id'],$i['created_at'],SplitPayment::money($i['amount_cents']),SplitPayment::money($i['balance_cents']),$i['due_at']]);foreach(RecipeInventory::rows('SELECT * FROM credit_repayments WHERE account_id=? ORDER BY id','i',[$account['id']]) as $r)fputcsv($out,['Repayment ('.$r['status'].')',$r['order_id'],$r['created_at'],SplitPayment::money($r['amount_cents']),'','']);fclose($out);return;}
            }
        }
        if($legacySelection && $_SERVER['REQUEST_METHOD']==='GET'){redirect(self::link('?'.http_build_query($_GET),false));return;}
        require __DIR__.'/../views/modules/customer_credit.php';
    }
}
