<x-layout title="Spare parts">
    <x-slot:actions><a class="button main" href="{{ route('parts.create') }}">Add part</a></x-slot>
    <form class="filters" method="get">
        <x-field label="Stock" name="low" type="select" :value="request('low')" :options="[1 => 'Low stock only']" placeholder="All" />
        <x-field label="Name or number" name="q" type="search" :value="request('q')" />
        <button type="submit">Find</button>
    </form>
    @if ($parts->isEmpty())
        <p class="none">No parts found.</p>
    @else
        <div class="scroll"><table class="linked">
            <thead><tr><th>Part number</th><th>Name</th><th class="number">In stock</th><th class="number">Reorder at</th><th class="number">Unit cost</th><th></th></tr></thead>
            <tbody>
            @foreach ($parts as $part)
                <tr>
                    <td class="fixed"><a href="{{ route('parts.edit', $part) }}">{{ $part->part_number }}</a></td>
                    <td>{{ $part->name }}</td>
                    <td class="number">{{ $part->quantity_in_stock }}</td>
                    <td class="number">{{ $part->reorder_level }}</td>
                    <td class="number">{{ number_format($part->unit_cost, 2) }}</td>
                    <td>@if ($part->isLowStock())<b class="urgent">{{ $part->quantity_in_stock ? 'Low stock' : 'Out of stock' }}</b>@endif</td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
    @endif
    {{ $parts->links() }}
</x-layout>
