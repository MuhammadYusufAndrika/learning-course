<?php

use App\Modules\Payment\Http\Controllers\Api\GooglePlayController;
use App\Modules\Payment\Http\Controllers\Api\GooglePlayWebhookController;
use App\Modules\Payment\Http\Controllers\Api\MidtransWebhookController;
use App\Modules\Payment\Http\Controllers\Api\PaymentController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth.api')->group(function () {
    Route::middleware(['can:learning.use', 'throttle:checkout'])->group(function () {
        Route::post('subscription/checkout', [PaymentController::class, 'subscribe'])->name('api.subscription.checkout');
        Route::post('payments/checkout', [PaymentController::class, 'retry'])->name('api.payments.checkout');
    });
    Route::get('store-purchases/google', [GooglePlayController::class, 'options'])->name('api.store-purchases.google.options');
    Route::post('store-purchases/google', [GooglePlayController::class, 'store'])
        ->middleware(['can:learning.use', 'throttle:payment-check'])->name('api.store-purchases.google');
    Route::get('payments', [PaymentController::class, 'index'])->name('api.payments.index');
    Route::get('payments/{payment}', [PaymentController::class, 'show'])->name('api.payments.show');
    Route::post('payments/{payment}/verify', [PaymentController::class, 'verify'])->middleware('throttle:payment-check')->name('api.payments.verify');
});

// Semua pemberitahuan datang dari beberapa alamat milik Midtrans atau Google, jadi batas API biasa terlalu rendah.
Route::prefix('webhooks')->name('api.webhooks.')->withoutMiddleware('throttle:api')->middleware('throttle:webhooks')->group(function () {
    Route::post('midtrans', MidtransWebhookController::class)->name('midtrans');
    Route::post('google-play', GooglePlayWebhookController::class)->name('google-play');
});
