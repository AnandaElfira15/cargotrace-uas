@extends('layouts.app')
@section('title', 'Users')
@section('heading', 'Users')
@section('subheading', 'Manage accounts and roles')
@section('content')
<div class="grid g21">
  <div class="card">
    <form method="GET" class="filters" style="grid-template-columns:1fr 160px auto;margin-bottom:12px">
        <div><input name="q" value="{{ request('q') }}" placeholder="Search name or email"></div>
        <div><select name="role"><option value="">All roles</option>@foreach ($roles as $r)<option value="{{ $r->value }}" @selected(request('role') === $r->value)>{{ $r->label() }}</option>@endforeach</select></div>
        <button class="btn" type="submit">Filter</button>
    </form>
    <div class="table-wrap"><table>
        <tr><th>Name</th><th>Email</th><th>Company</th><th>Role</th><th></th></tr>
        @foreach ($users as $u)
        <tr>
            <td><b>{{ $u->name }}</b></td><td>{{ $u->email }}</td><td>{{ $u->company ?: '—' }}</td>
            <td><span class="pill {{ $u->role->value === 'admin' ? 'hi' : ($u->role->value === 'operator' ? 'me' : 'lo') }}">{{ strtoupper($u->role->value) }}</span></td>
            <td><div class="row-actions"><a class="btn alt sm" href="{{ route('users.index', ['edit' => $u->id]) }}">Edit</a>
                @if ($u->id !== auth()->id())<form method="POST" action="{{ route('users.destroy', $u) }}" class="inline" onsubmit="return confirm('Delete user?')">@csrf @method('DELETE')<button class="btn alt sm" type="submit">Delete</button></form>@endif</div></td>
        </tr>
        @endforeach
    </table></div>{{ $users->links() }}
  </div>
  <div class="card">
    <h3>{{ $edit ? 'Edit user' : 'Add user' }}</h3>
    <form method="POST" action="{{ $edit ? route('users.update', $edit) : route('users.store') }}" style="display:grid;gap:10px">
        @csrf @if($edit) @method('PUT') @endif
        <div><label>Name</label><input name="name" value="{{ old('name', $edit?->name) }}" required></div>
        <div><label>Email</label><input type="email" name="email" value="{{ old('email', $edit?->email) }}" required></div>
        <div><label>Company</label><input name="company" value="{{ old('company', $edit?->company) }}"></div>
        <div><label>Role</label><select name="role">@foreach ($roles as $r)<option value="{{ $r->value }}" @selected(old('role', $edit?->role?->value ?? 'customer') === $r->value)>{{ $r->label() }}</option>@endforeach</select></div>
        <div><label>Password @if($edit)(leave blank to keep)@endif</label><input type="password" name="password" @unless($edit) required @endunless></div>
        <div class="row-actions"><button class="btn" type="submit">{{ $edit ? 'Save' : 'Create' }}</button>@if($edit)<a class="btn alt" href="{{ route('users.index') }}">Cancel</a>@endif</div>
    </form>
  </div>
</div>
@endsection
