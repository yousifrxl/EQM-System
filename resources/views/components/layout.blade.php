@props(['title', 'subtitle' => null])
@php($user = auth()->user())
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · MEMS</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<a class="visually-hidden-focusable skip-link" href="#main">Skip to content</a>

<header class="topbar">
    <button class="btn menu-toggle d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#menu" aria-controls="menu" aria-label="Open menu">
        <svg width="20" height="20" viewBox="0 0 20 20" aria-hidden="true"><path d="M2 5h16M2 10h16M2 15h16" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
    </button>
    <a class="brand" href="{{ route('home') }}">
        <x-logo />
        <span><strong>MEMS</strong> <span class="brand-long">Medical Equipment Maintenance System</span></span>
    </a>
    <div class="topbar-end">
        @if (Route::has('notifications.index'))
            @php($unread = $user->notifications()->unread()->count())
            <a class="bell" href="{{ route('notifications.index') }}" aria-label="Notifications, {{ $unread }} unread">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9a6 6 0 1 1 12 0c0 6 2.5 7 2.5 7h-17S6 15 6 9M10 20a2.2 2.2 0 0 0 4 0"/></svg>
                @if ($unread)<span class="bell-count">{{ $unread > 99 ? '99+' : $unread }}</span>@endif
            </a>
        @endif
        <div class="dropdown">
            <button class="btn account dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <span class="account-name">{{ $user->full_name }}</span>
                <span class="account-role">{{ $user->role->label() }}</span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                @if (Route::has('password.edit'))
                    <li><a class="dropdown-item" href="{{ route('password.edit') }}">Change my password</a></li>
                    <li><hr class="dropdown-divider"></li>
                @endif
                <li>
                    <form method="post" action="{{ route('logout') }}">
                        @csrf
                        <button class="dropdown-item" type="submit">Sign out</button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>

<div class="shell">
    <nav class="sidebar offcanvas-lg offcanvas-start" id="menu" tabindex="-1" aria-label="Main menu">
        <div class="offcanvas-header d-lg-none">
            <strong>Menu</strong>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#menu" aria-label="Close menu"></button>
        </div>
        <ul>
            @foreach ($user->role->menu() as $route => $label)
                @continue(! Route::has($route))
                @php($section = Str::before($route, '.'))
                @php($active = request()->routeIs($route) || (request()->routeIs("$section.*") && ! array_key_exists(request()->route()->getName(), $user->role->menu()) && Str::endsWith($route, '.index')))
                <li><a href="{{ route($route) }}" @class(['active' => $active]) @if ($active) aria-current="page" @endif>{{ $label }}</a></li>
            @endforeach
        </ul>
    </nav>

    <main id="main" class="content">
        <div class="page-head">
            <div>
                <h1>{{ $title }}</h1>
                @if ($subtitle)<p class="subtitle">{{ $subtitle }}</p>@endif
            </div>
            @isset($actions)<div class="page-actions">{{ $actions }}</div>@endisset
        </div>

        @if (session('status'))
            <div class="alert alert-success" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                @if ($errors->has('action'))
                    {{ $errors->first('action') }}
                @else
                    Some details need your attention. Check the marked fields below.
                @endif
            </div>
        @endif

        {{ $slot }}

        <footer class="safety">
            This system records maintenance information only. It does not replace technical inspection,
            calibration, repair or safety approval by qualified personnel.
        </footer>
    </main>
</div>
</body>
</html>
