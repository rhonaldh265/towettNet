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
$body='<header style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap"><div><h1>towettNet Wi-Fi</h1><p>Choose a package and connect with fast, affordable internet.</p></div><a class="btn" href="/login.php">Admin Login</a></header><h2>Available Wi-Fi packages</h2><table><tr><th>Package</th><th>Price (Ksh)</th><th>Duration</th><th>Bonus</th><th></th></tr>';
foreach($packages as $i=>$p){$body.='<tr><td>'.h($p['name']).'</td><td>'.h($p['price']).'</td><td>'.h($p['duration']).'</td><td>'.h($p['bonus']).'</td><td><button type="button" onclick="choose('.$i.')">Buy</button></td></tr>';}
$body.='</table><section id="purchase" style="display:none"><h3>Complete purchase</h3><label>Customer name</label><br><input id="cust" placeholder="Enter your name" style="width:100%"><br><label>M-Pesa phone number</label><br><input id="phone" placeholder="07XXXXXXXX" type="tel" style="width:100%"><br><label><input id="agree" type="checkbox"> I agree to the purchase</label><p><button onclick="pay()">Pay with M-Pesa</button></p></section><p id="status" class="muted" aria-live="polite"></p>
<script>
const packages='.json_encode($packages).';let selected=null;
function choose(i){selected=packages[i];document.getElementById("purchase").style.display="block";document.getElementById("status").textContent="Selected "+selected.name+" — Ksh "+selected.price;document.getElementById("purchase").scrollIntoView({behavior:"smooth"});}
async function pay(){
 const name=document.getElementById("cust").value.trim(),phone=document.getElementById("phone").value.trim();
 if(!selected||!name||!phone||!document.getElementById("agree").checked){alert("Enter your name and M-Pesa number, then accept the terms.");return;}
 const form=new URLSearchParams({name,phone,package:selected.name,amount:String(selected.price)});
 try{
  const res=await fetch("/payment.php",{method:"POST",headers:{"Content-Type":"application/x-www-form-urlencoded"},body:form});
  const data=await res.json();if(!res.ok){document.getElementById("status").textContent=data.error||"Payment could not start.";return;}
  document.getElementById("purchase").style.display="none";document.getElementById("status").textContent="M-Pesa prompt sent. Enter your PIN; waiting for confirmation.";
  let count=0;const timer=setInterval(async()=>{count++;try{const s=await fetch("/payment.php?checkoutID="+encodeURIComponent(data.checkoutRequestID));const d=await s.json();if(d.status==="paid"){clearInterval(timer);document.getElementById("status").textContent="Payment confirmed. Your package has been recorded.";}else if(d.status==="failed"){clearInterval(timer);document.getElementById("status").textContent="Payment not completed: "+(d.message||"Please try again.");}else if(count>=60){clearInterval(timer);document.getElementById("status").textContent="Still awaiting confirmation. Please wait before trying another payment.";}}catch(e){}},3000);
 }catch(e){document.getElementById("status").textContent="Network error. Please try again.";}
}
</script>';
page('towettNet Wi-Fi',$body);
