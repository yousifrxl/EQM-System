<x-layout title="Manage Users and Roles">
    <x-slot:actions><a class="btn btn-primary" href="{{ route('users.create') }}">New user</a></x-slot>

    <form class="filters" method="get">
        <x-field class="grow" label="Search" name="q" type="search" :value="request('q')" placeholder="Name or email" />
        <x-field label="Role" name="role" type="select" :value="request('role')" :options="App\Enums\Role::options()" placeholder="All roles" />
        <button class="btn btn-quiet" type="submit">Filter</button>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Department</th><th>Account</th><th><span class="visually-hidden">Actions</span></th></tr></thead>
            <tbody>
            @forelse ($users as $user)
                <tr>
                    <td>{{ $user->full_name }}</td>
                    <td>{{ $user->email }}</td>
                    <td>{{ $user->role->label() }}</td>
                    <td>{{ $user->department?->name ?? '—' }}</td>
                    <td><x-badge :tone="$user->is_active ? 'ok' : 'neutral'" :label="$user->is_active ? 'Active' : 'Inactive'" /></td>
                    <td class="actions">
                        <a class="btn btn-sm btn-quiet" href="{{ route('users.edit', $user) }}">Edit</a>
                        <a class="btn btn-sm btn-quiet" href="{{ route('users.edit', $user) }}#reset">Reset password</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty">No users match these filters.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $users->links() }}
</x-layout>
