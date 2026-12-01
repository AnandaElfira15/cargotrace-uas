@extends('layouts.app')
@section('title', 'Exceptions')
@section('heading', 'Exceptions')
@section('subheading', $exceptions->total().' exceptions Â· open and investigating first')
@section('content')
<form method="GET" class="card"><div class="filters">
    <div><label>Status</label><select name="status"><option value="">All</option>@foreach ($statuses as $s)<option value="{{ $s->value }}" @selected(($f['status'] ?? '') === $s->value)>{{ $s->value }}</option>@endforeach</select></div>
    <div><label>Severity</label><select name="severity"><option value="">All</option>@foreach ($severities as $s)<option value="{{ $s->value }}" @selected(($f['severity'] ?? '') === $s->value)>{{ $s->value }}</option>@endforeach</select></div>
    <div><label>Type</label><select name="type"><option value="">All</option>@foreach ($types as $t)<option value="{{ $t->value }}" @selected(($f['type'] ?? '') === $t->value)>{{ $t->value }}</option>@endforeach</select></div>
    <div class="row-actions"><button class="btn" type="submit">Filter</button><a class="btn alt" href="{{ route('exceptions.index') }}">Reset</a></div>
</div></form>
<div class="card">
@if ($exceptions->isEmpty())<div class="empty">No exceptions found.</div>@else
<div class="table-wrap"><table>
    <tr><th>Shipment</th><th>Type</th><th>Severity</th><th>Status</th><th>Detected</th><th>Waktu selesai</th><th>Waktu penyelesaian</th><th></th></tr>
    @foreach ($exceptions as $ex)
    <tr>
        <td><a href="{{ route('shipments.show', $ex->shipment_id) }}#exceptions"><b>{{ $ex->shipment->shipment_number }}</b></a></td>
        <td><b>{{ $ex->type->value }}</b><div class="sub">{{ \Illuminate\Support\Str::limit($ex->description, 70) }}</div></td>
        <td>@include('partials.pill', ['v' => $ex->severity])</td>
        <td>@include('partials.pill', ['v' => $ex->status])</td>
        <td>{{ $ex->detected_at->format('d M Y H:i') }}</td>
        <td>{{ $ex->resolved_at?->format("d M Y H:i") ?? "—" }}</td>
        <td>{{ $ex->resolved_at ? $ex->detected_at->diff($ex->resolved_at)->format("%h jam %i menit %s detik") : "—" }}</td>
        <td>@include('exceptions._update', ['ex' => $ex])</td>
    </tr>
    @endforeach
</table></div>
{{ $exceptions->links() }}@endif
</div>
@endsection
