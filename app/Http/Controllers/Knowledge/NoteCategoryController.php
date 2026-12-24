<?php

namespace App\Http\Controllers\Knowledge;

use App\Http\Controllers\Controller;
use App\Http\Requests\Knowledge\StoreNoteCategoryRequest;
use App\Http\Requests\Knowledge\UpdateNoteCategoryRequest;
use App\Models\NoteCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NoteCategoryController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', NoteCategory::class);

        return view('knowledge.categories.index', [
            'categories' => $request->user()->noteCategories()->withCount('notes')->orderBy('name')->get(),
            'tags' => $request->user()->tags()->withCount('notes')->orderBy('name')->get(),
        ]);
    }

    public function store(StoreNoteCategoryRequest $request): RedirectResponse
    {
        $this->authorize('create', NoteCategory::class);

        $request->user()->noteCategories()->create($request->validated());

        return redirect()->route('knowledge.categories.index')->with('status', __('Category created.'));
    }

    public function update(UpdateNoteCategoryRequest $request, NoteCategory $category): RedirectResponse
    {
        $this->authorize('update', $category);

        $category->update($request->validated());

        return redirect()->route('knowledge.categories.index')->with('status', __('Category updated.'));
    }

    public function destroy(NoteCategory $category): RedirectResponse
    {
        $this->authorize('delete', $category);

        $category->delete();

        return redirect()->route('knowledge.categories.index')
            ->with('status', __('Category deleted. Its notes are now uncategorized.'));
    }
}
