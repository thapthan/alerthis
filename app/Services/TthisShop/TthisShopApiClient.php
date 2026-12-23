<?php

namespace App\Services\TthisShop;

use App\Services\AlertThis\PayloadCrypto;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use RuntimeException;

class TthisShopApiClient
{
    public function __construct(private readonly PayloadCrypto $crypto) {}

    public function catalog(string $requestId): array
    {
        return $this->postEncrypted('/api/tthisshop/external/catalog', $this->metadata('catalog', $requestId), true);
    }

    /** @return array{content: string, content_type: string} */
    public function productImage(int $productId, string $requestId): array
    {
        if ($productId < 1) {
            throw new InvalidArgumentException('Product ID must be positive.');
        }

        try {
            $response = $this->request(true)
                ->accept('image/jpeg, image/png, image/webp')
                ->withOptions(['allow_redirects' => false])
                ->asJson()
                ->post($this->url('/api/tthisshop/external/products/'.$productId.'/image'), [
                    'payload' => $this->crypto->encryptJson($this->metadata('product_image_get', $requestId) + [
                        'product_id' => $productId,
                    ]),
                ]);
        } catch (ConnectionException $exception) {
            throw new RuntimeException('Unable to reach TTHIS Shop API.', previous: $exception);
        }

        if (! $response->successful()) {
            throw new RuntimeException('TTHIS Shop product image is unavailable.', $response->status());
        }

        $contentType = strtolower(trim(explode(';', (string) $response->header('Content-Type'), 2)[0]));
        if (! in_array($contentType, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            throw new RuntimeException('TTHIS Shop product image has an invalid content type.');
        }

        $maxBytes = (int) config('tthisshop.media.max_kilobytes', 5120) * 1024;
        $declaredLength = (int) $response->header('Content-Length', 0);
        if ($declaredLength > $maxBytes) {
            throw new RuntimeException('TTHIS Shop product image exceeds the allowed size.');
        }

        $content = $response->body();
        if ($content === '' || strlen($content) > $maxBytes) {
            throw new RuntimeException('TTHIS Shop product image exceeds the allowed size.');
        }

        return ['content' => $content, 'content_type' => $contentType];
    }

    public function createOrder(string $requestId, string $name, string $phone, array $items): array
    {
        return $this->postEncrypted('/api/tthisshop/external/orders/create', $this->metadata('order_create', $requestId) + [
            'customer_name' => $name,
            'customer_phone' => $phone,
            // TTHIS's external API calls the size identifier "size_id". Keep the
            // internal product_size_id name out of the external contract.
            'items' => array_map(static function (array $item): array {
                $normalized = [
                    'product_id' => (int) $item['product_id'],
                    'size_id' => (int) $item['product_size_id'],
                    'quantity' => (int) $item['quantity'],
                ];

                if (isset($item['jersey_number'])) {
                    $normalized['jersey_number'] = (string) $item['jersey_number'];
                }

                return $normalized;
            }, $items),
        ]);
    }

    public function getOrder(string $requestId, string $token): array
    {
        return $this->postEncrypted('/api/tthisshop/external/orders/get', $this->metadata('order_get', $requestId) + [
            'order_access_token' => $token,
        ], true);
    }

    public function ordersByPhone(string $requestId, string $phone): array
    {
        return $this->postEncrypted('/api/tthisshop/external/orders/by-phone', $this->metadata('order_lookup_phone', $requestId) + [
            'customer_phone' => $phone,
        ], true);
    }

    /** @return array{allowed: bool, name: string, entryposition: string} */
    public function reviewAccess(string $requestId, string $pid): array
    {
        $data = $this->postEncrypted('/api/tthisshop/external/review/access', $this->metadata('review_access_check', $requestId) + [
            'pid' => $pid,
        ], true);

        return [
            'allowed' => ($data['allowed'] ?? false) === true,
            'name' => is_string($data['name'] ?? null) ? $data['name'] : '',
            'entryposition' => is_string($data['entryposition'] ?? null) ? $data['entryposition'] : '',
        ];
    }

    public function reviewOrders(string $requestId, string $pid, int $page, string $search, string $orderStatus, string $paymentStatus): array
    {
        return $this->reviewData('/api/tthisshop/external/review/orders', 'review_orders_list', $requestId, $pid, [
            'page' => $page, 'search' => $search, 'order_status' => $orderStatus, 'payment_status' => $paymentStatus,
        ]);
    }

    public function reviewOrder(string $requestId, string $pid, int $orderId): array
    {
        return $this->reviewData('/api/tthisshop/external/review/orders/'.$orderId, 'review_order_get', $requestId, $pid, ['order_id' => (string) $orderId]);
    }

    /** @return array{access_code: string, expires_at: int, expires_in: int, review_cookie: ?string} */
    public function authorizeReviewTransition(string $requestId, string $pid, int $orderId, string $orderStatus, string $paymentStatus, string $note): array
    {
        $response = $this->reviewResponse('/api/tthisshop/external/review/orders/'.$orderId.'/authorize-transition', 'review_order_transition_authorize', $requestId, $pid, [
            'order_id' => $orderId, 'order_status' => $orderStatus, 'payment_status' => $paymentStatus, 'note' => $note,
        ]);
        $data = $this->decodeResponse($response);
        $code = $data['access_code'] ?? null;
        if (! is_string($code) || preg_match('/\A[a-f0-9]{64}\z/', $code) !== 1) {
            throw new RuntimeException('TTHIS Shop returned an invalid transition authorization.');
        }

        return [
            'access_code' => $code,
            'expires_at' => (int) ($data['expires_at'] ?? 0),
            'expires_in' => (int) ($data['expires_in'] ?? 0),
            'review_cookie' => $this->reviewCookie($response),
        ];
    }

    public function reviewTransition(string $requestId, string $pid, int $orderId, string $orderStatus, string $paymentStatus, string $note, string $accessCode, ?string $reviewCookie): array
    {
        $response = $this->reviewResponse('/api/tthisshop/external/review/orders/'.$orderId.'/transition', 'review_order_transition', $requestId, $pid, [
            'order_id' => $orderId, 'order_status' => $orderStatus, 'payment_status' => $paymentStatus, 'note' => $note, 'access_code' => $accessCode,
        ], $reviewCookie);

        return $this->decodeResponse($response);
    }

    /** @return array{content: string, content_type: string} */
    public function reviewSlip(string $requestId, string $pid, int $orderId): array
    {
        $response = $this->reviewResponse('/api/tthisshop/external/review/orders/'.$orderId.'/slip', 'review_order_slip_get', $requestId, $pid, ['order_id' => (string) $orderId], null, true);
        if (! $response->successful()) {
            $this->decodeResponse($response);
        }
        $type = strtolower(trim(explode(';', (string) $response->header('Content-Type'), 2)[0]));
        $content = $response->body();

        if (! in_array($type, ['image/jpeg', 'image/png', 'image/webp'], true) || $content === '' || strlen($content) > 5 * 1024 * 1024) {
            throw new ReviewApiException('invalid_slip_content', 503);
        }

        return ['content' => $content, 'content_type' => $type];
    }

    public function uploadSlip(string $requestId, string $token, UploadedFile $slip): array
    {
        $path = $slip->getRealPath();
        if ($path === false) {
            throw new RuntimeException('Unable to read uploaded slip.');
        }

        $payload = $this->metadata('slip_upload', $requestId) + [
            'order_access_token' => $token,
            'slip_bytes' => $slip->getSize(),
            'slip_sha256' => hash_file('sha256', $path),
        ];

        try {
            $response = $this->request()
                ->attach('payload', $this->crypto->encryptJson($payload))
                ->attach('slip', fopen($path, 'rb'), $this->safeUploadName($slip), ['Content-Type' => $slip->getMimeType()])
                ->post($this->url('/api/tthisshop/external/orders/slip'));
        } catch (ConnectionException $exception) {
            throw new RuntimeException('Unable to reach TTHIS Shop API.', previous: $exception);
        }

        return $this->decodeResponse($response);
    }

    private function postEncrypted(string $path, array $payload, bool $retryOnConnection = false): array
    {
        try {
            $response = $this->request($retryOnConnection)->asJson()->post($this->url($path), [
                'payload' => $this->crypto->encryptJson($payload),
            ]);
        } catch (ConnectionException $exception) {
            throw new RuntimeException('Unable to reach TTHIS Shop API.', previous: $exception);
        }

        return $this->decodeResponse($response);
    }

    private function reviewData(string $path, string $operation, string $requestId, string $pid, array $data): array
    {
        return $this->decodeResponse($this->reviewResponse($path, $operation, $requestId, $pid, $data, null, true));
    }

    private function reviewResponse(string $path, string $operation, string $requestId, string $pid, array $data, ?string $reviewCookie = null, bool $retryOnConnection = false): Response
    {
        try {
            Log::info('TTHIS Shop review request sent.', [
                'operation' => $operation,
                'request_id' => $requestId,
                'order_id' => $data['order_id'] ?? null,
            ]);
            $request = $this->request($retryOnConnection)->asJson();
            if ($reviewCookie !== null && $reviewCookie !== '') {
                $request = $request->withHeaders(['Cookie' => 'TTHISSESSION='.rawurlencode($reviewCookie)]);
            }

            return $request->post($this->url($path), [
                'payload' => $this->crypto->encryptJson($this->metadata($operation, $requestId) + ['pid' => $pid] + $data),
            ]);
        } catch (ConnectionException $exception) {
            throw new RuntimeException('Unable to reach TTHIS Shop API.', previous: $exception);
        }
    }

    private function reviewCookie(Response $response): ?string
    {
        $setCookie = (string) ($response->header('Set-Cookie') ?? '');
        preg_match('/(?:^|,\s*|\n)TTHISSESSION=([^;,\s]+)/', $setCookie, $match);

        return isset($match[1]) ? rawurldecode($match[1]) : null;
    }

    private function request(bool $retryOnConnection = false): PendingRequest
    {
        $token = (string) config('tthisshop.api.token');
        if ($token === '') {
            throw new InvalidArgumentException('TTHIS Shop external token is not configured.');
        }

        $request = Http::acceptJson()
            ->withHeaders(['X-External-System-Token' => $token])
            ->timeout((int) config('tthisshop.api.timeout', 15))
            ->connectTimeout((int) config('tthisshop.api.connect_timeout', 3));

        // A dropped connection before a response is safe to retry for reads only.
        // Writes deliberately stay single-attempt: their upstream outcome may be unknown.
        if ($retryOnConnection) {
            $request->retry(2, 250, static fn (\Throwable $exception): bool => $exception instanceof ConnectionException);
        }

        return $request;
    }

    private function decodeResponse(Response $response): array
    {
        $body = $response->json();
        if (! is_array($body) || ! is_string($body['payload'] ?? null)) {
            throw new ReviewApiException('upstream_malformed_response', $response->status() ?: 503);
        }

        $plain = $this->crypto->decryptJson($body['payload']);
        if (($plain['success'] ?? false) !== true || ! is_array($plain['data'] ?? null)) {
            $code = (string) ($plain['message'] ?? 'review_unavailable');
            $code = preg_match('/\A[a-z0-9_]{1,80}\z/', $code) === 1 ? $code : 'review_unavailable';

            throw new ReviewApiException($code, $response->status() ?: 503);
        }
        if (! $response->successful()) {
            throw new ReviewApiException('review_unavailable', $response->status());
        }
        if (abs(time() - (int) ($plain['timestamp'] ?? 0)) > 300) {
            throw new RuntimeException('TTHIS Shop API response timestamp is stale.');
        }

        return $plain['data'];
    }

    private function metadata(string $operation, string $requestId): array
    {
        return ['operation' => $operation, 'request_id' => $requestId, 'timestamp' => time()];
    }

    private function safeUploadName(UploadedFile $file): string
    {
        return 'slip.'.match ($file->getMimeType()) {
            'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', default => 'bin',
        };
    }

    private function url(string $path): string
    {
        $base = rtrim((string) config('tthisshop.api.base_url'), '/');
        $parts = parse_url($base);
        $scheme = $parts['scheme'] ?? null;
        $host = $parts['host'] ?? null;
        $port = $parts['port'] ?? ($scheme === 'https' ? 443 : null);
        if ($base === '' || $scheme !== 'https' || ! is_string($host) || $port !== 443) {
            throw new InvalidArgumentException('TTHIS Shop API must use HTTPS on port 443.');
        }
        if (! $this->hostAllowed($host)) {
            throw new InvalidArgumentException('TTHIS Shop API host is not allowed.');
        }

        return $base.$path;
    }

    private function hostAllowed(string $host): bool
    {
        if (in_array($host, config('tthisshop.api.allowed_hosts', []), true)) {
            return true;
        }
        return $this->ipAllowed($host, config('tthisshop.api.allowed_cidrs', []));
    }

    public static function ipAllowed(string $ip, array $cidrs): bool
    {
        if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return false;
        }
        $value = ip2long($ip);
        foreach ($cidrs as $cidr) {
            [$subnet, $bits] = array_pad(explode('/', (string) $cidr, 2), 2, null);
            if ($bits === null || ! ctype_digit($bits) || (int) $bits < 0 || (int) $bits > 32 || ! filter_var($subnet, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                continue;
            }
            $mask = (int) $bits === 0 ? 0 : (-1 << (32 - (int) $bits));
            if (($value & $mask) === (ip2long($subnet) & $mask)) {
                return true;
            }
        }
        return false;
    }
}
