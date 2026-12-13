<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['account_id', 'category_id', 'recurring_rule_id', 'type', 'amount', 'date', 'description', 'notes', 'transfer_id', 'import_hash'])]
class Transaction extends Model
{
    use HasFactory;

    public const INFLOWS = ['income', 'transfer_in'];

    protected function casts(): array
    {
        return ['amount' => 'integer', 'date' => 'date'];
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

    public function isTransfer(): bool
    {
        return $this->transfer_id !== null;
    }

    /** Signed amount in cents: positive for money in, negative for money out. */
    public function signedAmount(): int
    {
        return in_array($this->type, self::INFLOWS, true) ? $this->amount : -$this->amount;
    }

    public function scopeBetween(Builder $query, string $from, string $to): Builder
    {
        return $query->whereBetween($query->qualifyColumn('date'), [$from, $to]);
    }
}
