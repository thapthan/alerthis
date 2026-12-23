<?php

namespace Tests\Unit\TthisShop;

use App\Services\AlertThis\PayloadCrypto;
use App\Services\TthisShop\TthisShopApiClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

class TthisShopApiClientTest extends TestCase
{
    public function test_create_order_encrypts_only_authoritative_input_and_uses_required_header(): void
    {
        $this->configure();
        $crypto = app(PayloadCrypto::class);
        Http::fake(fn ($request) => Http::response(['payload' => $crypto->encryptJson([
            'success' => true, 'message' => 'ok', 'data' => [
                'created' => true, 'order_no' => 'SHOP-1', 'total_amount' => '500.00', 'order_access_token' => 'opaque-token-value',
            ], 'timestamp' => time(),
        ])]));

        $client = app(TthisShopApiClient::class);
        $result = $client->createOrder('request-id-123456', 'ผู้สั่ง ทดสอบ', '0812345678', [[
            'product_id' => 15, 'product_size_id' => 41, 'quantity' => 2,
        ]]);

        $this->assertSame('SHOP-1', $result['order_no']);
        Http::assertSent(function ($request) use ($crypto): bool {
            $plain = $crypto->decryptJson($request['payload']);
            return $request->url() === 'https://tthis.test/api/tthisshop/external/orders/create'
                && $request->hasHeader('X-External-System-Token', 'server-secret')
                && $plain['operation'] === 'order_create'
                && $plain['request_id'] === 'request-id-123456'
                && $plain['items'][0] === ['product_id' => 15, 'size_id' => 41, 'quantity' => 2]
                && ! isset($plain['total_amount'], $plain['price']);
        });
    }

    public function test_non_https_tthis_url_is_rejected(): void
    {
        $this->configure();
        config(['tthisshop.api.base_url' => 'http://tthis.test']);
        $this->expectException(InvalidArgumentException::class);
        app(TthisShopApiClient::class)->catalog('request-id-123456');
    }

    public function test_read_request_retries_one_dropped_connection(): void
    {
        $this->configure();
        $crypto = app(PayloadCrypto::class);
        $attempts = 0;
        Http::fake(function () use (&$attempts, $crypto) {
            if (++$attempts === 1) {
                throw new ConnectionException('synthetic dropped connection');
            }

            return Http::response(['payload' => $crypto->encryptJson([
                'success' => true, 'message' => 'ok', 'data' => ['orders' => [], 'pagination' => []], 'timestamp' => time(),
            ])]);
        });

        $result = app(TthisShopApiClient::class)->reviewOrders('request-id-123456', '0000000000000', 1, '', '', '');

        $this->assertSame([], $result['orders']);
        $this->assertSame(2, $attempts);
    }

    public function test_write_request_does_not_retry_a_dropped_connection(): void
    {
        $this->configure();
        $attempts = 0;
        Http::fake(function () use (&$attempts) {
            ++$attempts;

            throw new ConnectionException('synthetic dropped connection');
        });

        try {
            app(TthisShopApiClient::class)->createOrder('request-id-123456', 'ผู้สั่ง', '0812345678', [[
                'product_id' => 1, 'product_size_id' => 1, 'quantity' => 1,
            ]]);
            $this->fail('The write request should fail after its first connection error.');
        } catch (RuntimeException) {
            $this->assertSame(1, $attempts);
        }
    }

    private function configure(): void
    {
        config([
            'alertthis.encryption.key' => 'test-encryption-secret',
            'tthisshop.api.base_url' => 'https://tthis.test',
            'tthisshop.api.token' => 'server-secret',
            'tthisshop.api.allowed_hosts' => ['tthis.test'],
        ]);
    }
}
