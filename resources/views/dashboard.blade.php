@php
    $hours = fn (?float $value) => $value === null ? 'None yet' : number_format($value, 1).' h';
    $most = max(1, $faultsPerMonth->max('count'));
    $waiting = $isOfficer
        ? $toReview['total'] + $lateRepairs['total'] + $overdueWork['total'] + $toClose['total'] + $lowStock['total']
        : $critical['total'] + $overdueWork['total'];
@endphp
<x-layout :title="$isOfficer ? 'Today' : 'Overview'" :subtitle="today()->format('l, j F')">
    @if (! $waiting)<section><p>{{ $isOfficer ? 'Nothing is waiting for you.' : 'No critical faults and no overdue preventive work.' }}</p></section>@endif

    @if ($isOfficer)
        <x-work-requests title="Requests to review" :work="$toReview" :all="route('requests.index', ['status' => 'open'])" />
        <x-work title="Late repairs" :work="$lateRepairs" :all="route('requests.index', ['status' => 'open'])">
            <thead><tr><th>Device</th><th>Technician</th><th>Status</th><th>Finish by</th></tr></thead>
            <tbody>
            @foreach ($lateRepairs['rows'] as $task)
                <tr>
                    <td><x-cell :title="$task->request->equipment->title()" :href="route('requests.show', $task->request)" :sub="[$task->request->request_no, $task->request->equipment->department->name]" /></td>
                    <td>{{ $task->technician->full_name }}</td>
                    <td><x-status :of="$task->status" /></td>
                    <td class="fixed urgent">{{ $task->target_completion_date->format('j M Y') }}</td>
                </tr>
            @endforeach
            </tbody>
        </x-work>
    @else
        <x-work-requests title="Critical faults" :work="$critical" />
    @endif

    <x-work title="Overdue preventive work" :work="$overdueWork" :all="$isOfficer ? route('schedules.index', ['status' => 'Overdue']) : null">
        <thead><tr><th>Device</th><th>Work</th><th>Technician</th><th>Was due</th></tr></thead>
        <tbody>
        @foreach ($overdueWork['rows'] as $schedule)
            <tr>
                <td><x-cell :title="$schedule->equipment->title()" :href="$isOfficer ? route('schedules.show', $schedule) : route('equipment.show', $schedule->equipment)" :sub="[$schedule->equipment->asset_code, $schedule->equipment->department->name]" /></td>
                <td>{{ $schedule->title }}</td>
                <td>{{ $schedule->technician->full_name }}</td>
                <td class="fixed"><x-due :schedule="$schedule" /></td>
            </tr>
        @endforeach
        </tbody>
    </x-work>

    @if ($isOfficer)
        <x-work-requests title="Repaired, ready to close" :work="$toClose" :all="route('requests.index', ['status' => 'Complete'])" />
        <x-work title="Low stock" :work="$lowStock" :all="route('parts.index', ['low' => 1])">
            <thead><tr><th>Part</th><th></th><th>In stock</th><th>Reorder at</th></tr></thead>
            <tbody>
            @foreach ($lowStock['rows'] as $part)
                <tr>
                    <td><x-cell :title="$part->name" :href="route('parts.edit', $part)" :sub="[$part->part_number]" /></td>
                    <td></td>
                    <td @class(['fixed', 'urgent' => ! $part->quantity_in_stock])>{{ $part->quantity_in_stock ?: 'Out of stock' }}</td>
                    <td class="fixed">{{ $part->reorder_level }}</td>
                </tr>
            @endforeach
            </tbody>
        </x-work>
    @endif

    <section>
        <h2>Equipment now</h2>
        <dl class="figures">
            <div><dt>In use</dt><dd><a href="{{ route('equipment.index') }}">{{ number_format($totalEquipment) }}</a></dd></div>
            @foreach ($statuses as $item)
                <div><dt>{{ $item['status']->label() }}</dt><dd><a href="{{ route('equipment.index', ['status' => $item['status']->value]) }}">{{ number_format($item['count']) }}</a></dd></div>
            @endforeach
            <div><dt>Open faults</dt><dd>{{ number_format($openFaults) }}</dd></div>
            <div><dt>Overdue checks</dt><dd>{{ number_format($overdue) }}</dd></div>
            <div><dt>Average repair since {{ $since->format('j M') }}</dt><dd><a href="{{ route('reports.index', ['type' => 'RepairTime']) }}">{{ $hours($averageRepairHours) }}</a></dd></div>
        </dl>
    </section>

    <div class="side-by-side">
        <section>
            <h2>Faults per month</h2>
            <ol class="columns">
                @foreach ($faultsPerMonth as $month)
                    <li title="{{ $month['month']->format('F Y') }}: {{ $month['count'] }}"><b>{{ $month['count'] }}</b><i style="height: {{ round(130 * $month['count'] / $most) }}px"></i><span>{{ $month['month']->format('M') }}</span></li>
                @endforeach
            </ol>
        </section>
        <section>
            <h2>Most faults since {{ $since->format('j M') }}</h2>
            @if ($mostFaults->isEmpty())
                <p class="none">No faults in this period.</p>
            @else
                <div class="scroll"><table class="linked">
                    <thead><tr><th>Device</th><th class="number">Faults</th><th class="number">Downtime</th></tr></thead>
                    <tbody>
                    @foreach ($mostFaults as $item)
                        <tr>
                            <td><x-cell :title="$item['equipment']->title()" :href="route('equipment.show', $item['equipment'])" :sub="[$item['equipment']->asset_code, $frequent->has($item['equipment']->id) ? 'frequent faults' : null]" /></td>
                            <td class="number">{{ $item['faults'] }}</td>
                            <td class="number">{{ $hours($item['downtime']) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table></div>
            @endif
        </section>
    </div>
</x-layout>
