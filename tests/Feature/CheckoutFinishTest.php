<?php

namespace Tests\Feature;

use App\Models\Order;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsPosData;
use Tests\TestCase;

/** Checkout: "Completed" goes back to the counter, "Completed & Print Receipt" prints, then "All done". */
class CheckoutFinishTest extends TestCase
{
    use RefreshDatabase, BuildsPosData;

    public function test_checkout_has_both_finish_buttons_and_enter_completes(): void
    {
        $this->travelTo(Carbon::parse('2026-12-12 12:00'));
        $company = $this->makeCompany($this->makeBranch(), 'A', 'shopa.test');
        $staff = $this->makeUser(5, $company, ['shift' => 'AM']);

        $html = $this->actingAs($staff)->get('http://shopa.test' . route('checkout', [], false))->assertOk()->getContent();
        $this->assertStringContainsString('onclick="completeOrder(false)"', $html);
        $this->assertStringContainsString('onclick="completeOrder(true)"', $html);
        $this->assertStringContainsString("const isEnter = e.key === 'Enter'", $html, 'Enter = Completed');
        $this->assertStringContainsString("const isP = e.key === 'p'", $html, 'P = Completed & Print');
        $this->assertStringContainsString('<kbd class="key-hint">P</kbd>', $html);
        $this->assertStringContainsString("'/counter?done=1&change='", $html);
        $this->assertStringContainsString("'?print=1'", $html);

        // back on the counter after "Completed": a short message with the change
        $this->actingAs($staff)->get('http://shopa.test' . route('counter', [], false) . '?done=1&change=1.50')
            ->assertOk()->assertSee('id="saleDone"', false)->assertSee('RM 1.50');
        $this->actingAs($staff)->get('http://shopa.test' . route('counter', [], false))->assertDontSee('id="saleDone"', false);
    }

    public function test_receipt_after_print_choice_prints_and_offers_all_done(): void
    {
        $this->travelTo(Carbon::parse('2026-12-12 12:00'));
        $company = $this->makeCompany($this->makeBranch(), 'A', 'shopa.test');
        $staff = $this->makeUser(5, $company, ['shift' => 'AM']);
        $order = Order::create([
            'branch_id' => $company->branch_id, 'company_id' => $company->id, 'user_id' => $staff->id,
            'order_no' => 'OD1', 'order_date' => now()->toDateString(), 'total_item' => 1, 'total_price' => 5, 'final_total' => 5,
            'payment_method' => 'Cash', 'status' => 'Active', 'amount_received' => 10, 'change' => 5,
        ]);
        $url = 'http://shopa.test/receipt/' . $order->id;

        $this->actingAs($staff)->get($url . '?print=1')->assertOk()
            ->assertSee('id="allDoneBtn"', false)->assertSee('window.print()', false);
        // a reprint from elsewhere keeps the normal Back / Print buttons
        $this->actingAs($staff)->get($url)->assertOk()->assertDontSee('id="allDoneBtn"', false);
    }

    public function test_checkout_counts_money_in_whole_sen(): void
    {
        $this->travelTo(Carbon::parse('2026-12-12 12:00'));
        $company = $this->makeCompany($this->makeBranch(), 'A', 'shopa.test');
        $staff = $this->makeUser(5, $company, ['shift' => 'AM']);

        // RM 0.68 x 5 used to total 3.4000000000000004, so RM 3.40 paid by QR looked "insufficient"
        $html = $this->actingAs($staff)->get('http://shopa.test' . route('checkout', [], false))->assertOk()->getContent();
        $this->assertStringContainsString('Math.round(item.price * item.quantity * 100)', $html);
        $this->assertStringContainsString('if (toSen(received - totalAmount) < 0)', $html);
        $this->assertStringContainsString('const change = toSen(received - totalAmount);', $html);
    }

    public function test_new_shift_dashboard_still_shows_qr_and_every_payment_method(): void
    {
        $this->travelTo(Carbon::parse('2026-12-12 12:00'));
        \App\Models\PaymentMethod::create(['payment_method_name' => 'Cash']);
        \App\Models\PaymentMethod::create(['payment_method_name' => 'QR']);
        $company = $this->makeCompany($this->makeBranch(), 'A', 'shopa.test');
        $staff = $this->makeUser(5, $company, ['shift' => 'AM']);
        \App\Models\ShiftClosing::openOrStart($staff, $company);   // fresh shift, no sales yet

        $res = $this->actingAs($staff)->get('http://shopa.test/home')->assertOk();
        $cards = $res->viewData('paymentCards')->pluck('amount', 'name')->all();
        $this->assertSame(['Cash' => 0.0, 'QR' => 0.0], $cards);
        $res->assertSee('By payment method')->assertSee('QR');
    }
}
