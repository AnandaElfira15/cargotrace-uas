@extends('layouts.app')
@section('title', 'Shipments')
@section('heading', 'Shipments')
@section('subheading', $shipments->total().' shipments found')
@section('actions')
    @can('create', App\Models\Shipment::class)<a class="btn" href="{{ route('shipments.create') }}">+ New Shipment</a>@endcan
@endsection

@section('content')
@php
    $sortLink = function ($col, $label) use ($f) {
        $dir = (($f['sort'] ?? 'created_at') === $col && ($f['dir'] ?? 'desc') === 'asc') ? 'desc' : 'asc';
        $arrow = ($f['sort'] ?? 'created_at') === $col ? (($f['dir'] ?? 'desc') === 'asc' ? ' ▲' : ' ▼') : '';
        return '<a href="'.e(request()->fullUrlWithQuery(['sort' => $col, 'dir' => $dir, 'page' => 1])).'">'.e($label).$arrow.'</a>';
    };
@endphp
@php $moreOpen = filled($f['scenario_group'] ?? null) || filled($f['transport_mode'] ?? null) || filled($f['origin_id'] ?? null) || filled($f['destination_id'] ?? null) || filled($f['from'] ?? null) || filled($f['to'] ?? null); @endphp
<form method="GET" class="card">
    <div class="filters">
        <div><label>Shipment / reference no.</label><input name="q" value="{{ $f['q'] ?? '' }}" placeholder="CT-2611-…"></div>
        <div><label>Status</label><select name="status"><option value="">All</option>@foreach ($statuses as $s)<option value="{{ $s->value }}" @selected(($f['status'] ?? '') === $s->value)>{{ $s->label() }}</option>@endforeach</select></div>
        <div><label>Carrier</label><select name="carrier_id"><option value="">All</option>@foreach ($carriers as $c)<option value="{{ $c->id }}" @selected(($f['carrier_id'] ?? '') == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
        <div><label>Delay</label><select name="delayed"><option value="">All</option><option value="yes" @selected(($f['delayed'] ?? '') === 'yes')>Delayed only</option><option value="no" @selected(($f['delayed'] ?? '') === 'no')>On time only</option></select></div>
        <div class="row-actions"><button class="btn" type="submit">Filter</button><a class="btn alt" href="{{ route('shipments.index') }}">Reset</a></div>
    </div>
    <details style="margin-top:12px" @if ($moreOpen) open @endif>
        <summary style="cursor:pointer;color:var(--g1,#2f6b4f);font-weight:600">More filters</summary>
        <div class="filters" style="margin-top:10px">
        <div><label>Group scenario</label><select name="scenario_group"><option value="">All groups</option>@foreach (config('cargotrace.scenarios') as $key => $scenario)<option value="{{ $key }}" @selected(($f['scenario_group'] ?? '') === $key)>{{ $scenario['label'] }}</option>@endforeach</select></div>
        <div><label>Mode</label><select name="transport_mode"><option value="">All</option>@foreach (\App\Enums\TransportMode::cases() as $m)<option value="{{ $m->value }}" @selected(($f['transport_mode'] ?? '') === $m->value)>{{ $m->label() }}</option>@endforeach</select></div>
        <div><label>Origin</label><select name="origin_id"><option value="">All</option>@foreach ($locations as $l)<option value="{{ $l->id }}" @selected(($f['origin_id'] ?? '') == $l->id)>{{ $l->name }}</option>@endforeach</select></div>
        <div><label>Destination</label><select name="destination_id"><option value="">All</option>@foreach ($locations as $l)<option value="{{ $l->id }}" @selected(($f['destination_id'] ?? '') == $l->id)>{{ $l->name }}</option>@endforeach</select></div>
        <div><label>Expected arrival from</label><input type="date" name="from" value="{{ $f['from'] ?? '' }}"></div>
        <div><label>to</label><input type="date" name="to" value="{{ $f['to'] ?? '' }}"></div>
        </div>
    </details>
</form>

<div class="card">
@if ($shipments->isEmpty())
    <div class="empty">No shipments match your filters.</div>
@else
<div class="table-wrap"><table>
    <tr><th>{!! $sortLink('shipment_number', 'Shipment') !!}</th><th>Customer</th><th>Route</th><th>Carrier</th><th>Group</th><th>Mode</th><th>{!! $sortLink('status', 'Status') !!}</th><th>{!! $sortLink('expected_arrival', 'Expected arrival') !!}</th><th>{!! $sortLink('delay_hours', 'Delay') !!}</th><th></th></tr>
    @foreach ($shipments as $s)
    <tr>
        <td><a href="{{ route('shipments.show', $s) }}"><b>{{ $s->shipment_number }}</b></a></td>
        <td>{{ $s->customer->name }}</td>
        <td>{{ $s->origin->city }} → {{ $s->destination->city }}</td>
        <td>{{ $s->carrier->name }}</td>
        <td>@include('partials.pill', ['v' => $s->transport_mode])</td>
        <td>@include('partials.pill', ['v' => $s->status])</td>
        <td>{{ $s->expected_arrival->format('d M Y') }}</td>
        <td>@if ($s->isDelayed()){{ rtrim(rtrim(number_format($s->delay_hours, 1), '0'), '.') }} h @include('partials.pill', ['v' => $s->delay_severity])@elseif($s->delay_hours > 0)<span class="sub">Below threshold · {{ rtrim(rtrim(number_format($s->delay_hours, 1), '0'), '.') }} h</span>@else<span class="sub">on time</span>@endif</td>
        <td><div class="row-actions"><a class="btn alt sm" href="{{ route('shipments.show', $s) }}">View</a>@can('update', $s)<a class="btn alt sm" href="{{ route('shipments.edit', $s) }}">Edit</a>@endcan</div></td>
    </tr>
    @endforeach
</table></div>
{{ $shipments->links() }}
@endif
</div>
@endsection
