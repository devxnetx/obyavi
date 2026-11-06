<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\User;
use App\Services\Conversations;
use App\Services\SavedAds;
use App\Services\ViewHistory;
use Carbon\Carbon;
use Illuminate\Auth\Events\Login;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use SocialiteProviders\Apple\Provider;
use SocialiteProviders\Manager\SocialiteWasCalled;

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

        View::composer(['layouts.app', 'components.favorite-button'], function ($view): void {
            $saved = app(SavedAds::class);
            $request = request();
            $view->with('favoriteIds', $saved->favoriteIds($request));
            $view->with('compareIds', $saved->compareIds($request));
        });

        View::composer('layouts.app', function ($view): void {
            $user = auth()->user();

            if ($user instanceof User) {
                $user->touchPresence();
            }

            $view->with('unreadMessages', $user ? app(Conversations::class)->unreadCount($user) : 0);
        });

        Event::listen(Login::class, function (Login $event): void {
            app(SavedAds::class)->claim(request(), $event->user);
            app(ViewHistory::class)->claim(request(), $event->user);
        });

        if (class_exists(Provider::class)) {
            $this->app['events']->listen(function (SocialiteWasCalled $event): void {
                $event->extendSocialite('apple', Provider::class);
            });
        }
    }
}
