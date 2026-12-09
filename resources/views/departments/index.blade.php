<x-layout intro="Hospital departments. Every device and member of staff belongs to one." title="Departments">
    <section>
        @if ($departments->isEmpty())
            <p class="none">No departments yet.</p>
        @else
            <div class="scroll"><table class="linked">
                <thead><tr><th>Name</th><th class="number">Users</th><th class="number">Equipment</th><th><span class="visually-hidden">Actions</span></th></tr></thead>
                <tbody>
                @foreach ($departments as $department)
                    <tr>
                        <td><x-cell :title="$department->name" :href="route('departments.edit', $department)" :sub="[$department->location]" /></td>
                        <td class="number">{{ $department->users_count }}</td>
                        <td class="number">{{ $department->equipment_count }}</td>
                        <td>
                            @if (! $department->users_count && ! $department->equipment_count)
                                <form method="post" action="{{ route('departments.destroy', $department) }}" data-confirm="Delete {{ $department->name }}?">
                                    @csrf @method('delete')
                                    <button class="plain" type="submit" aria-label="Delete {{ $department->name }}">Delete</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
        @endif
        {{ $departments->links() }}
    </section>
    <section>
        <h2>New department</h2>
        <form method="post" action="{{ route('departments.store') }}">
            @csrf
            <div class="fields">
                <x-field label="Name" name="name" required maxlength="120" />
                <x-field label="Location" name="location" maxlength="200" />
            </div>
            <div class="buttons mt-1"><button class="main" type="submit">Add department</button></div>
        </form>
    </section>
</x-layout>
