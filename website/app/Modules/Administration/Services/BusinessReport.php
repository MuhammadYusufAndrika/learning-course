<?php

namespace App\Modules\Administration\Services;

use App\Models\User;
use App\Modules\Ai\Enums\AiPurpose;
use App\Modules\Ai\Models\AiUsageRecord;
use App\Modules\Learning\Enums\ActivityType;
use App\Modules\Learning\Models\Course;
use App\Modules\Learning\Models\CourseEnrollment;
use App\Modules\Learning\Models\LearningActivity;
use App\Modules\Payment\Enums\PaymentStatus;
use App\Modules\Payment\Models\PaymentTransaction;
use App\Modules\Subscription\Enums\SubscriptionStatus;
use App\Modules\Subscription\Models\Subscription;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Laporan usaha (PRD 18.2). Hari mengikuti zona waktu laporan.
 *
 * Google Play tidak mengirim jumlah uangnya, jadi pendapatannya diperkirakan dari harga paket.
 * Biaya AI juga perkiraan. Biaya gateway, potongan store, pajak, dan server tidak dihitung.
 */
class BusinessReport
{
    public const array RANGES = [7, 30, 90];

    public const string USD_RATE = 'reports.usd_idr_rate';

    private const string GOOGLE = 'google';

    public function __construct(private readonly Settings $settings) {}

    /** @return array<string, mixed> */
    public function build(int $range): array
    {
        $now = CarbonImmutable::now();
        $from = $this->firstDay($range);
        $current = $this->figures($from, $now);
        // Berakhir pada jam yang sama, supaya hari ini yang belum selesai tidak dibandingkan dengan hari penuh.
        $previous = $this->figures($from->subDays($range), $now->subDays($range));

        return [
            'range' => $range,
            'ranges' => self::RANGES,
            'usd_rate' => $this->usdRate(),
            'metrics' => array_map(
                fn (string $name) => ['value' => $current[$name], 'previous' => $previous[$name]],
                array_combine($names = array_keys($current), $names),
            ),
            'today' => $this->today($now),
            'days' => $this->days($range),
            'courses' => $this->courses(),
        ];
    }

    /** @return list<array{date: string, new_users: int, active_learners: int, lessons: int, conversations: int, revenue: int, refunds: int, google_revenue: int, ai_seconds: int, ai_cost: float}> termasuk hari yang kosong */
    public function days(int $range): array
    {
        $from = $this->firstDay($range);
        $first = $from->setTimezone($this->timezone());
        $offset = $first->format('P');
        $users = User::withTrashed()->where('created_at', '>=', $from)
            ->toBase()->selectRaw("DATE(CONVERT_TZ(created_at, '+00:00', ?)) AS day, COUNT(*) AS total", [$offset])->groupBy('day')->get()->keyBy('day');
        $learning = LearningActivity::where('occurred_at', '>=', $from)->toBase()
            ->selectRaw("DATE(CONVERT_TZ(occurred_at, '+00:00', ?)) AS day, COUNT(DISTINCT user_id) AS learners, SUM(type = ?) AS lessons, SUM(type = ?) AS conversations", [
                $offset, ActivityType::LessonCompleted->value, ActivityType::ConversationCompleted->value,
            ])->groupBy('day')->get()->keyBy('day');
        $payments = PaymentTransaction::where('paid_at', '>=', $from)->toBase()
            ->selectRaw("DATE(CONVERT_TZ(paid_at, '+00:00', ?)) AS day, SUM(amount - refunded_amount) AS revenue, SUM(refunded_amount) AS refunds", [$offset])->groupBy('day')->get()->keyBy('day');
        $google = $this->google($from, CarbonImmutable::now())->toBase()
            ->selectRaw("DATE(CONVERT_TZ(subscriptions.starts_at, '+00:00', ?)) AS day, SUM(subscription_plans.price) AS revenue", [$offset])->groupBy('day')->get()->keyBy('day');
        $ai = AiUsageRecord::where('occurred_at', '>=', $from)->toBase()
            ->selectRaw("DATE(CONVERT_TZ(occurred_at, '+00:00', ?)) AS day, SUM(seconds) AS seconds, SUM(estimated_cost_micros) AS cost", [$offset])->groupBy('day')->get()->keyBy('day');

        return array_map(function (int $i) use ($first, $users, $learning, $payments, $google, $ai): array {
            $date = $first->addDays($i)->toDateString();

            return [
                'date' => $date,
                'new_users' => (int) ($users[$date]->total ?? 0),
                'active_learners' => (int) ($learning[$date]->learners ?? 0),
                'lessons' => (int) ($learning[$date]->lessons ?? 0),
                'conversations' => (int) ($learning[$date]->conversations ?? 0),
                'revenue' => (int) ($payments[$date]->revenue ?? 0),
                'refunds' => (int) ($payments[$date]->refunds ?? 0),
                'google_revenue' => (int) ($google[$date]->revenue ?? 0),
                'ai_seconds' => (int) ($ai[$date]->seconds ?? 0),
                'ai_cost' => (int) ($ai[$date]->cost ?? 0) / 1_000_000,
            ];
        }, range(0, $range - 1));
    }

