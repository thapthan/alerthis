<?php

namespace Tests\Feature;

use App\Http\Middleware\AlertThisWebAccess;
use App\Services\AlertThis\InternalApiClient;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ServiceStatusTest extends TestCase
{
    public function test_service_status_page_fetches_decrypts_and_disables_cache(): void
    {
        config([
            'alertthis.api.base_url' => 'http://10.0.0.10',
            'alertthis.api.service_path' => '/service-status/{token}',
            'alertthis.api.allowed_hosts' => ['10.0.0.10'],
            'alertthis.encryption.key' => '12345678901234567890123456789012',
        ]);

        Http::fake([
            'http://10.0.0.10/service-status/*' => Http::response([
                'payload' => $this->encryptedPayload([
                    'name' => 'บริการตรวจสอบสิทธิ',
                    'status' => 'พร้อมให้บริการ',
                    'reference' => 'REF-1001',
                    'updated_at' => '2026-06-30 10:00:00',
                ]),
            ]),
        ]);

        $response = $this->get('/s/abcdefghijklmnop');

        $response->assertOk();
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-cache', $response->headers->get('Cache-Control'));
        $response->assertSee('บริการตรวจสอบสิทธิ');
        $response->assertSee('REF-1001');
    }

    public function test_invalid_service_path_is_not_routed(): void
    {
        $this->get('/s/not.allowed')->assertNotFound();
    }

    public function test_alertthis_encrypted_cid_with_invalid_shape_is_not_routed(): void
    {
        $this->withoutMiddleware(AlertThisWebAccess::class);

        $this->get('/test-access/alertthis/not.valid')->assertNotFound();
        $this->get('/test-access/alertthis/too-short')->assertNotFound();
    }

    public function test_alertthis_encrypted_cid_with_invalid_payload_returns_not_found(): void
    {
        $this->withoutMiddleware(AlertThisWebAccess::class);

        $this->get('/test-access/alertthis/AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA')->assertNotFound();
    }

    public function test_alertthis_visits_page_loads_status_cards_for_every_visit(): void
    {
        $this->withoutMiddleware(AlertThisWebAccess::class);

        $this->mock(InternalApiClient::class, function ($mock): void {
            $mock->shouldReceive('visits')
                ->once()
                ->with('1234567890123')
                ->andReturn([
                    'cid_masked' => '1234567******',
                    'visit_count' => 2,
                    'visits' => [
                        [
                            'vn' => 'VN680001',
                            'department' => 'ห้องตรวจ 1',
                            'main_dep' => '010',
                            'ptname' => 'นายทดสอบ ระบบ',
                            'pttype' => 'บัตรทอง',
                            'vstdate' => '2026-07-08',
                            'vsttime' => '08:30',
                        ],
                        [
                            'vn' => 'VN680002',
                            'department' => 'ห้องยา',
                            'main_dep' => '030',
                            'ptname' => 'นายทดสอบ ระบบ',
                            'pttype' => 'บัตรทอง',
                            'vstdate' => '2026-07-08',
                            'vsttime' => '08:30',
                        ],
                    ],
                ]);

            $mock->shouldReceive('status')
                ->once()
                ->with('1234567890123', 'VN680001', '010')
                ->andReturn([
                    'ptname' => 'นายทดสอบ ระบบ',
                    'pttype' => 'บัตรทอง',
                    'vstdate' => '2026-07-08',
                    'vsttime' => '08:30',
                    'department' => 'ห้องตรวจ 1',
                    'summary' => [
                        'current_service_point' => 'หน้าห้องตรวจ 1',
                        'current_status' => 'รอตรวจ',
                        'q_visit' => 'A012',
                        'doctor_waiting' => [
                            'waiting_before' => 3,
                        ],
                    ],
                ]);

            $mock->shouldReceive('status')
                ->once()
                ->with('1234567890123', 'VN680002', '030')
                ->andReturn([
                    'ptname' => 'นายทดสอบ ระบบ',
                    'pttype' => 'บัตรทอง',
                    'vstdate' => '2026-07-08',
                    'vsttime' => '08:30',
                    'department' => 'ห้องยา',
                    'summary' => [
                        'current_service_point' => 'ช่องจ่ายยา',
                        'current_status' => 'รอรับยา',
                        'q_visit' => 'B009',
                    ],
                ]);
        });

        $response = $this->post('/test-access/alertthis/visits', [
            'cid' => '1234567890123',
        ]);

        $response->assertOk();
        $response->assertSee('นายทดสอบ ระบบ');
        $response->assertSee('บัตรทอง');
        $response->assertSee('หน้าห้องตรวจ 1');
        $response->assertSee('รอตรวจ');
        $response->assertSee('3');
        $response->assertSee('ช่องจ่ายยา');
        $response->assertSee('รอรับยา');
    }

    private function encryptedPayload(array $payload): string
    {
        return app(\App\Services\AlertThis\PayloadCrypto::class)->encryptJson($payload);
    }

}
