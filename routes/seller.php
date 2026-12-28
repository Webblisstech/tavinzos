<?php

/*
 | Selling for users. Loaded from the end of routes/web.php with:
 |     require __DIR__ . '/seller.php';
 */

use App\Http\Controllers\Admin\SellerAdminController;
use App\Http\Controllers\LogStoreController;
use App\Http\Controllers\SellerChatController;
use App\Http\Controllers\SellerController;
use App\Http\Controllers\ShopController;
use Illuminate\Support\Facades\Route;

// A seller's picture. Open, so the admin pages can show it too.
Route::get('/shop-photo/{seller}', [ShopController::class, 'photo'])->whereNumber('seller')->name('shop.photo');

// Anyone can look at sellers and their stores, so a shared link works.
Route::get('/sellers', [ShopController::class, 'index'])->name('shop.index');
Route::get('/store/{shop}', [ShopController::class, 'show'])->where('shop', '[0-9]+(-[a-z0-9-]*)?')->name('shop.show');

Route::middleware('auth')->group(function () {
    // Store settings, ratings and saved products
    Route::post('/store/profile', [ShopController::class, 'profile'])->middleware('throttle:10,1')->name('shop.profile');
    Route::post('/store/review/{order}', [ShopController::class, 'review'])->whereNumber('order')->middleware('throttle:20,1')->name('shop.review');
    Route::post('/store/reply/{review}', [ShopController::class, 'reply'])->whereNumber('review')->middleware('throttle:20,1')->name('shop.reply');
    Route::post('/store/save/{slug}', [ShopController::class, 'save'])->middleware('throttle:60,1')->name('shop.save');

    Route::get('/sell', [SellerController::class, 'index'])->name('seller.index');
    Route::get('/reports', [SellerController::class, 'reports'])->name('seller.reports');

    // Buy Logs: pay for everything in the cart at once
    Route::post('/cart/checkout', [LogStoreController::class, 'purchaseCart'])->middleware('throttle:20,1')->name('logs.cart');

    // Chat between buyers and sellers
    Route::get('/chats', [SellerChatController::class, 'index'])->name('chats.index');
    Route::get('/chats/unread', [SellerChatController::class, 'unread'])->name('chats.unread');
    Route::get('/chats/product/{slug}', [SellerChatController::class, 'product'])->middleware('throttle:20,1')->name('chats.product');
    Route::get('/chats/order/{order}', [SellerChatController::class, 'order'])->whereNumber('order')->middleware('throttle:20,1')->name('chats.order');
    Route::post('/chats/rules', [SellerChatController::class, 'acceptRules'])->name('chats.rules');
    Route::get('/chats/{chat}', [SellerChatController::class, 'show'])->whereNumber('chat')->name('chats.show');
    Route::get('/chats/{chat}/messages', [SellerChatController::class, 'messagesJson'])->whereNumber('chat')->name('chats.messages');
    Route::post('/chats/{chat}/media', [SellerChatController::class, 'media'])->whereNumber('chat')->middleware('throttle:20,1')->name('chats.media');
    Route::post('/chats/{chat}/typing', [SellerChatController::class, 'typing'])->whereNumber('chat')->middleware('throttle:30,1')->name('chats.typing');
    Route::get('/chats/{chat}/file/{message}', [SellerChatController::class, 'file'])->whereNumber(['chat', 'message'])->name('chats.file');
    Route::post('/chats/{chat}', [SellerChatController::class, 'send'])->whereNumber('chat')->middleware('throttle:30,1')->name('chats.send');
    Route::post('/chats/{chat}/refund', [SellerChatController::class, 'refund'])->whereNumber('chat')->middleware('throttle:10,1')->name('chats.refund');
    Route::post('/chats/{chat}/report', [SellerChatController::class, 'report'])->whereNumber('chat')->middleware('throttle:10,1')->name('chats.report');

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

Route::middleware('admin')->prefix('admin/sellers')->name('admin.sellers.')->group(function () {
    Route::get('/', [SellerAdminController::class, 'index'])->name('index');
    Route::get('/stock/{upload}', [SellerAdminController::class, 'viewStock'])->whereNumber('upload')->name('stock.view');
    Route::get('/chat/{chat}', [SellerAdminController::class, 'chat'])->whereNumber('chat')->name('chat');
    Route::get('/chat/{chat}/file/{message}', [SellerAdminController::class, 'chatFile'])->whereNumber(['chat', 'message'])->name('chat.file');
    Route::post('/chat/{chat}', [SellerAdminController::class, 'chatAction'])->whereNumber('chat')->name('chat.action');
    Route::post('/rules', [SellerAdminController::class, 'rules'])->name('rules');
    Route::post('/seller/{seller}', [SellerAdminController::class, 'seller'])->whereNumber('seller')->name('seller');
    Route::post('/store/{seller}', [SellerAdminController::class, 'store'])->whereNumber('seller')->name('store');
    Route::post('/review/{review}', [SellerAdminController::class, 'review'])->whereNumber('review')->name('review');
    Route::post('/product/{product}', [SellerAdminController::class, 'product'])->whereNumber('product')->name('product');
    Route::post('/stock/{upload}', [SellerAdminController::class, 'stock'])->whereNumber('upload')->name('stock');
    Route::post('/report/{report}', [SellerAdminController::class, 'report'])->whereNumber('report')->name('report');
    Route::post('/payout/{payout}', [SellerAdminController::class, 'payout'])->whereNumber('payout')->name('payout');
});