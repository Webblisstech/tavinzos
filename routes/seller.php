<?php

/*
 | Selling for users. Loaded from the end of routes/web.php with:
 |     require __DIR__ . '/seller.php';
 */

use App\Http\Controllers\Admin\SellerAdminController;
use App\Http\Controllers\SellerController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/sell', [SellerController::class, 'index'])->name('seller.index');
    Route::get('/reports', [SellerController::class, 'reports'])->name('seller.reports');

    Route::middleware('throttle:20,1')->group(function () {
        Route::post('/sell/apply', [SellerController::class, 'apply'])->name('seller.apply');
        Route::post('/sell/products', [SellerController::class, 'store'])->name('seller.products.store');
        Route::post('/sell/products/{product}', [SellerController::class, 'update'])->whereNumber('product')->name('seller.products.update');
        Route::post('/sell/products/{product}/stock', [SellerController::class, 'addStock'])->whereNumber('product')->name('seller.products.stock');
        Route::post('/sell/products/{product}/pause', [SellerController::class, 'pause'])->whereNumber('product')->name('seller.products.pause');
        Route::post('/sell/bank', [SellerController::class, 'bank'])->name('seller.bank');
        Route::post('/sell/withdraw', [SellerController::class, 'withdraw'])->name('seller.withdraw');
        Route::post('/reports/{order}', [SellerController::class, 'report'])->whereNumber('order')->name('seller.report');
    });
});

// Use the same middleware here as your other admin pages.
Route::middleware('auth:admin')->prefix('admin/sellers')->name('admin.sellers.')->group(function () {
    Route::get('/', [SellerAdminController::class, 'index'])->name('index');
    Route::get('/stock/{upload}', [SellerAdminController::class, 'viewStock'])->whereNumber('upload')->name('stock.view');
    Route::post('/rules', [SellerAdminController::class, 'rules'])->name('rules');
    Route::post('/seller/{seller}', [SellerAdminController::class, 'seller'])->whereNumber('seller')->name('seller');
    Route::post('/product/{product}', [SellerAdminController::class, 'product'])->whereNumber('product')->name('product');
    Route::post('/stock/{upload}', [SellerAdminController::class, 'stock'])->whereNumber('upload')->name('stock');
    Route::post('/report/{report}', [SellerAdminController::class, 'report'])->whereNumber('report')->name('report');
    Route::post('/payout/{payout}', [SellerAdminController::class, 'payout'])->whereNumber('payout')->name('payout');
});