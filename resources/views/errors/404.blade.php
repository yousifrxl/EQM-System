<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Page not found · MEMS</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="login-page">
<main class="login-card">
    <x-logo class="logo-lg" />
    <h1>Page not found</h1>
    <p>The page or record does not exist.</p>
    <a class="btn btn-primary w-100" href="{{ route('home') }}">Go to my start page</a>
</main>
</body>
</html>
