<?php

use App\Http\Controllers\ProxyController;
use Illuminate\Support\Facades\Route;

// Proxies. Loaded from routes/web.php.
Route::middleware('auth')->prefix('proxies')->name('proxies.')->group(function () {
    Route::get('/', [ProxyController::class, 'index'])->name('index');
    Route::middleware('throttle:90,1')->group(function () {
        Route::get('/catalog', [ProxyController::class, 'catalog'])->name('catalog');
        Route::get('/catalog/{category}/plans', [ProxyController::class, 'plans'])->whereNumber('category')->name('plans');
        Route::get('/catalog/{category}/plans/{plan}/countries', [ProxyController::class, 'countries'])->whereNumber(['category', 'plan'])->name('countries');
        Route::get('/catalog/{category}/items', [ProxyController::class, 'items'])->whereNumber('category')->name('items');
        Route::get('/orders/{ref}', [ProxyController::class, 'show'])->name('show');
    });
    Route::post('/buy', [ProxyController::class, 'purchase'])->middleware('throttle:12,1')->name('purchase');
});