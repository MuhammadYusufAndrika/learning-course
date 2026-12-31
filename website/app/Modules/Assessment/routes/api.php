<?php

use App\Modules\Assessment\Http\Controllers\Api\AssessmentController;
use App\Modules\Assessment\Http\Controllers\Api\ExerciseController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth.api', 'can:learning.use'])->name('api.')->group(function () {
    Route::get('exercises/{exercise}', [ExerciseController::class, 'show'])->name('exercises.show');
    Route::post('exercises/{exercise}/start', [ExerciseController::class, 'start'])->name('exercises.start');
    Route::get('exercises/{exercise}/attempts', [ExerciseController::class, 'attempts'])->name('exercises.attempts');
    Route::get('exercise-attempts/{attempt}', [ExerciseController::class, 'attempt'])->name('exercise-attempts.show');
    Route::post('exercise-attempts/{attempt}/submit', [ExerciseController::class, 'submit'])->name('exercise-attempts.submit');

    Route::get('assessments', [AssessmentController::class, 'index'])->name('assessments.index');
    Route::post('assessments/{assessment}/attempts', [AssessmentController::class, 'start'])->name('assessments.start');
    Route::get('assessment-attempts/{attempt}', [AssessmentController::class, 'attempt'])->name('assessment-attempts.show');
    Route::put('assessment-attempts/{attempt}/answers', [AssessmentController::class, 'save'])->name('assessment-attempts.save');
    Route::post('assessment-attempts/{attempt}/submit', [AssessmentController::class, 'submit'])->name('assessment-attempts.submit');
});
