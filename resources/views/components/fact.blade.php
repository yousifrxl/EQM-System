{{-- One label and value inside <dl>. Nothing is shown when the value is empty. --}}
@props(['label'])
@if (trim($slot) !== '')<div><dt>{{ $label }}</dt><dd>{!! trim($slot) !!}</dd></div>@endif
