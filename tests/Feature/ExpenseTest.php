<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Expense;
use App\Models\ShiftClosing;
use App\Models\StaffBorrow;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsPosData;
use Tests\TestCase;

/** Counter expenses: staff submit, only the superadmin approves, approval cuts the shift's sales. Not an advance. */
class ExpenseTest extends TestCase
{
    use RefreshDatabase, BuildsPosData;

    private Company $a;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        $this->travelTo(Carbon::parse('2026-11-29 12:00'));
        $this->a = $this->makeCompany($this->makeBranch(), 'A', 'shopa.test');
    }

    private function staffSubmits(string $description = 'Toilet cleaner and shampoo', float $amount = 12.5)
    {
        $staff = $this->makeUser(5, $this->a, ['shift' => 'AM']);
        $res = $this->actingAs($staff)->post('http://shopa.test' . route('expense.store', [], false), compact('description', 'amount'));
        return [$staff, $res];
    }

    public function test_staff_submits_an_expense_tied_to_their_shift(): void
    {
        [$staff, $res] = $this->staffSubmits();
        $res->assertSessionHasNoErrors();

        $e = Expense::first();
        $this->assertSame('pending', $e->status);
        $this->assertSame('Toilet cleaner and shampoo', $e->description);
        $this->assertEquals(12.5, $e->amount);
        $this->assertSame('2026-11-29 12:00', $e->spent_at->format('Y-m-d H:i'));
        $this->assertSame(ShiftClosing::openFor($staff)->id, $e->shift_closing_id);
        $this->assertSame($this->a->id, $e->company_id);

        // a description is required
        $this->actingAs($staff)->post('http://shopa.test' . route('expense.store', [], false), ['amount' => 5])->assertSessionHasErrors('description');
    }

    public function test_only_superadmin_approves_and_it_is_cut_from_the_shift_not_as_an_advance(): void
    {
        [$staff] = $this->staffSubmits();
        $e = Expense::first();
        $shift = ShiftClosing::find($e->shift_closing_id);
        $shift->update(['total_order_amount' => 100]);

        $this->actingAs($this->makeUser(3, $this->a))->post(route('expense.approve', $e))->assertForbidden();
        $this->actingAs($this->makeUser(2))->post(route('expense.approve', $e))->assertForbidden();
        $this->assertEquals(0, $shift->fresh()->expense_amount);

        $boss = $this->makeUser(1);
        $this->actingAs($boss)->get('/notifications')->assertJsonFragment(['key' => 'expenses']);
        $this->actingAs($boss)->post(route('expense.approve', $e))->assertSessionHasNoErrors();
        $this->actingAs($boss)->post(route('expense.approve', $e))->assertSessionHasErrors();   // twice: refused

        $shift->refresh();
        $this->assertSame('approved', $e->fresh()->status);
        $this->assertEquals(12.5, $shift->expense_amount);
        $this->assertEquals(87.5, $shift->netAmount(), 'cut from the sales');
        $this->assertEquals(0, $shift->advance_amount, 'not an advance');
        $this->assertSame(0, StaffBorrow::count());
    }

    public function test_rejected_expense_does_not_touch_the_shift(): void
    {
        $this->staffSubmits();
        $e = Expense::first();
        $this->actingAs($this->makeUser(1))->post(route('expense.reject', $e), ['reject_reason' => 'no receipt']);

        $this->assertSame('rejected', $e->fresh()->status);
        $this->assertSame('no receipt', $e->fresh()->reject_reason);
        $this->assertEquals(0, ShiftClosing::find($e->shift_closing_id)->expense_amount);
    }

    public function test_reports_show_expenses_and_profit_drops_by_them(): void
    {
        $this->staffSubmits('Shampoo', 20);
        $e = Expense::first();
        ShiftClosing::find($e->shift_closing_id)->update(['total_order_amount' => 200]);
        $boss = $this->makeUser(1);
        $this->actingAs($boss)->post(route('expense.approve', $e));

        $this->actingAs($boss)->get(route('expense.index'))->assertOk()->assertSee('Shampoo');
        $this->actingAs($boss)->get(route('shift_closing.index', ['date_from' => '2026-11-29', 'date_to' => '2026-11-29']))
            ->assertOk()->assertSee('Expenses')->assertSee('RM 20.00')->assertSee('RM 180.00');

        $report = $this->actingAs($boss)->get(route('profit_report.index', ['date_from' => '2026-11-29', 'date_to' => '2026-11-29']))->assertOk();
        $overall = $report->viewData('overall');
        $this->assertEquals(20, $overall->expenses);
        $this->assertEquals($overall->gross - $overall->damage - 20, $overall->net);
    }

    public function test_counter_has_the_expenses_button_and_staff_see_only_their_own(): void
    {
        [$staff] = $this->staffSubmits('Mine');
        $other = $this->makeUser(5, $this->a, ['shift' => 'AM']);
        Expense::create(['user_id' => $other->id, 'company_id' => $this->a->id, 'branch_id' => $this->a->branch_id,
            'description' => 'Someone else', 'amount' => 1, 'spent_at' => now()]);

        $this->actingAs($staff)->get('http://shopa.test' . route('counter', [], false))->assertOk()->assertSee(route('expense.index', [], false), false);
        $this->actingAs($staff)->get('http://shopa.test' . route('expense.index', [], false))->assertOk()->assertSee('Mine')->assertDontSee('Someone else');
    }
}
