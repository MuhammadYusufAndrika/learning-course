<?php

use App\Modules\Administration\Http\Controllers\AdjustQuotaController;
use App\Modules\Administration\Http\Controllers\AdminAccessController;
use App\Modules\Administration\Http\Controllers\AiPromptController;
use App\Modules\Administration\Http\Controllers\AiSettingsController;
use App\Modules\Administration\Http\Controllers\AiUsageController;
use App\Modules\Administration\Http\Controllers\AnswerReviewController;
use App\Modules\Administration\Http\Controllers\AuditLogController;
use App\Modules\Administration\Http\Controllers\ContentController;
use App\Modules\Administration\Http\Controllers\LessonPreviewController;
use App\Modules\Administration\Http\Controllers\MediaController;
use App\Modules\Administration\Http\Controllers\OverviewController;
use App\Modules\Administration\Http\Controllers\PlanController;
use App\Modules\Administration\Http\Controllers\RefundController;
use App\Modules\Administration\Http\Controllers\ReportController;
use App\Modules\Administration\Http\Controllers\RoleController;
use App\Modules\Administration\Http\Controllers\SubscriptionController;
use App\Modules\Administration\Http\Controllers\TransactionController;
use App\Modules\Administration\Http\Controllers\UserController;
use App\Modules\Administration\Http\Middleware\RequireAdminTwoFactor;
use Illuminate\Support\Facades\Route;

// Penjelasan untuk admin tanpa autentikasi dua langkah, selama ADMIN_REQUIRE_2FA menyala.
Route::get('settings/admin', AdminAccessController::class)
    ->middleware(['auth', 'verified', 'can:admin.access'])->name('admin-access');

