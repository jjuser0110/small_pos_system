<?php

namespace App\Exports;

use App\Models\Category;
use App\Models\Company;
use App\Models\Product;
use App\Models\Uom;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Comment;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Conditional;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Excel template for adding / updating items of ONE company.
 * Sheet "Items": the rows to import (optionally pre-filled with the company's current items,
 * so prices can be changed in bulk). Sheet "How to use": the rules and an example.
 * Drop-downs only offer this company's categories and its branch's units.
 */
class ProductTemplateExport implements WithEvents, WithTitle
{
    public const HEADINGS = ['Category', 'Item Name', 'Barcode', 'UOM', 'Selling Price', 'Status'];
    private const ROWS = 1000;   // rows with drop-downs and checks

    public function __construct(private Company $company, private bool $withItems = false)
    {
    }

    public function title(): string
    {
        return 'Items';
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $book = $sheet->getParent();

                $categories = Category::where('company_id', $this->company->id)->orderBy('category_name')->pluck('category_name')->unique()->values()->all();
                $uoms = Uom::forBranch($this->company->branch_id)->orderBy('uom_name')->pluck('uom_name')->unique()->values()->all();

                // ---- headings
                $sheet->fromArray([self::HEADINGS], null, 'A1');
                $sheet->getStyle('A1:F1')->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '16A34A']],
                    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                ]);
                $sheet->getRowDimension(1)->setRowHeight(24);
                $sheet->freezePane('A2');
                foreach (['A' => 26, 'B' => 36, 'C' => 20, 'D' => 14, 'E' => 15, 'F' => 12] as $col => $width) {
                    $sheet->getColumnDimension($col)->setWidth($width);
                }
                $notes = [
                    'A1' => 'Required. Pick from the list, or type a new category name (it will be created).',
                    'B1' => 'Required. If an item with the same barcode (or, without barcode, the same name) exists it is updated.',
                    'C1' => 'Optional. Kept as text so long barcodes stay exact.',
                    'D1' => 'Required. Pick from the list (unit of the base item, e.g. Tin).',
                    'E1' => 'Required. Selling price per base unit in RM, e.g. 3.50',
                    'F1' => 'Optional. Active or Inactive (empty = Active).',
                ];
                foreach ($notes as $cell => $text) {
                    $sheet->getComment($cell)->getText()->createTextRun($text);
                    $sheet->getComment($cell)->setWidth('220pt')->setHeight('60pt');
                }

                // barcodes as text (no 9.9E+12), prices with 2 decimals
                $sheet->getStyle('C2:C' . self::ROWS)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
                $sheet->getStyle('E2:E' . self::ROWS)->getNumberFormat()->setFormatCode('0.00');

                // ---- current items (to update in bulk)
                if ($this->withItems) {
                    $rows = Product::with(['category', 'uom_dt'])->where('company_id', $this->company->id)
                        ->orderBy('product_name')->get()
                        ->map(fn ($p) => [
                            $p->category->category_name ?? '',
                            $p->product_name,
                            (string) $p->barcode,
                            $p->uom_dt->uom_name ?? '',
                            (float) $p->selling_price,
                            $p->is_active ? 'Active' : 'Inactive',
                        ])->all();
                    foreach ($rows as $i => $r) {
                        $line = $i + 2;
                        $sheet->setCellValue("A$line", $r[0]);
                        $sheet->setCellValue("B$line", $r[1]);
                        $sheet->setCellValueExplicit("C$line", $r[2], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                        $sheet->setCellValue("D$line", $r[3]);
                        $sheet->setCellValue("E$line", $r[4]);
                        $sheet->setCellValue("F$line", $r[5]);
                    }
                }

                // ---- hidden lists for the drop-downs
                $lists = new Worksheet($book, 'lists');
                $book->addSheet($lists);
                $lists->fromArray(array_map(fn ($v) => [$v], $categories ?: ['']), null, 'A1');
                $lists->fromArray(array_map(fn ($v) => [$v], $uoms ?: ['']), null, 'B1');
                $lists->fromArray([['Active'], ['Inactive']], null, 'C1');
                $lists->setSheetState(Worksheet::SHEETSTATE_HIDDEN);

                // category: suggest from the list but allow a new name
                $this->dropdown($sheet, 'A', 'lists!$A$1:$A$' . max(1, count($categories)), false);
                $this->dropdown($sheet, 'D', 'lists!$B$1:$B$' . max(1, count($uoms)), true);
                $this->dropdown($sheet, 'F', 'lists!$C$1:$C$2', true);

                // price must be a number 0 or more
                $price = new DataValidation();
                $price->setType(DataValidation::TYPE_DECIMAL)->setOperator(DataValidation::OPERATOR_GREATERTHANOREQUAL)
                    ->setFormula1('0')->setAllowBlank(true)->setShowErrorMessage(true)
                    ->setErrorTitle('Selling price')->setError('Enter a price in RM, e.g. 3.50');
                $sheet->setDataValidation('E2:E' . self::ROWS, $price);

                // light red on a row that has a name but misses a required value
                $missing = new Conditional();
                $missing->setConditionType(Conditional::CONDITION_EXPRESSION)
                    ->setConditions(['AND($B2<>"",OR($A2="",$D2="",$E2=""))']);
                $missing->getStyle()->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FDE2E2');
                $sheet->getStyle('A2:F' . self::ROWS)->setConditionalStyles([$missing]);

                // ---- "How to use" sheet
                $help = new Worksheet($book, 'How to use');
                $book->addSheet($help, 1);
                $help->fromArray([
                    ['FsMart item import  -  ' . $this->company->company_name . ' (' . $this->company->company_code . ')'],
                    [''],
                    ['1.  Fill the "Items" sheet, one item per row. Do not change the headings.'],
                    ['2.  Required: Category, Item Name, UOM, Selling Price. Barcode and Status are optional.'],
                    ['3.  Same barcode (or same name when there is no barcode) as an existing item = that item is UPDATED, not added twice.'],
                    ['4.  A new category name is created for this company. A new UOM name is created for this branch.'],
                    ['5.  A barcode already used by another item of this company is refused for that row.'],
                    ['6.  Stock and cost are NOT imported here - add stock through Stock (stock entry).'],
                    ['7.  Upload on Item List > Import, choosing the same company. You get a summary of added, updated and skipped rows.'],
                    [''],
                    ['Example:'],
                    self::HEADINGS,
                    ['Drinks', 'Tiger Beer 330ml', '9556001234567', 'Tin', 6.50, 'Active'],
                    ['Snacks', 'Mamee Monster', '', 'Pack', 1.20, ''],
                ], null, 'A1');
                $help->getStyle('A1')->getFont()->setBold(true)->setSize(14)->getColor()->setRGB('15803D');
                $help->getStyle('A11')->getFont()->setBold(true);
                $help->getStyle('A12:F12')->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '16A34A']],
                ]);
                $help->getStyle('A12:F14')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('D1D5DB');
                $help->getColumnDimension('A')->setWidth(22);
                foreach (['B' => 30, 'C' => 18, 'D' => 10, 'E' => 14, 'F' => 10] as $col => $w) {
                    $help->getColumnDimension($col)->setWidth($w);
                }
                $help->getStyle('C13:C14')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
                $help->setCellValueExplicit('C13', '9556001234567', \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);

                $book->setActiveSheetIndex(0);
            },
        ];
    }

    private function dropdown(Worksheet $sheet, string $col, string $source, bool $strict): void
    {
        $v = new DataValidation();
        $v->setType(DataValidation::TYPE_LIST)
            ->setFormula1($source)
            ->setAllowBlank(true)
            ->setShowDropDown(true)
            ->setShowErrorMessage($strict)
            ->setErrorStyle(DataValidation::STYLE_STOP)
            ->setErrorTitle('Choose from the list')
            ->setError('Please pick a value from the drop-down list.');
        $sheet->setDataValidation($col . '2:' . $col . self::ROWS, $v);
    }
}
