<?php

use App\Modules\Conversation\Http\Controllers\Api\ConversationController;
use App\Modules\Conversation\Http\Controllers\Api\SessionController;
use Illuminate\Support\Facades\Route;

Route::prefix('ai')->name('api.ai.')->middleware(['auth.api', 'can:learning.use'])->group(function () {
    Route::get('tutors', [ConversationController::class, 'tutors'])->name('tutors');
    Route::get('scenarios', [ConversationController::class, 'scenarios'])->name('scenarios');
    Route::get('quota', [ConversationController::class, 'quota'])->name('quota');
    Route::get('consent', [ConversationController::class, 'consent'])->name('consent.show');
    Route::put('consent', [ConversationController::class, 'saveConsent'])->name('consent.save');

    Route::get('sessions', [SessionController::class, 'index'])->name('sessions.index');
    Route::post('sessions', [SessionController::class, 'store'])->middleware('throttle:ai-start')->name('sessions.store');
    Route::get('sessions/{session}', [SessionController::class, 'show'])->name('sessions.show');
    Route::delete('sessions/{session}', [SessionController::class, 'destroy'])->name('sessions.destroy');
    Route::post('sessions/{session}/initialize', [SessionController::class, 'initialize'])->middleware('throttle:ai-start')->name('sessions.initialize');
    Route::put('sessions/{session}/transcript', [SessionController::class, 'transcript'])->name('sessions.transcript');
    Route::post('sessions/{session}/complete', [SessionController::class, 'complete'])->name('sessions.complete');
    Route::get('sessions/{session}/evaluation', [SessionController::class, 'evaluation'])->name('sessions.evaluation');
    Route::post('sessions/{session}/evaluation', [SessionController::class, 'retryEvaluation'])->middleware('throttle:ai-start')->name('sessions.evaluation.retry');
});
