<?php

namespace App\Modules\Payment\Actions;

use App\Modules\Payment\Contracts\PaymentGateway;
use App\Modules\Payment\Enums\PaymentStatus;
use App\Modules\Payment\Jobs\CheckPayment;
use App\Modules\Payment\Jobs\ProcessWebhook;
use App\Modules\Payment\Models\PaymentTransaction;
use App\Modules\Payment\Models\PaymentWebhookEvent;

/** Pengaman untuk webhook yang tidak pernah sampai. */
class ReconcilePayments
{
    public function __construct(private readonly PaymentGateway $gateway) {}

    /** Tagihan yang belum dibayar, dan webhook yang tertinggal karena queue berhenti. */
    public function pending(): void
    {
        if (! $this->gateway->isConfigured()) {
            return;
        }

        PaymentTransaction::where('status', PaymentStatus::Pending)->where('created_at', '<', now()->subMinutes(15))
            ->eachById(fn (PaymentTransaction $row) => CheckPayment::dispatch($row->id));

        PaymentWebhookEvent::where('provider', $this->gateway->code())->where('status', 'received')->where('received_at', '<', now()->subMinutes(30))
            ->eachById(fn (PaymentWebhookEvent $row) => ProcessWebhook::dispatch($row->id));
    }

    /** Membandingkan yang sudah selesai, supaya refund atau pembayaran terlambat tidak terlewat. */
    public function recent(): void
    {
        if (! $this->gateway->isConfigured()) {
            return;
        }

        PaymentTransaction::whereNot('status', PaymentStatus::Pending)->whereNotNull('checkout_url')
            ->where('updated_at', '>', now()->subHours(48))
            ->eachById(fn (PaymentTransaction $row) => CheckPayment::dispatch($row->id));
    }
}
