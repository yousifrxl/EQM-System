<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>You cannot open this page · MEMS</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="login-page">
<main class="login-card">
    <x-logo class="logo-lg" />
    <h1>You cannot open this page</h1>
    <p>Your role does not have access to it. If you think it should, contact the system administrator.</p>
    <a class="btn btn-primary w-100" href="{{ route('home') }}">Go to my start page</a>
</main>
</body>
</html>
