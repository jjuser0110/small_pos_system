<?php

namespace Tests\Feature;

use App\Exports\ProductTemplateExport;
use App\Imports\ProductImport;
use App\Models\Category;
use App\Models\Company;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\Support\BuildsPosData;
use Tests\TestCase;

/** Item template download and import: per company, add or update, report skipped rows. */
class ItemImportTest extends TestCase
{
    use RefreshDatabase, BuildsPosData;

    private Company $a;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        $this->a = $this->makeCompany($this->makeBranch(), 'A');
    }

    /** Write rows under the template headings into a real .xlsx upload. */
    private function xlsx(array $rows): UploadedFile
    {
        $book = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $book->getActiveSheet();
        $sheet->fromArray([ProductTemplateExport::HEADINGS], null, 'A1');
        foreach ($rows as $i => $r) {
            foreach (array_values($r) as $c => $v) {
                $cell = chr(65 + $c) . ($i + 2);
                $c === 2 && is_string($v)
                    ? $sheet->setCellValueExplicit($cell, $v, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING)
                    : $sheet->setCellValue($cell, $v);
            }
        }
        $path = tempnam(sys_get_temp_dir(), 'imp') . '.xlsx';
        IOFactory::createWriter($book, 'Xlsx')->save($path);
        return new UploadedFile($path, 'items.xlsx', null, null, true);
    }

    public function test_template_is_for_one_company_without_product_code(): void
    {
        Category::create(['category_name' => 'Drinks', 'company_id' => $this->a->id, 'branch_id' => $this->a->branch_id]);
        $other = $this->makeCompany($this->makeBranch('Far'), 'F');
        Category::create(['category_name' => 'Secret', 'company_id' => $other->id, 'branch_id' => $other->branch_id]);
        $this->makeProduct($this->a, 'Old Cola', 2.5);

        $res = $this->actingAs($this->makeUser(1))->get(route('product.downloadTemplate', ['company_id' => $this->a->id, 'with_items' => 1]))->assertOk();
        $path = tempnam(sys_get_temp_dir(), 'tpl') . '.xlsx';
        file_put_contents($path, $res->streamedContent());
        $book = IOFactory::load($path);

        $items = $book->getSheetByName('Items');
        $this->assertSame(ProductTemplateExport::HEADINGS, $items->rangeToArray('A1:F1')[0]);
        $this->assertNotContains('Product Code', $items->rangeToArray('A1:F1')[0]);
        $this->assertSame('Old Cola', $items->getCell('B2')->getValue(), 'current items are listed');
        $lists = $book->getSheetByName('lists');
        $this->assertSame('Drinks', $lists->getCell('A1')->getValue());
        $this->assertNotContains('Secret', array_column($lists->rangeToArray('A1:A5'), 0), 'other companies are not offered');
        $this->assertNotNull($book->getSheetByName('How to use'));
    }

    public function test_import_adds_then_updates_without_duplicates_and_reports_bad_rows(): void
    {
        $boss = $this->makeUser(1);
        $rows = [
            ['Drinks', 'Tiger Beer', '9556001234567', 'Tin', 6.5, 'Active'],
            ['Snacks', 'Mamee', '', 'Pack', '1.20', ''],
            ['Drinks', 'No Price', '', 'Tin', '', ''],
            ['Drinks', 'Bad Price', '', 'Tin', 'abc', ''],
        ];
        $this->actingAs($boss)->post(route('product.import'), ['company_id' => $this->a->id, 'file' => $this->xlsx($rows)])
            ->assertSessionHas('success', fn ($m) => str_contains($m, '2 added, 0 updated, 2 skipped'))
            ->assertSessionHasErrors();

        $tiger = Product::where('product_name', 'Tiger Beer')->first();
        $this->assertSame('9556001234567', $tiger->barcode, 'long barcode kept exactly');
        $this->assertSame($this->a->branch_id, $tiger->branch_id, 'branch comes from the company');
        $this->assertTrue(Category::where('company_id', $this->a->id)->where('category_name', 'Snacks')->exists());

        // same file again with new prices: updated, not duplicated; empty barcode keeps the old one
        $rows[0][4] = 7.0;
        $rows[0][1] = 'Tiger Beer Can';   // renamed, found by barcode
        $this->actingAs($boss)->post(route('product.import'), ['company_id' => $this->a->id, 'file' => $this->xlsx(array_slice($rows, 0, 2))])
            ->assertSessionHas('success', fn ($m) => str_contains($m, '0 added, 2 updated, 0 skipped'));
        $this->assertSame(2, Product::where('company_id', $this->a->id)->count());
        $this->assertEquals(7.0, $tiger->fresh()->selling_price);
        $this->assertSame('Tiger Beer Can', $tiger->fresh()->product_name);
    }

    /** The real downloaded template (Items + How to use + hidden lists) uploaded straight back. */
    public function test_downloaded_template_round_trip_only_reads_the_items_sheet(): void
    {
        $boss = $this->makeUser(1);
        Category::create(['category_name' => 'Drinks', 'company_id' => $this->a->id, 'branch_id' => $this->a->branch_id]);
        Category::create(['category_name' => 'Snacks', 'company_id' => $this->a->id, 'branch_id' => $this->a->branch_id]);
        $this->makeProduct($this->a, 'Old Cola', 2.5);

        $res = $this->actingAs($boss)->get(route('product.downloadTemplate', ['company_id' => $this->a->id, 'with_items' => 1]))->assertOk();
        $path = tempnam(sys_get_temp_dir(), 'tpl') . '.xlsx';
        file_put_contents($path, $res->streamedContent());

        // change a price and add a new item in the downloaded file, like a user would
        $book = IOFactory::load($path);
        $items = $book->getSheetByName('Items');
        $items->setCellValue('E2', 3.2);
        $items->fromArray(['Snacks', 'Mamee', null, 'Bottle', 1.2, 'Active'], null, 'A3');
        IOFactory::createWriter($book, 'Xlsx')->save($path);

        $this->actingAs($boss)->post(route('product.import'), [
            'company_id' => $this->a->id, 'file' => new UploadedFile($path, 'items.xlsx', null, null, true),
        ])->assertSessionHas('success', fn ($m) => str_contains($m, '1 added, 1 updated, 0 skipped'))
          ->assertSessionHasNoErrors();

        $this->assertSame(['Mamee', 'Old Cola'], Product::where('company_id', $this->a->id)->orderBy('product_name')->pluck('product_name')->all(),
            'no items made from the "How to use" example or the hidden lists');
        $this->assertEquals(3.2, Product::where('product_name', 'Old Cola')->value('selling_price'));
    }

    public function test_branch_manager_cannot_import_into_another_branch(): void
    {
        $far = $this->makeCompany($this->makeBranch('Far'), 'F');
        $this->actingAs($this->makeUser(3, $this->a))
            ->post(route('product.import'), ['company_id' => $far->id, 'file' => $this->xlsx([['Drinks', 'X', '', 'Tin', 1, '']])])
            ->assertForbidden();
        $this->assertSame(0, Product::count());
    }
}
