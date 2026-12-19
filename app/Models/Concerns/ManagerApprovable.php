<?php

namespace App\Models\Concerns;

/**
 * Who may approve or reject a pending record (expense, refund, damage):
 * - the superadmin: any record;
 * - a branch manager: records of their own branch, but only when that branch's
 *   switch (APPROVAL_FLAG on branches) is Yes, and never a record they asked for themselves.
 *
 * The model defines:
 *   const APPROVAL_FLAG     = 'managers_can_approve_xxx';   // column on branches
 *   const REQUESTER_COLUMN  = 'user_id' | 'requested_by';    // who asked
 */
trait ManagerApprovable
{
    /** A branch manager whose branch allows managers to approve this kind of record. */
    public static function managerCanApprove($user): bool
    {
        return $user
            && (int) $user->role_id === 3
            && (bool) $user->branch?->{static::APPROVAL_FLAG};
    }

    /** Superadmin, or a manager allowed by their branch's switch. */
    public static function userCanApproveAny($user): bool
    {
        return $user && ((int) $user->role_id === 1 || static::managerCanApprove($user));
    }

    public function canBeDecidedBy($user): bool
    {
        if (!$user) {
            return false;
        }
        if ((int) $user->role_id === 1) {
            return true;
        }
        return static::managerCanApprove($user)
            && (int) $this->branch_id === (int) $user->branch_id
            && (int) $this->{static::REQUESTER_COLUMN} !== (int) $user->id;   // never their own
    }

    /** Pending records this user may decide (for the sidebar badge and notifications). */
    public static function pendingFor($user)
    {
        $query = static::where('status', 'pending');
        if ((int) ($user->role_id ?? 0) === 1) {
            return $query;
        }
        if (static::managerCanApprove($user)) {
            return $query->where('branch_id', $user->branch_id)
                ->where(static::REQUESTER_COLUMN, '!=', $user->id);
        }
        return $query->whereRaw('1 = 0');
    }
}
