<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** One user must never see or change another user's data. */
class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $intruder;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create();
        $this->owner->seedDefaultCategories();
        $this->intruder = User::factory()->create();
        $this->intruder->seedDefaultCategories();
    }

    public function test_cannot_view_edit_or_delete_another_users_records(): void
    {
        $account = $this->owner->accounts()->create(['name' => 'Mine', 'type' => 'bank', 'opening_balance' => 0]);
        $tx = $this->owner->transactions()->create(['account_id' => $account->id, 'type' => 'expense', 'amount' => 500, 'date' => '2026-01-02', 'description' => 'Coffee']);
        $goal = $this->owner->goals()->create(['name' => 'Car', 'target_amount' => 100000, 'saved_amount' => 0]);

        $this->actingAs($this->intruder);
        $this->get(route('transactions.edit', $tx))->assertForbidden();
        $this->put(route('transactions.update', $tx), ['account_id' => $account->id, 'type' => 'expense', 'amount' => '1', 'date' => '2026-01-02', 'description' => 'x'])->assertForbidden();
        $this->delete(route('transactions.destroy', $tx))->assertForbidden();
        $this->get(route('accounts.edit', $account))->assertForbidden();
        $this->delete(route('accounts.destroy', $account))->assertForbidden();
        $this->delete(route('goals.destroy', $goal))->assertForbidden();

        $this->assertDatabaseHas('transactions', ['id' => $tx->id, 'amount' => 500]);
    }

    public function test_cannot_post_into_another_users_account_or_category(): void
    {
        $theirAccount = $this->owner->accounts()->create(['name' => 'Theirs', 'type' => 'bank', 'opening_balance' => 0]);
        $mine = $this->intruder->accounts()->create(['name' => 'Mine', 'type' => 'bank', 'opening_balance' => 0]);
        $theirCategory = $this->owner->categories()->first();

        $this->actingAs($this->intruder)->post(route('transactions.store'), [
            'account_id' => $theirAccount->id, 'type' => 'expense', 'amount' => '5', 'date' => '2026-01-02', 'description' => 'Sneaky',
        ])->assertSessionHasErrors('account_id');

        $this->actingAs($this->intruder)->post(route('transactions.store'), [
            'account_id' => $mine->id, 'category_id' => $theirCategory->id, 'type' => 'expense', 'amount' => '5', 'date' => '2026-01-02', 'description' => 'Sneaky',
        ])->assertSessionHasErrors('category_id');

        $this->assertDatabaseMissing('transactions', ['description' => 'Sneaky']);
    }

    public function test_listings_only_show_own_data(): void
    {
        $account = $this->owner->accounts()->create(['name' => 'Owner bank', 'type' => 'bank', 'opening_balance' => 0]);
        $this->owner->transactions()->create(['account_id' => $account->id, 'type' => 'expense', 'amount' => 500, 'date' => now()->toDateString(), 'description' => 'Owner secret purchase']);

        $this->actingAs($this->intruder)->get('/transactions')->assertOk()->assertDontSee('Owner secret purchase');
        $this->actingAs($this->intruder)->get('/accounts')->assertOk()->assertDontSee('Owner bank');
        $this->actingAs($this->intruder)->get('/transactions/export')->assertOk()->assertDontSee('Owner secret purchase');
    }
}