    /**
     * Uang yang masuk lewat web. Pengembalian dana mengurangi hari pembayarannya, bukan hari dikembalikannya.
     *
     * @return array{revenue: int, refunds: int, success_rate: int|null}
     */
    public function payments(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $received = PaymentTransaction::where('paid_at', '>=', $from)->where('paid_at', '<=', $to)->toBase()
            ->selectRaw('COUNT(*) AS total, SUM(amount - refunded_amount) AS revenue, SUM(refunded_amount) AS refunds')->first();
        $paid = (int) $received?->total;
        // Tagihan yang masih menunggu belum dihitung berhasil atau gagal.
        $failed = PaymentTransaction::where('created_at', '>=', $from)->where('created_at', '<=', $to)
            ->whereIn('status', [PaymentStatus::Failed, PaymentStatus::Canceled, PaymentStatus::Expired])->count();

        return [
            'revenue' => (int) $received?->revenue,
            'refunds' => (int) $received?->refunds,
            'success_rate' => self::percent($paid, $paid + $failed),
        ];
    }

    /** Berapa persen course yang dimulai siswa juga diselesaikan. */
    public function courseCompletion(): ?int
    {
        return self::percent(CourseEnrollment::whereNotNull('completed_at')->count(), CourseEnrollment::count());
    }

    public function usdRate(): ?int
    {
        $rate = $this->settings->get(self::USD_RATE);

        return is_int($rate) ? $rate : null;
    }

    /** @return array<string, int|float|null> */
    private function figures(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $learning = LearningActivity::where('occurred_at', '>=', $from)->where('occurred_at', '<=', $to)->toBase()
            ->selectRaw('COUNT(DISTINCT user_id) AS learners, SUM(seconds) AS seconds, SUM(type = ?) AS lessons, SUM(type = ?) AS exercises, SUM(type = ?) AS assessments, SUM(type = ?) AS conversations', [
                ActivityType::LessonCompleted->value, ActivityType::ExerciseSubmitted->value,
                ActivityType::AssessmentSubmitted->value, ActivityType::ConversationCompleted->value,
            ])->first();
        $payments = $this->payments($from, $to);
        $google = (int) $this->google($from, $to)->sum('subscription_plans.price');
        $income = $payments['revenue'] + $google;
        $ai = AiUsageRecord::where('occurred_at', '>=', $from)->where('occurred_at', '<=', $to)->toBase()
            ->selectRaw('SUM(estimated_cost_micros) AS cost, SUM(seconds) AS seconds, COUNT(DISTINCT user_id) AS users, SUM(IF(purpose = ?, 0, estimated_cost_micros)) AS talk_cost', [AiPurpose::Grading->value])->first();
        $cost = (int) $ai?->cost / 1_000_000;
        $minutes = (int) $ai?->seconds / 60;
        $rate = $this->usdRate();
        $margin = $rate === null ? null : $income - (int) round($cost * $rate);
        $started = $this->covering($from)->distinct()->count('user_id');
        $lost = $this->covering($from)->whereNotIn('user_id', $this->covering($to)->select('user_id'))->distinct()->count('user_id');
        $users = User::where('created_at', '<=', $to)->count();

        return [
            'new_users' => User::withTrashed()->where('created_at', '>=', $from)->where('created_at', '<=', $to)->count(),
            'active_learners' => (int) $learning?->learners,
            'conversion_rate' => self::percent($this->payers($to), $users, 1),
            'churn_rate' => self::percent($lost, $started, 1),
            'revenue' => $payments['revenue'],
            'refunds' => $payments['refunds'],
            'google_revenue' => $google,
            'income' => $income,
            'payment_success_rate' => $payments['success_rate'],
            'ai_cost' => $cost,
            'ai_seconds' => (int) $ai?->seconds,
            'ai_cost_per_user' => (int) $ai?->users === 0 ? null : $cost / (int) $ai?->users,
            'ai_cost_per_minute' => $minutes == 0 ? null : (int) $ai?->talk_cost / 1_000_000 / $minutes,
            'margin' => $margin,
            'margin_rate' => $margin === null || $income === 0 ? null : (int) round(100 * $margin / $income),
            'study_seconds' => (int) $learning?->seconds,
            'lessons' => (int) $learning?->lessons,
            'exercises' => (int) $learning?->exercises,
            'assessments' => (int) $learning?->assessments,
            'conversations' => (int) $learning?->conversations,
        ];
    }

