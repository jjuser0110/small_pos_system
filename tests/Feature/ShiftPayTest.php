<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\ShiftClosing;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsPosData;
use Tests\TestCase;

/** Pay per shift: login -> close minutes x (shift salary / 720, 3 decimals), saved when the shift closes. */
class ShiftPayTest extends TestCase
{
    use RefreshDatabase, BuildsPosData;

    private Company $company;

    protected function setUp(): void
    {
        parent::setUp();
        $this->company = $this->makeCompany($this->makeBranch(), 'A', 'shopa.test');
    }

    private function shiftFrom(User $staff, string $login): ShiftClosing
    {
        $this->travelTo(Carbon::parse($login));
        return ShiftClosing::openOrStart($staff, $this->company);
    }

    public function test_the_example_50_for_11h55m_pays_49_34(): void
    {
        $staff = $this->makeUser(5, $this->company, ['shift' => 'AM', 'shift_salary' => 50]);
        $shift = $this->shiftFrom($staff, '2026-12-12 10:00');

        $shift->close(Carbon::parse('2026-12-12 21:55'));   // 11h55m = 715 minutes
        $shift->refresh();

        $this->assertSame(715, $shift->worked_minutes);
        $this->assertEquals(0.069, $shift->salary_per_minute);   // 50 / 720 = 0.0694 -> 0.069
        $this->assertEquals(49.34, $shift->salary_amount);        // 715 x 0.069 = 49.335 -> 49.34
    }

    public function test_pay_is_at_most_one_full_shift(): void
    {
        $staff = $this->makeUser(5, $this->company, ['shift' => 'AM', 'shift_salary' => 50]);
        $shift = $this->shiftFrom($staff, '2026-12-12 09:50');   // logged in 10 min early

        $shift->close(Carbon::parse('2026-12-12 22:10'));        // 12h20m
        $this->assertSame(720, $shift->fresh()->worked_minutes);
        $this->assertEquals(49.68, $shift->fresh()->salary_amount);   // 720 x 0.069
    }

    public function test_closing_button_saves_the_pay_and_a_later_salary_change_keeps_it(): void
    {
        $staff = $this->makeUser(5, $this->company, ['shift' => 'AM', 'shift_salary' => 60]);
        $shift = $this->shiftFrom($staff, '2026-12-12 10:00');

        $this->travelTo(Carbon::parse('2026-12-12 16:00'));        // 6 hours = 360 min
        $this->actingAs($staff)->get('http://shopa.test/shift_closing')->assertOk();
        $shift->refresh();
        $this->assertSame(360, $shift->worked_minutes);
        $this->assertEquals(0.083, $shift->salary_per_minute);    // 60 / 720 = 0.0833
        $this->assertEquals(29.88, $shift->salary_amount);        // 360 x 0.083

        $staff->update(['shift_salary' => 100]);
        $this->assertEquals(29.88, $shift->fresh()->salary_amount, 'past shifts keep their pay');
    }

    public function test_shift_closed_by_the_server_at_shift_end_saves_the_pay(): void
    {
        $staff = $this->makeUser(5, $this->company, ['shift' => 'AM', 'shift_salary' => 50]);
        $shift = $this->shiftFrom($staff, '2026-12-12 10:30');

        $this->travelTo(Carbon::parse('2026-12-12 23:00'));       // tablet slept; closed at 22:15
        $this->actingAs($staff)->get('http://shopa.test/counter')->assertRedirect(route('shift_closing.last_slip'));
        $shift->refresh();
        $this->assertSame(705, $shift->worked_minutes);           // 10:30 -> 22:15
        $this->assertEquals(48.65, $shift->salary_amount);        // 705 x 0.069 = 48.645 -> 48.65
    }

    public function test_no_shift_salary_means_no_pay_but_minutes_are_kept(): void
    {
        $staff = $this->makeUser(5, $this->company, ['shift' => 'AM']);
        $shift = $this->shiftFrom($staff, '2026-12-12 10:00');
        $shift->close(Carbon::parse('2026-12-12 12:00'));

        $this->assertSame(120, $shift->fresh()->worked_minutes);
        $this->assertNull($shift->fresh()->salary_amount);
    }

    public function test_staff_profile_lists_each_shift_pay_and_the_month_total(): void
    {
        $staff = $this->makeUser(5, $this->company, ['shift' => 'AM', 'shift_salary' => 50]);
        $this->shiftFrom($staff, '2026-12-01 10:00')->close(Carbon::parse('2026-12-01 21:55'));   // 49.34
        $this->shiftFrom($staff, '2026-12-02 10:00')->close(Carbon::parse('2026-12-02 22:00'));   // 49.68

        $this->actingAs($this->makeUser(1))->get(route('company_staff.show', [$staff, 'month' => '2026-12']))->assertOk()
            ->assertSee('Shift pay')->assertSee('11h 55m')->assertSee('RM 0.069')
            ->assertSee('RM 49.34')->assertSee('RM 49.68')->assertSee('RM 99.02');
    }

    public function test_past_shifts_closed_before_the_salary_was_set_can_be_counted(): void
    {
        $staff = $this->makeUser(5, $this->company, ['shift' => 'AM']);   // no salary yet
        $old = $this->shiftFrom($staff, '2026-12-01 10:00');
        $old->close(\Carbon\Carbon::parse('2026-12-01 21:55'));
        $this->assertNull($old->fresh()->salary_amount);

        $staff->update(['shift_salary' => 50]);
        $boss = $this->makeUser(1);
        $this->actingAs($boss)->get(route('company_staff.show', [$staff, 'month' => '2026-12']))->assertSee('Count past shifts (1)');

        // only the superadmin may do it
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        $this->actingAs($this->makeUser(3, $this->company))->post(route('company_staff.fillPay', $staff))->assertForbidden();

        $this->actingAs($boss)->post(route('company_staff.fillPay', $staff))->assertSessionHasNoErrors();
        $this->assertEquals(49.34, $old->fresh()->salary_amount);   // 715 x 0.069
        $this->assertNotNull($old->fresh()->closing_time);

        // a shift that already has pay is never changed
        $staff->update(['shift_salary' => 100]);
        $this->actingAs($boss)->post(route('company_staff.fillPay', $staff));
        $this->assertEquals(49.34, $old->fresh()->salary_amount);
    }

    public function test_server_command_counts_all_staff_past_shifts(): void
    {
        $staff = $this->makeUser(5, $this->company, ['shift' => 'AM']);
        $old = $this->shiftFrom($staff, '2026-12-01 10:00');
        $old->close(\Carbon\Carbon::parse('2026-12-01 22:00'));
        $staff->update(['shift_salary' => 50]);

        $this->artisan('shifts:fill-pay')->expectsOutput('Pay worked out for 1 past shift(s).')->assertSuccessful();
        $this->assertEquals(49.68, $old->fresh()->salary_amount);   // 720 x 0.069
    }
}
