<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
if(!in_array('--apply',$argv,true))exit("Use --apply to install payment security.\n");
session_save_path(__DIR__.'/../scratch');
require __DIR__.'/../config/db.php';
$conn->query(file_get_contents(__DIR__.'/migrations/20261105-pos-qrph.sql'));
$conn->multi_query(file_get_contents(__DIR__.'/migrations/20261105-payment-security.sql'));
do{if($r=$conn->store_result())$r->free();}while($conn->more_results()&&$conn->next_result());
require_once __DIR__.'/../models/AuthSecurity.php';AuthSecurity::migrate($conn);
echo "Payment security installed. Resynchronize PayMongo webhooks and schedule tools/reconcile-pos-payments.php.\n";
