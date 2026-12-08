@php($isOfficer = auth()->user()->hasRole(App\Enums\Role::MaintenanceOfficer))
<x-layout :title="$isOfficer ? 'Preventive Maintenance Schedule' : 'Preventive Tasks'">
    @if ($isOfficer)
        <x-slot:actions><a class="btn btn-primary" href="{{ route('schedules.create') }}">Schedule maintenance</a></x-slot>
    @endif
    <form class="filters" method="get">
        <x-field label="Status" name="status" type="select" :value="request('status')" :options="App\Enums\ScheduleStatus::options()" placeholder="All running" />
        <x-field label="Due" name="due" type="select" :value="request('due')" :options="['month' => 'This month']" placeholder="Any time" />
        <button class="btn btn-quiet" type="submit">Filter</button>
    </form>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Equipment</th><th>Task</th><th>Interval</th><th>Next due</th><th>Technician</th><th>Status</th><th><span class="visually-hidden">Actions</span></th></tr></thead>
            <tbody>
            @forelse ($schedules as $schedule)
                @php($status = $schedule->currentStatus())
                <tr @class(['row-danger' => $status === App\Enums\ScheduleStatus::Overdue])>
                    <td>{{ $schedule->equipment->title() }}<div class="text-muted small">{{ $schedule->equipment->asset_code }} · {{ $schedule->equipment->department->name }}</div></td>
                    <td>{{ $schedule->title }}</td>
                    <td>{{ $schedule->interval_days }} days</td>
                    <td class="code">{{ $schedule->next_due_date->format('j M Y') }}</td>
                    <td>{{ $schedule->technician->full_name }}</td>
                    <td><x-badge :of="$status" /></td>
                    <td class="actions"><a class="btn btn-sm btn-quiet" href="{{ route('schedules.show', $schedule) }}">{{ $isOfficer ? 'Details' : 'Open' }}</a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="empty">{{ request()->query() ? 'No schedules match these filters.' : 'No preventive maintenance is scheduled.' }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $schedules->links() }}
</x-layout>
