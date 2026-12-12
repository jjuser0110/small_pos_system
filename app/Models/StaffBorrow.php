<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class StaffBorrow extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id', 
        'branch_id', 
        'company_id', 
        'shift_closing_id',
        'amount', 
        'reason',
        'status', 
        'approved_by', 
        'status_at', 
        'reject_reason',
    ];

    public function user()
    {
        return $this->belongsTo('App\Models\User', 'user_id')->withTrashed();
    }

    public function approver()
    {
        return $this->belongsTo('App\Models\User', 'approved_by')->withTrashed();
    }

    public function shift()
    {
        return $this->belongsTo('App\Models\ShiftClosing', 'shift_closing_id');
    }

    public static function pendingFor($user)
    {
        $query = self::where('status', 'pending');
        if ((int) ($user->role_id ?? 0) === 1) {
            return $query;
        }
        if (self::managerCanApprove($user)) {
            return $query->where('branch_id', $user->branch_id);
        }
        return $query->whereRaw('1 = 0');
    }

    /** A branch manager whose branch is set to "Managers approve advances: Yes". */
    public static function managerCanApprove($user): bool
    {
        return $user
            && (int) $user->role_id === 3
            && (bool) $user->branch?->managers_can_approve_advance;
    }

    /** Superadmin: any advance. Branch manager allowed to approve: advances of their own branch. */
    public function canBeDecidedBy($user): bool
    {
        if (!$user) {
            return false;
        }
        if ((int) $user->role_id === 1) {
            return true;
        }
        return self::managerCanApprove($user)
            && (int) $this->branch_id === (int) $user->branch_id
            && (int) $this->user_id !== (int) $user->id;   // never their own
    }

    public function branch()
    {
        return $this->belongsTo('App\Models\Branch')->withTrashed();
    }

    public function company()
    {
        return $this->belongsTo('App\Models\Company')->withTrashed();
    }
}