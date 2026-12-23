<?php

namespace Tests\Unit\CeoSchedule;

use App\Services\AlertThis\PayloadCrypto;
use App\Services\CeoSchedule\CeoScheduleApiClient;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CeoScheduleApiClientTest extends TestCase
{
    public function test_daily_request_is_encrypted_and_sent_only_with_server_header(): void
    {
        config([
            'alertthis.encryption.key' => 'test-encryption-secret',
            'tthisshop.api.base_url' => 'https://tthis.test',
            'tthisshop.api.token' => 'server-only-secret',
            'tthisshop.api.allowed_hosts' => ['tthis.test'],
        ]);
        $crypto = app(PayloadCrypto::class);
        Http::fake(fn () => Http::response(['payload' => $crypto->encryptJson([
            'success' => true, 'message' => 'ok', 'timestamp' => time(),
            'data' => ['executive' => ['display_name' => 'ผู้อำนวยการ'], 'items' => [], 'pagination' => []],
        ])]));

        $result = app(CeoScheduleApiClient::class)->daily('2026-10-26', 1);

        $this->assertSame('ผู้อำนวยการ', $result['executive']['display_name']);
        Http::assertSent(function ($request) use ($crypto): bool {
            $plain = $crypto->decryptJson($request['payload']);
            return $request->url() === 'https://tthis.test/api/ceoschedule/external/events/daily'
                && $request->hasHeader('X-External-System-Token', 'server-only-secret')
                && $plain['operation'] === 'ceoschedule_daily_events'
                && $plain['date'] === '2026-10-26'
                && $plain['page'] === 1
                && is_int($plain['timestamp'])
                && preg_match('/^[a-f0-9]{48}$/', $plain['request_id']) === 1;
        });
    }
}
