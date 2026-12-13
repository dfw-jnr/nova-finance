@extends('layouts.app')
@section('title', 'Financial calendar')
@section('actions')
    <a class="btn" href="{{ route('calendar', ['month' => $prev]) }}">‹</a>
    <strong class="month">{{ $month->format('F Y') }}</strong>
    <a class="btn" href="{{ route('calendar', ['month' => $next]) }}">›</a>
@endsection
@section('content')
<section class="card">
    <div class="calendar">
        @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $d)<div class="dow">{{ $d }}</div>@endforeach
        @for ($d = $start->copy(); $d->lte($end); $d->addDay())
            @php($day = $days[$d->toDateString()] ?? null)
            <div @class(['day', 'other' => $d->month !== $month->month, 'today' => $d->isToday()])>
                <div class="day-head"><span>{{ $d->day }}</span>@if ($day)<small class="{{ $day['net'] < 0 ? 'neg' : 'pos' }}">@money($day['net'])</small>@endif</div>
                @foreach (array_slice($day['items'] ?? [], 0, 3) as $item)
                    <div @class(['event', 'planned' => $item['planned'], 'in' => $item['amount'] > 0])>{{ $item['label'] }}</div>
                @endforeach
                @if (count($day['items'] ?? []) > 3)<div class="more">+{{ count($day['items']) - 3 }} more</div>@endif
            </div>
        @endfor
    </div>
    <p class="muted legend"><span class="event">Recorded</span> <span class="event planned">Planned (recurring)</span></p>
</section>
@endsection
