<?php

use App\Modules\Conversation\Http\Controllers\Api\ConversationController as ConversationApi;
use App\Modules\Conversation\Http\Controllers\Api\SessionController as SessionApi;
use App\Modules\Conversation\Http\Controllers\Web\ConversationPageController;
use Illuminate\Support\Facades\Route;

Route::prefix('learn/conversation')->name('learn.conversation.')->middleware(['auth', 'can:learning.use'])->group(function () {
    Route::get('/', [ConversationPageController::class, 'index'])->name('index');
    Route::post('/', [ConversationPageController::class, 'store'])->middleware('throttle:ai-start')->name('store');
    Route::put('consent', [ConversationApi::class, 'saveConsent'])->name('consent');
    Route::get('history', [ConversationPageController::class, 'history'])->name('history');
    Route::get('{session}', [ConversationPageController::class, 'show'])->name('show');
    Route::delete('{session}', [ConversationPageController::class, 'destroy'])->name('destroy');
    Route::post('{session}/evaluation', [ConversationPageController::class, 'retryEvaluation'])->middleware('throttle:ai-start')->name('evaluation.retry');

    // Dipanggil selama percakapan tanpa berpindah halaman; controllernya sama dengan API mobile.
    Route::middleware('throttle:api')->group(function () {
        Route::post('{session}/initialize', [SessionApi::class, 'initialize'])->middleware('throttle:ai-start')->name('initialize');
        Route::put('{session}/transcript', [SessionApi::class, 'transcript'])->name('transcript');
        Route::post('{session}/complete', [SessionApi::class, 'complete'])->name('complete');
    });
});
