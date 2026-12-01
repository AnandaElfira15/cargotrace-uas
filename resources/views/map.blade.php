@extends('layouts.app')
@section('title', 'Map View')
@section('heading', 'Map View')
@section('subheading', 'Origin, destination and tracking points of recent shipments (Leaflet + OpenStreetMap).')
@section('content')
<div class="card">
    <div class="filters" style="grid-template-columns:200px auto;margin-bottom:12px">
        <div><label>Status</label><select id="f-status"><option value="">All (except cancelled)</option>@foreach (\App\Enums\ShipmentStatus::cases() as $s)@continue($s->value === 'CANCELLED')<option value="{{ $s->value }}">{{ $s->label() }}</option>@endforeach</select></div>
        <div><label>Group scenario</label><select id="f-scenario"><option value="">All groups</option>@foreach (config('cargotrace.scenarios') as $key => $scenario)<option value="{{ $key }}">{{ $scenario['label'] }}</option>@endforeach</select></div>
        <div class="sub" id="map-info"></div>
    </div>
    <div id="map" class="map tall"></div>
    <div class="leg"><span><i style="background:#2f6b4f"></i>Origin</span><span><i style="background:#e0a030"></i>Destination</span><span><i style="background:#17261f"></i>Current position</span><span><i style="background:#c8553d"></i>Exception</span></div>
</div>
@endsection
@push('head')<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">@endpush
@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
window.addEventListener('load', function () {
    if (!window.L) { document.getElementById('map-info').textContent = 'Map library could not be loaded.'; return; }
    var map = CargoMap.create('map'), layer = L.layerGroup().addTo(map), info = document.getElementById('map-info');
    function load() {
        var st = document.getElementById('f-status').value;
        var sc = document.getElementById('f-scenario').value;
        var params = new URLSearchParams();
        if (st) params.set('status', st);
        if (sc) params.set('scenario_group', sc);
        fetch(@json(route('map.data')) + (params.toString() ? '?' + params.toString() : ''), { headers: { 'Accept': 'application/json' } })
            .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
            .then(function (list) {
                layer.clearLayers(); var bounds = [];
                // Leaflet layers accept a LayerGroup wherever a map is expected for addTo().
                list.forEach(function (s) { CargoMap.draw(layer, s, bounds); });
                CargoMap.fit(map, bounds);
                info.textContent = list.length + ' shipment(s) shown';
            })
            .catch(function () { info.textContent = 'Could not load map data. Please retry.'; });
    }
    document.getElementById('f-status').addEventListener('change', load);
    document.getElementById('f-scenario').addEventListener('change', load);
    load();
});
</script>
@endpush
