<?php

namespace App\Http\Controllers;

use App\Models\RecurringRule;
use App\Services\RecurringProcessor;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class RecurringController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        return view('recurring.index', [
            'rules' => $user->recurringRules()->with(['account', 'category'])->orderByDesc('active')->orderBy('next_date')->get(),
            'accounts' => $user->accounts()->where('archived', false)->orderBy('name')->get(),
            'categories' => $user->categories()->orderBy('name')->get()->groupBy('type'),
        ]);
    }

    public function store(Request $request, RecurringProcessor $processor)
    {
        $data = $this->validated($request);
        $request->user()->recurringRules()->create($data);
        $created = $processor->processDue($request->user());

        return back()->with('status', 'Recurring item added.'.($created ? " {$created} past occurrence(s) recorded." : ''));
    }

    public function update(Request $request, RecurringRule $recurring)
    {
        Gate::authorize('update', $recurring);
        $data = $this->validated($request);
        $data['anchor_day'] = null; // re-anchor on the (possibly new) next date
        $recurring->update($data);

        return back()->with('status', 'Recurring item saved.');
    }

    public function toggle(RecurringRule $recurring)
    {
        Gate::authorize('update', $recurring);
        $recurring->update(['active' => ! $recurring->active]);

        return back()->with('status', $recurring->active ? 'Resumed.' : 'Paused.');
    }

    public function destroy(RecurringRule $recurring)
    {
        Gate::authorize('delete', $recurring);
        $recurring->delete();

        return back()->with('status', 'Recurring item deleted. Past transactions were kept.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'account_id' => ['required', $this->owned($request, 'accounts')],
            'category_id' => ['nullable', $this->owned($request, 'categories')],
            'type' => ['required', 'in:income,expense'],
            'amount' => ['required', 'regex:/^[\d\s.,]+$/'],
            'description' => ['required', 'string', 'max:120'],
            'frequency' => ['required', 'in:'.implode(',', array_keys(RecurringRule::FREQUENCIES))],
            'interval' => ['required', 'integer', 'min:1', 'max:52'],
            'next_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:next_date'],
        ]);
        $data['amount'] = abs(Money::toCents($data['amount']));

        return $data;
    }
}
