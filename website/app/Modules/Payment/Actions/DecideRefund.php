<?php

namespace App\Modules\Payment\Actions;

use App\Models\User;
use App\Modules\Payment\Contracts\GatewayFailure;
use App\Modules\Payment\Contracts\PaymentGateway;
use App\Modules\Payment\Enums\RefundStatus;
use App\Modules\Payment\Models\PaymentTransaction;
use App\Modules\Payment\Models\Refund;
use App\Modules\Payment\Services\RefundRecorder;
use App\Support\Api\ApiException;
use Illuminate\Support\Facades\DB;

class DecideRefund
{
    public function __construct(
        private readonly PaymentGateway $gateway,
        private readonly RefundRecorder $recorder,
    ) {}

    public function reject(Refund $refund, User $actor): void
    {
        $this->claim($refund, RefundStatus::Rejected, $actor);
    }

    /** Uangnya sudah dikirim sendiri, misalnya lewat transfer bank. */
    public function completeManually(Refund $refund, User $actor): void
    {
        DB::transaction(function () use ($refund, $actor): void {
            $transaction = $this->lock($refund);
            $this->claim($refund, RefundStatus::Processing, $actor);
            $refund->update(['is_manual' => true]);
            $this->recorder->complete($transaction, $refund);
        });
    }

    /** @return bool false jika gateway menolak; alasannya ada di `error` dan permintaannya bisa dicoba lagi */
    public function approve(Refund $refund, User $actor): bool
    {
        if (! $this->gateway->canRefund($refund->transaction?->method)) {
            throw new ApiException('refund_not_supported', 409, __('This payment method cannot be refunded automatically. Send the money yourself, then mark it as sent.'));
        }

        $this->claim($refund, RefundStatus::Processing, $actor);

        try {
            $this->gateway->refund((string) $refund->transaction?->order_id, $refund->refund_key, $refund->amount, $refund->reason);
        } catch (GatewayFailure $e) {
            Refund::whereKey($refund->id)->where('status', RefundStatus::Processing)
                ->update(['status' => RefundStatus::Failed, 'error' => mb_substr($e->getMessage(), 0, 500)]);
            $refund->refresh();

            return $refund->status === RefundStatus::Completed;
        }

        DB::transaction(function () use ($refund): void {
            $transaction = $this->lock($refund);
            $this->recorder->complete($transaction, $refund->refresh());
        });

        return true;
    }

    /** Perubahan bersyarat supaya dua admin tidak memutuskan permintaan yang sama. */
    private function claim(Refund $refund, RefundStatus $status, User $actor): void
    {
        $claimed = Refund::whereKey($refund->id)
            ->where(fn ($q) => $q->whereIn('status', [RefundStatus::Requested, RefundStatus::Failed])
                // Server berhenti di tengah permintaan. `refund_key` yang sama mencegah pengembalian ganda.
                ->orWhere(fn ($q) => $q->where('status', RefundStatus::Processing)->where('updated_at', '<', now()->subMinutes(2))))
            ->update(['status' => $status, 'decided_by' => $actor->id, 'updated_at' => now()]);

        if ($claimed !== 1) {
            throw new ApiException('refund_already_decided', 409, __('This refund has already been decided. Reload the page.'));
        }

        $refund->refresh();
    }

    private function lock(Refund $refund): PaymentTransaction
    {
        $userId = PaymentTransaction::whereKey($refund->payment_transaction_id)->value('user_id');
        User::withTrashed()->whereKey($userId)->lockForUpdate()->value('id');

        return PaymentTransaction::whereKey($refund->payment_transaction_id)->lockForUpdate()->firstOrFail();
    }
}
