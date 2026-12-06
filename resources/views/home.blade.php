@extends('layouts.app')

@section('content')

    <!-- Content -->

<div class="container-xxl flex-grow-1 container-p-y">
    @php
        $hour = now()->hour;
        $greeting = $hour < 12 ? __('Good morning') : ($hour < 18 ? __('Good afternoon') : __('Good evening'));
        $me = Auth::user();
    @endphp
    {{-- welcome banner --}}
    <div class="fs-welcome mb-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <div class="small opacity-75 mb-1">{{ now()->translatedFormat('l, j F Y') }}</div>
                <h3>{{ $greeting }}, {{ $me->name ?: $me->username }}</h3>
                <div>
                    <span class="fs-chip"><i class="bx bx-user"></i> {{ __($me->role->title ?? '') }}</span>
                    @if($overview)
                        <span class="fs-chip"><i class="bx bx-buildings"></i> {{ $overview['company']->company_code ?? __('All companies') }}</span>
                    @elseif($workingCompany)<span class="fs-chip"><i class="bx bx-buildings"></i> {{ $workingCompany->company_code }}</span>@endif
                    @if($me->branch)<span class="fs-chip"><i class="bx bx-git-branch"></i> {{ $me->branch->branch_code }}</span>@endif
                    <span class="fs-chip"><i class="bx bx-id-card"></i> {{ $me->username }}</span>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('counter') }}" class="btn btn-light"><i class="bx bx-store me-1"></i> {{ __('Go to Counter') }}</a>
                @if(!$me->isStaff())
                    <a href="{{ route('batch.create') }}" class="btn btn-ghost"><i class="bx bx-package me-1"></i> {{ __('Add Stock') }}</a>
                    <a href="{{ route('product.index') }}" class="btn btn-ghost"><i class="bx bx-purchase-tag-alt me-1"></i> {{ __('Item List') }}</a>
                @endif
            </div>
        </div>
    </div>

    <div class="row">
        @if($expiry && ($expiry[0] || $expiry[1]))
        <div class="col-sm-6 col-lg-3 mb-4">
            <a href="{{ route('expiring_stock.index') }}" class="card card-border-shadow-{{ $expiry[0] ? 'danger' : 'warning' }} h-100 text-body">
            <div class="card-body">
                <div class="d-flex align-items-center mb-2 pb-1">
                    <i class="bx bx-time-five bx-sm me-2 text-{{ $expiry[0] ? 'danger' : 'warning' }}"></i>
                    <h4 class="mb-0">{{ __('Expiring Stock') }}</h4>
                </div>
                @if($expiry[0])<p class="mb-1 text-danger fw-semibold">{{ $expiry[0] }} stock {{ Str::plural('row', $expiry[0]) }} already expired</p>@endif
                @if($expiry[1])<p class="mb-1">{{ $expiry[1] }} expiring within {{ \App\Http\Controllers\ExpiringStockController::DEFAULT_DAYS }} days</p>@endif
                <small class="text-muted">{{ __('Tap to see the list') }}</small>
            </div>
            </a>
        </div>
        @endif
        @if(Auth::user()->isStaff())
        <div class="col-sm-6 col-lg-4 mb-4">
            <div class="card card-border-shadow-primary h-100">
            <div class="card-body">
                <div class="d-flex align-items-center mb-2 pb-1">
                <h4 class="ms-1 mb-0">{{ __('Today\'s Check-in') }}</h4>
                </div>
                <p class="mb-1">{{ __('Checked in at') }}: <b>{{ $workingCompany->company_name ?? '-' }}</b> ({{ $workingCompany->company_code ?? '' }})</p>
                <p class="mb-1">{{ __('Login time') }}: <b>{{ $attendance ? \Carbon\Carbon::parse($attendance->clock_in)->format('d M Y, H:i') : '-' }}</b></p>
                @if($shiftWindow)
                    <p class="mb-0">{{ __('Shift') }}: <b>{{ $shiftWindow->shift }}</b> {{ $shiftWindow->start->format('H:i') }} – {{ $shiftWindow->end->format('H:i') }}
                        <br><small class="text-muted">Auto logout at {{ $shiftWindow->logoutAt->format('H:i') }}</small></p>
                @endif
            </div>
            </div>
        </div>
        @endif
    </div>
    <div class="row">
        <div class="col-sm-12 col-lg-12 mb-12" style="margin-bottom:20px">
            <button class="btn btn-primary" style="float:right;" onclick="confirmClosing()">{{ __('Closing') }}</button>

            @if(Auth::user()->isStaff())
                <a class="btn btn-warning" style="float:right;margin-right:10px" href="{{ route('staff_borrow.index') }}">{{ __('Advance') }}</a>
                <a class="btn btn-outline-warning" style="float:right;margin-right:10px" href="{{ route('expense.index') }}">{{ __('Expenses') }}</a>
            @endif
        </div>

            @foreach(\App\Http\Controllers\NotificationController::itemsFor(Auth::user()) as $note)
                <div class="col-12"><div class="alert alert-warning d-flex justify-content-between align-items-center">
                    <span><i class="bx bx-bell me-1"></i> {{ $note['text'] }}</span>
                    <a href="{{ $note['url'] }}" class="btn btn-sm btn-warning">{{ __('Open') }}</a>
                </div></div>
            @endforeach

            @if($errors->any())
                <div class="col-12"><div class="alert alert-danger">{{ $errors->first() }}</div></div>
            @endif
        @if($overview)
        <div class="col-12 mb-2">
            <h5 class="mb-0">{{ __('Today') }} {{ $overview['date'] }} · {{ $overview['company']->company_name ?? __('All companies') }}</h5>
            <small class="text-muted">{{ $overview['shift_count'] }} {{ __('shifts') }}@if($overview['open_count']) ({{ $overview['open_count'] }} {{ __('still open') }})@endif</small>
        </div>
        @elseif($shift_data)
        <div class="col-12 mb-2"><h5 class="mb-0">Current shift: {{ $shift_data->shift }} {{ $shift_data->work_date }}</h5></div>
        @endif
        @foreach([
            ['Orders', $shift_data->total_order_count ?? 0, false, 'bx-receipt'],
            ['Items Sold', $shift_data->total_item_count ?? 0, false, 'bx-cart'],
            ['Sales', $shift_data->total_order_amount ?? 0, true, 'bx-trending-up'],
            ['Refunds', $shift_data->refund_amount ?? 0, true, 'bx-undo'],
            ['Advances', $shift_data->advance_amount ?? 0, true, 'bx-wallet'],
            ['Expenses', $shift_data->expense_amount ?? 0, true, 'bx-receipt'],
            ['Net', $shift_data ? $shift_data->netAmount() : 0, true, 'bx-money'],
        ] as [$label, $value, $money, $icon])
        <div class="col-6 col-md-4 col-xxl-2 mb-4">
            <div class="card h-100"><div class="card-body p-3">
                <div class="fs-stat">
                    <span class="fs-stat-icon"><i class="bx {{ $icon }}"></i></span>
                    <div class="min-w-0">
                        <div class="fs-stat-label">{{ __($label) }}</div>
                        <div class="fs-stat-value">{{ $money ? money($value) : $value + 0 }}</div>
                    </div>
                </div>
            </div></div>
        </div>
        @endforeach
        @if($shift_data)
            @foreach($shift_data->items as $item)
            <div class="col-6 col-md-2 mb-4">
                <div class="card h-100"><div class="card-body p-3">
                    <small class="text-muted">{{ strtoupper($item->payment_method ?? '') }}</small>
                    <div class="fs-5 fw-semibold">{{ money($item->amount ?? 0) }}</div>
                </div></div>
            </div>
            @endforeach
            <div class="col-12 text-muted mb-3">First sale: {{ $shift_data->first_sale_time ?? '-' }}</div>
        @endif
    </div>
    <!--/ Card Border Shadow -->
</div>


<!-- / Content -->

@endsection
@section('page-js')
@endsection
@section('scripts')
<script>
    function confirmClosing() {
        if (!confirm('Are you sure you want to close your shift?')) return;

        var now = new Date();
        var pad = function (n) { return String(n).padStart(2, '0'); };
        var time = now.getFullYear() + '-' + pad(now.getMonth() + 1) + '-' + pad(now.getDate()) + ' ' +
                   pad(now.getHours()) + ':' + pad(now.getMinutes()) + ':' + pad(now.getSeconds());

        if (confirm('Your shift will be recorded as closed : ' + time + '.\n\nAre you sure you want to end your shift?\n\nYOU WILL BE LOGGED OUT.')) {
            showLoading();
            window.location.href = '{{ route('shift_closing') }}';
        }
    }
</script>
@endsection
