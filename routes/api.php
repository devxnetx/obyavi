<?php

use App\Http\Controllers\Api\AdApiController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BrowseController;
use Illuminate\Support\Facades\Route;

Route::prefix('browse')->group(function () {
    Route::get('/categories', [BrowseController::class, 'categories']);
    Route::get('/cities', [BrowseController::class, 'cities']);
    Route::get('/ads', [BrowseController::class, 'ads']);
    Route::get('/ads/{ad}', [BrowseController::class, 'show']);
    Route::post('/ads/{ad}/report', [BrowseController::class, 'report']);
    Route::get('/sellers/{seller:slug}', [BrowseController::class, 'seller']);
});

Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::middleware('auth.token')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });
});

Route::middleware('api.key')->group(function () {
    Route::get('/catalog', [AdApiController::class, 'catalog']);
    Route::get('/ads', [AdApiController::class, 'index']);
    Route::post('/ads', [AdApiController::class, 'store']);
});
