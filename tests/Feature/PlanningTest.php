<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Budgets, savings goals and categories. */
class PlanningTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Account $bank;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->user->seedDefaultCategories();
        $this->bank = $this->user->accounts()->create(['name' => 'Bank', 'type' => 'bank', 'opening_balance' => 100000]);
        $this->actingAs($this->user);
    }

    public function test_budget_is_upserted_per_category(): void
    {
        $groceries = $this->user->categories()->where('name', 'Groceries')->first();
        $this->post(route('budgets.store'), ['category_id' => $groceries->id, 'amount' => '300'])->assertRedirect();
        $this->post(route('budgets.store'), ['category_id' => $groceries->id, 'amount' => '350'])->assertRedirect();

        $this->assertSame(1, $this->user->budgets()->count());
        $this->assertSame(35000, $this->user->budgets()->first()->amount);
    }

    public function test_goal_contribution_moves_money_out_of_the_account(): void
    {
        $goal = $this->user->goals()->create(['name' => 'Trip', 'target_amount' => 50000, 'saved_amount' => 0]);
        $this->post(route('goals.contribute', $goal), ['account_id' => $this->bank->id, 'amount' => '100'])->assertRedirect();

        $this->assertSame(10000, $goal->fresh()->saved_amount);
        $this->assertSame(90000, $this->bank->balance());
        $this->assertEqualsWithDelta(0.2, $goal->fresh()->progress(), 0.0001);
    }

    public function test_goal_monthly_amount_needed(): void
    {
        $goal = $this->user->goals()->create(['name' => 'Laptop', 'target_amount' => 120000, 'saved_amount' => 0, 'target_date' => Carbon::parse('2026-07-15')]);
        // Jan 15 -> Jul 15: 6 months left, 1200 / 6 = 200 a month.
        $this->assertSame(20000, $goal->monthlyNeeded(Carbon::parse('2026-01-15')));
    }

    public function test_category_names_are_unique_per_type(): void
    {
        $this->post(route('categories.store'), ['name' => 'Groceries', 'type' => 'expense', 'color' => '#ff0000'])->assertSessionHasErrors('name');
        $this->post(route('categories.store'), ['name' => 'Pets', 'type' => 'expense', 'color' => '#ff0000'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('categories', ['user_id' => $this->user->id, 'name' => 'Pets']);
    }
}
