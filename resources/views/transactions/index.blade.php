@extends('layouts.app')
@section('title', 'Transactions')
@section('actions')
    <a class="btn" href="{{ route('transactions.export') }}">Export CSV</a>
    <a class="btn" href="{{ route('transfers.create') }}">Transfer</a>
    <a class="btn primary" href="{{ route('transactions.create') }}">+ Add</a>
@endsection
@section('content')
<form class="card filters" method="GET">
    <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search description">
    <select name="account"><option value="">All accounts</option>@foreach ($accounts as $a)<option value="{{ $a->id }}" @selected(($filters['account'] ?? '') == $a->id)>{{ $a->name }}</option>@endforeach</select>
    <select name="category"><option value="">All categories</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected(($filters['category'] ?? '') == $c->id)>{{ $c->name }}</option>@endforeach</select>
    <select name="type"><option value="">All types</option>@foreach (['income' => 'Income', 'expense' => 'Expense', 'transfer' => 'Transfers'] as $k => $l)<option value="{{ $k }}" @selected(($filters['type'] ?? '') === $k)>{{ $l }}</option>@endforeach</select>
    <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" aria-label="From">
    <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" aria-label="To">
    <button class="btn">Filter</button>
    @if (array_filter($filters))<a class="btn ghost" href="{{ route('transactions.index') }}">Clear</a>@endif
</form>
<section class="card">
    @include('transactions._table', ['transactions' => $transactions])
    {{ $transactions->links('pagination') }}
</section>
@endsection
