{{-- The status of a request, with the two cases the status alone does not show --}}
@props(['request'])
@if ($request->isWaitingForInfo())<x-status label="Needs information" mark="alert" tone="amber" />
@elseif ($request->wasRejected())<x-status label="Rejected" mark="cross" tone="quiet" />
@else<x-status :of="$request->status" />@endif
