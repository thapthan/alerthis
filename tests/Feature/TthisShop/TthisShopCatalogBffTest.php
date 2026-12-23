<?php

namespace Tests\Feature\TthisShop;

use App\Services\AlertThis\PayloadCrypto;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class TthisShopCatalogBffTest extends TestCase
{
    private string $shopAccess;

    protected function setUp(): void
    {
        parent::setUp();
        $this->shopAccess = str_repeat('b', 32);
        putenv('TTHIS_SHOP_ACCESS_TOKEN='.$this->shopAccess);
        Cache::flush();
        Storage::fake('public');
        config([
            'alertthis.encryption.key' => 'test-encryption-secret',
            'tthisshop.api.base_url' => 'https://tthis.test',
            'tthisshop.api.token' => 'server-secret',
            'tthisshop.api.allowed_hosts' => ['tthis.test'],
            'tthisshop.media.disk' => 'public',
        ]);
    }

    public function test_browser_gets_a_local_image_url_and_never_the_upstream_fields(): void
    {
        $image = $this->png();
        $version = hash('sha256', $image);
        $this->fakeCatalog([$this->product($version)], $image);

        $response = $this->catalogResponse();

        $response->assertOk()
            ->assertJsonPath('data.products.0.product_id', 15)
            ->assertJsonPath('data.products.0.image_url', '/storage/tthisshop/catalog/15/'.$version.'.png')
            ->assertJsonMissingPath('data.products.0.image_version')
            ->assertJsonMissingPath('data.products.0.has_image');
        Storage::disk('public')->assertExists('tthisshop/catalog/15/'.$version.'.png');
        Http::assertSentCount(2);
    }

    public function test_empty_catalog_is_returned_without_an_upstream_image_request(): void
    {
        $this->fakeCatalog([]);

        $this->catalogResponse()
            ->assertOk()
            ->assertJsonPath('data.products', []);
        Http::assertSentCount(1);
    }

    public function test_product_without_an_image_has_no_public_image_url(): void
    {
        $product = $this->product(null);
        $product['has_image'] = false;
        $this->fakeCatalog([$product]);

        $this->catalogResponse()
            ->assertOk()
            ->assertJsonMissingPath('data.products.0.image_url');
        Http::assertSentCount(1);
    }

    public function test_hash_mismatch_does_not_hide_the_product_or_store_the_image(): void
    {
        $this->fakeCatalog([$this->product(str_repeat('a', 64))], $this->png());

        $this->catalogResponse()
            ->assertOk()
            ->assertJsonPath('data.products.0.product_name', 'Synthetic shirt')
            ->assertJsonMissingPath('data.products.0.image_url');
        Storage::disk('public')->assertMissing('tthisshop/catalog/15/'.str_repeat('a', 64).'.png');
    }

    public function test_catalog_timeout_is_normalized_and_not_cached(): void
    {
        Http::fake(fn () => throw new ConnectionException('synthetic timeout'));

        $this->catalogResponse()
            ->assertStatus(503)
            ->assertJsonPath('error.code', 'SHOP_SERVICE_UNAVAILABLE');
        $this->assertFalse(Cache::has('tthisshop:bff:catalog:v2'));
    }

    public function test_a_changed_image_version_replaces_the_public_media_file(): void
    {
        $firstImage = $this->png();
        $secondImage = $this->png().'changed';
        $firstVersion = hash('sha256', $firstImage);
        $secondVersion = hash('sha256', $secondImage);
        $crypto = app(PayloadCrypto::class);
        $catalogs = [[$this->product($firstVersion)], [$this->product($secondVersion)]];
        $images = [$firstImage, $secondImage];

        Http::fake(function ($request) use (&$catalogs, &$images, $crypto) {
            if (str_ends_with($request->url(), '/catalog')) {
                return Http::response(['payload' => $crypto->encryptJson([
                    'success' => true, 'message' => 'ok', 'timestamp' => time(), 'data' => ['products' => array_shift($catalogs)],
                ])]);
            }

            return Http::response(array_shift($images), 200, ['Content-Type' => 'image/png']);
        });

        $this->catalogResponse()->assertOk();
        Cache::forget('tthisshop:bff:catalog:v2');
        $this->catalogResponse()
            ->assertOk()
            ->assertJsonPath('data.products.0.image_url', '/storage/tthisshop/catalog/15/'.$secondVersion.'.png');

        Storage::disk('public')->assertMissing('tthisshop/catalog/15/'.$firstVersion.'.png');
        Storage::disk('public')->assertExists('tthisshop/catalog/15/'.$secondVersion.'.png');
    }

    /** @param array<int, array<string, mixed>> $products */
    private function fakeCatalog(array $products, ?string $image = null): void
    {
        $crypto = app(PayloadCrypto::class);
        Http::fake(function ($request) use ($crypto, $products, $image) {
            if (str_ends_with($request->url(), '/catalog')) {
                $plain = $crypto->decryptJson($request['payload']);
                $this->assertSame('catalog', $plain['operation']);
                $this->assertMatchesRegularExpression('/\A[A-Za-z0-9-]{16,64}\z/', $plain['request_id']);

                return Http::response(['payload' => $crypto->encryptJson([
                    'success' => true, 'message' => 'ok', 'timestamp' => time(), 'data' => ['products' => $products],
                ])]);
            }

            $plain = $crypto->decryptJson($request['payload']);
            $this->assertSame('product_image_get', $plain['operation']);
            $this->assertSame(15, $plain['product_id']);

            return Http::response($image, 200, ['Content-Type' => 'image/png']);
        });
    }

    /** @return array<string, mixed> */
    private function product(?string $version): array
    {
        return [
            'product_id' => 15,
            'product_name' => 'Synthetic shirt',
            'product_description' => 'Synthetic test product',
            'base_price' => '250.00',
            'sizes' => [['product_size_id' => 1, 'size_name' => 'M', 'unit_price' => '250.00']],
            'has_image' => $version !== null,
            'image_version' => $version,
        ];
    }

    private function png(): string
    {
        return (string) base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=', true);
    }

    private function catalogResponse(): TestResponse
    {
        $this->get('/'.$this->shopAccess);

        return $this->getJson('/'.$this->shopAccess.'/api/catalog');
    }
}
