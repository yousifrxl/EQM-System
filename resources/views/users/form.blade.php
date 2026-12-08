<x-layout :title="$user->exists ? 'Edit User' : 'New User'" :subtitle="$user->exists ? $user->full_name : null">
    <form class="panel" method="post" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}">
        @csrf
        @if ($user->exists) @method('put') @endif
        <div class="row">
            <x-field class="col-md-6" label="Full name" name="full_name" :value="$user->full_name" required maxlength="150" />
            <x-field class="col-md-6" label="Email" name="email" type="email" :value="$user->email" required />
            <x-field class="col-md-4" label="Role" name="role" type="select" :value="$user->role" :options="App\Enums\Role::options()" placeholder="Select a role" required />
            <x-field class="col-md-4" label="Department" name="department_id" type="select" :value="$user->department_id" :options="$departments" placeholder="None" hint="Required for Department Staff." />
            <x-field class="col-md-4" label="Specialization" name="specialization" :value="$user->specialization" hint="For technicians, for example: Radiology equipment." />
            @unless ($user->exists)
                <x-field class="col-md-6" label="First password" name="password" type="password" required autocomplete="new-password" hint="At least 8 characters, with letters and numbers." />
                <x-field class="col-md-6" label="Repeat password" name="password_confirmation" type="password" required autocomplete="new-password" />
            @endunless
        </div>
        <div class="form-buttons">
            <button class="btn btn-primary" type="submit">{{ $user->exists ? 'Save' : 'Create account' }}</button>
            <a class="btn btn-quiet" href="{{ route('users.index') }}">Cancel</a>
        </div>
    </form>

    @if ($user->exists)
        <div class="row">
            <div class="col-lg-6">
                <form class="panel" id="reset" method="post" action="{{ route('users.password', $user) }}">
                    @csrf @method('put')
                    <h2>Reset password</h2>
                    <x-field label="New password" name="new_password" type="password" required autocomplete="new-password" hint="At least 8 characters, with letters and numbers. The user is signed out everywhere." />
                    <x-field label="Repeat new password" name="new_password_confirmation" type="password" required autocomplete="new-password" />
                    <button class="btn btn-quiet" type="submit">Reset password</button>
                </form>
            </div>
            @unless ($user->is(auth()->user()))
                <div class="col-lg-6">
                    <form class="panel" method="post" action="{{ route('users.toggle', $user) }}" @if ($user->is_active) data-confirm="Deactivate {{ $user->full_name }}? They will be signed out and cannot sign in." @endif>
                        @csrf @method('patch')
                        <h2>Account status</h2>
                        <p>{{ $user->is_active ? 'This user can sign in.' : 'This user cannot sign in.' }} Accounts are never deleted, so the maintenance history stays complete.</p>
                        <button class="btn btn-quiet" type="submit">{{ $user->is_active ? 'Deactivate' : 'Activate' }}</button>
                    </form>
                </div>
            @endunless
        </div>
    @endif
</x-layout>
