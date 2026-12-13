<?php

namespace App\Services;

use App\Models\RecurringRule;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Turns due recurring rules into real transactions. Safe to run any number of times. */
class RecurringProcessor
{
    /** @return int number of transactions created */
    public function processDue(?User $user = null, ?Carbon $today = null): int
    {
        $today = ($today ?? Carbon::today())->copy()->startOfDay();
        $query = RecurringRule::query()->where('active', true)->whereDate('next_date', '<=', $today);
        if ($user) {
            $query->where('user_id', $user->id);
        }
        $created = 0;
        foreach ($query->get() as $rule) {
            $created += DB::transaction(fn () => $this->processRule($rule, $today));
        }

        return $created;
    }

    private function processRule(RecurringRule $rule, Carbon $today): int
    {
        $created = 0;
        $dates = $rule->occurrencesUntil($today);
        foreach ($dates as $date) {
            $exists = $rule->user->transactions()
                ->where('recurring_rule_id', $rule->id)
                ->whereDate('date', $date)
                ->exists();
            if (! $exists) {
                $rule->user->transactions()->create([
                    'account_id' => $rule->account_id,
                    'category_id' => $rule->category_id,
                    'recurring_rule_id' => $rule->id,
                    'type' => $rule->type,
                    'amount' => $rule->amount,
                    'date' => $date->toDateString(),
                    'description' => $rule->description,
                ]);
                $created++;
            }
        }
        $next = $dates ? $rule->advance(end($dates)) : $rule->next_date;
        $rule->next_date = $next;
        if ($rule->end_date && $next->gt($rule->end_date)) {
            $rule->active = false;
        }
        $rule->save();

        return $created;
    }
}
