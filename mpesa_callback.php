<?php
declare(strict_types=1);
require_once __DIR__.'/app/db.php';
header('Content-Type: application/json; charset=utf-8');
try{
 $body=json_decode(file_get_contents('php://input'),true);$cb=$body['Body']['stkCallback']??null;
 if(!$cb||empty($cb['CheckoutRequestID'])){http_response_code(400);echo json_encode(['Result'=>'Invalid callback']);exit;}
 $checkout=(string)$cb['CheckoutRequestID'];$code=(int)($cb['ResultCode']??1);$desc=(string)($cb['ResultDesc']??'No description');
 $meta=[];foreach(($cb['CallbackMetadata']['Item']??[]) as $item)if(isset($item['Name']))$meta[$item['Name']]=$item['Value']??null;
 $payments=db()->selectCollection('payments');$payment=$payments->findOne(['checkout_request_id'=>$checkout]);
 if(!$payment){error_log('Callback for unknown CheckoutRequestID: '.$checkout);echo json_encode(['Result'=>'Accepted']);exit;}
 $set=['status'=>$code===0?'paid':'failed','result_code'=>$code,'result_description'=>$desc,'callback_received_at'=>new MongoDB\BSON\UTCDateTime()];
 if($code===0){
  $set['mpesa_receipt_number']=$meta['MpesaReceiptNumber']??null;
  $set['mpesa_phone']=isset($meta['PhoneNumber'])?(string)$meta['PhoneNumber']:($payment['mpesa_phone']??null);
  $set['amount_paid']=$meta['Amount']??($payment['amount']??null);
  $set['transaction_date']=isset($meta['TransactionDate'])?(string)$meta['TransactionDate']:null;
  $payments->updateOne(['_id'=>$payment['_id'],'status'=>['$ne'=>'paid']],['$set'=>$set]);
  $duration=(int)($payment['duration_seconds']??0);$start=time();$expiry=$duration>0?$start+$duration:null;
  db()->selectCollection('subscriptions')->updateOne(['checkout_request_id'=>$checkout],['$setOnInsert'=>[
   'checkout_request_id'=>$checkout,'user_email'=>$payment['user_email']??null,'customer_name'=>$payment['customer_name']??null,
   'mpesa_phone'=>$set['mpesa_phone'],'package'=>$payment['package']??null,'package_duration'=>$payment['package_duration']??null,
   'bonus'=>$payment['bonus']??null,'amount'=>$set['amount_paid'],'duration_seconds'=>$duration,
   'mac'=>strtolower(trim((string)($payment['mac']??''))),
   'starts_at'=>new MongoDB\BSON\UTCDateTime($start*1000),
   'expires_at'=>$expiry?new MongoDB\BSON\UTCDateTime($expiry*1000):null,
   'status'=>'active','created_at'=>new MongoDB\BSON\UTCDateTime()
  ]],['upsert'=>true]);
 }else{$payments->updateOne(['_id'=>$payment['_id'],'status'=>['$ne'=>'paid']],['$set'=>$set]);}
 echo json_encode(['Result'=>'Accepted']);
}catch(Throwable $e){error_log('Daraja callback error: '.$e->getMessage());http_response_code(500);echo json_encode(['Result'=>'Error']);}
