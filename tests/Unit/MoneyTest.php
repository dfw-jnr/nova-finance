<?php

namespace Tests\Unit;

use App\Support\Money;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public static function inputs(): array
    {
        return [
            ['12.34', 1234], ['12,34', 1234], ['1,234.50', 123450], ['1.234,50', 123450],
            ['1,234', 123400], ['1 234,56', 123456], ['(4.20)', -420], ['-7', -700], ['0.5', 50], ['€ 9.99', 999],
        ];
    }

    #[DataProvider('inputs')]
    public function test_to_cents(string $input, int $expected): void
    {
        $this->assertSame($expected, Money::toCents($input));
    }

    public function test_format_and_input(): void
    {
        $this->assertSame('€1,234.50', Money::format(123450));
        $this->assertSame('-€4.20', Money::format(-420));
        $this->assertSame('1234.50', Money::input(123450));
    }
}
