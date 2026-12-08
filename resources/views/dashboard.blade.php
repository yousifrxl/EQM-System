@php
    $hours = fn (?float $value) => $value === null ? '—' : number_format($value, 1).' h';
    $max = max(1, $faultsPerMonth->max('count'));
    $tile = fn (string $label, $value, ?string $link) => compact('label', 'value', 'link');
    $tiles = [
        $tile('Total equipment', number_format($totalEquipment), route('equipment.index')),
        $tile('Open faults', number_format($openFaults), $isOfficer ? route('requests.index', ['status' => 'open']) : null),
        $tile('Overdue preventive work', number_format($overdue), $isOfficer ? route('schedules.index', ['status' => 'Overdue']) : null),
        $tile('Average repair time', $hours($averageRepairHours), route('reports.index', ['type' => 'RepairTime'])),
    ];
@endphp
<x-layout :title="$isOfficer ? 'Maintenance Dashboard' : 'Management Dashboard'" :subtitle="'Faults, downtime and repair time since '.$since->format('j M Y')">
    <div class="tiles">
        @foreach ($tiles as $item)
            @if ($item['link'])
                <a class="tile" href="{{ $item['link'] }}"><span>{{ $item['label'] }}</span><strong>{{ $item['value'] }}</strong></a>
            @else
                <div class="tile"><span>{{ $item['label'] }}</span><strong>{{ $item['value'] }}</strong></div>
            @endif
        @endforeach
    </div>

    @if ($isOfficer && array_sum($waiting))
        <section class="panel">
            <h2>Waiting for you</h2>
            <ul class="waiting">
                @if ($waiting['review'])<li><a href="{{ route('requests.index', ['status' => 'open']) }}">{{ $waiting['review'] }} {{ Str::plural('request', $waiting['review']) }} to review and assign</a></li>@endif
                @if ($waiting['close'])<li><a href="{{ route('requests.index', ['status' => 'Complete']) }}">{{ $waiting['close'] }} {{ Str::plural('repair', $waiting['close']) }} to close</a></li>@endif
                @if ($waiting['stock'])<li><a href="{{ route('parts.index', ['low' => 1]) }}">{{ $waiting['stock'] }} {{ Str::plural('part', $waiting['stock']) }} at or below reorder level</a></li>@endif
            </ul>
        </section>
    @endif

    <div class="row">
        <div class="col-lg-6">
            <section class="panel">
                <h2>Faults per month</h2>
                <ol class="columns">
                    @foreach ($faultsPerMonth as $month)
                        <li title="{{ $month['month']->format('F Y') }}: {{ $month['count'] }} {{ Str::plural('fault', $month['count']) }}">
                            <span class="value">{{ $month['count'] }}</span>
                            <span class="bar" style="height: {{ round(150 * $month['count'] / $max) }}px"></span>
                            <span class="label">{{ $month['month']->format('M') }}</span>
                        </li>
                    @endforeach
                </ol>
            </section>
        </div>
        <div class="col-lg-6">
            <section class="panel">
                <h2>Equipment with most faults</h2>
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Equipment</th><th class="num">Faults</th><th class="num">Downtime</th></tr></thead>
                        <tbody>
                        @forelse ($mostFaults as $item)
                            <tr>
                                <td><a href="{{ route('equipment.show', $item['equipment']) }}">{{ $item['equipment']->title() }}</a> <span class="text-muted">{{ $item['equipment']->asset_code }}</span>
                                    @if ($frequent->has($item['equipment']->id))<x-badge tone="danger" label="Frequent faults" />@endif</td>
                                <td class="num">{{ $item['faults'] }}</td>
                                <td class="num">{{ $hours($item['downtime']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="empty">No faults in this period.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>

    <section class="panel">
        <h2>Equipment status</h2>
        <div class="share" aria-hidden="true">
            @foreach ($statuses as $item)
                @if ($item['count'])<span class="fill-{{ $item['status']->tone() }}" style="flex-grow: {{ $item['count'] }}" title="{{ $item['status']->label() }}: {{ $item['count'] }}"></span>@endif
            @endforeach
        </div>
        <ul class="legend">
            @foreach ($statuses as $item)
                <li><i class="fill-{{ $item['status']->tone() }}"></i>{{ $item['status']->label() }} <strong>{{ $item['count'] }}</strong>
                    <span class="text-muted">{{ $totalEquipment ? round(100 * $item['count'] / $totalEquipment) : 0 }}%</span></li>
            @endforeach
        </ul>
    </section>
</x-layout>
