<?php

namespace App\Http\Controllers;

use App\Services\ViewHistory;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ViewHistoryController extends Controller
{
    public function __invoke(Request $request, ViewHistory $history): View
    {
        return view('ads.history', [
            'ads' => $history->ads($request),
        ]);
    }
}
