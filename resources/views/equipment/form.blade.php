<x-layout :title="$equipment->exists ? 'Edit Equipment' : 'Register Equipment'" :subtitle="$equipment->exists ? $equipment->asset_code.' · '.$equipment->title() : null">
    <form class="panel" method="post" enctype="multipart/form-data" action="{{ $equipment->exists ? route('equipment.update', $equipment) : route('equipment.store') }}">
        @csrf
        @if ($equipment->exists) @method('put') @endif
        <div class="row">
            <x-field class="col-md-4" label="Asset code" name="asset_code" :value="$equipment->asset_code" required maxlength="60" placeholder="EQ-0012" />
            <x-field class="col-md-4" label="Department" name="department_id" type="select" :value="$equipment->department_id" :options="$departments" placeholder="Select a department" required />
            <x-field class="col-md-4" label="Purchase date" name="purchase_date" type="date" :value="$equipment->purchase_date?->toDateString()" max="{{ today()->toDateString() }}" />
            <x-field class="col-md-4" label="Equipment name" name="name" :value="$equipment->name" required maxlength="150" list="known-names" hint="Use the same name for devices that can replace each other." />
            <x-field class="col-md-4" label="Location" name="location" :value="$equipment->location" maxlength="200" />
            <x-field class="col-md-4" label="Warranty expiry" name="warranty_expiry" type="date" :value="$equipment->warranty_expiry?->toDateString()" />
            <x-field class="col-md-4" label="Model" name="model" :value="$equipment->model" maxlength="120" />
            <x-field class="col-md-4" label="Importance level" name="importance" type="select" :value="$equipment->importance" :options="App\Enums\Level::options()" placeholder="Select a level" required />
            <x-field class="col-md-4" label="Status" name="status" type="select" :value="$equipment->status" :options="App\Enums\EquipmentStatus::options()" required />
            <x-field class="col-md-4" label="Manufacturer" name="manufacturer" :value="$equipment->manufacturer" maxlength="120" />
            <x-field class="col-md-4" label="Serial number" name="serial_number" :value="$equipment->serial_number" maxlength="120" />
            <x-field class="col-md-4" label="Equipment photo" name="photo" type="file" accept="image/jpeg,image/png" hint="JPG or PNG, 5 MB at most." />
        </div>
        <datalist id="known-names">@foreach ($names as $name)<option value="{{ $name }}">@endforeach</datalist>
        <div class="form-buttons">
            <button class="btn btn-primary" type="submit">Save</button>
            <a class="btn btn-quiet" href="{{ $equipment->exists ? route('equipment.show', $equipment) : route('equipment.index') }}">Cancel</a>
        </div>
    </form>
</x-layout>
