<?php

namespace App\Services;

use App\Support\Money;
use Illuminate\Support\Carbon;

/**
 * Extracts merchant, date and total from OCR text of a receipt.
 * The OCR itself runs in the browser (Tesseract.js); this keeps the parsing testable.
 */
class ReceiptParser
{
    private const TOTAL_WORDS = '/\b(grand\s*total|total\s*due|amount\s*due|total|balance\s*due|to\s*pay|totale|summe)\b/i';

    private const SKIP_TOTAL = '/\b(sub\s*-?\s*total|vat|tax|change|cash|tip|discount|savings?)\b/i';

    private const AMOUNT = '/-?\d{1,3}(?:[ ,.]\d{3})*[.,]\d{2}\b|-?\d+[.,]\d{2}\b/';

    /** @return array{merchant: ?string, date: ?string, total: ?int} */
    public function parse(string $text): array
    {
        $lines = array_values(array_filter(array_map('trim', preg_split('/\R/', $text) ?: []), fn ($l) => $l !== ''));

        return [
            'merchant' => $this->merchant($lines),
            'date' => $this->date($text),
            'total' => $this->total($lines),
        ];
    }

    private function merchant(array $lines): ?string
    {
        foreach (array_slice($lines, 0, 5) as $line) {
            // First line with real letters that is not an address, phone or date.
            if (preg_match('/[a-z]{3,}/i', $line) && ! preg_match('/\b(tel|phone|www|vat|receipt|invoice|street|st\.|road|\d{4,})\b/i', $line)) {
                return mb_substr(preg_replace('/[^\p{L}\p{N} &\'\-.]/u', '', $line), 0, 60) ?: null;
            }
        }

        return null;
    }

    private function date(string $text): ?string
    {
        $patterns = [
            '/\b(\d{4})-(\d{2})-(\d{2})\b/' => fn ($m) => [$m[1], $m[2], $m[3]],
            '/\b(\d{1,2})[\/.\-](\d{1,2})[\/.\-](\d{4})\b/' => fn ($m) => [$m[3], $m[2], $m[1]],
            '/\b(\d{1,2})[\/.\-](\d{1,2})[\/.\-](\d{2})\b/' => fn ($m) => ['20'.$m[3], $m[2], $m[1]],
        ];
        foreach ($patterns as $regex => $toParts) {
            if (preg_match($regex, $text, $m)) {
                [$y, $mo, $d] = $toParts($m);
                if (checkdate((int) $mo, (int) $d, (int) $y)) {
                    return Carbon::create((int) $y, (int) $mo, (int) $d)->toDateString();
                }
            }
        }

        return null;
    }

    private function total(array $lines): ?int
    {
        // 1) An amount on a line that says TOTAL (but not SUBTOTAL/VAT/CHANGE), last one wins.
        $candidate = null;
        foreach ($lines as $i => $line) {
            if (preg_match(self::TOTAL_WORDS, $line) && ! preg_match(self::SKIP_TOTAL, $line)) {
                $amounts = $this->amounts($line);
                if (! $amounts && isset($lines[$i + 1])) {
                    $amounts = $this->amounts($lines[$i + 1]); // amount printed on the next line
                }
                if ($amounts) {
                    $candidate = end($amounts);
                }
            }
        }
        if ($candidate !== null) {
            return $candidate;
        }
        // 2) Otherwise the largest amount on the receipt.
        $all = array_merge(...array_map(fn ($l) => preg_match(self::SKIP_TOTAL, $l) ? [] : $this->amounts($l), $lines ?: ['']));

        return $all ? max($all) : null;
    }

    /** @return list<int> */
    private function amounts(string $line): array
    {
        preg_match_all(self::AMOUNT, $line, $m);

        return array_values(array_filter(array_map(fn ($a) => abs(Money::toCents(str_replace(' ', '', $a))), $m[0])));
    }
}
