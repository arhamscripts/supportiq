<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveCategoryRequest;
use App\Models\Category;
use App\Services\CategoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Categories (PRD §10 page 15): inline create, rename and delete.
 */
class CategoryController extends Controller
{
    public function __construct(private CategoryService $categories) {}

    public function index(): Response
    {
        $this->authorize('create', Category::class);

        return Inertia::render('Admin/Categories/Index', [
            'categories' => $this->categories->listWithUsage()->map(fn (Category $category) => [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
                'description' => $category->description,
                'tickets_count' => $category->tickets_count,
                'articles_count' => $category->articles_count,
            ]),
        ]);
    }

    public function store(SaveCategoryRequest $request): RedirectResponse
    {
        $category = $this->categories->create($request->categoryData());

        return back()->with('success', "Category {$category->name} added.");
    }

    public function update(SaveCategoryRequest $request, Category $category): RedirectResponse
    {
        $this->categories->update($category, $request->categoryData());

        return back()->with('success', 'Category saved.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        $this->authorize('delete', $category);

        try {
            $this->categories->delete($category);
        } catch (ValidationException $e) {
            return back()->with('error', $e->validator->errors()->first());
        }

        return back()->with('success', "Category {$category->name} deleted.");
    }
}
