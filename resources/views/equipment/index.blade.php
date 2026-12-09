@php($isOfficer = auth()->user()->hasRole(App\Enums\Role::MaintenanceOfficer))
@php($pulse = app(App\Services\MaintenancePulse::class)->for($equipment->pluck('id')))
<x-layout intro="All registered medical devices, where they are and what condition they are in." title="Equipment">
    @if ($isOfficer)
        <x-slot:actions><a class="button main" href="{{ route('equipment.create') }}">Add equipment</a></x-slot>
    @endif
    <section class="list">
    <x-filters>
        <x-field label="Name, code or serial number" name="q" type="search" :value="request('q')" />
        <x-field label="Department" name="department" type="select" :value="request('department')" :options="$departments" placeholder="All" />
        <x-field label="Status" name="status" type="select" :value="request('status')" :options="App\Enums\EquipmentStatus::options()" placeholder="All" />
        <x-field label="Importance" name="importance" type="select" :value="request('importance')" :options="App\Enums\Level::options()" placeholder="All" />
    </x-filters>
    @if ($equipment->isEmpty())
        <p class="none">No equipment found.@if (request()->query()) <a href="{{ route('equipment.index') }}">Show all equipment</a>@endif</p>
    @else
        <div class="scroll"><table class="linked">
            <thead><tr><th>Device</th><th>Where</th><th>Serial number</th><th>Importance</th><th>Status</th></tr></thead>
            <tbody>
            @foreach ($equipment as $item)
                <tr @class(['past' => $item->status === App\Enums\EquipmentStatus::Retired])>
                    <td><x-cell :title="$item->title()" :href="route('equipment.show', $item)" :sub="[$item->asset_code]" :pulse="$pulse[$item->id] ?? []" /></td>
                    <td>{{ collect([$item->department->name, $item->location])->filter()->implode(', ') }}</td>
                    <td class="fixed">{{ $item->serial_number }}</td>
                    <td>{{ $item->importance->label() }}</td>
                    <td><x-status :of="$item->status" /></td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
        <x-pulse-key />
    @endif
    {{ $equipment->links() }}
    </section>
</x-layout>
