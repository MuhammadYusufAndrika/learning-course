<?php

namespace App\Modules\Administration\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Administration\Services\AuditLogger;
use App\Modules\Payment\Models\PaymentTransaction;
use App\Modules\Payment\Models\StoreTransaction;
use App\Modules\Subscription\Enums\SubscriptionStatus;
use App\Modules\Subscription\Models\Subscription;
use App\Modules\Subscription\Models\SubscriptionEvent;
use App\Modules\Subscription\Models\SubscriptionPlan;
use App\Modules\Subscription\Services\SubscriptionLifecycle;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class SubscriptionController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->limit(100, '')->toString();
        $status = SubscriptionStatus::tryFrom($request->string('status')->toString());
        $plan = $request->string('plan')->limit(50, '')->toString();

        return Inertia::render('admin/subscriptions/index', [
            'subscriptions' => Subscription::with(['plan', 'user'])
                ->when($search !== '', function (Builder $query) use ($search): void {
                    $like = '%'.addcslashes($search, '%_\\').'%';
                    $query->whereHas('user', fn (Builder $q) => $q->where('name', 'like', $like)->orWhere('email', 'like', $like));
                })
                ->when($status, fn (Builder $query) => $query->where('status', $status))
                ->when($plan !== '', fn (Builder $query) => $query->whereRelation('plan', 'code', $plan))
                ->latest('id')->paginate(20)->withQueryString()
                ->through(fn (Subscription $row) => self::row($row)),
            'filters' => ['search' => $search, 'status' => $status->value ?? '', 'plan' => $plan],
            'statuses' => array_column(SubscriptionStatus::cases(), 'value'),
            'plans' => SubscriptionPlan::latestVersions()->where('price', '>', 0)->map(fn (SubscriptionPlan $row) => ['code' => $row->code, 'name' => $row->name])->values(),
        ]);
    }

    public function show(Request $request, Subscription $subscription): Response
    {
        $payment = $request->user()?->can('transactions.view') ? PaymentTransaction::where('subscription_id', $subscription->id)->first() : null;
        $purchase = StoreTransaction::where('subscription_id', $subscription->id)->latest('id')->first();

        return Inertia::render('admin/subscriptions/show', [
            'subscription' => [
                ...self::row($subscription),
                'plan_version' => $subscription->plan->version,
                'source' => $subscription->source,
                'canceled_at' => $subscription->canceled_at?->toIso8601String(),
            ],
            'payment' => $payment === null ? null : ['id' => $payment->public_id, 'order_id' => $payment->order_id],
            'purchase' => $purchase === null ? null : [
                'order_id' => $purchase->last_order_id,
                'state' => $purchase->state->value,
                'is_renewing' => $purchase->is_renewing,
                'is_test' => $purchase->is_test,
                'checked_at' => $purchase->checked_at->toIso8601String(),
            ],
            'events' => $subscription->events()->with('actor')->get()->map(fn (SubscriptionEvent $event) => [
                'type' => $event->type,
                'to' => $event->to_status,
                'actor' => $event->actor?->name,
                'reason' => $event->data['reason'] ?? null,
                'created_at' => $event->created_at->toIso8601String(),
            ]),
        ]);
    }

    public function status(Request $request, Subscription $subscription, SubscriptionLifecycle $lifecycle, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate(['suspended' => ['required', 'boolean'], 'reason' => ['required', 'string', 'max:255']]);
        /** @var User $actor */
        $actor = $request->user();

        DB::transaction(function () use ($subscription, $lifecycle, $audit, $data, $actor): void {
            $before = $subscription->status->value;
            $lifecycle->suspend($subscription, (bool) $data['suspended'], $data['reason'], $actor);
            $audit->record('subscription.status_changed', $subscription, ['status' => $before], ['status' => $subscription->status->value, 'reason' => $data['reason']]);
        });
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Subscription updated.')]);

        return back();
    }

    /** @return array<string, mixed> */
    public static function row(Subscription $row): array
    {
        return [
            'id' => $row->public_id,
            'user' => ['id' => $row->user?->public_id, 'name' => $row->user?->name, 'email' => $row->user?->email],
            'plan' => $row->plan->name,
            'status' => $row->status->value,
            'starts_at' => $row->starts_at->toIso8601String(),
            'ends_at' => $row->ends_at->toIso8601String(),
        ];
    }
}
