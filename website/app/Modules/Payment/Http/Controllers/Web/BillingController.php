<?php

namespace App\Modules\Payment\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Payment\Actions\StartCheckout;
use App\Modules\Payment\Actions\SyncPayment;
use App\Modules\Payment\Contracts\GatewayFailure;
use App\Modules\Payment\Contracts\PaymentGateway;
use App\Modules\Payment\Enums\PaymentStatus;
use App\Modules\Payment\Http\Resources\PaymentResource;
use App\Modules\Payment\Models\PaymentTransaction;
use App\Modules\Subscription\Contracts\AiQuota;
use App\Modules\Subscription\Contracts\PlanPurchases;
use App\Modules\Subscription\Contracts\SubscriptionOverview;
use App\Support\Api\ApiException;
use App\Support\Props;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class BillingController extends Controller
{
    public function index(Request $request, SubscriptionOverview $overview, AiQuota $quota): Response
    {
        $user = $this->user($request);

        return Inertia::render('billing/index', [
            'subscription' => $overview->of($user),
            'quota' => $quota->summary($user)->toArray(),
            'payments' => PaymentTransaction::where('user_id', $user->id)->latest('id')->paginate(10)
                ->through(fn (PaymentTransaction $payment) => Props::of(new PaymentResource($payment))),
        ]);
    }

    /** Ringkasan sebelum pengguna pergi ke halaman Midtrans. */
    public function checkout(Request $request, string $plan, PlanPurchases $plans, PaymentGateway $gateway): Response|RedirectResponse
    {
        try {
            $quote = $plans->quote($this->user($request), $plan);
        } catch (ApiException $e) {
            Inertia::flash('toast', ['type' => 'info', 'message' => $e->getMessage()]);

            return redirect()->route($e->status === 404 ? 'pricing' : 'billing.index');
        }

        return Inertia::render('billing/checkout', [
            'quote' => $quote->toArray(),
            'isAvailable' => $gateway->isConfigured(),
        ]);
    }

    public function pay(Request $request, string $plan, StartCheckout $checkout): HttpResponse
    {
        $data = $request->validate(['request_id' => ['required', 'uuid']]);
        $payment = $checkout->handle($this->user($request), $plan, $data['request_id']);

        return $payment->isPayable() ? Inertia::location((string) $payment->checkout_url) : redirect()->route('billing.payments.show', $payment);
    }

    /** Juga alamat kembali dari Midtrans. Parameter status di URL-nya diabaikan. */
    public function payment(Request $request, PaymentTransaction $payment): Response
    {
        abort_unless($payment->user_id === $this->user($request)->id, 404);

        return Inertia::render('billing/payment', [
            'payment' => Props::of(new PaymentResource($payment)),
        ]);
    }

    public function verify(Request $request, PaymentTransaction $payment, SyncPayment $sync): RedirectResponse
    {
        abort_unless($payment->user_id === $this->user($request)->id, 404);

        if ($payment->status === PaymentStatus::Pending) {
            try {
                $sync->handle($payment);
            } catch (GatewayFailure $e) {
                // Halaman tetap menampilkan status terakhir; rekonsiliasi memeriksanya lagi.
                Log::warning('A payment could not be checked.', ['order' => $payment->order_id, 'error' => $e->getMessage()]);
            }
        }

        return back();
    }

    private function user(Request $request): User
    {
        /** @var User */
        return $request->user();
    }
}
