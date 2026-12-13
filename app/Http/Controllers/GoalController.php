<?php

namespace App\Http\Controllers;

use App\Models\SavingsGoal;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class GoalController extends Controller
{
    public function index(Request $request)
    {
        return view('goals.index', [
            'goals' => $request->user()->goals()->orderByRaw('target_date IS NULL')->orderBy('target_date')->get(),
            'accounts' => $request->user()->accounts()->where('archived', false)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $request->user()->goals()->create($this->validated($request));

        return back()->with('status', 'Goal created.');
    }

    public function update(Request $request, SavingsGoal $goal)
    {
        Gate::authorize('update', $goal);
        $goal->update($this->validated($request));

        return back()->with('status', 'Goal saved.');
    }

    public function destroy(SavingsGoal $goal)
    {
        Gate::authorize('delete', $goal);
        $goal->delete();

        return back()->with('status', 'Goal deleted.');
    }

    /** Move money towards a goal: recorded as an outflow from the chosen account. */
    public function contribute(Request $request, SavingsGoal $goal)
    {
        Gate::authorize('update', $goal);
        $data = $request->validate([
            'account_id' => ['required', $this->owned($request, 'accounts')],
            'amount' => ['required', 'regex:/^[\d\s.,]+$/'],
        ]);
        $amount = abs(Money::toCents($data['amount']));
        DB::transaction(function () use ($request, $goal, $data, $amount) {
            $request->user()->transactions()->create([
                'account_id' => $data['account_id'], 'type' => 'transfer_out', 'amount' => $amount,
                'date' => now()->toDateString(), 'description' => "Saved towards {$goal->name}",
            ]);
            $goal->increment('saved_amount', $amount);
        });

        return back()->with('status', 'Nice! '.Money::format($amount, $request->user()->currency)." added to {$goal->name}.");
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'target_amount' => ['required', 'regex:/^[\d\s.,]+$/'],
            'target_date' => ['nullable', 'date', 'after:today'],
        ]);
        $data['target_amount'] = abs(Money::toCents($data['target_amount']));

        return $data;
    }
}
