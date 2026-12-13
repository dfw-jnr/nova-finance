@php($pct = min(100, round($row['ratio'] * 100)))
<div class="budget">
    <div class="row"><span><i class="dot" style="background: {{ $row['budget']->category->color }}"></i>{{ $row['budget']->category->name }}</span>
        <small>@money($row['spent']) of @money($row['budget']->amount)</small></div>
    <div class="bar {{ $row['ratio'] >= 1 ? 'over' : ($row['ratio'] >= .8 ? 'warn' : '') }}"><i style="width: {{ $pct }}%"></i></div>
    <small class="{{ $row['remaining'] < 0 ? 'neg' : 'muted' }}">{{ $row['remaining'] < 0 ? 'Over by ' : '' }}@money(abs($row['remaining'])){{ $row['remaining'] < 0 ? '' : ' left' }}</small>
</div>
