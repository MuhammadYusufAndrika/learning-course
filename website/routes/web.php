<?php

use App\Http\Controllers\LocaleController;
use Illuminate\Support\Facades\Route;

Route::put('locale', LocaleController::class)->name('locale.update');

// Informasi tentang BPI, terbuka tanpa akun.
Route::inertia('about', 'about')->name('about');
Route::inertia('classes', 'classes', [
    'classes' => config('institute.classes'),
    'checkedOn' => config('institute.checked_on'),
])->name('classes');
Route::inertia('germany', 'germany', ['nursing' => config('institute.nursing')])->name('germany');

require __DIR__.'/settings.php';

// Route tiap modul ada di app/Modules/{Modul}/routes/web.php.
foreach (glob(app_path('Modules/*/routes/web.php')) ?: [] as $file) {
    require $file;
}
