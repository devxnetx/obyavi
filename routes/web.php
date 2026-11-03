<?php

use App\Http\Controllers\AdController;
use App\Http\Controllers\AdReportController;
use App\Http\Controllers\Auth\EmailAuthController;
use App\Http\Controllers\Auth\SocialAuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\SearchController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/tarsene', SearchController::class)->name('search');
Route::get('/kategoriya/{category}', [CategoryController::class, 'show'])->name('categories.show');
Route::get('/obiava/{ad}', [AdController::class, 'show'])->name('ads.show');
Route::post('/obiava/{ad}/lyubimi', [AdController::class, 'favorite'])->name('ads.favorite');
Route::post('/obiava/{ad}/signal', [AdReportController::class, 'store'])->name('ads.report');

Route::middleware('guest')->group(function () {
    Route::get('/login', [EmailAuthController::class, 'create'])->name('login');
    Route::post('/login', [EmailAuthController::class, 'login']);
    Route::get('/registratsiya', [EmailAuthController::class, 'createRegistration'])->name('register');
    Route::post('/registratsiya', [EmailAuthController::class, 'register']);
    Route::get('/auth/google', [SocialAuthController::class, 'redirect'])->name('auth.google');
    Route::get('/auth/google/callback', [SocialAuthController::class, 'callback'])->name('auth.google.callback');
});

Route::post('/logout', [SocialAuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/publikuvai', [AdController::class, 'create'])->name('ads.create');
    Route::post('/publikuvai', [AdController::class, 'store'])->name('ads.store');
});

Route::get('/za-nas', fn () => app(PageController::class)->show('about'))->name('pages.about');
Route::get('/kontakti', fn () => app(PageController::class)->show('contact'))->name('pages.contact');
Route::get('/poveritelnost', fn () => app(PageController::class)->show('privacy'))->name('pages.privacy');
Route::get('/biskvitki', fn () => app(PageController::class)->show('cookies'))->name('pages.cookies');
Route::get('/uslovia', fn () => app(PageController::class)->show('terms'))->name('pages.terms');
Route::get('/karta', [PageController::class, 'sitemap'])->name('pages.sitemap');
