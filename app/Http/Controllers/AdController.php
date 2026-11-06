<?php

namespace App\Http\Controllers;

use App\Models\Ad;
use App\Models\Category;
use App\Models\City;
use App\Models\Conversation;
use App\Services\AdPublisher;
use App\Services\Conversations;
use App\Services\ViewHistory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdController extends Controller
{
    public function show(Request $request, Ad $ad, ViewHistory $history): View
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

        $history->record($request, $ad);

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

        $conversation = null;

        if (auth()->check() && auth()->id() !== $ad->user_id) {
            $conversation = Conversation::query()
                ->where('ad_id', $ad->id)
                ->where('buyer_id', auth()->id())
                ->first();
        }

        return view('ads.show', [
            'ad' => $ad,
            'sellerAds' => $sellerAds,
            'conversation' => $conversation,
        ]);
    }

    public function sold(Request $request, Ad $ad, Conversations $conversations): RedirectResponse
    {
        $conversations->markSold($request->user(), $ad);

        return back()->with('status', 'Обявата е маркирана като продадена. Разговорите по нея са затворени.');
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
