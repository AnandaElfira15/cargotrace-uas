@extends('layouts.app')
@section('title', 'Audit Log')
@section('heading', 'Audit Log')
@section('subheading', 'Who did what, when, and to which entity')
@section('content')
<form method="GET" class="card"><div class="filters">
    <div><label>Action starts with</label><input name="action" value="{{ $f['action'] ?? '' }}" placeholder="shipment."></div>
    <div><label>Entity</label><select name="entity"><option value="">All</option>@foreach ($entities as $e)<option @selected(($f['entity'] ?? '') === $e)>{{ $e }}</option>@endforeach</select></div>
    <div class="row-actions"><button class="btn" type="submit">Filter</button><a class="btn alt" href="{{ route('audit.index') }}">Reset</a></div>
</div></form>
<div class="card">
@if ($logs->isEmpty())<div class="empty">No audit entries.</div>@else
<div class="table-wrap"><table>
    <tr><th>Time</th><th>Actor</th><th>Action</th><th>Entity</th><th>Changes</th><th>IP</th></tr>
    @foreach ($logs as $l)
    <tr>
        <td style="white-space:nowrap">{{ $l->created_at->format('d M Y H:i:s') }}</td>
        <td>{{ $l->user?->name ?? 'system' }}</td>
        <td><b>{{ $l->action }}</b></td>
        <td>{{ $l->entity_type }} #{{ $l->entity_id }}</td>
        <td class="sub" style="max-width:340px">@if($l->new_values){{ \Illuminate\Support\Str::limit(json_encode($l->new_values), 120) }}@else—@endif</td>
        <td class="sub">{{ $l->ip_address }}</td>
    </tr>
    @endforeach
</table></div>{{ $logs->links() }}@endif
</div>
@endsection
