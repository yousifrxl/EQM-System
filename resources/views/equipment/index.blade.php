@php($canEdit = auth()->user()->hasRole(App\Enums\Role::MaintenanceOfficer))
<x-layout title="Equipment Register">
    @if ($canEdit)
        <x-slot:actions><a class="btn btn-primary" href="{{ route('equipment.create') }}">Add equipment</a></x-slot>
    @endif

    <form class="filters" method="get">
        <x-field class="grow" label="Search" name="q" type="search" :value="request('q')" placeholder="Name, asset code or serial number" />
        <x-field label="Department" name="department" type="select" :value="request('department')" :options="$departments" placeholder="All" />
        <x-field label="Status" name="status" type="select" :value="request('status')" :options="App\Enums\EquipmentStatus::options()" placeholder="All" />
        <x-field label="Importance" name="importance" type="select" :value="request('importance')" :options="App\Enums\Level::options()" placeholder="All" />
        <button class="btn btn-quiet" type="submit">Filter</button>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Asset code</th><th>Name</th><th>Department</th><th>Location</th><th>Importance</th><th>Status</th><th><span class="visually-hidden">Actions</span></th></tr></thead>
            <tbody>
            @forelse ($equipment as $item)
                <tr>
                    <td class="code">{{ $item->asset_code }}</td>
                    <td>{{ $item->title() }}</td>
                    <td>{{ $item->department->name }}</td>
                    <td>{{ $item->location ?? '—' }}</td>
                    <td><x-badge :of="$item->importance" /></td>
                    <td><x-badge :of="$item->status" /></td>
                    <td class="actions">
                        <a class="btn btn-sm btn-quiet" href="{{ route('equipment.show', $item) }}">View</a>
                        @if ($canEdit)<a class="btn btn-sm btn-quiet" href="{{ route('equipment.edit', $item) }}">Edit</a>@endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="empty">No equipment matches these filters.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $equipment->links() }}
</x-layout>
