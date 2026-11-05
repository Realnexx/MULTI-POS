<?php
if(PHP_SAPI!=='cli')exit;
if(!in_array('--apply',$argv,true))exit("Use --apply to install POS QR Ph storage.\n");
session_save_path(__DIR__.'/../scratch');
require __DIR__.'/../config/db.php';
$conn->query(file_get_contents(__DIR__.'/migrations/20261105-pos-qrph.sql'));
echo "POS QR Ph storage installed. Configure PayMongo and use test mode before live payments.\n";
