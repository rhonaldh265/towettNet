<?php
require_once __DIR__.'/app/db.php';
$msg='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 $email=strtolower(trim((string)($_POST['email']??'')));
 try{
  $u=db()->selectCollection('users')->findOne(['email'=>$email]);
  if($u){
   $token=bin2hex(random_bytes(32));db()->selectCollection('users')->updateOne(['_id'=>$u['_id']],['$set'=>['reset_token'=>$token,'token_expiry'=>time()+1800]]);
   $base=rtrim((string)envv('APP_BASE_URL',''),'/');$key=envv('SENDGRID_API_KEY');
   if($base&&$key&&envv('MAIL_FROM_EMAIL')){
    $link=$base.'/reset_password.php?token='.$token;
    $data=['personalizations'=>[['to'=>[['email'=>$email]],'subject'=>'towettNet password reset']],'from'=>['email'=>envv('MAIL_FROM_EMAIL')],'content'=>[['type'=>'text/html','value'=>'<p>Reset your password within 30 minutes:</p><p><a href="'.h($link).'">Reset password</a></p>']]];
    $ch=curl_init('https://api.sendgrid.com/v3/mail/send');curl_setopt_array($ch,[CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$key,'Content-Type: application/json'],CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode($data),CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>20]);$response=curl_exec($ch);$code=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);if($code!==202)error_log('SendGrid reset email failed: '.(string)$response);
   }else error_log('Password reset email not sent: configure APP_BASE_URL, SENDGRID_API_KEY and MAIL_FROM_EMAIL.');
  }
  $msg='If the account exists and email is configured, a reset link has been sent.';
 }catch(Throwable $e){error_log('Password reset request failed: '.$e->getMessage());$msg='Unable to process your request right now.';}
}
page('Forgot password','<h1>Reset password</h1><p>'.h($msg).'</p><form method="post"><label>Email address</label><br><input type="email" name="email" required style="width:100%"><button>Send reset link</button></form><p><a href="/login.php">Back to login</a></p>');
