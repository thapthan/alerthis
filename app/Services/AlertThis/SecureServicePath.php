<?php

namespace App\Services\AlertThis;

use Illuminate\Support\Str;
use InvalidArgumentException;

class SecureServicePath
{
    public function assertValidToken(string $token): string
    {
        $token = trim($token);
        $min = (int) config('alertthis.routing.token_min_length', 16);
        $max = (int) config('alertthis.routing.token_max_length', 160);

        if (strlen($token) < $min || strlen($token) > $max) {
            throw new InvalidArgumentException('Invalid service path.');
        }

        if (! preg_match('/\A[A-Za-z0-9_-]+\z/', $token)) {
            throw new InvalidArgumentException('Invalid service path.');
        }

        return $token;
    }

    public function signedToken(string $serviceId, ?string $salt = null): string
    {
        $key = (string) config('alertthis.encryption.key');

        if ($key === '') {
            throw new InvalidArgumentException('ENCRYPT_KEY is not configured.');
        }

        $salt ??= Str::random(16);
        $signature = hash_hmac('sha256', $serviceId.'|'.$salt, $key);

        return rtrim(strtr(base64_encode($serviceId.'|'.$salt.'|'.$signature), '+/', '-_'), '=');
    }
}
