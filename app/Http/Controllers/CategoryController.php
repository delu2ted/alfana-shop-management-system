<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Models\Category;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
        $query = Category::withCount('products');

        // Search categories
        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Filter by status
        if ($request->filled('status')) {
            $query->where('is_active', $request->status === 'active');
        }

        $categories = $query
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $totalCategories = Category::count();

        $activeCategories = Category::where('is_active', true)->count();

        $inactiveCategories = Category::where('is_active', false)->count();

        return view('categories.index', compact(
            'categories',
            'totalCategories',
            'activeCategories',
            'inactiveCategories'
        ));
    }

    public function create()
    {
        return view('categories.create');
    }

    public function store(StoreCategoryRequest $request)
    {
        $category = Category::create([
            'name' => $request->name,
            'description' => $request->description,
            'is_active' => true,
        ]);

        ActivityLogger::log(
            'category_created',
            "Created category: {$category->name}",
            $category
        );

        return redirect()
            ->route('categories.index')
            ->with('success', 'Category created successfully.');
    }

    public function edit(Category $category)
    {
        return view('categories.edit', compact('category'));
    }

    public function update(
        UpdateCategoryRequest $request,
        Category $category
    ) {
        $oldValues = $category->only([
            'name',
            'description',
        ]);

        $category->update([
            'name' => $request->name,
            'description' => $request->description,
        ]);

        ActivityLogger::log(
            'category_updated',
            "Updated category: {$category->name}",
            $category,
            [
                'old_values' => $oldValues,
                'new_values' => $category->only([
                    'name',
                    'description',
                ]),
            ]
        );

        return redirect()
            ->route('categories.index')
            ->with('success', 'Category updated successfully.');
    }

    public function destroy(Category $category)
    {
        $category->update([
            'is_active' => false,
        ]);

        ActivityLogger::log(
            'category_deactivated',
            "Deactivated category: {$category->name}",
            $category
        );

        return redirect()
            ->route('categories.index')
            ->with('success', 'Category deactivated successfully.');
    }
}