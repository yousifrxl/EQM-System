@props(['status'])
@php($steps = App\Enums\RequestStatus::cases())
@php($current = array_search($status, $steps, true))
<ol class="steps">
    @foreach ($steps as $index => $step)
        <li @class(['done' => $index < $current, 'current' => $index === $current]) @if ($index === $current) aria-current="step" @endif>{{ $step->label() }}</li>
    @endforeach
</ol>
