@extends('layouts.app')
@section('title', 'Tracking')
@section('heading', 'Tracking Center')
@section('subheading', 'Find a shipment by number and follow the latest events across all shipments.')
@section('content')
<form method="GET" class="card"><div class="filters" style="grid-template-columns:1fr auto auto">
    <div><label>Shipment number</label><input name="q" value="{{ $q }}" placeholder="e.g. CT-2611-0412" autofocus></div>
    <button class="btn" type="submit">Track</button><a class="btn alt" href="{{ route('tracking.index') }}">Clear</a>
</div></form>

@if ($found !== null)
<div class="card">
    <h3>Search results<span>{{ $found->count() }} found</span></h3>
    @if ($found->isEmpty())<div class="empty">No shipment matches “{{ $q }}”.</div>@else
    <div class="table-wrap"><table>
        <tr><th>Shipment</th><th>Route</th><th>Carrier</th><th>Status</th><th>ETA</th><th></th></tr>
        @foreach ($found as $s)
        <tr>
            <td><b>{{ $s->shipment_number }}</b></td><td>{{ $s->origin->city }} → {{ $s->destination->city }}</td><td>{{ $s->carrier->name }}</td>
            <td>@include('partials.pill', ['v' => $s->status])</td>
            <td>{{ $s->estimated_arrival?->format('d M Y H:i') ?? '—' }} @if($s->isDelayed())@include('partials.pill', ['v' => $s->delay_severity])@endif</td>
            <td><a class="btn sm" href="{{ route('shipments.show', $s) }}#timeline">Open timeline</a></td>
        </tr>
        @endforeach
    </table></div>@endif
</div>
@endif

<div class="card">
    <h3>Latest tracking events<span>newest first</span></h3>
    @if ($events->isEmpty())<div class="empty">No tracking events yet.</div>@else
    <div class="table-wrap"><table>
        <tr><th>Time</th><th>Shipment</th><th>Event</th><th>Location</th><th>Description</th></tr>
        @foreach ($events as $e)
        <tr>
            <td>{{ $e->occurred_at->format('d M Y H:i') }}</td>
            <td><a href="{{ route('shipments.show', $e->shipment_id) }}#timeline"><b>{{ $e->shipment->shipment_number }}</b></a></td>
            <td>@if($e->is_exception)<span class="pill hi">EXCEPTION</span>@else<span class="pill s-booked">{{ str_replace('_', ' ', $e->event_type) }}</span>@endif</td>
            <td>{{ $e->location_name ?: '—' }}</td>
            <td>{{ \Illuminate\Support\Str::limit($e->description, 80) }}</td>
        </tr>
        @endforeach
    </table></div>
    {{ $events->links() }}@endif
</div>
@endsection
