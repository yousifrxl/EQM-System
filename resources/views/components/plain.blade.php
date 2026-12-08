{{-- A page without the menu: sign-in and errors --}}
@props(['title', 'heading' => null])
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} - MEMS</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="sign-in">
<header class="navbar"><span class="name"><b>MEMS</b> {{ config('mems.hospital') }}</span></header>
<main>
    <h1>{{ $heading ?? $title }}</h1>
    {{ $slot }}
</main>
</body>
</html>
