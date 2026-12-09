{{-- First cell of a list row: the name, with codes and places in grey below, and optionally the 6-month line --}}
@props(['title', 'href' => null, 'sub' => [], 'pulse' => null])
@if ($href)<a class="cell" href="{{ $href }}">@else<div class="cell">@endif<span>{{ $title }}</span><small>{{ collect($sub)->filter()->implode(' · ') }}</small>@if ($href)</a>@else</div>@endif
@if ($pulse !== null)<span class="pulse-label">Last 6 months</span><x-pulse :events="$pulse" />@endif
