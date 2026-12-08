<x-plain title="Sign in" heading="Medical equipment maintenance">
    <form method="post" action="{{ route('login') }}">
        @csrf
        <x-field label="Email" name="email" type="email" required autofocus autocomplete="username" />
        <x-field label="Password" name="password" type="password" required autocomplete="current-password" />
        <div class="buttons"><button class="main" type="submit">Sign in</button></div>
    </form>
    <p class="quiet">Forgotten password: ask the system administrator.</p>
</x-plain>
