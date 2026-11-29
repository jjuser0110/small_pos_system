<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Shift Report {{ $date_from }} – {{ $date_to }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 12px; color: #000; margin: 20px; }
        h2 { margin: 0 0 4px; }
        .meta { margin-bottom: 14px; line-height: 1.6; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #333; padding: 5px 7px; }
        th { background: #eee; text-align: left; }
        td.num, th.num { text-align: right; }
        tfoot td { font-weight: bold; background: #f5f5f5; }
        .footer { margin-top: 14px; font-size: 11px; color: #555; }
        .no-print { margin-bottom: 15px; }
        @media print { .no-print { display: none; } body { margin: 0; } thead { display: table-header-group; } tr { page-break-inside: avoid; } }
    </style>
</head>
<body>
    <div class="no-print">
        <button onclick="window.print()">{{ __('Print') }}</button>
        <button onclick="window.close()">{{ __('Close') }}</button>
    </div>

    <h2>{{ __('Shift Report') }}</h2>
    <div class="meta">
        <div><b>{{ __('Shift date') }}:</b> {{ $date_from }} – {{ $date_to }}</div>
        <div><b>{{ __('Shift') }}:</b> {{ $shift ?: 'All' }}</div>
    </div>

    <table>
        <thead>
            <tr>
                <th>{{ __('Date') }}</th><th>{{ __('Shift') }}</th><th>{{ __('Staff') }}</th><th>{{ __('Company') }}</th>
                <th class="num">{{ __('Orders') }}</th><th class="num">{{ __('Items') }}</th><th class="num">{{ __('Sales') }}</th>
                <th class="num">{{ __('Refunds') }}</th><th class="num">{{ __('Advances') }}</th><th class="num">{{ __('Expenses') }}</th><th class="num">{{ __('Net') }}</th>
                @foreach($totals['methods']->keys() as $m)<th class="num">{{ $m }}</th>@endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($shift_closing as $row)
            <tr>
                <td>{{ $row->work_date }}</td>
                <td>{{ $row->shift }}</td>
                <td>{{ $row->user->name ?? '' }}</td>
                <td>{{ $row->company_code }}</td>
                <td class="num">{{ $row->total_order_count + 0 }}</td>
                <td class="num">{{ $row->total_item_count + 0 }}</td>
                <td class="num">{{ money($row->total_order_amount) }}</td>
                <td class="num">{{ money($row->refund_amount) }}</td>
                <td class="num">{{ money($row->advance_amount) }}</td>
                <td class="num">{{ money($row->expense_amount) }}</td>
                <td class="num">{{ money($row->netAmount()) }}</td>
                @foreach($totals['methods']->keys() as $m)
                    <td class="num">{{ money($row->items->where('payment_method', $m)->sum('amount')) }}</td>
                @endforeach
            </tr>
            @empty
            <tr><td colspan="{{ 11 + $totals['methods']->count() }}" style="text-align:center">{{ __('No shifts found') }}</td></tr>
            @endforelse
        </tbody>
        @if($shift_closing->count())
        <tfoot>
            <tr>
                <td colspan="4" class="num">{{ __('Total') }}</td>
                <td class="num">{{ $totals['orders'] + 0 }}</td>
                <td class="num">{{ $totals['items'] + 0 }}</td>
                <td class="num">{{ money($totals['sales']) }}</td>
                <td class="num">{{ money($totals['refunds']) }}</td>
                <td class="num">{{ money($totals['advances']) }}</td>
                <td class="num">{{ money($totals['expenses']) }}</td>
                <td class="num">{{ money($totals['net']) }}</td>
                @foreach($totals['methods'] as $amount)<td class="num">{{ money($amount) }}</td>@endforeach
            </tr>
        </tfoot>
        @endif
    </table>

    <div class="footer">Printed by {{ $login_user->name ?? $login_user->username }} on {{ now()->format('d/m/Y h:i A') }}</div>
    <script>window.onload = function () { window.print(); };</script>
</body>
</html>
