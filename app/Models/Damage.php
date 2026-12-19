<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Concerns\ManagerApprovable;

class Damage extends Model
{
    use SoftDeletes;
    use ManagerApprovable;

    const APPROVAL_FLAG    = 'managers_can_approve_damage';
    const REQUESTER_COLUMN = 'requested_by';

    protected $fillable = [
        'product_id', 'branch_id', 'company_id', 'shift_closing_id', 'quantity', 'cost_amount', 'reason',
        'status', 'requested_by', 'approved_by', 'status_at', 'reject_reason',
    ];

    public function product()   { return $this->belongsTo(Product::class)->withTrashed(); }
    public function company()   { return $this->belongsTo(Company::class)->withTrashed(); }
    public function requester() { return $this->belongsTo(User::class, 'requested_by')->withTrashed(); }
    public function approver()  { return $this->belongsTo(User::class, 'approved_by')->withTrashed(); }
}
