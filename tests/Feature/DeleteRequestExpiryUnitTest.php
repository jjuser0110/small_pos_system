<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Product;
use App\Models\Uom;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsPosData;
use Tests\TestCase;

/** Item delete requests, expiry date rights, unit labels, Back buttons and the stock entry search. */
class DeleteRequestExpiryUnitTest extends TestCase
{
    use RefreshDatabase, BuildsPosData;

    private Company $a;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        $this->a = $this->makeCompany($this->makeBranch(), 'A');
    }

    public function test_branch_manager_delete_waits_for_superadmin_approval(): void
    {
        $item = $this->makeProduct($this->a, 'Wrong Item');
        $manager = $this->makeUser(3, $this->a);

        $this->actingAs($manager)->get(route('product.destroy', $item) . '?reason=typo')->assertSessionHasNoErrors();
        $item->refresh();
        $this->assertFalse($item->trashed(), 'not deleted yet');
        $this->assertNotNull($item->delete_requested_at);
        $this->assertSame('typo', $item->delete_reason);

        // the manager cannot approve; the superadmin sees it waiting and approves
        $this->actingAs($manager)->post(route('product.approveDelete', $item))->assertForbidden();
        $boss = $this->makeUser(1);
        $this->actingAs($boss)->get(route('product.index', ['status' => 'pending']))->assertSee('Wrong Item')->assertSee('Approve delete');
        $this->actingAs($boss)->get('/notifications')->assertJsonFragment(['key' => 'item_deletes']);

        $this->actingAs($boss)->post(route('product.approveDelete', $item))->assertSessionHasNoErrors();
        $this->assertTrue($item->fresh()->trashed());
    }

    public function test_superadmin_can_reject_and_the_item_stays(): void
    {
        $item = $this->makeProduct($this->a, 'Keep Me');
        $this->actingAs($this->makeUser(2))->get(route('product.destroy', $item));
        $this->assertNotNull($item->fresh()->delete_requested_at, 'admin also only requests');

        $this->actingAs($this->makeUser(1))->post(route('product.rejectDelete', $item));
        $item->refresh();
        $this->assertFalse($item->trashed());
        $this->assertNull($item->delete_requested_at);
    }

    public function test_item_in_use_cannot_even_be_requested(): void
    {
        $item = $this->makeProduct($this->a, 'Stocked');
        $this->stockBatch($item, 5, 1.0);
        $this->actingAs($this->makeUser(3, $this->a))->get(route('product.destroy', $item))->assertSessionHasErrors();
        $this->assertNull($item->fresh()->delete_requested_at);
    }

    public function test_only_superadmin_changes_expiry_on_a_completed_entry(): void
    {
        $row = $this->stockBatch($this->makeProduct($this->a, 'Milk'), 5, 1.0);
        $manager = $this->makeUser(3, $this->a);

        $this->actingAs($manager)->postJson(route('batch.updateExpiry', $row), ['expiry_date' => '2027-01-01'])->assertForbidden();
        $this->actingAs($manager)->get(route('batch.edit', $row->batch_id))->assertOk()->assertDontSee('class="form-control js-expiry-done"', false);

        $boss = $this->makeUser(1);
        $this->actingAs($boss)->get(route('batch.edit', $row->batch_id))->assertSee('class="form-control js-expiry-done"', false);
        $this->actingAs($boss)->postJson(route('batch.updateExpiry', $row), ['expiry_date' => '2027-01-01'])->assertOk();
        $this->assertSame('2027-01-01', substr($row->fresh()->expiry_date, 0, 10));
    }

    public function test_a_numeric_unit_name_shows_the_full_uom_name_and_cannot_be_saved(): void
    {
        $uom = Uom::create(['uom_name' => 'Bottle', 'uom_unit' => '1']);
        $this->assertSame('Bottle', $uom->label);
        $this->assertSame('btl', Uom::create(['uom_name' => 'Bottle', 'uom_unit' => 'btl'])->label);

        $this->actingAs($this->makeUser(1))->post(route('uom.store'), ['uom_name' => 'Can', 'uom_unit' => '1'])
            ->assertSessionHasErrors('uom_unit');
    }

    public function test_forms_have_back_buttons_and_stock_entry_has_a_search_box(): void
    {
        $boss = $this->makeUser(1);
        foreach (['product.create', 'category.create', 'supplier.create', 'uom.create', 'batch.create'] as $route) {
            $this->actingAs($boss)->get(route($route))->assertOk()->assertSee('js-back-btn', false);
        }
        $row = $this->stockBatch($this->makeProduct($this->a, 'Tea'), 2, 1.0);
        $this->actingAs($boss)->get(route('batch.edit', $row->batch_id))->assertSee('id="findRow"', false);
    }
}
