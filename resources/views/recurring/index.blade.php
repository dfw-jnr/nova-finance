@extends('layouts.app')
@section('title', 'Recurring income & bills')
@section('content')
<form class="card form wide" method="POST" action="{{ route('recurring.store') }}">
    @csrf
    <div class="cols four">
        <label>Type <select name="type"><option value="expense">Bill / expense</option><option value="income">Income</option></select></label>
        <label>Description <input name="description" maxlength="120" placeholder="Rent, Netflix, Salary..." required></label>
        <label>Amount <input name="amount" inputmode="decimal" required></label>
        <label>Account <select name="account_id">@foreach ($accounts as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select></label>
        <label>Category <select name="category_id"><option value="">Uncategorised</option>@foreach ($categories as $type => $list)<optgroup label="{{ ucfirst($type) }}">@foreach ($list as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</optgroup>@endforeach</select></label>
        <label>Every <span class="inline"><input type="number" name="interval" value="1" min="1" max="52" class="narrow"><select name="frequency">@foreach (['daily' => 'day(s)', 'weekly' => 'week(s)', 'monthly' => 'month(s)', 'yearly' => 'year(s)'] as $k => $l)<option value="{{ $k }}" @selected($k === 'monthly')>{{ $l }}</option>@endforeach</select></span></label>
        <label>Next date <input type="date" name="next_date" value="{{ now()->toDateString() }}" required></label>
        <label>Ends (optional) <input type="date" name="end_date"></label>
    </div>
    <div class="form-actions"><button class="btn primary">Add recurring item</button></div>
</form>
<section class="card">
<div class="table-wrap"><table class="table">
    <thead><tr><th>Description</th><th>Schedule</th><th>Next</th><th>Account</th><th class="num">Amount</th><th></th></tr></thead>
    <tbody>@forelse ($rules as $r)
        <tr @class(['muted' => ! $r->active])>
            <td>{{ $r->description }} @if (! $r->active)<span class="tag">paused</span>@endif</td>
            <td>Every {{ $r->interval > 1 ? $r->interval.' ' : '' }}{{ ['daily' => 'day', 'weekly' => 'week', 'monthly' => 'month', 'yearly' => 'year'][$r->frequency] }}{{ $r->interval > 1 ? 's' : '' }}</td>
            <td class="nowrap">{{ $r->next_date->format('d M Y') }}</td>
            <td>{{ $r->account->name }}</td>
            <td class="num {{ $r->type === 'income' ? 'pos' : 'neg' }}">@money($r->signedAmount())</td>
            <td class="row-actions">
                <form method="POST" action="{{ route('recurring.toggle', $r) }}">@csrf<button class="link">{{ $r->active ? 'Pause' : 'Resume' }}</button></form>
                <form method="POST" action="{{ route('recurring.destroy', $r) }}" onsubmit="return confirm('Delete this recurring item?')">@csrf @method('DELETE')<button class="link neg">Delete</button></form>
            </td>
        </tr>
    @empty
        <tr><td colspan="6" class="muted">Nothing yet. Add your salary, rent and subscriptions to power Safe to Spend, the forecast and the calendar.</td></tr>
    @endforelse</tbody>
</table></div>
</section>
@endsection
