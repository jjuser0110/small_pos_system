<?php

namespace Tests\Feature;

use App\Models\ShiftClosing;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsPosData;
use Tests\TestCase;

/** At shift end the shift is closed like the Closing button and its report printed, not just a logout. */
class ShiftEndClosingTest extends TestCase
{
    use RefreshDatabase, BuildsPosData;

    public function test_open_page_runs_closing_a_minute_before_logout(): void
    {
        $this->travelTo(Carbon::parse('2026-12-12 21:50'));   // AM ends 22:00, out at 22:15
        $company = $this->makeCompany($this->makeBranch(), 'A', 'shopa.test');
        $staff = $this->makeUser(5, $company, ['shift' => 'AM']);

        $html = $this->actingAs($staff)->get('http://shopa.test' . route('counter', [], false))->assertOk()->getContent();
        $this->assertStringContainsString('var closeUrl = ' . json_encode(route('shift_closing')), $html);
        $this->assertStringContainsString('if (left <= earlyMs) { leave(closeUrl); return; }', $html);
        $this->assertStringContainsString('Close shift &amp; print now', $html);
    }

    public function test_after_a_sleeping_tablet_the_server_closes_the_shift_and_shows_its_report_once(): void
    {
        $this->travelTo(Carbon::parse('2026-12-12 12:00'));
        $company = $this->makeCompany($this->makeBranch(), 'A', 'shopa.test');
        $staff = $this->makeUser(5, $company, ['shift' => 'AM']);
        $shift = ShiftClosing::openOrStart($staff, $company);
        $shift->update(['total_order_amount' => 50, 'total_order_count' => 2]);

        // the tablet slept through the end of the shift; the next tap comes at 23:30
        $this->travelTo(Carbon::parse('2026-12-12 23:30'));
        $this->actingAs($staff)->get('http://shopa.test' . route('counter', [], false))
            ->assertRedirect(route('shift_closing.last_slip'));
        $this->assertGuest();
        $this->assertSame('2026-12-12 22:15:00', Carbon::parse($shift->fresh()->closing_time)->format('Y-m-d H:i:s'), 'closed at the shift logout time');

        $this->get('http://shopa.test' . route('shift_closing.last_slip', [], false))->assertOk()
            ->assertSee('SHIFT REPORT')->assertSee('RM 50.00')->assertSee('window.print()', false)->assertSee('id="allDoneBtn"', false);
        // shown once only
        $this->get('http://shopa.test' . route('shift_closing.last_slip', [], false))->assertRedirect(route('login'));
    }

    public function test_a_background_request_after_the_end_points_to_the_report(): void
    {
        $this->travelTo(Carbon::parse('2026-12-12 12:00'));
        $company = $this->makeCompany($this->makeBranch(), 'A', 'shopa.test');
        $staff = $this->makeUser(5, $company, ['shift' => 'AM']);
        ShiftClosing::openOrStart($staff, $company);

        $this->travelTo(Carbon::parse('2026-12-12 22:20'));
        $this->actingAs($staff)->getJson('http://shopa.test/notifications')
            ->assertStatus(401)->assertJson(['logged_out' => true, 'redirect' => route('shift_closing.last_slip')]);
        $this->assertNotNull(ShiftClosing::first()->closing_time);
    }

    public function test_wrong_domain_logs_out_without_closing_the_shift(): void
    {
        $this->travelTo(Carbon::parse('2026-12-12 12:00'));
        $company = $this->makeCompany($this->makeBranch(), 'A', 'shopa.test');
        $staff = $this->makeUser(5, $company, ['shift' => 'AM']);
        ShiftClosing::openOrStart($staff, $company);

        $this->actingAs($staff)->get('http://elsewhere.test/counter')->assertRedirect(route('login'));
        $this->assertNull(ShiftClosing::first()->closing_time, 'still inside the shift: nothing closed');
    }
}
