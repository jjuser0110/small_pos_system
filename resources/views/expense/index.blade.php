@extends('layouts.app')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <h4 class="py-3 breadcrumb-wrapper mb-4">
        <a class="text-muted fw-light" href="{{ route('home') }}">{{ __('Home') }} /</a> {{ __('Expenses') }}
    </h4>

    @if(Auth::user()->isStaff())
    <div class="card mb-4">
        <h5 class="card-header">{{ __('Submit an Expense') }}</h5>
        <div class="card-body">
            <form method="post" action="{{ route('expense.store') }}" class="row g-3" onsubmit="showLoading()">
                @csrf
                <div class="col-md-8">
                    <label class="form-label" for="description">{{ __('Description') }}</label>
                    <input type="text" id="description" name="description" maxlength="500" class="form-control" value="{{ old('description') }}"
                           placeholder="{{ __('e.g. Toilet cleaner and shampoo') }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="amount">{{ __('Amount (RM)') }}</label>
                    <input type="number" id="amount" step="0.01" min="0.01" inputmode="decimal" name="amount" class="form-control" value="{{ old('amount') }}" required>
                </div>
                <div class="col-12 d-flex flex-wrap align-items-center gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bx bx-send me-1"></i> {{ __('Submit') }}</button>
                    <a href="{{ route('counter') }}" class="btn btn-outline-secondary"><i class="bx bx-arrow-back me-1"></i> {{ __('Back to counter') }}</a>
                    <small class="text-muted">{{ __('Money you paid for the shop. Waits for superadmin approval; if approved it is taken from this shift\'s sales. It is not an advance.') }}</small>
                </div>
            </form>
        </div>
    </div>
    @endif

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h5 class="mb-0">{{ __('Expense Records') }}</h5>
            <form method="get" class="d-flex gap-2">
                <select name="status" class="form-select no-select2" onchange="this.form.submit()">
                    <option value="">{{ __('All') }}</option>
                    @foreach(['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $s => $label)
                        <option value="{{ $s }}" @selected(request('status') == $s)>{{ __($label) }}</option>
                    @endforeach
                </select>
            </form>
        </div>
        <div class="card-datatable text-nowrap">
            <table class="table table-bordered" id="mytable">
                <thead>
                    <tr>
                        <th>{{ __('Date') }}</th>
                        <th>{{ __('Staff') }}</th>
                        <th>{{ __('Company') }}</th>
                        <th>{{ __('Description') }}</th>
                        <th>{{ __('Amount') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th>{{ __('Processed By') }}</th>
                        <th>{{ __('Processed At') }}</th>
                        @if(Auth::user()->role_id == 1)<th>{{ __('Action') }}</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @foreach($expenses as $e)
                    <tr>
                        <td data-order="{{ $e->spent_at?->timestamp }}">{{ $e->spent_at?->format('d M Y H:i') }}</td>
                        <td>{{ $e->user->name ?? '' }} <small class="text-muted">({{ $e->user->username ?? '' }})</small></td>
                        <td>{{ $e->company->company_code ?? '' }}</td>
                        <td style="white-space:normal; min-width:220px">{{ $e->description }}</td>
                        <td data-order="{{ $e->amount }}">{{ money($e->amount) }}</td>
                        <td>
                            @if($e->status == 'pending') <span class="badge bg-label-warning">{{ __('Pending') }}</span>
                            @elseif($e->status == 'approved') <span class="badge bg-label-success">{{ __('Approved') }}</span>
                            @else <span class="badge bg-label-danger">{{ __('Rejected') }}</span>
                                @if($e->reject_reason)<br><small>{{ $e->reject_reason }}</small>@endif
                            @endif
                        </td>
                        <td>{{ $e->approver->name ?? '' }}</td>
                        <td>{{ $e->status_at?->format('d M Y H:i') }}</td>
                        @if(Auth::user()->role_id == 1)
                        <td style="white-space:nowrap">
                            @if($e->status == 'pending')
                                <div class="d-flex gap-2">
                                    <form method="post" action="{{ route('expense.approve', $e) }}" class="m-0" onsubmit="return confirm(@json(__('Approve this expense? It will be taken from the shift sales.')))">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-success">{{ __('Approve') }}</button>
                                    </form>
                                    <form method="post" action="{{ route('expense.reject', $e) }}" class="m-0" onsubmit="var r = prompt(@json(__('Reject reason (optional):'))); if (r === null) return false; this.reject_reason.value = r; return true;">
                                        @csrf
                                        <input type="hidden" name="reject_reason">
                                        <button type="submit" class="btn btn-sm btn-danger">{{ __('Reject') }}</button>
                                    </form>
                                </div>
                            @endif
                        </td>
                        @endif
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
$(function(){
    $('#mytable').DataTable({
        dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6 d-flex justify-content-center justify-content-md-end"f>><"table-responsive"t><"row"<"col-sm-12 col-md-6"i><"col-sm-12 col-md-6"p>>',
        pageLength: 10,
        lengthMenu: [5, 10, 25, 50, 75, 100],
        order: [[0, 'desc']],
        @if(Auth::user()->role_id == 1)
        columnDefs: [{ orderable: false, targets: -1 }],
        @endif
    });
});
</script>
@endsection
