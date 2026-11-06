<?php

use App\Http\Controllers\AdController;
use App\Http\Controllers\AdReportController;
use App\Http\Controllers\ApiKeyController;
use App\Http\Controllers\Auth\EmailAuthController;
use App\Http\Controllers\Auth\SocialAuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CityController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LatestAdsController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\NotificationSettingsController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SavedAdsController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SearchHistoryController;
use App\Http\Controllers\ViewHistoryController;
use App\Http\Controllers\SellerController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/novi-obiavi', LatestAdsController::class)->name('ads.latest');
Route::get('/poseshteniya', ViewHistoryController::class)->name('visits.index');
Route::get('/tarsene', SearchController::class)->name('search');
Route::get('/tarsene/predlozheniya', [SearchController::class, 'suggest'])->name('search.suggest');
Route::get('/gradove', [CityController::class, 'index'])->name('cities.index');
Route::get('/gradove/{city:slug}', [CityController::class, 'show'])->name('cities.show');
Route::get('/kategorii', [CategoryController::class, 'index'])->name('categories.index');
Route::get('/kategoriya/{category}', [CategoryController::class, 'show'])->name('categories.show');
Route::get('/obiava/{ad}', [AdController::class, 'show'])->name('ads.show');
Route::get('/prodavach/{seller:slug}', [SellerController::class, 'show'])->name('sellers.show');
Route::get('/lyubimi', [SavedAdsController::class, 'favorites'])->name('favorites.drawer');
Route::post('/obiava/{ad}/lyubimi', [SavedAdsController::class, 'favorite'])->name('ads.favorite');
Route::get('/sravnenie', [SavedAdsController::class, 'compare'])->name('compare.drawer');
Route::post('/sravnenie', [SavedAdsController::class, 'clearCompare'])->name('compare.clear');
Route::post('/sravnenie/{ad}', [SavedAdsController::class, 'toggleCompare'])->name('compare.toggle');
Route::post('/obiava/{ad}/signal', [AdReportController::class, 'store'])->name('ads.report');

Route::middleware('guest')->group(function () {
    Route::get('/login', [EmailAuthController::class, 'create'])->name('login');
    Route::post('/login', [EmailAuthController::class, 'login']);
    Route::get('/registratsiya', [EmailAuthController::class, 'createRegistration'])->name('register');
    Route::post('/registratsiya', [EmailAuthController::class, 'register']);
    Route::get('/auth/{provider}', [SocialAuthController::class, 'redirect'])
        ->whereIn('provider', ['google', 'facebook', 'apple'])
        ->name('auth.redirect');
    Route::match(['get', 'post'], '/auth/{provider}/callback', [SocialAuthController::class, 'callback'])
        ->whereIn('provider', ['google', 'facebook', 'apple'])
        ->name('auth.callback');
});

Route::post('/logout', [SocialAuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/moi-obiavi', [ProfileController::class, 'ads'])->name('profile.ads');
    Route::get('/tarseniya', [SearchHistoryController::class, 'index'])->name('searches.index');
    Route::delete('/tarseniya/{searchHistory}', [SearchHistoryController::class, 'destroy'])->name('searches.destroy');
    Route::delete('/tarseniya', [SearchHistoryController::class, 'destroyAll'])->name('searches.destroy-all');
    Route::get('/izvestiya', [NotificationSettingsController::class, 'edit'])->name('notifications.edit');
    Route::put('/izvestiya', [NotificationSettingsController::class, 'update'])->name('notifications.update');
    Route::get('/api-klyuch', [ApiKeyController::class, 'show'])->name('api-keys.show');
    Route::post('/api-klyuch', [ApiKeyController::class, 'store'])->name('api-keys.store');
    Route::delete('/api-klyuch', [ApiKeyController::class, 'destroy'])->name('api-keys.destroy');
    Route::get('/publikuvai', [AdController::class, 'create'])->name('ads.create');
    Route::post('/publikuvai', [AdController::class, 'store'])->name('ads.store');
    Route::post('/profil/obiavi/{ad}/prodadena', [AdController::class, 'sold'])->name('ads.sold');
    Route::get('/saobshteniya', [MessageController::class, 'index'])->name('messages.index');
    Route::get('/saobshteniya/fayl/{attachment}', [MessageController::class, 'attachment'])->name('messages.attachment')->whereNumber('attachment');
    Route::get('/saobshteniya/{conversation}', [MessageController::class, 'show'])->name('messages.show')->whereNumber('conversation');
    Route::post('/saobshteniya/{conversation}', [MessageController::class, 'store'])->name('messages.store')->whereNumber('conversation');
    Route::get('/saobshteniya/{conversation}/novi', [MessageController::class, 'poll'])->name('messages.poll')->whereNumber('conversation');
    Route::get('/obiava/{ad}/saobshtenie', [MessageController::class, 'compose'])->name('messages.compose');
    Route::post('/obiava/{ad}/saobshtenie', [MessageController::class, 'start'])->name('messages.start');
});

Route::get('/za-nas', fn () => app(PageController::class)->show('about'))->name('pages.about');
Route::get('/kontakti', fn () => app(PageController::class)->show('contact'))->name('pages.contact');
Route::get('/poveritelnost', fn () => app(PageController::class)->show('privacy'))->name('pages.privacy');
Route::get('/biskvitki', fn () => app(PageController::class)->show('cookies'))->name('pages.cookies');
Route::get('/uslovia', fn () => app(PageController::class)->show('terms'))->name('pages.terms');
Route::get('/karta', [PageController::class, 'sitemap'])->name('pages.sitemap');
