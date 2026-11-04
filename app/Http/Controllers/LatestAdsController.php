<?php

namespace App\Http\Controllers;

use App\Models\Ad;
use Illuminate\View\View;

class LatestAdsController extends Controller
{
    public function __invoke(): View
    {
        return view('ads.latest', [
            'ads' => Ad::query()
                ->published()
                ->withCard()
                ->latest('published_at')
                ->latest('id')
                ->paginate(12),
        ]);
    }
}
