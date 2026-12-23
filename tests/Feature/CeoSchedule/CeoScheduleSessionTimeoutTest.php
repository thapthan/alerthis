<?php

namespace Tests\Feature\CeoSchedule;

use Tests\TestCase;

class CeoScheduleSessionTimeoutTest extends TestCase
{
    public function test_expired_session_redirects_page_requests_to_login(): void
    {
        $this->withSession([
            'ceo_schedule_verified' => true,
            'ceo_schedule_last_activity' => time() - 1801,
        ])->get(route('ceo-schedule.today'))
            ->assertRedirect(route('ceo-schedule.login'));
    }

    public function test_expired_session_returns_unauthorized_for_json_api_requests(): void
    {
        $this->withSession([
            'ceo_schedule_verified' => true,
            'ceo_schedule_last_activity' => time() - 1801,
        ])->postJson(route('ceo-schedule.daily'), ['date' => '2026-10-26'])
            ->assertUnauthorized();
    }

    public function test_calendar_page_has_accessibile_icon_only_month_navigation(): void
    {
        $this->withSession([
            'ceo_schedule_verified' => true,
            'ceo_schedule_last_activity' => time(),
        ])->get(route('ceo-schedule.calendar'))
            ->assertOk()
            ->assertSee('id="prev" aria-label="เดือนก่อน"', false)
            ->assertSee('id="next" aria-label="เดือนถัดไป"', false)
            ->assertSee('function changeMonth(offset)', false)
            ->assertSee("$('#calendarGrid').addEventListener('click'", false)
            ->assertSee("CONFIRMED:'มีนัด'", false)
            ->assertSee("COMPLETED:'เสร็จสิ้น'", false)
            ->assertSee("CANCELLED:'ยกเลิก'", false)
            ->assertSee('status-confirmed', false)
            ->assertSee('status-completed', false)
            ->assertSee('status-cancelled', false);
    }
}
