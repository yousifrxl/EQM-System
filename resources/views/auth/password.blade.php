<x-layout title="Change My Password">
    <form class="panel" style="max-width: 480px" method="post" action="{{ route('password.update') }}">
        @csrf @method('put')
        <x-field label="Current password" name="current_password" type="password" required autocomplete="current-password" />
        <x-field label="New password" name="new_password" type="password" required autocomplete="new-password" hint="At least 8 characters, with letters and numbers." />
        <x-field label="Repeat new password" name="new_password_confirmation" type="password" required autocomplete="new-password" />
        <button class="btn btn-primary" type="submit">Change password</button>
    </form>
</x-layout>
