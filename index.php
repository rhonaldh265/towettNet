<?php
require_once __DIR__.'/app/db.php';
$packages=[
 ['name'=>'Quick','price'=>2,'duration'=>'20 minutes'],
 ['name'=>'Hourly','price'=>8,'duration'=>'1 hour'],
 ['name'=>'3-Hour','price'=>10,'duration'=>'3 hours'],
 ['name'=>'Daily','price'=>20,'duration'=>'24 hours'],
 ['name'=>'2-Day','price'=>60,'duration'=>'2 days'],
 ['name'=>'3-Day','price'=>100,'duration'=>'3 days']
];
$body='<header class="portal-head"><div><div class="brand-kicker">WELCOME TO</div><h1 style="display:flex;align-items:center;gap:11px"><span aria-hidden="true" style="display:inline-grid;place-items:center;width:46px;height:46px;border-radius:13px;background:linear-gradient(135deg,#087b54,#147da5);color:#fff;font-size:21px;font-weight:800;letter-spacing:-2px;box-shadow:0 5px 14px #087b5430">iS</span><span style="color:#087b54">info<span style="color:#147da5">Sec</span></span></h1><p>Reliable internet, simple packages, and instant M-Pesa access.</p></div><div class="admin-actions"><button type="button" class="btn" onclick="openAdminAccess()">Admin Access</button><a class="btn admin-link" href="/login.php">Admin Login</a></div></header>
<section class="welcome-panel"><div><span class="online-dot"></span> YOUR CONNECTION, YOUR WAY</div><h2>Choose your perfect package</h2><p>From a quick session to multiple days online, pick the access that fits your plans.</p></section>
<div class="package-grid">';
foreach($packages as $i=>$p){$body.='<article class="package-card"><div class="package-top"><span class="package-label">'.h($p['name']).' ACCESS</span><span class="package-icon" aria-hidden="true">◈</span></div><div class="package-price"><span class="currency">KSH</span> '.h($p['price']).'</div><div class="package-duration">'.h($p['duration']).' of internet access</div><button type="button" class="buy-btn" onclick="openPurchase('.$i.')">Choose package <span aria-hidden="true">→</span></button></article>';}
$body.='</div><p id="status" class="status-message" role="status" aria-live="polite"></p>
<div id="purchaseModal" class="modal" aria-hidden="true">
 <section class="modal-card" role="dialog" aria-modal="true" aria-labelledby="purchaseTitle">
  <button type="button" class="close-btn" id="closeModal" aria-label="Close" onclick="closePurchase()">&times;</button>
  <h2 id="purchaseTitle">Complete purchase</h2>
  <p id="selectedPackage" class="selected-package"></p>
  <form id="purchaseForm" onsubmit="event.preventDefault();pay();">
   <label for="phone">M-Pesa phone number</label><input id="phone" type="tel" inputmode="tel" autocomplete="tel" placeholder="07XXXXXXXX" required>
   <label class="agree-line"><input id="agree" type="checkbox" required> I agree to the purchase</label>
   <button id="payButton" type="submit" class="pay-btn">Pay with M-Pesa</button>
  </form>
  <p id="modalStatus" class="modal-status" role="status" aria-live="polite">Enter your M-Pesa number to continue.</p>
 </section>
</div>
<div id="adminAccessModal" class="modal" aria-hidden="true">
 <section class="modal-card" role="dialog" aria-modal="true" aria-labelledby="adminAccessTitle">
  <button type="button" class="close-btn" aria-label="Close" onclick="closeAdminAccess()">&times;</button>
  <h2 id="adminAccessTitle">Admin Access</h2>
  <p>Give this device a name and enter the admin access password to authorize it for unlimited internet.</p>
  <form onsubmit="event.preventDefault();authorizeAdminDevice();">
   <label for="adminDeviceName">Device name</label>
   <input id="adminDeviceName" type="text" maxlength="60" placeholder="Enter device name" autocomplete="off" required>
   <label for="adminAccessPassword">Admin access password</label>
   <input id="adminAccessPassword" type="password" autocomplete="current-password" required>
   <button id="adminAccessButton" type="submit" class="pay-btn">Authorize this device</button>
  </form>
  <p id="adminAccessStatus" class="modal-status" role="status" aria-live="polite"></p>
 </section>
