<?php
declare(strict_types=1);
if (session_status() !== PHP_SESSION_ACTIVE) {
    $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params(['httponly'=>true,'secure'=>$secure,'samesite'=>'Lax']);
    session_start();
}
function envv(string $key, ?string $default=null): ?string {
    $v=getenv($key); return ($v===false || $v==='') ? $default : $v;
}
function json_out(array $data,int $status=200): never {
    http_response_code($status); header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data,JSON_UNESCAPED_SLASHES); exit;
}
function h(mixed $v): string { return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
function need_login(): void { if(empty($_SESSION['user'])) { header('Location: /login.php'); exit; } }
function need_admin(): void { need_login(); if(empty($_SESSION['admin'])) { http_response_code(403); exit('Forbidden'); } }
function page(string $title,string $body): void {
 echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.h($title).'</title><style>
 *{box-sizing:border-box}body{font:16px Arial,sans-serif;background:linear-gradient(145deg,#087b50 0%,#18a36c 72%,#d9f0e4 100%);color:#18352b;margin:0;padding:28px;min-height:100vh}.box{max-width:1000px;margin:3vh auto;background:#fff;padding:30px;border-radius:18px;box-shadow:0 10px 35px #003d2528}input,button{font:inherit;padding:11px;border-radius:8px}input{border:1px solid #ccd8d1;margin:7px 0 14px;max-width:100%}button,.btn{background:#087b54;color:white;border:0;padding:11px 16px;border-radius:8px;cursor:pointer;text-decoration:none;display:inline-block}button:hover,.btn:hover{background:#066744}button:disabled{opacity:.65;cursor:wait}a{color:#087b54}table{border-collapse:collapse;width:100%;margin:14px 0;background:#fff}td,th{padding:12px;border-bottom:1px solid #e5ece8;text-align:center}th{background:#087b54;color:#fff}tr:nth-child(even){background:#f2faf5}small,.muted{color:#64776e}.portal-head{display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap}.portal-head h1{margin:0;color:#087b54}.portal-head p{color:#64776e}.section-title{margin-top:30px}.table-wrap{overflow-x:auto}.buy-btn,.pay-btn{background:#087b54;color:#fff}.status-message{min-height:24px;text-align:center;margin:14px 0;color:#52675d}.status-message.success,.modal-status.success{color:#087b54}.status-message.error,.modal-status.error{color:#b42318}.status-message.warning,.modal-status.warning{color:#946200}.modal{display:none;position:fixed;inset:0;z-index:9999;background:rgba(0,35,22,.58);align-items:center;justify-content:center;padding:18px}.modal.open{display:flex}.modal-card{width:min(100%,430px);background:#f0faf4;padding:28px 24px 22px;border-radius:17px;box-shadow:0 18px 55px #001e1480;position:relative;color:#18352b;animation:modalIn .16s ease-out}.modal-card h2{margin:0 30px 8px 0;color:#087b54}.modal-card label{display:block;font-weight:600}.modal-card input:not([type=checkbox]){display:block;width:100%;margin:6px 0 14px;padding:12px}.modal-card .agree-line{display:flex;align-items:center;gap:8px;font-weight:400;margin:4px 0 16px}.modal-card input[type=checkbox]{margin:0}.modal-card .pay-btn{width:100%;padding:13px}.modal-card .selected-package{color:#087b54;font-weight:600}.close-btn{position:absolute;right:12px;top:10px;background:transparent;color:#315447;font-size:26px;padding:2px 9px}.close-btn:hover{background:#dcefe4}.modal-status{font-size:14px;line-height:1.45;color:#64776e;margin:14px 0 0;min-height:20px}@keyframes modalIn{from{opacity:0;transform:translateY(8px) scale(.98)}to{opacity:1;transform:translateY(0) scale(1)}}@media(max-width:600px){body{padding:12px}.box{padding:18px 14px;margin:2vh auto}.portal-head h1{font-size:26px}td,th{padding:9px 7px;font-size:14px}.modal-card{padding:25px 18px 18px}}
 </style></head><body><main class="box">'.$body.'</main></body></html>';
}
