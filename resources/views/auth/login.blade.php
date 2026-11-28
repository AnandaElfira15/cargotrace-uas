@extends('layouts.guest')
@section('title', 'Sign in')
@section('content')
<h2 style="font-size:22px">Sign in</h2>
<form method="POST" action="{{ route('login') }}" style="display:grid;gap:14px">
    @csrf
    <div><label for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus>@error('email')<div class="err">{{ $message }}</div>@enderror</div>
    <div><label for="password">Password</label><input id="password" type="password" name="password" required></div>
    <label style="display:flex;gap:8px;align-items:center;margin:0"><input type="checkbox" name="remember" value="1"> Remember me</label>
    <button class="btn" type="submit">Sign in</button>
</form>
<div class="sub">No account? <a href="{{ route('register') }}">Register as customer</a></div>
@if (config('cargotrace.show_demo_accounts'))
<div class="demo"><b>Demo accounts</b> (password: <code>password</code>)<br>admin@cargotrace.test · operator@cargotrace.test · customer@cargotrace.test</div>
@endif
@endsection
