<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Concerns\ManagerApprovable;

class Refund extends Model
{
    use SoftDeletes;
    use ManagerApprovable;

    const APPROVAL_FLAG    = 'managers_can_approve_refund';
    const REQUESTER_COLUMN = 'requested_by';

    protected $fillable = [
        'order_id', 'shift_closing_id', 'branch_id', 'company_id', 'amount', 'reason',
        'status', 'requested_by', 'approved_by', 'status_at', 'reject_reason',
    ];

    public function order()     { return $this->belongsTo(Order::class); }
    public function items()     { return $this->hasMany(RefundItem::class); }
    public function shift()     { return $this->belongsTo(ShiftClosing::class, 'shift_closing_id'); }
    public function company()   { return $this->belongsTo(Company::class)->withTrashed(); }
    public function requester() { return $this->belongsTo(User::class, 'requested_by')->withTrashed(); }
    public function approver()  { return $this->belongsTo(User::class, 'approved_by')->withTrashed(); }
}
