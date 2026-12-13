<?php

namespace App\Support;

use InvalidArgumentException;

/** Money helpers. Amounts are integer cents everywhere inside the app. */
final class Money
{
    /**
     * Parse user input such as "12.34", "12,34", "1,234.50", "1.234,50", "€ 5" or "-5" into cents.
     * A single separator followed by exactly three digits is read as a thousands separator ("1,234").
     */
    public static function toCents(string|int|float $value): int
    {
        if (is_int($value)) {
            return $value * 100;
        }
        if (is_float($value)) {
            return (int) round($value * 100);
        }
        $s = preg_replace('/[^\d,.\-]/', '', trim($value)) ?? '';
        if (! preg_match('/\d/', $s)) {
            throw new InvalidArgumentException("Not an amount: {$value}");
        }
        $negative = str_starts_with($s, '-') || str_starts_with(trim($value), '(');
        $s = str_replace('-', '', $s);

        $lastComma = strrpos($s, ',');
        $lastDot = strrpos($s, '.');
        if ($lastComma !== false && $lastDot !== false) {
            $decimal = $lastComma > $lastDot ? ',' : '.';
        } elseif ($lastComma !== false || $lastDot !== false) {
            $sep = $lastComma !== false ? ',' : '.';
            $pos = (int) max($lastComma, $lastDot);
            $single = substr_count($s, $sep) === 1;
            $decimal = $single && strlen($s) - $pos - 1 !== 3 ? $sep : null;
        } else {
            $decimal = null;
        }

        if ($decimal === null) {
            $number = str_replace([',', '.'], '', $s);
        } else {
            $pos = strrpos($s, $decimal);
            $number = str_replace([',', '.'], '', substr($s, 0, $pos)).'.'.substr($s, $pos + 1);
        }
        $cents = (int) round(((float) $number) * 100);

        return $negative ? -$cents : $cents;
    }

    public static function format(int $cents, string $currency = 'EUR'): string
    {
        $symbol = ['EUR' => '€', 'USD' => '$', 'GBP' => '£', 'GHS' => '₵'][$currency] ?? $currency.' ';
        $sign = $cents < 0 ? '-' : '';

        return $sign.$symbol.number_format(abs($cents) / 100, 2);
    }

    /** Cents to a plain decimal string for form inputs ("1234.50"). */
    public static function input(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }
}
