<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ShiftClosing extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'branch_id',
        'company_id',
        'user_id',
        'shift',
        'work_date',
        'total_order_count',
        'total_item_count',
        'total_order_amount',
        'refund_amount',
        'advance_amount',
        'expense_amount',
        'first_sale_time',
        'closing_time',
        'worked_minutes',
        'salary_per_minute',
        'salary_amount',
    ];

    public function items()
    {
        return $this->hasMany(\App\Models\ShiftMethodClosing::class, 'shift_closing_id');
    }

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id')->withTrashed();
    }

    public function company()
    {
        return $this->belongsTo(Company::class)->withTrashed();
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class)->withTrashed();
    }

    public function orders()
    {
        return $this->hasMany(Order::class, 'shift_closing_id');
    }

    /** Sales minus approved refunds, advances and expenses: the cash the shift should hand over. */
    public function netAmount(): float
    {
        return round((float) $this->total_order_amount - (float) $this->refund_amount
            - (float) $this->advance_amount - (float) $this->expense_amount, 2);
    }

    /**
     * Capital and gross profit of this shift, counted like the Profit Report:
     * gross profit = (sales - refunds) - cost of the goods sold (voided sales left out).
     */
    public function profitSummary(): array
    {
        $cost = (float) OrderItemProfit::query()
            ->join('orders', 'orders.id', '=', 'order_item_profits.order_id')
            ->where('orders.shift_closing_id', $this->id)
            ->where('orders.status', '!=', 'Voided')
            ->whereNull('orders.deleted_at')
            ->sum('order_item_profits.total_cost_price');
        $netSales = (float) $this->total_order_amount - (float) $this->refund_amount;

        return [
            'net_sales' => round($netSales, 2),
            'cost'      => round($cost, 2),
            'profit'    => round($netSales - $cost, 2),
        ];
    }

    public function details()
    {
        return $this->hasMany(ShiftClosingDetail::class);
    }

    /**
     * Close this shift and save its pay (every way a shift closes goes through here):
     *   minutes worked  = login (the record is created at login) -> close, whole minutes,
     *                     at most one full shift (the 15-min early login / grace is not extra pay)
     *   salary / minute = shift salary / shift length in minutes, to 6 decimals (RM 50 / 720 = 0.069444)
     *   pay             = minutes x salary per minute, total rounded to 2 decimals
     *                     (715 x 0.069444 = 49.65246 -> 49.65; 720 minutes = the full RM 50.00)
     * Worked in whole millionths of a ringgit so the rounding is always exact.
     * The pay is kept with the shift: a later salary change does not alter past shifts.
     */
    public function close($at): void
    {
        $at = \Carbon\Carbon::parse($at);
        $this->update(['closing_time' => $at] + $this->payFor($at));
    }

    /**
     * A shift that closed before its staff had a shift salary: work out its pay now with
     * the salary set today, from its saved login and close times. Shifts that already have
     * pay are left alone unless $recount (then their pay is worked out again with today's
     * salary and rule). Returns true when pay was filled in / changed.
     */
    public function fillPay(bool $recount = false): bool
    {
        if (!$this->closing_time || $this->user?->shift_salary === null) {
            return false;
        }
        if ($this->salary_amount !== null && !$recount) {
            return false;
        }
        $this->update($this->payFor(\Carbon\Carbon::parse($this->closing_time)));
        return true;
    }

    /** Minutes worked and pay for a shift closing at $at (the rule described on close()). */
    private function payFor(\Carbon\Carbon $at): array
    {
        $start = $this->created_at ?? $at;
        $shiftMinutes = $this->shiftMinutes();
        $minutes = min($shiftMinutes, max(0, intdiv((int) $start->diffInSeconds($at, false), 60)));

        $data = ['worked_minutes' => $minutes];
        $salary = $this->user?->shift_salary;
        if ($salary !== null) {
            // per minute to 6 decimals: RM 50 / 720 = 0.069444 (whole millionths of a ringgit)
            $rateMillionths = (int) round(((float) $salary / $shiftMinutes) * 1000000);
            $payCents = $minutes >= $shiftMinutes
                ? (int) round((float) $salary * 100)                       // a full shift pays exactly the shift salary
                : intdiv($minutes * $rateMillionths + 5000, 10000);        // 715 x 0.069444 = 49.65246 -> 49.65
            $data['salary_per_minute'] = $rateMillionths / 1000000;
            $data['salary_amount'] = $payCents / 100;
        }
        return $data;
    }

    /** Length of this shift in minutes (12 hours = 720 for AM and PM). */
    public function shiftMinutes(): int
    {
        $code = $this->shift ?? $this->user?->shift;
        $window = $code ? \App\Support\ShiftWindow::forDate($code, \Carbon\Carbon::parse($this->work_date ?? now())->toDateString()) : null;
        return $window ? max(1, (int) round($window->start->diffInMinutes($window->end))) : 720;
    }

    /** The staff member's open shift record, or null. */
    public static function openFor($user): ?self
    {
        return self::where('user_id', $user->id)->whereNull('closing_time')->latest('id')->first();
    }

    /**
     * Open shift record for the user's current shift; created at login so that
     * shifts with no sales still appear in reports. An open record left over
     * from an earlier shift day is closed first.
     */
    public static function openOrStart($user, ?Company $company = null): self
    {
        // staff work for the company of the domain they logged in on
        $company = $company ?? $user->workingCompany();
        $window = $user->currentShiftWindow();
        $workDate = $window?->workDate ?? now()->toDateString();

        $open = self::openFor($user);
        $otherDay = $open && $open->work_date && $open->work_date != $workDate;
        $otherCompany = $open && $company && (int) $open->company_id !== (int) $company->id;
        if ($otherDay || $otherCompany) {
            // an earlier shift day ends at its logout time; switching company ends it now
            $previous = $otherDay
                ? \App\Support\ShiftWindow::forDate($open->shift ?? $user->shift ?? 'AM', \Carbon\Carbon::parse($open->work_date)->toDateString())
                : null;
            $open->close($previous?->logoutAt ?? now());
            $open = null;
        }

        return $open ?? self::create([
            'user_id'    => $user->id,
            'branch_id'  => $company->branch_id ?? $user->branch_id,
            'company_id' => $company->id ?? $user->company_id,
            'shift'      => $user->shift,
            'work_date'  => $workDate,
        ]);
    }
}
