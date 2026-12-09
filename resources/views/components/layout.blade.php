@props(['title', 'subtitle' => null, 'kicker' => null, 'intro' => null])
@php
    $user = auth()->user();
    $unread = $user->notifications()->unread()->count();
    $menu = $user->role->menu();
    // A page that is not in the menu itself marks the list it belongs to.
    $page = request()->route()->getName();
    $current = array_key_exists($page, $menu) ? $page : Str::replace('review', 'requests', Str::before($page, '.')).'.index';
    // The search box opens the main list of each role.
    $search = collect(['requests.index' => 'Search requests', 'equipment.index' => 'Search equipment', 'users.index' => 'Search users'])->intersectByKeys($menu);
    // Small counts beside the menu items: what is waiting in each list.
    $counts = match ($user->role) {
        App\Enums\Role::MaintenanceOfficer => [
            'requests.index' => ($n = App\Models\MaintenanceRequest::open()->count()) ? "$n open" : null,
            'schedules.index' => ($n = App\Models\PreventiveSchedule::overdue()->count()) ? "$n late" : null,
        ],
        App\Enums\Role::DepartmentStaff => [
            'requests.index' => ($n = App\Models\MaintenanceRequest::visibleTo($user)->open()->count()) ? "$n open" : null,
        ],
        App\Enums\Role::Technician => [
            'tasks.index' => ($n = $user->openTasks()->count()) ? "$n open" : null,
        ],
        default => [],
    };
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
<div class="frame">
    <div class="side offcanvas-lg offcanvas-start" id="menu" tabindex="-1" aria-label="Menu">
        <div class="side-inner">
            <a class="name" href="{{ route('home') }}"><i class="mark" aria-hidden="true"></i><span>{{ config('mems.hospital') }}<small>Equipment maintenance</small></span></a>
            <p class="menu-label">Menu</p>
            <nav aria-label="Main">
                <ul>
                    @foreach ($menu as $route => [$label, $icon])
                        <li><a href="{{ route($route) }}" @if ($route === $current) aria-current="page" @endif>{{ $label }}@if ($counts[$route] ?? null)<em @class(['hot' => str_ends_with($counts[$route], 'late')])>{{ $counts[$route] }}</em>@endif</a></li>
                    @endforeach
                </ul>
            </nav>
            <div class="person">
                <a href="{{ route('password.edit') }}" title="Change password">{{ $user->full_name }}<span>{{ $user->role->label() }}</span></a>
                <form method="post" action="{{ route('logout') }}">@csrf<button class="icon-button" type="submit" title="Sign out" aria-label="Sign out"><x-icon name="logout" /></button></form>
            </div>
        </div>
    </div>
    <div>
        <header class="strip">
            <button class="icon-button menu-button" type="button" data-bs-toggle="offcanvas" data-bs-target="#menu" aria-controls="menu" aria-label="Open menu"><x-icon name="menu-2" /></button>
            @if ($search->isNotEmpty() && $page !== $search->keys()->first())
                <form class="search" action="{{ route($search->keys()->first()) }}" role="search"><x-icon name="search" /><input type="search" name="q" placeholder="{{ $search->first() }}" aria-label="{{ $search->first() }}"></form>
            @endif
            <a class="icon-button bell" href="{{ route('notifications.index') }}" aria-label="Notifications, {{ $unread }} unread" title="Notifications" @if ($page === 'notifications.index') aria-current="page" @endif><x-icon name="bell" />@if ($unread)<b>{{ $unread > 99 ? '99+' : $unread }}</b>@endif</a>
        </header>
        <main id="main">
            @if ($errors->any())
                <p class="message error" role="alert">{{ $errors->first('action') ?: 'Not saved. Correct the marked fields and try again.' }}</p>
            @endif
            <div class="heading">
                @if ($kicker)<p class="kicker">{{ $kicker }}</p>@endif
                <h1>{{ $title }}</h1>
                @if ($subtitle)<p>{{ $subtitle }}</p>@endif
                @isset($state){{ $state }}@endisset
                @isset($actions)<div class="right">{{ $actions }}</div>@endisset
                @if ($intro)<p class="intro">{{ $intro }}</p>@endif
            </div>
            {{ $slot }}
        </main>
        <footer>This system records maintenance information only. It does not replace technical inspection, calibration, repair or safety approval by qualified personnel.</footer>
    </div>
</div>
@if (session('status'))
    <p class="toast-note" role="status" data-fades><x-icon name="check" />{{ session('status') }}</p>
@endif
<dialog id="confirm" aria-labelledby="confirm-question">
    <p id="confirm-question"></p>
    <form class="buttons" method="dialog"><button value="no">Cancel</button><button class="main" value="yes"></button></form>
</dialog>
</body>
</html>
