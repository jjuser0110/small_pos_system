{{-- A row of figure cards that fits any screen: as many per row as there is room for,
     each at least ~180px wide (2 per row on a phone). Label and icon on top, the figure below
     with the card's full width, so money never runs out of the card.
     $stats: list of ['label' => 'Sales', 'value' => 'RM 136.50', 'icon' => 'bx-trending-up', 'main' => bool] --}}
<div class="fs-stats">
    @foreach($stats as $stat)
    <div class="card fs-stat-card {{ !empty($stat['main']) ? 'is-main' : '' }}">
        <div class="fs-stat-head">
            @if(!empty($stat['icon']))<span class="fs-stat-icon"><i class="bx {{ $stat['icon'] }}"></i></span>@endif
            <span class="fs-stat-label">{{ __($stat['label']) }}</span>
        </div>
        <div class="fs-stat-value" title="{{ $stat['value'] }}">{{ $stat['value'] }}</div>
    </div>
    @endforeach
</div>
