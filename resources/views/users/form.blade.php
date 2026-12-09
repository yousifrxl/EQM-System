<x-layout intro="Change this person's details, password or access." :title="$user->exists ? $user->full_name : 'New user'" :subtitle="$user->exists ? $user->role->label().($user->is_active ? '' : ', deactivated') : null">
    <section>
        @if ($user->exists)<h2>Details</h2>@endif
        <form method="post" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}">
            @csrf
            @if ($user->exists) @method('put') @endif
            <div class="fields">
                <x-field label="Full name" name="full_name" :value="$user->full_name" required maxlength="150" />
                <x-field label="Email" name="email" type="email" :value="$user->email" required />
                <x-field label="Role" name="role" type="select" :value="$user->role" :options="App\Enums\Role::options()" placeholder="Choose" required />
                <x-field label="Department" name="department_id" type="select" :value="$user->department_id" :options="$departments" placeholder="None" hint="Needed for department staff" />
                <x-field label="Specialization" name="specialization" :value="$user->specialization" hint="Technicians only" />
            </div>
            @unless ($user->exists)
                <div class="fields">
                    <x-field label="First password" name="password" type="password" required autocomplete="new-password" hint="At least 8 characters, with letters and numbers" />
                    <x-field label="Repeat password" name="password_confirmation" type="password" required autocomplete="new-password" />
                </div>
            @endunless
            <div class="buttons mt-1">
                <button class="main" type="submit">{{ $user->exists ? 'Save' : 'Create account' }}</button>
                <a class="button" href="{{ route('users.index') }}">Cancel</a>
            </div>
        </form>
    </section>
    @if ($user->exists)
        <section id="reset">
            <h2>New password</h2>
            <form method="post" action="{{ route('users.password', $user) }}">
                @csrf @method('put')
                <div class="fields">
                    <x-field label="New password" name="new_password" type="password" required autocomplete="new-password" hint="At least 8 characters, with letters and numbers" />
                    <x-field label="Repeat password" name="new_password_confirmation" type="password" required autocomplete="new-password" />
                </div>
                <div class="buttons mt-1"><button type="submit">Reset password</button></div>
            </form>
        </section>
        @unless ($user->is(auth()->user()))
            <section>
                <h2>Account</h2>
                <form method="post" action="{{ route('users.toggle', $user) }}" @if ($user->is_active) data-confirm="Deactivate {{ $user->full_name }}? They will be signed out and cannot sign in." @endif>
                    @csrf @method('patch')
                    <p>{{ $user->is_active ? 'This person can sign in.' : 'This person cannot sign in.' }} Accounts are not deleted, so the maintenance history stays complete.</p>
                    <button type="submit">{{ $user->is_active ? 'Deactivate' : 'Activate' }}</button>
                </form>
            </section>
        @endunless
    @endif
</x-layout>
