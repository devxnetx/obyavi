<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Services\CategoryListing;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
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
