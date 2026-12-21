<?php
declare(strict_types=1);
require_once __DIR__.'/app/db.php';
function daraja_url(): string { return envv('MPESA_ENV','sandbox')==='production'?'https://api.safaricom.co.ke':'https://sandbox.safaricom.co.ke'; }
function daraja_token(): string {
 $key=envv('MPESA_CONSUMER_KEY');$secret=envv('MPESA_CONSUMER_SECRET');
 if(!$key||!$secret)throw new RuntimeException('Daraja credentials missing.');
 $ch=curl_init(daraja_url().'/oauth/v1/generate?grant_type=client_credentials');
 curl_setopt_array($ch,[CURLOPT_HTTPHEADER=>['Authorization: Basic '.base64_encode($key.':'.$secret)],CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>8,CURLOPT_TIMEOUT=>15]);
 $raw=curl_exec($ch);$code=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);$err=curl_error($ch);curl_close($ch);
 if($raw===false||$code!==200)throw new RuntimeException('Daraja OAuth failed: '.($err?:'HTTP '.$code));
 $data=json_decode($raw,true);if(empty($data['access_token']))throw new RuntimeException('No Daraja access token returned.');
 return $data['access_token'];
}
if($_SERVER['REQUEST_METHOD']==='POST'){

 $name=trim((string)($_POST['name']??''));$phone=preg_replace('/\D+/','',(string)($_POST['phone']??''));
 if(str_starts_with($phone,'0'))$phone='254'.substr($phone,1);
 $package=trim((string)($_POST['package']??''));
 $mac=strtolower(trim((string)($_POST['mac']??'')));
 if($mac!==''&&!preg_match('/^(?:[0-9a-f]{2}:){5}[0-9a-f]{2}$/',$mac))$mac='';
 $plans=['Basic'=>['price'=>2,'duration'=>'30 min','seconds'=>1800,'bonus'=>'10 min'],'Standard'=>['price'=>18,'duration'=>'1 hour','seconds'=>3600,'bonus'=>'20 min'],'Bronze'=>['price'=>38,'duration'=>'2 hours','seconds'=>7200,'bonus'=>'30 min'],'Silver'=>['price'=>48,'duration'=>'6 hours','seconds'=>21600,'bonus'=>'60 min'],'Gold'=>['price'=>88,'duration'=>'1 day','seconds'=>86400,'bonus'=>'80 min'],'Platinum'=>['price'=>100,'duration'=>'2 days','seconds'=>172800,'bonus'=>'15 hours']];
 $amount=(int)($_POST['amount']??0);
 if($name===''||!preg_match('/^254[17]\d{8}$/',$phone)||!isset($plans[$package])||$plans[$package]['price']!==$amount)json_out(['error'=>'Check the customer name, phone number and package.'],422);
 $plan=$plans[$package];$short=envv('MPESA_SHORTCODE');$pass=envv('MPESA_PASSKEY');$callback=envv('MPESA_CALLBACK_URL');
 if(!$short||!$pass||!$callback||!str_starts_with($callback,'https://'))json_out(['error'=>'M-Pesa configuration is incomplete. Set shortcode, passkey and public HTTPS callback URL.'],503);
 try{
  $stamp=date('YmdHis');$payload=['BusinessShortCode'=>$short,'Password'=>base64_encode($short.$pass.$stamp),'Timestamp'=>$stamp,'TransactionType'=>'CustomerPayBillOnline','Amount'=>$amount,'PartyA'=>$phone,'PartyB'=>$short,'PhoneNumber'=>$phone,'CallBackURL'=>$callback,'AccountReference'=>'towettNet','TransactionDesc'=>$package.' Wi-Fi'];
  $ch=curl_init(daraja_url().'/mpesa/stkpush/v1/processrequest');
  curl_setopt_array($ch,[CURLOPT_HTTPHEADER=>['Content-Type: application/json','Authorization: Bearer '.daraja_token()],CURLOPT_RETURNTRANSFER=>true,CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode($payload),CURLOPT_CONNECTTIMEOUT=>8,CURLOPT_TIMEOUT=>20]);
  $raw=curl_exec($ch);$code=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);$err=curl_error($ch);curl_close($ch);$reply=json_decode((string)$raw,true);
  if($raw===false||$code<200||$code>=300||!isset($reply['CheckoutRequestID'])||(string)($reply['ResponseCode']??'')!=='0'){error_log('Daraja STK failed: '.($err?: (string)$raw));json_out(['error'=>$reply['CustomerMessage']??'M-Pesa could not start the payment.'],502);}
  // Safaricom accepted the STK request. Keep this separate from database persistence
  // so an accepted PIN prompt is never incorrectly reported as a failed initiation.
  try {
   db()->selectCollection('payments')->updateOne(['checkout_request_id'=>$reply['CheckoutRequestID']],['$setOnInsert'=>[
    'checkout_request_id'=>$reply['CheckoutRequestID'],'merchant_request_id'=>$reply['MerchantRequestID']??null,
    'customer_name'=>$name,'mpesa_phone'=>$phone,'amount'=>$amount,'package'=>$package,'package_duration'=>$plan['duration'],
    'duration_seconds'=>$plan['seconds'],'bonus'=>$plan['bonus'],'mac'=>$mac,'status'=>'pending',
    'user_email'=>null,'created_at'=>new MongoDB\BSON\UTCDateTime()
   ]],['upsert'=>true]);
  } catch(Throwable $dbError) {
   error_log('STK accepted but payment tracking save failed: '.$dbError->getMessage());
   json_out(['success'=>true,'tracking'=>false,'checkoutRequestID'=>$reply['CheckoutRequestID'],
    'message'=>'Safaricom sent the PIN prompt, but the server could not save the payment record. Do not pay again yet. Check your M-Pesa messages and contact the administrator.'],200);
  }
  json_out(['success'=>true,'tracking'=>true,'checkoutRequestID'=>$reply['CheckoutRequestID']]);
 }catch(Throwable $e){error_log('STK initiation error: '.$e->getMessage());json_out(['error'=>'Unable to start M-Pesa payment. Check the server settings.'],500);}
}
if($_SERVER['REQUEST_METHOD']==='GET'){
 try{
  $col=db()->selectCollection('payments');
  $id=trim((string)($_GET['checkoutID']??''));if($id==='')json_out(['error'=>'Missing checkout ID.'],400);
  $p=$col->findOne(['checkout_request_id'=>$id]);if(!$p)json_out(['status'=>'unknown'],404);
  json_out(['status'=>$p['status']??'pending','message'=>$p['result_description']??null]);
 }catch(Throwable $e){error_log('Payment status error: '.$e->getMessage());json_out(['error'=>'Unable to check payment status.'],500);}
}
json_out(['error'=>'Invalid request.'],405);
