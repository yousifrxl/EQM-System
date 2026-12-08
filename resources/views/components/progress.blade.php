{{-- The steps of a request with the date each one was reached --}}
@props(['request'])
@php
    $steps = App\Enums\RequestStatus::cases();
    $now = array_search($request->status, $steps, true);
    $dates = $request->statusLogs->keyBy(fn ($log) => $log->new_status->value); // the latest one wins
@endphp
<ol class="progress-dates">
    @foreach ($steps as $index => $step)
        @php($log = $index <= $now ? $dates->get($step->value) : null)
        <li @class(['reached' => $log, 'passed' => $index < $now]) @if ($index === $now) aria-current="step" @endif>{{ $step->label() }}<span>{{ $log?->changed_at->format('j M, H:i') }}</span></li>
    @endforeach
</ol>
