<?php

namespace App\Services;

use App\Models\Account;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** Read-side calculations for the dashboard: balances, budgets, Safe to Spend and the forecast. */
class FinanceSummary
{
    public function __construct(private User $user, private ?Carbon $today = null)
    {
        $this->today = ($today ?? Carbon::today())->copy()->startOfDay();
    }

    /** @return Collection<int, array{account: Account, balance: int}> */
    public function balances(): Collection
    {
        return $this->user->accounts()->where('archived', false)->orderBy('name')->get()
            ->map(fn (Account $a) => ['account' => $a, 'balance' => $a->balance()]);
    }

    public function netWorth(): int
    {
        return $this->balances()->sum('balance');
    }

    public function spendableBalance(): int
    {
        return $this->balances()
            ->filter(fn ($row) => in_array($row['account']->type, Account::SPENDABLE, true))
            ->sum('balance');
    }

    /** Income and expenses in a month, ignoring transfers. */
    public function monthTotals(?Carbon $month = null): array
    {
        $month ??= $this->today;
        $rows = $this->user->transactions()
            ->between($month->copy()->startOfMonth()->toDateString(), $month->copy()->endOfMonth()->toDateString())
            ->whereIn('type', ['income', 'expense'])
            ->selectRaw('type, SUM(amount) AS total')
            ->groupBy('type')
            ->pluck('total', 'type');

        return ['income' => (int) ($rows['income'] ?? 0), 'expense' => (int) ($rows['expense'] ?? 0)];
    }

    /** Spending per category this month, with the budget where one exists. */
    public function budgetProgress(): Collection
    {
        $from = $this->today->copy()->startOfMonth()->toDateString();
        $to = $this->today->copy()->endOfMonth()->toDateString();
        $spent = $this->user->transactions()->between($from, $to)->where('type', 'expense')
            ->selectRaw('category_id, SUM(amount) AS total')->groupBy('category_id')->pluck('total', 'category_id');

        return $this->user->budgets()->with('category')->get()->map(fn ($b) => [
            'budget' => $b,
            'spent' => (int) ($spent[$b->category_id] ?? 0),
            'remaining' => $b->amount - (int) ($spent[$b->category_id] ?? 0),
            'ratio' => $b->amount > 0 ? ((int) ($spent[$b->category_id] ?? 0)) / $b->amount : 0,
        ])->sortByDesc('ratio')->values();
    }

    /** Expense totals by category for a chart. */
    public function spendingByCategory(): Collection
    {
        return $this->user->transactions()
            ->between($this->today->copy()->startOfMonth()->toDateString(), $this->today->copy()->endOfMonth()->toDateString())
            ->where('transactions.type', 'expense')
            ->leftJoin('categories', 'categories.id', '=', 'transactions.category_id')
            ->selectRaw("COALESCE(categories.name, 'Uncategorised') AS name, COALESCE(categories.color, '#94a3b8') AS color, SUM(transactions.amount) AS total")
            ->groupBy('name', 'color')
            ->orderByDesc('total')
            ->get();
    }

    /**
     * Safe to Spend: what is left for the rest of the month after the bills you know about.
     *
     *   spendable balance
     * + recurring income still due this month
     * - recurring expenses still due this month
     * - what is left of each budget (money already earmarked)
     * - this month's savings goal contributions
     */
    public function safeToSpend(): array
    {
        $endOfMonth = $this->today->copy()->endOfMonth();
        $income = 0;
        $bills = 0;
        foreach ($this->user->recurringRules()->where('active', true)->get() as $rule) {
            foreach ($rule->occurrencesUntil($endOfMonth) as $date) {
                if ($date->lt($this->today)) {
                    continue; // already processed into a real transaction
                }
                $rule->type === 'income' ? $income += $rule->amount : $bills += $rule->amount;
            }
        }
        $earmarked = $this->budgetProgress()->sum(fn ($row) => max(0, $row['remaining']));
        $goals = $this->user->goals()->get()->sum(fn ($g) => $g->monthlyNeeded($this->today) ?? 0);
        $balance = $this->spendableBalance();
        $amount = $balance + $income - $bills - $earmarked - $goals;
        $daysLeft = $this->today->diffInDays($endOfMonth) + 1;

        return [
            'amount' => $amount,
            'per_day' => intdiv(max(0, $amount), max(1, (int) $daysLeft)),
            'days_left' => (int) $daysLeft,
            'breakdown' => [
                'Spendable balance' => $balance,
                'Income still due' => $income,
                'Bills still due' => -$bills,
                'Left in budgets' => -$earmarked,
                'Savings goals' => -$goals,
            ],
        ];
    }

    /**
     * Projected net worth for each of the next $days days, from known recurring rules.
     *
     * @return list<array{date: string, balance: int, events: list<string>}>
     */
    public function forecast(int $days = 30): array
    {
        $until = $this->today->copy()->addDays($days);
        $byDay = [];
        foreach ($this->user->recurringRules()->where('active', true)->get() as $rule) {
            foreach ($rule->occurrencesUntil($until) as $date) {
                if ($date->lt($this->today)) {
                    continue;
                }
                $key = $date->toDateString();
                $byDay[$key]['delta'] = ($byDay[$key]['delta'] ?? 0) + $rule->signedAmount();
                $byDay[$key]['events'][] = $rule->description;
            }
        }
        $balance = $this->netWorth();
        $out = [];
        for ($d = $this->today->copy(); $d->lte($until); $d->addDay()) {
            $key = $d->toDateString();
            $balance += $byDay[$key]['delta'] ?? 0;
            $out[] = ['date' => $key, 'balance' => $balance, 'events' => $byDay[$key]['events'] ?? []];
        }

        return $out;
    }
}
