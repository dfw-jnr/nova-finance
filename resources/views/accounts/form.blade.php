@extends('layouts.app')
@section('title', $account->exists ? 'Edit account' : 'Add account')
@section('content')
<form class="card form" method="POST" action="{{ $account->exists ? route('accounts.update', $account) : route('accounts.store') }}">
    @csrf @if ($account->exists) @method('PUT') @endif
    <label>Name <input name="name" value="{{ old('name', $account->name) }}" maxlength="80" required autofocus></label>
    <div class="cols">
        <label>Type <select name="type">@foreach (\App\Models\Account::TYPES as $k => $l)<option value="{{ $k }}" @selected(old('type', $account->type) === $k)>{{ $l }}</option>@endforeach</select></label>
        <label>Opening balance <input name="opening_balance" inputmode="decimal" value="{{ old('opening_balance', \App\Support\Money::input($account->opening_balance ?? 0)) }}" required><small class="muted">Use a minus sign for money owed on a credit card.</small></label>
    </div>
    @if ($account->exists)<label class="check"><input type="checkbox" name="archived" value="1" @checked(old('archived', $account->archived))> Archived (hidden from forms and the dashboard)</label>@endif
    <div class="form-actions"><a class="btn ghost" href="{{ route('accounts.index') }}">Cancel</a><button class="btn primary">Save</button></div>
</form>
@endsection
