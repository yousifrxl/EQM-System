<x-layout intro="Change the name or location of this department." :title="'Edit '.$department->name">
    <section>
        <form method="post" action="{{ route('departments.update', $department) }}">
            @csrf @method('put')
            <div class="fields">
                <x-field label="Name" name="name" :value="$department->name" required maxlength="120" />
                <x-field label="Location" name="location" :value="$department->location" maxlength="200" />
            </div>
            <div class="buttons mt-1">
                <button class="main" type="submit">Save</button>
                <a class="button" href="{{ route('departments.index') }}">Cancel</a>
            </div>
        </form>
    </section>
</x-layout>
