<?php

namespace App\Http\Controllers;

use App\Models\Ad;
use App\Models\City;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function __invoke(Request $request): View
    {
        $term = trim($request->string('q')->toString());
        $cityId = $request->integer('city') ?: null;

        $ads = Ad::query()
            ->published()
            ->withCard()
            ->when($cityId, fn ($query) => $query->where('city_id', $cityId))
            ->when($term !== '', function ($query) use ($term) {
                $like = '%'.$term.'%';
                $query->where(function ($inner) use ($like) {
                    $inner->where('title', 'like', $like)->orWhere('description', 'like', $like);
                });
            })
            ->latest('published_at')
            ->paginate(12)
            ->withQueryString();

        return view('search', [
            'ads' => $ads,
            'cities' => City::query()->orderBy('sort')->get(),
            'term' => $term,
            'cityId' => $cityId,
        ]);
    }
}
