@extends('layouts.app')
@section('title', 'Transfer between accounts')
@section('content')
<form class="card form" method="POST" action="{{ route('transfers.store') }}">
    @csrf
    <div class="cols">
        <label>From <select name="from_account_id">@foreach ($accounts as $a)<option value="{{ $a->id }}" @selected(old('from_account_id') == $a->id)>{{ $a->name }}</option>@endforeach</select></label>
        <label>To <select name="to_account_id">@foreach ($accounts as $i => $a)<option value="{{ $a->id }}" @selected(old('to_account_id', $accounts[1]->id ?? null) == $a->id)>{{ $a->name }}</option>@endforeach</select></label>
    </div>
    <div class="cols">
        <label>Amount <input name="amount" inputmode="decimal" value="{{ old('amount') }}" required></label>
        <label>Date <input type="date" name="date" value="{{ old('date', now()->toDateString()) }}" required></label>
    </div>
    <label>Description <input name="description" value="{{ old('description') }}" placeholder="Transfer" maxlength="160"></label>
    <p class="muted">Transfers move money between your own accounts. They don't count as income or spending.</p>
    <div class="form-actions"><a class="btn ghost" href="{{ route('transactions.index') }}">Cancel</a><button class="btn primary">Transfer</button></div>
</form>
@endsection
