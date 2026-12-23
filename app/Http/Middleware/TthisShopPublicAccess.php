<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TthisShopPublicAccess
{
    private const SESSION_KEY = 'tthisshop.public_access';
    private const SESSION_EXPIRES_KEY = 'tthisshop.public_access_expires';
    private const SESSION_LIFETIME = 7200;

    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) (getenv('TTHIS_SHOP_ACCESS_TOKEN') ?: ($_ENV['TTHIS_SHOP_ACCESS_TOKEN'] ?? ''));
        $provided = (string) $request->route('shopAccess');

        if ($expected === '' || ! hash_equals($expected, $provided)) {
            abort(404);
        }

        $fingerprint = hash('sha256', $expected);
        $isEntryPage = in_array($request->route()?->getName(), ['shop.catalog', 'tthisshop.admin.login'], true);

        if ($isEntryPage) {
            $request->session()->put(self::SESSION_KEY, $fingerprint);
            $request->session()->put(self::SESSION_EXPIRES_KEY, time() + self::SESSION_LIFETIME);
        } elseif (! hash_equals((string) $request->session()->get(self::SESSION_KEY, ''), $fingerprint) || (int) $request->session()->get(self::SESSION_EXPIRES_KEY, 0) < time()) {
            abort(404);
        }

        return $next($request);
    }
}
