@extends('layouts.app')
@section('title', 'Savings goals')
@section('content')
<form class="card filters" method="POST" action="{{ route('goals.store') }}">
    @csrf
    <input name="name" placeholder="What are you saving for?" maxlength="80" required>
    <input name="target_amount" inputmode="decimal" placeholder="Target amount" required>
    <input type="date" name="target_date" aria-label="Target date">
    <button class="btn primary">Create goal</button>
</form>
<div class="grid three">
@forelse ($goals as $goal)
    <section class="card goal-card">
        <h2>{{ $goal->name }}</h2>
        <div class="ring" style="--p: {{ round($goal->progress() * 100) }}"><span>{{ round($goal->progress() * 100) }}%</span></div>
        <p class="center">@money($goal->saved_amount) of @money($goal->target_amount)</p>
        @if ($goal->target_date)<p class="center muted">By {{ $goal->target_date->format('d M Y') }}: put aside <b>@money($goal->monthlyNeeded())</b> a month</p>@endif
        <form class="inline" method="POST" action="{{ route('goals.contribute', $goal) }}">@csrf
            <input name="amount" inputmode="decimal" placeholder="Amount" required>
            <select name="account_id">@foreach ($accounts as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select>
            <button class="btn primary">Add money</button>
        </form>
        <form method="POST" action="{{ route('goals.destroy', $goal) }}" onsubmit="return confirm('Delete this goal?')">@csrf @method('DELETE')<button class="link neg">Delete goal</button></form>
    </section>
@empty
    <section class="card"><p class="muted">No goals yet. Create one above. NOVA works out how much to save each month, and sets that aside in Safe to Spend.</p></section>
@endforelse
</div>
@endsection
