<?php

namespace App\Modules\Payment\Actions;

use App\Models\User;
use App\Modules\Payment\Contracts\CheckoutRequest;
use App\Modules\Payment\Contracts\GatewayFailure;
use App\Modules\Payment\Contracts\PaymentGateway;
use App\Modules\Payment\Enums\PaymentProblem;
use App\Modules\Payment\Enums\PaymentStatus;
use App\Modules\Payment\Models\PaymentTransaction;
use App\Modules\Subscription\Contracts\PlanPurchases;
use App\Support\Api\ApiException;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class StartCheckout
{
    public function __construct(
        private readonly PaymentGateway $gateway,
        private readonly PlanPurchases $plans,
    ) {}

    /**
     * Membuat tagihan dan halaman pembayarannya. Tagihan yang masih terbuka untuk paket
     * yang sama dipakai lagi, supaya pengguna tidak membayar dua kali.
     */
    public function handle(User $user, string $planCode, string $key): PaymentTransaction
    {
        if (! $this->gateway->isConfigured()) {
            throw self::unavailable();
        }

        try {
            return Cache::lock("checkout:{$user->id}", 40)->block(20, fn () => $this->open($user, $planCode, $key));
        } catch (LockTimeoutException) {
            throw self::unavailable();
        }
    }

    private function open(User $user, string $planCode, string $key): PaymentTransaction
    {
        $transaction = PaymentTransaction::where('user_id', $user->id)->where('idempotency_key', $key)->first()
            ?? $this->reusable($user, $planCode)
            ?? $this->create($user, $planCode, $key);

        if ($transaction->plan_code !== $planCode) {
            throw new ApiException('idempotency_key_reused', 409, __('This request was already used for another plan. Reload the page and try again.'));
        }

        if ($transaction->status === PaymentStatus::Pending && $transaction->checkout_url === null) {
            $this->requestPage($user, $transaction);
        }

        return $transaction;
    }

    private function reusable(User $user, string $planCode): ?PaymentTransaction
    {
        $quote = $this->plans->quote($user, $planCode);

        return PaymentTransaction::where('user_id', $user->id)->where('subscription_plan_id', $quote->planId)
            ->where('status', PaymentStatus::Pending)->where('kind', $quote->kind)->where('amount', $quote->price)
            ->whereNotNull('checkout_url')->where('expires_at', '>', now()->addHour())->latest('id')->first();
    }

    private function create(User $user, string $planCode, string $key): PaymentTransaction
    {
        $quote = $this->plans->quote($user, $planCode);
        $id = (string) Str::ulid();

        return PaymentTransaction::create([
            'public_id' => $id,
            'user_id' => $user->id,
            'subscription_plan_id' => $quote->planId,
            'kind' => $quote->kind,
            'plan_code' => $quote->planCode,
            'plan_name' => $quote->planName,
            'provider' => $this->gateway->code(),
            'order_id' => "GC-$id",
            'amount' => $quote->price,
            'currency' => $quote->currency,
            'status' => PaymentStatus::Pending,
            'idempotency_key' => $key,
            'expires_at' => now()->addHours(config()->integer('payment.checkout_hours')),
        ])->refresh();
    }

    private function requestPage(User $user, PaymentTransaction $transaction): void
    {
        try {
            $transaction->update(['checkout_url' => $this->gateway->createCheckout(new CheckoutRequest(
                $transaction->order_id,
                $transaction->amount,
                $transaction->plan_code,
                __(':plan plan, 1 month', ['plan' => $transaction->plan_name]),
                $user->name,
                $user->email,
                $transaction->created_at,
                config()->integer('payment.checkout_hours'),
                route('billing.payments.show', $transaction),
            ))]);
        } catch (GatewayFailure $e) {
            Log::error('A payment page could not be created.', ['order' => $transaction->order_id, 'error' => $e->getMessage()]);
            $transaction->update(['status' => PaymentStatus::Failed, 'problem' => PaymentProblem::GatewayError]);

            throw self::unavailable();
        }
    }

    private static function unavailable(): ApiException
    {
        return new ApiException('payment_unavailable', 503, __('Payment is not available right now. You have not been charged.'));
    }
}
