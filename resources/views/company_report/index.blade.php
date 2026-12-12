@extends('layouts.app')

@section('content')
@php
    $fromStr = $from->toDateString();
    $toStr = $to->toDateString();
    $cols = ['orders' => 'Orders', 'items' => 'Items Sold', 'sales' => 'Sales', 'refunds' => 'Refunds',
             'advances' => 'Advances', 'expenses' => 'Expenses', 'net' => 'Net'];
    $money = ['sales', 'refunds', 'advances', 'expenses', 'net'];
    $cell = fn ($row, $k) => in_array($k, $money, true) ? money($row->$k) : ($row->$k + 0);
@endphp
<div class="container-xxl flex-grow-1 container-p-y">
    <h4 class="py-3 breadcrumb-wrapper mb-4">
        <a class="text-muted fw-light" href="{{ route('home') }}">{{ __('Home') }} /</a> {{ __('Company Report') }}
    </h4>

    <div class="card mb-4">
        <div class="card-body">
            <form method="get" class="row g-3 align-items-end">
                <div class="col-6 col-md-3">
                    <label class="form-label" for="date_from">{{ __('From') }}</label>
                    <input type="date" id="date_from" name="date_from" class="form-control" value="{{ $fromStr }}">
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label" for="date_to">{{ __('To') }}</label>
                    <input type="date" id="date_to" name="date_to" class="form-control" value="{{ $toStr }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="branch_id">{{ __('Branch') }}</label>
                    <select id="branch_id" name="branch_id" class="form-select" @disabled($branchLocked ?? false)>
                        @unless($branchLocked ?? false)<option value="">{{ __('All branches') }}</option>@endunless
                        @foreach($branches as $b)
                            <option value="{{ $b->id }}" @selected(($branchLocked ?? false) || request('branch_id') == $b->id)>{{ $b->branch_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button class="btn btn-primary flex-fill">{{ __('Filter') }}</button>
                    <a href="{{ route('company_report.index') }}" class="btn btn-outline-secondary">{{ __('Reset') }}</a>
                </div>
            </form>
        </div>
    </div>

    {{-- overall --}}
    @include('layouts.stats', ['stats' => [
        ['label' => 'Orders',     'value' => $total->orders,             'icon' => 'bx-receipt'],
        ['label' => 'Items Sold', 'value' => $total->items + 0,          'icon' => 'bx-cart'],
        ['label' => 'Sales',      'value' => money($total->sales),       'icon' => 'bx-trending-up'],
        ['label' => 'Refunds',    'value' => money($total->refunds),     'icon' => 'bx-undo'],
        ['label' => 'Advances',   'value' => money($total->advances),    'icon' => 'bx-wallet'],
        ['label' => 'Expenses',   'value' => money($total->expenses),    'icon' => 'bx-shopping-bag'],
        ['label' => 'Net',        'value' => money($total->net),         'icon' => 'bx-money', 'main' => true],
    ]])

    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">{{ __('Companies') }}</h5>
            <small class="text-muted">{{ $from->translatedFormat('j M Y') }} – {{ $to->translatedFormat('j M Y') }} · {{ __('Click a company to see its items.') }}</small>
        </div>
        <div class="table-responsive">
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th>{{ __('Company') }}</th>
                        @foreach($cols as $label)<th class="text-end">{{ __($label) }}</th>@endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse($groups as $g)
                        <tr><td colspan="{{ count($cols) + 1 }}" class="fw-bold text-uppercase small text-muted pt-3" style="background:var(--fs-head)"><i class="bx bx-git-branch me-1"></i>{{ $g->branch->branch_name ?? __('Branch') }}</td></tr>
                        @foreach($g->companies as $row)
                        <tr>
                            <td>
                                <a href="{{ route('company_report.show', [$row->id, 'date_from' => $fromStr, 'date_to' => $toStr]) }}" class="fw-semibold">
                                    {{ $row->company->company_name ?? __('Company') . ' #' . $row->id }}
                                </a>
                                <small class="text-muted">{{ $row->company->company_code ?? '' }}</small>
                            </td>
                            @foreach($cols as $k => $label)
                                <td class="text-end {{ $k === 'net' ? 'fw-bold' : '' }}">{{ $cell($row, $k) }}</td>
                            @endforeach
                        </tr>
                        @endforeach
                        @if($g->companies->count() > 1)
                        <tr class="fw-semibold">
                            <td>{{ $g->branch->branch_name ?? '' }} {{ __('Total') }}</td>
                            @foreach($cols as $k => $label)<td class="text-end">{{ $cell($g->total, $k) }}</td>@endforeach
                        </tr>
                        @endif
                    @empty
                        <tr><td colspan="{{ count($cols) + 1 }}" class="text-center text-muted py-4">{{ __('No sales in this period.') }}</td></tr>
                    @endforelse
                </tbody>
                @if($groups->isNotEmpty())
                <tfoot>
                    <tr>
                        <th>{{ __('Total') }}</th>
                        @foreach($cols as $k => $label)<th class="text-end">{{ $cell($total, $k) }}</th>@endforeach
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
@endsection
