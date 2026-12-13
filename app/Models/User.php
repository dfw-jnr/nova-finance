<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'currency'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function accounts(): HasMany
    {
        return $this->hasMany(Account::class);
    }

    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function budgets(): HasMany
    {
        return $this->hasMany(Budget::class);
    }

    public function goals(): HasMany
    {
        return $this->hasMany(SavingsGoal::class);
    }

    public function recurringRules(): HasMany
    {
        return $this->hasMany(RecurringRule::class);
    }

    /** Default categories every new user starts with. */
    public function seedDefaultCategories(): void
    {
        $defaults = [
            ['Salary', 'income', '#16a34a'], ['Freelance', 'income', '#22c55e'], ['Other income', 'income', '#4ade80'],
            ['Rent', 'expense', '#ef4444'], ['Groceries', 'expense', '#f97316'], ['Transport', 'expense', '#eab308'],
            ['Eating out', 'expense', '#ec4899'], ['Utilities', 'expense', '#8b5cf6'], ['Subscriptions', 'expense', '#06b6d4'],
            ['Health', 'expense', '#14b8a6'], ['Shopping', 'expense', '#f43f5e'], ['Other', 'expense', '#64748b'],
        ];
        foreach ($defaults as [$name, $type, $color]) {
            $this->categories()->firstOrCreate(['name' => $name, 'type' => $type], ['color' => $color]);
        }
    }
}
