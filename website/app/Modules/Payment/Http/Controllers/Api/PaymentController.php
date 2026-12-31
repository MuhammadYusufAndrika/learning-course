<?php

namespace App\Modules\Payment\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Payment\Actions\StartCheckout;
use App\Modules\Payment\Actions\SyncPayment;
use App\Modules\Payment\Contracts\GatewayFailure;
use App\Modules\Payment\Http\Resources\PaymentResource;
use App\Modules\Payment\Models\PaymentTransaction;
use App\Support\Api\ApiException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class PaymentController extends Controller
{
    /**
     * Membuat tagihan untuk satu paket. Buka `checkout_url` di browser untuk membayar.
     * Paketnya baru aktif setelah server menerima bukti bayar dari gateway.
     */
    public function subscribe(Request $request, StartCheckout $checkout): JsonResponse
    {
        $data = $request->validate(['plan' => ['required', 'string', 'max:50']]);

        return $this->created($checkout->handle($this->user($request), $data['plan'], $this->key($request)));
    }

    /** Membayar ulang tagihan yang gagal atau kedaluwarsa, dengan harga yang berlaku sekarang. */
    public function retry(Request $request, StartCheckout $checkout): JsonResponse
    {
        $data = $request->validate(['payment_id' => ['required', 'string', 'max:26']]);
        $payment = PaymentTransaction::where('user_id', $this->user($request)->id)->where('public_id', $data['payment_id'])->firstOrFail();

        return $this->created($payment->isPayable() ? $payment : $checkout->handle($this->user($request), $payment->plan_code, $this->key($request)));
    }

    /** Riwayat pembayaran, dari yang terbaru. */
    public function index(Request $request): AnonymousResourceCollection
    {
        return PaymentResource::collection(
            PaymentTransaction::where('user_id', $this->user($request)->id)->latest('id')->cursorPaginate(20),
        );
    }

    /** Satu pembayaran. */
    public function show(Request $request, PaymentTransaction $payment): PaymentResource
    {
        $this->authorizeOwner($request, $payment);

        return new PaymentResource($payment);
    }

    /** Meminta server menanyakan status terbaru ke gateway. Panggil setelah pengguna kembali dari halaman pembayaran. */
    public function verify(Request $request, PaymentTransaction $payment, SyncPayment $sync): PaymentResource
    {
        $this->authorizeOwner($request, $payment);

        try {
            $sync->handle($payment);
        } catch (GatewayFailure $e) {
            Log::warning('A payment could not be checked.', ['order' => $payment->order_id, 'error' => $e->getMessage()]);

            throw new ApiException('provider_unavailable', 503, __('The payment status cannot be checked right now. We keep checking in the background.'));
        }

        return new PaymentResource($payment->refresh());
    }

    private function created(PaymentTransaction $payment): JsonResponse
    {
        return (new PaymentResource($payment))->response()->setStatusCode(201);
    }

    private function key(Request $request): string
    {
        $key = (string) $request->header('Idempotency-Key');
        Validator::make(['Idempotency-Key' => $key], ['Idempotency-Key' => ['required', 'uuid']])->validate();

        return $key;
    }

    private function authorizeOwner(Request $request, PaymentTransaction $payment): void
    {
        abort_unless($payment->user_id === $this->user($request)->id, 404);
    }

    private function user(Request $request): User
    {
        /** @var User */
        return $request->user();
    }
}
