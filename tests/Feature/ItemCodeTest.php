<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsPosData;
use Tests\TestCase;

/** Each company numbers its items 1, 2, 3 ...; the counter finds items by name, code or barcode. */
class ItemCodeTest extends TestCase
{
    use RefreshDatabase, BuildsPosData;

    public function test_each_company_numbers_its_items_from_one(): void
    {
        $a = $this->makeCompany($this->makeBranch(), 'A');
        $b = $this->makeCompany($this->makeBranch('Miri'), 'B');

        $a1 = $this->makeProduct($a, 'Cola');
        $a2 = $this->makeProduct($a, 'Tea');
        $b1 = $this->makeProduct($b, 'Beer');
        $this->assertSame([1, 2, 1], [$a1->item_code, $a2->item_code, $b1->item_code]);

        // a deleted item keeps its number: the next one is 3, never 2 again
        $a2->delete();
        $this->assertSame(3, $this->makeProduct($a, 'Milo')->item_code);

        // moving an item to another company gives it that company's next number
        $a1->update(['company_id' => $b->id]);
        $this->assertSame(2, $a1->fresh()->item_code);
    }

    public function test_item_list_and_form_show_the_code(): void
    {
        $a = $this->makeCompany($this->makeBranch(), 'A');
        $item = $this->makeProduct($a, 'Cola');
        $boss = $this->makeUser(1);

        $this->actingAs($boss)->get(route('product.index'))->assertOk()->assertSee('Item Code');
        $this->actingAs($boss)->get(route('product.edit', $item))->assertOk()->assertSee('id="item_code"', false)->assertSee('value="1"', false);
    }

    public function test_counter_searches_name_code_and_barcode(): void
    {
        $a = $this->makeCompany($this->makeBranch(), 'A');
        $this->makeProduct($a, 'Cola')->update(['barcode' => '9556001']);
        $tea = $this->makeProduct($a, 'Tea');

        $res = $this->actingAs($this->makeUser(1))->get(route('counter'))->assertOk();
        $tiles = collect($res->viewData('sellables'));
        $this->assertSame(2, $tiles->firstWhere('name', 'Tea')['code']);
        $res->assertSee('function findByCode', false)
            ->assertSee("String(s.code).startsWith(term)", false)
            ->assertSee('findByBarcode(term) || findByCode(term)', false);
    }
}
