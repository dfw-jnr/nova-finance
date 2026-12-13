<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TransactionController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $query = $user->transactions()->with(['category', 'account'])->latest('date')->latest('id');
        $filters = $request->only(['account', 'category', 'type', 'q', 'from', 'to']);
        $query
            ->when($filters['account'] ?? null, fn ($q, $v) => $q->where('account_id', $v))
            ->when($filters['category'] ?? null, fn ($q, $v) => $q->where('category_id', $v))
            ->when($filters['type'] ?? null, fn ($q, $v) => $v === 'transfer' ? $q->whereNotNull('transfer_id') : $q->where('type', $v))
            ->when($filters['q'] ?? null, fn ($q, $v) => $q->whereRaw("description LIKE ? ESCAPE '!'", ['%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $v).'%']))
            ->when($filters['from'] ?? null, fn ($q, $v) => $q->whereDate('date', '>=', $v))
            ->when($filters['to'] ?? null, fn ($q, $v) => $q->whereDate('date', '<=', $v));

        return view('transactions.index', [
            'transactions' => $query->paginate(25)->withQueryString(),
            'accounts' => $user->accounts()->orderBy('name')->get(),
            'categories' => $user->categories()->orderBy('name')->get(),
            'filters' => $filters,
        ]);
    }

    public function create(Request $request)
    {
        $tx = new Transaction([
            'type' => $request->query('type', 'expense'),
            'date' => $request->query('date', now()->toDateString()),
            'description' => $request->query('description', ''),
        ]);
        $tx->amount = $request->filled('amount') ? Money::toCents($request->query('amount')) : 0;

        return view('transactions.form', $this->formData($request, $tx));
    }

    public function store(Request $request)
    {
        $request->user()->transactions()->create($this->validated($request));

        return redirect()->route($request->input('_again') ? 'transactions.create' : 'transactions.index')
            ->with('status', 'Transaction saved.');
    }

    public function edit(Request $request, Transaction $transaction)
    {
        Gate::authorize('update', $transaction);
        abort_if($transaction->isTransfer(), 404, 'Transfers are edited by deleting and re-creating them.');

        return view('transactions.form', $this->formData($request, $transaction));
    }

    public function update(Request $request, Transaction $transaction)
    {
        Gate::authorize('update', $transaction);
        abort_if($transaction->isTransfer(), 404);
        $transaction->update($this->validated($request));

        return redirect()->route('transactions.index')->with('status', 'Transaction saved.');
    }

    public function destroy(Request $request, Transaction $transaction)
    {
        Gate::authorize('delete', $transaction);
        // Deleting one side of a transfer removes both sides, so balances stay consistent.
        $transaction->isTransfer()
            ? $request->user()->transactions()->where('transfer_id', $transaction->transfer_id)->delete()
            : $transaction->delete();

        return back()->with('status', 'Transaction deleted.');
    }

    public function createTransfer(Request $request)
    {
        return view('transactions.transfer', ['accounts' => $request->user()->accounts()->where('archived', false)->orderBy('name')->get()]);
    }

    public function storeTransfer(Request $request)
    {
        $data = $request->validate([
            'from_account_id' => ['required', $this->owned($request, 'accounts')],
            'to_account_id' => ['required', 'different:from_account_id', $this->owned($request, 'accounts')],
            'amount' => ['required', 'regex:/^[\d\s.,]+$/'],
            'date' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:160'],
        ]);
        $amount = abs(Money::toCents($data['amount']));
        abort_if($amount === 0, 422, 'Amount must be more than zero.');
        $id = (string) Str::uuid();
        $description = ($data['description'] ?? null) ?: 'Transfer';
        DB::transaction(function () use ($request, $data, $amount, $id, $description) {
            foreach ([['from_account_id', 'transfer_out'], ['to_account_id', 'transfer_in']] as [$key, $type]) {
                $request->user()->transactions()->create([
                    'account_id' => $data[$key], 'type' => $type, 'amount' => $amount,
                    'date' => $data['date'], 'description' => $description, 'transfer_id' => $id,
                ]);
            }
        });

        return redirect()->route('transactions.index')->with('status', 'Transfer recorded.');
    }

    public function export(Request $request)
    {
        $rows = $request->user()->transactions()->with(['account', 'category'])->orderBy('date')->orderBy('id')->cursor();
        $filename = 'nova-transactions-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['date', 'account', 'category', 'type', 'description', 'amount'], ',', '"', '');
            foreach ($rows as $t) {
                $desc = $t->description;
                if (preg_match('/^[=+\-@]/', $desc)) {
                    $desc = "'".$desc; // stop spreadsheet formula injection
                }
                fputcsv($out, [
                    $t->date->toDateString(), $t->account->name, $t->category?->name, $t->type,
                    $desc, Money::input($t->signedAmount()),
                ], ',', '"', '');
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    private function formData(Request $request, Transaction $tx): array
    {
        return [
            'transaction' => $tx,
            'accounts' => $request->user()->accounts()->where('archived', false)->orderBy('name')->get(),
            'categories' => $request->user()->categories()->orderBy('name')->get()->groupBy('type'),
        ];
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'account_id' => ['required', $this->owned($request, 'accounts')],
            'category_id' => ['nullable', $this->owned($request, 'categories')],
            'type' => ['required', 'in:income,expense'],
            'amount' => ['required', 'regex:/^[\d\s.,]+$/'],
            'date' => ['required', 'date'],
            'description' => ['required', 'string', 'max:160'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $data['amount'] = abs(Money::toCents($data['amount']));
        if ($data['amount'] === 0) {
            throw ValidationException::withMessages(['amount' => 'Amount must be more than zero.']);
        }

        return $data;
    }
}
