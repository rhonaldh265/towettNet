<?php
require_once __DIR__.'/app/db.php';
$token=(string)($_GET['token']??$_POST['token']??'');$error='';$success='';
try{$u=$token!==''?db()->selectCollection('users')->findOne(['reset_token'=>$token,'token_expiry'=>['$gt'=>time()]]):null;}catch(Throwable $e){error_log('Reset token lookup failed: '.$e->getMessage());$u=null;}
if($_SERVER['REQUEST_METHOD']==='POST'){
 $pw=(string)($_POST['password']??'');$confirm=(string)($_POST['confirm_password']??'');
 if(!$u)$error='This reset link is invalid or expired.';
 elseif(strlen($pw)<8)$error='Password must be at least 8 characters.';
 elseif($pw!==$confirm)$error='Passwords do not match.';
 else{db()->selectCollection('users')->updateOne(['_id'=>$u['_id']],['$set'=>['password'=>password_hash($pw,PASSWORD_DEFAULT)],'$unset'=>['reset_token'=>'','token_expiry'=>'']]);$success='Password updated. You can now sign in.';}
}
$body='<h1>Choose a new password</h1>'.($error?'<p style="color:#a22">'.h($error).'</p>':'');
if($success)$body.='<p>'.h($success).' <a href="/login.php">Login</a></p>';
elseif($u)$body.='<form method="post"><input type="hidden" name="token" value="'.h($token).'"><label>New password</label><br><input type="password" name="password" minlength="8" required style="width:100%"><br><label>Confirm password</label><br><input type="password" name="confirm_password" minlength="8" required style="width:100%"><br><button>Update password</button></form>';
else $body.='<p>Invalid or expired link. <a href="/forgot_password.php">Request another</a>.</p>';
page('Reset password',$body);
