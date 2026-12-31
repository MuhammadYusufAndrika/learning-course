<?php

use App\Http\Controllers\LocaleController;
use Illuminate\Support\Facades\Route;

Route::put('locale', LocaleController::class)->name('locale.update');

require __DIR__.'/settings.php';

// Route tiap modul ada di app/Modules/{Modul}/routes/web.php.
foreach (glob(app_path('Modules/*/routes/web.php')) ?: [] as $file) {
    require $file;
}
