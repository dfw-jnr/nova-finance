<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Month view of real transactions plus upcoming recurring items. */
class CalendarController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $month = $request->filled('month')
            ? Carbon::createFromFormat('!Y-m', $request->query('month')) ?: Carbon::today()->startOfMonth()
            : Carbon::today()->startOfMonth();
        $start = $month->copy()->startOfMonth()->startOfWeek(Carbon::MONDAY);
        $end = $month->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);

        $days = [];
        foreach ($user->transactions()->with('category')->between($start->toDateString(), $end->toDateString())->get() as $t) {
            $days[$t->date->toDateString()]['items'][] = ['label' => $t->description, 'amount' => $t->signedAmount(), 'planned' => false];
        }
        $today = Carbon::today();
        foreach ($user->recurringRules()->where('active', true)->get() as $rule) {
            foreach ($rule->occurrencesUntil($end) as $date) {
                if ($date->gte($today) && $date->gte($start)) {
                    $days[$date->toDateString()]['items'][] = ['label' => $rule->description, 'amount' => $rule->signedAmount(), 'planned' => true];
                }
            }
        }
        foreach ($days as $key => $day) {
            $days[$key]['net'] = array_sum(array_column($day['items'], 'amount'));
        }

        return view('calendar', [
            'month' => $month,
            'start' => $start,
            'end' => $end,
            'days' => $days,
            'prev' => $month->copy()->subMonth()->format('Y-m'),
            'next' => $month->copy()->addMonth()->format('Y-m'),
        ]);
    }
}
