<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Spatie\Browsershot\Browsershot;
use App\Models\User;
use App\Models\Package;
use App\Models\PackageInvoice;
use App\Models\BankAccount;
use App\Models\DailyReport;
use App\Models\Product;
use App\Models\Category;
use App\Models\PaymentMethod;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemProfit;
use App\Models\ReceiptSetting;
use App\Models\ShiftClosing;
use App\Models\StaffAttendance;
use Bouncer;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use DB;
use Mike42\Escpos\PrintConnectors\WindowsPrintConnector;
use Mike42\Escpos\Printer;

class HomeController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth');
    }


    public function index(Request $request)
    {
        $user = Auth::user();

        // superadmin / admin / manager: today's shifts in the picked company (or all in scope);
        // staff: their own open shift
        $overview = \App\Support\CompanyPick::available() ? $this->todayOverview($user) : null;
        $shift_data = $overview
            ? $overview['totals']
            : ShiftClosing::where('user_id',$user->id)->whereNull('closing_time')->first();

        // staff: today's check-in (login time, company logged in at, shift window)
        $attendance = $user->isStaff()
            ? StaffAttendance::where('user_id', $user->id)->where('work_date', StaffAttendance::workDateFor($user))->first()
            : null;

        // every payment method gets a card (RM 0.00 until used), so QR does not "disappear" on a new shift
        $methodTotals = collect($shift_data?->items ?? [])
            ->groupBy(fn ($i) => strtolower(trim((string) $i->payment_method)))
            ->map(fn ($rows) => $rows->sum('amount'));
        $paymentCards = PaymentMethod::orderBy('id')->pluck('payment_method_name')
            ->merge(collect($shift_data?->items ?? [])->pluck('payment_method'))   // a method used then removed still shows
            ->filter()->unique(fn ($m) => strtolower(trim($m)))
            ->map(fn ($m) => ['name' => $m, 'amount' => (float) ($methodTotals[strtolower(trim($m))] ?? 0)])
            ->values();

        return view('home', [
            'shift_data'     => $shift_data,
            'paymentCards'   => $paymentCards,
            'overview'       => $overview,
            'branchSummary'  => (int) $user->role_id === 1 ? $this->branchSummary($request) : null,
            'attendance'     => $attendance,
            'workingCompany' => $user->workingCompany(),
            'shiftWindow'    => $user->isStaff() ? $user->currentShiftWindow() : null,
            // managers and admins: expired / expiring soon stock
            'expiry'         => in_array($user->role_id, [1, 2, 3]) ? ExpiringStockController::counts() : null,
        ]);
    }

    /**
     * Today's figures for the user's scope and the company picked in the top bar,
     * counted from today's own records (00:00 - 23:59) rather than whole shifts:
     * a PM shift runs past midnight, so shift totals mix two calendar days.
     * Returned as an unsaved ShiftClosing so the Home cards read it the same way
     * as a single shift.
     */
    private function todayOverview($user): array
    {
        $today = Carbon::today()->toDateString();
        $range = [Carbon::today(), Carbon::today()->endOfDay()];

        // same scope on every query: branch manager -> own branch; picked company
        $scope = function ($query) use ($user) {
            if ($user->role_id == 3) {
                $query->where('branch_id', $user->branch_id);
            }
            return $this->applyCompanyPick($query);
        };

        // sales made today (voided orders don't count; refunded ones do, refunds are taken off below)
        $orders = $scope(Order::query())
            ->whereBetween('created_at', $range)
            ->where('status', '!=', 'Voided')
            ->get(['id', 'shift_closing_id', 'total_item', 'final_total', 'payment_method', 'created_at']);

        // refunds, advances and expenses approved today
        $refunds = $scope(\App\Models\Refund::query())
            ->with(['items:id,refund_id,quantity', 'order:id,payment_method'])
            ->where('status', 'approved')
            ->whereBetween('status_at', $range)
            ->get(['id', 'order_id', 'amount']);
        $advances = $scope(\App\Models\StaffBorrow::query())
            ->where('status', 'approved')
            ->whereBetween('status_at', $range)
            ->sum('amount');
        $expenses = $scope(\App\Models\Expense::query())
            ->where('status', 'approved')
            ->whereBetween('status_at', $range)
            ->sum('amount');

        $totals = new ShiftClosing([
            'work_date'          => $today,
            'total_order_count'  => $orders->count(),
            'total_item_count'   => max(0, $orders->sum('total_item') - $refunds->sum(fn ($r) => $r->items->sum('quantity'))),
            'total_order_amount' => round($orders->sum('final_total'), 2),
            'refund_amount'      => round($refunds->sum('amount'), 2),
            'advance_amount'     => round($advances, 2),
            'expense_amount'     => round($expenses, 2),
            'first_sale_time'    => optional($orders->min('created_at'))->toDateTimeString(),
        ]);

        // collected per payment method: today's sales less today's refunds on that method
        $methods = $orders->groupBy('payment_method')->map(fn ($rows) => $rows->sum('final_total'));
        foreach ($refunds as $r) {
            $m = $r->order->payment_method ?? null;
            $methods[$m] = ($methods[$m] ?? 0) - (float) $r->amount;
        }
        $totals->setRelation('items', $methods
            ->map(fn ($amount, $method) => (object) ['payment_method' => $method, 'amount' => round($amount, 2)])
            ->values());

        // shifts that sold today, plus today's shifts and any still open
        $shifts = $scope(ShiftClosing::query())
            ->where(fn ($q) => $q->where('work_date', $today)
                ->orWhereNull('closing_time')
                ->orWhereIn('id', $orders->pluck('shift_closing_id')->filter()->unique()))
            ->get(['id', 'closing_time']);

        $pickedId = \App\Support\CompanyPick::id();

        return [
            'date'        => $today,
            'company'     => $pickedId ? \App\Models\Company::find($pickedId) : null,
            'shift_count' => $shifts->count(),
            'open_count'  => $shifts->whereNull('closing_time')->count(),
            'totals'      => $totals,
        ];
    }

    /**
     * Superadmin: every branch's totals for a date range (default today), counted by
     * calendar day like the cards above. Follows the top bar company pick.
     */
    private function branchSummary(Request $request): array
    {
        $request->validate([
            'date_from' => 'nullable|date',
            'date_to'   => 'nullable|date|after_or_equal:date_from',
        ]);
        $from = $request->filled('date_from') ? Carbon::parse($request->date_from) : Carbon::today();
        $to = $request->filled('date_to') ? Carbon::parse($request->date_to) : Carbon::today();

        $summary = \App\Support\SalesSummary::build($from, $to, 'branch_id', fn ($q) => $this->applyCompanyPick($q));
        $branches = \App\Models\Branch::withTrashed()->whereIn('id', $summary['rows']->pluck('id'))->get()->keyBy('id');
        $summary['rows'] = $summary['rows']
            ->map(function ($row) use ($branches) {
                $row->branch = $branches[$row->id] ?? null;
                return $row;
            })
            ->sortBy(fn ($r) => $r->branch->branch_name ?? '')->values();

        return $summary + ['from' => $from, 'to' => $to];
    }

    public function change_password(Request $request){
        $user = Auth::user();

        $validator = Validator::make($request->all(), [
            'new_password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);


        if ($validator->fails()) {
            $message = "";
            foreach($validator->messages()->messages() as $m){
                foreach($m as $mm){
                    $message .=$mm.'\n';
                }
            }
            return redirect()->back()->withInfo($message);
        }

        $user->update([
            'password' => Hash::make($request->new_password),
        ]);

        return redirect()->route('home')->withSuccess('Password changed successfully.');
    }

    public function counter(Request $request)
    {
        $login_user = Auth::user();

        $categoryQuery = Category::query();
        $productQuery = Product::with(['category', 'uom_dt', 'units'])->where('is_active', 1);
        if ($login_user->role_id == 3) {
            $categoryQuery->where('branch_id', $login_user->branch_id);
            $productQuery->where('branch_id', $login_user->branch_id);
        }
        if ($login_user->role_id != 5) {
            $this->applyCompanyPick($categoryQuery);
            $this->applyCompanyPick($productQuery);
        } elseif ($login_user->role_id == 5) {
            $company = $login_user->workingCompany();
            $categoryQuery->where('company_id', $company?->id);
            $productQuery->where('company_id', $company?->id);
        }

        // arrangement first (blank arrangement last), then name
        $category = $categoryQuery->orderByRaw('arrangement IS NULL')->orderBy('arrangement')->orderBy('category_name')->get();
        $categoryOrder = $category->pluck('id')->flip();

        $products = $productQuery->orderByRaw('arrangement IS NULL')->orderBy('arrangement')->orderBy('product_name')->get()
            ->sortBy(fn ($p) => $categoryOrder[$p->category_id] ?? PHP_INT_MAX, SORT_REGULAR)
            ->values();

        return view('counter', [
            'category'  => $category,
            'sellables' => $this->sellables($products),
        ]);
    }

    /** One tile per thing the counter can sell: each item, and each of its sell options. */
    private function sellables($products): array
    {
        $tiles = [];
        foreach ($products as $p) {
            $stock = (float) $p->stock_quantity;
            $tiles[] = [
                'key'         => 'p' . $p->id,
                'product_id'  => $p->id,
                'unit_id'     => null,
                'category_id' => $p->category_id,
                'name'        => $p->product_name,
                'unit_label'  => $p->uom_dt->uom_name ?? null,
                'price'       => round((float) $p->selling_price, 2),
                'barcode'     => $p->barcode,
                'code'        => $p->item_code,
                'stock'       => $stock,
            ];
            foreach ($p->relationLoaded('units') ? $p->units : [] as $unit) {
                $tiles[] = [
                    'key'         => 'u' . $unit->id,
                    'product_id'  => $p->id,
                    'unit_id'     => $unit->id,
                    'category_id' => $p->category_id,
                    'name'        => $p->product_name,
                    'unit_label'  => $unit->name,
                    'price'       => round((float) $unit->price, 2),
                    'barcode'     => $unit->barcode,
                    'code'        => $p->item_code,
                    'stock'       => $unit->base_qty > 0 ? floor($stock / $unit->base_qty) : 0,
                ];
            }
        }
        return $tiles;
    }

    public function checkout(Request $request)
    {
        $payment_method = PaymentMethod::all();
        return view('checkout')->with('payment_method',$payment_method);
    }

    public function receipt(Request $request, $order_id)
    {
        $order = Order::findOrFail($order_id);
        // staff may reprint their own receipts; managers within their scope
        $this->authorizeRecord($order, 'user_id');

        $receipt_setting = ReceiptSetting::forBranch($order->branch_id);
        return view('receipt')->with('order',$order)->with('receipt_setting',$receipt_setting);
    }

    public function shift_closing(Request $request)
    {
        $user = Auth::user();
        $shift = ShiftClosing::where('user_id', $user->id)
            ->whereNull('closing_time')
            ->first();

        $closed = false;

        if (isset($shift)) {
            $shift->close(Carbon::now());
            $closed = true;
        }

        if ($user->isStaff()) {
            $open = StaffAttendance::where('user_id', $user->id)
                ->where('work_date', StaffAttendance::workDateFor($user))
                ->whereNull('clock_out')
                ->exists();

            if ($open || $closed) {
                StaffAttendance::clockOut($user, 'closing', $shift?->created_at);
                $closed = true;
            }
        }

        if (!$closed) {
            return redirect()->back()->withInfo('Nothing To Close');
        }

        // closed successfully: log out, then show this shift's report and print it.
        // The page is built here, so it still shows after the logout; "All done" opens the login.
        $locale = app()->getLocale();
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($shift) {
            app()->setLocale($locale);
            return ShiftClosingController::slipView($shift->fresh(), true, true, route('login'));
        }
        return redirect()->route('login')->withSuccess('Shift closed. You have been logged out.');
    }
}
