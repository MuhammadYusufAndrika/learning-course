<?php

use App\Modules\Subscription\Http\Controllers\Api\SubscriptionController;
use Illuminate\Support\Facades\Route;

Route::prefix('subscription')->name('api.subscription.')->group(function () {
    Route::get('plans', [SubscriptionController::class, 'plans'])->name('plans');

    Route::middleware('auth.api')->group(function () {
        Route::get('current', [SubscriptionController::class, 'current'])->name('current');
        Route::post('cancel', [SubscriptionController::class, 'cancel'])->name('cancel');
        Route::get('history', [SubscriptionController::class, 'history'])->name('history');
        Route::get('entitlements', [SubscriptionController::class, 'entitlements'])->name('entitlements');
    });
});
