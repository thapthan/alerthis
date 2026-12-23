<?php

namespace Tests\Feature\TthisShop;

use App\Services\AlertThis\PayloadCrypto;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TthisShopAdminThaIdTest extends TestCase
{
    private string $shopAccess;

    protected function setUp(): void
    {
        parent::setUp();

        $this->shopAccess = str_repeat('c', 32);
        putenv('TTHIS_SHOP_ACCESS_TOKEN='.$this->shopAccess);
        putenv('THAID_ENV=production');
        putenv('THAID_BASE_URL=https://imauth.bora.dopa.go.th');
        putenv('THAID_CLIENT_ID=test-client');
        putenv('THAID_CLIENT_SECRET=test-secret');
        putenv('THAID_REDIRECT_URI=https://alerthis.example/admin/thaid/callback');
        putenv('THAID_SCOPE=pid');
        config([
            'alertthis.encryption.key' => 'test-encryption-secret',
            'tthisshop.api.base_url' => 'https://tthis.test',
            'tthisshop.api.token' => 'server-secret',
            'tthisshop.api.allowed_hosts' => ['tthis.test'],
        ]);
    }

    public function test_thaid_callback_creates_admin_session_only_after_tthis_allows_the_verified_pid(): void
    {
        $this->get('/'.$this->shopAccess.'/admin/login')->assertOk();
        $start = $this->post('/'.$this->shopAccess.'/admin/login');
        $start->assertRedirect();
        parse_str((string) parse_url($start->headers->get('Location'), PHP_URL_QUERY), $query);

        $crypto = app(PayloadCrypto::class);
        Http::fake(function ($request) use ($crypto) {
            if (str_ends_with($request->url(), '/api/v2/oauth2/token/')) {
                return Http::response(['scope' => 'pid', 'pid' => '1234567890123']);
            }

            return Http::response(['payload' => $crypto->encryptJson([
                'success' => true,
                'message' => 'ok',
                'timestamp' => time(),
                'data' => ['allowed' => true, 'name' => 'เจ้าหน้าที่ทดสอบ', 'entryposition' => 'ตำแหน่งทดสอบ'],
            ])]);
        });

        $callback = $this->get('/admin/thaid/callback?code=one-time-code&state='.$query['state']);

        $callback->assertRedirect('/'.$this->shopAccess.'/admin');
        $this->get('/'.$this->shopAccess.'/admin')
            ->assertOk()
            ->assertSee('เจ้าหน้าที่ทดสอบ')
            ->assertSee('ตำแหน่งทดสอบ');
    }

    public function test_admin_callback_rejects_an_invalid_state_before_any_token_request(): void
    {
        Http::fake();

        $this->get('/'.$this->shopAccess.'/admin/login')->assertOk();
        $this->post('/'.$this->shopAccess.'/admin/login');
        $response = $this->get('/admin/thaid/callback?code=one-time-code&state=invalid');

        $response->assertRedirect('/'.$this->shopAccess.'/admin/login');
        Http::assertNothingSent();
    }
}
