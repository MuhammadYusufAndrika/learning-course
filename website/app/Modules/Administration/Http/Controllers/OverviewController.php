<?php

namespace App\Modules\Administration\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Administration\Services\BusinessReport;
use App\Modules\Ai\Models\AiUsageRecord;
use App\Modules\Identity\Enums\UserStatus;
use App\Modules\Payment\Models\PaymentTransaction;
use App\Modules\Payment\Models\Refund;
use App\Modules\Subscription\Enums\SubscriptionStatus;
use App\Modules\Subscription\Models\Subscription;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OverviewController extends Controller
{
    public function __construct(private readonly BusinessReport $report) {}

    public function __invoke(Request $request): Response
    {
        return Inertia::render('admin/overview', [
            'stats' => [
                'total' => User::count(),
                'active' => User::where('last_active_at', '>=', now()->subDays(30))->count(),
                'new' => User::where('created_at', '>=', now()->subDays(7))->count(),
                'suspended' => User::where('status', UserStatus::Suspended)->count(),
            ],
            'subscribers' => $request->user()?->can('subscriptions.view')
                ? Subscription::whereIn('status', SubscriptionStatus::running())->count() : null,
            'payments' => $request->user()?->can('transactions.view') ? $this->payments() : null,
            'ai' => $request->user()?->can('ai.view_usage') ? $this->ai() : null,
            'courseCompletion' => $this->report->courseCompletion(),
        ]);
    }

    /** @return array{cost: float, seconds: int} untuk 30 hari terakhir */
    private function ai(): array
    {
        $used = AiUsageRecord::where('occurred_at', '>=', now()->subDays(30))->toBase()
            ->selectRaw('SUM(estimated_cost_micros) AS cost, SUM(seconds) AS seconds')->first();

        return ['cost' => (int) $used?->cost / 1_000_000, 'seconds' => (int) $used?->seconds];
    }

    /** @return array<string, mixed> untuk 30 hari terakhir */
    private function payments(): array
    {
        $payments = $this->report->payments(CarbonImmutable::now()->subDays(30), CarbonImmutable::now());

        return [
            'revenue' => $payments['revenue'],
            'success_rate' => $payments['success_rate'],
            'needs_review' => PaymentTransaction::whereNotNull('problem')->count(),
            'open_refunds' => Refund::where('status', 'requested')->count(),
            'recent' => PaymentTransaction::with('user')->latest('id')->limit(5)->get()->map(fn (PaymentTransaction $row) => TransactionController::row($row)),
        ];
    }
}
