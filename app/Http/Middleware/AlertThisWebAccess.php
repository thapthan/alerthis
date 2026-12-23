<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AlertThisWebAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $access = (string) $request->route('access', '');
        $token = (string) env('ALERTTHIS_WEB_ACCESS_TOKEN', '');

        if ($token !== '' && hash_equals($token, $access)) {
            return $next($request);
        }

        abort(404);
    }
}
