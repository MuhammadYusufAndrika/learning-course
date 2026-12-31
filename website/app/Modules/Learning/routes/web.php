<?php

use App\Modules\Learning\Http\Controllers\Api\LessonController as LessonApi;
use App\Modules\Learning\Http\Controllers\Api\VocabularyController as VocabularyApi;
use App\Modules\Learning\Http\Controllers\Web\DashboardController;
use App\Modules\Learning\Http\Controllers\Web\LearnController;
use App\Modules\Learning\Http\Controllers\Web\PublicController;
use App\Modules\Learning\Http\Controllers\Web\VocabularyController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicController::class, 'home'])->name('home');
Route::get('levels', [PublicController::class, 'levelsPage'])->name('levels');
Route::get('courses/{course}', [PublicController::class, 'course'])->name('courses.show');
Route::inertia('about', 'about')->name('about');

// Email yang belum terverifikasi tetap boleh belajar; lihat docs/authentication-and-authorization.md bagian 3.
Route::middleware('auth')->get('dashboard', DashboardController::class)->name('dashboard');

Route::prefix('learn')->name('learn.')->middleware(['auth', 'can:learning.use'])->group(function () {
    Route::get('/', [LearnController::class, 'index'])->name('index');
    Route::get('courses/{course}', [LearnController::class, 'course'])->name('course');
    Route::post('courses/{course}/enroll', [LearnController::class, 'enroll'])->name('enroll');
    Route::get('lessons/{lesson}', [LearnController::class, 'lesson'])->name('lesson');
    Route::post('lessons/{lesson}/complete', [LearnController::class, 'complete'])->name('lesson.complete');
    Route::get('grammar', [LearnController::class, 'grammarIndex'])->name('grammar.index');
    Route::get('grammar/{topic}', [LearnController::class, 'grammar'])->name('grammar.show');
    Route::get('progress', [LearnController::class, 'progress'])->name('progress');
    Route::put('level', [LearnController::class, 'level'])->name('level');

    Route::get('vocabulary', [VocabularyController::class, 'index'])->name('vocabulary.index');
    Route::get('vocabulary/cards', [VocabularyController::class, 'cards'])->name('vocabulary.cards');

    // Dipanggil dari halaman tanpa berpindah; controllernya sama dengan API mobile.
    Route::post('time', [LessonApi::class, 'studyTime'])->name('time');
    Route::put('vocabulary/{vocabulary}/saved', [VocabularyApi::class, 'saved'])->name('vocabulary.saved');
    Route::post('vocabulary/{vocabulary}/review', [VocabularyApi::class, 'review'])->name('vocabulary.review');
});