</div>
<script>
const packages='.json_encode($packages).';
let selected=null,requestInProgress=false,polling=false,adminAccessBusy=false;
const modal=document.getElementById("purchaseModal");
const statusLine=document.getElementById("status");
const modalStatus=document.getElementById("modalStatus");
const payButton=document.getElementById("payButton");
const closeButton=document.getElementById("closeModal");
const adminAccessModal=document.getElementById("adminAccessModal");
function deviceMac(){return (new URLSearchParams(window.location.search).get("mac")||"").trim().toLowerCase();}
function openPurchase(i){
 selected=packages[i];
 payButton.disabled=false;payButton.textContent="Pay with M-Pesa";requestInProgress=false;polling=false;
 document.getElementById("selectedPackage").textContent=selected.name+" — Ksh "+selected.price+" · "+selected.duration;
 modal.classList.add("open");modal.setAttribute("aria-hidden","false");
 modalStatus.textContent="Enter your M-Pesa number to continue.";
 document.getElementById("phone").focus();
}
function closePurchase(){
 modal.classList.remove("open");modal.setAttribute("aria-hidden","true");
}
function openAdminAccess(){
 adminAccessModal.classList.add("open");adminAccessModal.setAttribute("aria-hidden","false");
 document.getElementById("adminAccessPassword").focus();
}
function closeAdminAccess(){
 adminAccessModal.classList.remove("open");adminAccessModal.setAttribute("aria-hidden","true");
}
modal.addEventListener("click",e=>{if(e.target===modal)closePurchase();});
adminAccessModal.addEventListener("click",e=>{if(e.target===adminAccessModal)closeAdminAccess();});
document.addEventListener("keydown",e=>{if(e.key==="Escape"){if(modal.classList.contains("open"))closePurchase();if(adminAccessModal.classList.contains("open"))closeAdminAccess();}});
async function authorizeAdminDevice(){
 if(adminAccessBusy)return;
 const password=document.getElementById("adminAccessPassword").value;
 const deviceName=document.getElementById("adminDeviceName").value.trim();
 const mac=deviceMac();
 const line=document.getElementById("adminAccessStatus");
 const button=document.getElementById("adminAccessButton");
 if(!deviceName||deviceName.length>60){line.textContent="Enter a device name (up to 60 characters).";line.className="modal-status error";return;}
 if(!mac){line.textContent="We could not identify this device. Disconnect and reconnect to the TowettNet Wi-Fi, then try again.";line.className="modal-status error";return;}
 adminAccessBusy=true;button.disabled=true;button.textContent="Verifying…";
 line.textContent="Checking access. Please wait.";line.className="modal-status";
 try{
  const response=await fetch("/admin_access.php",{method:"POST",headers:{"Content-Type":"application/x-www-form-urlencoded"},body:new URLSearchParams({password,mac,name:deviceName}),cache:"no-store"});
  const data=await response.json();
  if(!response.ok||!data.success)throw new Error(data.error||"Authorization could not be completed.");
  line.textContent="This device has been authorized. Internet access should become available shortly.";line.className="modal-status success";
  document.getElementById("adminAccessPassword").value="";
  document.getElementById("adminDeviceName").value="";
  button.textContent="Device authorized";
 }catch(e){
  line.textContent=e.message||"Unable to authorize this device.";line.className="modal-status error";
  button.disabled=false;button.textContent="Try again";
 }finally{adminAccessBusy=false;}
}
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
 const phone=document.getElementById("phone").value.trim();
 if(!selected||!phone||!document.getElementById("agree").checked){
  setStatus("Enter your M-Pesa number and accept the purchase terms.","error");return;
 }
 requestInProgress=true;payButton.disabled=true;closeButton.disabled=false;
 payButton.textContent="Connecting to M-Pesa…";
 setStatus("Connecting to Safaricom. Please wait; do not press Pay again.","info");
 const form=new URLSearchParams({phone,package:selected.name,amount:String(selected.price),mac:deviceMac()});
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
page('infoSec | Wi-Fi Access',$body);
