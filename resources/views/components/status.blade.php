{{--
    A mark and the word. The marks of a request fill up step by step, so the stage can be
    read from the shape alone (NFR-09).
--}}
@props(['of' => null, 'label' => null, 'mark' => null, 'tone' => null])
@php
    [$usualMark, $usualTone] = match ($of?->name) {
        'Submitted' => [0, 'blue'],
        'Scheduled' => [0, 'blue'],
        'UnderReview' => [.25, 'blue'],
        'Assigned' => [.5, 'blue'],
        'InProgress' => [.75, 'blue'],
        'Upcoming', 'UnderMaintenance' => [.5, 'amber'],
        'Complete', 'Operational', 'Done' => ['tick', 'green'],
        'Closed' => ['tick', 'quiet'],
        'OutOfService' => ['cross', 'red'],
        'Overdue' => ['alert', 'red'],
        default => ['dash', 'quiet'],
    };
    $mark ??= $usualMark;
    $lines = ['tick' => 'M4.2 7.2l2 2 3.6-4', 'cross' => 'M5 5l4 4M9 5l-4 4', 'alert' => 'M7 3.8v3.7M7 10v.1', 'dash' => 'M4.5 7h5'];
@endphp
<span class="status tone-{{ $tone ?? $usualTone }}"><svg viewBox="0 0 14 14" aria-hidden="true" fill="none" stroke="currentColor">
    @if (is_string($mark))<circle cx="7" cy="7" r="6.5" fill="currentColor" stroke="none"/><path d="{{ $lines[$mark] }}" stroke="#fff" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
    @elseif ($mark === 1)<circle cx="7" cy="7" r="6.5" fill="currentColor" stroke="none"/>
    @else<circle cx="7" cy="7" r="5.75" stroke-width="1.5"/>@if ($mark)<circle cx="7" cy="7" r="1.75" stroke-width="3.5" stroke-dasharray="{{ $mark * 11 }} 11" transform="rotate(-90 7 7)"/>@endif
    @endif
</svg>{{ $label ?? $of->label() }}</span>
