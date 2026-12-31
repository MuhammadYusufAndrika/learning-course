<?php

use App\Modules\Notification\Http\Controllers\Api\NotificationController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth.api')->group(function () {
    Route::get('notifications', [NotificationController::class, 'index'])->name('api.notifications.index');
    Route::post('notifications/read', [NotificationController::class, 'read'])->name('api.notifications.read');
    Route::get('notification-preferences', [NotificationController::class, 'preferences'])->name('api.notification-preferences.show');
    Route::put('notification-preferences', [NotificationController::class, 'updatePreferences'])->name('api.notification-preferences.update');
});
