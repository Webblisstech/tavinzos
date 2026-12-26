<?php

use App\Http\Controllers\Admin\AdminNoteController;
use Illuminate\Support\Facades\Route;

// Admin notepad. Loaded from routes/web.php. Admins only.
Route::middleware('admin')->prefix('admin/notes')->name('admin.notes.')->group(function () {
    Route::get('/', [AdminNoteController::class, 'index'])->name('index');
    Route::middleware('throttle:120,1')->group(function () {
        Route::post('/save', [AdminNoteController::class, 'save'])->name('save');
        Route::post('/remove', [AdminNoteController::class, 'remove'])->name('remove');
        Route::post('/restore', [AdminNoteController::class, 'restore'])->name('restore');
        Route::post('/erase', [AdminNoteController::class, 'erase'])->name('erase');
    });
});