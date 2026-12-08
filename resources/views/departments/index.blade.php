<x-layout title="Departments">
    <section>
        @if ($departments->isEmpty())
            <p class="none">No departments yet.</p>
        @else
            <div class="scroll"><table class="linked">
                <thead><tr><th>Name</th><th>Location</th><th class="number">Users</th><th class="number">Equipment</th><th><span class="visually-hidden">Actions</span></th></tr></thead>
                <tbody>
                @foreach ($departments as $department)
                    <tr>
                        <td><a href="{{ route('departments.edit', $department) }}">{{ $department->name }}</a></td>
                        <td>{{ $department->location }}</td>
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
            <x-field label="Name" name="name" required maxlength="120" />
            <x-field label="Location" name="location" maxlength="200" />
            <div class="buttons"><button class="main" type="submit">Add department</button></div>
        </form>
    </section>
</x-layout>
