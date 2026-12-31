<?php

namespace App\Modules\Administration\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Administration\Services\AuditLogger;
use App\Modules\Administration\Services\CsvDownload;
use App\Modules\Administration\Services\TransactionFilter;
use App\Modules\Payment\Actions\SyncPayment;
use App\Modules\Payment\Contracts\GatewayFailure;
use App\Modules\Payment\Contracts\PaymentGateway;
use App\Modules\Payment\Enums\PaymentStatus;
use App\Modules\Payment\Jobs\ProcessWebhook;
use App\Modules\Payment\Models\PaymentTransaction;
use App\Modules\Payment\Models\PaymentWebhookEvent;
use App\Modules\Payment\Models\Refund;
use App\Modules\Subscription\Models\Subscription;
use App\Modules\Subscription\Models\SubscriptionPlan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TransactionController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(Request $request, PaymentGateway $gateway): Response
    {
        $filter = TransactionFilter::from($request);

        return Inertia::render('admin/transactions/index', [
            'transactions' => $filter->query()->latest('id')->paginate(20)->withQueryString()->through(fn (PaymentTransaction $row) => self::row($row)),
            'filters' => $filter->toArray(),
            'statuses' => array_column(PaymentStatus::cases(), 'value'),
            'plans' => SubscriptionPlan::latestVersions()->where('price', '>', 0)->map(fn (SubscriptionPlan $row) => ['code' => $row->code, 'name' => $row->name])->values(),
            'openRefunds' => Refund::with('transaction.user')->whereIn('status', ['requested', 'failed', 'processing'])->oldest('id')->limit(20)->get()
                ->map(fn (Refund $row) => [
                    'id' => $row->public_id,
                    'transaction_id' => $row->transaction?->public_id,
                    'user' => $row->transaction?->user?->name,
                    'amount' => $row->amount,
                    'currency' => $row->transaction?->currency,
                    'status' => $row->status->value,
                ]),
            'isConfigured' => $gateway->isConfigured(),
            'isProduction' => config()->boolean('payment.midtrans.is_production'),
        ]);
    }

    public function show(PaymentTransaction $transaction, PaymentGateway $gateway): Response
    {
        return Inertia::render('admin/transactions/show', [
            'transaction' => [
                ...self::row($transaction),
                'kind' => $transaction->kind->value,
                'provider' => $transaction->provider,
                'provider_transaction_id' => $transaction->provider_transaction_id,
                'expires_at' => $transaction->expires_at->toIso8601String(),
                'subscription_id' => Subscription::whereKey($transaction->subscription_id)->value('public_id'),
                'refundable' => $transaction->refundable(),
                'refunds_automatically' => $gateway->canRefund($transaction->method),
            ],
            'refunds' => $transaction->refunds()->with(['requester', 'decider'])->get()->map(fn (Refund $row) => [
                'id' => $row->public_id,
                'amount' => $row->amount,
                'reason' => $row->reason,
                'status' => $row->status->value,
                'is_manual' => $row->is_manual,
                'error' => $row->error,
                'requested_by' => $row->requester?->name,
                'decided_by' => $row->decider?->name,
                'created_at' => $row->created_at->toIso8601String(),
                'processed_at' => $row->processed_at?->toIso8601String(),
            ]),
            'webhooks' => $transaction->webhookEvents()->limit(50)->get()->map(fn (PaymentWebhookEvent $row) => [
                'id' => $row->id,
                'event' => $row->event,
                'status' => $row->status,
                'attempts' => $row->attempts,
                'error' => $row->error,
                'received_at' => $row->received_at->toIso8601String(),
                'processed_at' => $row->processed_at?->toIso8601String(),
            ]),
        ]);
    }

    /** Menanyakan status terbaru ke Midtrans sekarang juga. */
    public function check(PaymentTransaction $transaction, SyncPayment $sync): RedirectResponse
    {
        $before = $transaction->status->value;

        try {
            $isKnown = $sync->handle($transaction);
        } catch (GatewayFailure $e) {
            throw ValidationException::withMessages(['check' => $e->getMessage()]);
        }

        $after = $transaction->refresh()->status->value;

        if ($before !== $after) {
            $this->audit->record('transaction.checked', $transaction, ['status' => $before], ['status' => $after]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => $isKnown
            ? __('The status is up to date.')
            : __('Midtrans does not know this bill yet. The user has not chosen a payment method.')]);

        return back();
    }

    public function reprocess(PaymentTransaction $transaction, int $event): RedirectResponse
    {
        $row = PaymentWebhookEvent::where('order_id', $transaction->order_id)->whereNull('processed_at')->findOrFail($event);
        ProcessWebhook::dispatch($row->id);
        $this->audit->record('transaction.webhook_reprocessed', $transaction, [], ['event' => $row->event]);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('The notification will be processed again.')]);

        return back();
    }

    public function export(Request $request): StreamedResponse
    {
        $filter = TransactionFilter::from($request);
        $this->audit->record('transactions.exported', null, [], [...array_filter($filter->toArray()), 'rows' => $filter->query()->count()]);

        $zone = $filter->timezone();

        return CsvDownload::make(
            'transactions-'.now($zone)->format('Y-m-d-His').'.csv',
            ['Order ID', "Created ($zone)", "Paid ($zone)", 'Name', 'Email', 'Plan', 'Kind', 'Amount', 'Refunded', 'Currency', 'Status', 'Method', 'Provider', 'Provider transaction ID'],
            $filter->query()->lazyById(500)->map(fn (PaymentTransaction $row) => [
                $row->order_id,
                $row->created_at->setTimezone($zone)->format('Y-m-d H:i:s'),
                $row->paid_at?->setTimezone($zone)->format('Y-m-d H:i:s'),
                $row->user?->name, $row->user?->email, $row->plan_name, $row->kind->value,
                $row->amount, $row->refunded_amount, $row->currency, $row->status->value,
                $row->method, $row->provider, $row->provider_transaction_id,
            ]),
        );
    }

    /** @return array<string, mixed> */
    public static function row(PaymentTransaction $row): array
    {
        return [
            'id' => $row->public_id,
            'order_id' => $row->order_id,
            'user' => ['id' => $row->user?->public_id, 'name' => $row->user?->name, 'email' => $row->user?->email],
            'plan' => $row->plan_name,
            'amount' => $row->amount,
            'refunded_amount' => $row->refunded_amount,
            'currency' => $row->currency,
            'status' => $row->status->value,
            'method' => $row->method,
            'problem' => $row->problem?->value,
            'created_at' => $row->created_at->toIso8601String(),
            'paid_at' => $row->paid_at?->toIso8601String(),
        ];
    }
}
