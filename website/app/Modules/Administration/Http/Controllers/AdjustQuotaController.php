<?php

namespace App\Modules\Administration\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Administration\Services\AuditLogger;
use App\Modules\Subscription\Services\QuotaLedger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

/** Koreksi kuota dengan alasan. Tercatat di ledger kuota dan di log audit. */
class AdjustQuotaController extends Controller
{
    public function __invoke(Request $request, User $user, QuotaLedger $ledger, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'minutes' => ['required', 'integer', 'not_in:0', 'between:-600,600'],
            'reason' => ['required', 'string', 'max:255'],
            // Kunci ini dibuat halaman, supaya klik ganda tidak menambah kuota dua kali.
            'request_id' => ['required', 'uuid'],
        ]);
        /** @var User $actor */
        $actor = $request->user();
        $seconds = 60 * (int) $data['minutes'];

        DB::transaction(function () use ($ledger, $audit, $user, $actor, $data, $seconds): void {
            if ($ledger->adjust($user, $seconds, $data['reason'], $actor, $data['request_id'])) {
                $audit->record('quota.adjusted', $user, [], ['seconds' => $seconds, 'reason' => $data['reason']]);
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('AI quota updated.')]);

        return back();
    }
}
