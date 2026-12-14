<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Report - {{ now()->format('Y-m-d') }}</title>
    @php
        // 3.0000 -> 3, 2.5000 -> 2.5
        $qty = fn ($n) => rtrim(rtrim(number_format((float) $n, 4, '.', ''), '0'), '.');
        // one block per branch + company, so they don't need their own columns
        $groups = $itemTotals->groupBy(fn ($i) => ($i->branch->branch_name ?? '') . '|' . ($i->company->company_name ?? ''));
    @endphp
    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            padding: 70px 0 30px;
            background: #f5f5f5;
            font-family: Arial, Tahoma, 'Microsoft YaHei', 'Segoe UI', Helvetica, sans-serif; font-variant-numeric: tabular-nums;
            color: #000;
        }

        .paper {
            width: 72mm;
            margin: 0 auto;
            padding: 4mm 3mm;
            background: #fff;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            font-size: 13px;
            line-height: 1.4;
        }

        .title { text-align: center; font-size: 17px; font-weight: bold; letter-spacing: 1px; }
        .bold { font-weight: bold; }
        .divider       { border-top: 1px dashed #000; margin: 6px 0; }
        .divider-solid { border-top: 1px solid #000;  margin: 6px 0; }

        /* label left, value right; the value never wraps */
        .row { display: flex; justify-content: space-between; align-items: baseline; gap: 6px; }
        .row > span:first-child { flex: 1 1 auto; min-width: 0; overflow-wrap: anywhere; }
        .row > span:last-child  { flex: 0 0 auto; text-align: right; white-space: nowrap; }

        .meta-line { overflow-wrap: anywhere; }

        .group-head {
            font-weight: bold;
            text-transform: uppercase;
            margin: 8px 0 4px;
            overflow-wrap: anywhere;
        }

        .item { margin-bottom: 5px; }
        .item-name { overflow-wrap: anywhere; }
        .item-detail { padding-left: 8px; }

        .subtotal { font-weight: bold; padding-top: 2px; }
        .grand { font-size: 16px; font-weight: bold; }
        .footer { text-align: center; font-size: 11px; margin-top: 8px; }

        .screen-btn {
            position: fixed; top: 20px; padding: 10px 18px; color: #fff; border: none;
            border-radius: 6px; cursor: pointer; font-size: 14px; z-index: 999;
        }

        @media print {
            @page { margin: 0; }
            html, body { width: 72mm; margin: 0; padding: 0; background: #fff; }
            body > *:not(.paper) { display: none !important; }
            .paper { width: 72mm; margin: 0; padding: 0 1mm 4mm; box-shadow: none; }
            .item, .row { page-break-inside: avoid; }
        }
    </style>
    @include('layouts.print-paper')
</head>
<body>
    <button class="screen-btn" style="left: 20px; background:#444;" onclick="window.close()">{{ __('Close') }}</button>
    <button class="screen-btn" style="right: 20px; background:#000;" onclick="window.print()">{{ __('Print') }}</button>

    <div class="paper print-paper">
        <div class="title">{{ __('SALES REPORT') }}</div>
        <div class="divider"></div>

        <div class="meta-line"><span class="bold">{{ __('From') }}:</span> {{ $date_from->format('d/m/Y h:i A') }}</div>
        <div class="meta-line"><span class="bold">{{ __('To') }}:</span> {{ $date_to->format('d/m/Y h:i A') }}</div>
        <div class="meta-line"><span class="bold">{{ __('Branches') }}:</span> {{ $selectedBranches }}</div>
        <div class="meta-line"><span class="bold">{{ __('Companies') }}:</span> {{ $selectedCompanies }}</div>

        <div class="divider"></div>

        @forelse($groups as $key => $items)
            @php [$branchName, $companyName] = explode('|', $key, 2); @endphp
            <div class="group-head">{{ $branchName }}{{ $branchName && $companyName ? ' / ' : '' }}{{ $companyName }}</div>

            @foreach($items as $item)
                <div class="item">
                    <div class="item-name">{{ $item->product->product_name ?? '' }}@if($item->unit_name) ({{ $item->unit_name }})@endif</div>
                    <div class="row item-detail">
                        <span>{{ __('Qty') }} {{ $qty($item->total_quantity) }}</span>
                        <span>{{ money($item->total_amount) }}</span>
                    </div>
                </div>
            @endforeach

            @if($groups->count() > 1)
                <div class="row subtotal">
                    <span>{{ __('Subtotal') }} ({{ $qty($items->sum('total_quantity')) }})</span>
                    <span>{{ money($items->sum('total_amount')) }}</span>
                </div>
                <div class="divider"></div>
            @endif
        @empty
            <div style="text-align:center; padding: 10px 0;">{{ __('No data found') }}</div>
        @endforelse

        @if($itemTotals->count())
            <div class="divider-solid"></div>
            <div class="row"><span>{{ __('Total Quantity') }}</span><span>{{ $qty($grandQuantity) }}</span></div>
            <div class="row grand"><span>{{ __('GRAND TOTAL') }}</span><span>{{ money($grandAmount) }}</span></div>
            <div class="divider-solid"></div>
        @endif

        <div class="footer">
            {{ __('Printed by') }} {{ $login_user->name ?? $login_user->username }}<br>
            {{ now()->format('d/m/Y h:i A') }}
        </div>
    </div>

    <script>
        window.onload = function () { window.print(); };
    </script>
</body>
</html>
