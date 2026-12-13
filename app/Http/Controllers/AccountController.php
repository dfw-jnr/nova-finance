<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AccountController extends Controller
{
    public function index(Request $request)
    {
        $accounts = $request->user()->accounts()->orderBy('archived')->orderBy('name')->get();

        return view('accounts.index', ['accounts' => $accounts]);
    }

    public function create()
    {
        return view('accounts.form', ['account' => new Account(['type' => 'bank'])]);
    }

    public function store(Request $request)
    {
        $request->user()->accounts()->create($this->validated($request));

        return redirect()->route('accounts.index')->with('status', 'Account added.');
    }

    public function edit(Account $account)
    {
        Gate::authorize('update', $account);

        return view('accounts.form', ['account' => $account]);
    }

    public function update(Request $request, Account $account)
    {
        Gate::authorize('update', $account);
        $account->update($this->validated($request));

        return redirect()->route('accounts.index')->with('status', 'Account saved.');
    }

    public function destroy(Account $account)
    {
        Gate::authorize('delete', $account);
        if ($account->transactions()->exists()) {
            $account->update(['archived' => true]);

            return back()->with('status', 'Account has transactions, so it was archived instead of deleted.');
        }
        $account->delete();

        return back()->with('status', 'Account deleted.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'type' => ['required', 'in:'.implode(',', array_keys(Account::TYPES))],
            'opening_balance' => ['required', 'regex:/^-?[\d\s.,]+$/'],
            'archived' => ['sometimes', 'boolean'],
        ]);
        $data['opening_balance'] = Money::toCents($data['opening_balance']);
        $data['archived'] = $request->boolean('archived');

        return $data;
    }
}
