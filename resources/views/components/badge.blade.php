{{-- Status and priority always show text as well as colour (NFR-09). --}}
@props(['of' => null, 'tone' => null, 'label' => null])
@if ($of || $label)
    <span {{ $attributes->class(['tag', 'tag-'.($tone ?? $of->tone())]) }}>{{ $label ?? $of->label() }}</span>
@else
    <span class="text-muted">Not set</span>
@endif
