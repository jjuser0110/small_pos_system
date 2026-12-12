{{-- Superadmin: totals per branch for the chosen dates (sales by sale time; refunds,
     advances and expenses by approval time). A branch name opens the company report. --}}
@php
    $s = $branchSummary;
    $fromStr = $s['from']->toDateString();
    $toStr = $s['to']->toDateString();
@endphp
<div class="card mb-4" id="branch-summary">
    <div class="card-header d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-2">
        <div>
            <h5 class="card-title mb-0">{{ __('Branches') }}</h5>
            <small class="text-muted">
                {{ $fromStr === $toStr ? $s['from']->translatedFormat('j M Y') : $s['from']->translatedFormat('j M Y') . ' – ' . $s['to']->translatedFormat('j M Y') }}
                · {{ \App\Support\CompanyPick::company()->company_name ?? __('All companies') }}
            </small>
        </div>
        <form method="get" action="{{ route('home') }}#branch-summary" class="d-flex flex-wrap align-items-end gap-2">
            <div>
                <label class="form-label mb-1" for="bs_from">{{ __('From') }}</label>
                <input type="date" id="bs_from" name="date_from" class="form-control form-control-sm" value="{{ $fromStr }}">
            </div>
            <div>
                <label class="form-label mb-1" for="bs_to">{{ __('To') }}</label>
                <input type="date" id="bs_to" name="date_to" class="form-control form-control-sm" value="{{ $toStr }}">
            </div>
            <button type="submit" class="btn btn-sm btn-primary">{{ __('Filter') }}</button>
            <a href="{{ route('home') }}#branch-summary" class="btn btn-sm btn-outline-secondary">{{ __('Today') }}</a>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table mb-0">
            <thead>
                <tr>
                    <th>{{ __('Branch') }}</th>
                    <th class="text-end">{{ __('Orders') }}</th>
                    <th class="text-end">{{ __('Items Sold') }}</th>
                    <th class="text-end">{{ __('Sales') }}</th>
                    <th class="text-end">{{ __('Refunds') }}</th>
                    <th class="text-end">{{ __('Advances') }}</th>
                    <th class="text-end">{{ __('Expenses') }}</th>
                    <th class="text-end">{{ __('Net') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($s['rows'] as $row)
                <tr>
                    <td>
                        <a href="{{ route('company_report.index', ['branch_id' => $row->id, 'date_from' => $fromStr, 'date_to' => $toStr]) }}" class="fw-semibold">
                            {{ $row->branch->branch_name ?? __('Branch') . ' #' . $row->id }}
                        </a>
                    </td>
                    <td class="text-end">{{ $row->orders }}</td>
                    <td class="text-end">{{ $row->items + 0 }}</td>
                    <td class="text-end">{{ money($row->sales) }}</td>
                    <td class="text-end">{{ money($row->refunds) }}</td>
                    <td class="text-end">{{ money($row->advances) }}</td>
                    <td class="text-end">{{ money($row->expenses) }}</td>
                    <td class="text-end fw-bold">{{ money($row->net) }}</td>
                </tr>
                @empty
                <tr><td colspan="8" class="text-center text-muted py-4">{{ __('No sales in this period.') }}</td></tr>
                @endforelse
            </tbody>
            @if($s['rows']->count() > 1)
            <tfoot>
                <tr>
                    <th>{{ __('Total') }}</th>
                    <th class="text-end">{{ $s['total']->orders }}</th>
                    <th class="text-end">{{ $s['total']->items + 0 }}</th>
                    <th class="text-end">{{ money($s['total']->sales) }}</th>
                    <th class="text-end">{{ money($s['total']->refunds) }}</th>
                    <th class="text-end">{{ money($s['total']->advances) }}</th>
                    <th class="text-end">{{ money($s['total']->expenses) }}</th>
                    <th class="text-end">{{ money($s['total']->net) }}</th>
                </tr>
            </tfoot>
            @endif
        </table>
    </div>
</div>
