<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Expense;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\StaffBorrow;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsPosData;
use Tests\TestCase;

/** Superadmin Home per-branch totals, the Company Report with each company's items, and the shift-end timer. */
class SummaryReportsTest extends TestCase
{
    use RefreshDatabase, BuildsPosData;

    private Company $a;
    private Company $b;
    private Company $far;
    private Product $cola;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-12-12 12:00'));
        $kch = $this->makeBranch('Kuching');
        $this->a = $this->makeCompany($kch, 'A', 'shopa.test');
        $this->b = $this->makeCompany($kch, 'B', 'shopb.test');
        $this->far = $this->makeCompany($this->makeBranch('Miri'), 'F', 'far.test');
        $this->cola = $this->makeProduct($this->a, 'Cola', 5);
    }

    private function sale(Company $company, float $total, int $items, string $when, ?Product $product = null, string $status = 'Active'): Order
    {
        $order = Order::create([
            'branch_id' => $company->branch_id, 'company_id' => $company->id, 'user_id' => 1,
            'order_no' => 'OD' . uniqid(), 'order_date' => Carbon::parse($when)->toDateString(), 'total_item' => $items, 'total_price' => $total, 'final_total' => $total,
            'payment_method' => 'Cash', 'status' => $status,
        ]);
        $order->forceFill(['created_at' => Carbon::parse($when)])->save();
        if ($product) {
            OrderItem::create([
                'order_id' => $order->id, 'branch_id' => $company->branch_id, 'company_id' => $company->id,
                'category_id' => $product->category_id, 'product_id' => $product->id, 'single_price' => $total / $items,
                'quantity' => $items, 'total_price' => $total, 'base_qty' => 1,
            ]);
        }
        return $order;
    }

    public function test_superadmin_home_shows_each_branch_for_the_dates(): void
    {
        $this->sale($this->a, 50, 10, '2026-12-12 09:00', $this->cola);
        $this->sale($this->b, 30, 3, '2026-12-12 10:00');
        $this->sale($this->far, 20, 2, '2026-12-12 11:00');
        $this->sale($this->a, 99, 9, '2026-12-01 10:00');               // outside "today"
        $this->sale($this->a, 70, 7, '2026-12-12 10:30', null, 'Voided'); // voided: not counted
        $staff = $this->makeUser(5, $this->a, ['shift' => 'AM']);
        Expense::create(['user_id' => $staff->id, 'branch_id' => $this->a->branch_id, 'company_id' => $this->a->id,
            'description' => 'Soap', 'amount' => 4, 'spent_at' => now(), 'status' => 'approved', 'status_at' => now()]);
        StaffBorrow::create(['user_id' => $staff->id, 'branch_id' => $this->a->branch_id, 'company_id' => $this->a->id,
            'amount' => 6, 'status' => 'approved', 'status_at' => now()]);

        $res = $this->actingAs($this->makeUser(1))->get(route('home'))->assertOk()->assertSee('Kuching')->assertSee('Miri');
        $rows = $res->viewData('branchSummary')['rows']->keyBy(fn ($r) => $r->branch->branch_name);
        $this->assertEquals(2, $rows['Kuching']->orders);
        $this->assertEquals(80, $rows['Kuching']->sales);
        $this->assertEquals(70, $rows['Kuching']->net, '80 sales - 6 advance - 4 expense');
        $this->assertEquals(20, $rows['Miri']->sales);
        $this->assertEquals(100, $res->viewData('branchSummary')['total']->sales);

        // a wider date range picks up the 1 Dec sale
        $wide = $this->actingAs($this->makeUser(1))->get(route('home', ['date_from' => '2026-12-01', 'date_to' => '2026-12-12']));
        $this->assertEquals(199, $wide->viewData('branchSummary')['total']->sales);

        // admins and managers do not get the branch table
        $this->assertNull($this->actingAs($this->makeUser(2))->get(route('home'))->viewData('branchSummary'));
    }

    public function test_company_report_lists_companies_and_opens_items(): void
    {
        $this->sale($this->a, 50, 10, '2026-12-05 09:00', $this->cola);
        $this->sale($this->a, 25, 5, '2026-12-06 09:00', $this->cola);
        $this->sale($this->b, 30, 3, '2026-12-06 10:00');
        $boss = $this->makeUser(1);

        $res = $this->actingAs($boss)->get(route('company_report.index', ['date_from' => '2026-12-01', 'date_to' => '2026-12-12']))
            ->assertOk()->assertSee('Company A')->assertSee('Company B')->assertDontSee('>Cola<', false);
        $this->assertEquals(105, $res->viewData('total')->sales);

        // branch filter
        $only = $this->actingAs($boss)->get(route('company_report.index', ['branch_id' => $this->far->branch_id, 'date_from' => '2026-12-01']));
        $this->assertEquals(0, $only->viewData('total')->sales);

        // one company's items
        $show = $this->actingAs($boss)->get(route('company_report.show', [$this->a, 'date_from' => '2026-12-01', 'date_to' => '2026-12-12']))
            ->assertOk()->assertSee('Cola');
        $cola = $show->viewData('items')->first();
        $this->assertEquals(15, $cola->qty);
        $this->assertEquals(75, $cola->sales);

        foreach ([2, 3] as $role) {
            $this->actingAs($this->makeUser($role, $this->a))->get(route('company_report.index'))->assertForbidden();
        }
    }

    public function test_staff_pages_carry_the_shift_end_timer_that_survives_sleep(): void
    {
        $staff = $this->makeUser(5, $this->a, ['shift' => 'AM']);   // AM 10:00-22:00, out at 22:15
        $html = $this->actingAs($staff)->get('http://shopa.test' . route('counter', [], false))->assertOk()->getContent();

        $this->assertStringContainsString("visibilitychange", $html, 'checks again when a sleeping tablet wakes');
        $this->assertStringContainsString('Date.now() + 36900 * 1000', $html, '10h15m left at 12:00');
        $this->assertStringNotContainsString('shift-auto-logout', $html, 'no form post that can expire');

        // after the shift window the next request logs out; a JSON request says so
        $this->travelTo(Carbon::parse('2026-12-12 22:16'));
        $this->actingAs($staff)->getJson('http://shopa.test/notifications')->assertStatus(401)->assertJson(['logged_out' => true]);
        $this->assertGuest();
    }
}
