<?php

namespace App\Modules\Payment\Actions;

use App\Modules\Payment\Contracts\StoreVerifier;
use App\Modules\Payment\Enums\StoreState;
use App\Modules\Payment\Jobs\CheckStorePurchase;
use App\Modules\Payment\Jobs\ProcessStoreWebhook;
use App\Modules\Payment\Models\PaymentWebhookEvent;
use App\Modules\Payment\Models\StoreTransaction;
use Illuminate\Database\Eloquent\Builder;

/** Pengaman untuk pemberitahuan store yang terlambat atau tidak pernah sampai. */
class ReconcileStorePurchases
{
    public function __construct(private readonly StoreVerifier $verifier) {}

    /** Langganan yang tanggal akhirnya baru lewat. Perpanjangannya harus diketahui dalam hitungan menit. */
    public function due(): void
    {
        $this->check(fn (Builder $query) => $query->whereIn('state', [StoreState::Active, StoreState::Grace])
            ->whereBetween('expires_at', [now()->subDays(3), now()])
            ->where(fn (Builder $q) => $q->whereColumn('checked_at', '<', 'expires_at')->orWhere('checked_at', '<', now()->subMinutes(5))));
    }

    /** Yang belum di-acknowledge akan dikembalikan store setelah tiga hari. */
    public function unfinished(): void
    {
        $this->check(fn (Builder $query) => $query->whereNotNull('subscription_id')->whereNull('acknowledged_at')
            ->whereIn('state', [StoreState::Active, StoreState::Grace, StoreState::Canceled])->where('created_at', '>', now()->subDays(4)));

        if ($this->verifier->isConfigured()) {
            PaymentWebhookEvent::where('provider', $this->verifier->store())->where('status', 'received')->where('received_at', '<', now()->subMinutes(30))
                ->eachById(fn (PaymentWebhookEvent $row) => ProcessStoreWebhook::dispatch($row->id));
        }
    }

    /** Pemeriksaan harian untuk semua yang masih bisa berubah. */
    public function open(): void
    {
        $this->check(fn (Builder $query) => $query->whereIn('state', StoreState::open())->where('updated_at', '>', now()->subDays(100)));
    }

    /** @param callable(Builder<StoreTransaction>): mixed $filter */
    private function check(callable $filter): void
    {
        if (! $this->verifier->isConfigured()) {
            return;
        }

        $query = StoreTransaction::query()->where('store', $this->verifier->store());
        $filter($query);
        $query->select('id')->eachById(fn (StoreTransaction $row) => CheckStorePurchase::dispatch($row->id));
    }
}
