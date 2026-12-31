<?php

namespace App\Modules\Payment\Actions;

use App\Models\User;
use App\Modules\Payment\Enums\RefundStatus;
use App\Modules\Payment\Models\PaymentTransaction;
use App\Modules\Payment\Models\Refund;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Belum ada uang yang dikembalikan sampai permintaannya disetujui. */
class RequestRefund
{
    public function handle(PaymentTransaction $transaction, int $amount, string $reason, User $actor): Refund
    {
        return DB::transaction(function () use ($transaction, $amount, $reason, $actor): Refund {
            $row = PaymentTransaction::whereKey($transaction->id)->lockForUpdate()->firstOrFail();

            if ($amount > $row->refundable()) {
                throw ValidationException::withMessages(['amount' => __('The amount is more than what is left to refund.')]);
            }

            return $row->refunds()->create([
                'amount' => $amount,
                'reason' => $reason,
                'status' => RefundStatus::Requested,
                'refund_key' => 'R'.Str::ulid(),
                'requested_by' => $actor->id,
            ]);
        });
    }
}
