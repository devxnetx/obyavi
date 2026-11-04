<?php

namespace App\Http\Controllers;

use App\Models\SearchHistory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchHistoryController extends Controller
{
    public function index(Request $request): View
    {
        return view('account.searches', [
            'searches' => $request->user()
                ->searchHistories()
                ->orderByDesc('searched_at')
                ->orderByDesc('id')
                ->get(),
        ]);
    }

    public function destroy(SearchHistory $searchHistory): RedirectResponse
    {
        $searchHistory->delete();

        return redirect()->route('searches.index')->with('status', 'Търсенето е изтрито.');
    }

    public function destroyAll(Request $request): RedirectResponse
    {
        $request->user()->searchHistories()->delete();

        return redirect()->route('searches.index')->with('status', 'Историята е изчистена.');
    }
}
