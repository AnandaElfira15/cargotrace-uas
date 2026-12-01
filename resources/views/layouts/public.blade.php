<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'CargoTrace - Global Shipment Visibility & Tracking Platform')</title>
    <meta name="description" content="@yield('description', 'CargoTrace is a shipment tracking platform: live timeline and map, rule-based delay detection, exception management and an operations dashboard for logistics teams and customers.')">
    <link rel="canonical" href="{{ url('/') }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="CargoTrace - Global Shipment Visibility & Tracking Platform">
    <meta property="og:description" content="Track every shipment from origin to destination, detect delays early and resolve exceptions faster.">
    <meta property="og:url" content="{{ url('/') }}">
    <meta name="twitter:card" content="summary">
    <meta name="theme-color" content="#17261f">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'SoftwareApplication', 'name' => 'CargoTrace', 'applicationCategory' => 'BusinessApplication', 'operatingSystem' => 'Web', 'description' => 'Shipment visibility and tracking platform built with Laravel.', 'url' => url('/')], JSON_UNESCAPED_SLASHES) !!}</script>
</head>
<body class="pub">
<header class="pub-nav">
    <a class="pub-logo" href="{{ url('/') }}"><i>C</i>CargoTrace</a>
    <nav><a href="#features">Features</a><a href="#roles">Roles</a><a href="#stack">Tech</a><a class="btn alt sm" href="{{ route('login') }}">Sign in</a><a class="btn sm" href="{{ route('register') }}">Register</a></nav>
</header>
@yield('content')
<footer class="pub-foot">
    <div>© {{ date('Y') }} CargoTrace · Web Programming 2 final project</div>
    <div>Built with Laravel · Leaflet · OpenStreetMap · Chart.js · Open-Meteo</div>
</footer>
<script src="{{ asset('js/i18n.js') }}" defer></script>
</body>
</html>
