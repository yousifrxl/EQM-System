@php($isOfficer = auth()->user()->hasRole(App\Enums\Role::MaintenanceOfficer))
<x-layout intro="Planned checks that keep devices safe, and when each one is due." title="Preventive maintenance">
    @if ($isOfficer)
        <x-slot:actions><a class="button main" href="{{ route('schedules.create') }}">New schedule</a></x-slot>
    @endif
    <section class="list">
    <x-filters>
        <x-field label="Status" name="status" type="select" :value="request('status')" :options="App\Enums\ScheduleStatus::options()" placeholder="All running" />
        <x-field label="Due" name="due" type="select" :value="request('due')" :options="['month' => 'This month']" placeholder="Any time" />
    </x-filters>
    @if ($schedules->isEmpty())
        <p class="none">No preventive work found.@if (request()->query()) <a href="{{ route('schedules.index') }}">Show all</a>@endif</p>
    @else
        <div class="scroll"><table class="linked">
            <thead><tr><th>Device</th><th>Work</th>@if ($isOfficer)<th>Technician</th>@endif<th>Status</th><th>Next due</th></tr></thead>
            <tbody>
            @foreach ($schedules as $schedule)
                <tr @class(['past' => ! $schedule->is_active])>
                    <td><x-cell :title="$schedule->equipment->title()" :href="route('schedules.show', $schedule)" :sub="[$schedule->equipment->asset_code, $schedule->equipment->department->name]" /></td>
                    <td>{{ $schedule->title }}<br><small class="quiet">Every {{ $schedule->interval_days }} days</small></td>
                    @if ($isOfficer)<td class="fixed">{{ $schedule->technician->full_name }}</td>@endif
                    <td><x-status :of="$schedule->currentStatus()" /></td>
                    <td class="fixed"><x-due :schedule="$schedule" /></td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
    @endif
    {{ $schedules->links() }}
    </section>
</x-layout>
