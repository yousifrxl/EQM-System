<x-layout title="Departments">
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Name</th><th>Location</th><th class="num">Users</th><th class="num">Equipment</th><th><span class="visually-hidden">Actions</span></th></tr></thead>
            <tbody>
            @forelse ($departments as $department)
                <tr>
                    <td>{{ $department->name }}</td>
                    <td>{{ $department->location ?? '—' }}</td>
                    <td class="num">{{ $department->users_count }}</td>
                    <td class="num">{{ $department->equipment_count }}</td>
                    <td class="actions">
                        <a class="btn btn-sm btn-quiet" href="{{ route('departments.edit', $department) }}">Edit</a>
                        @if (! $department->users_count && ! $department->equipment_count)
                            <form method="post" action="{{ route('departments.destroy', $department) }}" data-confirm="Delete {{ $department->name }}?">
                                @csrf @method('delete')
                                <button class="btn btn-sm btn-quiet" type="submit">Delete</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="empty">No departments yet. Add the first one below.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $departments->links() }}

    <form class="panel" method="post" action="{{ route('departments.store') }}">
        @csrf
        <h2>New department</h2>
        <div class="row">
            <x-field class="col-md-5" label="Name" name="name" required maxlength="120" />
            <x-field class="col-md-7" label="Location" name="location" maxlength="200" />
        </div>
        <button class="btn btn-primary" type="submit">Add department</button>
    </form>
</x-layout>
