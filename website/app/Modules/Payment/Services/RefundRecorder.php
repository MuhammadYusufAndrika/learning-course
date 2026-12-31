<?php

namespace App\Modules\Payment\Services;

use App\Modules\Payment\Enums\PaymentStatus;
use App\Modules\Payment\Enums\RefundStatus;
use App\Modules\Payment\Events\PaymentRefunded;
use App\Modules\Payment\Models\PaymentTransaction;
use App\Modules\Payment\Models\Refund;
use App\Modules\Subscription\Contracts\PlanPurchases;

class RefundRecorder
{
    public function __construct(private readonly PlanPurchases $plans) {}

    /** Panggil di dalam transaksi database dengan baris `$transaction` terkunci. */
    public function complete(PaymentTransaction $transaction, Refund $refund): void
    {
        if ($refund->status === RefundStatus::Completed) {
            return;
        }

        $refund->update(['status' => RefundStatus::Completed, 'processed_at' => now(), 'error' => null]);
        $total = (int) $transaction->refunds()->where('status', RefundStatus::Completed)->sum('amount');
        $isFull = $total >= $transaction->amount;
        $transaction->fill([
            'refunded_amount' => min($total, $transaction->amount),
            'status' => $isFull ? PaymentStatus::Refunded : PaymentStatus::PartiallyRefunded,
        ])->save();

        if ($isFull && $transaction->subscription_id !== null) {
            $this->plans->refund($transaction->subscription_id);
        }

        PaymentRefunded::dispatch($transaction->user_id, $transaction->public_id, $transaction->plan_name, $refund->amount, $transaction->currency, $isFull);
    }
}
