<?php

use App\Http\Controllers\FollowersController;
use Illuminate\Support\Facades\Route;

// Followers, likes and views. Loaded from routes/web.php.
Route::middleware('auth')->prefix('followers')->name('followers.')->group(function () {
    Route::get('/', [FollowersController::class, 'index'])->name('index');
    Route::get('/services', [FollowersController::class, 'services'])->middleware('throttle:60,1')->name('services');
    Route::get('/check', [FollowersController::class, 'check'])->middleware('throttle:30,1')->name('check');
    Route::post('/purchase', [FollowersController::class, 'purchase'])->middleware('throttle:15,1')->name('purchase');
    Route::get('/orders/{ref}', [FollowersController::class, 'status'])->name('status');
});