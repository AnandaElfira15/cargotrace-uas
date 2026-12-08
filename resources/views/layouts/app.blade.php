<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · CargoTrace</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @stack('head')
</head>
<body>
@php
    $u = auth()->user();
    $unread = $u->appNotifications()->whereNull('read_at')->count();
@endphp

<aside class="sidebar" id="sidebar">
    <div class="logo"><i>C</i>CargoTrace</div>

    @foreach ([
        ['dashboard', 'Dashboard', 'dashboard'],
        ['shipments.index', 'Shipments', 'shipments.*'],
        ['tracking.index', 'Tracking', 'tracking.*'],
        ['map', 'Map View', 'map'],
        ['exceptions.index', 'Exceptions', 'exceptions.*'],
    ] as [$r, $l, $m])
        <a class="nav {{ request()->routeIs($m) ? 'on' : '' }}" href="{{ route($r) }}"><b></b>{{ $l }}</a>
    @endforeach

    @if ($u->isAdmin())
        <div class="sec">MASTER DATA</div>
        <a class="nav {{ request()->routeIs('carriers.*') ? 'on' : '' }}" href="{{ route('carriers.index') }}"><b></b>Carriers</a>
        <a class="nav {{ request()->routeIs('locations.*') ? 'on' : '' }}" href="{{ route('locations.index') }}"><b></b>Locations</a>
    @endif

    <div class="sec">SYSTEM</div>
    <a class="nav {{ request()->routeIs('notifications.*') ? 'on' : '' }}" href="{{ route('notifications.index') }}"><b></b>Notifications @if($unread)<span class="badge">{{ $unread }}</span>@endif</a>

    @if ($u->isAdmin())
        <a class="nav {{ request()->routeIs('audit.*') ? 'on' : '' }}" href="{{ route('audit.index') }}"><b></b>Audit Log</a>
        <a class="nav {{ request()->routeIs('users.*') ? 'on' : '' }}" href="{{ route('users.index') }}"><b></b>Users</a>
    @endif

        <div id="lang-slot" class="sidebar-language" aria-label="Language selection"></div>
    <div class="user">
        <div class="av">{{ strtoupper(mb_substr($u->name, 0, 2)) }}</div>
        <div style="min-width:0">
            <div style="color:#fff;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">{{ $u->name }}</div>
            <div style="font-size:12px">{{ $u->role->label() }}</div>
        </div>
        <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Logout</button></form>
    </div>
</aside>

<main class="main">
    <div class="top">
        <button class="menu-toggle" id="menu-toggle" type="button" aria-label="Menu">☰ Menu</button>

        <div class="page-heading">
            <h1>@yield('heading', 'Dashboard')</h1>
            @hasSection('subheading')
                <div class="sub">@yield('subheading')</div>
            @endif
        </div>


        <div class="grow row-actions">@yield('actions')</div>
    </div>

    @if (session('success'))
        <div class="flash ok">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="flash bad">
            <ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    @yield('content')
</main>

<script src="{{ asset('js/app.js') }}" defer></script>
@stack('scripts')
<script src="{{ asset('js/i18n.js') }}" defer></script>
</body>
</html>