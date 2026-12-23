<?php

namespace App\Services\CeoSchedule;

use App\Services\AlertThis\PayloadCrypto;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;

/** Server-only client for the TTHIS CEO Schedule external API. */
class CeoScheduleApiClient
{
    public function __construct(private readonly PayloadCrypto $crypto) {}

    public function daily(string $date, int $page): array
    {
        return $this->post('/api/ceoschedule/external/events/daily', 'ceoschedule_daily_events', [
            'date' => $date, 'page' => $page,
        ]);
    }

    public function monthlySummary(string $month): array
    {
        return $this->post('/api/ceoschedule/external/events/monthly-summary', 'ceoschedule_monthly_summary', [
            'month' => $month,
        ]);
    }

    public function monthlyList(string $month, int $page): array
    {
        return $this->post('/api/ceoschedule/external/events/monthly-list', 'ceoschedule_monthly_list', [
            'month' => $month, 'page' => $page,
        ]);
    }

    private function post(string $path, string $operation, array $data): array
    {
        try {
            $response = $this->request()->asJson()->post($this->url($path), [
                'payload' => $this->crypto->encryptJson($this->metadata($operation) + $data),
            ]);
        } catch (ConnectionException $exception) {
            throw new RuntimeException('CEO Schedule upstream is unavailable.', previous: $exception);
        }

        return $this->decode($response);
    }

    private function request(): PendingRequest
    {
        // This is the same server-to-server credential used by TTHIS Shop.
        // ALERTTHIS_WEB_ACCESS_TOKEN remains exclusively for Alertthis page access.
        $token = (string) config('tthisshop.api.token');
        if ($token === '') {
            throw new InvalidArgumentException('CEO Schedule external token is not configured.');
        }

        return Http::acceptJson()->withHeaders(['X-External-System-Token' => $token])
            ->timeout((int) config('tthisshop.api.timeout', 15))
            ->connectTimeout((int) config('tthisshop.api.connect_timeout', 3));
    }

    private function decode(Response $response): array
    {
        if (! $response->successful()) {
            throw new RuntimeException('CEO Schedule upstream returned HTTP status '.$response->status().'.');
        }
        $body = $response->json();
        if (! is_array($body) || ! is_string($body['payload'] ?? null)) {
            throw new RuntimeException('CEO Schedule response envelope is malformed.');
        }
        $plain = $this->crypto->decryptJson($body['payload']);
        if (($plain['success'] ?? false) !== true || ! is_array($plain['data'] ?? null)) {
            throw new RuntimeException('CEO Schedule request was unsuccessful.');
        }
        if (isset($plain['timestamp']) && abs(time() - (int) $plain['timestamp']) > 300) {
            throw new RuntimeException('CEO Schedule response timestamp is stale.');
        }

        return $plain['data'];
    }

    private function url(string $path): string
    {
        $base = rtrim((string) config('tthisshop.api.base_url'), '/');
        $parts = parse_url($base);
        if ($base === '' || ($parts['scheme'] ?? null) !== 'https' || ! is_string($parts['host'] ?? null)
            || ($parts['port'] ?? 443) !== 443) {
            throw new InvalidArgumentException('CEO Schedule API must use HTTPS on port 443.');
        }
        $host = $parts['host'];
        $allowed = config('tthisshop.api.allowed_hosts', []);
        if (! in_array($host, $allowed, true) && ! \App\Services\TthisShop\TthisShopApiClient::ipAllowed($host, config('tthisshop.api.allowed_cidrs', []))) {
            throw new InvalidArgumentException('CEO Schedule API host is not allowed.');
        }

        return $base.$path;
    }

    private function metadata(string $operation): array
    {
        return ['operation' => $operation, 'request_id' => bin2hex(random_bytes(24)), 'timestamp' => time()];
    }
}
