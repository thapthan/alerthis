<?php

namespace App\Services\AlertThis;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;

class InternalApiClient
{
    public function __construct(
        private readonly PayloadCrypto $crypto,
        private readonly SecureServicePath $paths,
    ) {}

    public function visits(string $cid): array
    {
        return $this->postEncrypted('/api/alertthis/visits', [
            'cid' => $cid,
            'timestamp' => time(),
        ]);
    }

    public function status(string $cid, string $vn, ?string $mainDep = null): array
    {
        return $this->postEncrypted('/api/alertthis/status', array_filter([
            'cid' => $cid,
            'vn' => $vn,
            'main_dep' => $mainDep,
            'timestamp' => time(),
        ], fn ($value) => $value !== null));
    }

    public function timeline(string $cid, string $vn): array
    {
        return $this->postEncrypted('/api/alertthis/timeline', [
            'cid' => $cid,
            'vn' => $vn,
            'timestamp' => time(),
        ]);
    }

    public function serviceStatusByPayload(string $cid, string $mode = 'all', ?string $vn = null): array
    {
        return $this->postEncrypted('/api/alertthis/service-status', array_filter([
            'cid' => $cid,
            'mode' => $mode,
            'vn' => $vn,
            'timestamp' => time(),
        ], fn ($value) => $value !== null));
    }

    public function serviceStatus(string $token): array
    {
        $token = $this->paths->assertValidToken($token);
        $url = $this->buildLegacyUrl($token);

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->withHeaders([
                    'Cache-Control' => 'no-store, no-cache, max-age=0',
                    'Pragma' => 'no-cache',
                    'X-AlertThis-Client' => 'alerthis-web',
                ])
                ->timeout((int) config('alertthis.api.timeout', 5))
                ->connectTimeout((int) config('alertthis.api.connect_timeout', 2))
                ->get($url);
        } catch (ConnectionException $exception) {
            throw new RuntimeException('Unable to reach internal API.', previous: $exception);
        }

        if (! $response->successful()) {
            throw new RuntimeException('Internal API returned an unavailable service status.');
        }

        return $this->crypto->decryptJson($response->json());
    }

    private function postEncrypted(string $path, array $payload): array
    {
        $url = $this->buildEndpointUrl($path);
        $encrypted = $this->crypto->encryptJson($payload);

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->withToken($this->externalSystemToken())
                ->timeout((int) config('alertthis.api.timeout', 5))
                ->connectTimeout((int) config('alertthis.api.connect_timeout', 2))
                ->post($url, ['payload' => $encrypted]);
        } catch (ConnectionException $exception) {
            throw new RuntimeException('Unable to reach AlertThis API.', previous: $exception);
        }

        if (! $response->successful()) {
            throw new RuntimeException('AlertThis API returned an unavailable response.');
        }

        $responsePayload = $response->json();

        if (! is_array($responsePayload)
            || ($responsePayload['success'] ?? false) !== true
            || ! is_string($responsePayload['payload'] ?? null)) {
            throw new RuntimeException('AlertThis API response envelope is malformed.');
        }

        return $this->unwrapApiData($this->crypto->decryptJson($responsePayload['payload']));
    }

    private function externalSystemToken(): string
    {
        $token = (string) env('EXTERNAL_SYSTEM_TOKEN', '');

        if ($token === '') {
            throw new InvalidArgumentException('EXTERNAL_SYSTEM_TOKEN is not configured.');
        }

        return $token;
    }

    private function unwrapApiData(array $payload): array
    {
        if (($payload['success'] ?? false) !== true) {
            throw new RuntimeException('AlertThis API returned an unsuccessful response.');
        }

        if (isset($payload['timestamp']) && abs(time() - (int) $payload['timestamp']) > 300) {
            throw new RuntimeException('AlertThis API response timestamp is stale.');
        }

        $data = $payload['data'] ?? $payload;

        if (! is_array($data)) {
            throw new RuntimeException('AlertThis API response data is malformed.');
        }

        return $data;
    }

    private function buildLegacyUrl(string $token): string
    {
        $path = (string) config('alertthis.api.service_path', '/service-status/{token}');
        $path = str_replace('{token}', rawurlencode($token), $path);

        if (! str_starts_with($path, '/') || str_contains($path, '..')) {
            throw new InvalidArgumentException('ALERTTHIS_API_SERVICE_PATH is not safe.');
        }

        return $this->buildEndpointUrl($path);
    }

    private function buildEndpointUrl(string $path): string
    {
        if (! str_starts_with($path, '/') || str_contains($path, '..')) {
            throw new InvalidArgumentException('AlertThis API path is not safe.');
        }

        $baseUrl = rtrim((string) config('alertthis.api.base_url'), '/');

        if ($baseUrl === '') {
            throw new InvalidArgumentException('ALERTTHIS_API_BASE_URL is not configured.');
        }

        $parts = parse_url($baseUrl);
        $scheme = $parts['scheme'] ?? null;
        $host = $parts['host'] ?? null;

        if (! in_array($scheme, ['http', 'https'], true) || ! is_string($host)) {
            throw new InvalidArgumentException('ALERTTHIS_API_BASE_URL must be an http(s) URL.');
        }

        if (app()->isProduction() && $scheme !== 'https') {
            throw new InvalidArgumentException('ALERTTHIS_API_BASE_URL must use HTTPS in production.');
        }

        $this->assertAllowedHost($host);

        return $baseUrl.$path;
    }

    private function assertAllowedHost(string $host): void
    {
        $allowedHosts = config('alertthis.api.allowed_hosts', []);

        if (in_array($host, $allowedHosts, true)) {
            return;
        }

        if (filter_var($host, FILTER_VALIDATE_IP) && $this->ipInAllowedCidrs($host)) {
            return;
        }

        throw new InvalidArgumentException('Internal API host is not allowed.');
    }

    private function ipInAllowedCidrs(string $ip): bool
    {
        if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return false;
        }

        $ipLong = ip2long($ip);

        foreach (config('alertthis.api.allowed_cidrs', []) as $cidr) {
            [$subnet, $bits] = array_pad(explode('/', $cidr, 2), 2, null);

            if ($bits === null || ! filter_var($subnet, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                continue;
            }

            $mask = -1 << (32 - (int) $bits);

            if (($ipLong & $mask) === (ip2long($subnet) & $mask)) {
                return true;
            }
        }

        return false;
    }
}
