<?php

namespace App\Modules\Subscription\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Subscription\Contracts\EntitlementGate;
use App\Modules\Subscription\Contracts\SubscriptionOverview;
use App\Modules\Subscription\Http\Resources\PlanResource;
use App\Modules\Subscription\Http\Resources\SubscriptionResource;
use App\Modules\Subscription\Models\Subscription;
use App\Modules\Subscription\Models\SubscriptionPlan;
use App\Modules\Subscription\Services\SubscriptionLifecycle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SubscriptionController extends Controller
{
    public function __construct(private readonly SubscriptionOverview $overview) {}

    /** Paket Free dan paket yang dijual, dari yang termurah. */
    public function plans(): AnonymousResourceCollection
    {
        return PlanResource::collection(
            SubscriptionPlan::forSale()->prepend(SubscriptionPlan::current(SubscriptionPlan::FREE)),
        );
    }

    /** Paket yang berlaku sekarang dan periode berikutnya yang sudah dibayar. */
    public function current(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->overview->of($this->user($request))]);
    }

    /** Berhenti diingatkan untuk memperpanjang. Akses tetap sampai `paid_until`. */
    public function cancel(Request $request, SubscriptionLifecycle $lifecycle): JsonResponse
    {
        $lifecycle->cancel($this->user($request), true);

        return $this->current($request);
    }

    /** Semua periode yang pernah dibayar, dari yang terbaru. */
    public function history(Request $request): AnonymousResourceCollection
    {
        return SubscriptionResource::collection(
            Subscription::with('plan')->where('user_id', $this->user($request)->id)->latest('id')->cursorPaginate(20),
        );
    }

    /** Hak yang berlaku sekarang, gabungan paket Free dan paket berbayar. */
    public function entitlements(Request $request, EntitlementGate $gate): JsonResponse
    {
        return response()->json(['data' => $gate->all($this->user($request))]);
    }

    private function user(Request $request): User
    {
        /** @var User */
        return $request->user();
    }
}
