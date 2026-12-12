<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\PaymentMethod;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\BuildsPosData;
use Tests\TestCase;

/** The counter's busiest steps stay light: few queries, and one activity line per sale. */
class CounterSpeedTest extends TestCase
{
    use RefreshDatabase, BuildsPosData;

    public function test_add_item_and_checkout_stay_light(): void
    {
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        PaymentMethod::create(['payment_method_name' => 'Cash']);
        $company = $this->makeCompany($this->makeBranch(), 'A', 'shopa.test');
        $beer = $this->makeProduct($company, 'Beer', 12.00);
        $this->stockBatch($beer, 50, 5.00);
        $staff = $this->makeUser(5, $company, ['shift' => 'AM']);
        $this->travelTo(Carbon::parse('2026-12-12 12:00'));
        $this->post('http://shopa.test/login', ['username' => $staff->username, 'password' => 'secret-test']);

        // adding an item to the cart
        DB::enableQueryLog();
        $this->postJson('http://shopa.test/cart/add', ['id' => $beer->id])->assertOk();
        $addQueries = count(DB::getQueryLog());
        $this->postJson('http://shopa.test/cart/add', ['id' => $beer->id])->assertOk();

        // checkout
        ActivityLog::query()->delete();
        DB::flushQueryLog();
        $this->postJson('http://shopa.test/cart/placeorder', ['payment_method' => 'Cash', 'amount_received' => 24])
            ->assertOk()->assertJson(['status' => 'success']);
        $checkoutQueries = count(DB::getQueryLog());
        DB::disableQueryLog();

        fwrite(STDERR, "\n  add item: $addQueries queries, checkout: $checkoutQueries queries\n");
        $this->assertLessThan(30, $addQueries, 'adding an item stays light');
        $this->assertLessThan(80, $checkoutQueries, 'checkout stays light');

        // the sale is logged once (as the Order), not once per item / running total
        $this->assertSame(['Order'], ActivityLog::pluck('subject_type')->unique()->values()->all());
        $this->assertSame(1, ActivityLog::count());
    }
}
