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
            font-family: 'Courier New', Courier, monospace;
            color: #000;
        }

        .receipt {
            width: 72mm;
            margin: 0 auto;
            padding: 4mm 3mm;
            background: #fff;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            font-size: 12px;
            line-height: 1.35;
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
            font-size: 14px;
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
            font-size: 15px;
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
</head>
<body>
    <button class="screen-btn" style="left: 20px; background:#444;" onclick="window.location.href='/counter'">
        {{ __('Back') }}
    </button>
    <button class="screen-btn" style="right: 20px; background:#000;" onclick="window.print()">
        {{ __('Print Receipt') }}
    </button>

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