Route::prefix('admin')->name('admin.')
    ->middleware(['auth', 'verified', 'can:admin.access', RequireAdminTwoFactor::class])
    ->group(function () {
        Route::get('/', OverviewController::class)->name('overview');

        Route::middleware('can:users.view')->group(function () {
            Route::get('users', [UserController::class, 'index'])->name('users.index');
            Route::get('users/{user}', [UserController::class, 'show'])->name('users.show');
        });
        Route::put('users/{user}/status', [UserController::class, 'updateStatus'])
            ->middleware(['can:users.suspend', 'password.confirm'])->name('users.status');
        Route::put('users/{user}/roles', [UserController::class, 'updateRoles'])
            ->middleware(['can:roles.manage', 'password.confirm'])->name('users.roles');

        Route::get('roles', [RoleController::class, 'index'])->middleware('can:roles.manage')->name('roles.index');
        Route::put('roles/{role}', [RoleController::class, 'update'])
            ->middleware(['can:roles.manage', 'password.confirm'])->name('roles.update');

        // Hak melihat diperiksa ContentController, karena berbeda untuk tiap jenis materi.
        Route::prefix('content')->name('content.')->group(function () {
            Route::get('words', [ContentController::class, 'words'])->middleware('can:content.view')->name('words');
            Route::get('lessons/{lesson}/preview', LessonPreviewController::class)->middleware('can:content.view')->name('preview');
            Route::get('{type}', [ContentController::class, 'index'])->name('index');
            Route::post('{type}', [ContentController::class, 'store'])->name('store');
            Route::get('{type}/create', [ContentController::class, 'create'])->name('create');
            Route::get('{type}/{id}/edit', [ContentController::class, 'edit'])->name('edit');
            Route::put('{type}/{id}', [ContentController::class, 'update'])->name('update');
            Route::put('{type}/{id}/order', [ContentController::class, 'order'])->name('order');
            Route::put('{type}/{id}/status', [ContentController::class, 'status'])
                ->middleware('can:content.publish')->name('status');
            Route::delete('{type}/{id}', [ContentController::class, 'destroy'])->name('destroy');
        });
        Route::middleware('can:content.manage')->group(function () {
            Route::get('media', [MediaController::class, 'index'])->name('media.index');
            Route::post('media', [MediaController::class, 'store'])->middleware('throttle:60,1')->name('media.store');
            Route::get('answers', [AnswerReviewController::class, 'index'])->name('answers.index');
            Route::put('answers/{answer}', [AnswerReviewController::class, 'update'])->name('answers.update');
        });

        Route::prefix('ai')->name('ai.')->group(function () {
            Route::get('usage', AiUsageController::class)->middleware('can:ai.view_usage')->name('usage');
            Route::middleware('can:ai.manage')->group(function () {
                Route::get('settings', [AiSettingsController::class, 'show'])->name('settings');
                Route::put('settings', [AiSettingsController::class, 'update'])->name('settings.update');
                Route::put('providers/{provider}', [AiSettingsController::class, 'updateProvider'])->name('providers.update');
                Route::put('providers/{provider}/activate', [AiSettingsController::class, 'activate'])->name('providers.activate');
                Route::post('providers/{provider}/check', [AiSettingsController::class, 'check'])->middleware('throttle:10,1')->name('providers.check');
                Route::get('prompts', [AiPromptController::class, 'index'])->name('prompts.index');
                Route::get('prompts/{key}', [AiPromptController::class, 'edit'])->name('prompts.edit');
                Route::post('prompts/{key}', [AiPromptController::class, 'store'])->name('prompts.store');
                Route::put('prompts/{key}/versions/{version}/activate', [AiPromptController::class, 'activate'])->name('prompts.activate');
            });
        });
        Route::post('users/{user}/quota', AdjustQuotaController::class)->middleware('can:quota.adjust')->name('users.quota');

        Route::prefix('plans')->name('plans.')->middleware('can:plans.manage')->group(function () {
            Route::get('/', [PlanController::class, 'index'])->name('index');
            Route::post('/', [PlanController::class, 'store'])->name('store');
            Route::get('create', [PlanController::class, 'create'])->name('create');
            Route::get('{code}/edit', [PlanController::class, 'edit'])->name('edit');
            Route::put('{code}', [PlanController::class, 'update'])->name('update');
        });
        Route::prefix('subscriptions')->name('subscriptions.')->middleware('can:subscriptions.view')->group(function () {
            Route::get('/', [SubscriptionController::class, 'index'])->name('index');
            Route::get('{subscription}', [SubscriptionController::class, 'show'])->name('show');
            Route::put('{subscription}/status', [SubscriptionController::class, 'status'])->middleware('can:plans.manage')->name('status');
        });
        Route::prefix('transactions')->name('transactions.')->middleware('can:transactions.view')->group(function () {
            Route::get('/', [TransactionController::class, 'index'])->name('index');
            Route::get('export', [TransactionController::class, 'export'])->middleware(['can:transactions.export', 'throttle:10,1'])->name('export');
            Route::get('{transaction}', [TransactionController::class, 'show'])->name('show');
            Route::post('{transaction}/check', [TransactionController::class, 'check'])->middleware('throttle:30,1')->name('check');
            Route::post('{transaction}/webhooks/{event}', [TransactionController::class, 'reprocess'])->middleware('throttle:30,1')->name('reprocess');
            Route::post('{transaction}/refunds', [RefundController::class, 'store'])->middleware('can:refunds.request')->name('refunds.store');
        });
        // Mengirim uang meminta password lagi.
        Route::prefix('refunds/{refund}')->name('refunds.')->middleware(['can:refunds.approve', 'password.confirm'])->group(function () {
            Route::put('approve', [RefundController::class, 'approve'])->name('approve');
            Route::put('complete', [RefundController::class, 'complete'])->name('complete');
            Route::put('reject', [RefundController::class, 'reject'])->name('reject');
        });

        Route::prefix('reports')->name('reports.')->middleware('can:reports.view')->group(function () {
            Route::get('/', [ReportController::class, 'show'])->name('show');
            Route::get('export', [ReportController::class, 'export'])->middleware('throttle:10,1')->name('export');
            Route::put('rate', [ReportController::class, 'updateRate'])->middleware('can:settings.manage')->name('rate');
        });

        Route::get('audit-logs', [AuditLogController::class, 'index'])->middleware('can:audit.view')->name('audit-logs');
    });
