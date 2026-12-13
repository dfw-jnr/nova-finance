@extends('layouts.app')
@section('title', $transaction->exists ? 'Edit transaction' : 'Add transaction')
@section('content')
<form class="card form" method="POST" action="{{ $transaction->exists ? route('transactions.update', $transaction) : route('transactions.store') }}">
    @csrf @if ($transaction->exists) @method('PUT') @endif
    <div class="seg" role="radiogroup">
        @foreach (['expense' => 'Expense', 'income' => 'Income'] as $k => $l)
            <label><input type="radio" name="type" value="{{ $k }}" @checked(old('type', $transaction->type) === $k)><span>{{ $l }}</span></label>
        @endforeach
    </div>
    <label>Amount <input name="amount" inputmode="decimal" value="{{ old('amount', $transaction->amount ? \App\Support\Money::input($transaction->amount) : '') }}" placeholder="0.00" required autofocus></label>
    <label>Description <input name="description" value="{{ old('description', $transaction->description) }}" maxlength="160" required></label>
    <div class="cols">
        <label>Date <input type="date" name="date" value="{{ old('date', optional($transaction->date)->toDateString()) }}" required></label>
        <label>Account <select name="account_id">@foreach ($accounts as $a)<option value="{{ $a->id }}" @selected(old('account_id', $transaction->account_id) == $a->id)>{{ $a->name }}</option>@endforeach</select></label>
    </div>
    <label>Category
        <select name="category_id"><option value="">Uncategorised</option>
            @foreach ($categories as $type => $list)<optgroup label="{{ ucfirst($type) }}">@foreach ($list as $c)<option value="{{ $c->id }}" @selected(old('category_id', $transaction->category_id) == $c->id)>{{ $c->name }}</option>@endforeach</optgroup>@endforeach
        </select>
    </label>
    <label>Notes <textarea name="notes" rows="2" maxlength="2000">{{ old('notes', $transaction->notes) }}</textarea></label>
    <div class="form-actions">
        <a class="btn ghost" href="{{ route('transactions.index') }}">Cancel</a>
        @unless ($transaction->exists)<button class="btn" name="_again" value="1">Save and add another</button>@endunless
        <button class="btn primary">Save</button>
    </div>
</form>
@endsection
