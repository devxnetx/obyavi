<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Services\CatalogSearch;
use App\Services\SearchHistoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function __invoke(Request $request, SearchHistoryService $history, CatalogSearch $search): View
    {
        $term = trim($request->string('q')->toString());
        $cityId = $request->integer('city') ?: null;
        $cities = City::query()->orderBy('sort')->get();
        $city = $cityId ? $cities->firstWhere('id', $cityId) : null;

        $ads = $search->ads($term, $city?->id)
            ->paginate(12)
            ->withQueryString();

        $history->recordRequest($request, implode(' · ', array_filter([
            $term !== '' ? $term : null,
            $city?->name,
        ])));

        return view('search', [
            'ads' => $ads,
            'cities' => $cities,
            'term' => $term,
            'cityId' => $city?->id,
        ]);
    }

    public function suggest(Request $request, CatalogSearch $search): JsonResponse
    {
        $cityId = $request->integer('city') ?: null;

        return response()->json($search->suggest($request->string('q')->toString(), $cityId));
    }
}
