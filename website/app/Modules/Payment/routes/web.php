<?php

use App\Modules\Payment\Http\Controllers\Web\BillingController;
use Illuminate\Support\Facades\Route;

Route::prefix('billing')->name('billing.')->middleware(['auth', 'can:learning.use'])->group(function () {
    Route::get('/', [BillingController::class, 'index'])->name('index');
    Route::get('checkout/{plan}', [BillingController::class, 'checkout'])->name('checkout');
    Route::post('checkout/{plan}', [BillingController::class, 'pay'])->middleware('throttle:checkout')->name('pay');
    Route::get('payments/{payment}', [BillingController::class, 'payment'])->name('payments.show');
    Route::post('payments/{payment}/verify', [BillingController::class, 'verify'])->middleware('throttle:payment-check')->name('payments.verify');
});
