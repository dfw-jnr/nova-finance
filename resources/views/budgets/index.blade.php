@extends('layouts.app')
@section('title', 'Budgets')
@section('content')
<form class="card filters" method="POST" action="{{ route('budgets.store') }}">
    @csrf
    <select name="category_id" required><option value="">Choose a category</option>@foreach ($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>
    <input name="amount" inputmode="decimal" placeholder="Monthly limit" required>
    <button class="btn primary">Set budget</button>
</form>
<section class="card">
    <h2>{{ now()->format('F Y') }}</h2>
    @forelse ($progress as $row)
        <div class="budget-row">
            @include('budgets._bar', ['row' => $row])
            <form class="inline" method="POST" action="{{ route('budgets.store') }}">@csrf<input type="hidden" name="category_id" value="{{ $row['budget']->category_id }}">
                <input name="amount" inputmode="decimal" value="{{ \App\Support\Money::input($row['budget']->amount) }}" aria-label="Limit"><button class="link">Update</button></form>
            <form method="POST" action="{{ route('budgets.destroy', $row['budget']) }}">@csrf @method('DELETE')<button class="link neg">Remove</button></form>
        </div>
    @empty
        <p class="muted">No budgets yet. Pick a category above and set a monthly limit. What's left in your budgets is taken out of Safe to Spend.</p>
    @endforelse
</section>
@endsection
