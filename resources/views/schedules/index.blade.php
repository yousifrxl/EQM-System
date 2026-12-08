@php($isOfficer = auth()->user()->hasRole(App\Enums\Role::MaintenanceOfficer))
<x-layout :title="$isOfficer ? 'Preventive maintenance' : 'My preventive work'">
    @if ($isOfficer)
        <x-slot:actions><a class="button main" href="{{ route('schedules.create') }}">New schedule</a></x-slot>
    @endif
    <form class="filters" method="get">
        <x-field label="Status" name="status" type="select" :value="request('status')" :options="App\Enums\ScheduleStatus::options()" placeholder="All running" />
        <x-field label="Due" name="due" type="select" :value="request('due')" :options="['month' => 'This month']" placeholder="Any time" />
        <button type="submit">Find</button>
    </form>
    @if ($schedules->isEmpty())
        <p class="none">No preventive work found.</p>
    @else
        <div class="scroll"><table class="linked">
            <thead><tr><th>Work</th><th>Device</th><th>Department</th><th>Every</th><th>Next due</th><th>Status</th><th>Technician</th></tr></thead>
            <tbody>
            @foreach ($schedules as $schedule)
                <tr @class(['past' => ! $schedule->is_active])>
                    <td><a href="{{ route('schedules.show', $schedule) }}">{{ $schedule->title }}</a></td>
                    <td>{{ $schedule->equipment->title() }} <span class="quiet">{{ $schedule->equipment->asset_code }}</span></td>
                    <td>{{ $schedule->equipment->department->name }}</td>
                    <td class="fixed">{{ $schedule->interval_days }} days</td>
                    <td class="fixed"><x-due :schedule="$schedule" /></td>
                    <td>{{ $schedule->currentStatus()->label() }}</td>
                    <td>{{ $schedule->technician->full_name }}</td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
    @endif
    {{ $schedules->links() }}
</x-layout>
