<?php

namespace App\Modules\Payment;

use App\Modules\Payment\Actions\ReconcilePayments;
use App\Modules\Payment\Actions\ReconcileStorePurchases;
use App\Modules\Payment\Contracts\PaymentGateway;
use App\Modules\Payment\Contracts\StoreVerifier;
use App\Modules\Payment\Services\GooglePlayVerifier;
use App\Modules\Payment\Services\MidtransGateway;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class PaymentServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PaymentGateway::class, MidtransGateway::class);
        $this->app->bind(StoreVerifier::class, GooglePlayVerifier::class);
    }

    public function boot(): void
    {
        $perUser = fn (string $name, int $limit) => RateLimiter::for($name, fn (Request $request) => Limit::perMinute($limit)
            ->by($name.'|'.$request->user()?->getAuthIdentifier()));
        $perUser('checkout', 6);
        $perUser('payment-check', 40);
        RateLimiter::for('webhooks', fn (Request $request) => Limit::perMinute(1200)->by('webhooks|'.$request->ip()));

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->call(fn () => app(ReconcilePayments::class)->pending())
                ->name('payment:reconcile-pending')->everyFifteenMinutes()->withoutOverlapping(30)->onOneServer();
            $schedule->call(fn () => app(ReconcilePayments::class)->recent())
                ->name('payment:reconcile-recent')->dailyAt('03:00')->withoutOverlapping(60)->onOneServer();
            $schedule->call(fn () => app(ReconcileStorePurchases::class)->due())
                ->name('payment:store-due')->everyMinute()->withoutOverlapping(10)->onOneServer();
            $schedule->call(fn () => app(ReconcileStorePurchases::class)->unfinished())
                ->name('payment:store-unfinished')->everyFifteenMinutes()->withoutOverlapping(30)->onOneServer();
            $schedule->call(fn () => app(ReconcileStorePurchases::class)->open())
                ->name('payment:store-open')->dailyAt('03:30')->withoutOverlapping(60)->onOneServer();
        });
    }
}
