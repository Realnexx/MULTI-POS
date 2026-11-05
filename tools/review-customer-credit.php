<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
session_save_path(__DIR__.'/../scratch');require __DIR__.'/../config/db.php';require __DIR__.'/../models/CustomerCredit.php';
if(!CustomerCredit::ready())exit("Install the split credit migration first.\n");
$result=['reviewed'=>0,'failed'=>0];$session=$_SESSION;
foreach(RecipeInventory::rows("SELECT id,owner_id FROM credit_accounts WHERE status='active' ORDER BY id") as $account){
    try{$_SESSION['user']=['id'=>(int)$account['owner_id']];RecipeInventory::atomic(function()use($account){CustomerCredit::evaluate($account['id']);});$result['reviewed']++;}
    catch(Throwable $e){$result['failed']++;error_log('Credit policy review failed for account #'.(int)$account['id']);}
}
$_SESSION=$session;echo json_encode($result).PHP_EOL;
