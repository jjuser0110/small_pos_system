<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Shift Report {{ $date_from }} – {{ $date_to }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 70px 0 30px;
            background: #f5f5f5;
            font-family: Arial, Tahoma, 'Microsoft YaHei', 'Segoe UI', Helvetica, sans-serif; font-variant-numeric: tabular-nums;
            color: #000;
        }
        .slip {
            margin: 0 auto;
            padding: 4mm 3mm;
            background: #fff;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            font-size: 13px;
            line-height: 1.4;
        }
        .title { text-align: center; font-size: 16px; font-weight: bold; letter-spacing: 1px; margin-bottom: 4px; }
        .bold { font-weight: bold; }
        .small { font-size: 0.9em; }
        .divider       { border-top: 1px dashed #000; margin: 6px 0; }
        .divider-solid { border-top: 1px solid #000;  margin: 6px 0; }
        .row { display: flex; justify-content: space-between; align-items: baseline; gap: 6px; }
        .row > span:first-child { flex: 1 1 auto; min-width: 0; overflow-wrap: anywhere; }
        .row > span:last-child  { flex: 0 0 auto; text-align: right; white-space: nowrap; }
        .indent { padding-left: 8px; }
        .shift-head { font-weight: bold; overflow-wrap: anywhere; }
        .net { font-size: 16px; font-weight: bold; }
        .footer { text-align: center; font-size: 11px; }
        .screen-btn {
            position: fixed; top: 20px; padding: 10px 18px; color: #fff; border: none;
            border-radius: 6px; cursor: pointer; font-size: 14px; z-index: 999;
        }
        @media print {
            body > *:not(.slip) { display: none !important; }
            .slip { padding: 2mm 1mm 4mm; }
            .shift-block, .row { page-break-inside: avoid; }
        }
    </style>
    @include('layouts.print-paper')
</head>
<body>
    <button class="screen-btn" style="left: 20px; background:#444;" onclick="window.close()">{{ __('Close') }}</button>
    <button class="screen-btn" style="right: 20px; background:#000;" onclick="window.print()">{{ __('Print') }}</button>

    <div class="slip print-paper">
        <div class="title">{{ __('Shift Report') }}</div>
        <div class="row"><span>{{ __('Shift date') }}</span><span>{{ $date_from }}@if($date_to != $date_from) – {{ $date_to }}@endif</span></div>
        <div class="row"><span>{{ __('Shift') }}</span><span>{{ $shift ?: 'All' }}</span></div>

        @forelse($shift_closing as $row)
            <div class="divider"></div>
            <div class="shift-block">
                <div class="shift-head">{{ $row->work_date }} {{ $row->shift }} · {{ $row->user->name ?? '' }}@if($row->company_code) ({{ $row->company_code }})@endif</div>
                <div class="indent">
                    <div class="row"><span>{{ __('Orders') }}</span><span>{{ $row->total_order_count + 0 }}</span></div>
                    <div class="row"><span>{{ __('Items') }}</span><span>{{ $row->total_item_count + 0 }}</span></div>
                    <div class="row"><span>{{ __('Sales') }}</span><span>{{ money($row->total_order_amount) }}</span></div>
                    @if($row->refund_amount > 0)<div class="row"><span>{{ __('Refunds') }}</span><span>-{{ money($row->refund_amount) }}</span></div>@endif
                    @if($row->advance_amount > 0)<div class="row"><span>{{ __('Advances') }}</span><span>-{{ money($row->advance_amount) }}</span></div>@endif
                    @if($row->expense_amount > 0)<div class="row"><span>{{ __('Expenses') }}</span><span>-{{ money($row->expense_amount) }}</span></div>@endif
                    <div class="row bold"><span>{{ __('Net') }}</span><span>{{ money($row->netAmount()) }}</span></div>
                    @foreach($totals['methods']->keys() as $m)
                        @php $amt = $row->items->where('payment_method', $m)->sum('amount'); @endphp
                        @if($amt != 0)<div class="row small"><span>{{ $m }}</span><span>{{ money($amt) }}</span></div>@endif
                    @endforeach
                </div>
            </div>
        @empty
            <div class="divider"></div>
            <div style="text-align:center">{{ __('No shifts found') }}</div>
        @endforelse

        @if($shift_closing->count() > 1)
            <div class="divider-solid"></div>
            <div class="bold">{{ __('Total') }} ({{ $shift_closing->count() }} {{ __('shifts') }})</div>
            <div class="row"><span>{{ __('Orders') }}</span><span>{{ $totals['orders'] + 0 }}</span></div>
            <div class="row"><span>{{ __('Items') }}</span><span>{{ $totals['items'] + 0 }}</span></div>
            <div class="row"><span>{{ __('Sales') }}</span><span>{{ money($totals['sales']) }}</span></div>
            <div class="row"><span>{{ __('Refunds') }}</span><span>-{{ money($totals['refunds']) }}</span></div>
            <div class="row"><span>{{ __('Advances') }}</span><span>-{{ money($totals['advances']) }}</span></div>
            <div class="row"><span>{{ __('Expenses') }}</span><span>-{{ money($totals['expenses']) }}</span></div>
            <div class="row net"><span>{{ __('Net') }}</span><span>{{ money($totals['net']) }}</span></div>
            @foreach($totals['methods'] as $m => $amount)
                <div class="row small"><span>{{ $m }}</span><span>{{ money($amount) }}</span></div>
            @endforeach
        @endif

        <div class="divider-solid"></div>
        <div class="footer">{{ __('Printed by') }} {{ $login_user->name ?? $login_user->username }}<br>{{ now()->format('d/m/Y h:i A') }}</div>
    </div>

    <script>
        window.onload = function () { window.print(); };
    </script>
</body>
</html>
