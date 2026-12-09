<x-layout intro="Spare parts in store. Parts used in a repair are taken off the stock automatically." title="Spare parts">
    <x-slot:actions><a class="button main" href="{{ route('parts.create') }}">Add part</a></x-slot>
    <section class="list">
    <x-filters>
        <x-field label="Name or number" name="q" type="search" :value="request('q')" />
        <x-field label="Stock" name="low" type="select" :value="request('low')" :options="[1 => 'Low stock only']" placeholder="All" />
    </x-filters>
    @if ($parts->isEmpty())
        <p class="none">No parts found.@if (request()->query()) <a href="{{ route('parts.index') }}">Show all parts</a>@endif</p>
    @else
        <div class="scroll"><table class="linked">
            <thead><tr><th>Part</th><th>Stock</th><th class="number">In stock</th><th class="number">Reorder at</th><th class="number">Unit cost</th></tr></thead>
            <tbody>
            @foreach ($parts as $part)
                <tr>
                    <td><x-cell :title="$part->name" :href="route('parts.edit', $part)" :sub="[$part->part_number]" /></td>
                    <td>@if (! $part->quantity_in_stock)<x-status label="Out of stock" mark="cross" tone="red" />@elseif ($part->isLowStock())<x-status label="Low stock" :mark=".5" tone="amber" />@else<x-status label="Enough" :mark="1" tone="green" />@endif</td>
                    <td class="number">{{ $part->quantity_in_stock }}</td>
                    <td class="number">{{ $part->reorder_level }}</td>
                    <td class="number">{{ number_format($part->unit_cost, 2) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
    @endif
    {{ $parts->links() }}
    </section>
</x-layout>
