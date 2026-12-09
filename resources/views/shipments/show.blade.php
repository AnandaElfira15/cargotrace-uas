@extends('layouts.app')
@section('title', $shipment->shipment_number)
@section('heading', $shipment->shipment_number)
@section('subheading')@include('partials.pill', ['v' => $shipment->status]) &nbsp;{{ $shipment->origin->name }} → {{ $shipment->destination->name }} · {{ $shipment->carrier->name }}@endsection
@section('actions')
    <a class="btn alt" href="{{ route('shipments.index') }}">← Back</a>
    @can('update', $shipment)@unless($shipment->status->isTerminal())<a class="btn alt" href="{{ route('shipments.edit', $shipment) }}">Edit</a>@endunless @endcan
    @can('delete', $shipment)
        @if (in_array($shipment->status->value, ['CREATED', 'CANCELLED']))
        <form method="POST" action="{{ route('shipments.destroy', $shipment) }}" class="inline" onsubmit="return confirm('Delete this shipment?')">@csrf @method('DELETE')<button class="btn danger" type="submit">Delete</button></form>
        @endif
    @endcan
@endsection

@section('content')
<div class="grid g21">
  <div style="display:grid;gap:14px;align-content:start">
    <div class="card">
        <h3>Shipment details</h3>
        <dl class="dl">
            <dt>Customer</dt><dd>{{ $shipment->customer->name }}@if($shipment->customer->company) · {{ $shipment->customer->company }}@endif</dd>
            <dt>Group scenario</dt><dd>{{ config('cargotrace.scenarios.'.$shipment->scenario_group.'.label', $shipment->scenario_group) }} · {{ config('cargotrace.scenarios.'.$shipment->scenario_group.'.threshold_hours', 18) }}h threshold</dd>
            <dt>Transport</dt><dd>@include('partials.pill', ['v' => $shipment->transport_mode]) {{ $shipment->transport_mode?->label() }} · {{ $shipment->carrier->name }}</dd>
            <dt>Cargo</dt><dd>{{ $shipment->cargo_type }} · {{ number_format($shipment->weight_kg, 2) }} kg · {{ number_format($shipment->volume_cbm, 2) }} CBM</dd>
            <dt>Expected departure</dt><dd>{{ $shipment->expected_departure->copy()->timezone($shipment->origin->timezone ?: 'UTC')->format('d M Y H:i') }} {{ $shipment->origin->timezone ?: 'UTC' }}</dd>
            <dt>Expected arrival</dt><dd>{{ $shipment->expected_arrival->copy()->timezone($shipment->destination->timezone ?: 'UTC')->format('d M Y H:i') }} {{ $shipment->destination->timezone ?: 'UTC' }}</dd>
            <dt>Estimated arrival</dt><dd>{{ $shipment->estimated_arrival?->copy()->timezone($shipment->destination->timezone ?: 'UTC')->format('d M Y H:i') ?? '—' }} {{ $shipment->estimated_arrival ? ($shipment->destination->timezone ?: 'UTC') : '' }}</dd>
            @if ($shipment->actual_arrival)<dt>Actual arrival</dt><dd>{{ $shipment->actual_arrival->copy()->timezone($shipment->destination->timezone ?: 'UTC')->format('d M Y H:i') }} {{ $shipment->destination->timezone ?: 'UTC' }}</dd>@endif
            <dt>Delay</dt><dd>@if ($shipment->isDelayed()){{ rtrim(rtrim(number_format($shipment->delay_hours, 2), '0'), '.') }} h @include('partials.pill', ['v' => $shipment->delay_severity])@else On time @endif</dd>
            <dt>Current location</dt><dd>{{ $current ? ($current->location_name ?: 'Unnamed').' · '.number_format($current->latitude, 3).', '.number_format($current->longitude, 3).' · '.$current->occurred_at->format('d M H:i') : '—' }}</dd>
            <dt>Weather there</dt><dd id="weather" class="sub">Loading…</dd>
        </dl>
        @if ($shipment->delay_reason)<div class="reason" style="margin-top:12px"><b>Delay calculation:</b> {{ $shipment->delay_reason }}</div>@endif
        @if ($shipment->items->isNotEmpty())
        <details style="margin-top:12px"><summary>Cargo items ({{ $shipment->items->count() }})</summary>
            <table style="margin-top:8px"><tr><th>Description</th><th>Qty</th><th>Weight</th></tr>
            @foreach ($shipment->items as $it)<tr><td>{{ $it->description }}</td><td>{{ $it->quantity }}</td><td>{{ number_format($it->weight_kg, 2) }} kg</td></tr>@endforeach</table>
        </details>
        @endif
    </div>

    <div class="card">
        <h3>Route map<span>OpenStreetMap</span></h3>
        <div id="map" class="map"></div>
        <div class="leg"><span><i style="background:#2f6b4f"></i>Origin</span><span><i style="background:#e0a030"></i>Destination</span><span><i style="background:#17261f"></i>Current</span><span><i style="background:#c8553d"></i>Exception</span></div>
    </div>

    <div class="card" id="exceptions">
        <h3>Exceptions<span>{{ $shipment->exceptions->count() }} total</span></h3>
        @if ($shipment->exceptions->isEmpty())<div class="empty">No exceptions reported.</div>@else
        <div class="table-wrap"><table>
            <tr><th>Type</th><th>Severity</th><th>Status</th><th>Detected</th><th>Resolved</th><th></th></tr>
            @foreach ($shipment->exceptions as $ex)
            <tr>
                <td><b>{{ $ex->type->value }}</b><div class="sub">{{ $ex->description }}</div>@if($ex->resolution_note)<div class="sub">Resolution: {{ $ex->resolution_note }}</div>@endif</td>
                <td>@include('partials.pill', ['v' => $ex->severity])</td>
                <td>@include('partials.pill', ['v' => $ex->status])</td>
                <td>{{ $ex->detected_at->format('d M H:i') }}</td>
                <td>{{ $ex->resolved_at?->format('d M H:i') ?? '—' }}</td>
                <td>@include('exceptions._update', ['ex' => $ex])</td>
            </tr>
            @endforeach
        </table></div>@endif
    </div>
  </div>

  <div style="display:grid;gap:14px;align-content:start">
    <div class="card" id="timeline">
        <h3>Tracking timeline<span>{{ $shipment->trackingEvents->count() }} events</span></h3>
        @if ($shipment->trackingEvents->isEmpty())<div class="empty">No events yet.</div>@else
        <ul class="timeline">
            @foreach ($shipment->trackingEvents as $e)
            <li class="{{ $e->is_exception ? 'exc' : '' }} {{ $loop->last ? 'last' : '' }}">
                <div class="t-type">{{ str_replace('_', ' ', $e->event_type) }}</div>
                <div class="t-meta">{{ $e->occurred_at->copy()->timezone('UTC')->format('d M Y H:i') }} UTC · {{ $e->location_name ?: 'Location n/a' }}@if($e->latitude) ({{ number_format($e->latitude, 2) }}, {{ number_format($e->longitude, 2) }})@endif</div>
                @if ($e->description)<div>{{ $e->description }}</div>@endif
                <div class="t-meta">by {{ $e->creator?->name ?? 'system' }}</div>
            </li>
            @endforeach
        </ul>@endif
    </div>

    @can('track', $shipment)
    @unless ($shipment->status->isTerminal())
    <div class="card">
        <h3>Add tracking event</h3>
        <form method="POST" action="{{ route('tracking.store', $shipment) }}" style="display:grid;gap:10px">
            @csrf
            <div><label>Event / new status</label>
                <select name="event_type" required>
                    @foreach ($allowedEvents as $t)<option value="{{ $t }}" @selected(old('event_type') === $t)>{{ $t === 'CHECKPOINT' ? 'CHECKPOINT (location update)' : $t }}</option>@endforeach
                </select>
                <div class="sub">Only valid next steps are listed; the server validates the transition.</div></div>
            <div><label>Occurred at</label><input type="datetime-local" name="occurred_at" value="{{ old('occurred_at', now()->format('Y-m-d\TH:i')) }}" required></div>
            <div><label>Location (master data)</label><select id="tracking-location" name="location_id"><option value="">— custom / none —</option>@foreach ($locations as $l)<option value="{{ $l->id }}" data-city="{{ $l->city }}" data-country="{{ $l->country }}" @selected(old('location_id') == $l->id)>{{ $l->name }}</option>@endforeach</select></div>
            <div class="form-grid" style="grid-template-columns:1fr 1fr 1fr">
                <div><label>Place name</label><input id="tracking-place" name="location_name" value="{{ old('location_name') }}" autocomplete="off"></div>
                <div><label>Latitude</label><input id="tracking-lat" type="number" step="any" name="latitude" value="{{ old('latitude') }}"></div>
                <div><label>Longitude</label><input id="tracking-lng" type="number" step="any" name="longitude" value="{{ old('longitude') }}"></div>
            </div>
            <div><label>New ETA (optional)</label><input type="datetime-local" name="estimated_arrival" value="{{ old('estimated_arrival') }}"></div>
            <div><label>Description</label><textarea name="description" rows="2">{{ old('description') }}</textarea></div>
            <button class="btn" type="submit">Add event</button>
        </form>
    </div>

    <div class="card">
        <h3>Report exception</h3>
        <form method="POST" action="{{ route('exceptions.store', $shipment) }}" style="display:grid;gap:10px">
            @csrf
            <div><label>Type</label><select name="type" required>@foreach ($exceptionTypes as $t)<option value="{{ $t->value }}" @selected($t->value === config('cargotrace.scenarios.'.$shipment->scenario_group.'.exception'))>{{ $t->value }}</option>@endforeach</select></div>
            <div><label>Severity</label><select name="severity" required>@foreach ($severities as $s)<option value="{{ $s->value }}">{{ $s->value }}</option>@endforeach</select></div>
            <div><label>Description</label><textarea name="description" rows="2"></textarea></div>
            <button class="btn danger" type="submit">Report exception</button>
        </form>
    </div>
    @endunless
    @endcan
  </div>
