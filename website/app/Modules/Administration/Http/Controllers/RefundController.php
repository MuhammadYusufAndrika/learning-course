<?php

namespace App\Modules\Administration\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Administration\Services\AuditLogger;
use App\Modules\Payment\Actions\DecideRefund;
use App\Modules\Payment\Actions\RequestRefund;
use App\Modules\Payment\Models\PaymentTransaction;
use App\Modules\Payment\Models\Refund;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

/** Finance mengajukan, Super Admin memutuskan. */
class RefundController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function store(Request $request, PaymentTransaction $transaction, RequestRefund $action): RedirectResponse
    {
        $data = $request->validate(['amount' => ['required', 'integer', 'min:1'], 'reason' => ['required', 'string', 'max:255']]);

        DB::transaction(function () use ($transaction, $action, $data, $request): void {
            $action->handle($transaction, (int) $data['amount'], $data['reason'], $this->actor($request));
            $this->audit->record('refund.requested', $transaction, [], ['amount' => (int) $data['amount'], 'reason' => $data['reason']]);
        });

        return $this->done('success', __('The refund was requested. No money has been sent yet.'));
    }

    public function approve(Request $request, Refund $refund, DecideRefund $action): RedirectResponse
    {
        // Permintaan ke Midtrans tidak boleh berada di dalam transaksi database, jadi hasilnya dicatat sesudahnya.
        $isSent = $action->approve($refund, $this->actor($request));
        $this->audit->record('refund.approved', $refund->transaction, [], ['amount' => $refund->amount, 'status' => $refund->refresh()->status->value]);

        return $isSent
            ? $this->done('success', __('The money was sent back.'))
            : $this->done('error', __('Midtrans refused the refund. The reason is shown below.'));
    }

    public function complete(Request $request, Refund $refund, DecideRefund $action): RedirectResponse
    {
        DB::transaction(function () use ($request, $refund, $action): void {
            $action->completeManually($refund, $this->actor($request));
            $this->audit->record('refund.completed_manually', $refund->transaction, [], ['amount' => $refund->amount]);
        });

        return $this->done('success', __('The refund is recorded as sent.'));
    }

    public function reject(Request $request, Refund $refund, DecideRefund $action): RedirectResponse
    {
        DB::transaction(function () use ($request, $refund, $action): void {
            $action->reject($refund, $this->actor($request));
            $this->audit->record('refund.rejected', $refund->transaction, [], ['amount' => $refund->amount]);
        });

        return $this->done('success', __('The refund request was rejected.'));
    }

    private function done(string $type, string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => $type, 'message' => $message]);

        return back();
    }

    private function actor(Request $request): User
    {
        /** @var User */
        return $request->user();
    }
}
