<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

#[Fillable(['account_id', 'category_id', 'type', 'amount', 'description', 'frequency', 'interval', 'next_date', 'anchor_day', 'end_date', 'active'])]
class RecurringRule extends Model
{
    use HasFactory;

    public const FREQUENCIES = ['daily' => 'Daily', 'weekly' => 'Weekly', 'monthly' => 'Monthly', 'yearly' => 'Yearly'];

    protected function casts(): array
    {
        return [
            'amount' => 'integer', 'interval' => 'integer', 'anchor_day' => 'integer', 'active' => 'boolean',
            'next_date' => 'date', 'end_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    protected static function booted(): void
    {
        static::saving(function (RecurringRule $rule) {
            if ($rule->isDirty('next_date') && $rule->anchor_day === null) {
                $rule->anchor_day = $rule->next_date->day;
            }
        });
    }

    /**
     * The occurrence after $date. Monthly and yearly rules keep their original day
     * where the month allows it: 31 Jan -> 28 Feb -> 31 Mar.
     */
    public function advance(Carbon $date): Carbon
    {
        $n = max(1, $this->interval);
        $next = match ($this->frequency) {
            'daily' => $date->copy()->addDays($n),
            'weekly' => $date->copy()->addWeeks($n),
            'monthly' => $date->copy()->day(1)->addMonths($n),
            'yearly' => $date->copy()->day(1)->addYears($n),
        };
        if (in_array($this->frequency, ['monthly', 'yearly'], true)) {
            $day = $this->anchor_day ?? $date->day;
            $next->day(min($day, $next->daysInMonth));
        }

        return $next;
    }

    /**
     * Every occurrence from next_date up to and including $until.
     *
     * @return list<Carbon>
     */
    public function occurrencesUntil(Carbon $until): array
    {
        if (! $this->active) {
            return [];
        }
        $dates = [];
        $date = $this->next_date->copy();
        while ($date->lte($until) && (! $this->end_date || $date->lte($this->end_date)) && count($dates) < 1000) {
            $dates[] = $date->copy();
            $date = $this->advance($date);
        }

        return $dates;
    }

    /** Signed amount in cents. */
    public function signedAmount(): int
    {
        return $this->type === 'income' ? $this->amount : -$this->amount;
    }
}
