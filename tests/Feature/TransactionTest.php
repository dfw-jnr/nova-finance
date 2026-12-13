<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Account $bank;

    private Account $savings;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->user->seedDefaultCategories();
        $this->bank = $this->user->accounts()->create(['name' => 'Bank', 'type' => 'bank', 'opening_balance' => 100000]);
        $this->savings = $this->user->accounts()->create(['name' => 'Savings', 'type' => 'savings', 'opening_balance' => 0]);
        $this->actingAs($this->user);
    }

    public function test_add_expense_stores_cents_and_updates_balance(): void
    {
        $this->post(route('transactions.store'), [
            'account_id' => $this->bank->id, 'type' => 'expense', 'amount' => '12,50', 'date' => '2026-03-01', 'description' => 'Lunch',
        ])->assertRedirect();

        $this->assertDatabaseHas('transactions', ['description' => 'Lunch', 'amount' => 1250, 'type' => 'expense']);
        $this->assertSame(98750, $this->bank->balance());
    }

    public function test_zero_amount_is_rejected(): void
    {
        $this->post(route('transactions.store'), [
            'account_id' => $this->bank->id, 'type' => 'expense', 'amount' => '0.00', 'date' => '2026-03-01', 'description' => 'Nothing',
        ])->assertSessionHasErrors('amount');
    }

    public function test_update_and_delete(): void
    {
        $tx = $this->user->transactions()->create(['account_id' => $this->bank->id, 'type' => 'income', 'amount' => 1000, 'date' => '2026-03-01', 'description' => 'Gift']);
        $this->put(route('transactions.update', $tx), [
            'account_id' => $this->bank->id, 'type' => 'income', 'amount' => '25', 'date' => '2026-03-02', 'description' => 'Birthday gift',
        ])->assertRedirect();
        $this->assertSame(2500, $tx->fresh()->amount);

        $this->delete(route('transactions.destroy', $tx))->assertRedirect();
        $this->assertDatabaseMissing('transactions', ['id' => $tx->id]);
    }

    public function test_transfer_moves_money_without_changing_net_worth(): void
    {
        $this->post(route('transfers.store'), [
            'from_account_id' => $this->bank->id, 'to_account_id' => $this->savings->id, 'amount' => '300', 'date' => '2026-03-01',
        ])->assertRedirect();

        $this->assertSame(70000, $this->bank->balance());
        $this->assertSame(30000, $this->savings->balance());
        $rows = $this->user->transactions()->get();
        $this->assertCount(2, $rows);
        $this->assertSame(1, $rows->pluck('transfer_id')->unique()->count());

        // Deleting one side removes both.
        $this->delete(route('transactions.destroy', $rows->first()))->assertRedirect();
        $this->assertSame(0, $this->user->transactions()->count());
    }

    public function test_transfer_to_same_account_is_rejected(): void
    {
        $this->post(route('transfers.store'), [
            'from_account_id' => $this->bank->id, 'to_account_id' => $this->bank->id, 'amount' => '5', 'date' => '2026-03-01',
        ])->assertSessionHasErrors('to_account_id');
    }

    public function test_filters_and_search(): void
    {
        $this->user->transactions()->create(['account_id' => $this->bank->id, 'type' => 'expense', 'amount' => 100, 'date' => '2026-03-01', 'description' => 'Coffee 100%']);
        $this->user->transactions()->create(['account_id' => $this->bank->id, 'type' => 'expense', 'amount' => 100, 'date' => '2026-03-01', 'description' => 'Bread']);

        $this->get('/transactions?q=coffee')->assertSee('Coffee 100%')->assertDontSee('Bread');
        $this->get('/transactions?q=%25')->assertSee('Coffee 100%')->assertDontSee('Bread');
    }

    public function test_export_escapes_spreadsheet_formulas(): void
    {
        $this->user->transactions()->create(['account_id' => $this->bank->id, 'type' => 'expense', 'amount' => 100, 'date' => '2026-03-01', 'description' => '=HYPERLINK("http://evil")']);

        $csv = $this->get(route('transactions.export'))->assertOk()->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringContainsString('-1.00', $csv);
    }

    public function test_account_with_transactions_is_archived_not_deleted(): void
    {
        $this->user->transactions()->create(['account_id' => $this->bank->id, 'type' => 'expense', 'amount' => 100, 'date' => '2026-03-01', 'description' => 'x']);
        $this->delete(route('accounts.destroy', $this->bank))->assertRedirect();
        $this->assertTrue($this->bank->fresh()->archived);

        $this->delete(route('accounts.destroy', $this->savings))->assertRedirect();
        $this->assertNull($this->savings->fresh());
    }
}
