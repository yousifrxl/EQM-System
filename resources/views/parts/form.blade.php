<x-layout :intro="$part->exists ? 'Change the stock or the details of this part.' : 'Add a spare part to the store.'" :title="$part->exists ? $part->name : 'Add part'" :subtitle="$part->exists ? $part->part_number : null">
    @if ($part->exists)
        <section id="stock">
            <h2>Stock <span class="count">{{ $part->quantity_in_stock }} now</span></h2>
            <form method="post" action="{{ route('parts.adjust', $part) }}">
                @csrf @method('patch')
                <div class="fields">
                    <x-field label="Add or remove" name="change" type="number" required hint="For example 10, or -2 to remove" />
                    <x-field label="Reason" name="reason" required maxlength="200" />
                </div>
                <div class="buttons mt-1"><button class="main" type="submit">Change stock</button></div>
            </form>
        </section>
    @endif
    <section>
        @if ($part->exists)<h2>Details</h2>@endif
        <form method="post" action="{{ $part->exists ? route('parts.update', $part) : route('parts.store') }}">
            @csrf
            @if ($part->exists) @method('put') @endif
            <div class="fields">
                <x-field label="Name" name="name" :value="$part->name" required maxlength="150" />
                <x-field label="Part number" name="part_number" :value="$part->part_number" required maxlength="80" />
                @unless ($part->exists)
                    <x-field label="In stock" name="opening_stock" type="number" min="0" value="0" required />
                @endunless
                <x-field label="Reorder at" name="reorder_level" type="number" min="0" :value="$part->reorder_level ?? 0" required />
                <x-field label="Unit cost" name="unit_cost" type="number" min="0" step="0.01" :value="$part->unit_cost ?? '0.00'" required />
            </div>
            <div class="buttons mt-1">
                <button @class(['main' => ! $part->exists]) type="submit">Save</button>
                <a class="button" href="{{ route('parts.index') }}">{{ $part->exists ? 'Back to parts' : 'Cancel' }}</a>
            </div>
        </form>
    </section>
</x-layout>
