<?php

use App\Http\Middleware\AssignRequestId;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\UseApiGuard;
use App\Modules\Identity\Http\Middleware\EnsureAccountIsActive;
use App\Support\Api\ApiErrorRenderer;
use App\Support\Api\ApiException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        apiPrefix: 'api/v1',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        // Mengganti password mengeluarkan browser lain.
        $middleware->authenticateSessions();

        $middleware->web(append: [
            EnsureAccountIsActive::class,
            SetLocale::class,
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->api(prepend: [AssignRequestId::class, SetLocale::class]);
        $middleware->throttleApi();
        $middleware->group('auth.api', ['auth:sanctum', EnsureAccountIsActive::class]);
        $middleware->alias(['guard.api' => UseApiGuard::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(fn (Throwable $e, Request $request) => app(ApiErrorRenderer::class)($e, $request));

        // Di web, kegagalan yang sama tampil sebagai pesan di halaman sebelumnya.
        $exceptions->render(function (ApiException $e, Request $request): ?RedirectResponse {
            if ($request->is('api/*') || $request->expectsJson()) {
                return null;
            }

            // Yang terkunci oleh paket langsung diantar ke daftar paket.
            if (in_array($e->errorCode, ['entitlement_required', 'daily_limit_reached'], true)) {
                Inertia::flash('toast', ['type' => 'info', 'message' => $e->getMessage()]);

                return redirect()->route('pricing', status: 303);
            }

            Inertia::flash('toast', ['type' => 'error', 'message' => $e->getMessage()]);
            $previous = url()->previous(route('dashboard'));

            // Halaman GET yang gagal tidak boleh kembali ke dirinya sendiri.
            $isLoop = $request->isMethod('GET') && $previous === $request->fullUrl();

            return redirect()->to($isLoop ? route('dashboard') : $previous, 303);
        });
    })->create();
