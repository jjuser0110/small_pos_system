<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Money a staff member paid from the counter for the shop (e.g. toilet cleaner).
 * Pending until the superadmin approves; then it is cut from that shift's sales.
 * Unlike an advance it is the shop's cost, not money the staff owes.
 */
class Expense extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id', 'branch_id', 'company_id', 'shift_closing_id',
        'description', 'amount', 'spent_at',
        'status', 'approved_by', 'status_at', 'reject_reason',
    ];

    protected $casts = [
        'spent_at'  => 'datetime',
        'status_at' => 'datetime',
    ];

    public function user()     { return $this->belongsTo(User::class)->withTrashed(); }
    public function approver() { return $this->belongsTo(User::class, 'approved_by')->withTrashed(); }
    public function shift()    { return $this->belongsTo(ShiftClosing::class, 'shift_closing_id'); }
    public function branch()   { return $this->belongsTo(Branch::class)->withTrashed(); }
    public function company()  { return $this->belongsTo(Company::class)->withTrashed(); }

    /** Expenses waiting for this user to decide: only the superadmin decides. */
    public static function pendingFor($user)
    {
        $query = self::where('status', 'pending');
        return (int) ($user->role_id ?? 0) === 1 ? $query : $query->whereRaw('1 = 0');
    }
}
