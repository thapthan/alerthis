<?php

namespace Tests\Unit;

use App\Services\AlertThis\InternalApiClient;
use App\Services\AlertThis\PayloadCrypto;
use App\Services\AlertThis\SecureServicePath;
use InvalidArgumentException;
use Tests\TestCase;

class InternalApiClientTest extends TestCase
{
    public function test_public_api_host_is_rejected(): void
    {
        config([
            'alertthis.api.base_url' => 'https://example.com',
            'alertthis.encryption.key' => '12345678901234567890123456789012',
        ]);

        $client = new InternalApiClient(new PayloadCrypto, new SecureServicePath);

        $this->expectException(InvalidArgumentException::class);

        $client->serviceStatus('abcdefghijklmnop');
    }
}
