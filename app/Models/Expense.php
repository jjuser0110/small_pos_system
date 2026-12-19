<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Concerns\ManagerApprovable;

/**
 * Money a staff member paid from the counter for the shop (e.g. toilet cleaner).
 * Pending until the superadmin (or a branch manager, when the branch allows it) approves; then it is cut from that shift's sales.
 * Unlike an advance it is the shop's cost, not money the staff owes.
 */
class Expense extends Model
{
    use SoftDeletes;
    use ManagerApprovable;

    const APPROVAL_FLAG    = 'managers_can_approve_expense';
    const REQUESTER_COLUMN = 'user_id';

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
}
