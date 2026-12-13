<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\RecurringRule;
use App\Models\User;
use App\Services\FinanceSummary;
use App\Services\RecurringProcessor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class RecurringTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Account $bank;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->bank = $this->user->accounts()->create(['name' => 'Bank', 'type' => 'bank', 'opening_balance' => 0]);
    }

    private function rule(array $attrs = []): RecurringRule
    {
        return $this->user->recurringRules()->create(array_merge([
            'account_id' => $this->bank->id, 'type' => 'expense', 'amount' => 5000, 'description' => 'Rent',
            'frequency' => 'monthly', 'interval' => 1, 'next_date' => '2026-01-31', 'active' => true,
        ], $attrs));
    }

    public function test_monthly_rule_keeps_its_day_through_short_months(): void
    {
        $rule = $this->rule();
        $dates = array_map(fn ($d) => $d->toDateString(), $rule->occurrencesUntil(Carbon::parse('2026-05-31')));
        $this->assertSame(['2026-01-31', '2026-02-28', '2026-03-31', '2026-04-30', '2026-05-31'], $dates);
    }

    public function test_weekly_and_interval(): void
    {
        $rule = $this->rule(['frequency' => 'weekly', 'interval' => 2, 'next_date' => '2026-01-01']);
        $dates = array_map(fn ($d) => $d->toDateString(), $rule->occurrencesUntil(Carbon::parse('2026-02-01')));
        $this->assertSame(['2026-01-01', '2026-01-15', '2026-01-29'], $dates);
    }

    public function test_processing_is_idempotent_and_respects_end_date(): void
    {
        $this->rule(['next_date' => '2026-01-10', 'end_date' => '2026-03-10']);
        $processor = app(RecurringProcessor::class);

        $this->assertSame(3, $processor->processDue($this->user, Carbon::parse('2026-06-01')));
        $this->assertSame(0, $processor->processDue($this->user, Carbon::parse('2026-06-01')));
        $this->assertSame(3, $this->user->transactions()->count());
        $this->assertSame(-15000, $this->bank->balance());
        $this->assertFalse($this->user->recurringRules()->first()->active);
    }

    public function test_paused_rules_do_nothing(): void
    {
        $this->rule(['active' => false, 'next_date' => '2026-01-10']);
        $this->assertSame(0, app(RecurringProcessor::class)->processDue($this->user, Carbon::parse('2026-06-01')));
    }

    public function test_artisan_command_processes_all_users(): void
    {
        $this->rule(['next_date' => now()->subDay()->toDateString()]);
        $this->artisan('nova:recurring')->assertSuccessful();
        $this->assertSame(1, $this->user->transactions()->count());
    }

    public function test_safe_to_spend_subtracts_bills_budgets_and_goals(): void
    {
        $today = Carbon::parse('2026-03-10');
        $this->bank->update(['opening_balance' => 200000]); // 2,000
        $this->rule(['next_date' => '2026-03-20', 'amount' => 80000]);                      // rent still due: -800
        $this->rule(['type' => 'income', 'next_date' => '2026-03-25', 'amount' => 150000, 'description' => 'Salary']); // +1,500
        $this->rule(['next_date' => '2026-04-01', 'amount' => 99999]);                      // next month: ignored
        $groceries = $this->user->categories()->create(['name' => 'Groceries', 'type' => 'expense', 'color' => '#000']);
        $this->user->budgets()->create(['category_id' => $groceries->id, 'amount' => 30000]); // 300 budget
        $this->user->transactions()->create(['account_id' => $this->bank->id, 'category_id' => $groceries->id, 'type' => 'expense', 'amount' => 10000, 'date' => '2026-03-05', 'description' => 'Shop']); // -100 spent, 200 left
        $this->user->goals()->create(['name' => 'Trip', 'target_amount' => 60000, 'saved_amount' => 0, 'target_date' => '2026-09-10']); // 100 a month

        $result = (new FinanceSummary($this->user, $today))->safeToSpend();

        // 1,900 balance + 1,500 income - 800 rent - 200 budget left - 100 goal = 2,300
        $this->assertSame(230000, $result['amount']);
        $this->assertSame(22, $result['days_left']);
        $this->assertSame(intdiv(230000, 22), $result['per_day']);
    }

    public function test_forecast_applies_upcoming_rules(): void
    {
        $this->rule(['next_date' => now()->addDays(3)->toDateString(), 'amount' => 1000]);
        $forecast = (new FinanceSummary($this->user))->forecast(10);

        $this->assertSame(0, $forecast[0]['balance']);
        $this->assertSame(-1000, end($forecast)['balance']);
    }
}
