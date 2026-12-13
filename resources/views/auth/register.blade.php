@extends('layouts.app')
@section('title', 'Create account')
@section('content')
<div class="auth-card">
    <div class="brand big"><span class="logo">N</span> NOVA Finance</div>
    @if ($errors->any())<div class="banner err">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
    <form method="POST" action="{{ route('register') }}" class="stack">
        @csrf
        <label>Name <input name="name" value="{{ old('name') }}" required maxlength="80" autocomplete="name"></label>
        <label>Email <input type="email" name="email" value="{{ old('email') }}" required autocomplete="email"></label>
        <label>Currency
            <select name="currency">@foreach (['EUR' => 'Euro (€)', 'USD' => 'US Dollar ($)', 'GBP' => 'Pound (£)', 'GHS' => 'Cedi (₵)'] as $c => $l)<option value="{{ $c }}" @selected(old('currency', 'EUR') === $c)>{{ $l }}</option>@endforeach</select>
        </label>
        <label>Password <input type="password" name="password" required minlength="8" autocomplete="new-password"><small class="muted">At least 8 characters with letters and numbers.</small></label>
        <label>Confirm password <input type="password" name="password_confirmation" required autocomplete="new-password"></label>
        <button class="btn primary">Create account</button>
    </form>
    <p class="muted center">Already have an account? <a href="{{ route('login') }}">Sign in</a></p>
</div>
@endsection
