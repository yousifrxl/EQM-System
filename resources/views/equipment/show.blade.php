@php($isOfficer = auth()->user()->hasRole(App\Enums\Role::MaintenanceOfficer))
<x-layout :title="$equipment->title().' '.$equipment->asset_code" :subtitle="$equipment->status->label()">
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

    <section>
        <h2>Device</h2>
        <dl>
            <x-fact label="Where">{{ collect([$equipment->department->name, $equipment->location])->filter()->implode(', ') }}</x-fact>
            <x-fact label="Importance">{{ $equipment->importance->label() }}</x-fact>
            <x-fact label="Manufacturer">{{ $equipment->manufacturer }}</x-fact>
            <x-fact label="Model">{{ $equipment->model }}</x-fact>
            <x-fact label="Serial number">{{ $equipment->serial_number }}</x-fact>
            <x-fact label="Bought">{{ $equipment->purchase_date?->format('j M Y') }}</x-fact>
            <x-fact label="Warranty until">{{ $equipment->warranty_expiry?->format('j M Y') }}{{ $equipment->warranty_expiry?->isPast() ? ' (expired)' : '' }}</x-fact>
        </dl>
        @if ($equipment->photo_path)<p class="photos"><img class="device-photo" src="{{ route('equipment.photo', $equipment) }}" alt="Photo of {{ $equipment->title() }}"></p>@endif
    </section>

    <section>
        <h2>Preventive maintenance</h2>
        @if ($schedules->isEmpty())
            <p class="none">Not scheduled.</p>
        @else
            <div class="scroll"><table>
                <thead><tr><th>Work</th><th>Every</th><th>Next due</th><th>Status</th><th>Technician</th></tr></thead>
                <tbody>
                @foreach ($schedules as $schedule)
                    <tr>
                        <td>@if ($isOfficer)<a href="{{ route('schedules.show', $schedule) }}">{{ $schedule->title }}</a>@else{{ $schedule->title }}@endif</td>
                        <td>{{ $schedule->interval_days }} days</td>
                        <td class="fixed"><x-due :schedule="$schedule" /></td>
                        <td>{{ $schedule->currentStatus()->label() }}</td>
                        <td>{{ $schedule->technician->full_name }}</td>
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
</x-layout>
