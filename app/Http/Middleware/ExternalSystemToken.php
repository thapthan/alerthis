<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class ExternalSystemToken
{
    private const TTL_SECONDS = 300;

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isJson()) {
            return response()->json(['message' => 'JSON request required.'], 415);
        }

        if (! $this->validToken($request)) {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        if (! $this->validSignature($request)) {
            return response()->json(['message' => 'Invalid request signature.'], 401);
        }

        return $next($request);
    }

    private function validToken(Request $request): bool
    {
        $expected = (string) env('EXTERNAL_SYSTEM_TOKEN', '');

        if ($expected === '') {
            return false;
        }

        $provided = (string) $request->header('X-External-System-Token', '');
        $bearer = (string) $request->bearerToken();

        return hash_equals($expected, $provided) || hash_equals($expected, $bearer);
    }

    private function validSignature(Request $request): bool
    {
        $timestamp = (string) $request->header('X-Request-Timestamp', '');
        $signature = (string) $request->header('X-Request-Signature', '');

        if (! ctype_digit($timestamp) || $signature === '') {
            return false;
        }

        if (abs(time() - (int) $timestamp) > self::TTL_SECONDS) {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$request->getContent(), $this->signingKey());

        if (! hash_equals($expected, $signature)) {
            return false;
        }

        return Cache::add('alertthis:signature:'.hash('sha256', $signature), true, self::TTL_SECONDS);
    }

    private function signingKey(): string
    {
        $key = (string) config('app.key');

        if (str_starts_with($key, 'base64:')) {
            $decoded = base64_decode(substr($key, 7), true);

            if ($decoded !== false) {
                return $decoded;
            }
        }

        return $key;
    }
}
