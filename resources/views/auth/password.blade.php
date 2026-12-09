<x-layout intro="Choose a new password for your account." title="Change my password">
    <section>
        <form method="post" action="{{ route('password.update') }}">
            @csrf @method('put')
            <x-field label="Current password" name="current_password" type="password" required autocomplete="current-password" />
            <x-field label="New password" name="new_password" type="password" required autocomplete="new-password" hint="At least 8 characters, with letters and numbers" />
            <x-field label="Repeat password" name="new_password_confirmation" type="password" required autocomplete="new-password" />
            <div class="buttons"><button class="main" type="submit">Change password</button></div>
        </form>
    </section>
</x-layout>
