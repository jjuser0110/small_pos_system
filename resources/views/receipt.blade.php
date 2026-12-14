<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Receipt Preview') }}</title>
    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            padding: 70px 0 30px;
            background: #f5f5f5;
            /* plain sans-serif reads more clearly than Courier, on screen and on thermal paper; YaHei covers Chinese item names */
            font-family: Arial, Tahoma, 'Microsoft YaHei', 'Segoe UI', Helvetica, sans-serif;
            font-variant-numeric: tabular-nums;   /* digits the same width, so prices line up */
            color: #000;
        }

        .receipt {
            width: 72mm;
            margin: 0 auto;
            padding: 4mm 3mm;
            background: #fff;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            font-size: 13px;
            line-height: 1.4;
        }

        .center { text-align: center; }
        .right  { text-align: right; }
        .bold   { font-weight: bold; }

        .divider       { border-top: 1px dashed #000; margin: 6px 0; }
        .divider-solid { border-top: 1px solid #000;  margin: 6px 0; }

        .receipt-header {
            text-align: center;
            font-size: 12px;
            word-wrap: break-word;
        }

        .receipt-title {
            text-align: center;
            font-size: 16px;
            font-weight: bold;
            letter-spacing: 1px;
            margin: 4px 0;
        }

        /* label on the left, value on the right; value never wraps under the label */
        .row {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 6px;
        }
        .row > span:first-child { flex: 1 1 auto; min-width: 0; }
        .row > span:last-child  { flex: 0 0 auto; text-align: right; white-space: nowrap; }

        /* each item: full-width name, then "qty x price ...... total" */
        .item { margin-bottom: 5px; }
        .item-name {
            font-weight: bold;
            word-wrap: break-word;
            overflow-wrap: anywhere;
        }
        .item-detail { padding-left: 8px; }

        .grand-total {
            font-size: 17px;
            font-weight: bold;
            padding: 3px 0;
        }

        .receipt-footer {
            text-align: center;
            font-size: 12px;
            word-wrap: break-word;
        }

        .screen-btn {
            position: fixed;
            top: 20px;
            padding: 10px 18px;
            color: #fff;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            z-index: 999;
        }

        @media print {
            @page {
                margin: 0;
            }

            html, body {
                width: 72mm;
                margin: 0;
                padding: 0;
                background: #fff;
            }

            /* print the receipt only: no buttons, no shift timer */
            body > *:not(.receipt) { display: none !important; }

            .receipt {
                width: 72mm;
                margin: 0;
                padding: 0 1mm 4mm;
                box-shadow: none;
            }

            .row, .item { page-break-inside: avoid; }
        }
    </style>
    @include('layouts.print-paper')
    <style>
        .done-bar { position: fixed; left: 0; right: 0; bottom: 0; display: flex; gap: 10px; padding: 12px; background: rgba(255,255,255,.96); box-shadow: 0 -4px 18px rgba(0,0,0,.12); z-index: 50; }
        .done-btn { flex: 1; border: 0; border-radius: 12px; padding: 16px 12px; font-size: 18px; font-weight: 700; cursor: pointer; }
        .done-again { flex: 0 0 38%; background: #f1f5f2; color: #1f2a24; }
        .done-ok { background: #16a34a; color: #fff; box-shadow: 0 6px 16px rgba(22,163,74,.3); }
        body { padding-bottom: 90px; }
        @media print { .done-bar { display: none !important; } body { padding-bottom: 0; } }
    </style>
</head>
<body>
    @if(request()->boolean('print'))
        {{-- just paid at the checkout: print now, then "All done" returns to the counter --}}
        <div class="done-bar">
            <button class="done-btn done-again" onclick="window.print()">🖨 {{ __('Print again') }}</button>
            <button class="done-btn done-ok" id="allDoneBtn" onclick="window.location.href='/counter'">✓ {{ __('All done') }}</button>
        </div>
        <script>
            window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 300); });
            window.addEventListener('afterprint', function () { document.getElementById('allDoneBtn').focus(); });
        </script>
    @else
    <button class="screen-btn" style="left: 20px; background:#444;" onclick="window.location.href='/counter'">
        {{ __('Back') }}
    </button>
    <button class="screen-btn" style="right: 20px; background:#000;" onclick="window.print()">
        {{ __('Print Receipt') }}
    </button>
    @endif

    @php
        $subtotal = (float) ($order->total_price ?? 0);
        $discount = (float) ($order->discount ?? 0);
        $total    = (float) ($order->final_total ?? 0) ?: $subtotal - $discount;
    @endphp

    <div class="receipt print-paper">
        @if(!empty($receipt_setting->header))
            <div class="receipt-header">{!! nl2br(e($receipt_setting->header)) !!}</div>
            <div class="divider"></div>
        @endif

        <div class="receipt-title">{{ __('SALES RECEIPT') }}</div>

        <div class="row"><span>{{ __('Receipt No') }}</span><span class="bold">{{ $order->order_no ?? '' }}</span></div>
        <div class="row"><span>{{ __('Date') }}</span><span>{{ optional($order->created_at)->format('d/m/Y h:i A') }}</span></div>
        <div class="row"><span>{{ __('Cashier') }}</span><span>{{ $order->user->username ?? '' }}</span></div>

        <div class="divider"></div>

        @foreach($order->items as $item)
            <div class="item">
                <div class="item-name">{{ $item->displayName() }}</div>
                <div class="row item-detail">
                    <span>{{ rtrim(rtrim(number_format((float) ($item->quantity ?? 0), 2, '.', ''), '0'), '.') }} x {{ money($item->single_price ?? 0) }}</span>
                    <span>{{ money($item->total_price ?? 0) }}</span>
                </div>
            </div>
        @endforeach

        <div class="divider"></div>

        <div class="row"><span>{{ __('Items') }}</span><span>{{ $order->items->count() }}</span></div>
        @if($discount > 0)
            <div class="row"><span>{{ __('Subtotal') }}</span><span>{{ money($subtotal) }}</span></div>
            <div class="row"><span>{{ __('Discount') }}</span><span>-{{ money($discount) }}</span></div>
        @endif

        <div class="divider-solid"></div>
        <div class="row grand-total"><span>{{ __('TOTAL') }}</span><span>{{ money($total) }}</span></div>
        <div class="divider-solid"></div>

        <div class="row"><span>{{ __('Payment') }}</span><span class="bold">{{ $order->payment_method ?? '' }}</span></div>
        <div class="row"><span>{{ __('Amount Paid') }}</span><span>{{ money($order->amount_received ?? 0) }}</span></div>
        <div class="row bold"><span>{{ __('Change') }}</span><span>{{ money($order->change ?? 0) }}</span></div>

        @if(!empty($receipt_setting->footer))
            <div class="divider"></div>
            <div class="receipt-footer">{!! nl2br(e($receipt_setting->footer)) !!}</div>
        @endif
    </div>
@include('layouts.shift-timer')
</body>
</html>
