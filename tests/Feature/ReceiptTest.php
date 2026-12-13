<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\ReceiptParser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReceiptTest extends TestCase
{
    use RefreshDatabase;

    private const RECEIPT = <<<'TXT'
        SPAR Malta
        Triq il-Kbira, Mosta
        Tel 2141 0000
        12/11/2026 18:42
        Milk 1L            1.15
        Bread              2.10
        SUBTOTAL           3.25
        VAT 18%            0.14
        TOTAL EUR          3.39
        CASH               5.00
        CHANGE             1.61
        TXT;

    public function test_parser_finds_merchant_date_and_total(): void
    {
        $this->assertSame(
            ['merchant' => 'SPAR Malta', 'date' => '2026-11-12', 'total' => 339],
            app(ReceiptParser::class)->parse(self::RECEIPT),
        );
    }

    public function test_parser_falls_back_to_largest_amount_without_a_total_line(): void
    {
        $parsed = app(ReceiptParser::class)->parse("Corner Shop\nItem A 4.00\nItem B 6,50\n");
        $this->assertSame(650, $parsed['total']);
        $this->assertNull($parsed['date']);
    }

    public function test_parse_endpoint_returns_prefilled_link(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson(route('receipts.parse'), ['text' => self::RECEIPT])
            ->assertOk()
            ->assertJson(['merchant' => 'SPAR Malta', 'date' => '2026-11-12', 'total' => '3.39'])
            ->assertJsonPath('create_url', fn ($url) => str_contains($url, 'amount=3.39'));
    }
}
