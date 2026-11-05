<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
session_save_path(__DIR__.'/../scratch');
require __DIR__.'/../config/db.php';require __DIR__.'/../models/PosQrPayment.php';
echo json_encode(PaymentSecurity::worker(30)).PHP_EOL;
