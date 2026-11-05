<?php
$report_title=$collection?'Customer Credit Repayment #'.(int)$collection['order_id']:'Customer Credit Statement';
$store_name=Setting::get('store_name','Store');$branch_name=RecipeInventory::rows('SELECT name FROM branches WHERE id=?','i',[$branch])[0]['name']??'';
$date_label=date('Y-m-d H:i');$back_url=CustomerCreditController::link('?route=pos/credit&branch_id='.$branch.'&account='.$account['id'],false);$cards=[];
$money=static function($c){return '₱'.number_format($c/100,2);};
$sections=[['title'=>'Customer Account','columns'=>['Particulars','Details'],'rows'=>[['Customer',$account['name']],['Contact',$account['email']?:$account['phone']],['Status',ucfirst($account['status'])]]]];
if($collection){
    $sections[]=['title'=>'Collection Details','columns'=>['Particulars','Amount / Reference'],'rows'=>[['Received at',$collection['created_at']],['Collection status',ucfirst($collection['status'])],['Cash',$money($collection['cash_cents'])],['Verified QR Ph',$money($collection['qr_cents'])]],'footer'=>['Total collected',$money($collection['amount_cents'])]];
}else{
    $rows=[];$charges=0;$balances=0;foreach($invoices as $i){$rows[]=['Sale #'.$i['sale_id'],$i['created_at'],$i['due_at'],$money($i['amount_cents']),$money($i['balance_cents'])];$charges+=(int)$i['amount_cents'];$balances+=(int)$i['balance_cents'];}
    $sections[]=['title'=>'Credit Purchases','columns'=>['Reference','Date','Due','Original Credit','Outstanding'],'rows'=>$rows,'footer'=>['Total','','',$money($charges),$money($balances)]];
    $rows=[];$received=0;foreach($repayments as $r){$rows[]=['Collection #'.$r['order_id'],$r['created_at'],ucfirst($r['status']),$money($r['amount_cents'])];if($r['status']==='received')$received+=(int)$r['amount_cents'];}
    $sections[]=['title'=>'Repayments','columns'=>['Reference','Date','Status','Amount'],'rows'=>$rows,'footer'=>['Net confirmed collections','','',$money($received)]];
}
$report_note='Credit repayments settle existing debt. They do not represent a new sale. Refunded collections are excluded from net collections. No interest or late fees are applied by this module.';
$print_orientation='portrait';require __DIR__.'/../layouts/report_print.php';
