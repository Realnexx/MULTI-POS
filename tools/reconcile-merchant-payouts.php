<?php
// Read-only provider checks plus conservative local holds. Never creates transfers or clears funds.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$actor=0;foreach($argv as $arg)if(preg_match('/^--actor=([1-9][0-9]*)$/D',$arg,$m))$actor=(int)$m[1];
if(!$actor)exit("Use --actor=ID for a Superadmin with Reconcile Merchant Funds permission.\n");
session_save_path(__DIR__.'/../scratch');require __DIR__.'/../models/MerchantPayout.php';$_SESSION['user']=['id'=>$actor];
MerchantPayout::permission('reconcile_merchant_funds',true);$failed=0;
foreach(RecipeInventory::rows('SELECT id FROM merchant_payout_accounts ORDER BY id') as $account){try{MerchantPayout::refresh((int)$account['id']);echo 'Checked payout account '.$account['id'].PHP_EOL;}catch(Throwable $e){$failed++;error_log('Payout reconciliation account '.$account['id'].': '.$e->getMessage());}}
$_SESSION=[];session_destroy();exit($failed?1:0);
