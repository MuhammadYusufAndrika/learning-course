<?php

namespace App\Modules\Subscription\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Subscription\Contracts\SubscriptionOverview;
use App\Modules\Subscription\Http\Resources\PlanResource;
use App\Modules\Subscription\Models\SubscriptionPlan;
use App\Modules\Subscription\Services\SubscriptionLifecycle;
use App\Support\Props;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PlanController extends Controller
{
    /** Terbuka tanpa akun. */
    public function pricing(Request $request, SubscriptionLifecycle $lifecycle, SubscriptionOverview $overview): Response
    {
        $user = $request->user();

        return Inertia::render('pricing', [
            'plans' => Props::of(PlanResource::collection(
                SubscriptionPlan::forSale()->prepend(SubscriptionPlan::current(SubscriptionPlan::FREE)),
            )),
            'subscription' => $user === null ? null : $overview->of($user),
            'options' => $user === null ? null : $lifecycle->options($user),
        ]);
    }

    public function cancel(Request $request, SubscriptionLifecycle $lifecycle): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $canceled = (bool) $request->validate(['canceled' => ['required', 'boolean']])['canceled'];
        $lifecycle->cancel($user, $canceled);
        Inertia::flash('toast', ['type' => 'success', 'message' => $canceled
            ? __('We will not remind you to renew. Your plan works until the end date.')
            : __('We will remind you before your plan ends.')]);

        return back();
    }
}
