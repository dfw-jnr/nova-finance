@extends('layouts.app')
@section('title', 'Check your import')
@section('content')
<div class="grid kpis">
    <div class="card kpi"><small>New</small><b class="pos">{{ $counts['new'] }}</b></div>
    <div class="card kpi"><small>Duplicates (skipped)</small><b>{{ $counts['duplicate'] }}</b></div>
    <div class="card kpi"><small>Invalid (skipped)</small><b class="neg">{{ $counts['invalid'] }}</b></div>
</div>
<form class="card" method="POST" action="{{ route('import.confirm') }}">
    @csrf
    <div class="filters">
        <label>Category for income <select name="income_category_id"><option value="">Uncategorised</option>@foreach ($categories['income'] ?? [] as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></label>
        <label>Category for spending <select name="expense_category_id"><option value="">Uncategorised</option>@foreach ($categories['expense'] ?? [] as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></label>
        <a class="btn ghost" href="{{ route('import.show') }}">Cancel</a>
        <button class="btn primary" @disabled(! $counts['new'])>Import {{ $counts['new'] }} into {{ $account->name }}</button>
    </div>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Line</th><th>Date</th><th>Description</th><th class="num">Amount</th><th>Status</th></tr></thead>
        <tbody>@foreach ($rows as $r)
            <tr @class(['muted' => $r['status'] !== 'new'])>
                <td>{{ $r['line'] }}</td><td class="nowrap">{{ $r['date'] }}</td><td>{{ $r['description'] }}</td>
                <td class="num {{ $r['type'] === 'income' ? 'pos' : 'neg' }}">@money($r['type'] === 'income' ? $r['amount'] : -$r['amount'])</td>
                <td><span class="tag {{ $r['status'] }}">{{ $r['status'] }}</span> <small class="neg">{{ $r['error'] }}</small></td>
            </tr>
        @endforeach</tbody>
    </table></div>
</form>
@endsection
