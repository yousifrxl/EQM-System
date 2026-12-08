<x-layout :title="$schedule->title" :subtitle="$schedule->equipment->title().' · '.$schedule->equipment->department->name">
    @if ($schedule->is_active && auth()->user()->hasRole(App\Enums\Role::MaintenanceOfficer))
        <x-slot:actions>
            <a class="btn btn-quiet" href="{{ route('schedules.edit', $schedule) }}">Edit</a>
            <form method="post" action="{{ route('schedules.end', $schedule) }}" data-confirm="End this schedule? It will not repeat again. Its history is kept.">
                @csrf @method('patch')
                <button class="btn btn-quiet" type="submit">End schedule</button>
            </form>
        </x-slot>
    @endif
    <div class="row">
        <div class="col-lg-5">
            <section class="panel">
                <h2>Schedule</h2>
                <dl class="facts">
                    <dt>Status</dt><dd><x-badge :of="$schedule->currentStatus()" /></dd>
                    <dt>Equipment</dt><dd><a href="{{ route('equipment.show', $schedule->equipment) }}">{{ $schedule->equipment->asset_code }}</a>{{ $schedule->equipment->location ? ', '.$schedule->equipment->location : '' }}</dd>
                    <dt>Interval</dt><dd>{{ $schedule->interval_days }} days</dd>
                    <dt>Last done</dt><dd>{{ $schedule->last_done_date?->format('j M Y') ?? 'Never' }}</dd>
                    <dt>Next due</dt><dd>{{ $schedule->is_active ? $schedule->next_due_date->format('j M Y') : '—' }}</dd>
                    <dt>Technician</dt><dd>{{ $schedule->technician->full_name }}</dd>
                </dl>
            </section>
        </div>
        <div class="col-lg-7">
            @can('complete', $schedule)
                <form class="panel" method="post" action="{{ route('schedules.complete', $schedule) }}">
                    @csrf
                    <h2>Record completed work</h2>
                    <x-field label="Completed" name="completed_at" type="datetime-local" :value="now()->format('Y-m-d\TH:i')" required />
                    <x-field label="Work performed" name="work_performed" type="textarea" rows="3" required />
                    <x-field label="Test result" name="test_result" type="textarea" rows="2" required />
                    <button class="btn btn-primary" type="submit">Mark as done</button>
                    <p class="form-text mb-0">The next due date is set to {{ $schedule->interval_days }} days after the completion date.</p>
                </form>
            @endcan
            <section class="panel">
                <h2>Completed work</h2>
                <div class="table-wrap"><table class="table">
                    <thead><tr><th>Date</th><th>Technician</th><th>Work performed</th><th>Test result</th></tr></thead>
                    <tbody>
                    @forelse ($logs as $log)
                        <tr><td class="code">{{ $log->completed_at->format('j M Y') }}</td><td>{{ $log->technician->full_name }}</td><td class="prose">{{ $log->work_performed }}</td><td class="prose">{{ $log->test_result }}</td></tr>
                    @empty
                        <tr><td colspan="4" class="empty">Not done yet.</td></tr>
                    @endforelse
                    </tbody>
                </table></div>
            </section>
        </div>
    </div>
</x-layout>
