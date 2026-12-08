{{-- First cell of a list row: the name, with codes and places in grey below --}}
@props(['title', 'href' => null, 'sub' => []])
@if ($href)<a class="cell" href="{{ $href }}">@else<div class="cell">@endif<span>{{ $title }}</span><small>{{ collect($sub)->filter()->implode(', ') }}</small>@if ($href)</a>@else</div>@endif
