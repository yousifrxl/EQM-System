{{-- The next due date of preventive work. Overdue is red; pages also show the word (NFR-09). --}}
@props(['schedule'])
@if ($schedule->currentStatus() === App\Enums\ScheduleStatus::Overdue)<b class="urgent">{{ $schedule->next_due_date->format('j M Y') }}</b>@elseif ($schedule->is_active){{ $schedule->next_due_date->format('j M Y') }}@endif
