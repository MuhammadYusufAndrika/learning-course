<?php

namespace App\Modules\Administration\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Administration\Services\AuditLogger;
use App\Modules\Administration\Services\BusinessReport;
use App\Modules\Administration\Services\CsvDownload;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(private readonly BusinessReport $report, private readonly AuditLogger $audit) {}

    public function show(Request $request): Response
    {
        return Inertia::render('admin/reports', $this->report->build($this->range($request)));
    }

    public function export(Request $request): StreamedResponse
    {
        $range = $this->range($request);
        $this->audit->record('reports.exported', null, [], ['days' => $range]);

        return CsvDownload::make(
            'report-'.now(config()->string('ai.report_timezone'))->format('Y-m-d').".$range-days.csv",
            ['Date', 'New users', 'Active learners', 'Lessons', 'AI conversations', 'Web income (IDR)', 'Refunds (IDR)', 'Google Play income, estimate (IDR)', 'AI seconds', 'AI cost, estimate (USD)'],
            $this->report->days($range),
        );
    }

    public function updateRate(Request $request, Settings $settings): RedirectResponse
    {
        $request->validate(['usd_rate' => ['nullable', 'integer', 'min:1000', 'max:1000000']]);
        $rate = $request->filled('usd_rate') ? $request->integer('usd_rate') : null;

        DB::transaction(function () use ($request, $settings, $rate): void {
            $before = $this->report->usdRate();
            $settings->put(BusinessReport::USD_RATE, $rate, (int) $request->user()?->getAuthIdentifier());
            $this->audit->record('reports.rate_updated', null, ['usd_rate' => $before], ['usd_rate' => $rate]);
        });
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Exchange rate saved.')]);

        return back();
    }

    private function range(Request $request): int
    {
        $days = $request->integer('days');

        return in_array($days, BusinessReport::RANGES, true) ? $days : 30;
    }
}
