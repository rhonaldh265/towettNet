<?php
declare(strict_types=1);
require_once __DIR__.'/app/db.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$expected=envv('TOWETTNET_SYNC_TOKEN');
$provided=(string)($_SERVER['HTTP_X_TOWETTNET_TOKEN']??$_GET['token']??'');
if(!$expected||!$provided||!hash_equals($expected,$provided)){
    json_out(['error'=>'Unauthorized'],403);
}

try{
    $now=new MongoDB\BSON\UTCDateTime();
    $cursor=db()->selectCollection('subscriptions')->find([
        'status'=>'active',
        'expires_at'=>['$gt'=>$now],
        'mac'=>['$type'=>'string','$ne'=>'']
    ],['projection'=>['mac'=>1,'_id'=>0]]);

    $macs=[];
    foreach($cursor as $subscription){
        $mac=strtolower(trim((string)($subscription['mac']??'')));
        if(preg_match('/^(?:[0-9a-f]{2}:){5}[0-9a-f]{2}$/',$mac))$macs[$mac]=true;
    }
    json_out(['paid_macs'=>array_keys($macs)]);
}catch(Throwable $e){
    error_log('Active sessions API error: '.$e->getMessage());
    json_out(['error'=>'Unable to retrieve active subscriptions'],500);
}
