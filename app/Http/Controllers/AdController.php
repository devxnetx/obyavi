<?php

namespace App\Http\Controllers;

use App\Models\Ad;
use App\Models\Category;
use App\Models\City;
use App\Services\AdPublisher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdController extends Controller
{
    public function show(Ad $ad): View
    {
        abort_unless($ad->published_at, 404);

        $ad->load([
            'city',
            'user',
            'category.parent',
            'images',
            'values.attribute',
            'values.option',
        ]);

        if (auth()->check()) {
            $ad->loadExists([
                'favoritedBy as favorited' => fn ($favorites) => $favorites->whereKey(auth()->id()),
            ]);
        }

        if (auth()->id() !== $ad->user_id) {
            Ad::query()->whereKey($ad->id)->toBase()->increment('views_count');
            $ad->views_count++;
        }

        $ad->user->loadCount([
            'ads as published_ads_count' => fn ($query) => $query->published(),
        ]);

        $sellerAds = Ad::query()
            ->published()
            ->where('user_id', $ad->user_id)
            ->whereKeyNot($ad->id)
            ->withCard()
            ->latest('published_at')
            ->limit(4)
            ->get();

        return view('ads.show', [
            'ad' => $ad,
            'sellerAds' => $sellerAds,
        ]);
    }

    public function favorite(Request $request, Ad $ad): RedirectResponse
    {
        $user = $request->user();

        if ($user === null) {
            return redirect()->route('login');
        }

        abort_unless($ad->published_at, 404);

        $user->favorites()->toggle($ad->id);

        return back();
    }

    public function create(): View
    {
        $roots = Category::query()
            ->whereNull('parent_id')
            ->with([
                'children.fields.options',
                'children.parent.fields.options',
            ])
            ->orderBy('sort')
            ->get();

        return view('ads.create', [
            'roots' => $roots,
            'cities' => City::query()->orderBy('sort')->get(),
        ]);
    }

    public function store(Request $request, AdPublisher $publisher): RedirectResponse
    {
        $ad = $publisher->create($request->user(), $request->all());

        return redirect()->route('ads.show', $ad);
    }
}
