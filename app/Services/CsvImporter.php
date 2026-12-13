<?php

namespace App\Services;

use App\Models\Account;
use App\Support\Money;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * Reads bank CSV exports and flags duplicates before anything is saved.
 *
 * Supported layouts (column names are matched case-insensitively):
 *  - date, description, amount            (negative amount = expense)
 *  - date, description, debit, credit     (separate money-out / money-in columns)
 * Semicolon and comma delimiters are both detected.
 */
class CsvImporter
{
    private const ALIASES = [
        'date' => ['date', 'transaction date', 'booking date', 'posted', 'value date'],
        'description' => ['description', 'details', 'narrative', 'payee', 'merchant', 'memo', 'reference'],
        'amount' => ['amount', 'value', 'sum'],
        'debit' => ['debit', 'money out', 'withdrawal', 'paid out'],
        'credit' => ['credit', 'money in', 'deposit', 'paid in'],
    ];

    /**
     * @return list<array{line:int, date:?string, description:string, amount:int, type:string, hash:?string, status:string, error:?string}>
     */
    public function preview(string $csv, Account $account): array
    {
        $lines = preg_split('/\r\n|\n|\r/', trim($csv)) ?: [];
        if (count($lines) < 2) {
            throw new \InvalidArgumentException('The file needs a header row and at least one transaction.');
        }
        $delimiter = substr_count($lines[0], ';') > substr_count($lines[0], ',') ? ';' : ',';
        $header = array_map(fn ($h) => strtolower(trim($h, " \t\"\u{FEFF}")), str_getcsv($lines[0], $delimiter, '"', ''));
        $columns = $this->mapColumns($header);
        if (! isset($columns['date'], $columns['description']) || (! isset($columns['amount']) && ! isset($columns['debit'], $columns['credit']))) {
            throw new \InvalidArgumentException('Could not find date, description and amount (or debit/credit) columns.');
        }

        $existing = $account->transactions()->whereNotNull('import_hash')->pluck('import_hash')->flip();
        $seen = [];
        $rows = [];
        foreach (array_slice($lines, 1) as $i => $line) {
            if (trim($line) === '') {
                continue;
            }
            $cells = str_getcsv($line, $delimiter, '"', '');
            $row = ['line' => $i + 2, 'date' => null, 'description' => '', 'amount' => 0, 'type' => 'expense', 'hash' => null, 'status' => 'new', 'error' => null];
            try {
                $row['date'] = $this->parseDate($cells[$columns['date']] ?? '');
                $row['description'] = mb_substr(trim($cells[$columns['description']] ?? ''), 0, 160) ?: 'Imported';
                $signed = isset($columns['amount'])
                    ? Money::toCents($cells[$columns['amount']] ?? '')
                    : $this->debitCredit($cells[$columns['credit']] ?? '', $cells[$columns['debit']] ?? '');
                $row['type'] = $signed >= 0 ? 'income' : 'expense';
                $row['amount'] = abs($signed);
                if ($row['amount'] === 0) {
                    throw new \InvalidArgumentException('Amount is zero');
                }
                $row['hash'] = sha1(implode('|', [$account->id, $row['date'], $signed, mb_strtolower(preg_replace('/\s+/', ' ', $row['description']))]));
                if (isset($existing[$row['hash']]) || isset($seen[$row['hash']])) {
                    $row['status'] = 'duplicate';
                }
                $seen[$row['hash']] = true;
            } catch (Throwable $e) {
                $row['status'] = 'invalid';
                $row['error'] = $e->getMessage();
            }
            $rows[] = $row;
        }

        return $rows;
    }

    /** Save the "new" rows. Returns how many were imported. */
    public function import(array $rows, Account $account, ?int $categoryIncome = null, ?int $categoryExpense = null): int
    {
        $count = 0;
        foreach ($rows as $row) {
            if ($row['status'] !== 'new') {
                continue;
            }
            $account->user->transactions()->firstOrCreate(
                ['account_id' => $account->id, 'import_hash' => $row['hash']],
                [
                    'type' => $row['type'],
                    'amount' => $row['amount'],
                    'date' => $row['date'],
                    'description' => $row['description'],
                    'category_id' => $row['type'] === 'income' ? $categoryIncome : $categoryExpense,
                ],
            )->wasRecentlyCreated && $count++;
        }

        return $count;
    }

    private function mapColumns(array $header): array
    {
        $map = [];
        foreach (self::ALIASES as $key => $names) {
            foreach ($header as $index => $name) {
                if (in_array($name, $names, true)) {
                    $map[$key] = $index;
                    break;
                }
            }
        }

        return $map;
    }

    private function debitCredit(string $credit, string $debit): int
    {
        $in = trim($credit) === '' ? 0 : abs(Money::toCents($credit));
        $out = trim($debit) === '' ? 0 : abs(Money::toCents($debit));

        return $in - $out;
    }

    private function parseDate(string $value): string
    {
        $value = trim($value);
        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'd.m.Y', 'Y/m/d', 'd/m/y', 'm/d/Y'] as $format) {
            $date = \DateTime::createFromFormat('!'.$format, $value);
            if ($date && $date->format($format) === $value) {
                return Carbon::instance($date)->toDateString();
            }
        }
        throw new \InvalidArgumentException("Unrecognised date: {$value}");
    }
}
