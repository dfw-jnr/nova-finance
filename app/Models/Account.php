<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'type', 'opening_balance', 'archived'])]
class Account extends Model
{
    use HasFactory;

    public const TYPES = ['cash' => 'Cash', 'bank' => 'Bank', 'savings' => 'Savings', 'credit' => 'Credit card'];

    /** Accounts whose money counts as available to spend. */
    public const SPENDABLE = ['cash', 'bank', 'credit'];

    protected function casts(): array
    {
        return ['opening_balance' => 'integer', 'archived' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /** Current balance in cents: opening balance plus every inflow minus every outflow. */
    public function balance(): int
    {
        $totals = $this->transactions()
            ->selectRaw("SUM(CASE WHEN type IN ('income','transfer_in') THEN amount ELSE -amount END) AS net")
            ->value('net');

        return $this->opening_balance + (int) $totals;
    }
}
