<?php
require_once __DIR__.'/../models/MerchantPayout.php';
class MerchantPayoutController {
 public function index(){
  require_permission('view_merchant_payouts');MerchantPayout::permission('view_merchant_payouts');enforce_csrf();$actor=MerchantPayout::actor();$super=User::is_superadmin($actor);$ready=MerchantPayout::ready();
  if($_SERVER['REQUEST_METHOD']==='POST'){
   header('Content-Type: application/json');header('Cache-Control: no-store');
   try{
    if(!$ready)throw new DomainException('Import the merchant payouts SQL migration first.');
    if(AuthSecurity::consume('payout_actions',(string)$actor,60,60))throw new DomainException('Too many payout actions. Please wait a minute.');
    $action=$_POST['action']??'';$account=(int)($_POST['account']??0);$message='Payout record updated.';$details=null;
    if($action==='configure')MerchantPayout::configure($_POST);
    elseif($action==='bind')MerchantPayout::bind($_POST['owner']??0,$_POST['branch']??0,$_POST['password']??'');
    else{
     MerchantPayout::account($account);
     if($action==='destination')MerchantPayout::destination($account,$_POST);
     elseif($action==='verify_destination')MerchantPayout::verifyDestination((int)($_POST['destination']??0),$_POST['password']??'',$_POST['reason']??'');
     elseif($action==='details')$details=MerchantPayout::details($account,$_POST['kind']??'',$_POST['value']??'',$_POST['password']??'');
     elseif($action==='freeze')MerchantPayout::freeze($account,$_POST['password']??'',$_POST['reason']??'',!empty($_POST['enabled']));
     elseif($action==='sync'){MerchantPayout::sync($account,$_POST['password']??'');$message='Payment sources imported and settled funds checked. Repeat to import additional batches.';}
     elseif($action==='settle'||$action==='clear')MerchantPayout::settle((int)($_POST['source']??0),$_POST['password']??'',$_POST['reference']??'',$action==='clear');
     elseif($action==='request'){MerchantPayout::request($account,$_POST['amount']??'',$_POST['request_key']??'',$_POST['password']??'');$message='Withdrawal requested. The amount is reserved until review.';}
     elseif(in_array($action,['approve','reject','cancel','begin','record','paid','failed'],true))MerchantPayout::transition($_POST['ref']??'',$action,$_POST);
     else throw new DomainException('Unknown payout action.');
    }
    echo json_encode(['success'=>true,'message'=>$message,'details'=>$details]);
   }catch(DomainException $e){http_response_code(422);echo json_encode(['success'=>false,'message'=>$e->getMessage()]);}
   catch(Throwable $e){error_log('Payout action failed: '.get_class($e).' '.$e->getMessage());http_response_code(500);echo json_encode(['success'=>false,'message'=>'The payout action could not be confirmed. Refresh the records before retrying.']);}return;
  }
  $accounts=$ready?RecipeInventory::rows('SELECT a.id,a.owner_id,a.enabled,u.name FROM merchant_payout_accounts a JOIN users u ON u.id=a.owner_id'.($super?'':' WHERE a.owner_id=?').' ORDER BY u.name',$super?'':'i',$super?[]:[$actor]):[];
  // Selection is session-bound; numeric account IDs never need to appear in the address bar.
  if(isset($_GET['selection'])&&isset($_SESSION['payout_selections'][$actor][$_GET['selection']]))$_SESSION['payout_selected'][$actor]=(int)$_SESSION['payout_selections'][$actor][$_GET['selection']];
  $selected=(int)($_SESSION['payout_selected'][$actor]??($accounts[0]['id']??0));if($selected&&!in_array($selected,array_map('intval',array_column($accounts,'id')),true))$selected=(int)($accounts[0]['id']??0);
  if($selected&&($_GET['export']??'')==='ledger'){
   MerchantPayout::account($selected);header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename="merchant-payout-ledger.csv"');header('Cache-Control: no-store');
   $out=fopen('php://output','w');fputcsv($out,['Date','Entry','Amount PHP','Source Payment','Withdrawal']);
   $query=RecipeInventory::query('SELECT l.created_at,l.entry_type,l.amount_cents,s.payment_id,r.public_ref FROM merchant_payout_ledger l LEFT JOIN merchant_payout_sources s ON s.id=l.source_id LEFT JOIN merchant_payout_requests r ON r.id=l.request_id WHERE l.account_id=? ORDER BY l.id','i',[$selected]);$result=$query->get_result();
   while($row=$result->fetch_assoc())fputcsv($out,[$row['created_at'],$row['entry_type'],number_format($row['amount_cents']/100,2,'.',''),$row['payment_id'],$row['public_ref']]);fclose($out);return;
  }
  $report=$selected?MerchantPayout::data($selected):null;$settings=$ready?MerchantPayout::settings():null;
  $owners=$super&&$ready?RecipeInventory::rows("SELECT DISTINCT u.id,u.name FROM users u JOIN user_roles ur ON ur.user_id=u.id JOIN roles r ON r.id=ur.role_id WHERE u.deleted_at IS NULL AND LOWER(REPLACE(REPLACE(REPLACE(r.name,' ',''),'_',''),'-','')) IN ('admin','superadmin') ORDER BY u.name"):[];
  $branches=$super&&$ready?RecipeInventory::rows('SELECT id,name FROM branches ORDER BY name'):[];
  require __DIR__.'/../views/modules/merchant_payouts.php';
 }
}
