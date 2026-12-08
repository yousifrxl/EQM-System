<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in · MEMS</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="login-page">
<main class="login-card">
    <x-logo class="logo-lg" />
    <h1>Medical Equipment Maintenance System</h1>
    <form method="post" action="{{ route('login') }}">
        @csrf
        <x-field label="Email" name="email" type="email" placeholder="name@hospital.org" required autofocus autocomplete="username" />
        <x-field label="Password" name="password" type="password" required autocomplete="current-password" />
        <button class="btn btn-primary w-100" type="submit">Sign in</button>
    </form>
    <p class="login-help">Forgot your password? Contact the system administrator.</p>
</main>
</body>
</html>
