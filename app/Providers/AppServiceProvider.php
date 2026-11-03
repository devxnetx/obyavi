<?php

namespace App\Providers;

use App\Models\Category;
use Carbon\Carbon;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Carbon::setLocale(config('app.locale'));
        Paginator::defaultView('pagination.default');

        View::composer('components.footer', function ($view): void {
            $view->with(
                'footerCategories',
                Category::query()->whereNull('parent_id')->orderBy('sort')->get(),
            );
        });
    }
}
