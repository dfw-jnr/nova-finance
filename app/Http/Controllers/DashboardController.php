<?php

namespace App\Http\Controllers;

use App\Services\FinanceSummary;
use App\Services\RecurringProcessor;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, RecurringProcessor $recurring)
    {
        $user = $request->user();
        // Works without a cron job: catch up on any recurring items that fell due.
        $recurring->processDue($user);
        $summary = new FinanceSummary($user);

        return view('dashboard', [
            'balances' => $summary->balances(),
            'netWorth' => $summary->netWorth(),
            'month' => $summary->monthTotals(),
            'safe' => $summary->safeToSpend(),
            'budgets' => $summary->budgetProgress()->take(5),
            'byCategory' => $summary->spendingByCategory(),
            'forecast' => $summary->forecast(30),
            'goals' => $user->goals()->orderBy('target_date')->take(3)->get(),
            'recent' => $user->transactions()->with(['category', 'account'])->latest('date')->latest('id')->take(8)->get(),
        ]);
    }
}
