@props(['title', 'subtitle' => null])
@php
    $user = auth()->user();
    $unread = $user->notifications()->unread()->count();
    $menu = $user->role->menu();
    // A page that is not in the menu itself marks the list it belongs to.
    $page = request()->route()->getName();
    $current = array_key_exists($page, $menu) ? $page : Str::replace('review', 'requests', Str::before($page, '.')).'.index';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} - MEMS</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<a class="visually-hidden-focusable skip" href="#main">Skip to content</a>
<header class="navbar navbar-expand-md">
    <a class="name" href="{{ route('home') }}"><b>MEMS</b> <span>{{ config('mems.hospital') }}</span></a>
    <button class="menu-button" type="button" data-bs-toggle="collapse" data-bs-target="#menu" aria-controls="menu" aria-expanded="false">Menu</button>
    <nav class="collapse navbar-collapse" id="menu" aria-label="Main">
        <ul>
            @foreach ($menu as $route => $label)
                <li><a href="{{ route($route) }}" @if ($route === $current) aria-current="page" @endif>{{ $label }}</a></li>
            @endforeach
        </ul>
        <ul class="person">
            <li><a href="{{ route('notifications.index') }}" aria-label="Notifications, {{ $unread }} unread" @if ($page === 'notifications.index') aria-current="page" @endif>Notifications @if ($unread)<b>{{ $unread }}</b>@endif</a></li>
            <li><a href="{{ route('password.edit') }}" title="{{ $user->role->label() }}. Change password" @if ($page === 'password.edit') aria-current="page" @endif>{{ $user->full_name }}</a></li>
            <li><form method="post" action="{{ route('logout') }}">@csrf<button type="submit">Sign out</button></form></li>
        </ul>
    </nav>
</header>

<main id="main">
    @if (session('status'))
        <p class="message" role="status">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <p class="message error" role="alert">{{ $errors->first('action') ?: 'Not saved. Correct the marked fields and try again.' }}</p>
    @endif
    <div class="heading">
        <h1>{{ $title }}</h1>
        @if ($subtitle)<p>{{ $subtitle }}</p>@endif
        @isset($actions)<div class="right">{{ $actions }}</div>@endisset
    </div>
    {{ $slot }}
</main>
<footer>This system records maintenance information only. It does not replace technical inspection, calibration, repair or safety approval by qualified personnel.</footer>
</body>
</html>
