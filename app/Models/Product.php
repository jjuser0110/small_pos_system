<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'branch_id',
        'company_id',
        'category_id',
        'product_name',
        'product_code',
        'item_code',
        'barcode',
        'selling_price',
        'margin',
        'uom',
        'initial',
        'stock_quantity',
        'is_active',
        'arrangement',
        'connected_product_id',
        'connected_product_quantity',
        'supplier_id',
    ];

    /**
     * Every new item gets its company's next item code (1, 2, 3 ...), counting deleted
     * items too so a code is never reused. Staff can type it at the counter.
     */
    protected static function booted(): void
    {
        static::creating(function (Product $product) {
            if ($product->item_code || !$product->company_id) {
                return;
            }
            $product->item_code = (int) \Illuminate\Support\Facades\DB::table('products')
                ->where('company_id', $product->company_id)
                ->lockForUpdate()
                ->max('item_code') + 1;
        });

        // moved to another company (its category changed company): take that company's next code
        static::updating(function (Product $product) {
            if ($product->isDirty('company_id') && $product->company_id) {
                $product->item_code = (int) \Illuminate\Support\Facades\DB::table('products')
                    ->where('company_id', $product->company_id)
                    ->lockForUpdate()
                    ->max('item_code') + 1;
            }
        });
    }

    public function branch()
    {
        return $this->belongsTo('App\Models\Branch')->withTrashed();
    }

    public function company()
    {
        return $this->belongsTo('App\Models\Company')->withTrashed();
    }

    public function category()
    {
        return $this->belongsTo('App\Models\Category')->withTrashed();
    }

    public function uom_dt()
    {
        return $this->belongsTo('App\Models\Uom','uom')->withTrashed();
    }

    public function stockLogs()
    {
        return $this->morphMany('App\Models\StockLog', 'content');
    }

    public function stock_logs()
    {
        return $this->hasMany('App\Models\StockLog');
    }

    public function connected_product()
    {
        return $this->belongsTo(Product::class, 'connected_product_id');
    }

    public function used_in_boxes()
    {
        return $this->hasMany(Product::class, 'connected_product_id');
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class)->withTrashed();
    }

    /** Sell options (Carton, bundle...), stock always counted in this item's base unit. */
    public function units()
    {
        return $this->hasMany(ProductUnit::class)->where('is_active', true)->orderBy('base_qty');
    }

    public function allUnits()
    {
        return $this->hasMany(ProductUnit::class)->orderBy('base_qty');
    }

    /**
     * Average cost per base unit of the stock on hand (completed stock entries,
     * weighted by what is left). With nothing left, the average of everything
     * ever received. Null when the item has no costed stock at all.
     */
    public function deleteRequester()
    {
        return $this->belongsTo(User::class, 'delete_requested_by')->withTrashed();
    }

    /** Item delete requests waiting for this user (the superadmin) to decide. */
    public static function pendingDeleteFor($user)
    {
        return self::query()->when((int) $user?->role_id !== 1, fn ($q) => $q->whereRaw('1 = 0'))
            ->whereNotNull('delete_requested_at');
    }

    public function averageCost(): ?float
    {
        $rows = BatchItem::where('product_id', $this->id)
            ->whereHas('batch', fn ($q) => $q->where('status', 'Completed'));

        $onHand = (clone $rows)->where('balance', '>', 0)
            ->selectRaw('SUM(balance * cost_per_unit) as cost, SUM(balance) as qty')->first();
        if ($onHand && (float) $onHand->qty > 0) {
            return round((float) $onHand->cost / (float) $onHand->qty, 4);
        }

        $all = $rows->selectRaw('SUM(total_cost) as cost, SUM(quantity) as qty')->first();
        return $all && (float) $all->qty > 0 ? round((float) $all->cost / (float) $all->qty, 4) : null;
    }
}
