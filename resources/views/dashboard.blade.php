@php
    $hours = fn (?float $value) => $value === null ? 'None yet' : number_format($value, 1).' h';
    $most = max(1, $faultsPerMonth->max('count'));
    $count = fn (string $status) => $statuses->first(fn ($s) => $s['status']->value === $status)['count'] ?? 0;
    $late = fn ($date) => (int) $date->diffInDays(today());

    // Summary cards at the top: [number, title, what it means, list below, colour when not zero].
    $stats = $isOfficer ? [
        [$toReview['total'], 'To review', 'new requests waiting for your decision', 'requests-to-review', 'blue'],
        [$lateRepairs['total'], 'Late repairs', 'past their finish-by date', 'late-repairs', 'red'],
        [$overdueWork['total'], 'Overdue checks', 'preventive work past its due date', 'overdue-preventive-work', 'red'],
        [$toClose['total'], 'Ready to close', 'repaired, waiting for confirmation', 'repaired-ready-to-close', 'green'],
        [$lowStock['total'], 'Low stock', 'parts at or below their reorder level', 'low-stock', 'yellow'],
    ] : [
        [$critical['total'], 'Critical faults', 'open faults with Critical priority', 'critical-faults', 'red'],
        [$overdueWork['total'], 'Overdue checks', 'preventive work past its due date', 'overdue-preventive-work', 'red'],
        [$openFaults, 'Open faults', 'reported and not yet repaired', 'most-faults', 'blue'],
        [$count('Operational'), 'Operational', 'of '.number_format($totalEquipment).' devices in use', 'equipment-now', 'green'],
    ];

    // Devices on this page, for their 6-month lines (two queries in all).
    $devices = collect($isOfficer ? [$toReview['rows'], $toClose['rows']] : [$critical['rows']])->flatten()->pluck('equipment_id')
        ->concat($overdueWork['rows']->pluck('equipment_id'))
        ->concat($isOfficer ? $lateRepairs['rows']->pluck('request.equipment_id') : [])
        ->concat($mostFaults->pluck('equipment.id'));
    $pulse = app(App\Services\MaintenancePulse::class)->for($devices);
