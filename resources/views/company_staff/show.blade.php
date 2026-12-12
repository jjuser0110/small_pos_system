@extends('layouts.app')

@section('content')
@php $fmt = fn ($m) => \App\Http\Controllers\StaffAttendanceController::formatMinutes($m); @endphp
<div class="container-xxl flex-grow-1 container-p-y">
    <a href="{{ route('company_staff.index') }}" class="btn btn-outline-secondary float-end mt-3 js-back-btn" onclick="showLoading()"><i class="bx bx-arrow-back"></i> {{ __('Back') }}</a>
    <h4 class="py-3 breadcrumb-wrapper mb-4">
        <a class="text-muted fw-light" href="{{ route('company_staff.index') }}">{{ __('Staff') }} /</a> {{ $staff->name }}
    </h4>

    <div class="row">
        <div class="col-md-4 mb-4">
            <div class="card h-100"><div class="card-body">
                <h5 class="mb-3">{{ $staff->name }}</h5>
                <p class="mb-1">{{ __('Username') }}: <b>{{ $staff->username }}</b></p>
                <p class="mb-1">{{ __('Company') }}: <b>{{ $staff->company->company_name ?? '' }}</b> ({{ $staff->company->domain ?? 'no domain' }})</p>
                <p class="mb-1">Branch: {{ $staff->branch->branch_name ?? '' }}</p>
                @php $def = config('fsmart.shifts.' . $staff->shift); @endphp
                <p class="mb-1">{{ __('Shift') }}: <b>{{ $staff->shift ?? '-' }}</b> @if($def)({{ $def['start'] }} – {{ $def['end'] }})@endif</p>
                <p class="mb-0">Status: {!! $staff->is_active ? '<span class="text-success">Active</span>' : '<span class="text-danger">Inactive</span>' !!}</p>
                <a href="{{ route('company_staff.edit', $staff) }}" class="btn btn-sm btn-outline-primary mt-3">{{ __('Edit') }}</a>
            </div></div>
        </div>
        <div class="col-md-8 mb-4">
            <form method="get" class="d-flex gap-2 mb-3">
                <input type="month" name="month" class="form-control" style="max-width:200px" value="{{ $month }}">
                <button class="btn btn-primary">{{ __('Show') }}</button>
            </form>
            <div class="row">
                @foreach([
                    ['Present days', $presentDays],
                    ['Working time', $fmt($minutesWorked)],
                    ['Shift Salary', $staff->shift_salary !== null ? money($staff->shift_salary) : '—'],
                    ['Salary this month', money($salaryTotal)],
                    ['After advances', money($salaryTotal - $advanceTotal)],
                    ['Advances (approved)', money($advanceTotal)],
                    ['Advances (pending)', money($advancePending)],
                    ['Sales in shifts (after refunds)', money($salesTotal)],
                    ['Refunds', money($refundTotal)],
                ] as [$label, $value])
                <div class="col-6 col-md-4 mb-3">
                    <div class="card h-100"><div class="card-body p-3">
                        <small class="text-muted">{{ __($label) }}</small>
                        <div class="fs-5 fw-semibold">{{ $value }}</div>
                    </div></div>
                </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <h5 class="card-header">Shifts in {{ \Carbon\Carbon::parse($month . '-01')->format('F Y') }}</h5>
        <div class="table-responsive">
            <table class="table table-bordered mb-0">
                <thead>
                    <tr><th>{{ __('Date') }}</th><th>{{ __('Company') }}</th><th>{{ __('Shift') }}</th><th>{{ __('Login') }}</th><th>{{ __('Logout') }}</th><th>{{ __('How it ended') }}</th><th>{{ __('Hours') }}</th><th class="text-end">{{ __('Sales (after refunds)') }}</th></tr>
                </thead>
                <tbody>
                    @forelse($attendance as $a)
                    <tr>
                        <td>{{ \Carbon\Carbon::parse($a->work_date)->format('D d M') }}</td>
                        <td>{{ $a->company->company_code ?? '' }}</td>
                        <td>{{ $a->shift }}</td>
                        <td>{{ \Carbon\Carbon::parse($a->clock_in)->format('d M H:i') }}</td>
                        <td>{{ $a->clock_out ? \Carbon\Carbon::parse($a->clock_out)->format('d M H:i') : '' }}</td>
                        <td>
                            @switch($a->clock_out_reason)
                                @case('closing') Closing button @break
                                @case('logout') Logged out @break
                                @case('auto') <span class="text-warning">{{ __('Auto logout') }}</span> @break
                                @default <span class="text-success">{{ __('Working now') }}</span>
                            @endswitch
                        </td>
                        <td>{{ $a->minutesWorked() !== null ? $fmt($a->minutesWorked()) : '' }}</td>
                        @php $dayShifts = $shiftsByDate[\Carbon\Carbon::parse($a->work_date)->toDateString()] ?? collect(); @endphp
                        <td class="text-end">{{ money($dayShifts->sum('total_order_amount') - $dayShifts->sum('refund_amount')) }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="8" class="text-muted">{{ __('No shifts this month.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- pay per shift: worked out and saved when each shift closed --}}
    <div class="card mb-4">
        <div class="card-header">
            @if($unpaidShifts && $staff->shift_salary !== null && Auth::user()->role_id == 1)
                <form method="post" action="{{ route('company_staff.fillPay', $staff) }}" class="float-md-end mb-2 mb-md-0"
                      onsubmit="return confirm(@json(__('Work out pay for :count past shift(s) with the shift salary set now?', ['count' => $unpaidShifts])))">
                    @csrf
                    <button class="btn btn-sm btn-primary"><i class="bx bx-calculator me-1"></i>{{ __('Count past shifts') }} ({{ $unpaidShifts }})</button>
                </form>
            @endif
            <h5 class="card-title mb-0">{{ __('Shift pay') }} · {{ \Carbon\Carbon::parse($month . '-01')->translatedFormat('F Y') }}</h5>
            <small class="text-muted">{{ __('From login to closing, at most one full shift. Salary per minute = shift salary ÷ shift minutes (6 decimals); the total is rounded to 2 decimals.') }}</small>
        </div>
        <div class="table-responsive">
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th>{{ __('Date') }}</th><th>{{ __('Shift') }}</th><th>{{ __('Started') }}</th><th>{{ __('Closed') }}</th>
                        <th class="text-end">{{ __('Worked') }}</th><th class="text-end">{{ __('Per minute') }}</th><th class="text-end">{{ __('Pay') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($payShifts as $s)
                    <tr>
                        <td>{{ \Carbon\Carbon::parse($s->work_date)->format('d M') }}</td>
                        <td>{{ $s->shift }}</td>
                        <td>{{ $s->created_at?->format('d/m H:i') }}</td>
                        <td>@if($s->closing_time){{ \Carbon\Carbon::parse($s->closing_time)->format('d/m H:i') }}@else<span class="badge bg-label-warning">{{ __('Still open') }}</span>@endif</td>
                        <td class="text-end">@if($s->worked_minutes !== null){{ intdiv($s->worked_minutes, 60) }}h {{ $s->worked_minutes % 60 }}m <small class="text-muted">({{ $s->worked_minutes }} min)</small>@endif</td>
                        <td class="text-end">{{ $s->salary_per_minute !== null ? 'RM ' . number_format($s->salary_per_minute, 6) : '' }}</td>
                        <td class="text-end fw-semibold">{{ $s->salary_amount !== null ? money($s->salary_amount) : ($s->closing_time ? '—' : '') }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="7" class="text-center text-muted py-3">{{ __('No shifts this month.') }}</td></tr>
                    @endforelse
                </tbody>
                @if($payShifts->isNotEmpty())
                <tfoot>
                    <tr>
                        <th colspan="4">{{ __('Total') }}</th>
                        <th class="text-end">{{ intdiv((int) $payShifts->sum('worked_minutes'), 60) }}h {{ (int) $payShifts->sum('worked_minutes') % 60 }}m</th>
                        <th></th>
                        <th class="text-end">{{ money($salaryTotal) }}</th>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
    </div>

    <div class="card">
        <h5 class="card-header">Advances in {{ \Carbon\Carbon::parse($month . '-01')->format('F Y') }}</h5>
        <div class="table-responsive">
            <table class="table table-bordered mb-0">
                <thead><tr><th>{{ __('Date') }}</th><th class="text-end">{{ __('Amount') }}</th><th>{{ __('Reason') }}</th><th>{{ __('Status') }}</th><th>{{ __('Processed By') }}</th></tr></thead>
                <tbody>
                    @forelse($advances as $b)
                    <tr>
                        <td>{{ $b->created_at->format('d M H:i') }}</td>
                        <td class="text-end">{{ money($b->amount) }}</td>
                        <td>{{ $b->reason }}</td>
                        <td>{{ ucfirst($b->status) }}@if($b->reject_reason)<br><small>{{ $b->reject_reason }}</small>@endif</td>
                        <td>{{ $b->approver->name ?? '' }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="text-muted">{{ __('No advances this month.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
