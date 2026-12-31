<?php

use App\Modules\Analytics\Http\Controllers\Api\AnalyticsController;
use Illuminate\Support\Facades\Route;

Route::name('api.')->middleware(['auth.api', 'can:learning.use'])->group(function () {
    Route::get('learning/analytics', [AnalyticsController::class, 'learning'])->name('learning.analytics');
    Route::get('achievements', [AnalyticsController::class, 'achievements'])->name('achievements');
});
