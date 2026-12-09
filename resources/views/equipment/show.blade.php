@php($isOfficer = auth()->user()->hasRole(App\Enums\Role::MaintenanceOfficer))
@php($pulse = app(App\Services\MaintenancePulse::class)->for([$equipment->id])[$equipment->id] ?? [])
<x-layout intro="This device's details, its planned maintenance and every repair made to it." :title="$equipment->title()" :subtitle="$equipment->asset_code">
    <x-slot:state><x-status :of="$equipment->status" /></x-slot>
    @if ($isOfficer)
        <x-slot:actions>
            <a class="button" href="{{ route('equipment.edit', $equipment) }}">Edit</a>
            @if ($equipment->status !== App\Enums\EquipmentStatus::Retired)
                <form method="post" action="{{ route('equipment.retire', $equipment) }}" data-confirm="Retire {{ $equipment->asset_code }}? Its preventive schedules will end. Its history is kept.">
                    @csrf @method('patch')
                    <button type="submit">Retire</button>
                </form>
            @endif
        </x-slot>
    @endif

    <section class="device-pulse">
        <h2>Last 6 months</h2>
        <x-pulse :events="$pulse" />
        <div class="pulse-scale" aria-hidden="true"><span>{{ today()->subDays(App\Services\MaintenancePulse::DAYS)->format('j M') }}</span><span>Today</span></div>
        <x-pulse-key />
    </section>

    <div class="split">
        <aside aria-labelledby="details-heading">
            <h2 id="details-heading">Details</h2>
            @if ($equipment->photo_path)<p class="photos mb-3 mt-0"><img class="device-photo" src="{{ route('equipment.photo', $equipment) }}" alt="Photo of {{ $equipment->title() }}"></p>@endif
            <dl>
                <x-fact label="Where">{{ collect([$equipment->department->name, $equipment->location])->filter()->implode(', ') }}</x-fact>
                <x-fact label="Importance">{{ $equipment->importance->label() }}</x-fact>
                <x-fact label="Manufacturer">{{ $equipment->manufacturer }}</x-fact>
                <x-fact label="Model">{{ $equipment->model }}</x-fact>
                <x-fact label="Serial number">{{ $equipment->serial_number }}</x-fact>
                <x-fact label="Bought">{{ $equipment->purchase_date?->format('j M Y') }}</x-fact>
                <x-fact label="Warranty until">{{ $equipment->warranty_expiry?->format('j M Y') }}{{ $equipment->warranty_expiry?->isPast() ? ' (expired)' : '' }}</x-fact>
            </dl>
        </aside>
        <div>
            <section>
                <h2>Preventive maintenance</h2>
                @if ($schedules->isEmpty())
                    <p class="none">Not scheduled.@if ($isOfficer && $equipment->status !== App\Enums\EquipmentStatus::Retired) <a href="{{ route('schedules.create') }}">New schedule</a>@endif</p>
                @else
                    <div class="scroll"><table @class(['linked' => $isOfficer])>
                        <thead><tr><th>Work</th><th>Technician</th><th>Status</th><th>Next due</th></tr></thead>
                        <tbody>
                        @foreach ($schedules as $schedule)
                            <tr>
                                <td><x-cell :title="$schedule->title" :href="$isOfficer ? route('schedules.show', $schedule) : null" :sub="['Every '.$schedule->interval_days.' days']" /></td>
                                <td>{{ $schedule->technician->full_name }}</td>
                                <td><x-status :of="$schedule->currentStatus()" /></td>
                                <td class="fixed"><x-due :schedule="$schedule" /></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table></div>
                @endif
            </section>
            <section>
                <h2>History</h2>
                <x-history :entries="$history" requests />
            </section>
        </div>
    </div>
</x-layout>
