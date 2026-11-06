<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\City;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CityController extends Controller
{
    public function index(Request $request): View
    {
        $category = $this->categoryFrom($request->query('category'));
        $cities = City::query()->orderBy('sort')->get();

        $counts = City::publishedCounts($category);

        return view('cities.index', [
            'cities' => $cities,
            'counts' => $counts,
            'mapCounts' => $cities->mapWithKeys(fn (City $city) => [$city->slug => (int) ($counts[$city->id] ?? 0)]),
            'category' => $category,
            'cityLink' => function (string $slug) use ($category, $cities) {
                $city = $cities->firstWhere('slug', $slug);

                if ($category && $city) {
                    return route('categories.show', ['category' => $category, 'cities' => [$city->id]]);
                }

                return route('cities.show', $slug);
            },
        ]);
    }

    public function show(City $city): View
    {
        $categories = Category::query()->whereNull('parent_id')->with('children')->orderBy('sort')->get();
        Category::assignPublishedCountsInCity($city->id, $categories, $categories->flatMap->children);

        return view('cities.categories', [
            'city' => $city,
            'categories' => $categories,
        ]);
    }

    private function categoryFrom(mixed $slug): ?Category
    {
        if (! is_string($slug) || $slug === '') {
            return null;
        }

        return Category::query()->where('slug', $slug)->first();
    }
}
