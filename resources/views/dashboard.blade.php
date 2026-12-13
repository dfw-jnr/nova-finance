@extends('layouts.app')
@section('title', 'Dashboard')
@section('actions')
    <a class="btn" href="{{ route('transfers.create') }}">Transfer</a>
    <a class="btn primary" href="{{ route('transactions.create') }}">+ Add transaction</a>
@endsection
@section('content')
<div class="grid kpis">
    <div class="card hero">
        <small>Safe to spend this month</small>
        <b class="{{ $safe['amount'] < 0 ? 'neg' : '' }}">@money($safe['amount'])</b>
        <span>That's about <strong>@money($safe['per_day'])</strong> a day for the next {{ $safe['days_left'] }} days.</span>
        <details><summary>How is this worked out?</summary>
            <table class="mini">@foreach ($safe['breakdown'] as $label => $value)<tr><td>{{ $label }}</td><td class="num {{ $value < 0 ? 'neg' : '' }}">@money($value)</td></tr>@endforeach
            <tr class="total"><td>Safe to spend</td><td class="num">@money($safe['amount'])</td></tr></table>
        </details>
    </div>
    <div class="card kpi"><small>Net worth</small><b>@money($netWorth)</b><span class="muted">{{ $balances->count() }} accounts</span></div>
    <div class="card kpi"><small>Income this month</small><b class="pos">@money($month['income'])</b></div>
    <div class="card kpi"><small>Spent this month</small><b class="neg">@money($month['expense'])</b>
        <span class="muted">{{ $month['income'] > 0 ? round(100 * ($month['income'] - $month['expense']) / $month['income']) . '% saved' : '' }}</span></div>
</div>

<div class="grid two">
    <section class="card">
        <h2>Cash-flow forecast <small class="muted">next 30 days, from your recurring items</small></h2>
        <div class="chart"><canvas id="forecast"></canvas></div>
    </section>
    <section class="card">
        <h2>Spending by category <small class="muted">{{ now()->format('F') }}</small></h2>
        @if ($byCategory->isEmpty())
            <p class="muted">No spending yet this month.</p>
        @else
            <div class="chart"><canvas id="categories"></canvas></div>
        @endif
    </section>
</div>

<div class="grid three">
    <section class="card">
        <h2>Budgets <a class="small" href="{{ route('budgets.index') }}">Manage</a></h2>
        @forelse ($budgets as $row)
            @include('budgets._bar', ['row' => $row])
        @empty
            <p class="muted">No budgets yet. <a href="{{ route('budgets.index') }}">Set one</a> to see how much is left.</p>
        @endforelse
    </section>
    <section class="card">
        <h2>Accounts <a class="small" href="{{ route('accounts.index') }}">Manage</a></h2>
        <ul class="list">@foreach ($balances as $row)
            <li><span>{{ $row['account']->name }} <small class="muted">{{ \App\Models\Account::TYPES[$row['account']->type] }}</small></span><b class="{{ $row['balance'] < 0 ? 'neg' : '' }}">@money($row['balance'])</b></li>
        @endforeach</ul>
    </section>
    <section class="card">
        <h2>Savings goals <a class="small" href="{{ route('goals.index') }}">Manage</a></h2>
        @forelse ($goals as $goal)
            <div class="goal"><div class="row"><span>{{ $goal->name }}</span><small>@money($goal->saved_amount) / @money($goal->target_amount)</small></div>
                <div class="bar"><i style="width: {{ round($goal->progress() * 100) }}%"></i></div></div>
        @empty
            <p class="muted">No goals yet. <a href="{{ route('goals.index') }}">Start saving for something</a>.</p>
        @endforelse
    </section>
</div>

<section class="card">
    <h2>Recent activity <a class="small" href="{{ route('transactions.index') }}">See all</a></h2>
    @include('transactions._table', ['transactions' => $recent, 'compact' => true])
</section>
@endsection

@push('scripts')
<script src="/vendor/chart.umd.min.js"></script>
<script>
    const forecast = @json($forecast);
    const money = (c) => new Intl.NumberFormat(undefined, { style: 'currency', currency: @json(auth()->user()->currency) }).format(c / 100);
    new Chart(document.getElementById('forecast'), {
        type: 'line',
        data: { labels: forecast.map(d => d.date.slice(5)), datasets: [{ data: forecast.map(d => d.balance / 100), borderColor: '#4f46e5', backgroundColor: 'rgba(79,70,229,.12)', fill: true, tension: .25, pointRadius: forecast.map(d => d.events.length ? 4 : 0) }] },
        options: { maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: { callbacks: {
            label: (ctx) => money(forecast[ctx.dataIndex].balance),
            afterLabel: (ctx) => forecast[ctx.dataIndex].events.join(', '),
        } } }, scales: { x: { ticks: { maxTicksLimit: 8 } } } },
    });
    const cats = @json($byCategory);
    if (cats.length) new Chart(document.getElementById('categories'), {
        type: 'doughnut',
        data: { labels: cats.map(c => c.name), datasets: [{ data: cats.map(c => c.total / 100), backgroundColor: cats.map(c => c.color) }] },
        options: { maintainAspectRatio: false, cutout: '62%', plugins: { legend: { position: 'right' }, tooltip: { callbacks: { label: (ctx) => `${ctx.label}: ${money(cats[ctx.dataIndex].total)}` } } } },
    });
</script>
@endpush
