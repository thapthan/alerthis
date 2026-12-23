<?php

namespace App\Services\TthisShop;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class ThaIdService
{
    private const BASE_URL = 'https://imauth.bora.dopa.go.th';

    public function authorizationUrl(string $state): string
    {
        $config = $this->configuration();

        return self::BASE_URL.'/api/v2/oauth2/auth/?'.http_build_query([
            'response_type' => 'code',
            'client_id' => $config['client_id'],
            'redirect_uri' => $config['redirect_uri'],
            'scope' => 'pid',
            'state' => $state,
        ], '', '&', PHP_QUERY_RFC3986);
    }

    /** Exchanges a one-time ThaID authorization code and returns only its verified PID. */
    public function exchangeCode(string $code): string
    {
        $config = $this->configuration();

        try {
            $response = Http::asForm()
                ->acceptJson()
                ->withBasicAuth($config['client_id'], $config['client_secret'])
                // ThaID is a production identity provider and may take longer
                // than an internal service during peak periods. Do not retry this
                // one-time OAuth code; wait long enough for its single safe call.
                ->timeout(20)
                ->connectTimeout(5)
                ->post(self::BASE_URL.'/api/v2/oauth2/token/', [
                    'grant_type' => 'authorization_code',
                    'code' => $code,
                    'redirect_uri' => $config['redirect_uri'],
                ]);
        } catch (ConnectionException $exception) {
            throw new ThaIdException('token_connection_failed', previous: $exception);
        }

        $data = $response->json();
        if (! $response->successful()) {
            throw new ThaIdException('token_http_error', $response->status());
        }
        if (! is_array($data)) {
            throw new ThaIdException('token_invalid_json');
        }

        $scope = preg_split('/\s+/', trim((string) ($data['scope'] ?? ''))) ?: [];
        $pid = $data['pid'] ?? null;
        if (! in_array('pid', $scope, true) || ! is_string($pid) || preg_match('/\A[0-9]{13}\z/', $pid) !== 1) {
            throw new ThaIdException('token_missing_pid_or_scope');
        }

        return $pid;
    }

    /** @return array{client_id: string, client_secret: string, redirect_uri: string} */
    private function configuration(): array
    {
        $value = static fn (string $key): string => (string) (getenv($key) ?: ($_ENV[$key] ?? ''));
        $environment = $value('THAID_ENV');
        $baseUrl = rtrim($value('THAID_BASE_URL'), '/');
        $clientId = $value('THAID_CLIENT_ID');
        $clientSecret = $value('THAID_CLIENT_SECRET');
        $redirectUri = $value('THAID_REDIRECT_URI');
        $scope = $value('THAID_SCOPE');
        $parts = parse_url($redirectUri);

        if ($environment !== 'production' || $baseUrl !== self::BASE_URL || $clientId === '' || $clientSecret === '' || $scope !== 'pid'
            || ! is_array($parts) || ($parts['scheme'] ?? null) !== 'https' || empty($parts['host'])) {
            throw new ThaIdException('production_configuration_invalid');
        }

        return ['client_id' => $clientId, 'client_secret' => $clientSecret, 'redirect_uri' => $redirectUri];
    }
}
