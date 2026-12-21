<?php
declare(strict_types=1);
require_once __DIR__.'/app/db.php';

if($_SERVER['REQUEST_METHOD']!=='POST')json_out(['error'=>'Invalid request.'],405);

$password=(string)($_POST['password']??'');
$name=trim((string)($_POST['name']??''));
$mac=strtolower(trim((string)($_POST['mac']??'')));
if($password===''||strlen($password)>512)json_out(['error'=>'Enter the admin access password.'],422);
if($name===''||strlen($name)>60)json_out(['error'=>'Enter a device name of up to 60 characters.'],422);
if(!preg_match('/^(?:[0-9a-f]{2}:){5}[0-9a-f]{2}$/',$mac))json_out(['error'=>'This device could not be identified. Reconnect to the Wi-Fi and try again.'],422);

$hash=envv('TOWETTNET_ADMIN_ACCESS_HASH');
if(!$hash){error_log('Admin access unavailable: password hash environment variable is missing.');json_out(['error'=>'Admin access is not configured yet. Please contact the administrator.'],503);}

try{
    $ip=(string)($_SERVER['REMOTE_ADDR']??'unknown');
    $rateKey=hash('sha256',$ip.'|'.$mac);
    $attempts=db()->selectCollection('admin_access_attempts');
    $windowStart=new MongoDB\BSON\UTCDateTime((time()-900)*1000);
    $recent=(int)$attempts->countDocuments(['rate_key'=>$rateKey,'created_at'=>['$gt'=>$windowStart]]);
    if($recent>=5)json_out(['error'=>'Too many attempts. Please wait 15 minutes before trying again.'],429);

    if(!password_verify($password,$hash)){
        $attempts->insertOne(['rate_key'=>$rateKey,'created_at'=>new MongoDB\BSON\UTCDateTime()]);
        json_out(['error'=>'Incorrect admin access password.'],403);
    }

    db()->selectCollection('admin_devices')->updateOne(
        ['mac'=>$mac],
        ['$set'=>['name'=>$name,'status'=>'active','updated_at'=>new MongoDB\BSON\UTCDateTime()],
         '$setOnInsert'=>['mac'=>$mac,'created_at'=>new MongoDB\BSON\UTCDateTime()]],
        ['upsert'=>true]
    );
    $attempts->deleteMany(['rate_key'=>$rateKey]);
    json_out(['success'=>true,'message'=>'This device has been authorized.getting acces ready']);
}catch(Throwable $e){
    error_log('Admin device authorization error: '.$e->getMessage());
    json_out(['error'=>'Unable to authorize this device right now. Please try again later.'],500);
}
