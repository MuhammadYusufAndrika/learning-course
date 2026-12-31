<?php

namespace App\Modules\Administration\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Ai\Models\AiUsageRecord;
use App\Modules\Ai\Services\UsageRecorder;
use App\Modules\Conversation\Enums\EvaluationStatus;
use App\Modules\Conversation\Enums\SessionStatus;
use App\Modules\Conversation\Models\AiSession;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/** Perkiraan biaya AI. Angka resminya ada di tagihan tiap penyedia. */
class AiUsageController extends Controller
{
    private const array RANGES = [7, 30, 90];

    public function __invoke(Request $request, Settings $settings): Response
    {
        $range = in_array($request->integer('days'), self::RANGES, true) ? $request->integer('days') : 30;
        $from = UsageRecorder::today()->subDays($range - 1);
        $sessions = AiSession::withTrashed()->where('created_at', '>=', $from);

        return Inertia::render('admin/ai/usage', [
            'range' => $range,
            'ranges' => self::RANGES,
            'today' => [
                'cost' => UsageRecorder::costToday() / 1_000_000,
                'limit' => (int) $settings->get(UsageRecorder::DAILY_LIMIT, 0) / 1_000_000,
            ],
            'totals' => [
                'cost' => (int) AiUsageRecord::where('occurred_at', '>=', $from)->sum('estimated_cost_micros') / 1_000_000,
                'voice_seconds' => (int) AiUsageRecord::where('occurred_at', '>=', $from)->sum('seconds'),
                'completed' => (clone $sessions)->where('status', SessionStatus::Completed)->count(),
                'failed' => (clone $sessions)->where('status', SessionStatus::Failed)->count(),
            ],
            'days' => $this->days($from, $range),
            'models' => $this->models($from),
            'users' => $this->users($from),
            'problems' => $this->problems($from),
        ]);
    }

    /** @return list<array{date: string, cost: float}> hari menurut zona waktu laporan, termasuk yang kosong */
    private function days(CarbonImmutable $from, int $range): array
    {
        $timezone = config()->string('ai.report_timezone');
        $first = $from->setTimezone($timezone);
        $days = [];

        for ($i = 0; $i < $range; $i++) {
            $days[$first->addDays($i)->toDateString()] = 0;
        }

        // Dijumlahkan per jam di database, lalu dipindahkan ke zona waktu laporan di sini.
        $hours = AiUsageRecord::where('occurred_at', '>=', $from)->toBase()
            ->selectRaw("DATE_FORMAT(occurred_at, '%Y-%m-%d %H:00:00') AS hour, SUM(estimated_cost_micros) AS cost")->groupBy('hour')->get();

        foreach ($hours as $row) {
            $days[CarbonImmutable::parse($row->hour, 'UTC')->setTimezone($timezone)->toDateString()] += (int) $row->cost;
        }

        return array_map(fn (string $date, int $cost) => ['date' => $date, 'cost' => $cost / 1_000_000], array_keys($days), $days);
    }

    /** @return list<array<string, mixed>> */
    private function models(CarbonImmutable $from): array
    {
        return array_values(DB::table('ai_usage_records as u')->join('ai_providers as p', 'p.id', '=', 'u.ai_provider_id')
            ->where('u.occurred_at', '>=', $from)
            ->groupBy('p.name', 'u.model', 'u.purpose')->orderByRaw('SUM(u.estimated_cost_micros) DESC')
            ->selectRaw('p.name, u.model, u.purpose, COUNT(*) AS requests, SUM(u.seconds) AS seconds, SUM(u.input_tokens) + SUM(u.output_tokens) AS tokens, SUM(u.estimated_cost_micros) AS cost')
            ->get()->map(fn (object $row) => [
                'provider' => $row->name,
                'model' => $row->model,
                'purpose' => $row->purpose,
                'requests' => (int) $row->requests,
                'seconds' => (int) $row->seconds,
                'tokens' => (int) $row->tokens,
                'cost' => (int) $row->cost / 1_000_000,
            ])->all());
    }

    /** @return list<array<string, mixed>> */
    private function users(CarbonImmutable $from): array
    {
        return array_values(DB::table('ai_usage_records as u')->join('users', 'users.id', '=', 'u.user_id')
            ->where('u.occurred_at', '>=', $from)
            ->groupBy('users.public_id', 'users.name')->orderByRaw('SUM(u.estimated_cost_micros) DESC')->limit(10)
            ->selectRaw('users.public_id, users.name, SUM(u.seconds) AS seconds, SUM(u.estimated_cost_micros) AS cost')
            ->get()->map(fn (object $row) => [
                'id' => $row->public_id,
                'name' => $row->name,
                'seconds' => (int) $row->seconds,
                'cost' => (int) $row->cost / 1_000_000,
            ])->all());
    }

    /** @return list<array<string, mixed>> percakapan yang gagal atau durasinya perlu dicocokkan dengan tagihan */
    private function problems(CarbonImmutable $from): array
    {
        return array_values(AiSession::withTrashed()->with(['user', 'evaluation'])->where('created_at', '>=', $from)
            ->where(fn (Builder $query) => $query->where('status', SessionStatus::Failed)->orWhere('needs_review', true)
                ->orWhereRelation('evaluation', 'status', EvaluationStatus::Failed))
            ->latest('id')->limit(20)->get()->map(fn (AiSession $session) => [
                'id' => $session->public_id,
                'user' => $session->user?->name,
                'created_at' => $session->created_at->toIso8601String(),
                'reason' => match (true) {
                    $session->status === SessionStatus::Failed => 'not_connected',
                    $session->needs_review => 'not_closed',
                    default => 'no_feedback',
                },
                'error' => $session->error ?? $session->evaluation?->error,
                'provider_session' => $session->provider_session_id,
            ])->all());
    }
}
