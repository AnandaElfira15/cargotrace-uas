@extends('layouts.app')
@section('title', 'Dashboard')
@section('heading', 'Operations Dashboard')
@section('subheading')
Live figures from the database · delay bands: LOW ≤ {{ config('cargotrace.delay.low_max') }} h, MEDIUM ≤ {{ config('cargotrace.delay.medium_max') }} h, HIGH above · {{ now()->format('d M Y, H:i') }} UTC
@endsection
@section('actions')
    @can('create', App\Models\Shipment::class)<a class="btn" href="{{ route('shipments.create') }}">+ New Shipment</a>@endcan
@endsection

@section('content')
@php($k = $d['kpi'])
<div class="kpis">
    <div class="card k"><div class="l">Total Shipments</div><div class="v">{{ number_format($k['total']) }}</div><div class="d">all time</div></div>
    <div class="card k ok"><div class="l">In Transit</div><div class="v">{{ number_format($k['in_transit']) }}</div><div class="d">{{ $k['total'] ? round($k['in_transit'] / $k['total'] * 100) : 0 }}% of total</div></div>
    <div class="card k"><div class="l">Delivered</div><div class="v">{{ number_format($k['delivered']) }}</div><div class="d">{{ $k['total'] ? round($k['delivered'] / $k['total'] * 100) : 0 }}% of total</div></div>
    <div class="card k warn"><div class="l">Delayed</div><div class="v">{{ number_format($k['delayed']) }}</div><div class="d" style="color:#8a5d0c">{{ $k['delay_rate'] }}% delay rate</div></div>
    <div class="card k bad"><div class="l">Open Exceptions</div><div class="v">{{ number_format($k['open_exceptions']) }}</div><div class="d" style="color:var(--terra)">{{ $k['high_exceptions'] }} high severity</div></div>
    <div class="card k"><div class="l">On-time Delivery</div><div class="v">{{ $k['on_time_rate'] === null ? '—' : $k['on_time_rate'].'%' }}</div><div class="d">avg delay {{ $k['avg_delay'] }} h</div></div>
</div>

<div class="grid g3">
    <div class="card"><h3>Shipments by Status<span>all time</span></h3><div class="chart-box"><canvas id="chStatus"></canvas></div></div>
    <div class="card"><h3>Shipments by Carrier<span>top 5</span></h3><div class="chart-box"><canvas id="chCarrier"></canvas></div></div>
    <div class="card"><h3>Delay &amp; Exception Rate<span>last 8 weeks</span></h3><div class="chart-box"><canvas id="chRate"></canvas></div></div>
</div>

<div class="grid g2">
    <div class="card">
        <h3>Priority Follow-up<span>active delayed shipments · longest delay first</span></h3>
        @if ($d['priority']->isEmpty())
            <div class="empty">No delayed shipments right now.</div>
        @else
        <div class="table-wrap"><table>
            <tr><th>Shipment</th><th>Route</th><th>Carrier</th><th>Delay</th><th>Severity</th><th>Exception</th></tr>
            @foreach ($d['priority'] as $s)
            <tr>
                <td><a href="{{ route('shipments.show', $s) }}"><b>{{ $s->shipment_number }}</b></a></td>
                <td>{{ $s->origin->city }} → {{ $s->destination->city }}</td>
                <td>{{ $s->carrier->name }}</td>
                <td>{{ rtrim(rtrim(number_format($s->delay_hours, 1), '0'), '.') }} h</td>
                <td>@include('partials.pill', ['v' => $s->delay_severity])</td>
                <td>{{ $s->exceptions->first()?->type->value ?? '—' }}</td>
            </tr>
            @endforeach
        </table></div>
        @endif
    </div>
    <div class="card">
        <h3>Live Shipment Map<span>{{ count($d['mapRoutes']) }} active routes</span></h3>
        <div id="map" class="map"></div>
        <div class="leg"><span><i style="background:#2f6b4f"></i>Origin</span><span><i style="background:#e0a030"></i>Destination</span><span><i style="background:#17261f"></i>Current</span><span><i style="background:#c8553d"></i>Exception</span></div>
    </div>
</div>
@endsection

@push('head')<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">@endpush
@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
window.addEventListener('load', function () {
    var status = @json($d['byStatus']), carriers = @json($d['byCarrier']), weekly = @json($d['weekly']), routes = @json($d['mapRoutes']);
    var G = '#2f6b4f', G2 = '#4f9a74', G3 = '#a9cfb8', A = '#e0a030', T = '#c8553d';
    var common = { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } };

    if (window.Chart) {
        new Chart(document.getElementById('chStatus'), { type: 'bar',
            data: { labels: Object.keys(status), datasets: [{ data: Object.values(status), borderRadius: 5, backgroundColor: [G3, G3, G2, G, A, '#b9b5a6'] }] },
            options: Object.assign({}, common, { scales: { y: { beginAtZero: true, ticks: { precision: 0 } }, x: { grid: { display: false } } } }) });

        new Chart(document.getElementById('chCarrier'), { type: 'bar',
            data: { labels: carriers.map(function (c) { return c.name; }), datasets: [{ data: carriers.map(function (c) { return c.total; }), borderRadius: 5, backgroundColor: [G, G2, '#79b896', G3, '#cfe4d7'] }] },
            options: Object.assign({}, common, { indexAxis: 'y', scales: { x: { beginAtZero: true, ticks: { precision: 0 } }, y: { grid: { display: false } } } }) });

        new Chart(document.getElementById('chRate'), { type: 'line',
            data: { labels: weekly.map(function (w) { return w.label; }), datasets: [
                { label: 'Delay rate %', data: weekly.map(function (w) { return w.delay; }), borderColor: A, backgroundColor: A, tension: .3 },
                { label: 'Exception rate %', data: weekly.map(function (w) { return w.exception; }), borderColor: T, backgroundColor: T, tension: .3 }] },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom', labels: { boxWidth: 10 } } }, scales: { y: { beginAtZero: true, ticks: { callback: function (v) { return v + '%'; } } } } } });
    }

    if (window.L) {
        var map = CargoMap.create('map'), bounds = [];
        routes.forEach(function (r) { CargoMap.draw(map, r, bounds); });
        CargoMap.fit(map, bounds);
    }
});
</script>
@endpush
