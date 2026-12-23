<!doctype html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>ลองใหม่ภายหลัง · CEO Schedule</title>
    <style>
        body{margin:0;min-height:100vh;display:grid;place-items:center;background:#edf2f5;color:#122533;font:16px system-ui,-apple-system,"Noto Sans Thai",sans-serif}
        main{width:min(440px,calc(100% - 40px));box-sizing:border-box;padding:38px;border-radius:24px;background:#fff;box-shadow:0 22px 60px #23435b20;text-align:center}
        .icon{width:52px;height:52px;margin:auto;border-radius:50%;display:grid;place-items:center;background:#fff3cd;color:#9a6700;font-size:27px;font-weight:800}
        .mark{margin-top:18px;color:#087b74;font-weight:800;letter-spacing:.1em;font-size:12px}h1{font-size:28px;margin:13px 0 10px}p{margin:0;color:#647481;line-height:1.65}.notice{margin:22px 0;padding:13px 16px;border-radius:12px;background:#fff8e1;color:#765b00;font-weight:700}a{display:block;margin-top:8px;border-radius:12px;padding:14px;background:#087b74;color:#fff;text-decoration:none;font-weight:800}
    </style>
</head>
<body>
    <main role="alert">
        <div class="icon" aria-hidden="true">!</div>
        <div class="mark">ALERTTHIS · PRIVATE</div>
        <h1>ส่งคำขอบ่อยเกินไป</h1>
        <p>เพื่อความปลอดภัย ระบบจำกัดจำนวนครั้งในการเข้าสู่ระบบชั่วคราว</p>
        <div class="notice">กรุณารออีกประมาณ {{ $retryAfter }} วินาที แล้วลองใหม่</div>
        <p>ไม่ต้องเปลี่ยน PIN หรือกดส่งซ้ำระหว่างรอ</p>
        <a href="{{ route('ceo-schedule.login') }}">กลับไปหน้าเข้าสู่ระบบ</a>
    </main>
</body>
</html>
