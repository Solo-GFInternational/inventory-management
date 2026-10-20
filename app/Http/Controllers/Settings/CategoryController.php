<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        return view('settings.categories.index', [
            'categories' => Category::query()
                ->withCount(['assets' => fn ($query) => $query->active()])
                ->orderByDesc('active_yn')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        $category = Category::create($request->validated());

        return redirect()->route('settings.categories.index')->with('status', "{$category->name} was added.");
    }

    public function update(UpdateCategoryRequest $request, Category $category): RedirectResponse
    {
        $category->update($request->validated());

        return redirect()->route('settings.categories.index')->with('status', "{$category->name} was updated.");
    }

    /**
     * Deactivate the category: it is no longer offered for new items, but existing items keep it.
     */
    public function destroy(Category $category): RedirectResponse
    {
        $category->deactivate();

        return redirect()->route('settings.categories.index')->with('status', "{$category->name} was deactivated.");
    }
}
