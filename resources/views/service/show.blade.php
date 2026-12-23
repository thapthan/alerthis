<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex,nofollow,noarchive">
        <meta http-equiv="Cache-Control" content="no-store, no-cache, must-revalidate, max-age=0">
        <meta http-equiv="Pragma" content="no-cache">
        <meta http-equiv="Expires" content="0">

        <title>{{ config('app.name', 'AlertThis') }}</title>

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif
    </head>
    <body class="min-h-screen bg-zinc-50 text-zinc-950 antialiased">
        <main class="mx-auto flex min-h-screen w-full max-w-6xl flex-col px-4 py-6 sm:px-6 lg:px-8">
            <header class="flex flex-col gap-4 border-b border-zinc-200 pb-5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-sm font-medium text-teal-700">AlertThis</p>
                    <h1 class="mt-1 text-2xl font-semibold">ข้อมูลการให้บริการออนไลน์</h1>
                </div>
                <div class="rounded-md border border-zinc-200 bg-white px-3 py-2 text-sm text-zinc-600">
                    อัปเดตจาก API ภายในแบบไม่เก็บแคช
                </div>
            </header>

            <section class="grid flex-1 gap-4 py-6 lg:grid-cols-[1.2fr_0.8fr]">
                <div class="rounded-lg border border-zinc-200 bg-white p-5 shadow-sm">
                    @if ($error)
                        <div class="rounded-md border border-amber-300 bg-amber-50 p-4 text-amber-900">
                            {{ $error }}
                        </div>
                    @else
                        <div class="flex flex-col gap-5">
                            <div>
                                <p class="text-sm text-zinc-500">ชื่อบริการ</p>
                                <h2 class="mt-1 text-xl font-semibold">{{ data_get($status, 'service.name', data_get($status, 'name', 'บริการ')) }}</h2>
                            </div>

                            <div class="grid gap-3 sm:grid-cols-3">
                                <div class="rounded-md border border-zinc-200 p-4">
                                    <p class="text-sm text-zinc-500">สถานะ</p>
                                    <p class="mt-2 text-lg font-semibold text-teal-700">{{ data_get($status, 'status', 'พร้อมให้บริการ') }}</p>
                                </div>
                                <div class="rounded-md border border-zinc-200 p-4">
                                    <p class="text-sm text-zinc-500">เลขอ้างอิง</p>
                                    <p class="mt-2 break-words text-lg font-semibold">{{ data_get($status, 'reference', '-') }}</p>
                                </div>
                                <div class="rounded-md border border-zinc-200 p-4">
                                    <p class="text-sm text-zinc-500">อัปเดตล่าสุด</p>
                                    <p class="mt-2 text-lg font-semibold">{{ data_get($status, 'updated_at', '-') }}</p>
                                </div>
                            </div>

                            @if (filled(data_get($status, 'message')))
                                <div class="rounded-md bg-zinc-100 p-4 text-zinc-700">
                                    {{ data_get($status, 'message') }}
                                </div>
                            @endif
                        </div>
                    @endif
                </div>

                <aside class="rounded-lg border border-zinc-200 bg-white p-5 shadow-sm">
                    <h2 class="text-base font-semibold">ความปลอดภัยข้อมูล</h2>
                    <dl class="mt-4 space-y-4 text-sm">
                        <div>
                            <dt class="font-medium text-zinc-900">แหล่งข้อมูล</dt>
                            <dd class="mt-1 text-zinc-600">รับจาก API ภายในวง LAN ที่กำหนดเท่านั้น</dd>
                        </div>
                        <div>
                            <dt class="font-medium text-zinc-900">การถอดรหัส</dt>
                            <dd class="mt-1 text-zinc-600">ใช้ ENCRYPT_KEY ฝั่ง server ก่อนแสดงผล</dd>
                        </div>
                        <div>
                            <dt class="font-medium text-zinc-900">แคช</dt>
                            <dd class="mt-1 text-zinc-600">ปิดการเก็บแคชทั้ง response และ browser hints</dd>
                        </div>
                    </dl>
                </aside>
            </section>
        </main>
    </body>
</html>
