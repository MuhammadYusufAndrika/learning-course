<?php

namespace App\Modules\Payment\Actions;

use App\Modules\Payment\Contracts\GatewayFailure;
use App\Modules\Payment\Contracts\PaymentGateway;
use App\Modules\Payment\Enums\PaymentStatus;
use App\Modules\Payment\Models\PaymentTransaction;

/** Menanyakan status ke gateway. Isi webhook dan laporan dari browser hanya menjadi pemicunya. */
class SyncPayment
{
    public function __construct(
        private readonly PaymentGateway $gateway,
        private readonly ApplyGatewayStatus $apply,
    ) {}

    /**
     * @return bool false jika gateway belum mengenal tagihan ini
     *
     * @throws GatewayFailure
     */
    public function handle(PaymentTransaction $transaction): bool
    {
        $status = $this->gateway->fetchStatus($transaction->order_id);

        if ($status !== null) {
            $this->apply->handle($transaction, $status);

            return true;
        }

        if ($transaction->status === PaymentStatus::Pending && $transaction->expires_at->isPast()) {
            $this->apply->expire($transaction);
        }

        return false;
    }
}
