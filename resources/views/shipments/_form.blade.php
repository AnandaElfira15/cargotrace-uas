@php($items = old('items', $shipment->exists ? $shipment->items->map(fn ($i) => ['description' => $i->description, 'quantity' => $i->quantity, 'weight_kg' => $i->weight_kg])->all() : [['description' => '', 'quantity' => 1, 'weight_kg' => 0]]))
@php($dt = fn ($f, $d = null) => old($f, optional($shipment->{$f} ?? $d)->format('Y-m-d\TH:i')))
<form method="POST" action="{{ $action }}" class="card" style="display:grid;gap:18px">
    @csrf
    @if ($shipment->exists) @method('PUT') @endif

    <div class="form-grid">
        <div><label>Customer</label><select name="customer_id" required><option value="">Select…</option>@foreach ($customers as $c)<option value="{{ $c->id }}" @selected(old('customer_id', $shipment->customer_id) == $c->id)>{{ $c->name }} @if($c->company)({{ $c->company }})@endif</option>@endforeach</select></div>
        <div><label>Group scenario</label><select name="scenario_group" id="scenario_group" required>@foreach (config('cargotrace.scenarios') as $key => $scenario)<option value="{{ $key }}" @selected(old('scenario_group', $shipment->scenario_group ?? 'GROUP_B') === $key)>{{ $scenario['label'] }} · {{ $scenario['threshold_hours'] }}h</option>@endforeach</select><div class="sub">The selected group controls the route, KPI and delay trigger.</div></div>
        <div><label>Transport mode</label><select name="transport_mode" id="mode" required>@foreach ([\App\Enums\TransportMode::Sea] as $m)<option value="{{ $m->value }}" @selected(old('transport_mode', $shipment->transport_mode?->value ?? 'SEA') === $m->value)>{{ $m->label() }}</option>@endforeach</select></div>
        <div><label>Carrier</label><select name="carrier_id" id="carrier" required><option value="">Select…</option>@foreach ($carriers as $c)<option value="{{ $c->id }}" data-mode="{{ $c->transport_mode?->value }}" @selected(old('carrier_id', $shipment->carrier_id) == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
        <div><label>Origin</label><select name="origin_id" id="origin" required><option value="">Select…</option>@foreach ($locations as $l)<option value="{{ $l->id }}" data-type="{{ $l->type }}" data-country="{{ strtolower($l->country) }}" data-continent="{{ $l->continent }}" @selected(old('origin_id', $shipment->origin_id) == $l->id)>{{ $l->name }}, {{ $l->country }}</option>@endforeach</select></div>
        <div><label>Destination</label><select name="destination_id" id="dest" required><option value="">Select…</option>@foreach ($locations as $l)<option value="{{ $l->id }}" data-type="{{ $l->type }}" data-country="{{ strtolower($l->country) }}" data-continent="{{ $l->continent }}" @selected(old('destination_id', $shipment->destination_id) == $l->id)>{{ $l->name }}, {{ $l->country }}</option>@endforeach</select></div>
        <div><label>Cargo type</label><input name="cargo_type" value="{{ old('cargo_type', $shipment->cargo_type) }}" required maxlength="60"></div>
        <div><label>Weight (kg)</label><input type="number" step="0.01" min="0.01" name="weight_kg" value="{{ old('weight_kg', $shipment->weight_kg) }}" required></div>
        <div><label>Volume (CBM)</label><input type="number" step="0.01" min="0.01" name="volume_cbm" value="{{ old('volume_cbm', $shipment->volume_cbm) }}" required></div>
        <div><label>Expected departure</label><input type="datetime-local" name="expected_departure" value="{{ $dt('expected_departure') }}" required></div>
        <div><label>Expected arrival</label><input type="datetime-local" name="expected_arrival" value="{{ $dt('expected_arrival') }}" required></div>
        <div><label>Estimated arrival (ETA)</label><input type="datetime-local" name="estimated_arrival" value="{{ $dt('estimated_arrival') }}"><div class="sub">Leave empty to use the expected arrival. The selected scenario threshold is reported alongside the delay. A delay is flagged whenever the ETA is later than the expected arrival.</div></div>
    </div>

    <div>
        <div class="card-h"><h2>Cargo items</h2><button type="button" class="btn alt sm" id="add-item">+ Add item</button></div>
        <div id="items" style="display:grid;gap:8px">
            @foreach ($items as $i => $it)
            <div class="form-grid item-row" style="grid-template-columns:3fr 1fr 1fr auto;align-items:end">
                <div><label>Description</label><input name="items[{{ $i }}][description]" value="{{ $it['description'] }}" required></div>
                <div><label>Qty</label><input type="number" min="1" name="items[{{ $i }}][quantity]" value="{{ $it['quantity'] }}" required></div>
                <div><label>Weight (kg)</label><input type="number" step="0.01" min="0" name="items[{{ $i }}][weight_kg]" value="{{ $it['weight_kg'] }}"></div>
                <button type="button" class="btn alt sm rm-item">Remove</button>
            </div>
            @endforeach
        </div>
    </div>

    <div class="row-actions"><button class="btn" type="submit">{{ $shipment->exists ? 'Save changes' : 'Create shipment' }}</button><a class="btn alt" href="{{ $shipment->exists ? route('shipments.show', $shipment) : route('shipments.index') }}">Cancel</a></div>
</form>
@push('scripts')
<script>
(function () {
    var box = document.getElementById('items'), idx = box.querySelectorAll('.item-row').length;
    document.getElementById('add-item').addEventListener('click', function () {
        var d = document.createElement('div');
        d.className = 'form-grid item-row'; d.style.cssText = 'grid-template-columns:3fr 1fr 1fr auto;align-items:end';
        d.innerHTML = '<div><label>Description</label><input name="items[' + idx + '][description]" required></div>' +
            '<div><label>Qty</label><input type="number" min="1" name="items[' + idx + '][quantity]" value="1" required></div>' +
            '<div><label>Weight (kg)</label><input type="number" step="0.01" min="0" name="items[' + idx + '][weight_kg]" value="0"></div>' +
            '<button type="button" class="btn alt sm rm-item">Remove</button>';
        box.appendChild(d); idx++;
    });
    // Only offer carriers / locations that fit the chosen transport mode.
    var TYPES = { SEA: ['PORT'], AIR: ['AIRPORT'], LAND: ['WAREHOUSE', 'CITY'] };
    function limit(id, ok) {
        var s = document.getElementById(id);
        Array.prototype.forEach.call(s.options, function (o) { if (!o.value) return; var show = ok(o); o.hidden = !show; o.disabled = !show; });
        if (s.selectedOptions[0] && s.selectedOptions[0].disabled) s.value = '';
    }
    function applyMode() {
        var m = document.getElementById('mode').value;
        var scenario = document.getElementById('scenario_group').value;
        var seaCountries = ['indonesia', 'singapore', 'malaysia', 'thailand', 'philippines', 'vietnam', 'cambodia', 'laos', 'myanmar', 'brunei', 'timor-leste'];
        limit('carrier', function (o) { return o.dataset.mode === m; });
        ['origin', 'dest'].forEach(function (id) {
            limit(id, function (o) {
                if (TYPES[m].indexOf(o.dataset.type) === -1) return false;
                var country = (o.dataset.country || '').toLowerCase();
                var continent = o.dataset.continent || '';
                if (scenario === 'GROUP_A') return id === 'origin' ? (seaCountries.indexOf(country) > -1 || !country) : (continent === 'Europe' || !continent);
                if (scenario === 'GROUP_B') return id === 'origin' ? (continent === 'Asia' || !continent) : (continent === 'North America' || !continent);
                if (scenario === 'GROUP_C') return id === 'origin' ? (seaCountries.indexOf(country) > -1 || !country) : (country === 'australia' || !country);
                return true;
            });
        });
    }
    document.getElementById('mode').addEventListener('change', applyMode);
    document.getElementById('scenario_group').addEventListener('change', applyMode);
    applyMode();
    box.addEventListener('click', function (e) {
        if (e.target.classList.contains('rm-item') && box.querySelectorAll('.item-row').length > 1) e.target.closest('.item-row').remove();
    });
})();
</script>
@endpush
