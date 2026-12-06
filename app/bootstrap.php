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
 *{box-sizing:border-box}body{font:16px Arial;background:#f1f6f3;color:#18352b;margin:0;padding:28px}.box{max-width:850px;margin:4vh auto;background:white;padding:26px;border-radius:14px;box-shadow:0 8px 28px #0001}input,button{font:inherit;padding:11px;border-radius:7px}input{border:1px solid #ccd8d1;margin:7px 0 14px;max-width:100%}button,.btn{background:#087b54;color:white;border:0;padding:11px 16px;border-radius:7px;cursor:pointer;text-decoration:none;display:inline-block}a{color:#087b54}table{border-collapse:collapse;width:100%;margin:14px 0}td,th{padding:9px;border-bottom:1px solid #e5ece8;text-align:left}small,.muted{color:#64776e}
 </style></head><body><main class="box">'.$body.'</main></body></html>';
}
