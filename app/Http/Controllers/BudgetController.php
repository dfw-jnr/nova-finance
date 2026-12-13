<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use App\Services\FinanceSummary;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class BudgetController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        return view('budgets.index', [
            'progress' => (new FinanceSummary($user))->budgetProgress(),
            'categories' => $user->categories()->where('type', 'expense')->whereDoesntHave('budget')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'category_id' => ['required', $this->owned($request, 'categories')],
            'amount' => ['required', 'regex:/^[\d\s.,]+$/'],
        ]);
        $request->user()->budgets()->updateOrCreate(
            ['category_id' => $data['category_id']],
            ['amount' => abs(Money::toCents($data['amount']))],
        );

        return back()->with('status', 'Budget saved.');
    }

    public function destroy(Budget $budget)
    {
        Gate::authorize('delete', $budget);
        $budget->delete();

        return back()->with('status', 'Budget removed.');
    }
}
