{{-- Only what needs attention stands out: Critical on an open request is red and bold (NFR-09: the word is always there). --}}
@props(['request'])
@if (! $request->priority)<span class="quiet">Not set</span>@elseif ($request->priority === App\Enums\Level::Critical && $request->status->isOpen())<b class="urgent">Critical</b>@else{{ $request->priority->label() }}@endif
