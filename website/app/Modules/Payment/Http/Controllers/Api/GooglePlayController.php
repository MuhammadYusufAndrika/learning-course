<?php

namespace App\Modules\Payment\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Payment\Actions\SyncStorePurchase;
use App\Modules\Payment\Contracts\GatewayFailure;
use App\Modules\Payment\Contracts\StoreVerifier;
use App\Modules\Payment\Http\Resources\StorePurchaseResource;
use App\Modules\Payment\Models\StoreProduct;
use App\Modules\Subscription\Contracts\StoreSubscriptions;
use App\Support\Api\ApiException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class GooglePlayController extends Controller
{
    public function __construct(private readonly StoreVerifier $verifier) {}

    /**
     * Paket yang bisa dibeli di Google Play oleh pengguna ini. Harganya dibaca aplikasi dari Google Play.
     *
     * `account_id` harus dititipkan aplikasi saat membeli, supaya pembeliannya terikat ke akun ini.
     */
    public function options(Request $request, StoreSubscriptions $subscriptions): JsonResponse
    {
        $user = $this->user($request);
        $options = $subscriptions->storeOptions($user, $this->verifier->store());
        $products = StoreProduct::where('store', $this->verifier->store())->where('is_active', true)->get()->keyBy('plan_code');

        return response()->json(['data' => [
            'is_configured' => $this->verifier->isConfigured() && $products->isNotEmpty(),
            'account_id' => $user->public_id,
            /** Alasan tidak bisa membeli: `web`, `apple`, `suspended`, atau null. */
            'blocked_by' => $options['blocked_by'],
            'products' => collect($options['actions'])->filter(fn (string $action, string $code) => $products->has($code))
                ->map(fn (string $action, string $code) => [
                    'plan_code' => $code,
                    'product_id' => (string) $products[$code]->product_id,
                    'base_plan_id' => (string) $products[$code]->base_plan_id,
                    /** `buy`, `current`, `upgrade`, atau `downgrade`. */
                    'action' => $action,
                ])->values()->all(),
        ]]);
    }

    /**
     * Memeriksa pembelian ke Google Play, lalu membuka paketnya. Aman dikirim berulang untuk token yang sama,
     * juga untuk memulihkan pembelian.
     */
    public function store(Request $request, SyncStorePurchase $sync): JsonResponse
    {
        $data = $request->validate(['purchase_token' => ['required', 'string', 'max:2000']]);

        if (! $this->verifier->isConfigured()) {
            throw new ApiException('store_not_configured', 503, __('Purchases in the app are not available yet.'));
        }

        try {
            $transaction = $sync->handle($data['purchase_token'], $this->user($request));
        } catch (GatewayFailure $e) {
            Log::error('A Google Play purchase could not be checked.', ['error' => $e->getMessage()]);

            throw new ApiException('provider_unavailable', 503, __('Google Play cannot confirm your purchase right now. We try again automatically, and you are not charged twice.'));
        }

        if ($transaction === null) {
            throw new ApiException('purchase_not_found', 422, __('Google Play does not know this purchase.'));
        }

        return (new StorePurchaseResource($transaction))->response()->setStatusCode(200);
    }

    private function user(Request $request): User
    {
        /** @var User */
        return $request->user();
    }
}
