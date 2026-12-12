@extends('layouts.app')

@section('content')
@php
    $fromStr = $from->toDateString();
    $toStr = $to->toDateString();
@endphp
<div class="container-xxl flex-grow-1 container-p-y">
    <a href="{{ route('company_report.index', ['date_from' => $fromStr, 'date_to' => $toStr]) }}" class="btn btn-outline-secondary float-end mt-3 js-back-btn d-print-none" onclick="showLoading()"><i class="bx bx-arrow-back"></i> {{ __('Back') }}</a>
    <h4 class="py-3 breadcrumb-wrapper mb-4">
        <a class="text-muted fw-light" href="{{ route('company_report.index', ['date_from' => $fromStr, 'date_to' => $toStr]) }}">{{ __('Company Report') }} /</a>
        {{ $company->company_name }}
    </h4>

    <div class="card mb-4 d-print-none">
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
                <div class="col-md-6 d-flex gap-2">
                    <button class="btn btn-primary">{{ __('Filter') }}</button>
                    <button type="button" class="btn btn-outline-secondary" onclick="window.print()"><i class="bx bx-printer me-1"></i>{{ __('Print') }}</button>
                </div>
            </form>
        </div>
    </div>

    @include('layouts.stats', ['stats' => [
        ['label' => 'Orders',     'value' => $total->orders,          'icon' => 'bx-receipt'],
        ['label' => 'Items Sold', 'value' => $total->items + 0,       'icon' => 'bx-cart'],
        ['label' => 'Sales',      'value' => money($total->sales),    'icon' => 'bx-trending-up'],
        ['label' => 'Refunds',    'value' => money($total->refunds),  'icon' => 'bx-undo'],
        ['label' => 'Advances',   'value' => money($total->advances), 'icon' => 'bx-wallet'],
        ['label' => 'Expenses',   'value' => money($total->expenses), 'icon' => 'bx-shopping-bag'],
        ['label' => 'Net',        'value' => money($total->net),      'icon' => 'bx-money', 'main' => true],
    ]])

    <div class="card">
        <div class="card-header d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
            <div>
                <h5 class="card-title mb-0">{{ __('Items') }}</h5>
                <small class="text-muted">{{ $company->branch->branch_name ?? '' }} · {{ $from->translatedFormat('j M Y') }} – {{ $to->translatedFormat('j M Y') }}</small>
            </div>
            <input type="search" id="findItem" class="form-control d-print-none" style="max-width:280px" placeholder="{{ __('Find in this list: barcode or item name') }}">
        </div>
        <div class="table-responsive">
            <table class="table mb-0" id="itemTable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>{{ __('Item') }}</th>
                        <th>{{ __('Barcode') }}</th>
                        <th class="text-end">{{ __('Qty Sold') }}</th>
                        <th class="text-end">{{ __('Refund qty') }}</th>
                        <th class="text-end">{{ __('Sales') }}</th>
                        <th class="text-end">{{ __('Refunds') }}</th>
                        <th class="text-end">{{ __('Net') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($items as $i => $item)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td class="js-name">{{ $item->name }}</td>
                        <td class="js-code">{{ $item->barcode }}</td>
                        <td class="text-end">{{ $item->qty + 0 }} <small class="text-muted">{{ $item->unit }}</small></td>
                        <td class="text-end">{{ $item->refund_qty ? $item->refund_qty + 0 : '' }}</td>
                        <td class="text-end">{{ money($item->sales) }}</td>
                        <td class="text-end">{{ $item->refunds ? money($item->refunds) : '' }}</td>
                        <td class="text-end fw-bold">{{ money($item->net) }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">{{ __('No items sold') }}</td></tr>
                    @endforelse
                </tbody>
                @if($items->isNotEmpty())
                <tfoot>
                    <tr>
                        <th colspan="3">{{ __('Total') }}</th>
                        <th class="text-end"></th>
                        <th class="text-end"></th>
                        <th class="text-end">{{ money($items->sum('sales')) }}</th>
                        <th class="text-end">{{ money($items->sum('refunds')) }}</th>
                        <th class="text-end">{{ money($items->sum('net')) }}</th>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    // find an item in the list (only hides rows)
    document.getElementById('findItem').addEventListener('input', function () {
        var q = this.value.trim().toLowerCase();
        document.querySelectorAll('#itemTable tbody tr').forEach(function (tr) {
            var text = ((tr.querySelector('.js-name') || {}).textContent || '') + ' ' + ((tr.querySelector('.js-code') || {}).textContent || '');
            tr.style.display = !q || text.toLowerCase().includes(q) ? '' : 'none';
        });
    });
</script>
@endsection
