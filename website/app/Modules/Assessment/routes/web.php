<?php

use App\Modules\Assessment\Http\Controllers\Api\AssessmentController as AssessmentApi;
use App\Modules\Assessment\Http\Controllers\Web\PracticeController;
use Illuminate\Support\Facades\Route;

Route::prefix('learn')->name('learn.')->middleware(['auth', 'can:learning.use'])->group(function () {
    Route::get('exercises/{exercise}', [PracticeController::class, 'exercise'])->name('exercises.show');
    Route::post('exercises/{exercise}/start', [PracticeController::class, 'startExercise'])->name('exercises.start');
    Route::get('exercise-attempts/{attempt}', [PracticeController::class, 'exerciseAttempt'])->name('exercise-attempts.show');
    Route::post('exercise-attempts/{attempt}/submit', [PracticeController::class, 'submitExercise'])->name('exercise-attempts.submit');

    Route::get('assessments', [PracticeController::class, 'assessments'])->name('assessments.index');
    Route::get('assessments/{assessment}', [PracticeController::class, 'assessment'])->name('assessments.show');
    Route::post('assessments/{assessment}/start', [PracticeController::class, 'startAssessment'])->name('assessments.start');
    Route::get('assessment-attempts/{attempt}', [PracticeController::class, 'assessmentAttempt'])->name('assessment-attempts.show');
    Route::put('assessment-attempts/{attempt}/answers', [AssessmentApi::class, 'save'])->name('assessment-attempts.save');
    Route::post('assessment-attempts/{attempt}/submit', [PracticeController::class, 'submitAssessment'])->name('assessment-attempts.submit');
});
