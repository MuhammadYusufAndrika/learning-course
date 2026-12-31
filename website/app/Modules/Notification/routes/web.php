<?php

use App\Modules\Notification\Http\Controllers\Web\InboxController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('notifications', [InboxController::class, 'index'])->name('notifications.index');
    Route::post('notifications/read', [InboxController::class, 'read'])->name('notifications.read');
    Route::get('notifications/{notification}/open', [InboxController::class, 'open'])->name('notifications.open');
    Route::get('settings/notifications', [InboxController::class, 'edit'])->name('notifications.preferences.edit');
    Route::put('settings/notifications', [InboxController::class, 'update'])->name('notifications.preferences.update');
});
