@php
    $hours = fn (?float $value) => $value === null ? 'None yet' : number_format($value, 1).' h';
    $most = max(1, $faultsPerMonth->max('count'));
    $waiting = $isOfficer
        ? $toReview['total'] + $lateRepairs['total'] + $overdueWork['total'] + $toClose['total'] + $lowStock['total']
        : $critical['total'] + $overdueWork['total'];
@endphp
<x-layout :title="$isOfficer ? 'Today' : 'Overview'" :subtitle="today()->format('l j F Y')">
    @if (! $waiting)<p>{{ $isOfficer ? 'Nothing is waiting for you.' : 'No critical faults and no overdue preventive work.' }}</p>@endif

    @if ($isOfficer)
        <x-work-requests title="Requests to review" :work="$toReview" :all="route('requests.index', ['status' => 'open'])" />
        <x-work title="Late repairs" :work="$lateRepairs" :all="route('requests.index', ['status' => 'open'])">
            <thead><tr><th>Request</th><th>Finish by</th><th>Device</th><th>Department</th><th>Technician</th><th>Status</th></tr></thead>
            <tbody>
            @foreach ($lateRepairs['rows'] as $task)
                <tr>
                    <td class="fixed"><a href="{{ route('requests.show', $task->request) }}">{{ $task->request->request_no }}</a></td>
                    <td class="fixed"><b class="urgent">{{ $task->target_completion_date->format('j M Y') }}</b></td>
                    <td>{{ $task->request->equipment->title() }} <span class="quiet">{{ $task->request->equipment->asset_code }}</span></td>
                    <td>{{ $task->request->equipment->department->name }}</td>
                    <td>{{ $task->technician->full_name }}</td>
                    <td>{{ $task->status->label() }}</td>
                </tr>
            @endforeach
            </tbody>
        </x-work>
    @else
        <x-work-requests title="Critical faults" :work="$critical" />
    @endif

    <x-work title="Overdue preventive work" :work="$overdueWork" :all="$isOfficer ? route('schedules.index', ['status' => 'Overdue']) : null">
        <thead><tr><th>Device</th><th>Work</th><th>Was due</th><th>Department</th><th>Technician</th></tr></thead>
        <tbody>
        @foreach ($overdueWork['rows'] as $schedule)
            <tr>
                <td><a href="{{ $isOfficer ? route('schedules.show', $schedule) : route('equipment.show', $schedule->equipment) }}">{{ $schedule->equipment->title() }}</a> <span class="quiet">{{ $schedule->equipment->asset_code }}</span></td>
                <td>{{ $schedule->title }}</td>
                <td class="fixed"><x-due :schedule="$schedule" /></td>
                <td>{{ $schedule->equipment->department->name }}</td>
                <td>{{ $schedule->technician->full_name }}</td>
            </tr>
        @endforeach
        </tbody>
    </x-work>

    @if ($isOfficer)
        <x-work-requests title="Repaired, to close" :work="$toClose" :all="route('requests.index', ['status' => 'Complete'])" />
        <x-work title="Low stock" :work="$lowStock" :all="route('parts.index', ['low' => 1])">
            <thead><tr><th>Part number</th><th>Name</th><th class="number">In stock</th><th class="number">Reorder at</th></tr></thead>
            <tbody>
            @foreach ($lowStock['rows'] as $part)
                <tr>
                    <td class="fixed"><a href="{{ route('parts.edit', $part) }}">{{ $part->part_number }}</a></td>
                    <td>{{ $part->name }}</td>
                    <td class="number">{{ $part->quantity_in_stock }}</td>
                    <td class="number">{{ $part->reorder_level }}</td>
                </tr>
            @endforeach
            </tbody>
        </x-work>
    @endif

    <div class="side-by-side">
        <section>
            <h2>Equipment now</h2>
            <table>
                <tbody>
                <tr><td><a href="{{ route('equipment.index') }}">Equipment in use</a></td><td class="number">{{ number_format($totalEquipment) }}</td></tr>
                @foreach ($statuses as $item)
                    <tr><td><a href="{{ route('equipment.index', ['status' => $item['status']->value]) }}">{{ $item['status']->label() }}</a></td><td class="number">{{ number_format($item['count']) }}</td></tr>
                @endforeach
                <tr><td>Open faults</td><td class="number">{{ number_format($openFaults) }}</td></tr>
                <tr><td>Overdue preventive work</td><td class="number">{{ number_format($overdue) }}</td></tr>
                <tr><td><a href="{{ route('reports.index', ['type' => 'RepairTime']) }}">Average repair time</a> since {{ $since->format('j M Y') }}</td><td class="number">{{ $hours($averageRepairHours) }}</td></tr>
                </tbody>
            </table>
        </section>
        <section>
            <h2>Faults per month</h2>
            <table>
                <tbody>
                @foreach ($faultsPerMonth as $month)
                    <tr><td class="fixed">{{ $month['month']->format('M Y') }}</td><td class="number">{{ $month['count'] }}</td><td class="bar-cell" aria-hidden="true"><span style="width: {{ round(100 * $month['count'] / $most, 1) }}%"></span></td></tr>
                @endforeach
                </tbody>
            </table>
        </section>
    </div>

    <section>
        <h2>Most faults since {{ $since->format('j M Y') }}</h2>
        @if ($mostFaults->isEmpty())
            <p class="none">No faults in this period.</p>
        @else
            <div class="scroll"><table class="linked">
                <thead><tr><th>Device</th><th class="number">Faults</th><th class="number">Downtime</th><th></th></tr></thead>
                <tbody>
                @foreach ($mostFaults as $item)
                    <tr>
                        <td><a href="{{ route('equipment.show', $item['equipment']) }}">{{ $item['equipment']->title() }}</a> <span class="quiet">{{ $item['equipment']->asset_code }}</span></td>
                        <td class="number">{{ $item['faults'] }}</td>
                        <td class="number">{{ $hours($item['downtime']) }}</td>
                        <td>{{ $frequent->has($item['equipment']->id) ? 'Frequent faults' : '' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
        @endif
    </section>
</x-layout>
