<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Services\CsvImporter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ImportController extends Controller
{
    public function show(Request $request)
    {
        return view('import.index', ['accounts' => $request->user()->accounts()->where('archived', false)->orderBy('name')->get()]);
    }

    public function preview(Request $request, CsvImporter $importer)
    {
        $data = $request->validate([
            'account_id' => ['required', $this->owned($request, 'accounts')],
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ]);
        $account = Account::findOrFail($data['account_id']);
        try {
            $rows = $importer->preview($request->file('file')->get(), $account);
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }
        $request->session()->put('import', ['account_id' => $account->id, 'rows' => $rows]);

        return view('import.preview', [
            'account' => $account,
            'rows' => $rows,
            'counts' => array_count_values(array_column($rows, 'status')) + ['new' => 0, 'duplicate' => 0, 'invalid' => 0],
            'categories' => $request->user()->categories()->orderBy('name')->get()->groupBy('type'),
        ]);
    }

    public function confirm(Request $request, CsvImporter $importer)
    {
        $pending = $request->session()->pull('import');
        abort_unless($pending, 410, 'Nothing to import. Upload the file again.');
        $account = Account::findOrFail($pending['account_id']);
        Gate::authorize('update', $account);
        $data = $request->validate([
            'income_category_id' => ['nullable', $this->owned($request, 'categories')],
            'expense_category_id' => ['nullable', $this->owned($request, 'categories')],
        ]);
        // Re-check duplicates at save time in case something changed since the preview.
        $count = $importer->import($pending['rows'], $account, $data['income_category_id'] ?? null, $data['expense_category_id'] ?? null);

        return redirect()->route('transactions.index', ['account' => $account->id])->with('status', "Imported {$count} transactions.");
    }
}
