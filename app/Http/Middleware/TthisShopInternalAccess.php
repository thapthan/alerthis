<?php

namespace App\Http\Middleware;

use App\Services\TthisShop\TthisShopApiClient;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TthisShopInternalAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('tthisshop.internal.token');
        $provided = (string) $request->header('X-External-System-Token');
        $allowed = config('tthisshop.internal.allowed_cidrs', []);

        if ($expected === '' || ! hash_equals($expected, $provided) || ! TthisShopApiClient::ipAllowed($request->ip(), $allowed)) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        return $next($request);
    }
}
