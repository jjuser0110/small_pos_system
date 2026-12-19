<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\ShiftClosing;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Counter expenses: staff paid something for the shop from the counter cash
 * (e.g. toilet cleaner). Same flow as an advance - the superadmin approves, or a
 * branch manager when that branch is set to "Managers approve expenses: Yes" -
 * but it is the shop's cost, kept apart from advances. Approval cuts the amount
 * from that staff member's shift sales.
 */
class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $query = Expense::with(['user', 'approver', 'company'])->orderByDesc('id');

        if ($user->role_id == 5) {
            $query->where('user_id', $user->id);              // staff: own expenses
        } elseif ($user->role_id == 3) {
            $query->where('branch_id', $user->branch_id);     // manager: own branch
        } elseif (!in_array($user->role_id, [1, 2])) {
            abort(403);
        }
        if ($user->role_id != 5) {
            $this->applyCompanyPick($query);
        }
        if (in_array($request->status, ['pending', 'approved', 'rejected'], true)) {
            $query->where('status', $request->status);
        }

        return view('expense.index', [
            'expenses'    => $query->get(),
            'showActions' => Expense::userCanApproveAny($user),
        ]);
    }

    /** Staff record an expense; it belongs to the shift they are working now. */
    public function store(Request $request)
    {
        $user = Auth::user();
        if (!$user->isStaff()) {
            abort(403);
        }

        $request->validate([
            'description' => 'required|string|max:500',
            'amount'      => 'required|numeric|min:0.01|max:9999999',
        ], [
            'description.required' => 'Write what the money was spent on.',
        ]);

        $shift = ShiftClosing::openOrStart($user);

        Expense::create([
            'user_id'          => $user->id,
            'branch_id'        => $shift->branch_id,
            'company_id'       => $shift->company_id,
            'shift_closing_id' => $shift->id,
            'description'      => trim($request->description),
            'amount'           => round($request->amount, 2),
            'spent_at'         => Carbon::now(),
            'status'           => 'pending',
        ]);

        return redirect()->route('expense.index')->withSuccess('Expense submitted, waiting for approval');
    }

    public function approve(Expense $expense)
    {
        return $this->decide($expense, 'approved');
    }

    public function reject(Request $request, Expense $expense)
    {
        return $this->decide($expense, 'rejected', $request->reject_reason);
    }

    /** Superadmin, or an allowed manager of the expense's branch. Approval cuts the amount from the shift's sales. */
    private function decide(Expense $expense, string $status, $rejectReason = null)
    {
        $user = Auth::user();
        if (!$expense->canBeDecidedBy($user)) {
            abort(403);
        }

        $done = DB::transaction(function () use ($expense, $status, $rejectReason, $user) {
            $locked = Expense::lockForUpdate()->find($expense->id);
            if (!$locked || $locked->status !== 'pending') {
                return false;   // double click / another tab
            }

            $locked->update([
                'status'        => $status,
                'approved_by'   => $user->id,
                'status_at'     => Carbon::now(),
                'reject_reason' => $status === 'rejected' ? mb_substr((string) $rejectReason, 0, 255) : null,
            ]);

            if ($status === 'approved' && ($shift = ShiftClosing::lockForUpdate()->find($locked->shift_closing_id))) {
                $shift->update(['expense_amount' => round($shift->expense_amount + $locked->amount, 2)]);
            }
            return true;
        });

        if (!$done) {
            return back()->withErrors('This expense was already processed.');
        }

        return back()->withSuccess($status === 'approved'
            ? 'Expense approved. It is taken from the shift sales.'
            : 'Expense rejected.');
    }
}
