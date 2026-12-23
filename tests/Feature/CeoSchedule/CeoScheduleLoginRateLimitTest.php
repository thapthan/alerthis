<?php

namespace Tests\Feature\CeoSchedule;

use Tests\TestCase;

class CeoScheduleLoginRateLimitTest extends TestCase
{
    public function test_login_rate_limit_shows_a_clear_thai_explanation(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('ceo-schedule.authenticate'), ['pin' => '00000']);
        }

        $this->post(route('ceo-schedule.authenticate'), ['pin' => '00000'])
            ->assertStatus(429)
            ->assertSee('ส่งคำขอบ่อยเกินไป')
            ->assertSee('กรุณารออีกประมาณ')
            ->assertSee('กลับไปหน้าเข้าสู่ระบบ')
            ->assertHeader('Retry-After');
    }
}
