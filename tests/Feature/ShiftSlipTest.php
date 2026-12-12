<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\ShiftClosing;
use App\Models\StaffBorrow;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsPosData;
use Tests\TestCase;

/** Closing a shift shows and prints that shift's report, then logs out. */
class ShiftSlipTest extends TestCase
{
    use RefreshDatabase, BuildsPosData;

    public function test_closing_prints_the_shift_report_then_logs_out(): void
    {
        $this->travelTo(Carbon::parse('2026-12-12 15:00'));
        $company = $this->makeCompany($this->makeBranch('Kuching'), 'A', 'shopa.test');
        $staff = $this->makeUser(5, $company, ['shift' => 'AM']);
        $shift = ShiftClosing::openOrStart($staff, $company);
        $shift->update(['total_order_count' => 6, 'total_item_count' => 9, 'total_order_amount' => 136.50,
            'refund_amount' => 6.50, 'advance_amount' => 20, 'expense_amount' => 10]);
        Expense::create(['user_id' => $staff->id, 'branch_id' => $company->branch_id, 'company_id' => $company->id,
            'shift_closing_id' => $shift->id, 'description' => 'Toilet cleaner', 'amount' => 10, 'spent_at' => now(),
            'status' => 'approved', 'status_at' => now()]);
        StaffBorrow::create(['user_id' => $staff->id, 'branch_id' => $company->branch_id, 'company_id' => $company->id,
            'shift_closing_id' => $shift->id, 'amount' => 5, 'reason' => 'bus fare', 'status' => 'pending']);

        $res = $this->actingAs($staff)->get('http://shopa.test/shift_closing')->assertOk();
        $res->assertSee('SHIFT REPORT')->assertSee('Company A')
            ->assertSee('RM 136.50')->assertSee('RM 100.00', false)   // net: 136.50 - 6.50 - 20 - 10
            ->assertSee('Toilet cleaner')
            ->assertSee('still waiting for approval')
            ->assertSee('Gross Profit')
            ->assertSee('window.print()', false)
            ->assertSee('id="allDoneBtn"', false)
            ->assertSee(route('login', [], false), false);

        $this->assertNotNull($shift->fresh()->closing_time);
        $this->assertGuest();
    }

    public function test_shift_report_can_be_printed_again_by_the_right_people(): void
    {
        $this->travelTo(Carbon::parse('2026-12-12 15:00'));
        $company = $this->makeCompany($this->makeBranch(), 'A', 'shopa.test');
        $staff = $this->makeUser(5, $company, ['shift' => 'AM']);
        $other = $this->makeUser(5, $company, ['shift' => 'AM']);
        $shift = ShiftClosing::openOrStart($staff, $company);

        $this->actingAs($this->makeUser(1))->get(route('shift_closing.view', $shift))->assertSee(route('shift_closing.slip', [$shift, 'print' => 1]), false);
        $this->actingAs($this->makeUser(1))->get(route('shift_closing.slip', $shift))->assertOk()->assertSee('SHIFT REPORT');
        $this->actingAs($staff)->get('http://shopa.test' . route('shift_closing.slip', $shift, false))->assertOk();
        $this->actingAs($other)->get('http://shopa.test' . route('shift_closing.slip', $shift, false))->assertForbidden();
    }
}
