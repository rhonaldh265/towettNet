<?php
require_once __DIR__.'/app/db.php';
need_login();
$packages=[
 ['name'=>'Basic','price'=>2,'duration'=>'30 min','bonus'=>'10 min'],
 ['name'=>'Standard','price'=>18,'duration'=>'1 hour','bonus'=>'20 min'],
 ['name'=>'Bronze','price'=>38,'duration'=>'2 hours','bonus'=>'30 min'],
 ['name'=>'Silver','price'=>48,'duration'=>'6 hours','bonus'=>'60 min'],
 ['name'=>'Gold','price'=>88,'duration'=>'1 day','bonus'=>'80 min'],
 ['name'=>'Platinum','price'=>100,'duration'=>'2 days','bonus'=>'15 hours']
];
$body='<header style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap"><div><h1>HOME NETWORK</h1><p>Welcome, '.h($_SESSION['user']['username']).'</p></div><nav>'.(!empty($_SESSION['admin'])?'<a class="btn" href="/admin.php">Admin dashboard</a> ':'').'<a href="/logout.php">Log out</a></nav></header><p>Select a Wi-Fi package and pay with M-Pesa.</p><table><tr><th>Package</th><th>Price (Ksh)</th><th>Duration</th><th>Bonus</th><th></th></tr>';
foreach($packages as $i=>$p){$body.='<tr><td>'.h($p['name']).'</td><td>'.h($p['price']).'</td><td>'.h($p['duration']).'</td><td>'.h($p['bonus']).'</td><td><button type="button" onclick="choose('.$i.')">Buy</button></td></tr>';}
$body.='</table><section id="purchase" style="display:none"><h3>Complete purchase</h3><label>Customer name</label><br><input id="cust" value="'.h($_SESSION['user']['username']).'" style="width:100%"><br><label>M-Pesa phone number</label><br><input id="phone" placeholder="07XXXXXXXX" type="tel" style="width:100%"><br><label><input id="agree" type="checkbox"> I agree to the purchase</label><p><button onclick="pay()">Send M-Pesa prompt</button></p></section><p id="status" class="muted" aria-live="polite"></p><h3>My recent payments</h3><div id="mine">Loading…</div>
<script>
const packages='.json_encode($packages).';let selected=null;
function choose(i){selected=packages[i];document.getElementById("purchase").style.display="block";document.getElementById("status").textContent="Selected "+selected.name+" — Ksh "+selected.price;}
async function pay(){
 const name=document.getElementById("cust").value.trim(),phone=document.getElementById("phone").value.trim();
 if(!selected||!name||!phone||!document.getElementById("agree").checked){alert("Enter your name and M-Pesa number, then accept the terms.");return;}
 const form=new URLSearchParams({name,phone,package:selected.name,amount:String(selected.price)});
 try{
  const res=await fetch("/payment.php",{method:"POST",headers:{"Content-Type":"application/x-www-form-urlencoded"},body:form});
  const data=await res.json();if(!res.ok){document.getElementById("status").textContent=data.error||"Payment could not start.";return;}
  document.getElementById("purchase").style.display="none";document.getElementById("status").textContent="STK prompt sent. Enter your M-Pesa PIN; waiting for confirmation.";
  let count=0;const timer=setInterval(async()=>{count++;try{const s=await fetch("/payment.php?checkoutID="+encodeURIComponent(data.checkoutRequestID));const d=await s.json();if(d.status==="paid"){clearInterval(timer);document.getElementById("status").textContent="Payment confirmed and subscription recorded.";loadMine();}else if(d.status==="failed"){clearInterval(timer);document.getElementById("status").textContent="Payment not completed: "+(d.message||"Please try again.");loadMine();}else if(count>=60){clearInterval(timer);document.getElementById("status").textContent="Still awaiting confirmation. Refresh later to check; avoid paying again until you check the status.";}}catch(e){}},3000);
 }catch(e){document.getElementById("status").textContent="Network error. Please try again.";}
}
async function loadMine(){try{const r=await fetch("/payment.php?action=mine");const d=await r.json();document.getElementById("mine").innerHTML=d.payments.length?d.payments.map(p=>"<p>Ksh "+p.amount+" — "+p.package+" — "+p.status+" — "+p.phone+"</p>").join(""):"No payments yet.";}catch(e){document.getElementById("mine").textContent="Could not load payments.";}}
loadMine();
</script>';
page('towettNet Wi-Fi',$body);
