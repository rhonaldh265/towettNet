<?php
require_once __DIR__.'/app/db.php';
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 $email=strtolower(trim((string)($_POST['email']??''))); $pw=(string)($_POST['password']??'');
 try {
  $users=db()->selectCollection('users'); $u=$users->findOne(['email'=>$email]);
  if($u && isset($u['password'])){
   $stored=(string)$u['password']; $ok=password_verify($pw,$stored);
   if(!$ok && !str_starts_with($stored,'$2y$') && !str_starts_with($stored,'$argon2')){
    $ok=hash_equals($stored,$pw);
    if($ok) $users->updateOne(['_id'=>$u['_id']],['$set'=>['password'=>password_hash($pw,PASSWORD_DEFAULT)]]);
   }
   if($ok && strtolower((string)envv('ADMIN_EMAIL',''))===$email){
    session_regenerate_id(true);
    $_SESSION['user']=['email'=>$email,'username'=>(string)($u['username']??$email),'id'=>(string)$u['_id']];
    $_SESSION['admin']=strtolower((string)envv('ADMIN_EMAIL',''))===$email;
    header('Location: /admin.php'); exit;
   }
  }
  $error='Incorrect admin email or password.';
 } catch(Throwable $e){error_log('Login error: '.$e->getMessage());$error='Login is temporarily unavailable. Check the server configuration.';}
}
if(!empty($_SESSION['user']) && !empty($_SESSION['admin'])){header('Location: /admin.php');exit;}
page('Login | towettNet','<h1>towettNet</h1><p class="muted">Administrator access only.</p>'.($error?'<p style="color:#a22">'.h($error).'</p>':'').'<form method="post"><label>Email address</label><br><input style="width:100%" type="email" name="email" required autocomplete="username"><br><label>Password</label><br><input style="width:100%" type="password" name="password" required autocomplete="current-password"><br><button>Login</button></form><p><a href="/forgot_password.php">Forgot password?</a></p>');
