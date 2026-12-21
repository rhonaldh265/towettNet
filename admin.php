<?php
declare(strict_types=1);
require_once __DIR__.'/app/db.php';
need_admin();

if(empty($_SESSION['admin_devices_csrf']))$_SESSION['admin_devices_csrf']=bin2hex(random_bytes(32));
$csrf=(string)$_SESSION['admin_devices_csrf'];
$notice='';

if($_SERVER['REQUEST_METHOD']==='POST'&&($_POST['action']??'')==='revoke_admin_device'){
    $posted=(string)($_POST['csrf']??'');
    $mac=strtolower(trim((string)($_POST['mac']??'')));
    if(!hash_equals($csrf,$posted)){
        $notice='Security check failed. Refresh the page and try again.';
    }elseif(!preg_match('/^(?:[0-9a-f]{2}:){5}[0-9a-f]{2}$/',$mac)){
        $notice='Invalid device address.';
    }else{
        try{
            db()->selectCollection('admin_devices')->updateOne(
                ['mac'=>$mac,'status'=>'active'],
                ['$set'=>['status'=>'revoked','revoked_at'=>new MongoDB\BSON\UTCDateTime(),'updated_at'=>new MongoDB\BSON\UTCDateTime()]]
            );
            $notice='Admin access revoked for '.$mac.'. The gateway will apply the change on its next sync.';
        }catch(Throwable $e){
            error_log('Admin device revocation error: '.$e->getMessage());
            $notice='Unable to revoke this device right now.';
        }
    }
}

$users=db()->selectCollection('users')->find([],['projection'=>['username'=>1,'email'=>1,'created_at'=>1],'sort'=>['_id'=>-1],'limit'=>100]);
$payments=db()->selectCollection('payments')->find([],['sort'=>['created_at'=>-1],'limit'=>100]);
$devices=db()->selectCollection('admin_devices')->find([],['sort'=>['updated_at'=>-1,'created_at'=>-1],'limit'=>200]);
$body='<h1>towettNet administrator</h1><p><a href="/index.php">← Wi-Fi packages</a> · <a href="/logout.php">Log out</a></p>';
if($notice!=='')$body.='<p role="status" class="muted">'.h($notice).'</p>';
$body.='<h2>Authorized admin devices</h2><p class="muted">These devices have unlimited access until you revoke them. Changes take effect after the gateway synchronizes.</p><div class="table-wrap"><table><tr><th>Device name</th><th>Device MAC</th><th>Status</th><th>Authorized</th><th>Action</th></tr>';
$hasDevices=false;
foreach($devices as $d){
    $hasDevices=true;
    $mac=strtolower((string)($d['mac']??''));
    $name=trim((string)($d['name']??''))?:'Unnamed device';
    $date=isset($d['created_at'])&&$d['created_at'] instanceof MongoDB\BSON\UTCDateTime?$d['created_at']->toDateTime()->format('Y-m-d H:i'):'—';
    $active=($d['status']??'')==='active';
    $body.='<tr><td>'.h($name).'</td><td>'.h($mac).'</td><td>'.h($active?'Active':'Revoked').'</td><td>'.h($date).'</td><td>';
    if($active){
        $body.='<form method="post" onsubmit="return confirm(\'Revoke unlimited access for this device?\')"><input type="hidden" name="action" value="revoke_admin_device"><input type="hidden" name="csrf" value="'.h($csrf).'"><input type="hidden" name="mac" value="'.h($mac).'"><button type="submit">Revoke access</button></form>';
    }else{$body.='—';}
    $body.='</td></tr>';
}
if(!$hasDevices)$body.='<tr><td colspan="5">No admin devices have been authorized yet.</td></tr>';
$body.='</table></div><h2>Registered users</h2><div class="table-wrap"><table><tr><th>Username</th><th>Email</th><th>Created</th></tr>';
foreach($users as $u){$date=isset($u['created_at'])&&$u['created_at'] instanceof MongoDB\BSON\UTCDateTime?$u['created_at']->toDateTime()->format('Y-m-d H:i'):'—';$body.='<tr><td>'.h($u['username']??'').'</td><td>'.h($u['email']??'').'</td><td>'.h($date).'</td></tr>';}
$body.='</table></div><h2>Payments</h2><div class="table-wrap"><table><tr><th>Customer</th><th>M-Pesa phone</th><th>Package</th><th>Amount</th><th>Receipt</th><th>Status</th></tr>';
foreach($payments as $p){$body.='<tr><td>'.h($p['customer_name']??'').'</td><td>'.h($p['mpesa_phone']??'').'</td><td>'.h($p['package']??'').'</td><td>Ksh '.h($p['amount_paid']??$p['amount']??'').'</td><td>'.h($p['mpesa_receipt_number']??'—').'</td><td>'.h($p['status']??'').'</td></tr>';}
$body.='</table></div><p class="muted">Password values are never displayed.</p>';
page('towettNet Admin',$body);
