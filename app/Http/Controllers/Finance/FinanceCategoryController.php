<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\StoreFinanceCategoryRequest;
use App\Http\Requests\Finance\UpdateFinanceCategoryRequest;
use App\Models\FinanceCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FinanceCategoryController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', FinanceCategory::class);

        $categories = $request->user()->financeCategories()
            ->withCount('transactions')
            ->orderBy('type')
            ->orderBy('name')
            ->get();

        return view('finance.categories.index', [
            'categories' => $categories,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', FinanceCategory::class);

        return view('finance.categories.create', [
            'category' => new FinanceCategory,
        ]);
    }

    public function store(StoreFinanceCategoryRequest $request): RedirectResponse
    {
        $this->authorize('create', FinanceCategory::class);

        $request->user()->financeCategories()->create($request->validated());

        return redirect()->route('finance.categories.index')->with('status', __('Category created.'));
    }

    public function edit(FinanceCategory $category): View
    {
        $this->authorize('update', $category);

        return view('finance.categories.edit', [
            'category' => $category,
        ]);
    }

    public function update(UpdateFinanceCategoryRequest $request, FinanceCategory $category): RedirectResponse
    {
        $this->authorize('update', $category);

        $category->update($request->validated());

        return redirect()->route('finance.categories.index')->with('status', __('Category updated.'));
    }

    public function destroy(FinanceCategory $category): RedirectResponse
    {
        $this->authorize('delete', $category);

        $category->delete();

        return redirect()->route('finance.categories.index')
            ->with('status', __('Category deleted. Related transactions and budgets are now uncategorized.'));
    }
}
