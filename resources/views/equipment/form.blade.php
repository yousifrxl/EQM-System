<x-layout intro="Register a device or update its details. Fields marked * are required." :title="$equipment->exists ? 'Edit '.$equipment->title() : 'Add equipment'" :subtitle="$equipment->exists ? $equipment->asset_code : null">
    <form method="post" enctype="multipart/form-data" action="{{ $equipment->exists ? route('equipment.update', $equipment) : route('equipment.store') }}">
        @csrf
        @if ($equipment->exists) @method('put') @endif
        <section>
            <h2>Device</h2>
            <div class="fields">
                <x-field label="Name" name="name" :value="$equipment->name" required maxlength="150" list="known-names" hint="Use the same name for devices that can replace each other" />
                <x-field label="Asset code" name="asset_code" :value="$equipment->asset_code" required maxlength="60" />
                <x-field label="Manufacturer" name="manufacturer" :value="$equipment->manufacturer" maxlength="120" />
                <x-field label="Model" name="model" :value="$equipment->model" maxlength="120" />
                <x-field label="Serial number" name="serial_number" :value="$equipment->serial_number" maxlength="120" />
            </div>
            <x-field label="Photo" name="photo" type="file" accept="image/jpeg,image/png" hint="JPG or PNG, 5 MB at most" />
            <datalist id="known-names">@foreach ($names as $name)<option value="{{ $name }}">@endforeach</datalist>
        </section>
        <section>
            <h2>Place and use</h2>
            <div class="fields">
                <x-field label="Department" name="department_id" type="select" :value="$equipment->department_id" :options="$departments" placeholder="Choose" required />
                <x-field label="Location" name="location" :value="$equipment->location" maxlength="200" />
                <x-field label="Importance" name="importance" type="select" :value="$equipment->importance" :options="App\Enums\Level::options()" placeholder="Choose" required />
                <x-field label="Status" name="status" type="select" :value="$equipment->status" :options="App\Enums\EquipmentStatus::options()" required />
                <x-field label="Bought" name="purchase_date" type="date" :value="$equipment->purchase_date?->toDateString()" max="{{ today()->toDateString() }}" />
                <x-field label="Warranty until" name="warranty_expiry" type="date" :value="$equipment->warranty_expiry?->toDateString()" />
            </div>
            <div class="buttons">
                <button class="main" type="submit">Save</button>
                <a class="button" href="{{ $equipment->exists ? route('equipment.show', $equipment) : route('equipment.index') }}">Cancel</a>
            </div>
        </section>
    </form>
</x-layout>
