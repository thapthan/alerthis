<?php

namespace App\Http\Controllers\TthisShop;

use App\Http\Controllers\Controller;
use App\Services\TthisShop\ThaIdService;
use App\Services\TthisShop\ThaIdException;
use App\Services\TthisShop\TthisShopApiClient;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class TthisShopAdminController extends Controller
{
    private const STATE_KEY = 'tthisshop.thaid.state_hash';
    private const STATE_CREATED_KEY = 'tthisshop.thaid.state_created_at';
    private const SHOP_ACCESS_KEY = 'tthisshop.thaid.shop_access';
    private const STATE_LIFETIME = 600;

    public function login(): View
    {
        return view('tthisshop.admin-login');
    }

    public function start(Request $request, ThaIdService $thaId): RedirectResponse
    {
        try {
            $state = bin2hex(random_bytes(32));
            $request->session()->put([
                self::STATE_KEY => hash('sha256', $state),
                self::STATE_CREATED_KEY => time(),
                self::SHOP_ACCESS_KEY => (string) $request->route('shopAccess'),
            ]);

            return redirect()->away($thaId->authorizationUrl($state));
        } catch (Throwable $exception) {
            Log::warning('TTHIS Shop ThaID login could not be started.', [
                'stage' => 'thaid_authorization_start',
                'exception' => $exception::class,
                'reason' => $exception instanceof ThaIdException ? $exception->reason : 'unexpected_exception',
            ]);

            return back()->with('tthisshop_admin_error', 'ไม่สามารถเริ่มการเข้าสู่ระบบด้วย ThaID ได้ กรุณาติดต่อผู้ดูแลระบบ');
        }
    }

    public function callback(Request $request, ThaIdService $thaId, TthisShopApiClient $client): RedirectResponse
    {
        $state = (string) $request->query('state', '');
        $stateHash = (string) $request->session()->pull(self::STATE_KEY, '');
        $createdAt = (int) $request->session()->pull(self::STATE_CREATED_KEY, 0);
        $shopAccess = (string) $request->session()->pull(self::SHOP_ACCESS_KEY, '');
        if (preg_match('/\A[A-Za-z0-9_-]{32,256}\z/', $shopAccess) !== 1) {
            abort(400, 'Invalid ThaID login transaction.');
        }
        $loginRoute = ['shopAccess' => $shopAccess];

        if ($request->query('error') !== null) {
            return redirect()->route('tthisshop.admin.login', $loginRoute)
                ->with('tthisshop_admin_error', 'การยืนยันตัวตนด้วย ThaID ไม่สำเร็จหรือถูกยกเลิก');
        }

        $code = (string) $request->query('code', '');
        if ($code === '' || $state === '' || $createdAt < time() - self::STATE_LIFETIME
            || ! hash_equals($stateHash, hash('sha256', $state))) {
            return redirect()->route('tthisshop.admin.login', $loginRoute)
                ->with('tthisshop_admin_error', 'คำขอเข้าสู่ระบบหมดอายุหรือไม่ถูกต้อง กรุณาลองใหม่');
        }

        try {
            $pid = $thaId->exchangeCode($code);
        } catch (Throwable $exception) {
            Log::warning('TTHIS Shop ThaID login failed.', [
                'stage' => 'thaid_token_exchange',
                'exception' => $exception::class,
                'reason' => $exception instanceof ThaIdException ? $exception->reason : 'unexpected_exception',
                'http_status' => (int) $exception->getCode(),
            ]);

            return redirect()->route('tthisshop.admin.login', $loginRoute)
                ->with('tthisshop_admin_error', 'ไม่สามารถยืนยันสิทธิ์เข้าสู่ระบบได้ กรุณาลองใหม่');
        }

        try {
            $access = $client->reviewAccess((string) Str::uuid(), $pid);

            if ($access['allowed'] !== true) {
                Log::notice('TTHIS Shop admin access was denied by upstream review service.');

                return redirect()->route('tthisshop.admin.login', $loginRoute)
                    ->with('tthisshop_admin_error', 'บัญชี ThaID นี้ไม่มีสิทธิ์เข้าระบบหลังบ้าน');
            }

            $request->session()->regenerate();
            $request->session()->put('tthisshop.admin', [
                'allowed' => true,
                'name' => $access['name'],
                'entryposition' => $access['entryposition'],
                'logged_in_at' => time(),
                'last_activity_at' => time(),
                'expires_at' => time() + 1800,
            ]);
            $request->session()->put('tthisshop.admin.pid', $pid);
            $request->session()->forget('tthisshop.admin.review_cookie');

            return redirect()->route('tthisshop.admin.index', $loginRoute);
        } catch (Throwable $exception) {
            Log::warning('TTHIS Shop ThaID login failed.', [
                'stage' => 'tthis_review_access',
                'exception' => $exception::class,
                'http_status' => (int) $exception->getCode(),
            ]);

            return redirect()->route('tthisshop.admin.login', $loginRoute)
                ->with('tthisshop_admin_error', 'ไม่สามารถยืนยันสิทธิ์เข้าสู่ระบบได้ กรุณาลองใหม่');
        }
    }

    public function index(Request $request): View
    {
        return view('tthisshop.admin', ['admin' => $request->session()->get('tthisshop.admin', [])]);
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('tthisshop.admin.login', ['shopAccess' => $request->route('shopAccess')]);
    }
}
