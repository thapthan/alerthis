<?php

namespace Tests\Feature\TthisShop;

use App\Services\AlertThis\PayloadCrypto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ShopApiTest extends TestCase
{
    private string $shopAccess;

    protected function setUp(): void
    {
        parent::setUp();
        $this->shopAccess = str_repeat('a', 32);
        putenv('TTHIS_SHOP_ACCESS_TOKEN='.$this->shopAccess);
        config([
            'alertthis.encryption.key' => 'test-encryption-secret',
            'tthisshop.api.base_url' => 'https://tthis.test',
            'tthisshop.api.token' => 'server-secret',
            'tthisshop.api.allowed_hosts' => ['tthis.test'],
        ]);
    }

    public function test_shop_pages_are_public_but_not_cacheable(): void
    {
        foreach (['', '/cart', '/checkout', '/track', '/products/15'] as $suffix) {
            $path = '/'.$this->shopAccess.$suffix;
            $response = $this->get($path);
            $response->assertOk()->assertSee('TTHIS Shop');
            $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
            $this->assertSame('no-referrer', $response->headers->get('Referrer-Policy'));
        }
    }

    public function test_catalog_hides_upstream_storage_fields(): void
    {
        $crypto = app(PayloadCrypto::class);
        Http::fake(fn () => Http::response(['payload' => $crypto->encryptJson([
            'success' => true, 'message' => 'ok', 'timestamp' => time(), 'data' => ['products' => [[
                'product_id' => 15, 'product_name' => 'เสื้อ', 'base_price' => '250.00', 'is_active' => 1, 'sale_ends_at' => '2099-11-30 23:59:59',
                'image_storage_key' => 'tthisshop/products/15/8f3c9a7e8f3c9a7e.webp', 'sizes' => [],
            ]]],
        ])]));

        $this->get('/'.$this->shopAccess);
        $response = $this->getJson('/'.$this->shopAccess.'/api/catalog');
        $response->assertOk()->assertJsonPath('data.products.0.product_name', 'เสื้อ')
            ->assertJsonPath('data.products.0.is_active', true)
            ->assertJsonPath('data.products.0.sale_ends_at', '2099-11-30 23:59:59')
            ->assertJsonMissingPath('data.products.0.image_storage_key')
            ->assertJsonMissingPath('data.products.0.image_url');
    }

    public function test_create_rejects_prices_and_sends_only_ids_and_quantity(): void
    {
        $crypto = app(PayloadCrypto::class);
        Http::fake(function ($request) use ($crypto) {
            $plain = $crypto->decryptJson($request['payload']);
            $data = $plain['operation'] === 'catalog'
                ? ['products' => [[
                    'product_id' => 15, 'product_name' => 'เสื้อ', 'product_type' => 'GENERAL', 'sizes' => [],
                ]]]
                : ['created' => true, 'order_no' => 'SHOP-1', 'total_amount' => '250.00', 'order_access_token' => 'opaque-token-value'];

            return Http::response(['payload' => $crypto->encryptJson([
                'success' => true, 'message' => 'ok', 'timestamp' => time(), 'data' => $data,
            ])]);
        });

        $this->get('/'.$this->shopAccess);
        $response = $this->postJson('/'.$this->shopAccess.'/api/orders/create', [
            'request_id' => 'request-id-123456', 'customer_name' => 'ผู้สั่ง ทดสอบ', 'customer_phone' => '0812345678',
            'items' => [['product_id' => 15, 'product_size_id' => 41, 'quantity' => 1, 'unit_price' => '1.00']],
            'total_amount' => '1.00',
        ]);

        $response->assertOk()->assertJsonPath('data.total_amount', '250.00');
        Http::assertSent(function ($request) use ($crypto): bool {
            $plain = $crypto->decryptJson($request['payload']);
            return ! isset($plain['total_amount'])
                && ! isset($plain['items'][0]['unit_price'])
                && ! isset($plain['items'][0]['product_size_id'])
                && ($plain['items'][0]['size_id'] ?? null) === 41;
        });
    }

    public function test_submit_verifies_the_saved_order_before_reporting_success(): void
    {
        $crypto = app(PayloadCrypto::class);
        $operations = [];
        $response = fn (array $data) => Http::response(['payload' => $crypto->encryptJson([
            'success' => true, 'message' => 'ok', 'timestamp' => time(), 'data' => $data,
        ])]);

        Http::fake(function ($request) use ($crypto, $response, &$operations) {
            if (str_ends_with($request->url(), '/orders/slip')) {
                $operations[] = 'slip_upload';

                return $response(['uploaded' => true, 'slip_status' => 'SUBMITTED']);
            }

            $plain = $crypto->decryptJson($request['payload']);
            $operations[] = $plain['operation'];

            return match ($plain['operation']) {
                'catalog' => $response(['products' => [[
                    'product_id' => 15, 'product_name' => 'เสื้อ', 'product_type' => 'GENERAL', 'sizes' => [],
                ]]]),
                'order_create' => $response([
                    'created' => true, 'order_no' => 'SHOP-1', 'total_amount' => '250.00', 'order_access_token' => 'opaque-token-value',
                ]),
                'order_get' => $response([
                    'order_no' => 'SHOP-1', 'status' => 'PENDING_PAYMENT', 'payment_status' => 'SUBMITTED', 'slip_status' => 'SUBMITTED',
                ]),
            };
        });

        $this->get('/'.$this->shopAccess);
        $response = $this->post('/'.$this->shopAccess.'/api/orders/submit', [
            'request_id' => 'request-id-123456',
            'customer_name' => 'ผู้สั่ง ทดสอบ',
            'customer_phone' => '0812345678',
            'items' => [['product_id' => 15, 'product_size_id' => 41, 'quantity' => 1]],
            'slip' => UploadedFile::fake()->image('slip.png'),
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.order_no', 'SHOP-1')
            ->assertJsonPath('data.verified', true);
        $this->assertSame(['catalog', 'order_create', 'slip_upload', 'order_get'], $operations);

        $repeat = $this->post('/'.$this->shopAccess.'/api/orders/submit', [
            'request_id' => 'request-id-123456',
            'customer_name' => 'ผู้สั่ง ทดสอบ',
            'customer_phone' => '0812345678',
            'items' => [['product_id' => 15, 'product_size_id' => 41, 'quantity' => 1]],
            'slip' => UploadedFile::fake()->image('slip.png'),
        ]);

        $repeat->assertOk()->assertJsonPath('data.verified', true);
        $this->assertSame(['catalog', 'order_create', 'slip_upload', 'order_get'], $operations);
    }
}
