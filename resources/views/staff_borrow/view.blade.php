@extends('layouts.app')
@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <a href="{{ route('staff_borrow.index') }}" class="btn btn-outline-secondary float-end mt-3 js-back-btn" onclick="showLoading()"><i class="bx bx-arrow-back"></i> {{ __('Back') }}</a>
    <h4 class="py-3 breadcrumb-wrapper mb-4">
        <a class="text-muted fw-light" href="{{ route('staff_borrow.index') }}">{{ __('Advance') }} /</a>
        {{ $borrow->user->name ?? '' }} · {{ money($borrow->amount) }}
    </h4>

    @if($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="row">
        <div class="col-md-7 mb-4">
            <div class="card h-100">
                <h5 class="card-header d-flex justify-content-between align-items-center">
                    {{ __('Advance Details') }}
                    @if($borrow->status == 'pending') <span class="badge bg-warning">{{ __('Pending') }}</span>
                    @elseif($borrow->status == 'approved') <span class="badge bg-success">{{ __('Approved') }}</span>
                    @else <span class="badge bg-danger">{{ __('Rejected') }}</span>
                    @endif
                </h5>
                <table class="table mb-0">
                    <tbody>
                        <tr><th style="width:35%">{{ __('Requested At') }}</th><td>{{ $borrow->created_at }}</td></tr>
                        <tr><th>{{ __('Staff') }}</th><td>{{ $borrow->user->name ?? '' }} ({{ $borrow->user->username ?? '' }})</td></tr>
                        <tr><th>{{ __('Branch') }}</th><td>{{ $borrow->branch->branch_name ?? '-' }}</td></tr>
                        <tr><th>{{ __('Company') }}</th><td>{{ $borrow->company->company_name ?? '-' }}</td></tr>
                        <tr><th>{{ __('Amount') }}</th><td class="fw-semibold">{{ money($borrow->amount) }}</td></tr>
                        <tr><th>{{ __('Reason') }}</th><td style="white-space:pre-wrap">{{ $borrow->reason ?: '-' }}</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="col-md-5 mb-4">
            <div class="card mb-4">
                <h5 class="card-header">{{ __('Decision') }}</h5>
                <table class="table mb-0">
                    <tbody>
                        <tr><th style="width:45%">{{ __('Status') }}</th><td>{{ ucfirst($borrow->status) }}</td></tr>
                        <tr><th>{{ __('Processed By') }}</th><td>{{ $borrow->approver->name ?? '-' }}</td></tr>
                        <tr><th>{{ __('Processed At') }}</th><td>{{ $borrow->status_at ?? '-' }}</td></tr>
                        @if($borrow->status == 'rejected')
                        <tr><th>{{ __('Reject Reason') }}</th><td style="white-space:pre-wrap">{{ $borrow->reject_reason ?: '-' }}</td></tr>
                        @endif
                    </tbody>
                </table>
                @if($borrow->status == 'pending' && $borrow->canBeDecidedBy(Auth::user()))
                <div class="card-body d-flex gap-2">
                    <form method="post" action="{{ route('staff_borrow.approve', $borrow) }}" class="m-0" onsubmit="return confirm('Approve this advance? It will be taken from the shift sales.')">
                        @csrf
                        <button type="submit" class="btn btn-success">{{ __('Approve') }}</button>
                    </form>
                    <form method="post" action="{{ route('staff_borrow.reject', $borrow) }}" class="m-0" onsubmit="var r = prompt('Reject reason (optional):'); if (r === null) return false; this.reject_reason.value = r; return true;">
                        @csrf
                        <input type="hidden" name="reject_reason">
                        <button type="submit" class="btn btn-danger">{{ __('Reject') }}</button>
                    </form>
                </div>
                @endif
            </div>

            <div class="card">
                <h5 class="card-header">{{ __('Shift') }}</h5>
                @if($borrow->shift)
                <table class="table mb-0">
                    <tbody>
                        <tr><th style="width:45%">{{ __('Shift') }}</th><td>{{ $borrow->shift->shift }} {{ $borrow->shift->work_date }}</td></tr>
                        <tr><th>{{ __('Closed') }}</th><td>{{ $borrow->shift->closing_time ?? __('Not yet closed') }}</td></tr>
                    </tbody>
                </table>
                <div class="card-body">
                    <a href="{{ route('shift_closing.view', $borrow->shift) }}" class="btn btn-sm btn-outline-primary" onclick="showLoading()"><i class="fa-solid fa-eye"></i> {{ __('View shift report') }}</a>
                </div>
                @else
                <div class="card-body text-muted">{{ __('Not linked to a shift.') }}</div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
