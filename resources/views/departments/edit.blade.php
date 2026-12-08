<x-layout title="Edit Department" :subtitle="$department->name">
    <form class="panel" method="post" action="{{ route('departments.update', $department) }}">
        @csrf @method('put')
        <div class="row">
            <x-field class="col-md-5" label="Name" name="name" :value="$department->name" required maxlength="120" />
            <x-field class="col-md-7" label="Location" name="location" :value="$department->location" maxlength="200" />
        </div>
        <div class="form-buttons">
            <button class="btn btn-primary" type="submit">Save</button>
            <a class="btn btn-quiet" href="{{ route('departments.index') }}">Cancel</a>
        </div>
    </form>
</x-layout>
