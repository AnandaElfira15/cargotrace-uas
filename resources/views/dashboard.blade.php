@extends('layouts.app')
@section('title', 'Dashboard')
@section('heading', 'Global Operations Dashboard')
@section('subheading')
Global shipment visibility across regions · scenario-based delay rules · {{ now()->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
@endsection
@section('actions')
    @can('create', App\Models\Shipment::class)<a class="btn" href="{{ route('shipments.create') }}">+ New Shipment</a>@endcan
@endsection

@section('content')
<?php $k = $d['kpi']; ?>
<div class="kpis">
    <div class="card k"><div class="l">Total Shipments</div><div class="v">{{ number_format($k['total']) }}</div><div class="d">all time</div></div>
    <div class="card k ok"><div class="l">In Transit</div><div class="v">{{ number_format($k['in_transit']) }}</div><div class="d">{{ $k['total'] ? round($k['in_transit'] / $k['total'] * 100) : 0 }}% of total</div></div>
    <div class="card k"><div class="l">Delivered</div><div class="v">{{ number_format($k['delivered']) }}</div><div class="d">{{ $k['total'] ? round($k['delivered'] / $k['total'] * 100) : 0 }}% of total</div></div>
    <div class="card k warn"><div class="l">Delayed</div><div class="v">{{ number_format($k['delayed']) }}</div><div class="d" style="color:#8a5d0c">{{ $k['delay_rate'] }}% delay rate</div></div>
    <div class="card k bad"><div class="l">Open Exceptions</div><div class="v">{{ number_format($k['open_exceptions']) }}</div><div class="d" style="color:var(--terra)">{{ $k['high_exceptions'] }} high severity</div></div>
    <div class="card k"><div class="l">On-time Delivery Rate</div><div class="v">{{ $k['on_time_rate'] === null ? '—' : $k['on_time_rate'].'%' }}</div><div class="d">avg delay {{ $k['avg_delay'] }} h</div></div>
</div>

<style>
.scenario-section {
    margin-bottom: 18px;
    padding: 13px;
    border: 1px solid var(--line);
    border-radius: 14px;
    background: var(--card);
}
.scenario-section-title {
    display: flex;
    align-items: center;
    gap: 9px;
    margin: 0 0 12px;
    font-size: 15px;
    font-weight: 750;
}
.scenario-cards {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 9px;
}
.scenario-card {
    min-width: 0;
    overflow: hidden;
    border: 1px solid var(--scenario-border);
    border-radius: 13px;
    background: var(--scenario-bg);
}
.scenario-card-a {
    --scenario-color: #16834f;
    --scenario-border: #9acdb0;
    --scenario-bg: #f1f8f2;
}
.scenario-card-b {
    --scenario-color: #2377c9;
    --scenario-border: #a8c9ed;
    --scenario-bg: #f1f6fc;
}
.scenario-card-c {
    --scenario-color: #ef941d;
    --scenario-border: #f2c18b;
    --scenario-bg: #fff6ed;
}
.scenario-card-top {
    display: flex;
    align-items: center;
    gap: 10px;
    min-height: 73px;
    padding: 11px 13px;
    border-bottom: 1px solid var(--scenario-border);
}
.scenario-letter {
    display: flex;
    flex: 0 0 29px;
    width: 29px;
    height: 29px;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    background: var(--scenario-color);
    color: white;
    font-size: 15px;
    font-weight: 800;
}
.scenario-card-name {
    min-width: 0;
    flex: 1;
}
.scenario-card-name strong {
    display: block;
    margin-bottom: 4px;
    color: #17261f;
    font-size: 13px;
    line-height: 1.25;
}
.scenario-card-name span {
    display: block;
    color: #526158;
    font-size: 10px;
    line-height: 1.35;
}
.scenario-illustration {
    flex: 0 0 auto;
    font-size: 27px;
}
.scenario-card-bottom {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 7px;
    padding: 11px 13px;
    background: rgba(255,255,255,.55);
}
.scenario-detail {
    display: flex;
    align-items: center;
    gap: 6px;
    min-width: 0;
}
.scenario-detail-icon {
    font-size: 14px;
}
.scenario-detail strong {
    display: block;
    color: #17261f;
    font-size: 12px;
    line-height: 1.3;
}
.scenario-detail small {
    display: block;
    margin-top: 3px;
    color: #657168;
    font-size: 9px;
    line-height: 1.3;
}
@media (max-width: 1050px) {
    .scenario-cards {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
@media (max-width: 560px) {
    .scenario-cards {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="scenario-section">
    <h3 class="scenario-section-title">
        <span style="font-size:17px">☷</span>
        Skenario Pengiriman
    </h3>

    <div class="scenario-cards">
        <?php foreach ($d['byScenario'] as $scenarioKey => $scenario): ?>
            <?php
                if (!in_array($scenarioKey, ['GROUP_A','GROUP_B','GROUP_C'], true)) { continue; }
                $scenarioStyle = match($scenarioKey) {
                    'GROUP_A' => 'scenario-card-a',
                    'GROUP_B' => 'scenario-card-b',
                    'GROUP_C' => 'scenario-card-c',
                };

                $scenarioLetter = match($scenarioKey) {
                    'GROUP_A' => 'A',
                    'GROUP_B' => 'B',
                    'GROUP_C' => 'C',
                };

                $scenarioTitle = match($scenarioKey) {
                    'GROUP_A' => 'Kelompok A',
                    'GROUP_B' => 'Kelompok B',
                    'GROUP_C' => 'Kelompok C',
                };

                $scenarioRoute = match($scenarioKey) {
                    'GROUP_A' => 'Asia Tenggara → Eropa',
                    'GROUP_B' => 'Asia → Amerika Utara',
                    'GROUP_C' => 'Asia Tenggara → Australia',
                };
                $transportMode = 'SEA';
            ?>

            <div class="scenario-card {{ $scenarioStyle }}">
                <div class="scenario-card-top">
                    <div class="scenario-letter">{{ $scenarioLetter }}</div>

                    <div class="scenario-card-name">
                        <strong>{{ $scenarioTitle }}</strong>
                        <span>{{ $scenarioRoute }}</span>
                    </div>

                    
                </div>

                <div class="scenario-card-bottom">
                    <div class="scenario-detail">
                        <span class="scenario-detail-icon">◷</span>
                        <div>
                            <strong>{{ $scenario['threshold'] }} jam</strong>
                            <small>Ambang Keterlambatan</small>
                        </div>
                    </div>

                    <div class="scenario-detail">
                        
                        <div>
                            <strong>{{ $transportMode }}</strong>
                            <small>Transportasi</small>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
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

    function tr(en, id) {
        return window.CargoTraceI18n
            ? window.CargoTraceI18n.t(en, id)
            : en;
    }

    function statusLabel(key) {
        var labels = {
            CREATED: ['Created', 'Dibuat'],
            BOOKED: ['Booked', 'Dipesan'],
            PICKED_UP: ['Picked Up', 'Dijemput'],
            IN_TRANSIT: ['In Transit', 'Dalam Perjalanan'],
            DELIVERED: ['Delivered', 'Terkirim'],
            CANCELLED: ['Cancelled', 'Dibatalkan']
        };
        var normalized = String(key).toUpperCase().replace(/[\s-]+/g, '_');
        var pair = labels[normalized];
        return pair ? tr(pair[0], pair[1]) : key;
    }

    var chartStatus, chartRate;

    if (window.Chart) {
        chartStatus = new Chart(document.getElementById('chStatus'), {
            type: 'bar',
            data: {
                labels: Object.keys(status).map(statusLabel),
                datasets: [{
                    data: Object.values(status),
                    borderRadius: 5,
                    backgroundColor: [G3, G3, G2, G, A, '#b9b5a6']
                }]
            },
            options: Object.assign({}, common, {
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0 } },
                    x: { grid: { display: false } }
                }
            })
        });

        new Chart(document.getElementById('chCarrier'), {
            type: 'bar',
            data: {
                labels: carriers.map(function (c) { return c.name; }),
                datasets: [{
                    data: carriers.map(function (c) { return c.total; }),
                    borderRadius: 5,
                    backgroundColor: [G, G2, '#79b896', G3, '#cfe4d7']
                }]
            },
            options: Object.assign({}, common, {
                indexAxis: 'y',
                scales: {
                    x: { beginAtZero: true, ticks: { precision: 0 } },
                    y: { grid: { display: false } }
                }
            })
        });

        chartRate = new Chart(document.getElementById('chRate'), {
            type: 'line',
            data: {
                labels: weekly.map(function (w) { return w.label; }),
                datasets: [
                    {
                        label: tr('Delay rate %', 'Tingkat keterlambatan %'),
                        data: weekly.map(function (w) { return w.delay; }),
                        borderColor: A,
                        backgroundColor: A,
                        tension: .3
                    },
                    {
                        label: tr('Exception rate %', 'Tingkat pengecualian %'),
                        data: weekly.map(function (w) { return w.exception; }),
                        borderColor: T,
                        backgroundColor: T,
                        tension: .3
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { boxWidth: 10 }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function (v) { return v + '%'; }
                        }
                    }
                }
            }
        });

        window.addEventListener('cargotrace:language-change', function () {
            chartStatus.data.labels = Object.keys(status).map(statusLabel);
            chartStatus.update();

            chartRate.data.datasets[0].label = tr('Delay rate %', 'Tingkat keterlambatan %');
            chartRate.data.datasets[1].label = tr('Exception rate %', 'Tingkat pengecualian %');
            chartRate.update();
        });
    }

    if (window.L) {
        var map = CargoMap.create('map'), bounds = [];
        routes.forEach(function (r) { CargoMap.draw(map, r, bounds); });
        CargoMap.fit(map, bounds);
    }
});
</script>
@endpush
