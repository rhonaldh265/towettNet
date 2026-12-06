<?php
require_once __DIR__.'/app/db.php';
$msg='';$error=false;
if($_SERVER['REQUEST_METHOD']==='POST'){
 $email=strtolower(trim((string)($_POST['email']??'')));
 $base=rtrim((string)envv('APP_BASE_URL',''),'/');
 $key=envv('SENDGRID_API_KEY');$from=envv('MAIL_FROM_EMAIL');
 if(!$base||!$key||!$from){
  $msg='Password reset email is not configured on the server. The administrator must set APP_BASE_URL, SENDGRID_API_KEY and MAIL_FROM_EMAIL in Render.';
  $error=true;
 }else{
  try{
   $u=db()->selectCollection('users')->findOne(['email'=>$email]);
   if($u){
    $token=bin2hex(random_bytes(32));
    db()->selectCollection('users')->updateOne(['_id'=>$u['_id']],['$set'=>['reset_token'=>$token,'token_expiry'=>time()+1800]]);
    $link=$base.'/reset_password.php?token='.$token;
    $data=['personalizations'=>[['to'=>[['email'=>$email]],'subject'=>'towettNet password reset']],'from'=>['email'=>$from],'content'=>[['type'=>'text/html','value'=>'<p>Reset your password within 30 minutes:</p><p><a href="'.h($link).'">Reset password</a></p>']]];
    $ch=curl_init('https://api.sendgrid.com/v3/mail/send');
    curl_setopt_array($ch,[CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$key,'Content-Type: application/json'],CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode($data),CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>20]);
    $response=curl_exec($ch);$code=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);$curlError=curl_error($ch);curl_close($ch);
    if($response===false||$code!==202){
     error_log('SendGrid reset email failed: HTTP '.$code.' '.($curlError?: (string)$response));
     $msg='The reset email service rejected the request. Check the SendGrid API key and verify the sender email in SendGrid.';
     $error=true;
    }else $msg='If the account exists, a reset link has been sent. Check your inbox and spam folder.';
   }else $msg='If the account exists, a reset link has been sent. Check your inbox and spam folder.';
  }catch(Throwable $e){
   error_log('Password reset request failed: '.$e->getMessage());
   $msg='The password reset request could not reach the account database. Check the MONGODB_URI, database access and Render logs.';
   $error=true;
  }
 }
}
page('Forgot password','<h1>Reset password</h1><p'.($error?' style="color:#a22"':'').'>'.h($msg).'</p><form method="post"><label>Email address</label><br><input type="email" name="email" required style="width:100%"><button>Send reset link</button></form><p><a href="/login.php">Back to admin login</a> · <a href="/">Wi-Fi packages</a></p>');
