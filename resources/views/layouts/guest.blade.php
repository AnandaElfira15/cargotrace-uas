<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · CargoTrace</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<div class="auth">
    <section class="auth-hero">
        <div class="logo"><i>C</i>CargoTrace</div>
        <h1>Global shipment visibility<br>&amp; tracking platform</h1>
        <p>Follow every shipment from origin to destination, spot delays early and resolve exceptions before customers notice.</p>
    </section>
    <section class="auth-form"><div class="card">@yield('content')</div></section>
</div>
<script src="{{ asset('js/i18n.js') }}" defer></script>
</body>
</html>
