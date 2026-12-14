<!DOCTYPE html>
<html lang="{{ \App\Support\Preferences::htmlLang() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Shift Report') }} - {{ $shift->user->name ?? '' }}</title>
    <style>
        body { margin: 0; padding: 70px 0 110px; background: #eef1ef; font-family: Arial, Tahoma, 'Microsoft YaHei', 'Segoe UI', Helvetica, sans-serif; font-variant-numeric: tabular-nums; color: #000; }
        .slip { width: 72mm; margin: 0 auto; padding: 4mm 3mm 6mm; background: #fff; box-shadow: 0 4px 18px rgba(0,0,0,.12); font-size: 13px; line-height: 1.4; }
        .center { text-align: center; }
        .bold { font-weight: bold; }
        .title { font-size: 17px; font-weight: bold; margin: 2px 0; }
        .divider { border-top: 1px dashed #000; margin: 6px 0; }
        .divider-solid { border-top: 1px solid #000; margin: 6px 0; }
        .row { display: flex; justify-content: space-between; gap: 6px; }
        .row > span:first-child { flex: 1 1 auto; min-width: 0; }
        .row > span:last-child { flex: 0 0 auto; text-align: right; white-space: nowrap; }
        .sub { padding-left: 8px; font-size: 11px; }
        .big { font-size: 17px; font-weight: bold; }
        .muted { color: #444; font-size: 11px; }
        .sign { display: flex; gap: 10px; margin-top: 22px; }
        .sign div { flex: 1; border-top: 1px solid #000; padding-top: 3px; text-align: center; font-size: 11px; }

        .done-bar { position: fixed; left: 0; right: 0; bottom: 0; display: flex; gap: 10px; padding: 12px; background: rgba(255,255,255,.96); box-shadow: 0 -4px 18px rgba(0,0,0,.12); z-index: 50; font-family: 'Segoe UI', Arial, sans-serif; }
        .done-btn { flex: 1; border: 0; border-radius: 12px; padding: 16px 12px; font-size: 18px; font-weight: 700; cursor: pointer; text-decoration: none; text-align: center; }
        .done-again { flex: 0 0 38%; background: #f1f5f2; color: #1f2a24; }
        .done-ok { background: #16a34a; color: #fff; box-shadow: 0 6px 16px rgba(22,163,74,.3); }
        .closed-note { max-width: 420px; margin: 0 auto 12px; text-align: center; font: 600 15px 'Segoe UI', Arial, sans-serif; color: #15803d; }

        @media print {
            body { padding: 0; background: #fff; }
            body > *:not(.slip) { display: none !important; }
            .slip { box-shadow: none; margin: 0; }
        }
    </style>
    @include('layouts.print-paper')
</head>
<body>
    @if($justClosed)
        <div class="closed-note">✓ {{ __('Shift closed. You have been logged out.') }}</div>
    @endif

    @php
        $p = $profit;
        $methods = $shift->items;
        $approvedAdvances = $advances->where('status', 'approved');
        $approvedExpenses = $expenses->where('status', 'approved');
        $waiting = $advances->where('status', 'pending')->count() + $expenses->where('status', 'pending')->count();
    @endphp
    <div class="slip print-paper">
        <div class="center">
            <div class="title">{{ $shift->company->company_name ?? 'FsMart' }}</div>
            <div class="muted">{{ $shift->branch->branch_name ?? '' }}</div>
            <div class="divider"></div>
            <div class="bold">{{ __('SHIFT REPORT') }}</div>
        </div>
        <div class="divider"></div>

        <div class="row"><span>{{ __('Staff') }}</span><span>{{ $shift->user->name ?? '' }}</span></div>
        <div class="row"><span>{{ __('Shift') }}</span><span>{{ $shift->shift ? $shift->shift . ' · ' : '' }}{{ $shift->work_date }}</span></div>
        <div class="row"><span>{{ __('Opened') }}</span><span>{{ $shift->created_at?->format('d/m/Y H:i') }}</span></div>
        @if($shift->first_sale_time)
        <div class="row"><span>{{ __('First sale') }}</span><span>{{ \Carbon\Carbon::parse($shift->first_sale_time)->format('d/m/Y H:i') }}</span></div>
        @endif
        <div class="row"><span>{{ __('Closed') }}</span><span>{{ $shift->closing_time ? \Carbon\Carbon::parse($shift->closing_time)->format('d/m/Y H:i') : __('Not closed') }}</span></div>
        <div class="divider"></div>

        <div class="row"><span>{{ __('Orders') }}</span><span>{{ (int) $shift->total_order_count }}</span></div>
        <div class="row"><span>{{ __('Items Sold') }}</span><span>{{ $shift->total_item_count + 0 }}</span></div>
        <div class="row bold"><span>{{ __('Sales') }}</span><span>{{ money($shift->total_order_amount) }}</span></div>
        <div class="row"><span>- {{ __('Refunds') }}</span><span>{{ money($shift->refund_amount) }}</span></div>
        <div class="row"><span>- {{ __('Advances') }}</span><span>{{ money($shift->advance_amount) }}</span></div>
        @foreach($approvedAdvances as $a)
            <div class="row sub"><span>{{ $a->user->name ?? '' }}{{ $a->reason ? ': ' . $a->reason : '' }}</span><span>{{ money($a->amount) }}</span></div>
        @endforeach
        <div class="row"><span>- {{ __('Expenses') }}</span><span>{{ money($shift->expense_amount) }}</span></div>
        @foreach($approvedExpenses as $e)
            <div class="row sub"><span>{{ $e->description }}</span><span>{{ money($e->amount) }}</span></div>
        @endforeach
        <div class="divider-solid"></div>
        <div class="row big"><span>{{ __('Net to hand over') }}</span><span>{{ money($shift->netAmount()) }}</span></div>
        <div class="divider-solid"></div>

        @if($methods->isNotEmpty())
            <div class="bold">{{ __('By payment method') }}</div>
            @foreach($methods as $m)
                <div class="row"><span>{{ strtoupper($m->payment_method ?? '') }}</span><span>{{ money($m->amount) }}</span></div>
            @endforeach
            <div class="divider"></div>
        @endif

        <!-- <div class="bold">{{ __('Profit') }}</div>
        <div class="row"><span>{{ __('Net Sales') }}</span><span>{{ money($p['net_sales']) }}</span></div>
        <div class="row"><span>- {{ __('Capital') }}</span><span>{{ money($p['cost']) }}</span></div>
        <div class="row bold"><span>{{ __('Gross Profit') }}</span><span>{{ money($p['profit']) }}</span></div> -->

        @if($waiting)
            <div class="divider"></div>
            <div class="muted">{{ __(':count advance / expense request(s) still waiting for approval are not counted above.', ['count' => $waiting]) }}</div>
        @endif

        <div class="sign">
            <div>{{ __('Staff') }}</div>
            <div>{{ __('Checked by') }}</div>
        </div>
        <div class="center muted" style="margin-top:8px">{{ __('Printed') }} {{ now()->format('d/m/Y H:i') }}</div>
    </div>

    <div class="done-bar">
        <button class="done-btn done-again" onclick="window.print()">🖨 {{ $autoPrint ? __('Print again') : __('Print') }}</button>
        <a class="done-btn done-ok" id="allDoneBtn" href="{{ $doneUrl }}">✓ {{ __('All done') }}</a>
    </div>
    @if($autoPrint)
    <script>
        window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 300); });
        window.addEventListener('afterprint', function () { document.getElementById('allDoneBtn').focus(); });
    </script>
    @endif
</body>
</html>
