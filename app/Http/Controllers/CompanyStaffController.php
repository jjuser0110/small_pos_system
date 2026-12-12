<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\User;
use App\Support\ShiftWindow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class CompanyStaffController extends Controller
{
    const STAFF_ROLE = 5;

    public function __construct()
    {
        // a branch manager may manage staff only when the superadmin ticked it on their branch
        $this->middleware(function ($request, $next) {
            $user = Auth::user();
            if ($user && (int) $user->role_id === 3 && !$user->branch?->managers_can_add_staff) {
                abort(403, 'Your branch is not allowed to open staff accounts. Ask the superadmin.');
            }
            return $next($request);
        });
    }

    public function index(Request $request)
    {
        $login_user = Auth::user();
        $query = User::with('company')->where('role_id', self::STAFF_ROLE);
        if ($login_user->role_id == 3) {
            $query->where('branch_id', $login_user->branch_id);
        }
        $this->applyCompanyPick($query);

        return view('company_staff.index')->with('company_staff', $query->get());
    }

    public function create()
    {
        return view('company_staff.create')->with('company', $this->scopedCompanies());
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'       => 'required|string|max:255',
            'username'   => 'required|unique:users,username,NULL,id,deleted_at,NULL',
            'password'   => 'required|string|min:6',
            'company_id' => ['required', Rule::in($this->scopedCompanies()->pluck('id')->all())],
            'shift'      => ['required', Rule::in(ShiftWindow::shifts())],
            'shift_salary' => 'nullable|numeric|min:0|max:99999',
        ]);
        if ($validator->fails()) {
            return redirect()->back()
                        ->withErrors($validator)
                        ->withInput($request->except('password'));
        }

        $company = Company::findOrFail($request->company_id);

        // only whitelisted fields; role and branch are always set by the server
        User::create([
            'name'       => $request->name,
            'username'   => $request->username,
            'password'   => Hash::make($request->password),
            'role_id'    => self::STAFF_ROLE,
            'company_id' => $company->id,
            'branch_id'  => $company->branch_id,
            'shift'      => $request->shift,
            'shift_salary' => $request->filled('shift_salary') ? round($request->shift_salary, 2) : null,
        ]);

        return redirect()->route('company_staff.index')->withSuccess('Data saved');
    }

    /** Staff details for a month: present days, hours, each shift's login/logout, advances. */
    public function show(Request $request, User $company_staff)
    {
        $this->authorizeStaff($company_staff);

        $month = preg_match('/^\d{4}-\d{2}$/', (string) $request->month) ? $request->month : now()->format('Y-m');
        $from = \Carbon\Carbon::parse("$month-01")->startOfMonth();
        $to = $from->copy()->endOfMonth();

        \App\Models\StaffAttendance::closeStale($company_staff);

        $attendance = \App\Models\StaffAttendance::with('company')->where('user_id', $company_staff->id)
            ->whereBetween('work_date', [$from->toDateString(), $to->toDateString()])
            ->orderBy('work_date')
            ->get();

        $advances = \App\Models\StaffBorrow::with('approver')
            ->where('user_id', $company_staff->id)
            ->whereBetween('created_at', [$from, $to->copy()->endOfDay()])
            ->orderBy('created_at')
            ->get();

        $shifts = \App\Models\ShiftClosing::where('user_id', $company_staff->id)
            ->whereBetween('work_date', [$from->toDateString(), $to->toDateString()])
            ->get();

        return view('company_staff.show', [
            'staff'          => $company_staff->load('company', 'branch'),
            'month'          => $month,
            'attendance'     => $attendance,
            'presentDays'    => $attendance->count(),
            'minutesWorked'  => $attendance->sum(fn ($a) => $a->minutesWorked() ?? 0),
            'advances'       => $advances,
            'advanceTotal'   => $advances->where('status', 'approved')->sum('amount'),
            'advancePending' => $advances->where('status', 'pending')->sum('amount'),
            // sales after refunds
            'salesTotal'     => $shifts->sum('total_order_amount') - $shifts->sum('refund_amount'),
            'refundTotal'    => $shifts->sum('refund_amount'),
            'shiftsByDate'   => $shifts->groupBy(fn ($s) => (string) $s->work_date),
            // pay saved on each shift when it closed (login -> close minutes x salary per minute)
            'payShifts'      => $shifts->sortBy('created_at')->values(),
            'salaryTotal'    => round($shifts->whereNotNull('closing_time')->sum('salary_amount'), 2),
            // closed shifts with no pay (closed before a shift salary was set)
            'unpaidShifts'   => \App\Models\ShiftClosing::where('user_id', $company_staff->id)->whereNotNull('closing_time')->whereNull('salary_amount')->count(),
        ]);
    }

    /** Superadmin: work out pay for this person's closed shifts that have none, with the salary set now. */
    public function fillPay(User $company_staff)
    {
        $this->authorizeStaff($company_staff);
        if ((int) Auth::user()->role_id !== 1) {
            abort(403, 'Only the superadmin can count past shifts.');
        }
        if ($company_staff->shift_salary === null) {
            return back()->withErrors('Set a Shift Salary for this staff member first.');
        }

        $filled = 0;
        foreach (\App\Models\ShiftClosing::where('user_id', $company_staff->id)->whereNotNull('closing_time')->whereNull('salary_amount')->get() as $shift) {
            $filled += $shift->fillPay() ? 1 : 0;
        }

        return back()->withSuccess(__('Pay worked out for :count past shift(s).', ['count' => $filled]));
    }

    public function edit(User $company_staff)
    {
        $this->authorizeStaff($company_staff);

        return view('company_staff.create')->with('company', $this->scopedCompanies())->with('company_staff', $company_staff);
    }

    public function update(Request $request, User $company_staff)
    {
        $this->authorizeStaff($company_staff);

        $request->validate([
            'name'       => 'required|string|max:255',
            'company_id' => ['required', Rule::in($this->scopedCompanies()->pluck('id')->all())],
            'shift'      => ['required', Rule::in(ShiftWindow::shifts())],
            'is_active'  => 'nullable|in:0,1',
            'password'   => 'nullable|string|min:6',
            'shift_salary' => 'nullable|numeric|min:0|max:99999',
        ]);

        $company = Company::findOrFail($request->company_id);

        $data = [
            'name'       => $request->name,
            'company_id' => $company->id,
            'branch_id'  => $company->branch_id,
            'shift'      => $request->shift,
            'shift_salary' => $request->filled('shift_salary') ? round($request->shift_salary, 2) : null,
        ];
        if ($request->filled('is_active')) {
            $data['is_active'] = (int) $request->is_active;
        }
        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $company_staff->update($data);
        return redirect()->route('company_staff.index')->withSuccess('Data updated');
    }

    public function destroy(User $company_staff)
    {
        $this->authorizeStaff($company_staff);
        if ((int) Auth::user()->role_id !== 1) {
            abort(403, 'Only the superadmin can delete staff.');
        }

        $company_staff->delete();

        return redirect()->route('company_staff.index')->withSuccess('Data deleted');
    }

    /** The target must be a staff account inside the logged-in user's scope. */
    private function authorizeStaff(User $staff)
    {
        if ($staff->role_id != self::STAFF_ROLE || !$this->userCanAccess($staff->branch_id, $staff->company_id)) {
            abort(403, 'Access denied');
        }
    }
}
