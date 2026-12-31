<?php

namespace App\Modules\Subscription;

use App\Modules\Subscription\Contracts\AiQuota;
use App\Modules\Subscription\Contracts\EntitlementGate;
use App\Modules\Subscription\Contracts\PlanPurchases;
use App\Modules\Subscription\Contracts\StoreSubscriptions;
use App\Modules\Subscription\Contracts\SubscriptionOverview;
use App\Modules\Subscription\Services\DatabaseEntitlementGate;
use App\Modules\Subscription\Services\QuotaLedger;
use App\Modules\Subscription\Services\SubscriptionLifecycle;
use App\Modules\Subscription\Services\SubscriptionReader;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;

class SubscriptionServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(EntitlementGate::class, DatabaseEntitlementGate::class);
        $this->app->bind(AiQuota::class, QuotaLedger::class);
        $this->app->bind(PlanPurchases::class, SubscriptionLifecycle::class);
        $this->app->bind(StoreSubscriptions::class, SubscriptionLifecycle::class);
        $this->app->bind(SubscriptionOverview::class, SubscriptionReader::class);
    }

    public function boot(): void
    {
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->call(self::checkLedger(...))->name('subscription:check-quota-ledger')->daily()->onOneServer();
            $schedule->call(fn () => app(SubscriptionLifecycle::class)->rollOverDue())
                ->name('subscription:roll-over')->everyMinute()->withoutOverlapping(10)->onOneServer();
            $schedule->call(fn () => app(SubscriptionLifecycle::class)->remind())
                ->name('subscription:remind')->hourly()->withoutOverlapping(30)->onOneServer();
        });
    }

    /** Ringkasan saldo harus selalu sama dengan jumlah ledger. Perbedaan berarti ada bug. */
    public static function checkLedger(): void
    {
        $periods = app(QuotaLedger::class)->mismatches();

        if ($periods !== []) {
            Log::critical('AI quota summary differs from its ledger.', ['periods' => $periods]);
        }
    }
}
