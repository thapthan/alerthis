<!doctype html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>TTHIS Shop · เข้าสู่ระบบผู้ดูแล</title>
    <style>body{margin:0;min-height:100vh;display:grid;place-items:center;background:#f5f7ff;color:#17235e;font:16px system-ui,-apple-system,"Noto Sans Thai",sans-serif}.card{width:min(410px,calc(100% - 42px));padding:38px;border-radius:24px;background:#fff;box-shadow:0 22px 60px #263fc81a;text-align:center}.icon{display:grid;width:58px;height:58px;margin:auto;place-items:center;border-radius:18px;background:#e9edff;font-size:28px}h1{margin:18px 0 8px;font-size:27px}p{color:#697296;line-height:1.65}.button{width:100%;margin-top:20px;border:0;border-radius:999px;padding:14px;background:#3657ed;color:#fff;font:inherit;font-weight:800;cursor:pointer}.error{margin-top:18px;padding:12px;border-radius:12px;color:#9e3022;background:#fff0ea;font-size:14px}</style>
</head>
<body><main class="card"><div class="icon" aria-hidden="true">🔐</div><h1>เข้าสู่ระบบหลังบ้าน</h1><p>ยืนยันตัวตนผ่านแอป ThaID เพื่อเข้าถึงระบบจัดการคำสั่งซื้อ</p>@if(session('tthisshop_admin_error'))<p class="error">{{ session('tthisshop_admin_error') }}</p>@endif<form id="thaid-login" method="post" action="{{ route('tthisshop.admin.start', ['shopAccess' => request()->route('shopAccess')]) }}">@csrf<button class="button" type="submit">เข้าสู่ระบบด้วย ThaID</button></form></main><script>document.querySelector('#thaid-login').addEventListener('submit',function(){const button=this.querySelector('button');button.disabled=true;button.textContent='กำลังเชื่อมต่อ ThaID…';});</script></body>
</html>