</div>
@endsection

@push('head')<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">@endpush
@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
window.addEventListener('load', function () {
    if (window.L) {
        var map = CargoMap.create('map'), bounds = [];
        CargoMap.draw(map, @json($map), bounds);
        CargoMap.fit(map, bounds);
    }
    // Auto-fill tracking coordinates from place name
    var tr = window.CargoTraceI18n
        ? window.CargoTraceI18n.t
        : function (english) { return english; };
    var placeInput = document.getElementById('tracking-place');
    var latInput = document.getElementById('tracking-lat');
    var lngInput = document.getElementById('tracking-lng');
    var geoTimer = null;
    var geoRequest = 0;

    if (placeInput && latInput && lngInput) {
        var geoMessage = document.createElement('div');
        geoMessage.className = 'sub';
        geoMessage.setAttribute('aria-live', 'polite');
        placeInput.parentElement.appendChild(geoMessage);

        placeInput.addEventListener('input', function () {
            clearTimeout(geoTimer);
            var q = placeInput.value.trim();
            var locationSelect = document.getElementById('tracking-location');
            var selectedLocation = locationSelect && locationSelect.selectedOptions.length
                ? locationSelect.selectedOptions[0]
                : null;
            var contextParts = selectedLocation
                ? [selectedLocation.dataset.city, selectedLocation.dataset.country].filter(Boolean)
                : [];

            q += contextParts.length ? ', ' + contextParts.join(', ') : '';

            var expectedCountry = selectedLocation
                ? (selectedLocation.dataset.country || '')
                : '';
            var requestId = ++geoRequest;

            if (q.length < 3) {
                geoMessage.textContent = '';
                return;
            }

            geoMessage.textContent = tr('Looking up coordinates...', 'Mencari koordinat...');

            geoTimer = setTimeout(function () {
                fetch(@json(route('lookup.geocode')) + '?q=' + encodeURIComponent(q), {
                    headers: { 'Accept': 'application/json' }
                })
                .then(function (r) { return r.json(); })
                .then(function (j) {
                    if (requestId !== geoRequest) return;

                    if (!j.ok || !j.results || !j.results.length) {
                        geoMessage.textContent = tr('Coordinates were not found. Enter them manually if needed.', 'Koordinat tidak ditemukan. Isi manual jika diperlukan.');
                        return;
                    }

                    var result = expectedCountry
                        ? j.results.find(function (item) {
                            return (item.country || '').toLowerCase() === expectedCountry.toLowerCase();
                        })
                        : j.results[0];

                    if (!result) {
                        geoMessage.textContent = tr('No matching place was found in the selected location country.', 'Tempat tidak ditemukan di negara lokasi yang dipilih.');
                        return;
                    }
                    latInput.value = result.latitude;
                    lngInput.value = result.longitude;

                    geoMessage.textContent = tr('Coordinates filled from:', 'Koordinat terisi dari:') + ' ' + result.name +
                        (result.region ? ', ' + result.region : '') +
                        (result.country ? ', ' + result.country : '');
                })
                .catch(function () {
                    if (requestId !== geoRequest) return;
                    geoMessage.textContent = tr('Search failed. Check the connection or enter coordinates manually.', 'Pencarian gagal. Periksa koneksi atau isi koordinat manual.');
                });
            }, 600);
        });
    }
    var el = document.getElementById('weather');
    fetch(@json(route('shipments.weather', $shipment)), { headers: { 'Accept': 'application/json' } })
        .then(function (r) { return r.json(); })
        .then(function (j) {
            if (j.data) el.textContent = j.data.condition + ', ' + j.data.temperature_c + ' °C, wind ' + j.data.wind_kmh + ' km/h (informational only)';
            else el.textContent = j.error || 'Weather unavailable.';
        })
        .catch(function () { el.textContent = 'Weather unavailable.'; });
});
</script>
@endpush
