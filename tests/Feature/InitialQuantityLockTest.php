<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\StockLog;
use App\Models\Uom;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsPosData;
use Tests\TestCase;

/** Initial Quantity is set once when the item is created; editing the item never changes stock. */
class InitialQuantityLockTest extends TestCase
{
    use RefreshDatabase, BuildsPosData;

    public function test_initial_quantity_is_set_on_create_and_locked_on_edit(): void
    {
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        $company = $this->makeCompany($this->makeBranch(), 'A');
        $category = \App\Models\Category::create(['category_name' => 'Drinks', 'company_id' => $company->id, 'branch_id' => $company->branch_id]);
        $uom = Uom::create(['uom_name' => 'Tin', 'uom_unit' => 'tin']);
        $manager = $this->makeUser(3, $company);
        $form = ['category_id' => $category->id, 'product_name' => 'Tiger', 'uom' => $uom->id, 'selling_price' => 6];

        // first time: the stock you already have
        $this->actingAs($manager)->post(route('product.store'), $form + ['initial' => 10])->assertSessionHasNoErrors();
        $item = Product::where('product_name', 'Tiger')->first();
        $this->assertEquals(10, $item->stock_quantity);
        $this->assertEquals(10, $item->initial);

        // editing (even sending a new initial by hand) changes nothing about stock
        $this->actingAs($manager)->get(route('product.edit', $item))->assertOk()
            ->assertDontSee('name="initial"', false)->assertSee('Only set when the item is created.');
        $this->actingAs($manager)->post(route('product.update', $item), array_merge($form, ['initial' => 50, 'stock_quantity' => 99, 'selling_price' => 7]))
            ->assertSessionHasNoErrors();
        $item->refresh();
        $this->assertEquals(10, $item->stock_quantity);
        $this->assertEquals(10, $item->initial);
        $this->assertEquals(7, $item->selling_price, 'other fields still save');
        $this->assertSame(0, StockLog::where('description', 'Adjust Initial')->count());

        // no negative starting stock
        $this->actingAs($manager)->post(route('product.store'), array_merge($form, ['product_name' => 'Bad', 'initial' => -5]))->assertSessionHasErrors('initial');
    }
}
