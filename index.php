<?php
require_once __DIR__.'/app/db.php';
$packages=[
 ['name'=>'Basic','price'=>2,'duration'=>'30 min','bonus'=>'10 min'],
 ['name'=>'Standard','price'=>18,'duration'=>'1 hour','bonus'=>'20 min'],
 ['name'=>'Bronze','price'=>38,'duration'=>'2 hours','bonus'=>'30 min'],
 ['name'=>'Silver','price'=>48,'duration'=>'6 hours','bonus'=>'60 min'],
 ['name'=>'Gold','price'=>88,'duration'=>'1 day','bonus'=>'80 min'],
 ['name'=>'Platinum','price'=>100,'duration'=>'2 days','bonus'=>'15 hours']
];
$body='<header class="portal-head"><div><h1>towettNet Wi-Fi</h1><p>Choose a package and enjoy fast, affordable internet.</p></div><a class="btn admin-link" href="/login.php">Admin Login</a></header><h2 class="section-title">Available Wi-Fi packages</h2><div class="table-wrap"><table><tr><th>Package</th><th>Price (Ksh)</th><th>Duration</th><th>Bonus</th><th>Action</th></tr>';
foreach($packages as $i=>$p){$body.='<tr><td>'.h($p['name']).'</td><td>'.h($p['price']).'</td><td>'.h($p['duration']).'</td><td>'.h($p['bonus']).'</td><td><button type="button" class="buy-btn" onclick="openPurchase('.$i.')">Buy Now</button></td></tr>';}
$body.='</table></div><p id="status" class="status-message" role="status" aria-live="polite"></p>
<div id="purchaseModal" class="modal" aria-hidden="true">
 <section class="modal-card" role="dialog" aria-modal="true" aria-labelledby="purchaseTitle">
  <button type="button" class="close-btn" id="closeModal" aria-label="Close" onclick="closePurchase()">&times;</button>
  <h2 id="purchaseTitle">Complete purchase</h2>
  <p id="selectedPackage" class="selected-package"></p>
  <form id="purchaseForm" onsubmit="event.preventDefault();pay();">
   <label for="cust">Customer name</label><input id="cust" autocomplete="name" placeholder="Enter your name" required>
   <label for="phone">M-Pesa phone number</label><input id="phone" type="tel" inputmode="tel" autocomplete="tel" placeholder="07XXXXXXXX" required>
   <label class="agree-line"><input id="agree" type="checkbox" required> I agree to the purchase</label>
   <button id="payButton" type="submit" class="pay-btn">Pay with M-Pesa</button>
  </form>
  <p id="modalStatus" class="modal-status" role="status" aria-live="polite">Enter your details to continue.</p>
 </section>
