<?php
require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../models/PayMongo.php';
require_once __DIR__.'/../models/PaymentSecurity.php';
header('Content-Type: application/json');header('Cache-Control: no-store');
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);echo '{"success":false}';exit;}
if(strtolower(trim(explode(';',$_SERVER['CONTENT_TYPE']??'')[0]))!=='application/json'){http_response_code(415);echo '{"success":false}';exit;}
$body=file_get_contents('php://input',false,null,0,1048577);
if(strlen($body)>1048576){http_response_code(413);echo '{"success":false}';exit;}
try {
    if(!PayMongo::ready())throw new RuntimeException('Not installed');
    if(PaymentSecurity::ready()){
        $wait=AuthSecurity::consume('payment:webhook:ip',AuthSecurity::ip(),6000,60);
        if($wait){http_response_code(429);header('Retry-After: '.$wait);echo '{"success":false}';exit;}
    }
    PayMongo::webhook($body,$_SERVER['HTTP_PAYMONGO_SIGNATURE']??'');
    echo '{"success":true}';
} catch(PayMongoApiException $error){http_response_code(503);echo '{"success":false}';}
catch(DomainException $error){http_response_code(400);echo '{"success":false}';}
catch(Throwable $error){error_log('PayMongo notification could not be processed.');http_response_code(503);echo '{"success":false}';}
