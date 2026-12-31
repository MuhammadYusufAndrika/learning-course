<?php

use App\Modules\Analytics\Http\Controllers\Web\AnalyticsPageController;
use Illuminate\Support\Facades\Route;

Route::get('learn/analytics', AnalyticsPageController::class)->middleware(['auth', 'can:learning.use'])->name('learn.analytics');
