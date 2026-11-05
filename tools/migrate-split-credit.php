<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
if(!in_array('--apply',$argv,true))exit("Use --apply.\n");
session_save_path(__DIR__.'/../scratch');require __DIR__.'/../config/db.php';
$conn->multi_query(file_get_contents(__DIR__.'/migrations/20261105-split-credit.sql'));
do{if($r=$conn->store_result())$r->free();}while($conn->more_results()&&$conn->next_result());
echo "Split payments and customer credit installed. Superadmin must assign branch credit ownership before credit is used.\n";
