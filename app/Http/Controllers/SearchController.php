<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Services\CatalogSearch;
use App\Services\CategoryListing;
use App\Services\SearchHistoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function __invoke(Request $request, SearchHistoryService $history, CatalogSearch $search, CategoryListing $listing): View
    {
        $term = trim($request->string('q')->toString());
        $cityId = $request->integer('city') ?: null;
        $cities = City::query()->orderBy('sort')->get();
        $city = $cityId ? $cities->firstWhere('id', $cityId) : null;

        $presented = $listing->presentSearch($search->ads($term, null), $request->query(), $city?->id);

        $history->recordRequest($request, implode(' · ', array_filter([
            $term !== '' ? $term : null,
            $city?->name,
        ])));

        return view('search', [
            'cities' => $cities,
            'term' => $term,
            'cityId' => $city?->id,
            ...$presented,
        ]);
    }

    public function suggest(Request $request, CatalogSearch $search): JsonResponse
    {
        $cityId = $request->integer('city') ?: null;

        return response()->json($search->suggest($request->string('q')->toString(), $cityId));
    }
}
