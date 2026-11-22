<?php

namespace Tests\Feature;

use App\Imports\StockImport;
use App\Models\Batch;
use App\Models\BatchItem;
use App\Models\ProductUnit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsPosData;
use Tests\TestCase;

/** Each item is on a stock entry once; adding it again changes that row. */
class StockEntryNoDuplicateTest extends TestCase
{
    use RefreshDatabase, BuildsPosData;

    public function test_adding_an_item_again_never_makes_a_second_row(): void
    {
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        $company = $this->makeCompany($this->makeBranch(), 'A');
        $cola = $this->makeProduct($company, 'Cola');
        $carton = ProductUnit::create(['product_id' => $cola->id, 'name' => 'Carton', 'base_qty' => 24, 'price' => 50, 'is_active' => true]);
        $batch = Batch::create(['branch_id' => $company->branch_id, 'company_id' => $company->id, 'batch_no' => 'S1', 'batch_date' => now()->toDateString()]);
        $boss = $this->makeUser(1);

        $this->actingAs($boss)->postJson(route('batch.addBatchItem', $batch), ['product_id' => $cola->id])->assertOk();
        $this->actingAs($boss)->postJson(route('batch.addBatchItem', $batch), ['product_id' => $cola->id])->assertOk();
        // the same item by another unit goes to the same row and changes nothing
        $this->actingAs($boss)->postJson(route('batch.addBatchItem', $batch), ['product_id' => $cola->id, 'unit_id' => $carton->id])
            ->assertOk()->assertJsonFragment(['message' => 'Cola is already in this stock entry. Change its quantity there.']);

        $this->assertSame(1, BatchItem::where('batch_id', $batch->id)->count());
        $this->assertEquals(2, BatchItem::where('batch_id', $batch->id)->first()->quantity);
    }

    public function test_excel_import_adds_to_the_existing_row(): void
    {
        $company = $this->makeCompany($this->makeBranch(), 'A');
        $tea = $this->makeProduct($company, 'Tea');
        $batch = Batch::create(['branch_id' => $company->branch_id, 'company_id' => $company->id, 'batch_no' => 'S2', 'batch_date' => now()->toDateString()]);

        (new StockImport($batch))->collection(collect([
            ['product' => 'Tea', 'barcode' => null, 'quantity' => 10, 'single_cost' => 2],
            ['product' => 'Tea', 'barcode' => null, 'quantity' => 5, 'single_cost' => 3.5],
        ]));

        $rows = BatchItem::where('batch_id', $batch->id)->get();
        $this->assertCount(1, $rows);
        $this->assertEquals(15, $rows[0]->quantity);
        $this->assertEquals(37.5, $rows[0]->total_cost);
        $this->assertEquals(2.5, $rows[0]->cost_per_unit);
    }
}
