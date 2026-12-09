{{-- Priority as a coloured badge with its word: Critical red, High yellow, Medium blue, Low green (NFR-09). --}}
@props(['request'])
@if (! $request->priority)<span class="quiet">Not set</span>
@else
    @php([$mark, $tone] = match ($request->priority) {
        App\Enums\Level::Critical => ['alert', 'red'],
        App\Enums\Level::High => [.75, 'amber'],
        App\Enums\Level::Medium => [.5, 'blue'],
        App\Enums\Level::Low => [.25, 'green'],
    })
    <x-status :label="$request->priority->label()" :mark="$mark" :tone="$tone" />
@endif
