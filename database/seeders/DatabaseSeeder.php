<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\RecurringProcessor;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Demo data: a user with three months of realistic activity.
 * Sign in with demo@nova.test / password.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        mt_srand(42);
        // Plain create() so seeding also works in the production image (no Faker).
        $user = User::create(['name' => 'Demo User', 'email' => 'demo@nova.test', 'password' => Hash::make('password'), 'currency' => 'EUR']);
        $user->seedDefaultCategories();
        $cat = $user->categories()->pluck('id', 'name');

        $main = $user->accounts()->create(['name' => 'BOV Current', 'type' => 'bank', 'opening_balance' => 180000]);
        $savings = $user->accounts()->create(['name' => 'Savings', 'type' => 'savings', 'opening_balance' => 250000]);
        $user->accounts()->create(['name' => 'Wallet', 'type' => 'cash', 'opening_balance' => 6000]);

        $start = Carbon::today()->subMonthsNoOverflow(3)->startOfMonth();

        // Recurring income and bills, back-filled by the processor.
        $rules = [
            ['Salary', 'income', 265000, 'Salary', 25],
            ['Rent', 'expense', 85000, 'Apartment rent', 1],
            ['Utilities', 'expense', 6500, 'ARMS electricity & water', 10],
            ['Subscriptions', 'expense', 1299, 'Spotify + Netflix', 15],
            ['Subscriptions', 'expense', 2500, 'Gym membership', 5],
        ];
        foreach ($rules as [$category, $type, $amount, $description, $day]) {
            $user->recurringRules()->create([
                'account_id' => $main->id, 'category_id' => $cat[$category], 'type' => $type,
                'amount' => $amount, 'description' => $description, 'frequency' => 'monthly', 'interval' => 1,
                'next_date' => $start->copy()->day($day), 'active' => true,
            ]);
        }
        app(RecurringProcessor::class)->processDue($user, Carbon::today());

        // Day-to-day spending.
        $everyday = [
            ['Groceries', ['Lidl', 'Welbee\'s', 'PAVI', 'SPAR'], 1800, 7500, 0.45],
            ['Eating out', ['Wolt', 'Cafe Cordina', 'Bolt Food', 'Pizzeria'], 900, 3800, 0.25],
            ['Transport', ['Bolt ride', 'Tallinja top-up', 'Fuel'], 300, 4500, 0.25],
            ['Shopping', ['Amazon', 'Zara', 'Tech store'], 1500, 9000, 0.08],
            ['Health', ['Pharmacy'], 600, 2500, 0.05],
        ];
        for ($d = $start->copy(); $d->lte(Carbon::today()); $d->addDay()) {
            foreach ($everyday as [$category, $merchants, $min, $max, $chance]) {
                if (mt_rand() / mt_getrandmax() < $chance) {
                    $user->transactions()->create([
                        'account_id' => $main->id, 'category_id' => $cat[$category], 'type' => 'expense',
                        'amount' => mt_rand($min, $max), 'date' => $d->toDateString(),
                        'description' => $merchants[array_rand($merchants)],
                    ]);
                }
            }
        }

        // Monthly transfer to savings.
        for ($m = $start->copy(); $m->lte(Carbon::today()); $m->addMonthNoOverflow()) {
            $date = $m->copy()->day(26);
            if ($date->gt(Carbon::today())) {
                break;
            }
            $id = (string) Str::uuid();
            $user->transactions()->create(['account_id' => $main->id, 'type' => 'transfer_out', 'amount' => 30000, 'date' => $date, 'description' => 'To Savings', 'transfer_id' => $id]);
            $user->transactions()->create(['account_id' => $savings->id, 'type' => 'transfer_in', 'amount' => 30000, 'date' => $date, 'description' => 'From BOV Current', 'transfer_id' => $id]);
        }

        foreach (['Groceries' => 40000, 'Eating out' => 15000, 'Transport' => 12000, 'Shopping' => 15000] as $category => $amount) {
            $user->budgets()->create(['category_id' => $cat[$category], 'amount' => $amount]);
        }

        $user->goals()->create(['name' => 'Emergency fund', 'target_amount' => 600000, 'saved_amount' => 250000, 'target_date' => Carbon::today()->addMonths(10)]);
        $user->goals()->create(['name' => 'New laptop', 'target_amount' => 150000, 'saved_amount' => 40000, 'target_date' => Carbon::today()->addMonths(4)]);
    }
}
