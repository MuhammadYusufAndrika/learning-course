<?php

use App\Modules\Identity\Http\Controllers\Api\AccountController;
use App\Modules\Identity\Http\Controllers\Api\AuthController;
use App\Modules\Identity\Http\Controllers\Api\EmailVerificationController;
use App\Modules\Identity\Http\Controllers\Api\PasswordController;
use App\Modules\Identity\Http\Controllers\Api\SessionController;
use Illuminate\Support\Facades\Route;

Route::get('app-config', [AccountController::class, 'config'])->name('api.app-config');

Route::middleware('auth.api')->group(function () {
    Route::patch('profile', [AccountController::class, 'update'])->name('api.profile.update');
    Route::delete('account', [AccountController::class, 'destroy'])->middleware('throttle:credentials')->name('api.account.destroy');
    Route::put('devices/push-token', [AccountController::class, 'pushToken'])->name('api.devices.push-token');
});

Route::prefix('auth')->name('auth.')->group(function () {
    Route::middleware('throttle:credentials')->group(function () {
        Route::post('register', [AuthController::class, 'register'])->name('register');
        Route::post('login', [AuthController::class, 'login'])->name('login');
        Route::post('two-factor-challenge', [AuthController::class, 'twoFactorChallenge'])->name('two-factor');
        Route::post('forgot-password', [PasswordController::class, 'forgot'])->name('password.forgot');
        Route::post('reset-password', [PasswordController::class, 'reset'])->name('password.reset');
    });

    Route::post('refresh', [AuthController::class, 'refresh'])->name('refresh');

    Route::middleware('auth.api')->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('me', [AuthController::class, 'me'])->name('me');
        Route::post('email/resend', [EmailVerificationController::class, 'resend'])
            ->middleware('throttle:6,1')->name('email.resend');
        Route::get('sessions', [SessionController::class, 'index'])->name('sessions.index');
        Route::delete('sessions/{session}', [SessionController::class, 'destroy'])->name('sessions.destroy');
    });
});
