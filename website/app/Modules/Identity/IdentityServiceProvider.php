<?php

namespace App\Modules\Identity;

use App\Models\User;
use App\Modules\Identity\Actions\PurgeDeletedAccounts;
use App\Modules\Identity\Actions\RevokeSessions;
use App\Modules\Identity\Contracts\Devices;
use App\Modules\Identity\Enums\PermissionCode;
use App\Modules\Identity\Services\DeviceRegistry;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class IdentityServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(Devices::class, DeviceRegistry::class);
    }

    public function boot(): void
    {
        // Permission dipakai seperti ability biasa: `can:users.view`.
        Gate::before(function (User $user, string $ability): ?bool {
            $permission = PermissionCode::tryFrom($ability);

            return $permission === null ? null : $user->hasPermission($permission);
        });

        // Berlaku untuk semua jalur penggantian password, web maupun API.
        User::updated(function (User $user): void {
            if ($user->wasChanged('password')) {
                app(RevokeSessions::class)->all($user, 'password_changed');
            }
        });

        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(120)
            ->by($request->user()?->getAuthIdentifier() ?? $request->ip()));

        RateLimiter::for('credentials', fn (Request $request) => [
            Limit::perMinute(5)->by($request->path().'|'.Str::lower($request->string('email')->toString()).'|'.$request->ip()),
            Limit::perMinute(30)->by('credentials|'.$request->ip()),
        ]);

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->call(fn () => app(PurgeDeletedAccounts::class)->handle())
                ->name('identity:purge-deleted-accounts')->daily()->onOneServer();
            $schedule->command('sanctum:prune-expired --hours=24')->daily()->onOneServer();
        });
    }
}
