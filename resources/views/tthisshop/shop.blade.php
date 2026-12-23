<!doctype html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="referrer" content="no-referrer">
    <meta name="robots" content="noindex,nofollow">
    <meta name="theme-color" content="#171916">
    <title>TTHIS Shop · โรงพยาบาลทัพทัน</title>
    <link rel="stylesheet" href="{{ asset('css/tthisshop-fun.css') }}?v=20261020-12">
    <link rel="stylesheet" href="{{ asset('css/tthisshop-payment.css') }}?v={{ filemtime(resource_path('css/tthisshop-payment.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/tthisshop-size-guide.css') }}?v={{ filemtime(resource_path('css/tthisshop-size-guide.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/tthisshop-cart-actions.css') }}?v={{ filemtime(public_path('css/tthisshop-cart-actions.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/tthisshop-track.css') }}?v={{ filemtime(public_path('css/tthisshop-track.css')) }}">
    <script type="module" src="{{ asset('js/tthisshop-ui.js') }}?v={{ filemtime(public_path('js/tthisshop-ui.js')) }}" defer></script>
</head>
<body data-page="{{ $initialPage }}" data-product-id="{{ $productId ?? '' }}" data-shop-base="/{{ $shopAccess }}">
<header class="topbar">
    <a class="brand" href="{{ route('shop.catalog', ['shopAccess' => $shopAccess]) }}"><span>T</span> TTHIS Shop</a>
    <nav aria-label="เมนูหลัก">
        <a href="{{ route('shop.catalog', ['shopAccess' => $shopAccess]) }}">สินค้า</a>
        <a href="{{ route('shop.track', ['shopAccess' => $shopAccess]) }}">ติดตามคำสั่งซื้อ</a>
        <a href="{{ route('tthisshop.admin.login', ['shopAccess' => $shopAccess]) }}" aria-label="เข้าสู่ระบบหลังบ้านด้วย ThaID">🔐</a>
        <a class="cart-link" href="{{ route('shop.cart', ['shopAccess' => $shopAccess]) }}">ตะกร้า <b id="cart-count">0</b></a>
    </nav>
</header>
<main id="app" class="shell" aria-live="polite">
    <section class="loading"><div class="spinner"></div><p>กำลังโหลด...</p></section>
</main>
<template id="error-template"><section class="state"><h1>เกิดข้อผิดพลาด</h1><p></p><button class="button" data-retry>ลองอีกครั้ง</button></section></template>
<footer>TTHIS SHOP · โรงพยาบาลทัพทัน · เลือกง่าย สั่งซื้อสะดวก</footer>
</body>
</html>
