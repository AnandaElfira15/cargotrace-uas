@extends('layouts.public')
@section('content')
<section class="pub-hero">
    <div class="pub-wrap">
        <span class="pub-tag">Global shipment visibility &amp; tracking</span>
        <h1>Know where every shipment is,<br>and when it will really arrive.</h1>
        <p>CargoTrace gives logistics teams and their customers a live timeline, a route map and automatic delay detection, so exceptions get resolved before anyone has to ask.</p>
        <div class="row-actions"><a class="btn" href="{{ route('login') }}">Sign in</a><a class="btn alt" href="{{ route('register') }}">Create customer account</a></div>
        @if (config('cargotrace.show_demo_accounts'))
        <div class="demo" style="margin-top:20px;max-width:560px"><b>Try the demo</b> (password <code>password</code>):
            admin@cargotrace.test · operator@cargotrace.test · customer@cargotrace.test</div>
        @endif
    </div>
</section>

<section class="pub-sec" id="features"><div class="pub-wrap">
    <h2>Everything needed to follow a shipment</h2>
    <div class="grid g3 pub-cards">
        <div class="card"><h3>Shipment lifecycle</h3><p>Created → Booked → Picked up → In transit → Delivered, with every status change validated on the server.</p></div>
        <div class="card"><h3>Timeline &amp; map</h3><p>A chronological history of events and a Leaflet / OpenStreetMap route with origin, destination and tracking points.</p></div>
        <div class="card"><h3>Delay detection</h3><p>ETA is compared with the expected arrival. Delays are classified LOW, MEDIUM or HIGH with the reason and values shown.</p></div>
        <div class="card"><h3>Exception management</h3><p>Customs holds, weather delays, port congestion and more, tracked from OPEN to RESOLVED with timestamps.</p></div>
        <div class="card"><h3>Operations dashboard</h3><p>Totals, in transit, delayed, open exceptions, on-time rate, charts by status and carrier, and a priority follow-up list.</p></div>
        <div class="card"><h3>REST API</h3><p>Token-secured JSON API with validation, pagination and consistent errors, plus a ready-made Postman collection.</p></div>
    </div>
</div></section>

<section class="pub-sec alt" id="roles"><div class="pub-wrap">
    <h2>Built for three kinds of users</h2>
    <div class="grid g3 pub-cards">
        <div class="card"><h3>Administrator</h3><p>Manages users, carriers and locations, sees every shipment and the audit log.</p></div>
        <div class="card"><h3>Logistics operator</h3><p>Creates shipments, adds tracking events and manages exceptions.</p></div>
        <div class="card"><h3>Customer</h3><p>Sees only their own shipments: status, ETA, timeline, route and notifications.</p></div>
    </div>
</div></section>

<section class="pub-sec" id="stack"><div class="pub-wrap">
    <h2>Engineering you can inspect</h2>
    <p class="sub" style="max-width:720px;font-size:15px">Laravel 12 with a service layer, MySQL, policies and form requests for authorization and validation, Sanctum tokens, automated PHPUnit tests, an English README, ERD and API documentation. Source code is available on GitHub.</p>
</div></section>
@endsection
