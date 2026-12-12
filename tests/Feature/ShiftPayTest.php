<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\ShiftClosing;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsPosData;
use Tests\TestCase;

/** Pay per shift: login -> close minutes x (shift salary / 720, 6 decimals), total to 2 decimals, saved when the shift closes. */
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

    public function test_rm50_for_11h55m_pays_49_65(): void
    {
        $staff = $this->makeUser(5, $this->company, ['shift' => 'AM', 'shift_salary' => 50]);
        $shift = $this->shiftFrom($staff, '2026-12-12 10:00');

        $shift->close(Carbon::parse('2026-12-12 21:55'));   // 11h55m = 715 minutes
        $shift->refresh();

        $this->assertSame(715, $shift->worked_minutes);
        $this->assertEquals(0.069444, $shift->salary_per_minute);   // 50 / 720 = 0.0694444 -> 0.069444
        $this->assertEquals(49.65, $shift->salary_amount);           // 715 x 0.069444 = 49.65246 -> 49.65
    }

    public function test_pay_is_at_most_one_full_shift(): void
    {
        $staff = $this->makeUser(5, $this->company, ['shift' => 'AM', 'shift_salary' => 50]);
        $shift = $this->shiftFrom($staff, '2026-12-12 09:50');   // logged in 10 min early

        $shift->close(Carbon::parse('2026-12-12 22:10'));        // 12h20m
        $this->assertSame(720, $shift->fresh()->worked_minutes);
        $this->assertEquals(50.00, $shift->fresh()->salary_amount, 'a full shift pays the full shift salary');
    }

    public function test_full_12_hours_pays_exactly_the_shift_salary_and_one_minute_less_counts_by_the_minute(): void
    {
        $staff = $this->makeUser(5, $this->company, ['shift' => 'AM', 'shift_salary' => 50]);
        $full = $this->shiftFrom($staff, '2026-12-12 10:00');
        $full->close(Carbon::parse('2026-12-12 22:00'));          // exactly 12 hours
        $this->assertEquals(50.00, $full->fresh()->salary_amount);

        $short = $this->shiftFrom($staff, '2026-12-13 10:00');
        $short->close(Carbon::parse('2026-12-13 21:59'));         // 719 minutes x 0.069444 = 49.930236
        $this->assertEquals(49.93, $short->fresh()->salary_amount);
    }

    public function test_closing_button_saves_the_pay_and_a_later_salary_change_keeps_it(): void
    {
        $staff = $this->makeUser(5, $this->company, ['shift' => 'AM', 'shift_salary' => 60]);
        $shift = $this->shiftFrom($staff, '2026-12-12 10:00');

        $this->travelTo(Carbon::parse('2026-12-12 16:00'));        // 6 hours = 360 min
        $this->actingAs($staff)->get('http://shopa.test/shift_closing')->assertOk();
        $shift->refresh();
        $this->assertSame(360, $shift->worked_minutes);
        $this->assertEquals(0.083333, $shift->salary_per_minute);  // 60 / 720 = 0.0833333
        $this->assertEquals(30.00, $shift->salary_amount);           // 360 x 0.083333 = 29.99988 -> 30.00

        $staff->update(['shift_salary' => 100]);
        $this->assertEquals(30.00, $shift->fresh()->salary_amount, 'past shifts keep their pay');
    }

    public function test_shift_closed_by_the_server_at_shift_end_saves_the_pay(): void
    {
        $staff = $this->makeUser(5, $this->company, ['shift' => 'AM', 'shift_salary' => 50]);
        $shift = $this->shiftFrom($staff, '2026-12-12 10:30');

        $this->travelTo(Carbon::parse('2026-12-12 23:00'));       // tablet slept; closed at 22:15
        $this->actingAs($staff)->get('http://shopa.test/counter')->assertRedirect(route('shift_closing.last_slip'));
        $shift->refresh();
        $this->assertSame(705, $shift->worked_minutes);           // 10:30 -> 22:15
        $this->assertEquals(48.96, $shift->salary_amount);        // 705 x 0.069444 = 48.95802 -> 48.96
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
        $this->shiftFrom($staff, '2026-12-01 10:00')->close(Carbon::parse('2026-12-01 21:55'));   // 49.65
        $this->shiftFrom($staff, '2026-12-02 10:00')->close(Carbon::parse('2026-12-02 22:00'));   // full shift: 50.00

        $this->actingAs($this->makeUser(1))->get(route('company_staff.show', [$staff, 'month' => '2026-12']))->assertOk()
            ->assertSee('Shift pay')->assertSee('11h 55m')->assertSee('RM 0.069444')
            ->assertSee('RM 49.65')->assertSee('RM 50.00')->assertSee('RM 99.65');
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
        $this->assertEquals(49.65, $old->fresh()->salary_amount);   // 715 x 0.069444
        $this->assertNotNull($old->fresh()->closing_time);

        // a shift that already has pay is never changed
        $staff->update(['shift_salary' => 100]);
        $this->actingAs($boss)->post(route('company_staff.fillPay', $staff));
        $this->assertEquals(49.65, $old->fresh()->salary_amount);
    }

    public function test_server_command_counts_all_staff_past_shifts(): void
    {
        $staff = $this->makeUser(5, $this->company, ['shift' => 'AM']);
        $old = $this->shiftFrom($staff, '2026-12-01 10:00');
        $old->close(\Carbon\Carbon::parse('2026-12-01 22:00'));
        $staff->update(['shift_salary' => 50]);

        $this->artisan('shifts:fill-pay')->expectsOutput('Pay worked out for 1 past shift(s).')->assertSuccessful();
        $this->assertEquals(50.00, $old->fresh()->salary_amount);   // full shift
    }

    public function test_recount_fixes_shifts_already_paid_with_the_old_rule(): void
    {
        $staff = $this->makeUser(5, $this->company, ['shift' => 'AM', 'shift_salary' => 50]);
        $shift = $this->shiftFrom($staff, '2026-12-01 10:00');
        $shift->close(\Carbon\Carbon::parse('2026-12-01 22:00'));
        // pay saved by the old 3-decimal rule: 720 x 0.069 = 49.68
        $shift->update(['salary_per_minute' => 0.069, 'salary_amount' => 49.68]);

        // a plain run leaves paid shifts alone
        $this->artisan('shifts:fill-pay')->expectsOutput('Pay worked out for 0 past shift(s).');
        $this->assertEquals(49.68, $shift->fresh()->salary_amount);

        $this->artisan('shifts:fill-pay --recount')
            ->expectsConfirmation("Recalculate the pay of ALL closed shifts with each staff member's current shift salary?", 'yes')
            ->expectsOutput('Pay recalculated for 1 past shift(s).')
            ->assertSuccessful();
        $this->assertEquals(50.00, $shift->fresh()->salary_amount);
        $this->assertEquals(0.069444, $shift->fresh()->salary_per_minute);
    }
}
