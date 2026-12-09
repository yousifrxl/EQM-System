<x-layout intro="Who can sign in, and what each person is allowed to do." title="Users">
    <x-slot:actions><a class="button main" href="{{ route('users.create') }}">New user</a></x-slot>
    <section class="list">
    <x-filters>
        <x-field label="Name or email" name="q" type="search" :value="request('q')" />
        <x-field label="Role" name="role" type="select" :value="request('role')" :options="App\Enums\Role::options()" placeholder="All" />
    </x-filters>
    @if ($users->isEmpty())
        <p class="none">No users found. <a href="{{ route('users.index') }}">Show all users</a></p>
    @else
        <div class="scroll"><table class="linked">
            <thead><tr><th>Name</th><th>Role</th><th>Department</th><th>Account</th></tr></thead>
            <tbody>
            @foreach ($users as $user)
                <tr @class(['past' => ! $user->is_active])>
                    <td><x-cell :title="$user->full_name" :href="route('users.edit', $user)" :sub="[$user->email]" /></td>
                    <td>{{ $user->role->label() }}</td>
                    <td>{{ $user->department?->name }}</td>
                    <td>@if ($user->is_active)<x-status label="Active" :mark="1" tone="green" />@else<x-status label="Deactivated" mark="dash" tone="quiet" />@endif</td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
    @endif
    {{ $users->links() }}
    </section>
</x-layout>