    /** @return array{users: int, dau: int, mau: int, paying: int, mrr: int, mrr_renewing: int, plans: list<array{name: string, users: int}>} */
    private function today(CarbonImmutable $now): array
    {
        $learners = fn (CarbonImmutable $since) => LearningActivity::where('occurred_at', '>=', $since)->distinct()->count('user_id');
        $rows = $this->covering($now)->join('subscription_plans', 'subscription_plans.id', '=', 'subscriptions.subscription_plan_id')->toBase()
            ->groupBy('subscription_plans.code')->orderByRaw('MAX(subscription_plans.price)')
            ->selectRaw('MAX(subscription_plans.name) AS name, COUNT(DISTINCT subscriptions.user_id) AS users, SUM(IF(subscriptions.status = ?, 0, subscription_plans.price)) AS mrr, SUM(IF(subscriptions.source <> ? AND subscriptions.canceled_at IS NULL AND subscriptions.status <> ?, subscription_plans.price, 0)) AS renewing', [
                SubscriptionStatus::Suspended->value, Subscription::WEB, SubscriptionStatus::Suspended->value,
            ])->get();
        $users = User::count();
        $paying = (int) $rows->sum('users');

        return [
            'users' => $users,
            'dau' => $learners($this->firstDay(1)),
            'mau' => $learners($this->firstDay(30)),
            'paying' => $paying,
            'mrr' => (int) $rows->sum('mrr'),
            'mrr_renewing' => (int) $rows->sum('renewing'),
            'plans' => [
                ['name' => 'Free', 'users' => max(0, $users - $paying)],
                ...array_values($rows->map(fn (object $row) => ['name' => (string) $row->name, 'users' => (int) $row->users])->all()),
            ],
        ];
    }

    /** @return list<array{title: string, started: int, completed: int, percent: int}> */
    private function courses(): array
    {
        return array_values(Course::query()->join('course_enrollments as e', 'e.course_id', '=', 'courses.id')->toBase()
            ->groupBy('courses.id', 'courses.title')->orderByDesc('started')->orderBy('courses.id')->limit(20)
            ->selectRaw('courses.title, COUNT(*) AS started, COUNT(e.completed_at) AS completed')->get()
            ->map(fn (object $row) => [
                'title' => (string) $row->title,
                'started' => (int) $row->started,
                'completed' => (int) $row->completed,
                'percent' => (int) self::percent((int) $row->completed, (int) $row->started),
            ])->all());
    }

    /** Akun yang pernah memakai paket berbayar dan uangnya tidak dikembalikan. */
    private function payers(CarbonImmutable $at): int
    {
        return $this->real()->where('starts_at', '<=', $at)->where('status', '<>', SubscriptionStatus::Refunded)
            ->whereIn('user_id', User::select('id'))->distinct()->count('user_id');
    }

    /** @return Builder<Subscription> langganan yang berjalan pada saat itu */
    private function covering(CarbonImmutable $at): Builder
    {
        return $this->real()->where('starts_at', '<=', $at)->where('ends_at', '>', $at);
    }

    /** @return Builder<Subscription> periode dari Google Play yang dimulai di rentang ini */
    private function google(CarbonImmutable $from, CarbonImmutable $to): Builder
    {
        return $this->real()->join('subscription_plans', 'subscription_plans.id', '=', 'subscriptions.subscription_plan_id')
            ->where('source', self::GOOGLE)->where('status', '<>', SubscriptionStatus::Refunded)
            ->where('starts_at', '>=', $from)->where('starts_at', '<=', $to);
    }

    /** @return Builder<Subscription> tanpa pembelian uji coba dan tanpa periode yang dibatalkan sebelum dimulai */
    private function real(): Builder
    {
        return Subscription::query()
            // Periode yang dihentikan di tengah jalan diberi tanggal akhir saat itu juga. Yang masih di depan belum pernah berjalan.
            ->whereNot(fn (Builder $query) => $query->whereIn('status', array_filter(SubscriptionStatus::cases(), fn (SubscriptionStatus $status) => $status->isOver()))
                ->whereColumn('ends_at', '>', 'subscriptions.updated_at'))
            ->whereNot(fn (Builder $query) => $query->where('source', self::GOOGLE)
                ->whereIn('user_id', DB::table('store_transactions')->where('is_test', true)->select('user_id')));
    }

    private function firstDay(int $range): CarbonImmutable
    {
        return CarbonImmutable::now($this->timezone())->startOfDay()->subDays($range - 1)->utc();
    }

    private function timezone(): string
    {
        return config()->string('ai.report_timezone');
    }

    /** @return ($precision is 0 ? int|null : float|null) */
    private static function percent(int $part, int $whole, int $precision = 0): int|float|null
    {
        if ($whole === 0) {
            return null;
        }

        $percent = round(100 * $part / $whole, $precision);

        return $precision === 0 ? (int) $percent : $percent;
    }
}
