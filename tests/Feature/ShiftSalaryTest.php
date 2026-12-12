<?php

namespace Tests\Feature;

use App\Models\StaffAttendance;
use App\Models\StaffBorrow;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsPosData;
use Tests\TestCase;

/** Each staff member has a shift salary; the month page counts it per day present, less advances. */
class ShiftSalaryTest extends TestCase
{
    use RefreshDatabase, BuildsPosData;

    public function test_shift_salary_is_saved_listed_and_counted_for_the_month(): void
    {
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        $company = $this->makeCompany($this->makeBranch(), 'A');
        $boss = $this->makeUser(1);

        $this->actingAs($boss)->post(route('company_staff.store'), [
            'name' => 'Ali', 'username' => 'ali01', 'password' => 'secret123',
            'company_id' => $company->id, 'shift' => 'AM', 'shift_salary' => 60,
        ])->assertSessionHasNoErrors();
        $ali = User::where('username', 'ali01')->first();
        $this->assertEquals(60, $ali->shift_salary);

        // change it on edit; a negative amount is refused
        $this->actingAs($boss)->post(route('company_staff.update', $ali), [
            'name' => 'Ali', 'company_id' => $company->id, 'shift' => 'AM', 'shift_salary' => -1,
        ])->assertSessionHasErrors('shift_salary');
        $this->actingAs($boss)->post(route('company_staff.update', $ali), [
            'name' => 'Ali', 'company_id' => $company->id, 'shift' => 'AM', 'shift_salary' => 65.5,
        ])->assertSessionHasNoErrors();
        $this->assertEquals(65.5, $ali->fresh()->shift_salary);

        $this->actingAs($boss)->get(route('company_staff.index'))->assertSee('Shift Salary')->assertSee('RM 65.50');

        // the month salary is the pay saved on each closed shift, less approved advances
        $this->travelTo(\Carbon\Carbon::parse('2026-12-01 10:00'));
        $shift = \App\Models\ShiftClosing::openOrStart($ali, $company);
        $shift->close(\Carbon\Carbon::parse('2026-12-01 22:00'));   // 720 min x (65.50 / 720 = 0.091) = 65.52
        $advance = StaffBorrow::create(['user_id' => $ali->id, 'branch_id' => $company->branch_id, 'company_id' => $company->id,
            'amount' => 20, 'status' => 'approved', 'status_at' => '2026-12-02 12:00:00']);
        $advance->forceFill(['created_at' => '2026-12-02 12:00:00'])->save();

        $this->actingAs($boss)->get(route('company_staff.show', [$ali, 'month' => '2026-12']))->assertOk()
            ->assertSee('Salary this month')->assertSee('RM 65.52')->assertSee('RM 45.52');
    }

    public function test_advance_page_links_the_staff_name_to_their_profile(): void
    {
        $company = $this->makeCompany($this->makeBranch(), 'A');
        $staff = $this->makeUser(5, $company, ['shift' => 'AM']);
        StaffBorrow::create(['user_id' => $staff->id, 'branch_id' => $company->branch_id, 'company_id' => $company->id,
            'amount' => 10, 'status' => 'pending']);
        $profile = route('company_staff.show', [$staff, 'month' => now()->format('Y-m')]);

        $this->actingAs($this->makeUser(1))->get(route('staff_borrow.index', ['status' => 'pending']))
            ->assertOk()->assertSee($profile, false);
        // a manager whose branch may not manage staff sees the name without a link
        $this->actingAs($this->makeUser(3, $company))->get(route('staff_borrow.index'))
            ->assertOk()->assertDontSee($profile, false);
    }
}
