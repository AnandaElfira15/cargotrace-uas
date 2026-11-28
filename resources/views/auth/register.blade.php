@extends('layouts.guest')
@section('title', 'Register')
@section('content')
<h2 style="font-size:22px">Create customer account</h2>
<form method="POST" action="{{ route('register') }}" style="display:grid;gap:14px">
    @csrf
    <div><label>Name</label><input name="name" value="{{ old('name') }}" required>@error('name')<div class="err">{{ $message }}</div>@enderror</div>
    <div><label>Email</label><input type="email" name="email" value="{{ old('email') }}" required>@error('email')<div class="err">{{ $message }}</div>@enderror</div>
    <div><label>Company (optional)</label><input name="company" value="{{ old('company') }}"></div>
    <div><label>Password (min 8 characters)</label><input type="password" name="password" required>@error('password')<div class="err">{{ $message }}</div>@enderror</div>
    <div><label>Confirm password</label><input type="password" name="password_confirmation" required></div>
    <button class="btn" type="submit">Register</button>
</form>
<div class="sub">Already registered? <a href="{{ route('login') }}">Sign in</a></div>
@endsection
