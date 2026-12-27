<?php

use App\Http\Controllers\WalletController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

/*
|--------------------------------------------------------------------------
| Payment webhook
|--------------------------------------------------------------------------
| No auth, no session, no CSRF — the gateway POSTs here directly. The
| controller verifies the X-Webbliss-Signature HMAC before trusting anything.
| URL: https://yourdomain.com/api/wallet/webhook
*/
Route::post('/wallet/webhook', [WalletController::class, 'webhook'])->name('wallet.webhook');
Route::post('/wallet/swiftkash', [\App\Http\Controllers\WalletController::class, 'swiftkashWebhook']);
/*
| PaymentPoint webhook — separate provider, own payload + signature header.
| URL: https://yourdomain.com/api/wallet/paymentpoint
*/
Route::post('/wallet/paymentpoint', [WalletController::class, 'paymentPointWebhook'])->name('wallet.paymentpoint');
Route::match(['get', 'post'], '/email/off/{id}/{token}', \App\Http\Controllers\EmailOffController::class)->name('email.off');