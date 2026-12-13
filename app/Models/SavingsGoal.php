<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

#[Fillable(['name', 'target_amount', 'saved_amount', 'target_date'])]
class SavingsGoal extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return ['target_amount' => 'integer', 'saved_amount' => 'integer', 'target_date' => 'date'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function progress(): float
    {
        return $this->target_amount > 0 ? min(1, $this->saved_amount / $this->target_amount) : 0;
    }

    /** Cents to put aside each month to hit the target on time (null without a target date). */
    public function monthlyNeeded(?Carbon $today = null): ?int
    {
        if (! $this->target_date) {
            return null;
        }
        $today ??= Carbon::today();
        $remaining = max(0, $this->target_amount - $this->saved_amount);
        $months = max(1, (int) ceil($today->floatDiffInMonths($this->target_date, false)));

        return (int) ceil($remaining / $months);
    }
}
