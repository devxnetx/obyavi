<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Services\CategoryListing;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        $categories = Category::query()->whereNull('parent_id')->with('children')->orderBy('sort')->get();
        Category::assignPublishedCounts($categories);

        return view('categories.index', [
            'categories' => $categories,
        ]);
    }

    public function show(Request $request, Category $category, CategoryListing $listing): View
    {
        $category->load(['children', 'parent.children']);
        Category::assignPublishedCounts($category->children, $category->parent?->children ?? []);

        return view('categories.show', [
            'category' => $category,
            ...$listing->present($category, $request->query()),
        ]);
    }
}
