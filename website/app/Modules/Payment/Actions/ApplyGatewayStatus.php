<?php

namespace App\Modules\Payment\Actions;

use App\Models\User;
use App\Modules\Payment\Contracts\GatewayStatus;
use App\Modules\Payment\Enums\PaymentProblem;
use App\Modules\Payment\Enums\PaymentStatus;
use App\Modules\Payment\Enums\RefundStatus;
use App\Modules\Payment\Events\PaymentFailed;
use App\Modules\Payment\Events\PaymentNeedsReview;
use App\Modules\Payment\Events\PaymentSucceeded;
use App\Modules\Payment\Models\PaymentTransaction;
use App\Modules\Payment\Models\Refund;
use App\Modules\Payment\Services\RefundRecorder;
use App\Modules\Subscription\Contracts\PlanPurchases;
use Illuminate\Support\Facades\DB;

/** Satu-satunya tempat yang mengubah status pembayaran dari jawaban gateway. */
class ApplyGatewayStatus
{
    public function __construct(
        private readonly PlanPurchases $plans,
        private readonly RefundRecorder $refunds,
    ) {}

    /** Aman dipanggil berkali-kali dan bersamaan: satu pembayaran hanya mengaktifkan satu periode. */
    public function handle(PaymentTransaction $transaction, GatewayStatus $gateway): void
    {
        $this->locked($transaction, function (PaymentTransaction $row) use ($gateway): void {
            if ($gateway->amount !== $row->amount || $gateway->currency !== $row->currency) {
                $this->flag($row, PaymentProblem::Mismatch);

                return;
            }

            // Jawaban lama tidak boleh mengganti catatan pembayaran yang sudah diterima.
            if ($gateway->status->isPaid() || ! $row->status->isPaid()) {
                $row->provider_transaction_id = $gateway->transactionId ?: $row->provider_transaction_id;
                $row->method = $gateway->method ?? $row->method;
            }

            if ($gateway->problem !== null) {
                $this->flag($row, $gateway->problem);
            } elseif (in_array($row->problem, [PaymentProblem::Challenge, PaymentProblem::GatewayError], true)) {
                $row->problem = null;
            }

            $this->advance($row, $gateway);

            foreach ($gateway->refunds as $refund) {
                $this->recordRefund($row, $refund['key'], $refund['amount']);
            }
        });
    }

    /** Batas waktunya lewat dan gateway tidak mengenal pembayarannya. */
    public function expire(PaymentTransaction $transaction): void
    {
        $this->locked($transaction, function (PaymentTransaction $row): void {
            if ($row->status->canBecome(PaymentStatus::Expired)) {
                $this->fail($row, PaymentStatus::Expired);
            }
        });
    }

    /** @param callable(PaymentTransaction): void $change */
    private function locked(PaymentTransaction $transaction, callable $change): void
    {
        DB::transaction(function () use ($transaction, $change): void {
            // Urutan kuncinya sama dengan modul Subscription: pengguna dulu.
            User::withTrashed()->whereKey($transaction->user_id)->lockForUpdate()->value('id');
            $row = PaymentTransaction::whereKey($transaction->id)->lockForUpdate()->firstOrFail();
            $change($row);
            $row->save();
        });

        $transaction->refresh();
    }

    private function advance(PaymentTransaction $row, GatewayStatus $gateway): void
    {
        if (! $row->status->canBecome($gateway->status)) {
            return;
        }

        if ($gateway->status !== PaymentStatus::Paid) {
            $this->fail($row, $gateway->status);

            return;
        }

        $period = $this->plans->start($row->user_id, $row->subscription_plan_id);
        $row->fill([
            'status' => PaymentStatus::Paid,
            'paid_at' => $gateway->paidAt ?? now(),
            'subscription_id' => $period->subscriptionId,
            // Keadaan saat uangnya diterima, yang bisa berbeda dari saat checkout.
            'kind' => $period->kind,
        ]);
        PaymentSucceeded::dispatch($row->user_id, $row->public_id, $row->plan_name, $row->amount, $row->currency, $period->kind, $period->startsAt, $period->endsAt);
    }

    private function fail(PaymentTransaction $row, PaymentStatus $status): void
    {
        $row->status = $status;
        PaymentFailed::dispatch($row->user_id, $row->public_id, $row->plan_name, $status === PaymentStatus::Expired);
    }

    private function recordRefund(PaymentTransaction $row, string $key, int $amount): void
    {
        /** @var Refund $refund */
        $refund = $row->refunds()->where('refund_key', $key)->first() ?? $row->refunds()->create([
            'refund_key' => $key,
            'amount' => $amount,
            'reason' => 'Refunded outside this application',
            'status' => RefundStatus::Processing,
        ]);
        $this->refunds->complete($row, $refund);
    }

    private function flag(PaymentTransaction $row, PaymentProblem $problem): void
    {
        if ($row->problem !== $problem) {
            $row->problem = $problem;
            PaymentNeedsReview::dispatch($row->public_id, $row->order_id, $problem);
        }
    }
}
