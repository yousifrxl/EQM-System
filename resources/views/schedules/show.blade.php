<x-layout intro="When this check is due, who does it, and when it was done before." :title="$schedule->title" :subtitle="$schedule->equipment->title()">
    <x-slot:state><x-status :of="$schedule->currentStatus()" /></x-slot>
    @if ($schedule->is_active && auth()->user()->hasRole(App\Enums\Role::MaintenanceOfficer))
        <x-slot:actions>
            <a class="button" href="{{ route('schedules.edit', $schedule) }}">Edit</a>
            <form method="post" action="{{ route('schedules.end', $schedule) }}" data-confirm="End this schedule? It will not repeat again. Its history is kept.">
                @csrf @method('patch')
                <button type="submit">End schedule</button>
            </form>
        </x-slot>
    @endif
    <div class="split">
        <aside aria-labelledby="details-heading">
            <h2 id="details-heading">Details</h2>
            <dl>
                <x-fact label="Next due"><x-due :schedule="$schedule" /></x-fact>
                <x-fact label="Repeats">Every {{ $schedule->interval_days }} days</x-fact>
                <x-fact label="Last done">{{ $schedule->last_done_date?->format('j M Y') ?? 'Never' }}</x-fact>
                <x-fact label="Technician">{{ $schedule->technician->full_name }}</x-fact>
                <x-fact label="Where">{{ collect([$schedule->equipment->department->name, $schedule->equipment->location])->filter()->implode(', ') }}</x-fact>
                <x-fact label="Device"><a href="{{ route('equipment.show', $schedule->equipment) }}">{{ $schedule->equipment->asset_code }}</a></x-fact>
            </dl>
        </aside>
        <div>
            @can('complete', $schedule)
                <section>
                    <h2>Record the work</h2>
                    <form method="post" action="{{ route('schedules.complete', $schedule) }}">
                        @csrf
                        <div class="fields">
                            <x-field label="Finished" name="completed_at" type="datetime-local" :value="now()->format('Y-m-d\TH:i')" required />
                            <x-field label="Work done" name="work_performed" type="textarea" required />
                            <x-field label="Test result" name="test_result" type="textarea" rows="2" required />
                        </div>
                        <div class="buttons"><button class="main" type="submit">Mark as done</button></div>
                    </form>
                </section>
            @endcan
            <section>
                <h2>Done before</h2>
                @if ($logs->isEmpty())
                    <p class="none">Not done yet.</p>
                @else
                    <div class="scroll"><table>
                        <thead><tr><th>Date</th><th>Work done</th><th>Technician</th></tr></thead>
                        <tbody>
                        @foreach ($logs as $log)
                            <tr><td class="fixed">{{ $log->completed_at->format('j M Y') }}</td><td class="long">{{ $log->work_performed }}<br><small class="quiet">Test: {{ $log->test_result }}</small></td><td class="fixed">{{ $log->technician->full_name }}</td></tr>
                        @endforeach
                        </tbody>
                    </table></div>
                @endif
            </section>
        </div>
    </div>
</x-layout>
