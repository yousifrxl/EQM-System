{{-- A page without the menu: sign-in and errors --}}
@props(['title'])
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} - MEMS</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="sign-in">
<main>
    <div class="name">{{ config('mems.hospital') }}<span>Equipment maintenance</span></div>
    <h1>{{ $title }}</h1>
    {{ $slot }}
</main>
</body>
</html>
