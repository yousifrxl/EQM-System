{{-- The 6-month line (docs/ui-polish/DESIGN.md): this device's faults and preventive checks. --}}
@props(['events' => []])
@php
    $faults = collect($events)->where('kind', '!=', 'check');
    $open = $faults->where('kind', 'open')->count();
    $checks = collect($events)->where('kind', 'check')->count();
    $label = 'Last 6 months: '.($faults->count() ? $faults->count().' '.Str::plural('fault', $faults->count()) : 'no faults')
        .($checks ? ', '.$checks.' preventive '.Str::plural('check', $checks) : '')
        .($open ? ', '.$open.' still open' : '');
@endphp
<span class="pulse" role="img" aria-label="{{ $label }}" title="{{ $label }}">
    @foreach ($events as $event)<i class="{{ $event['kind'] }}" style="left: {{ App\Services\MaintenancePulse::position($event['at']) }}%"></i>@endforeach
</span>
