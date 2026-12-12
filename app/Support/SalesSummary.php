<?php

namespace App\Support;

use App\Models\Expense;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Refund;
use App\Models\RefundItem;
use App\Models\StaffBorrow;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Overall sales figures per branch or per company for a date range, counted by
 * calendar day like the Home page:
 *   orders / items / sales  - orders made in the range (voided ones left out)
 *   refunds                 - refunds approved in the range
 *   advances / expenses     - approved in the range
 *   net                     - sales - refunds - advances - expenses (cash that should be there)
 * $scope narrows every query the same way (e.g. branch manager -> own branch, top bar company).
 */
class SalesSummary
{
    /**
     * @param 'branch_id'|'company_id' $groupBy
     * @return array{rows: Collection, total: object}
     */
    public static function build(Carbon $from, Carbon $to, string $groupBy, callable $scope): array
    {
        $range = [$from->copy()->startOfDay(), $to->copy()->endOfDay()];

        $orders = $scope(Order::query())
            ->whereBetween('created_at', $range)
            ->where('status', '!=', 'Voided')
            ->selectRaw("$groupBy as gid, COUNT(*) as orders, SUM(total_item) as items, SUM(final_total) as sales")
            ->groupBy($groupBy)->get()->keyBy('gid');

        $refunds = $scope(Refund::query())
            ->where('status', 'approved')->whereBetween('status_at', $range)
            ->selectRaw("$groupBy as gid, SUM(amount) as amount")
            ->groupBy($groupBy)->get()->keyBy('gid');

        // quantity given back, to take off "items sold"
        $refundQty = RefundItem::query()
            ->join('refunds', 'refunds.id', '=', 'refund_items.refund_id')
            ->whereIn('refund_items.refund_id', $scope(Refund::query())
                ->where('status', 'approved')->whereBetween('status_at', $range)->select('id'))
            ->selectRaw("refunds.$groupBy as gid, SUM(refund_items.quantity) as qty")
            ->groupBy("refunds.$groupBy")->get()->keyBy('gid');

        $advances = $scope(StaffBorrow::query())
            ->where('status', 'approved')->whereBetween('status_at', $range)
            ->selectRaw("$groupBy as gid, SUM(amount) as amount")
            ->groupBy($groupBy)->get()->keyBy('gid');

        $expenses = $scope(Expense::query())
            ->where('status', 'approved')->whereBetween('status_at', $range)
            ->selectRaw("$groupBy as gid, SUM(amount) as amount")
            ->groupBy($groupBy)->get()->keyBy('gid');

        $ids = collect([$orders, $refunds, $advances, $expenses])->flatMap->keys()->unique()->filter(fn ($id) => $id !== null);

        $rows = $ids->map(function ($id) use ($orders, $refunds, $refundQty, $advances, $expenses) {
            $sales = (float) ($orders[$id]->sales ?? 0);
            $refund = (float) ($refunds[$id]->amount ?? 0);
            $advance = (float) ($advances[$id]->amount ?? 0);
            $expense = (float) ($expenses[$id]->amount ?? 0);
            return (object) [
                'id'        => (int) $id,
                'orders'    => (int) ($orders[$id]->orders ?? 0),
                'items'     => max(0, (float) ($orders[$id]->items ?? 0) - (float) ($refundQty[$id]->qty ?? 0)),
                'sales'     => round($sales, 2),
                'refunds'   => round($refund, 2),
                'net_sales' => round($sales - $refund, 2),
                'advances'  => round($advance, 2),
                'expenses'  => round($expense, 2),
                'net'       => round($sales - $refund - $advance - $expense, 2),
            ];
        })->values();

        $total = (object) [
            'orders'    => $rows->sum('orders'),
            'items'     => $rows->sum('items'),
            'sales'     => round($rows->sum('sales'), 2),
            'refunds'   => round($rows->sum('refunds'), 2),
            'net_sales' => round($rows->sum('net_sales'), 2),
            'advances'  => round($rows->sum('advances'), 2),
            'expenses'  => round($rows->sum('expenses'), 2),
            'net'       => round($rows->sum('net'), 2),
        ];

        return ['rows' => $rows, 'total' => $total];
    }

    /**
     * One company's items for the range: quantity sold, sales, refunds and what is left,
     * one row per item and selling unit (e.g. "Cola" and "Cola - Carton").
     */
    public static function items(int $companyId, Carbon $from, Carbon $to): Collection
    {
        $range = [$from->copy()->startOfDay(), $to->copy()->endOfDay()];

        $sold = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.company_id', $companyId)
            ->whereBetween('orders.created_at', $range)
            ->where('orders.status', '!=', 'Voided')
            ->whereNull('orders.deleted_at')
            ->selectRaw('order_items.product_id, order_items.unit_name,
                SUM(order_items.quantity) as qty, SUM(order_items.total_price) as sales,
                SUM(order_items.quantity * COALESCE(order_items.base_qty, 1)) as base_qty, COUNT(DISTINCT orders.id) as orders')
            ->groupBy('order_items.product_id', 'order_items.unit_name')
            ->get();

        $refunded = RefundItem::query()
            ->join('refunds', 'refunds.id', '=', 'refund_items.refund_id')
            ->join('order_items', 'order_items.id', '=', 'refund_items.order_item_id')
            ->where('refunds.company_id', $companyId)
            ->where('refunds.status', 'approved')
            ->whereBetween('refunds.status_at', $range)
            ->selectRaw('order_items.product_id, order_items.unit_name, SUM(refund_items.quantity) as qty, SUM(refund_items.amount) as amount')
            ->groupBy('order_items.product_id', 'order_items.unit_name')
            ->get()
            ->keyBy(fn ($r) => $r->product_id . '|' . $r->unit_name);

        $names = \App\Models\Product::withTrashed()->with('uom_dt')
            ->whereIn('id', $sold->pluck('product_id')->merge($refunded->pluck('product_id'))->unique())
            ->get()->keyBy('id');

        $keys = $sold->map(fn ($r) => $r->product_id . '|' . $r->unit_name)->merge($refunded->keys())->unique();
        $soldByKey = $sold->keyBy(fn ($r) => $r->product_id . '|' . $r->unit_name);

        return $keys->map(function ($key) use ($soldByKey, $refunded, $names) {
            [$productId, $unit] = explode('|', $key, 2);
            $s = $soldByKey[$key] ?? null;
            $r = $refunded[$key] ?? null;
            $product = $names[(int) $productId] ?? null;
            $sales = (float) ($s->sales ?? 0);
            $refund = (float) ($r->amount ?? 0);
            return (object) [
                'product_id' => (int) $productId,
                'name'       => ($product->product_name ?? ('#' . $productId)) . ($unit !== '' ? ' - ' . $unit : ''),
                'unit'       => $unit !== '' ? $unit : ($product->uom_dt->uom_unit ?? ''),
                'barcode'    => $product->barcode ?? '',
                'orders'     => (int) ($s->orders ?? 0),
                'qty'        => (float) ($s->qty ?? 0),
                'refund_qty' => (float) ($r->qty ?? 0),
                'sales'      => round($sales, 2),
                'refunds'    => round($refund, 2),
                'net'        => round($sales - $refund, 2),
            ];
        })->sortByDesc('net')->values();
    }
}
