@extends('layouts.app')
@section('title', 'Carriers')
@section('heading', 'Carriers')
@section('subheading', 'Logistics carriers available for shipments')
@section('content')
<div class="grid g21">
  <div class="card">
    <form method="GET" style="display:flex;gap:8px;margin-bottom:12px"><input name="q" value="{{ request('q') }}" placeholder="Search name or code"><button class="btn" type="submit">Search</button></form>
    @if ($carriers->isEmpty())<div class="empty">No carriers found.</div>@else
    <div class="table-wrap"><table>
        <tr><th>Name</th><th>Mode</th><th>Code</th><th>Contact</th><th>Shipments</th><th>Status</th><th></th></tr>
        @foreach ($carriers as $c)
        <tr>
            <td><b>{{ $c->name }}</b></td><td>@include('partials.pill', ['v' => $c->transport_mode])</td><td>{{ $c->code }}</td><td>{{ $c->contact_email ?: '—' }}</td><td>{{ $c->shipments_count }}</td>
            <td><span class="pill {{ $c->is_active ? 'lo' : 's-cancelled' }}">{{ $c->is_active ? 'ACTIVE' : 'INACTIVE' }}</span></td>
            <td><div class="row-actions"><a class="btn alt sm" href="{{ route('carriers.index', ['edit' => $c->id]) }}">Edit</a>
                <form method="POST" action="{{ route('carriers.destroy', $c) }}" class="inline" onsubmit="return confirm('Delete carrier?')">@csrf @method('DELETE')<button class="btn alt sm" type="submit">Delete</button></form></div></td>
        </tr>
        @endforeach
    </table></div>{{ $carriers->links() }}@endif
  </div>
  <div class="card">
    <h3>{{ $edit ? 'Edit carrier' : 'Add carrier' }}</h3>
    <form method="POST" action="{{ $edit ? route('carriers.update', $edit) : route('carriers.store') }}" style="display:grid;gap:10px">
        @csrf @if($edit) @method('PUT') @endif
        <div><label>Name</label><input name="name" value="{{ old('name', $edit?->name) }}" required></div>
        <div><label>Code (unique)</label><input name="code" value="{{ old('code', $edit?->code) }}" maxlength="12" required></div>
        <div><label>Transport mode</label><select name="transport_mode">@foreach (\App\Enums\TransportMode::cases() as $m)<option value="{{ $m->value }}" @selected(old('transport_mode', $edit?->transport_mode?->value ?? 'SEA') === $m->value)>{{ $m->label() }}</option>@endforeach</select></div>
        <div><label>Contact email</label><input type="email" name="contact_email" value="{{ old('contact_email', $edit?->contact_email) }}"></div>
        <label style="display:flex;gap:8px;align-items:center;margin:0"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $edit?->is_active ?? true))> Active</label>
        <div class="row-actions"><button class="btn" type="submit">{{ $edit ? 'Save' : 'Create' }}</button>@if($edit)<a class="btn alt" href="{{ route('carriers.index') }}">Cancel</a>@endif</div>
    </form>
  </div>
</div>
@endsection
