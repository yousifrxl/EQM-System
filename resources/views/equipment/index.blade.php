<x-layout title="Equipment">
    @if (auth()->user()->hasRole(App\Enums\Role::MaintenanceOfficer))
        <x-slot:actions><a class="button main" href="{{ route('equipment.create') }}">Add equipment</a></x-slot>
    @endif
    <form class="filters" method="get">
        <x-field label="Department" name="department" type="select" :value="request('department')" :options="$departments" placeholder="All" />
        <x-field label="Status" name="status" type="select" :value="request('status')" :options="App\Enums\EquipmentStatus::options()" placeholder="All" />
        <x-field label="Importance" name="importance" type="select" :value="request('importance')" :options="App\Enums\Level::options()" placeholder="All" />
        <x-field label="Name, code or serial number" name="q" type="search" :value="request('q')" />
        <button type="submit">Find</button>
    </form>
    @if ($equipment->isEmpty())
        <p class="none">No equipment found.</p>
    @else
        <div class="scroll"><table class="linked">
            <thead><tr><th>Code</th><th>Name</th><th>Department</th><th>Location</th><th>Serial number</th><th>Importance</th><th>Status</th></tr></thead>
            <tbody>
            @foreach ($equipment as $item)
                <tr @class(['past' => $item->status === App\Enums\EquipmentStatus::Retired])>
                    <td class="fixed"><a href="{{ route('equipment.show', $item) }}">{{ $item->asset_code }}</a></td>
                    <td>{{ $item->title() }}</td>
                    <td>{{ $item->department->name }}</td>
                    <td>{{ $item->location }}</td>
                    <td class="fixed">{{ $item->serial_number }}</td>
                    <td>{{ $item->importance->label() }}</td>
                    <td>@if ($item->status === App\Enums\EquipmentStatus::OutOfService)<b class="urgent">{{ $item->status->label() }}</b>@else{{ $item->status->label() }}@endif</td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
    @endif
    {{ $equipment->links() }}
</x-layout>
