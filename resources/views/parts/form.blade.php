<x-layout :title="$part->exists ? 'Edit Spare Part' : 'Add Spare Part'" :subtitle="$part->exists ? $part->part_number.' · '.$part->name : null">
    <form class="panel" method="post" action="{{ $part->exists ? route('parts.update', $part) : route('parts.store') }}">
        @csrf
        @if ($part->exists) @method('put') @endif
        <div class="row">
            <x-field class="col-md-4" label="Part number" name="part_number" :value="$part->part_number" required maxlength="80" />
            <x-field class="col-md-8" label="Name" name="name" :value="$part->name" required maxlength="150" />
            @unless ($part->exists)
                <x-field class="col-md-4" label="Quantity in stock" name="opening_stock" type="number" min="0" value="0" required />
            @endunless
            <x-field class="col-md-4" label="Reorder level" name="reorder_level" type="number" min="0" :value="$part->reorder_level ?? 0" required hint="You are alerted when stock falls to this number." />
            <x-field class="col-md-4" label="Unit cost" name="unit_cost" type="number" min="0" step="0.01" :value="$part->unit_cost ?? '0.00'" required />
        </div>
        <div class="form-buttons">
            <button class="btn btn-primary" type="submit">Save</button>
            <a class="btn btn-quiet" href="{{ route('parts.index') }}">Cancel</a>
        </div>
    </form>
    @if ($part->exists)
        <form class="panel" id="stock" method="post" action="{{ route('parts.adjust', $part) }}">
            @csrf @method('patch')
            <h2>Adjust stock</h2>
            <p>In stock now: <strong>{{ $part->quantity_in_stock }}</strong></p>
            <div class="row">
                <x-field class="col-md-4" label="Change" name="change" type="number" required hint="Use a minus sign to remove, for example -2." />
                <x-field class="col-md-8" label="Reason" name="reason" required maxlength="200" placeholder="Delivery, damaged item, count correction…" />
            </div>
            <button class="btn btn-quiet" type="submit">Adjust stock</button>
        </form>
    @endif
</x-layout>