</div>
<script>
const packages='.json_encode($packages).';
let selected=null,requestInProgress=false,polling=false;
const modal=document.getElementById("purchaseModal");
const statusLine=document.getElementById("status");
const modalStatus=document.getElementById("modalStatus");
const payButton=document.getElementById("payButton");
const closeButton=document.getElementById("closeModal");
function openPurchase(i){
 selected=packages[i];
 payButton.disabled=false;payButton.textContent="Pay with M-Pesa";requestInProgress=false;polling=false;
 document.getElementById("selectedPackage").textContent=selected.name+" — Ksh "+selected.price+" · "+selected.duration;
 modal.classList.add("open");modal.setAttribute("aria-hidden","false");
 modalStatus.textContent="Enter your details to continue.";
 document.getElementById("cust").focus();
}
function closePurchase(){
 // Closing the dialog must never cancel or freeze an STK request already sent to the phone.
 modal.classList.remove("open");modal.setAttribute("aria-hidden","true");
}
modal.addEventListener("click",e=>{if(e.target===modal)closePurchase();});
document.addEventListener("keydown",e=>{if(e.key==="Escape"&&modal.classList.contains("open"))closePurchase();});
function setStatus(message,type="info"){
 modalStatus.textContent=message;
 modalStatus.className="modal-status "+type;
 statusLine.textContent=message;
 statusLine.className="status-message "+type;
}
function delay(ms){return new Promise(resolve=>setTimeout(resolve,ms));}
async function fetchJson(url,options={},timeoutMs=12000){
 const controller=new AbortController();
 const timer=setTimeout(()=>controller.abort(),timeoutMs);
 try{
  const response=await fetch(url,{...options,signal:controller.signal,cache:"no-store"});
  let data;try{data=await response.json();}catch(e){throw new Error("The server returned an unreadable response.");}
  if(!response.ok)throw new Error(data.error||"The server could not process the request.");
  return data;
 }finally{clearTimeout(timer);}
}
async function pay(){
 if(requestInProgress||polling)return;
 const name=document.getElementById("cust").value.trim();
 const phone=document.getElementById("phone").value.trim();
 if(!selected||!name||!phone||!document.getElementById("agree").checked){
  setStatus("Enter your name and M-Pesa number, then accept the purchase terms.","error");return;
 }
 requestInProgress=true;payButton.disabled=true;closeButton.disabled=false;
 payButton.textContent="Connecting to M-Pesa…";
 setStatus("Connecting to Safaricom. Please wait; do not press Pay again.","info");
 const deviceMac=(new URLSearchParams(window.location.search).get("mac")||"").trim().toLowerCase();
 const form=new URLSearchParams({name,phone,package:selected.name,amount:String(selected.price),mac:deviceMac});
 try{
  const data=await fetchJson("/payment.php",{method:"POST",headers:{"Content-Type":"application/x-www-form-urlencoded"},body:form},45000);
  if(!data.success||!data.checkoutRequestID)throw new Error(data.error||"Safaricom did not return a payment request.");
  requestInProgress=false;closeButton.disabled=false;payButton.textContent="Prompt sent";
  if(data.tracking===false){
   setStatus(data.message||"M-Pesa prompt sent, but payment tracking is unavailable. Do not pay again yet; check your M-Pesa messages.","warning");
   payButton.disabled=true;return;
  }
  setStatus("M-Pesa PIN prompt sent to "+phone+". Enter your PIN on your phone. We are checking for confirmation. You can close this window; the request will continue.","info");
  polling=true;
  await pollPayment(data.checkoutRequestID);
 }catch(e){
  const message=e.name==="AbortError"?"Safaricom took too long to respond. Check your phone and M-Pesa messages before trying again.":(e.message||"Unable to start M-Pesa payment.");
  setStatus(message,"error");
  requestInProgress=false;polling=false;closeButton.disabled=false;payButton.disabled=false;payButton.textContent="Try payment again";
 }
}
async function pollPayment(checkoutID){
 const started=Date.now();
 try{
  while(Date.now()-started<120000){
   await delay(3000);
   let data;
   try{data=await fetchJson("/payment.php?checkoutID="+encodeURIComponent(checkoutID),{},9000);}
   catch(e){if(Date.now()-started>110000)throw e;continue;}
   if(data.status==="paid"){
    setStatus("Payment confirmed! "+selected.name+" package payment has been received.","success");
    payButton.textContent="Payment received";payButton.disabled=true;polling=false;return;
   }
   if(data.status==="failed"){
    setStatus((data.message||"Payment was cancelled or not completed.")+" You can try again when ready.","error");
    polling=false;payButton.disabled=false;payButton.textContent="Try again";return;
   }
   setStatus("Waiting for M-Pesa confirmation… You can cancel the prompt on your phone. This page remains responsive.","info");
  }
  setStatus("We have not received a confirmation after 2 minutes. Check your M-Pesa messages first. If you were charged, do not pay again; contact the administrator to verify it.","warning");
 }catch(e){
  setStatus("We could not confirm the payment status. Check your M-Pesa messages first. If you were charged, do not pay again; contact the administrator to verify it.","warning");
 }finally{
  polling=false;requestInProgress=false;closeButton.disabled=false;
  if(payButton.textContent!=="Payment received"){payButton.disabled=false;if(payButton.textContent!=="Try again")payButton.textContent="Pay with M-Pesa";}
 }
}
</script>';
page('towettNet Wi-Fi',$body);
