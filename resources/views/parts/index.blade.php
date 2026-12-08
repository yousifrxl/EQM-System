<x-layout title="Spare Parts Inventory">
    <x-slot:actions><a class="btn btn-primary" href="{{ route('parts.create') }}">Add part</a></x-slot>
    <form class="filters" method="get">
        <x-field class="grow" label="Search" name="q" type="search" :value="request('q')" placeholder="Part name or number" />
        <x-field label="Stock" name="low" type="select" :value="request('low')" :options="[1 => 'Low stock only']" placeholder="All" />
        <button class="btn btn-quiet" type="submit">Filter</button>
    </form>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Part no.</th><th>Name</th><th class="num">In stock</th><th class="num">Reorder level</th><th class="num">Unit cost</th><th>Alert</th><th><span class="visually-hidden">Actions</span></th></tr></thead>
            <tbody>
            @forelse ($parts as $part)
                <tr>
                    <td class="code">{{ $part->part_number }}</td>
                    <td>{{ $part->name }}</td>
                    <td class="num">{{ $part->quantity_in_stock }}</td>
                    <td class="num">{{ $part->reorder_level }}</td>
                    <td class="num">{{ number_format($part->unit_cost, 2) }}</td>
                    <td>@if ($part->isLowStock())<x-badge tone="danger" :label="$part->quantity_in_stock ? 'Low stock' : 'Out of stock'" />@endif</td>
                    <td class="actions">
                        <a class="btn btn-sm btn-quiet" href="{{ route('parts.edit', $part) }}#stock">Adjust stock</a>
                        <a class="btn btn-sm btn-quiet" href="{{ route('parts.edit', $part) }}">Edit</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="empty">{{ request()->query() ? 'No parts match these filters.' : 'No spare parts yet.' }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $parts->links() }}
    <p class="form-text">Stock goes down automatically when a technician records parts used in a repair. Costs are for reports only.</p>
</x-layout>
