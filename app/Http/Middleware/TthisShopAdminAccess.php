<?php

namespace App\Http\Middleware;

use App\Services\TthisShop\TthisShopApiClient;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class TthisShopAdminAccess
{
    private const SESSION_KEY = 'tthisshop.admin';
    private const SESSION_LIFETIME = 1800;

    public function handle(Request $request, Closure $next): Response
    {
        if (app()->environment('production') && (config('session.driver') === 'cookie' || config('session.encrypt') !== true || config('session.secure') !== true || config('session.http_only') !== true)) {
            return response('การตั้งค่า session สำหรับระบบผู้ดูแลไม่ปลอดภัย', 503)->header('Cache-Control', 'no-store');
        }

        $admin = $request->session()->get(self::SESSION_KEY);
        $pid = (string) $request->session()->get(self::SESSION_KEY.'.pid', '');
        $expiresAt = is_array($admin) ? (int) ($admin['expires_at'] ?? 0) : 0;

        if (! is_array($admin) || ($admin['allowed'] ?? false) !== true || $expiresAt < time() || preg_match('/\A[0-9]{13}\z/', $pid) !== 1) {
            $request->session()->forget([self::SESSION_KEY, self::SESSION_KEY.'.pid', self::SESSION_KEY.'.review_cookie']);

            return redirect()->route('tthisshop.admin.login', ['shopAccess' => $request->route('shopAccess')]);
        }

        try {
            $access = app(TthisShopApiClient::class)->reviewAccess((string) Str::uuid(), $pid);
        } catch (\Throwable $exception) {
            Log::warning('TTHIS Shop admin access re-check failed.', [
                'exception' => $exception::class,
                'http_status' => (int) $exception->getCode(),
                'upstream_code' => $exception instanceof \App\Services\TthisShop\ReviewApiException ? $exception->upstreamCode : null,
            ]);
            return response('ระบบตรวจสอบสิทธิ์ไม่พร้อมใช้งาน', 503)->header('Cache-Control', 'no-store');
        }
        if ($access['allowed'] !== true) {
            $request->session()->forget([self::SESSION_KEY, self::SESSION_KEY.'.pid', self::SESSION_KEY.'.review_cookie']);

            return redirect()->route('tthisshop.admin.login', ['shopAccess' => $request->route('shopAccess')])
                ->with('tthisshop_admin_error', 'สิทธิ์เข้าระบบถูกยกเลิกหรือหมดอายุ');
        }

        $admin['last_activity_at'] = time();
        $admin['expires_at'] = time() + self::SESSION_LIFETIME;
        $admin['name'] = $access['name'];
        $admin['entryposition'] = $access['entryposition'];
        $request->session()->put(self::SESSION_KEY, $admin);

        return $next($request);
    }
}
