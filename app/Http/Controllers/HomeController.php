<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\City;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $categories = Category::query()->whereNull('parent_id')->with('children')->orderBy('sort')->get();
        Category::assignPublishedCounts($categories);

        return view('home', [
            'categories' => $categories,
            'cities' => City::query()->orderBy('sort')->get(),
        ]);
    }
}
