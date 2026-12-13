<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\User;
use App\Services\CsvImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ImportTest extends TestCase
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

    public function test_preview_understands_amount_column_and_flags_bad_rows(): void
    {
        $csv = "Date,Description,Amount\n2026-03-01,Salary,\"2,500.00\"\n02/03/2026,Lidl,-45.10\nnot-a-date,Broken,1.00\n";
        $rows = app(CsvImporter::class)->preview($csv, $this->bank);

        $this->assertSame(['new', 'new', 'invalid'], array_column($rows, 'status'));
        $this->assertSame(['income', 250000], [$rows[0]['type'], $rows[0]['amount']]);
        $this->assertSame(['expense', 4510, '2026-03-02'], [$rows[1]['type'], $rows[1]['amount'], $rows[1]['date']]);
    }

    public function test_preview_understands_semicolons_and_debit_credit(): void
    {
        $csv = "Booking date;Details;Debit;Credit\n01.03.2026;Rent;850,00;\n05.03.2026;Refund;;12,30\n";
        $rows = app(CsvImporter::class)->preview($csv, $this->bank);

        $this->assertSame([['expense', 85000], ['income', 1230]], array_map(fn ($r) => [$r['type'], $r['amount']], $rows));
    }

    public function test_missing_columns_are_reported(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        app(CsvImporter::class)->preview("foo,bar\n1,2\n", $this->bank);
    }

    public function test_upload_preview_confirm_and_reimport_skips_duplicates(): void
    {
        $this->actingAs($this->user);
        $csv = "date,description,amount\n2026-03-01,Coffee,-3.50\n2026-03-01,Coffee,-3.50\n2026-03-02,Book,-12.00\n";

        $this->post(route('import.preview'), ['account_id' => $this->bank->id, 'file' => UploadedFile::fake()->createWithContent('bank.csv', $csv)])
            ->assertOk()->assertSee('duplicate');
        $this->post(route('import.confirm'))->assertRedirect();
        $this->assertSame(2, $this->user->transactions()->count());

        // Uploading the same statement again imports nothing new.
        $this->post(route('import.preview'), ['account_id' => $this->bank->id, 'file' => UploadedFile::fake()->createWithContent('bank.csv', $csv)])->assertOk();
        $this->post(route('import.confirm'))->assertRedirect();
        $this->assertSame(2, $this->user->transactions()->count());
        $this->assertSame(-1550, $this->bank->balance());
    }

    public function test_cannot_import_into_someone_elses_account(): void
    {
        $other = User::factory()->create();
        $this->actingAs($other)->post(route('import.preview'), [
            'account_id' => $this->bank->id,
            'file' => UploadedFile::fake()->createWithContent('bank.csv', "date,description,amount\n2026-03-01,x,-1\n"),
        ])->assertSessionHasErrors('account_id');
    }
}
