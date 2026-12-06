<?php
require_once __DIR__.'/app/db.php';
need_admin();
$users=db()->selectCollection('users')->find([],['projection'=>['username'=>1,'email'=>1,'created_at'=>1],'sort'=>['_id'=>-1],'limit'=>100]);
$payments=db()->selectCollection('payments')->find([],['sort'=>['created_at'=>-1],'limit'=>100]);
$body='<h1>towettNet administrator</h1><p><a href="/index.php">← Wi-Fi packages</a> · <a href="/logout.php">Log out</a></p><h2>Registered users</h2><table><tr><th>Username</th><th>Email</th><th>Created</th></tr>';
foreach($users as $u){$date=isset($u['created_at'])&&$u['created_at'] instanceof MongoDB\BSON\UTCDateTime?$u['created_at']->toDateTime()->format('Y-m-d H:i'):'—';$body.='<tr><td>'.h($u['username']??'').'</td><td>'.h($u['email']??'').'</td><td>'.h($date).'</td></tr>';}
$body.='</table><h2>Payments</h2><table><tr><th>Customer</th><th>M-Pesa phone</th><th>Package</th><th>Amount</th><th>Receipt</th><th>Status</th></tr>';
foreach($payments as $p){$body.='<tr><td>'.h($p['customer_name']??'').'</td><td>'.h($p['mpesa_phone']??'').'</td><td>'.h($p['package']??'').'</td><td>Ksh '.h($p['amount_paid']??$p['amount']??'').'</td><td>'.h($p['mpesa_receipt_number']??'—').'</td><td>'.h($p['status']??'').'</td></tr>';}
$body..='</table><p class="muted">Password values are never displayed.</p>';
page('towettNet Admin',$body);
