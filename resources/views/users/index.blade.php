<x-layout title="Users">
    <x-slot:actions><a class="button main" href="{{ route('users.create') }}">New user</a></x-slot>
    <form class="filters" method="get">
        <x-field label="Role" name="role" type="select" :value="request('role')" :options="App\Enums\Role::options()" placeholder="All" />
        <x-field label="Name or email" name="q" type="search" :value="request('q')" />
        <button type="submit">Find</button>
    </form>
    @if ($users->isEmpty())
        <p class="none">No users found.</p>
    @else
        <div class="scroll"><table class="linked">
            <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Department</th><th>Account</th></tr></thead>
            <tbody>
            @foreach ($users as $user)
                <tr @class(['past' => ! $user->is_active])>
                    <td><a href="{{ route('users.edit', $user) }}">{{ $user->full_name }}</a></td>
                    <td>{{ $user->email }}</td>
                    <td>{{ $user->role->label() }}</td>
                    <td>{{ $user->department?->name }}</td>
                    <td>{{ $user->is_active ? 'Active' : 'Deactivated' }}</td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
    @endif
    {{ $users->links() }}
</x-layout>
