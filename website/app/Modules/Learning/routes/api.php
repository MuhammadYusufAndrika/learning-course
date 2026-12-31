<?php

use App\Modules\Learning\Http\Controllers\Api\CourseController;
use App\Modules\Learning\Http\Controllers\Api\GrammarController;
use App\Modules\Learning\Http\Controllers\Api\LessonController;
use App\Modules\Learning\Http\Controllers\Api\ProgressController;
use App\Modules\Learning\Http\Controllers\Api\VocabularyController;
use Illuminate\Support\Facades\Route;

Route::name('api.')->group(function () {
    // Publik; progress ikut dikirim jika permintaan membawa token.
    Route::middleware('guard.api')->group(function () {
        Route::get('cefr-levels', [CourseController::class, 'levels'])->name('levels');
        Route::get('courses', [CourseController::class, 'index'])->name('courses.index');
        Route::get('courses/{course}', [CourseController::class, 'show'])->name('courses.show');
    });

    Route::middleware(['auth.api', 'can:learning.use'])->group(function () {
        Route::post('courses/{course}/enroll', [CourseController::class, 'enroll'])->name('courses.enroll');
        Route::get('modules/{module}', [CourseController::class, 'module'])->name('modules.show');

        Route::get('lessons/{lesson}', [LessonController::class, 'show'])->name('lessons.show');
        Route::post('lessons/{lesson}/complete', [LessonController::class, 'complete'])->name('lessons.complete');

        Route::get('learning/progress', [ProgressController::class, 'progress'])->name('learning.progress');
        Route::get('learning/dashboard', [ProgressController::class, 'dashboard'])->name('learning.dashboard');
        Route::put('learning/level', [ProgressController::class, 'level'])->name('learning.level');
        Route::post('learning/activities', [LessonController::class, 'studyTime'])->name('learning.activities');

        Route::get('vocabularies', [VocabularyController::class, 'index'])->name('vocabularies.index');
        Route::get('vocabularies/review', [VocabularyController::class, 'due'])->name('vocabularies.due');
        Route::get('vocabularies/practice', [VocabularyController::class, 'practice'])->name('vocabularies.practice');
        Route::put('vocabularies/{vocabulary}/saved', [VocabularyController::class, 'saved'])->name('vocabularies.saved');
        Route::post('vocabularies/{vocabulary}/review', [VocabularyController::class, 'review'])->name('vocabularies.review');

        Route::get('grammar-topics', [GrammarController::class, 'index'])->name('grammar.index');
        Route::get('grammar-topics/{topic}', [GrammarController::class, 'show'])->name('grammar.show');
    });
});
