@php
    $hours = fn (?float $value) => $value === null ? 'None yet' : number_format($value, 1).' h';
    $most = max(1, $faultsPerMonth->max('count'));
    $count = fn (string $status) => $statuses->first(fn ($s) => $s['status']->value === $status)['count'] ?? 0;
    $late = fn ($date) => (int) $date->diffInDays(today());

    // The sentence at the top: each part links to its list below; red for what is overdue.
    // [count, words linked (one|many), verb (one|many), rest of the phrase, anchor, needs attention]
    $parts = collect($isOfficer ? [
        [$toReview['total'], 'request|requests', 'is|are', 'waiting for review', 'requests-to-review', false],
        [$lateRepairs['total'], 'repair|repairs', 'is|are', 'late', 'late-repairs', true],
        [$overdueWork['total'], 'preventive check|preventive checks', 'is|are', 'overdue', 'overdue-preventive-work', true],
        [$toClose['total'], 'repair|repairs', 'is|are', 'ready to close', 'repaired-ready-to-close', false],
        [$lowStock['total'], 'part|parts', 'is|are', 'running low', 'low-stock', true],
    ] : [
        [$critical['total'], 'critical fault|critical faults', 'is|are', 'open', 'critical-faults', true],
        [$overdueWork['total'], 'preventive check|preventive checks', 'is|are', 'overdue', 'overdue-preventive-work', true],
    ])->filter(fn ($p) => $p[0] > 0)->values();
    $pick = fn (string $pair, int $n) => explode('|', $pair)[$n === 1 ? 0 : 1];
    $phrases = $parts->map(fn ($p) => '<a href="#'.$p[4].'"'.($p[5] ? ' class="hot"' : '').'>'.$p[0].' '.e($pick($p[1], $p[0])).'</a> '
        .e($pick($p[2], $p[0]).' '.$p[3]));

    // Devices on this page, for their 6-month lines (two queries in all).
    $devices = collect($isOfficer ? [$toReview['rows'], $toClose['rows']] : [$critical['rows']])->flatten()->pluck('equipment_id')
        ->concat($overdueWork['rows']->pluck('equipment_id'))
        ->concat($isOfficer ? $lateRepairs['rows']->pluck('request.equipment_id') : [])
        ->concat($mostFaults->pluck('equipment.id'));
    $pulse = app(App\Services\MaintenancePulse::class)->for($devices);
@endphp
<x-layout :intro="$isOfficer ? 'What needs your attention today, and how the equipment is doing.' : 'Critical faults, overdue maintenance and the state of the hospital\'s equipment.'" :title="$isOfficer ? 'Today' : 'Overview'" :kicker="today()->format('l j F')">
    {{-- Every phrase is built from fixed words and numbers; e() escapes the words. --}}
    <p class="brief">@if ($phrases->isEmpty()){{ $isOfficer ? 'Nothing is waiting for you today.' : 'No critical faults are open and no preventive checks are overdue.' }}@else{!! $phrases->count() > 1 ? $phrases->slice(0, -1)->implode(', ').' and '.$phrases->last() : $phrases->first() !!}.@endif</p>

    @if ($isOfficer)
        <x-work-requests title="Requests to review" :work="$toReview" :all="route('requests.index', ['status' => 'open'])" :pulse="$pulse" key />
        <x-work title="Late repairs" :work="$lateRepairs" :all="route('requests.index', ['status' => 'open'])">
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
        <x-work-requests title="Critical faults" :work="$critical" :pulse="$pulse" key />
    @endif

    <x-work title="Overdue preventive work" :work="$overdueWork" :all="$isOfficer ? route('schedules.index', ['status' => 'Overdue']) : null">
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
        <x-work-requests title="Repaired, ready to close" :work="$toClose" :all="route('requests.index', ['status' => 'Complete'])" :pulse="$pulse" />
        <x-work title="Low stock" :work="$lowStock" :all="route('parts.index', ['low' => 1])">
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
        <section>
            <h2>Equipment now</h2>
            <dl class="figs">
                <div><dd><a href="{{ route('equipment.index', ['status' => 'Operational']) }}">{{ $count('Operational') }}</a></dd><dt>of {{ number_format($totalEquipment) }} operational</dt></div>
                <div><dd><a href="{{ route('equipment.index', ['status' => 'OutOfService']) }}">{{ $count('OutOfService') }}</a></dd><dt>out of service</dt></div>
                <div><dd>{{ number_format($openFaults) }}</dd><dt>open {{ Str::plural('fault', $openFaults) }}</dt></div>
                <div><dd><a href="{{ route('reports.index', ['type' => 'RepairTime']) }}">{{ $hours($averageRepairHours) }}</a></dd><dt>average repair since {{ $since->format('F') }}</dt></div>
            </dl>
        </section>
        <section>
            <h2>Faults per month</h2>
            <ol class="columns" aria-label="Faults per month">
                @foreach ($faultsPerMonth as $month)
                    <li title="{{ $month['month']->format('F Y') }}: {{ $month['count'] }} {{ Str::plural('fault', $month['count']) }}"><b>{{ $month['count'] }}</b><i style="height: {{ round(120 * $month['count'] / $most) }}px"></i><span>{{ $month['month']->format('M') }}</span></li>
                @endforeach
            </ol>
        </section>
    </div>

    <section id="most-faults">
        <h2>Most faults since {{ $since->format('j F') }}</h2>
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
