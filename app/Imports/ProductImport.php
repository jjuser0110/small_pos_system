<?php

namespace App\Imports;

use App\Models\Category;
use App\Models\Company;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\Uom;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * Item import for one company. Each row adds an item, or updates the existing one with
 * the same barcode (or the same name when the row has no barcode) - importing the same
 * file twice never makes duplicates. Bad rows are skipped and reported, good rows still go in.
 */
class ProductImport implements ToCollection, WithHeadingRow, SkipsEmptyRows, WithMultipleSheets
{
    public int $created = 0;
    public int $updated = 0;
    /** @var array<int, string> "Row 5: reason" */
    public array $skipped = [];

    public function __construct(private Company $company)
    {
    }

    /**
     * Only the first sheet ("Items") holds items. The template's "How to use" sheet
     * and its hidden drop-down lists must never be read as rows.
     */
    public function sheets(): array
    {
        return [0 => $this];
    }

    public function collection(Collection $rows)
    {
        foreach ($rows as $i => $row) {
            $line = $i + 2;   // row 1 is the heading
            $row = collect($row)->map(fn ($v) => is_string($v) ? trim($v) : $v);
            if ($row->every(fn ($v) => $v === null || $v === '')) {
                continue;
            }

            // accept the old template's headings too
            $name = (string) ($row['item_name'] ?? $row['product_name'] ?? '');
            $categoryRaw = (string) ($row['category'] ?? '');
            $uomRaw = (string) ($row['uom'] ?? '');
            $priceRaw = $row['selling_price'] ?? null;
            $status = strtolower((string) ($row['status'] ?? ''));
            $barcode = $this->barcode($row['barcode'] ?? null);

            $missing = array_keys(array_filter([
                'Item Name' => $name === '', 'Category' => $categoryRaw === '', 'UOM' => $uomRaw === '',
                'Selling Price' => $priceRaw === null || $priceRaw === '',
            ]));
            if ($missing) {
                $this->skip($line, $name, 'missing ' . implode(', ', $missing));
                continue;
            }
            $price = is_numeric(str_replace(['RM', 'rm', ',', ' '], '', (string) $priceRaw)) ? (float) str_replace(['RM', 'rm', ',', ' '], '', (string) $priceRaw) : null;
            if ($price === null || $price < 0) {
                $this->skip($line, $name, 'selling price "' . $priceRaw . '" is not a valid amount');
                continue;
            }
            if ($status !== '' && !in_array($status, ['active', 'inactive'], true)) {
                $this->skip($line, $name, 'status must be Active or Inactive');
                continue;
            }
            if (mb_strlen($name) > 255 || mb_strlen((string) $barcode) > 100) {
                $this->skip($line, $name, 'item name or barcode is too long');
                continue;
            }

            // the existing item: same barcode first, else same name (so a barcode can be added to an item)
            $item = ($barcode !== null ? Product::where('company_id', $this->company->id)->where('barcode', $barcode)->first() : null)
                ?? Product::where('company_id', $this->company->id)->whereRaw('LOWER(product_name) = ?', [mb_strtolower($name)])->first();

            // a barcode belongs to one item / sell option only, or scanning picks the wrong one
            if ($barcode !== null) {
                $usedByUnit = ProductUnit::where('barcode', $barcode)
                    ->whereHas('product', fn ($q) => $q->where('company_id', $this->company->id)
                        ->when($item, fn ($q) => $q->where('id', '!=', $item->id)))
                    ->with('product:id,product_name')->first();
                if ($usedByUnit) {
                    $this->skip($line, $name, "barcode $barcode is used by sell option {$usedByUnit->product->product_name} - {$usedByUnit->name}");
                    continue;
                }
            }

            $category = $this->category($categoryRaw);
            $uom = $this->uom($uomRaw);

            $data = [
                'category_id'   => $category->id,
                'product_name'  => $name,
                'uom'           => $uom->id,
                'selling_price' => round($price, 2),
            ];
            // an empty barcode cell never wipes an item's barcode
            if ($barcode !== null) {
                $data['barcode'] = $barcode;
            }
            if ($status !== '') {
                $data['is_active'] = $status === 'active' ? 1 : 0;
            }

            if ($item) {
                $item->update($data);
                $this->updated++;
            } else {
                Product::create($data + [
                    'branch_id'      => $this->company->branch_id,
                    'company_id'     => $this->company->id,
                    'is_active'      => $data['is_active'] ?? 1,
                    'stock_quantity' => 0,
                    'initial'        => 0,
                ]);
                $this->created++;
            }
        }
    }

    /** Excel turns long numbers into floats (9.55600123E+12): bring them back to the digits. */
    private function barcode($value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_float($value) || is_int($value)) {
            $value = number_format((float) $value, 0, '.', '');
        }
        $value = trim((string) $value);
        return $value === '' ? null : $value;
    }

    /** "Drinks" or the old "Drinks (Company A)": this company's category, created if new. */
    private function category(string $raw): Category
    {
        $name = preg_match('/^(.*)\s\((.*)\)$/', $raw, $m) ? trim($m[1]) : $raw;
        return Category::where('company_id', $this->company->id)->whereRaw('LOWER(category_name) = ?', [mb_strtolower($name)])->first()
            ?? Category::create(['category_name' => $name, 'company_id' => $this->company->id, 'branch_id' => $this->company->branch_id]);
    }

    /** The branch's unit (by name or short unit) or a shared one; created for the branch if new. */
    private function uom(string $raw): Uom
    {
        $low = mb_strtolower($raw);
        return Uom::forBranch($this->company->branch_id)
                ->where(fn ($q) => $q->whereRaw('LOWER(uom_name) = ?', [$low])->orWhereRaw('LOWER(uom_unit) = ?', [$low]))
                ->orderByDesc('branch_id')->first()
            ?? Uom::create(['uom_name' => $raw, 'uom_unit' => $low, 'branch_id' => $this->company->branch_id]);
    }

    private function skip(int $line, string $name, string $reason): void
    {
        $this->skipped[] = "Row $line" . ($name !== '' ? " ($name)" : '') . ": $reason";
    }
}
