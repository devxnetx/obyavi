<?php

namespace App\Http\Controllers;

use App\Models\Ad;
use App\Models\Category;
use App\Models\City;
use App\Services\ViewHistory;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(Request $request, ViewHistory $history): View
    {
        $categories = Category::query()->whereNull('parent_id')->with('children')->orderBy('sort')->get();
        Category::assignPublishedCounts($categories);
        $cities = City::query()->orderBy('sort')->get();
        $counts = City::publishedCounts();

        return view('home', [
            'categories' => $categories,
            'cities' => $cities,
            'mapCounts' => $cities->mapWithKeys(fn (City $city) => [$city->slug => (int) ($counts[$city->id] ?? 0)]),
            'viewedAds' => $history->ads($request, ViewHistory::PREVIEW),
            'latestAds' => Ad::query()
                ->published()
                ->latest('published_at')
                ->latest('id')
                ->limit(4)
                ->get(),
        ]);
    }
}
