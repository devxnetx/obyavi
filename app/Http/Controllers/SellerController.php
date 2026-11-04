<?php

namespace App\Http\Controllers;

use App\Models\Ad;
use App\Models\Category;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SellerController extends Controller
{
    public function show(Request $request, User $seller): View
    {
        $seller->load('city');
        $seller->loadCount([
            'ads as published_ads_count' => fn ($query) => $query->published(),
        ]);

        $sort = $request->string('sort')->toString();

        if (! in_array($sort, ['newest', 'price_asc', 'price_desc', 'year_desc', 'mileage_asc'], true)) {
            $sort = 'newest';
        }

        $viewMode = $request->string('view')->toString() === 'grid' ? 'grid' : 'list';
        $categoryId = $request->integer('category') ?: null;
        $adNumber = $request->integer('ad') ?: null;

        $categories = Category::query()
            ->with('parent')
            ->whereIn('id', Ad::query()->published()->where('user_id', $seller->id)->select('category_id'))
            ->get()
            ->sortBy(fn (Category $category) => sprintf('%05d-%05d', $category->parent?->sort ?? $category->sort, $category->sort))
            ->values();

        $ads = Ad::query()
            ->published()
            ->where('user_id', $seller->id)
            ->withCard()
            ->when($categoryId, fn ($query) => $query->where('category_id', $categoryId))
            ->when($adNumber, fn ($query) => $query->whereKey($adNumber))
            ->sortedBy($sort)
            ->paginate(12)
            ->withQueryString();

        return view('sellers.show', [
            'seller' => $seller,
            'ads' => $ads,
            'categories' => $categories,
            'sort' => $sort,
            'viewMode' => $viewMode,
            'categoryId' => $categoryId,
            'adNumber' => $adNumber,
        ]);
    }
}
