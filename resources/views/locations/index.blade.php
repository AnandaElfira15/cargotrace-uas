@extends('layouts.app')
@section('title', 'Locations')
@section('heading', 'Locations')
@section('subheading', 'Origins, destinations and checkpoints with coordinates')
@section('content')
<div class="grid g21">
  <div class="card">
    <form method="GET" style="display:flex;gap:8px;margin-bottom:12px"><input name="q" value="{{ request('q') }}" placeholder="Search name, city or country"><button class="btn" type="submit">Search</button></form>
    @if ($locations->isEmpty())<div class="empty">No locations found.</div>@else
    <div class="table-wrap"><table>
        <tr><th>Name</th><th>City</th><th>Country</th><th>Region</th><th>Type</th><th>Lat, Lng</th><th></th></tr>
        @foreach ($locations as $l)
        <tr>
            <td><b>{{ $l->name }}</b></td><td>{{ $l->city }}</td><td>{{ $l->country }} {{ $l->country_code ? "(".$l->country_code.")" : "" }}</td><td>{{ $l->continent ?? "—" }}</td><td>{{ $l->type }}</td>
            <td>{{ number_format($l->latitude, 4) }}, {{ number_format($l->longitude, 4) }}</td>
            <td><div class="row-actions"><a class="btn alt sm" href="{{ route('locations.index', ['edit' => $l->id]) }}">Edit</a>
                <form method="POST" action="{{ route('locations.destroy', $l) }}" class="inline" onsubmit="return confirm('Delete location?')">@csrf @method('DELETE')<button class="btn alt sm" type="submit">Delete</button></form></div></td>
        </tr>
        @endforeach
    </table></div>{{ $locations->links() }}@endif
  </div>
  <div class="card">
    <h3>{{ $edit ? 'Edit location' : 'Add location' }}</h3>
    <form method="POST" action="{{ $edit ? route('locations.update', $edit) : route('locations.store') }}" style="display:grid;gap:10px">
        @csrf @if($edit) @method('PUT') @endif
        <div><label>Name</label><input id="loc-name" name="name" value="{{ old('name', $edit?->name) }}" required></div>
        <div><label>City</label><input id="loc-city" name="city" value="{{ old('city', $edit?->city) }}" required></div>
        <div><label>Country</label><input id="loc-country" name="country" value="{{ old('country', $edit?->country) }}" required></div>
        <div class="form-grid" style="grid-template-columns:1fr 1fr">
            <div><label>ISO country code</label><input name="country_code" maxlength="2" minlength="2" value="{{ old('country_code', $edit?->country_code) }}" placeholder="e.g. ID"></div>
            <div><label>Continent / region</label><input name="continent" value="{{ old('continent', $edit?->continent) }}" placeholder="e.g. Asia"></div>
        </div>
        <div><label>IANA timezone</label><input name="timezone" value="{{ old('timezone', $edit?->timezone) }}" placeholder="e.g. Asia/Jakarta"></div>
        <div><label>Type</label><select name="type">@foreach ($types as $t)<option @selected(old('type', $edit?->type) === $t)>{{ $t }}</option>@endforeach</select></div>
        <div class="row-actions"><button class="btn alt sm" type="button" id="geo-btn">Look up coordinates (geocoding API)</button></div>
        <div id="geo-msg" class="sub"></div>
        <div class="form-grid" style="grid-template-columns:1fr 1fr">
            <div><label>Latitude</label><input id="loc-lat" type="number" step="any" name="latitude" value="{{ old('latitude', $edit?->latitude) }}" required></div>
            <div><label>Longitude</label><input id="loc-lng" type="number" step="any" name="longitude" value="{{ old('longitude', $edit?->longitude) }}" required></div>
        </div>
        <div class="row-actions"><button class="btn" type="submit">{{ $edit ? 'Save' : 'Create' }}</button>@if($edit)<a class="btn alt" href="{{ route('locations.index') }}">Cancel</a>@endif</div>
    </form>
  </div>
</div>
@endsection
@push('scripts')
<script>

document.getElementById('geo-btn').addEventListener('click', function () {
    var country = document.getElementById('loc-country').value.trim().toLowerCase();
    var q = document.getElementById('loc-city').value.trim() || document.getElementById('loc-name').value;
    var msg = document.getElementById('geo-msg');

    var tr = window.CargoTraceI18n.t;

    if (q.trim().length < 2) {
        msg.textContent = tr('Enter a city or name first.', 'Masukkan kota atau nama terlebih dahulu.');
        return;
    }

    msg.textContent = tr('Searching…', 'Sedang mencari…');

    fetch(@json(route('lookup.geocode')) + '?q=' + encodeURIComponent(q), {
        headers: { 'Accept': 'application/json' }
    })
        .then(function (r) { return r.json(); })
        .then(function (j) {
            if (!j.ok) {
                msg.textContent = j.error || tr('Geocoding failed. Enter coordinates manually.', 'Pencarian lokasi gagal. Masukkan koordinat secara manual.');
                return;
            }

            if (!j.results.length) {
                msg.textContent = tr('No results found. Enter coordinates manually.', 'Tidak ada hasil. Masukkan koordinat secara manual.');
                return;
            }

            var r = j.results.filter(function (x) {
                return country && (x.country || '').toLowerCase() === country;
            })[0] || j.results[0];

            document.getElementById('loc-lat').value = r.latitude;
            document.getElementById('loc-lng').value = r.longitude;

            msg.textContent = tr('Filled from:', 'Diisi dari:') + ' ' +
                r.name + (r.region ? ', ' + r.region : '') + ', ' + r.country;
        })
        .catch(function () {
            msg.textContent = tr('Geocoding service unreachable. Enter coordinates manually.', 'Layanan pencarian lokasi tidak dapat dijangkau. Masukkan koordinat secara manual.');
        });
});
</script>
@endpush
