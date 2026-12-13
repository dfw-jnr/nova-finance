<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
        return view('categories.index', [
            'categories' => $request->user()->categories()->withCount('transactions')->orderBy('type')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $request->user()->categories()->create($this->validated($request));

        return back()->with('status', 'Category added.');
    }

    public function update(Request $request, Category $category)
    {
        Gate::authorize('update', $category);
        $category->update($this->validated($request, $category));

        return back()->with('status', 'Category saved.');
    }

    public function destroy(Category $category)
    {
        Gate::authorize('delete', $category);
        $category->delete(); // transactions keep existing, uncategorised

        return back()->with('status', 'Category deleted.');
    }

    private function validated(Request $request, ?Category $category = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:60', Rule::unique('categories')
                ->where('user_id', $request->user()->id)->where('type', $request->input('type'))->ignore($category)],
            'type' => ['required', 'in:income,expense'],
            'color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]);
    }
}
