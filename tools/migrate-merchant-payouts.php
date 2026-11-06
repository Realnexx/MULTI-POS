<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
if(!in_array('--apply',$argv,true))exit("Use --apply to install merchant payouts. Online: import tools/migrations/20261106-merchant-payouts.sql in phpMyAdmin.\n");
session_save_path(__DIR__.'/../scratch');
require __DIR__.'/../config/db.php';
$conn->multi_query(file_get_contents(__DIR__.'/migrations/20261106-merchant-payouts.sql'));
do{if($r=$conn->store_result())$r->free();}while($conn->more_results()&&$conn->next_result());
echo "Merchant payout tables installed. Requests default to disabled; no existing payments or balances were changed.\n";
