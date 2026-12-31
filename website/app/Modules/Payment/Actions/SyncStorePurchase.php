<?php

namespace App\Modules\Payment\Actions;

use App\Models\User;
use App\Modules\Payment\Contracts\GatewayFailure;
use App\Modules\Payment\Contracts\StorePurchase;
use App\Modules\Payment\Contracts\StoreVerifier;
use App\Modules\Payment\Enums\StoreState;
use App\Modules\Payment\Models\StoreProduct;
use App\Modules\Payment\Models\StoreTransaction;
use App\Modules\Subscription\Contracts\AppliedPeriod;
use App\Modules\Subscription\Contracts\StorePeriod;
use App\Modules\Subscription\Contracts\StoreSubscriptions;
use App\Modules\Subscription\Enums\StoreAccess;
use App\Support\Api\ApiException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/** Menyamakan satu pembelian store dengan jawaban store, lalu membuka atau menutup aksesnya. */
class SyncStorePurchase
{
    public function __construct(
        private readonly StoreVerifier $verifier,
        private readonly StoreSubscriptions $subscriptions,
    ) {}

    /**
     * @param  User|null  $user  pengguna yang mengirim token dari aplikasi; null jika dipicu webhook atau rekonsiliasi
     * @param  bool  $isVoided  store menyatakan uangnya sudah dikembalikan
     * @return StoreTransaction|null null jika pembeliannya tidak dikenal
     *
     * @throws ApiException|GatewayFailure
     */
    public function handle(string $token, ?User $user = null, bool $isVoided = false): ?StoreTransaction
    {
        return Cache::lock('store-purchase:'.StoreTransaction::hash($token), 60)
            ->block(20, fn () => $this->sync($token, $user, $isVoided));
    }

    private function sync(string $token, ?User $user, bool $isVoided): ?StoreTransaction
    {
        $store = $this->verifier->store();
        $known = StoreTransaction::forToken($store, $token);
        self::ensureOwner($user, $known?->user);
        $purchase = $this->verifier->find($token);

        if ($purchase === null) {
            return null;
        }

        $previous = $purchase->previousToken === null ? null : StoreTransaction::forToken($store, $purchase->previousToken);
        $tagged = $purchase->accountId === null ? null : User::withTrashed()->where('public_id', $purchase->accountId)->first();
        self::ensureOwner($user, $tagged);
        $owner = $known->user ?? $tagged ?? $previous->user ?? $user;

        if ($owner === null) {
            return null;
        }

        $product = $this->product($purchase->productId, $purchase->basePlanId);
        $transaction = $known ?? new StoreTransaction(['store' => $store, 'purchase_token_hash' => StoreTransaction::hash($token), 'purchase_token' => $token]);
        $transaction->fill([
            'user_id' => $owner->id,
            'store_product_id' => $product->id,
            'state' => $purchase->state,
            'expires_at' => $purchase->expiresAt,
            'is_renewing' => $purchase->isRenewing,
            'is_test' => $purchase->isTest,
            'raw' => $purchase->raw,
            'checked_at' => now(),
            'problem' => null,
        ]);

        try {
            DB::transaction(function () use ($transaction, $purchase, $product, $previous, $isVoided): void {
                if ($purchase->state !== StoreState::Pending) {
                    $applied = $this->apply($transaction, $purchase, $product, $previous, $isVoided);
                    $transaction->subscription_id = $applied->subscriptionId;
                    $transaction->last_order_id = $applied->isSettled ? $purchase->orderId : $transaction->last_order_id;
                    // Periodenya pindah ke pembelian yang baru, jadi berakhirnya yang lama tidak lagi menutup akses.
                    $previous?->update(['subscription_id' => null]);
                }

                $transaction->save();
            });
        } catch (ApiException $e) {
            // Sengaja tidak di-acknowledge, jadi store mengembalikan uangnya.
            $transaction->fill(['problem' => 'conflict'])->save();
            Log::warning('A store purchase was not used because another plan is running.', ['transaction' => $transaction->id]);

            throw $e;
        }

        $this->acknowledge($transaction, $purchase, $token);

        return $transaction;
    }

    private function apply(StoreTransaction $transaction, StorePurchase $purchase, StoreProduct $product, ?StoreTransaction $previous, bool $isVoided): AppliedPeriod
    {
        $lastOrder = $transaction->last_order_id ?? $previous?->last_order_id;

        return $this->subscriptions->apply(
            $transaction->user_id,
            $transaction->subscription_id ?? $previous?->subscription_id,
            new StorePeriod(
                $transaction->store,
                $product->plan_code,
                $purchase->expiresAt === null ? StoreAccess::None : $purchase->state->access(),
                $purchase->expiresAt ?? now()->toImmutable(),
                $purchase->isRenewing,
                $purchase->orderId !== null && $purchase->orderId !== $lastOrder,
                $purchase->next === null ? null : $this->product($purchase->next['product_id'], $purchase->next['base_plan_id'])->plan_code,
                $isVoided,
            ),
        );
    }

    private function acknowledge(StoreTransaction $transaction, StorePurchase $purchase, string $token): void
    {
        if ($transaction->acknowledged_at !== null || $transaction->subscription_id === null || $purchase->state->access() === StoreAccess::None) {
            return;
        }

        if (! $purchase->isAcknowledged) {
            try {
                $this->verifier->acknowledge($token, $purchase->productId);
            } catch (GatewayFailure $e) {
                // Aksesnya sudah diberikan. Rekonsiliasi mencoba lagi sebelum batas tiga hari.
                Log::warning('A store purchase could not be acknowledged yet.', ['transaction' => $transaction->id, 'error' => $e->getMessage()]);

                return;
            }
        }

        $transaction->update(['acknowledged_at' => now()]);
    }

    private function product(string $productId, string $basePlanId): StoreProduct
    {
        return StoreProduct::where('store', $this->verifier->store())->where('product_id', $productId)->where('base_plan_id', $basePlanId)->first()
            ?? throw new GatewayFailure("Store product $productId / $basePlanId is not linked to a plan.");
    }

    private static function ensureOwner(?User $user, ?User $owner): void
    {
        if ($user !== null && $owner !== null && ! $owner->is($user)) {
            throw new ApiException('purchase_of_another_account', 409, __('This purchase belongs to another account. Sign in with the account that bought it.'));
        }
    }
}
