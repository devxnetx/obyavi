<?php

namespace App\Http\Controllers;

use App\Models\Ad;
use App\Services\SavedAds;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SavedAdsController extends Controller
{
    public function favorites(Request $request, SavedAds $saved): View
    {
        $ids = $saved->favoriteIds($request);

        return view('saved.favorites', [
            'ads' => $saved->ads($ids),
            'compareIds' => $saved->compareIds($request),
        ]);
    }

    public function favorite(Request $request, Ad $ad, SavedAds $saved): JsonResponse|RedirectResponse
    {
        abort_unless($ad->published_at, 404);

        $favorited = $saved->toggleFavorite($request, $ad);

        if ($request->expectsJson()) {
            return response()->json([
                'favorited' => $favorited,
                'count' => count($saved->favoriteIds($request)),
            ]);
        }

        return back();
    }

    public function compare(Request $request, SavedAds $saved): View
    {
        $ads = $saved->ads($saved->compareIds($request));

        return view('saved.compare', [
            'ads' => $ads,
            'rows' => $saved->compareRows($ads),
        ]);
    }

    public function toggleCompare(Request $request, Ad $ad, SavedAds $saved): JsonResponse|RedirectResponse
    {
        abort_unless($ad->published_at, 404);

        $result = $saved->toggleCompare($request, $ad);

        if ($request->expectsJson()) {
            return response()->json([
                'compared' => $result['compared'],
                'count' => count($saved->compareIds($request)),
                'message' => $result['message'],
            ]);
        }

        return back();
    }

    public function clearCompare(Request $request, SavedAds $saved): JsonResponse|RedirectResponse
    {
        $saved->clearCompare($request);

        if ($request->expectsJson()) {
            return response()->json([
                'compared' => false,
                'count' => 0,
                'message' => null,
            ]);
        }

        return back();
    }
}
