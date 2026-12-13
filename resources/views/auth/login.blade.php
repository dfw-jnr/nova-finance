@extends('layouts.app')
@section('title', 'Sign in')
@section('content')
<div class="auth-card">
    <div class="brand big"><span class="logo">N</span> NOVA Finance</div>
    <p class="muted">Know what's safe to spend.</p>
    @if ($errors->any())<div class="banner err">{{ $errors->first() }}</div>@endif
    <form method="POST" action="{{ route('login') }}" class="stack">
        @csrf
        <label>Email <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email"></label>
        <label>Password <input type="password" name="password" required autocomplete="current-password"></label>
        <label class="check"><input type="checkbox" name="remember" value="1"> Keep me signed in</label>
        <button class="btn primary">Sign in</button>
    </form>
    <p class="muted center">New here? <a href="{{ route('register') }}">Create an account</a></p>
</div>
@endsection