@endphp
<x-layout :intro="$isOfficer ? 'What needs your attention today, and how the equipment is doing.' : 'Critical faults, overdue maintenance and the state of the hospital\'s equipment.'" :title="$isOfficer ? 'Today' : 'Overview'" :kicker="today()->format('l j F')">
    <nav class="stats" aria-label="Summary">
        @foreach ($stats as [$n, $title, $meaning, $anchor, $tone])
            <a @class(['stat', $tone => $n > 0, 'zero' => $n === 0]) href="#{{ $anchor }}"><b>{{ $n }}</b><span>{{ $title }}</span><small>{{ $meaning }}</small></a>
        @endforeach
    </nav>

    @if ($isOfficer)
        <x-work-requests title="Requests to review" hint="Newly reported faults. Open one to set its priority and assign a technician." :work="$toReview" :all="route('requests.index', ['status' => 'open'])" :pulse="$pulse" key />
        <x-work title="Late repairs" hint="Repairs still open after their finish-by date." :work="$lateRepairs" :all="route('requests.index', ['status' => 'open'])">
            <thead class="visually-hidden"><tr><th>Device</th><th>Technician</th><th>Finish by</th></tr></thead>
            <tbody>
            @foreach ($lateRepairs['rows'] as $task)
                <tr>
                    <td><x-cell :title="$task->request->equipment->title()" :href="route('requests.show', $task->request)" :sub="[$task->request->request_no, $task->request->equipment->department->name]" :pulse="$pulse[$task->request->equipment_id] ?? []" /></td>
                    <td class="long"><x-status :of="$task->status" /><small class="block quiet">{{ $task->technician->full_name }}</small></td>
                    <td class="end"><span class="urgent">Due {{ $task->target_completion_date->format('j M') }}</span><small>{{ $late($task->target_completion_date) }} {{ Str::plural('day', $late($task->target_completion_date)) }} late</small></td>
                </tr>
            @endforeach
            </tbody>
        </x-work>
    @else
        <x-work-requests title="Critical faults" hint="Open faults that stop an important device from being used." :work="$critical" :pulse="$pulse" key />
    @endif

    <x-work title="Overdue preventive work" hint="Planned checks that should already have been done." :work="$overdueWork" :all="$isOfficer ? route('schedules.index', ['status' => 'Overdue']) : null">
        <thead class="visually-hidden"><tr><th>Device</th><th>Work</th><th>Was due</th></tr></thead>
        <tbody>
        @foreach ($overdueWork['rows'] as $schedule)
            <tr>
                <td><x-cell :title="$schedule->equipment->title()" :href="$isOfficer ? route('schedules.show', $schedule) : route('equipment.show', $schedule->equipment)" :sub="[$schedule->equipment->asset_code, $schedule->equipment->department->name]" :pulse="$pulse[$schedule->equipment_id] ?? []" /></td>
                <td class="long">{{ $schedule->title }}, every {{ $schedule->interval_days }} days<small class="block quiet">{{ $schedule->technician->full_name }}</small></td>
                <td class="end"><span class="urgent">Due {{ $schedule->next_due_date->format('j M') }}</span><small>{{ $late($schedule->next_due_date) }} {{ Str::plural('day', $late($schedule->next_due_date)) }} overdue</small></td>
            </tr>
        @endforeach
        </tbody>
    </x-work>

    @if ($isOfficer)
        <x-work-requests title="Repaired, ready to close" hint="The technician has finished. Check with the department and close the request." :work="$toClose" :all="route('requests.index', ['status' => 'Complete'])" :pulse="$pulse" />
        <x-work title="Low stock" hint="Order these parts soon: stock is at or below the reorder level." :work="$lowStock" :all="route('parts.index', ['low' => 1])">
            <thead class="visually-hidden"><tr><th>Part</th><th>Stock</th></tr></thead>
            <tbody>
            @foreach ($lowStock['rows'] as $part)
                <tr>
                    <td><x-cell :title="$part->name" :href="route('parts.edit', $part)" :sub="[$part->part_number]" /></td>
                    <td class="end"><span @class(['urgent' => ! $part->quantity_in_stock])>{{ $part->quantity_in_stock ? $part->quantity_in_stock.' left' : 'Out of stock' }}</span><small>Reorder at {{ $part->reorder_level }}</small></td>
                </tr>
            @endforeach
            </tbody>
        </x-work>
    @endif

    <div class="side-by-side">
        <section id="equipment-now">
            <h2>Equipment now</h2>
            <p class="hint">How many devices are in each condition, and how long repairs take.</p>
            <dl class="figs">
                <div><dd><a href="{{ route('equipment.index', ['status' => 'Operational']) }}">{{ $count('Operational') }}</a></dd><dt>of {{ number_format($totalEquipment) }} operational</dt></div>
                <div><dd><a href="{{ route('equipment.index', ['status' => 'OutOfService']) }}">{{ $count('OutOfService') }}</a></dd><dt>out of service</dt></div>
                <div><dd>{{ number_format($openFaults) }}</dd><dt>open {{ Str::plural('fault', $openFaults) }}</dt></div>
                <div><dd><a href="{{ route('reports.index', ['type' => 'RepairTime']) }}">{{ $hours($averageRepairHours) }}</a></dd><dt>average repair since {{ $since->format('F') }}</dt></div>
            </dl>
        </section>
        <section>
            <h2>Faults per month</h2>
            <p class="hint">Faults reported in each of the last six months.</p>
            <ol class="columns" aria-label="Faults per month">
                @foreach ($faultsPerMonth as $month)
                    <li title="{{ $month['month']->format('F Y') }}: {{ $month['count'] }} {{ Str::plural('fault', $month['count']) }}"><b>{{ $month['count'] }}</b><i style="height: {{ round(120 * $month['count'] / $most) }}px"></i><span>{{ $month['month']->format('M') }}</span></li>
                @endforeach
            </ol>
        </section>
    </div>

    <section id="most-faults">
        <h2>Most faults since {{ $since->format('j F') }}</h2>
        <p class="hint">Devices that break down most often. Red marks 3 or more faults in 6 months.</p>
        @if ($mostFaults->isEmpty())
            <p class="none">No faults in this period.</p>
        @else
            <div class="scroll"><table class="linked work">
                <thead class="visually-hidden"><tr><th>Device</th><th>Faults</th><th>Downtime</th></tr></thead>
                <tbody>
                @foreach ($mostFaults as $item)
                    <tr>
                        <td><x-cell :title="$item['equipment']->title()" :href="route('equipment.show', $item['equipment'])" :sub="[$item['equipment']->asset_code]" :pulse="$pulse[$item['equipment']->id] ?? []" /></td>
                        <td class="long">{{ $item['faults'] }} {{ Str::plural('fault', $item['faults']) }}, {{ $hours($item['downtime']) }} out of use</td>
                        <td class="end">@if ($frequent->has($item['equipment']->id))<span class="urgent">Frequent faults</span>@endif</td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
        @endif
    </section>
</x-layout>
