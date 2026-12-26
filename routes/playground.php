<?php

use App\Http\Controllers\PlaygroundController;
use Illuminate\Support\Facades\Route;

// AI Playground. Loaded from routes/web.php.
Route::middleware('auth')->prefix('playground')->name('playground.')->group(function () {
    Route::get('/', [PlaygroundController::class, 'index'])->name('index');
    Route::post('/make', [PlaygroundController::class, 'make'])->middleware('throttle:12,1')->name('make');
    Route::get('/items/{ref}', [PlaygroundController::class, 'status'])->middleware('throttle:90,1')->name('status');
    Route::get('/files/{ref}', [PlaygroundController::class, 'file'])->name('file');
});