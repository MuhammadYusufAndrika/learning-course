<?php

use App\Modules\Subscription\Http\Controllers\Web\PlanController;
use Illuminate\Support\Facades\Route;

Route::get('pricing', [PlanController::class, 'pricing'])->name('pricing');
Route::put('billing/cancel', [PlanController::class, 'cancel'])->middleware(['auth', 'can:learning.use'])->name('billing.cancel');
