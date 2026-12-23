<?php

namespace Tests\Feature\TthisShop;

use App\Services\AlertThis\PayloadCrypto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductMediaApiTest extends TestCase
{
    public function test_internal_media_upload_validates_encrypted_metadata_and_stores_random_key(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        config([
            'alertthis.encryption.key' => 'test-encryption-secret',
            'tthisshop.internal.token' => 'media-secret',
            'tthisshop.internal.allowed_cidrs' => ['127.0.0.0/8'],
            'tthisshop.media.disk' => 'public',
        ]);
        $bytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=', true);
        $file = UploadedFile::fake()->createWithContent('untrusted-name.png', $bytes);
        $payload = app(PayloadCrypto::class)->encryptJson([
            'operation' => 'media_product_upload', 'request_id' => 'media-request-123456', 'timestamp' => time(),
            'product_id' => 15, 'image_bytes' => strlen($bytes), 'image_sha256' => hash('sha256', $bytes),
        ]);

        $response = $this->withHeader('X-External-System-Token', 'media-secret')->post('/internal/tthisshop/media/products/upload', [
            'payload' => $payload, 'image' => $file,
        ]);

        $response->assertOk();
        $plain = app(PayloadCrypto::class)->decryptJson($response->json('payload'));
        $this->assertMatchesRegularExpression('#\Atthisshop/products/15/[a-z0-9]{32}\.png\z#', $plain['data']['image_storage_key']);
        Storage::disk('public')->assertExists($plain['data']['image_storage_key']);
    }

    public function test_internal_media_api_hides_itself_without_server_token(): void
    {
        config(['tthisshop.internal.token' => 'media-secret', 'tthisshop.internal.allowed_cidrs' => ['127.0.0.0/8']]);
        $this->post('/internal/tthisshop/media/products/upload')->assertNotFound();
    }
}
